<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/bd.php';

function base_url_root(): string {
  $dir  = str_replace('\\','/', dirname($_SERVER['SCRIPT_NAME']));
  $root = str_replace('\\','/', dirname($dir));
  return $root === '/' ? '' : $root;
}
define('BASE_URL', base_url_root());

function money_fcfa(float $x): string {
  return number_format($x, 0, ',', ' ') . " FCFA";
}

/* =========================
   1) Params
========================= */
$id_reservation  = (int)($_GET['id_reservation'] ?? 0);
$pay_type        = strtoupper(trim($_GET['pay_type'] ?? 'FULL'));  // FULL | DEPOSIT
$deposit_amount  = (float)($_GET['deposit_amount'] ?? 0);

if ($id_reservation <= 0) die("Réservation invalide.");

/* Flash */
$flash = $_SESSION['flash'] ?? '';
$flash_error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash'], $_SESSION['flash_error']);

/* =========================
   2) Charger réservation + totaux
========================= */
$st = $pdo->prepare("SELECT id_reservation, total_final, paid_amount, payment_status FROM reservations WHERE id_reservation=? LIMIT 1");
$st->execute([$id_reservation]);
$res = $st->fetch(PDO::FETCH_ASSOC);
if (!$res) die("Réservation introuvable.");

$total_chambre = (float)($res['total_final'] ?? 0);
$paid_amount   = (float)($res['paid_amount'] ?? 0);

/* Services total (si table existe) */
$services_total = 0.0;
try {
  $stS = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM reservation_services WHERE id_reservation=?");
  $stS->execute([$id_reservation]);
  $services_total = (float)$stS->fetchColumn();
} catch (Throwable $e) {
  // table pas encore créée → on laisse 0 (pas de crash)
  $services_total = 0.0;
}

$total_all = $total_chambre + $services_total;
$reste = max(0.0, $total_all - $paid_amount);

/* Montant à payer */
if ($pay_type === 'DEPOSIT') {
  $amount_to_pay = max(0.0, min($deposit_amount, $reste));
} else {
  $pay_type = 'FULL';
  $amount_to_pay = $reste;
}

