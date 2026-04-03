<?php
declare(strict_types=1);
session_start();

define('BASE_URL', '/GUERRA_PALACE');

/* DB */
$configPath = __DIR__ . "/../config/bd.php";
if (!file_exists($configPath)) $configPath = __DIR__ . "/../config/db.php";
if (!file_exists($configPath)) die("Erreur : bd.php / db.php introuvable.");
require_once $configPath;

/* Sécurité ADMIN */
if (!isset($_SESSION['user']) || (($_SESSION['user']['role'] ?? '') !== 'ADMIN')) {
  header("Location: " . BASE_URL . "/public/auth/login.php");
  exit;
}

/* Helpers */
function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

function normMode(?string $mode, ?string $methodeFallback): string {
  $m = strtoupper(trim((string)($mode ?: $methodeFallback ?: '')));
  if ($m === '') $m = 'OM';
  // harmonisation fréquente
  if ($m === 'ORANGE' || $m === 'ORANGE MONEY') $m = 'OM';
  if ($m === 'MTN' || $m === 'MTN MOMO' || $m === 'MOBILE MONEY') $m = 'MOMO';
  return $m;
}

function badge(string $text, string $type): string {
  return '<span class="badge b-' . h($type) . '">' . h($text) . '</span>';
}

function badgeStatut(string $statut): string {
  $s = strtoupper(trim($statut));
  return match($s) {
    'PAYE'     => badge('PAYÉ', 'ok'),
    'AVANCE'   => badge('AVANCE', 'warn'),
    'NON_PAYE' => badge('NON PAYÉ', 'bad'),
    default    => badge($s, 'muted'),
  };
}

function badgeMode(string $mode): string {
  return match($mode) {
    'OM'   => badge('OM', 'info'),
    'MOMO' => badge('MOMO', 'purple'),
    'CASH' => badge('CASH', 'muted'),
    'CARTE'=> badge('CARTE', 'dark'),
    default=> badge($mode, 'muted'),
  };
}

/* Action update statut */
$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $id_paiement = (int)($_POST['id_paiement'] ?? 0);
  $action = strtolower(trim($_POST['action'] ?? ''));

  if ($id_paiement > 0) {
    $st = $pdo->prepare("SELECT montant_total, montant_paye FROM paiements WHERE id_paiement=? LIMIT 1");
    $st->execute([$id_paiement]);
    $pay = $st->fetch(PDO::FETCH_ASSOC);

    if ($pay) {
      $total = (float)$pay['montant_total'];
      $paye  = (float)$pay['montant_paye'];

      if ($action === 'set_paye') {
        $paye = $total;
        $reste = 0.0;
        $statut = 'PAYE';
      } elseif ($action === 'set_nonpaye') {
        $paye = 0.0;
        $reste = $total;
        $statut = 'NON_PAYE';
      } elseif ($action === 'set_avance') {
        $reste = max(0.0, $total - $paye);
        $statut = ($paye > 0 && $reste > 0) ? 'AVANCE' : (($reste <= 0) ? 'PAYE' : 'NON_PAYE');
      } else {
        $statut = null;
      }

      if ($statut !== null) {
        $up = $pdo->prepare("UPDATE paiements SET montant_paye=?, reste=?, statut=?, created_at=NOW() WHERE id_paiement=?");
        $up->execute([
          number_format($paye, 2, '.', ''),
          number_format($reste, 2, '.', ''),
          $statut,
          $id_paiement
        ]);
        $flash = "✅ Paiement #{$id_paiement} mis à jour.";
      }
    } else {
      $flash = "❌ Paiement introuvable.";
    }
  } else {
    $flash = "❌ ID paiement invalide.";
  }
}

/* Filtres */
$statut = trim($_GET['statut'] ?? '');
$q      = trim($_GET['q'] ?? '');

$where = [];
$params = [];

if ($statut !== '') { $where[] = "p.statut=?"; $params[] = $statut; }

if ($q !== '') {
  $where[] = "(c.nom LIKE ? OR c.prenom LIKE ? OR c.email LIKE ? OR c.telephone LIKE ? OR ch.code LIKE ?)";
  $like = "%{$q}%";
  array_push($params, $like, $like, $like, $like, $like);
}

$whereSql = $where ? "WHERE " . implode(" AND ", $where) : "";

