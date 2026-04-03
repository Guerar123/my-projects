<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/bd.php';

function base_url_root(): string {
  $dir = str_replace('\\','/', dirname($_SERVER['SCRIPT_NAME']));
  $root = str_replace('\\','/', dirname($dir));
  return $root === '/' ? '' : $root;
}
define('BASE_URL', base_url_root());

function money_fcfa(float $x): string { return number_format($x, 0, ',', ' ') . " FCFA"; }

$id_reservation = (int)($_GET['id_reservation'] ?? 0);
if ($id_reservation <= 0) die("Réservation invalide.");

/* Charger total chambre */
$st = $pdo->prepare("SELECT id_reservation, total_final, payment_status, paid_amount FROM reservations WHERE id_reservation=? LIMIT 1");
$st->execute([$id_reservation]);
$res = $st->fetch(PDO::FETCH_ASSOC);
if (!$res) die("Réservation introuvable.");

/* Total services */
$stS = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM reservation_services WHERE id_reservation=?");
$stS->execute([$id_reservation]);
$services_total = (float)$stS->fetchColumn();

$total_chambre = (float)($res['total_final'] ?? 0);
$total_a_payer = $total_chambre + $services_total;

$paid_amount = (float)($res['paid_amount'] ?? 0);
$reste = max(0, $total_a_payer - $paid_amount);

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $method = trim($_POST['methode'] ?? '');
  $pay_type = trim($_POST['pay_type'] ?? 'FULL'); // FULL | DEPOSIT
  $deposit = (float)($_POST['deposit_amount'] ?? 0);

  if (!in_array($method, ['OM','MTN','CASH'], true)) {
    $_SESSION['flash'] = "Veuillez choisir une méthode de paiement.";
    header("Location: " . BASE_URL . "/public/paiement.php?id_reservation=" . $id_reservation);
    exit;
  }

  if ($pay_type === 'DEPOSIT') {
    if ($deposit <= 0) {
      $_SESSION['flash'] = "Veuillez entrer un montant d'acompte valide.";
      header("Location: " . BASE_URL . "/public/paiement.php?id_reservation=" . $id_reservation);
      exit;
    }
    if ($deposit > $reste) $deposit = $reste;
  }

  // CASH : on enregistre tout de suite (pas de page opérateur)
  if ($method === 'CASH') {
    try{
      $pdo->beginTransaction();

      $methode_db = 'CASH_ON_ARRIVAL';
      if ($pay_type === 'DEPOSIT') {
        // acompte enregistré maintenant, reste sur place
        $statut = 'PARTIAL';
        $montant = $deposit;
        $reference = "ACOMPTE-" . date("YmdHis") . "-" . random_int(100,999);
        $new_paid = $paid_amount + $montant;
        if ($new_paid > $total_a_payer) $new_paid = $total_a_payer;
      } else {
        // rien payé maintenant
        $statut = 'PAY_ON_ARRIVAL';
        $montant = 0;
        $reference = null;
        $new_paid = $paid_amount;
      }

      $pdo->prepare("
        INSERT INTO paiements (id_reservation, methode, statut, montant, reference, details)
        VALUES (?,?,?,?,?,?)
      ")->execute([
        $id_reservation, $methode_db, $statut, $montant, $reference,
        json_encode(['type'=>$pay_type], JSON_UNESCAPED_UNICODE)
      ]);

      // Update reservation
      $pdo->prepare("UPDATE reservations SET payment_status=?, paid_amount=? WHERE id_reservation=?")
          ->execute([$statut, $new_paid, $id_reservation]);

      $pdo->commit();

      $_SESSION['flash'] = ($pay_type === 'DEPOSIT')
        ? "✅ Acompte enregistré. Le reste sera payé à l’hôtel."
        : "🕒 Paiement prévu sur place à l’hôtel.";

      header("Location: " . BASE_URL . "/public/facture.php?id_reservation=" . $id_reservation);
      exit;

    } catch(Exception $e){
      if ($pdo->inTransaction()) $pdo->rollBack();
      $_SESSION['flash'] = "Erreur. Réessayez.";
      header("Location: " . BASE_URL . "/public/paiement.php?id_reservation=" . $id_reservation);
      exit;
    }
  }

  // OM / MTN : redirection vers page opérateur style
  $qs = http_build_query([
    'id_reservation' => $id_reservation,
    'pay_type' => $pay_type,
    'deposit_amount' => ($pay_type === 'DEPOSIT') ? $deposit : 0
  ]);

  if ($method === 'OM')  header("Location: " . BASE_URL . "/public/paiement_om.php?$qs");
  if ($method === 'MTN') header("Location: " . BASE_URL . "/public/paiement_mtn.php?$qs");
  exit;
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Paiement - La Guerra Palace</title>
  <style>
    :root{--blue:#0b2a55;--gold:#f2c300;--bg:#f6f8fb;--muted:#6b7a90}
    body{margin:0;font-family:Arial;background:var(--bg)}
    .wrap{max-width:980px;margin:60px auto;padding:0 16px}
    .card{background:#fff;border-radius:18px;box-shadow:0 20px 60px rgba(12,24,40,.12);padding:22px}
    h1{margin:0 0 6px 0}
    .muted{color:var(--muted);font-weight:700}
    .total{font-size:28px;font-weight:900;margin:18px 0;color:var(--blue)}
    .grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:14px}
    @media(max-width:720px){.grid{grid-template-columns:1fr}}
    .opt{border:1px solid rgba(16,24,40,.12);border-radius:16px;padding:14px;display:flex;gap:12px;align-items:center}
    .paytype{margin-top:14px;border:1px solid rgba(16,24,40,.12);border-radius:16px;padding:14px}
    .row{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:10px}
    input[type="number"]{padding:10px 12px;border-radius:12px;border:1px solid rgba(16,24,40,.12);width:180px;font-weight:800}
    .btn{width:100%;margin-top:14px;padding:14px 18px;border:none;border-radius:999px;background:var(--gold);color:var(--blue);font-weight:900;cursor:pointer}
    .flash{background:#eef3ff;border:1px solid rgba(11,42,85,.2);padding:10px 12px;border-radius:12px;margin:12px 0;font-weight:800}
    .pill{display:inline-block;padding:6px 10px;border-radius:999px;background:#eef3f7;font-weight:900;font-size:12px}
  </style>
</head>
<body>
<div class="wrap">
  <div class="card">
    <h1>💳 Paiement de la réservation</h1>
    <div class="muted">Réservation #<?= $id_reservation ?> <span class="pill">Reste à payer : <?= money_fcfa($reste) ?></span></div>

    <?php if($flash !== ''): ?><div class="flash"><?= htmlspecialchars($flash) ?></div><?php endif; ?>

    <div class="total">Total : <?= money_fcfa($total_a_payer) ?></div>
    <div class="muted">Chambre: <?= money_fcfa($total_chambre) ?> • Services: <?= money_fcfa($services_total) ?> • Déjà payé: <?= money_fcfa($paid_amount) ?></div>

    <form method="post">
      <div class="grid">
        <label class="opt"><input type="radio" name="methode" value="MTN" required><strong>MTN Mobile Money</strong></label>
        <label class="opt"><input type="radio" name="methode" value="OM" required><strong>Orange Money</strong></label>
        <label class="opt"><input type="radio" name="methode" value="CASH" required><strong>Payer sur place à l’hôtel</strong></label>
      </div>

      <div class="paytype">
        <strong>Type de paiement</strong>
        <div class="row">
          <label><input type="radio" name="pay_type" value="FULL" checked> <b>Payer la totalité</b></label>
          <label><input type="radio" name="pay_type" value="DEPOSIT"> <b>Payer un acompte</b> (avance)</label>
        </div>

        <div class="row">
          <span class="muted">Montant acompte :</span>
          <input type="number" name="deposit_amount" min="0" step="100" placeholder="ex: 20000">
          <span class="muted">(max: <?= money_fcfa($reste) ?>)</span>
        </div>
      </div>

      <button class="btn" type="submit">Continuer →</button>
    </form>
  </div>
</div>
</body>
</html>
