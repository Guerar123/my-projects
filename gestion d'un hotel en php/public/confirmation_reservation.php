<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/../config/bd.php';

function base_url_root(): string {
  $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
  $root = str_replace('\\', '/', dirname($dir));
  return $root === '/' ? '' : $root;
}
define('BASE_URL', base_url_root());

$error = trim($_GET['error'] ?? '');
$id_reservation = (int)($_GET['id_reservation'] ?? 0);

/* ✅ 1) Si on a error => on affiche et on stop (pas de redirect) */
if ($error !== '') {
  ?>
  <!doctype html>
  <html lang="fr">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Réservation — La Guerra Palace</title>
    <style>
      body{margin:0;font-family:Arial,Helvetica,sans-serif;background:#f6f8fb}
      .wrap{max-width:900px;margin:40px auto;padding:0 16px}
      .card{background:#fff;border:1px solid rgba(16,24,40,.1);border-radius:18px;padding:18px;box-shadow:0 12px 40px rgba(12,24,40,.08)}
      .btn{display:inline-block;margin-top:12px;padding:12px 16px;border-radius:999px;background:#0b2a55;color:#fff;text-decoration:none;font-weight:900}
      .muted{color:#475569;font-weight:700}
      h2{margin:0 0 8px 0;color:#8a1f1f}
    </style>
  </head>
  <body>
    <div class="wrap">
      <div class="card">
        <h2>❌ Réservation non validée</h2>
        <p class="muted"><?= htmlspecialchars($error) ?></p>
        <a class="btn" href="<?= BASE_URL ?>/public/reservation.php">↩ Retour</a>
      </div>
    </div>
  </body>
  </html>
  <?php
  exit;
}

/* ✅ 2) Si pas d'id => afficher erreur (PAS de redirect) */
if ($id_reservation <= 0) {
  $error = "Réservation invalide ou lien incomplet.";
  header("Location: " . BASE_URL . "/public/confirmation_reservation.php?error=" . urlencode($error));
  exit;
}

/* ✅ récupérer la réservation */
$sql = "
  SELECT r.*, ch.type AS chambre_type, ch.prix_nuit
  FROM reservations r
  LEFT JOIN chambres ch ON ch.id_chambre = r.id_chambre
  WHERE r.id_reservation = ?
  LIMIT 1
";
$st = $pdo->prepare($sql);
$st->execute([$id_reservation]);
$reservation = $st->fetch(PDO::FETCH_ASSOC);

if (!$reservation) {
  header("Location: " . BASE_URL . "/public/confirmation_reservation.php?error=" . urlencode("Réservation introuvable."));
  exit;
}

/* ✅ calculs */
$dt1 = new DateTime((string)$reservation['date_debut']);
$dt2 = new DateTime((string)$reservation['date_fin']);
$nuits = max(1, (int)$dt1->diff($dt2)->days);

$total_base = (float)($reservation['total_base'] ?? 0);
$remise_pct = (int)($reservation['remise_pct'] ?? 0);
$remise_montant = (float)($reservation['remise_montant'] ?? 0);
$total_final = (float)($reservation['total_final'] ?? ($reservation['total'] ?? 0));

function money_fcfa(float $x): string {
  return number_format($x, 0, ',', ' ') . " FCFA";
}

$statut = strtoupper((string)($reservation['statut'] ?? 'PENDING'));
$status_class = match($statut){
  'CONFIRMED' => 'ok',
  'CHECKED_IN' => 'info',
  'CANCELLED' => 'bad',
  default => 'warn'
};

$type_affiche = (string)($reservation['type'] ?? ($reservation['chambre_type'] ?? '—'));
$nb_personnes = (int)($reservation['nb_personnes'] ?? 1);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Confirmation - La Guerra Palace</title>
  <style>
    :root{
      --blue:#0b2a55; --blue2:#123868; --gold:#f2c300; --bg:#f6f8fb;
      --text:#1c2d3f; --muted:#6b7a90; --card:#ffffff;
      --shadow: 0 20px 60px rgba(12, 24, 40, 0.12); --radius: 18px;
    }
    *{box-sizing:border-box}
    body{margin:0;font-family:Arial,Helvetica,sans-serif;background:var(--bg);color:var(--text)}
    .wrap{max-width:980px;margin:56px auto;padding:0 16px}
    .card{background:var(--card);border-radius:var(--radius);box-shadow:var(--shadow);overflow:hidden}
    .topbar{background:linear-gradient(135deg, rgba(11,42,85,1), rgba(18,56,104,1));padding:24px 22px;color:#fff}
    .titleRow{display:flex;align-items:center;gap:14px}
    .check{width:46px;height:46px;border-radius:12px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.18);display:grid;place-items:center}
    .check svg{width:28px;height:28px;stroke:var(--gold);stroke-width:3;fill:none;stroke-linecap:round;stroke-linejoin:round}
    .content{padding:26px 22px 22px}
    .grid{display:grid;grid-template-columns:1.2fr .8fr;gap:18px;margin-top:18px}
    @media(max-width:900px){.grid{grid-template-columns:1fr}}
    .panel{background:#fff;border:1px solid rgba(16,24,40,0.08);border-radius:16px;padding:18px}
    .sectionTitle{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px}
    .pill{display:inline-flex;align-items:center;gap:8px;padding:8px 12px;border-radius:999px;font-weight:700;font-size:12px;border:1px solid rgba(16,24,40,.08);background:#f8fafc}
    .dot{width:8px;height:8px;border-radius:50%;background:#f59e0b}
    .pill.ok .dot{background:#22c55e}
    .pill.info .dot{background:#38bdf8}
    .pill.bad .dot{background:#ef4444}
    .dlist{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
    @media(max-width:560px){.dlist{grid-template-columns:1fr}}
    .ditem{border:1px solid rgba(16,24,40,.08);border-radius:14px;padding:12px;background:linear-gradient(180deg,#fff,#fbfcff)}
    .k{font-size:12px;color:var(--muted);margin-bottom:6px}
    .v{font-weight:900}
    .price{display:grid;gap:10px}
    .row{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 12px;border-radius:12px;background:#f8fafc;border:1px solid rgba(16,24,40,.06)}
    .row strong{font-size:14px;color:var(--muted)}
    .row span{font-weight:900}
    .row.total{background:linear-gradient(135deg, rgba(242,195,0,.18), rgba(11,42,85,.06));border-color: rgba(242,195,0,.35)}
    .cta{margin-top:18px;display:flex;gap:12px;flex-wrap:wrap;justify-content:center}
    .btn{display:inline-flex;align-items:center;justify-content:center;gap:10px;padding:14px 20px;border-radius:999px;font-weight:900;text-decoration:none;border:1px solid rgba(16,24,40,.12);transition:.2s}
    .btn-primary{background:var(--gold);color:var(--blue);border-color: rgba(242,195,0,.7)}
    .btn-ghost{background:#fff;color:var(--blue)}
    .btn:hover{transform:translateY(-2px)}
    .hint{margin-top:10px;text-align:center;color:var(--muted);font-size:13px}
  </style>
</head>
<body>
<div class="wrap">
  <div class="card">
    <div class="topbar">
      <div class="titleRow">
        <div class="check" aria-hidden="true">
          <svg viewBox="0 0 24 24"><path d="M20 6L9 17l-5-5"></path></svg>
        </div>
        <div>
          <h1 style="margin:0;font-size:28px">Réservation confirmée !</h1>
          <p style="margin:6px 0 0;opacity:.92">Votre réservation à <strong>La Guerra Palace</strong> est bien enregistrée. Vous pouvez maintenant personnaliser votre séjour.</p>
        </div>
      </div>
    </div>

    <div class="content">
      <div class="grid">
        <div class="panel">
          <div class="sectionTitle">
            <h3 style="margin:0">📌 Détails de la réservation</h3>
            <span class="pill <?= $status_class ?>"><i class="dot"></i> <?= htmlspecialchars($statut) ?></span>
          </div>

          <div class="dlist">
            <div class="ditem"><div class="k">ID réservation</div><div class="v">#<?= $id_reservation ?></div></div>
            <div class="ditem"><div class="k">Type de chambre</div><div class="v"><?= htmlspecialchars($type_affiche) ?></div></div>
            <div class="ditem"><div class="k">Date d’arrivée</div><div class="v"><?= htmlspecialchars((string)$reservation['date_debut']) ?></div></div>
            <div class="ditem"><div class="k">Date de départ</div><div class="v"><?= htmlspecialchars((string)$reservation['date_fin']) ?></div></div>
            <div class="ditem"><div class="k">Nuits</div><div class="v"><?= $nuits ?></div></div>
            <div class="ditem"><div class="k">Nombre de personnes</div><div class="v"><?= $nb_personnes ?></div></div>
          </div>
        </div>

        <div class="panel">
          <div class="sectionTitle"><h3 style="margin:0">💳 Récapitulatif</h3></div>

          <div class="price">
            <div class="row"><strong>Total de base</strong><span><?= money_fcfa($total_base) ?></span></div>
            <div class="row"><strong>Remise (<?= $remise_pct ?>%)</strong><span>- <?= money_fcfa($remise_montant) ?></span></div>
            <div class="row total"><strong>Total à payer</strong><span><?= money_fcfa($total_final) ?></span></div>
          </div>

          <div class="hint">Ajoutez tourisme, transport, photo (Ned Studio) et goodies personnalisés pour rendre votre sejour specials et inoubliable .</div>
        </div>
      </div>

      <div class="cta">
        <a class="btn btn-primary" href="<?= BASE_URL ?>/public/experiences.php?id_reservation=<?= $id_reservation ?>">✨ Personnaliser mon séjour</a>
        <a class="btn btn-ghost" href="<?= BASE_URL ?>/public/facture.php?id_reservation=<?= $id_reservation ?>" target="_blank">🧾 Voir la facture</a>
        <a class="btn btn-ghost" href="<?= BASE_URL ?>/public/paiement.php?id_reservation=<?= $id_reservation ?>">💳 Payer maintenant</a>
        <a class="btn btn-ghost" href="<?= BASE_URL ?>/public/home.php">← Retour à l’accueil</a>
      </div>

    </div>
  </div>
</div>
</body>
</html>