/* =========================
   3) ACTION : PAYER MAINTENANT
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $merchant = trim($_POST['merchant_code'] ?? '');
  $phone    = trim($_POST['phone'] ?? '');

  // On reprend le pay_type/deposit envoyé par le form (plus fiable que GET)
  $pay_type_post = strtoupper(trim($_POST['pay_type'] ?? $pay_type));
  $deposit_post  = (float)($_POST['deposit_amount'] ?? $deposit_amount);

  // recalcul safe du montant (au cas où)
  if ($pay_type_post === 'DEPOSIT') {
    $amount = max(0.0, min($deposit_post, $reste));
  } else {
    $pay_type_post = 'FULL';
    $amount = $reste;
  }

  if ($merchant === '' || $phone === '') {
    $_SESSION['flash_error'] = "Veuillez remplir le code marchand et le téléphone.";
    header("Location: " . BASE_URL . "/public/paiement_om.php?id_reservation=$id_reservation&pay_type=$pay_type&deposit_amount=$deposit_amount");
    exit;
  }

  if ($amount <= 0) {
    $_SESSION['flash_error'] = "Aucun montant à payer (reste = 0).";
    header("Location: " . BASE_URL . "/public/paiement_om.php?id_reservation=$id_reservation&pay_type=$pay_type&deposit_amount=$deposit_amount");
    exit;
  }

  // Simulation paiement OK
  $reference = "OM-" . date("YmdHis") . "-" . random_int(100,999);

  $new_paid = $paid_amount + $amount;
  if ($new_paid > $total_all) $new_paid = $total_all;

  $statut = ($new_paid >= $total_all) ? 'PAID' : 'PARTIAL';

  try {
    $pdo->beginTransaction();

    // ✅ 1) Insert dans paiements
    // On tente avec "details" (si colonne existe), sinon fallback sans details.
    $detailsJson = json_encode(
      ['merchant_code'=>$merchant,'phone'=>$phone,'type'=>$pay_type_post],
      JSON_UNESCAPED_UNICODE
    );

    try {
      $pdo->prepare("
        INSERT INTO paiements (id_reservation, methode, statut, montant, reference, details)
        VALUES (?,?,?,?,?,?)
      ")->execute([$id_reservation, 'ORANGE_MONEY', $statut, $amount, $reference, $detailsJson]);
    } catch (Throwable $e) {
      // fallback si colonne "details" n'existe pas
      $pdo->prepare("
        INSERT INTO paiements (id_reservation, methode, statut, montant, reference)
        VALUES (?,?,?,?,?)
      ")->execute([$id_reservation, 'ORANGE_MONEY', $statut, $amount, $reference]);
    }

    // ✅ 2) Update reservations (si colonnes existent)
    try {
      $pdo->prepare("
        UPDATE reservations
        SET payment_status=?, paid_amount=?
        WHERE id_reservation=?
      ")->execute([$statut, $new_paid, $id_reservation]);
    } catch (Throwable $e) {
      // Si colonnes manquent, on stop proprement
      $pdo->rollBack();
      $_SESSION['flash_error'] =
        "Ta table reservations n'a pas encore les colonnes payment_status / paid_amount. " .
        "Ajoute-les puis réessaie.";
      header("Location: " . BASE_URL . "/public/paiement_om.php?id_reservation=$id_reservation&pay_type=$pay_type&deposit_amount=$deposit_amount");
      exit;
    }

    $pdo->commit();

    $_SESSION['flash'] = ($statut === 'PAID')
      ? "✅ Paiement Orange Money réussi. Réf: $reference"
      : "✅ Acompte OM enregistré. Réf: $reference (reste à payer sur place)";

    header("Location: " . BASE_URL . "/public/facture.php?id_reservation=" . $id_reservation);
    exit;

  } catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $_SESSION['flash_error'] = "Erreur paiement OM. Réessayez.";
    header("Location: " . BASE_URL . "/public/paiement_om.php?id_reservation=$id_reservation&pay_type=$pay_type&deposit_amount=$deposit_amount");
    exit;
  }
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Orange Money - Paiement</title>
  <style>
    :root{--bg:#0b1220;--card:#0f1d34;--txt:#eaf2ff;--muted:#a8b7d6;--accent:#ff7a00}
    body{margin:0;font-family:Arial;background:radial-gradient(1200px 600px at 10% 10%, #1c2a4a, var(--bg));color:var(--txt)}
    .wrap{max-width:980px;margin:56px auto;padding:0 16px}
    .card{background:linear-gradient(180deg, rgba(255,255,255,.06), rgba(255,255,255,.03));
      border:1px solid rgba(255,255,255,.12);border-radius:22px;box-shadow:0 30px 90px rgba(0,0,0,.35);overflow:hidden}
    .top{padding:18px 18px;background:linear-gradient(90deg, rgba(255,122,0,.25), rgba(255,122,0,.05))}
    .brand{display:flex;gap:10px;align-items:center;font-weight:900}
    .logo{width:38px;height:38px;border-radius:12px;background:rgba(255,122,0,.22);display:grid;place-items:center}
    .body{padding:18px}
    .grid{display:grid;grid-template-columns:1.1fr .9fr;gap:14px}
    @media(max-width:900px){.grid{grid-template-columns:1fr}}
    .box{border:1px solid rgba(255,255,255,.12);border-radius:18px;padding:14px;background:rgba(15,29,52,.5)}
    label{display:block;font-size:13px;color:var(--muted);margin:10px 0 6px}
    input{width:100%;padding:12px 12px;border-radius:14px;border:1px solid rgba(255,255,255,.14);background:rgba(0,0,0,.18);color:var(--txt);outline:none;font-weight:800}
    .amount{font-size:30px;font-weight:1000;color:#fff;margin:8px 0}
    .btn{width:100%;padding:14px 16px;border:none;border-radius:999px;background:var(--accent);color:#1a0d00;font-weight:1000;cursor:pointer;margin-top:14px}
    .flash{margin:12px 0;border-radius:14px;padding:12px;border:1px solid rgba(255,255,255,.15);background:rgba(255,255,255,.07);font-weight:900}
    .flash.err{border-color:rgba(239,68,68,.35);background:rgba(239,68,68,.12)}
    .muted{color:var(--muted);font-weight:700}
  </style>
</head>
<body>
<div class="wrap">
  <div class="card">
    <div class="top">
      <div class="brand">
        <div class="logo">OM</div>
        <div>
          <div style="font-size:18px">Orange Money</div>
          <div class="muted">Paiement sécurisé — La Guerra Palace</div>
        </div>
      </div>
    </div>

    <div class="body">
      <?php if($flash): ?><div class="flash"><?= htmlspecialchars($flash) ?></div><?php endif; ?>
      <?php if($flash_error): ?><div class="flash err"><?= htmlspecialchars($flash_error) ?></div><?php endif; ?>

      <div class="grid">
        <div class="box">
          <div class="muted">Réservation #<?= $id_reservation ?></div>
          <div class="amount"><?= money_fcfa($amount_to_pay) ?></div>
          <div class="muted">
            <?= ($pay_type === 'DEPOSIT') ? "ACOMPTE (avance) — reste à payer sur place" : "PAIEMENT TOTAL" ?>
          </div>

          <form method="post">
            <label>Code marchand La Guerra Palace</label>
            <input name="merchant_code" placeholder="ex: 123456" required>

            <label>Numéro Orange Money</label>
            <input name="phone" placeholder="ex: +237 6xx xx xx xx" required>

            <!-- garder le choix FULL/DEPOSIT -->
            <input type="hidden" name="pay_type" value="<?= htmlspecialchars($pay_type) ?>">
            <input type="hidden" name="deposit_amount" value="<?= htmlspecialchars((string)$deposit_amount) ?>">

            <button class="btn" type="submit">Payer maintenant</button>
          </form>
        </div>

        <div class="box">
          <div style="font-weight:1000;margin-bottom:10px">Récapitulatif</div>
          <div class="muted">Total global : <?= money_fcfa($total_all) ?></div>
          <div class="muted">Déjà payé : <?= money_fcfa($paid_amount) ?></div>
          <div class="muted">Reste : <?= money_fcfa($reste) ?></div>

          <div style="margin-top:12px" class="muted">
            ⚠️ Ceci est une simulation “style vrai paiement”.<br>
            L’admin verra automatiquement la transaction dans le dashboard (table <b>paiements</b>).
          </div>

          <div style="margin-top:14px">
            <a href="<?= BASE_URL ?>/public/paiement.php?id_reservation=<?= $id_reservation ?>"
               style="color:#fff;text-decoration:underline;font-weight:900">
              ← Retour choix paiement
            </a>
          </div>
        </div>
      </div>

    </div>
  </div>
</div>
</body>
</html>
