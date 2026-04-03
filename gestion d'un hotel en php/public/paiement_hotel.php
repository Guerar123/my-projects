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

$id_reservation = (int)($_GET['id_reservation'] ?? 0);
if ($id_reservation <= 0) die("Réservation invalide.");

/* 1) Reservation totals */
$st = $pdo->prepare("SELECT id_reservation, total_final, paid_amount FROM reservations WHERE id_reservation=? LIMIT 1");
$st->execute([$id_reservation]);
$res = $st->fetch(PDO::FETCH_ASSOC);
if(!$res) die("Réservation introuvable.");

$total_chambre = (float)($res['total_final'] ?? 0);
$paid_amount   = (float)($res['paid_amount'] ?? 0);

/* 2) Services total (si la table existe) */
$services_total = 0.0;
try{
  $stS = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM reservation_services WHERE id_reservation=?");
  $stS->execute([$id_reservation]);
  $services_total = (float)$stS->fetchColumn();
}catch(Throwable $e){ $services_total = 0.0; }

$total_all = $total_chambre + $services_total;
$reste = max(0.0, $total_all - $paid_amount);

/* 3) POST => confirmer sur place */
if($_SERVER['REQUEST_METHOD'] === 'POST'){
  try{
    $pdo->beginTransaction();

    $reference = "HOTEL-" . date("YmdHis") . "-" . random_int(100,999);

    // (A) On enregistre un paiement "sur place" cohérent avec l'admin
    // 1 paiement par réservation: INSERT si inexistant, sinon UPDATE
    $stE = $pdo->prepare("SELECT id_paiement FROM paiements WHERE id_reservation=? LIMIT 1");
    $stE->execute([$id_reservation]);
    $exist = $stE->fetch(PDO::FETCH_ASSOC);

    $mode_paiement = 'CASH';
    $statut = 'NON_PAYE'; // car pas payé en ligne (reste > 0)

    if ($exist) {
      $pdo->prepare("
        UPDATE paiements
        SET montant_total = ?,
            montant_paye  = ?,
            reste         = ?,
            mode_paiement = ?,
            statut        = ?,
            reference     = ?,
            created_at    = NOW()
        WHERE id_reservation = ?
      ")->execute([
        $total_all,
        $paid_amount,
        $reste,
        $mode_paiement,
        $statut,
        $reference,
        $id_reservation
      ]);
    } else {
      // On garde aussi les anciens champs methode/montant si tu veux (compat)
      $pdo->prepare("
        INSERT INTO paiements (id_reservation, montant_total, montant_paye, reste, mode_paiement, statut, reference, methode, montant)
        VALUES (?,?,?,?,?,?,?,?,?)
      ")->execute([
        $id_reservation,
        $total_all,
        $paid_amount,
        $reste,
        $mode_paiement,
        $statut,
        $reference,
        'CASH_ON_ARRIVAL',
        $reste
      ]);
    }

    // (B) Update reservation (ton système)
    $pdo->prepare("
      UPDATE reservations
      SET payment_status=?, paid_amount=?
      WHERE id_reservation=?
    ")->execute(['PAY_ON_ARRIVAL', $paid_amount, $id_reservation]);

    $pdo->commit();

    $_SESSION['flash'] = "🕒 Paiement prévu à l’hôtel. Statut: À PAYER SUR PLACE.";
    header("Location: " . BASE_URL . "/public/facture.php?id_reservation=".$id_reservation);
    exit;

  }catch(Throwable $e){
    if($pdo->inTransaction()) $pdo->rollBack();
    $_SESSION['flash_error'] = "Erreur : ".$e->getMessage();
    header("Location: " . BASE_URL . "/public/paiement_hotel.php?id_reservation=".$id_reservation);
    exit;
  }
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Paiement à l'hôtel</title>
<style>
  body{margin:0;font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial;background:#f4f6fb;color:#0f172a}
  .wrap{max-width:780px;margin:60px auto;padding:0 16px}
  .card{background:#fff;border:1px solid #e5e7eb;border-radius:18px;padding:18px;box-shadow:0 20px 60px rgba(2,6,23,.08)}
  .btn{width:100%;padding:14px;border:none;border-radius:999px;background:#f2c300;color:#0b2a55;font-weight:900;cursor:pointer;margin-top:14px}
  .muted{color:#64748b;font-weight:700}
  a{color:#0f172a;font-weight:900}
</style>
</head>
<body>
<div class="wrap">
  <div class="card">
    <h2>🏨 Paiement à l’hôtel</h2>
    <p class="muted">Réservation #<?= (int)$id_reservation ?> — Montant restant : <?= number_format($reste,0,',',' ') ?> FCFA</p>
    <p class="muted">La facture affichera : <b>À PAYER SUR PLACE</b>.</p>

    <form method="post">
      <button class="btn" type="submit">✅ Confirmer paiement sur place</button>
    </form>

    <p style="margin-top:14px">
      <a href="<?= h(BASE_URL) ?>/public/paiement.php?id_reservation=<?= (int)$id_reservation ?>">
        ← Retour choix paiement
      </a>
    </p>
  </div>
</div>
</body>
</html>