/* Stats */
$stStats = $pdo->query("
  SELECT
    COALESCE(SUM(montant_paye),0) total_encaisse,
    COALESCE(SUM(reste),0) total_reste,
    SUM(CASE WHEN statut='PAYE' THEN 1 ELSE 0 END) nb_paye,
    SUM(CASE WHEN statut='AVANCE' THEN 1 ELSE 0 END) nb_avance,
    SUM(CASE WHEN statut='NON_PAYE' THEN 1 ELSE 0 END) nb_nonpaye
  FROM paiements
");
$stats = $stStats->fetch(PDO::FETCH_ASSOC);

/* Liste */
$sql = "
SELECT
  p.id_paiement, p.id_reservation,
  p.montant_total, p.montant_paye, p.reste,
  p.mode_paiement, p.statut, p.reference, p.created_at,
  p.methode, -- ancien champ (fallback)
  c.nom, c.prenom, c.email, c.telephone,
  ch.code AS chambre_code, ch.type AS chambre_type
FROM paiements p
JOIN reservations r ON r.id_reservation = p.id_reservation
JOIN clients c      ON c.id_client = r.id_client
JOIN chambres ch    ON ch.id_chambre = r.id_chambre
{$whereSql}
ORDER BY p.created_at DESC, p.id_paiement DESC
LIMIT 300
";
$st = $pdo->prepare($sql);
$st->execute($params);
$paiements = $st->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin — Paiements</title>
<style>
  :root{
    --bg:#f4f6fb; --card:#ffffff; --text:#0f172a; --muted:#64748b;
    --line:#e5e7eb; --shadow:0 10px 28px rgba(2,6,23,.08);
    --radius:16px;
  }
  *{box-sizing:border-box}
  body{margin:0; font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial; background:var(--bg); color:var(--text);}
  .wrap{max-width:1200px; margin:0 auto; padding:20px;}
  .topbar{display:flex; justify-content:space-between; align-items:flex-end; gap:12px; flex-wrap:wrap;}
  h1{margin:0; font-size:22px}
  .sub{color:var(--muted); font-size:13px; margin-top:4px}
  .right{color:var(--muted); font-size:13px}

  .flash{margin:14px 0; padding:12px 14px; background:#ecfeff; border:1px solid #a5f3fc; border-radius:12px; color:#155e75;}
  .cards{display:grid; grid-template-columns:repeat(5,1fr); gap:12px; margin:16px 0;}
  .card{background:var(--card); border:1px solid var(--line); border-radius:var(--radius); box-shadow:var(--shadow); padding:14px;}
  .card .k{font-size:12px; color:var(--muted); text-transform:uppercase; letter-spacing:.6px; font-weight:800}
  .card .v{font-size:20px; font-weight:900; margin-top:6px}

  .toolbar{display:flex; gap:10px; align-items:center; flex-wrap:wrap; margin:10px 0 14px;}
  .btn{border:1px solid var(--line); background:var(--card); padding:10px 12px; border-radius:12px; cursor:pointer; text-decoration:none; color:var(--text); font-weight:800; box-shadow:var(--shadow);}
  .btn.active{outline:2px solid rgba(2,6,23,.12)}
  .search{flex:1; min-width:260px; display:flex; gap:8px; align-items:center;}
  .search input{width:100%; padding:11px 12px; border-radius:12px; border:1px solid var(--line); background:var(--card); box-shadow:var(--shadow);}
  .iconbtn{width:44px; height:44px; display:grid; place-items:center}

  .tableWrap{background:var(--card); border:1px solid var(--line); border-radius:var(--radius); box-shadow:var(--shadow); overflow:hidden;}
  table{width:100%; border-collapse:collapse;}
  thead th{position:sticky; top:0; background:#fbfdff; border-bottom:1px solid var(--line); padding:12px; text-align:left; font-size:12px; color:var(--muted); text-transform:uppercase; letter-spacing:.6px;}
  tbody td{padding:14px 12px; border-bottom:1px solid var(--line); vertical-align:top;}
  tbody tr:hover{background:#f8fafc}
  .client b{display:block}
  .small{font-size:12px; color:var(--muted); margin-top:3px}
  .money{font-weight:900}
  .actions form{display:flex; gap:8px; flex-wrap:wrap}
  .mini{border:1px solid var(--line); background:#0f172a; color:#fff; padding:9px 10px; border-radius:10px; font-weight:900; cursor:pointer}
  .mini.alt{background:#ffffff; color:#0f172a}
  .mini:hover{filter:brightness(1.05)}
  .badge{display:inline-block; padding:6px 10px; border-radius:999px; font-size:12px; font-weight:900; border:1px solid var(--line); background:#f1f5f9;}
  .b-ok{background:#dcfce7; border-color:#86efac; color:#166534}
  .b-warn{background:#ffedd5; border-color:#fdba74; color:#9a3412}
  .b-bad{background:#fee2e2; border-color:#fca5a5; color:#991b1b}
  .b-info{background:#dbeafe; border-color:#93c5fd; color:#1e40af}
  .b-purple{background:#ede9fe; border-color:#c4b5fd; color:#5b21b6}
  .b-muted{background:#f1f5f9; border-color:#e2e8f0; color:#334155}
  .b-dark{background:#0f172a; border-color:#0f172a; color:#fff}

  @media (max-width:1100px){ .cards{grid-template-columns:repeat(2,1fr)} }
</style>
</head>
<body>
<div class="wrap">

  <div class="topbar">
    <div>
      <h1>💳 Paiements — Admin</h1>
      <div class="sub">La Guerra Palace • suivi des paiements clients</div>
    </div>
    <div class="right">Connecté : <b><?= h(($_SESSION['user']['nom'] ?? $_SESSION['user']['email'] ?? 'Admin')) ?></b></div>
  </div>

  <?php if ($flash): ?><div class="flash"><?= h($flash) ?></div><?php endif; ?>

  <div class="cards">
    <div class="card"><div class="k">Total encaissé</div><div class="v"><?= number_format((float)$stats['total_encaisse'], 0, ',', ' ') ?> FCFA</div></div>
    <div class="card"><div class="k">Total reste</div><div class="v"><?= number_format((float)$stats['total_reste'], 0, ',', ' ') ?> FCFA</div></div>
    <div class="card"><div class="k">Payés</div><div class="v"><?= (int)$stats['nb_paye'] ?></div></div>
    <div class="card"><div class="k">Avances</div><div class="v"><?= (int)$stats['nb_avance'] ?></div></div>
    <div class="card"><div class="k">Non payés</div><div class="v"><?= (int)$stats['nb_nonpaye'] ?></div></div>
  </div>

  <?php
    $base = "admin_paiement.php";
    $btnAll = ($statut==='') ? 'active' : '';
    $btnP   = ($statut==='PAYE') ? 'active' : '';
    $btnA   = ($statut==='AVANCE') ? 'active' : '';
    $btnN   = ($statut==='NON_PAYE') ? 'active' : '';
  ?>

  <div class="toolbar">
    <a class="btn <?= $btnAll ?>" href="<?= h($base) ?>">Tous</a>
    <a class="btn <?= $btnP ?>" href="<?= h($base) ?>?statut=PAYE">✅ Payés</a>
    <a class="btn <?= $btnA ?>" href="<?= h($base) ?>?statut=AVANCE">⏳ Avances</a>
    <a class="btn <?= $btnN ?>" href="<?= h($base) ?>?statut=NON_PAYE">❌ Non payés</a>

    <form class="search" method="get" action="<?= h($base) ?>">
      <?php if ($statut !== ''): ?><input type="hidden" name="statut" value="<?= h($statut) ?>"><?php endif; ?>
      <input type="text" name="q" placeholder="Rechercher client, email, téléphone, chambre..." value="<?= h($q) ?>">
      <button class="btn iconbtn" type="submit">🔎</button>
    </form>
  </div>

  <div class="tableWrap">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Client</th>
          <th>Chambre</th>
          <th>Total</th>
          <th>Payé</th>
          <th>Reste</th>
          <th>Mode</th>
          <th>Statut</th>
          <th>Date</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$paiements): ?>
        <tr><td colspan="10" style="padding:16px; color:#64748b;">Aucun paiement trouvé.</td></tr>
      <?php else: ?>
        <?php foreach ($paiements as $p): ?>
          <?php $mode = normMode($p['mode_paiement'] ?? null, $p['methode'] ?? null); ?>
          <tr>
            <td><b>#<?= (int)$p['id_paiement'] ?></b><div class="small">Resv: <?= (int)$p['id_reservation'] ?></div></td>
            <td class="client">
              <b><?= h(($p['prenom'] ?? '').' '.($p['nom'] ?? '')) ?></b>
              <div class="small"><?= h((string)$p['email']) ?> • <?= h((string)$p['telephone']) ?></div>
            </td>
            <td><b><?= h((string)$p['chambre_code']) ?></b><div class="small"><?= h((string)$p['chambre_type']) ?></div></td>
            <td class="money"><?= number_format((float)$p['montant_total'], 0, ',', ' ') ?> FCFA</td>
            <td><?= number_format((float)$p['montant_paye'], 0, ',', ' ') ?> FCFA</td>
            <td class="money"><?= number_format((float)$p['reste'], 0, ',', ' ') ?> FCFA</td>
            <td><?= badgeMode($mode) ?></td>
            <td><?= badgeStatut((string)$p['statut']) ?></td>
            <td class="small"><?= h((string)$p['created_at']) ?></td>
            <td class="actions">
              <form method="post" action="<?= h($base) ?>">
                <input type="hidden" name="id_paiement" value="<?= (int)$p['id_paiement'] ?>">
                <button class="mini" name="action" value="set_paye" type="submit">PAYÉ</button>
                <button class="mini alt" name="action" value="set_avance" type="submit">AVANCE</button>
                <button class="mini alt" name="action" value="set_nonpaye" type="submit">NON PAYÉ</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </div>

</div>
</body>
</html>
