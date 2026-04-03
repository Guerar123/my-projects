<?php
declare(strict_types=1);
session_start();

define('BASE_URL', '/GUERRA_PALACE');

/* ===== Sécurité ADMIN ===== */
if (!isset($_SESSION['user']) || (($_SESSION['user']['role'] ?? '') !== 'ADMIN')) {
  header("Location: " . BASE_URL . "/public/auth/login.php");
  exit;
}

/* ===== DB ===== */
$configPath = __DIR__ . "/../config/bd.php";
if (!file_exists($configPath)) $configPath = __DIR__ . "/../config/db.php";
if (!file_exists($configPath)) die("Erreur : bd.php / db.php introuvable.");
require_once $configPath;

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

/* ===== Action Approve/Reject ===== */
$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $id_avis = (int)($_POST['id_avis'] ?? 0);
  $action  = strtolower(trim($_POST['action'] ?? ''));

  if ($id_avis <= 0) {
    $flash = "❌ ID avis invalide.";
  } else {
    $newStatus = null;
    if ($action === 'approve') $newStatus = 'APPROVED';
    if ($action === 'reject')  $newStatus = 'REJECTED';

    if ($newStatus === null) {
      $flash = "❌ Action invalide.";
    } else {
      $st = $pdo->prepare("UPDATE avis SET statut=? WHERE id_avis=?");
      $st->execute([$newStatus, $id_avis]);
      $flash = "✅ Avis #{$id_avis} mis à jour : {$newStatus}.";
    }
  }
}

/* ===== Filtres ===== */
$statut = strtoupper(trim($_GET['statut'] ?? 'PENDING')); // par défaut PENDING
$allowed = ['PENDING','APPROVED','REJECTED','ALL'];
if (!in_array($statut, $allowed, true)) $statut = 'PENDING';

$q = trim($_GET['q'] ?? '');

$where = [];
$params = [];

if ($statut !== 'ALL') {
  $where[] = "a.statut = ?";
  $params[] = $statut;
}

if ($q !== '') {
  $where[] = "(c.nom LIKE ? OR c.prenom LIKE ? OR a.commentaire LIKE ?)";
  $like = "%{$q}%";
  array_push($params, $like, $like, $like);
}

$whereSql = $where ? "WHERE " . implode(" AND ", $where) : "";

/* ===== Stats ===== */
$stStats = $pdo->query("
  SELECT
    SUM(CASE WHEN statut='PENDING' THEN 1 ELSE 0 END) AS nb_pending,
    SUM(CASE WHEN statut='APPROVED' THEN 1 ELSE 0 END) AS nb_approved,
    SUM(CASE WHEN statut='REJECTED' THEN 1 ELSE 0 END) AS nb_rejected
  FROM avis
");
$stats = $stStats->fetch(PDO::FETCH_ASSOC) ?: ['nb_pending'=>0,'nb_approved'=>0,'nb_rejected'=>0];

/* ===== Liste des avis ===== */
$sql = "
SELECT
  a.id_avis, a.note, a.commentaire, a.statut, a.created_at, a.id_reservation,
  c.id_client, c.nom, c.prenom, c.email, c.telephone
FROM avis a
JOIN clients c ON c.id_client = a.id_client
{$whereSql}
ORDER BY a.created_at DESC, a.id_avis DESC
LIMIT 300
";
$st = $pdo->prepare($sql);
$st->execute($params);
$avis = $st->fetchAll(PDO::FETCH_ASSOC);

/* ===== UI helpers ===== */
function badgeStatut(string $s): string {
  $s = strtoupper(trim($s));
  $class = match($s) {
    'APPROVED' => 'ok',
    'REJECTED' => 'bad',
    default    => 'warn'
  };
  return '<span class="badge ' . $class . '">' . h($s) . '</span>';
}

function stars(int $note): string {
  $note = max(1, min(5, $note));
  return str_repeat("⭐", $note) . '<span class="muted"> (' . $note . '/5)</span>';
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin • Reviews</title>
<style>
  body{margin:0;font-family:system-ui;background:#0b1220;color:#eaf0ff}
  .layout{display:flex}
  .content{flex:1;padding:20px}
  .top{display:flex;justify-content:space-between;align-items:flex-end;gap:12px;flex-wrap:wrap}
  h2{margin:0;font-size:24px}
  .sub{opacity:.75;margin-top:4px;font-size:13px}

  .flash{margin:14px 0;padding:10px 12px;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);border-radius:14px}

  .cards{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin:14px 0}
  .card{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);border-radius:18px;padding:14px}
  .k{font-size:12px;letter-spacing:.6px;text-transform:uppercase;opacity:.75;font-weight:800}
  .v{font-size:20px;font-weight:900;margin-top:6px}

  .toolbar{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin:12px 0}
  .btn{display:inline-flex;align-items:center;gap:8px;padding:10px 12px;border-radius:12px;border:1px solid rgba(255,255,255,.12);background:rgba(255,255,255,.06);color:#eaf0ff;text-decoration:none;font-weight:900}
  .btn.active{outline:2px solid rgba(255,255,255,.18)}
  .search{flex:1;min-width:260px;display:flex;gap:8px;align-items:center}
  .search input{width:100%;padding:11px 12px;border-radius:12px;border:1px solid rgba(255,255,255,.12);background:#0b1220;color:#eaf0ff}
  .iconbtn{width:44px;height:44px;display:grid;place-items:center}

  .table{width:100%;border-collapse:separate;border-spacing:0 10px}
  thead th{font-size:12px;text-transform:uppercase;letter-spacing:.6px;opacity:.75;text-align:left;padding:0 10px}
  tbody tr{background:rgba(255,255,255,.06)}
  tbody td{padding:14px 10px;border-top:1px solid rgba(255,255,255,.12);border-bottom:1px solid rgba(255,255,255,.12);vertical-align:top}
  tbody tr td:first-child{border-left:1px solid rgba(255,255,255,.12);border-top-left-radius:14px;border-bottom-left-radius:14px}
  tbody tr td:last-child{border-right:1px solid rgba(255,255,255,.12);border-top-right-radius:14px;border-bottom-right-radius:14px}

  .muted{opacity:.75;font-size:12px}
  .comment{max-width:520px;white-space:pre-wrap;line-height:1.35}
  .badge{display:inline-block;padding:6px 10px;border-radius:999px;font-size:12px;font-weight:900;border:1px solid rgba(255,255,255,.14)}
  .ok{background:rgba(38,204,124,.14);border-color:rgba(38,204,124,.30);color:#38cc7c}
  .warn{background:rgba(255,170,0,.14);border-color:rgba(255,170,0,.30);color:#ffb000}
  .bad{background:rgba(255,80,80,.14);border-color:rgba(255,80,80,.30);color:#ff6a6a}

  .actions form{display:flex;gap:8px;flex-wrap:wrap}
  .mini{padding:9px 10px;border-radius:10px;font-weight:900;font-size:12px;border:1px solid rgba(255,255,255,.12);background:#0b1220;color:#eaf0ff;cursor:pointer}
  .mini.approve{background:rgba(38,204,124,.18);border-color:rgba(38,204,124,.35)}
  .mini.reject{background:rgba(255,80,80,.18);border-color:rgba(255,80,80,.35)}
  .mini:hover{filter:brightness(1.08)}
  @media(max-width:1100px){ .cards{grid-template-columns:1fr} .comment{max-width:100%} }
</style>
</head>
<body>
<div class="layout">
  <?php require __DIR__ . '/_admin_sidebar.php'; ?>

  <main class="content">

    <div class="top">
      <div>
        <h2>⭐ Reviews</h2>
        <div class="sub">Avis clients — validation avant affichage (anti-fake)</div>
      </div>
      <div class="muted">Connecté : <b><?= h(($_SESSION['user']['nom'] ?? $_SESSION['user']['email'] ?? 'Admin')) ?></b></div>
    </div>

    <?php if ($flash): ?><div class="flash"><?= h($flash) ?></div><?php endif; ?>

    <div class="cards">
      <div class="card"><div class="k">Pending</div><div class="v"><?= (int)$stats['nb_pending'] ?></div></div>
      <div class="card"><div class="k">Approved</div><div class="v"><?= (int)$stats['nb_approved'] ?></div></div>
      <div class="card"><div class="k">Rejected</div><div class="v"><?= (int)$stats['nb_rejected'] ?></div></div>
    </div>

    <?php
      $base = "admin_reviews.php";
      $aAll = ($statut==='ALL') ? 'active' : '';
      $aP   = ($statut==='PENDING') ? 'active' : '';
      $aA   = ($statut==='APPROVED') ? 'active' : '';
      $aR   = ($statut==='REJECTED') ? 'active' : '';
    ?>

    <div class="toolbar">
      <a class="btn <?= $aP ?>" href="<?= h($base) ?>?statut=PENDING">⏳ Pending</a>
      <a class="btn <?= $aA ?>" href="<?= h($base) ?>?statut=APPROVED">✅ Approved</a>
      <a class="btn <?= $aR ?>" href="<?= h($base) ?>?statut=REJECTED">❌ Rejected</a>
      <a class="btn <?= $aAll ?>" href="<?= h($base) ?>?statut=ALL">📋 Tous</a>

      <form class="search" method="get" action="<?= h($base) ?>">
        <input type="hidden" name="statut" value="<?= h($statut) ?>">
        <input type="text" name="q" placeholder="Rechercher client ou commentaire..." value="<?= h($q) ?>">
        <button class="btn iconbtn" type="submit">🔎</button>
      </form>
    </div>

    <table class="table">
      <thead>
        <tr>
          <th>#</th>
          <th>Client</th>
          <th>Note</th>
          <th>Commentaire</th>
          <th>Statut</th>
          <th>Date</th>
          <th>Actions</th>
        </tr>
      </thead>

      <tbody>
      <?php if (!$avis): ?>
        <tr>
          <td colspan="7" style="padding:16px 10px; opacity:.8;">
            Aucun avis trouvé.
          </td>
        </tr>
      <?php else: ?>
        <?php foreach ($avis as $a): ?>
          <tr>
            <td><b>#<?= (int)$a['id_avis'] ?></b>
              <?php if (!empty($a['id_reservation'])): ?>
                <div class="muted">Resv: <?= (int)$a['id_reservation'] ?></div>
              <?php endif; ?>
            </td>

            <td>
              <b><?= h(($a['prenom'] ?? '').' '.($a['nom'] ?? '')) ?></b>
              <div class="muted"><?= h((string)$a['email']) ?> • <?= h((string)$a['telephone']) ?></div>
            </td>

            <td><?= stars((int)$a['note']) ?></td>

            <td class="comment"><?= h((string)($a['commentaire'] ?? '')) ?></td>

            <td><?= badgeStatut((string)$a['statut']) ?></td>

            <td class="muted"><?= h((string)$a['created_at']) ?></td>

            <td class="actions">
              <?php if (strtoupper((string)$a['statut']) === 'PENDING'): ?>
                <form method="post" action="<?= h($base) ?>">
                  <input type="hidden" name="id_avis" value="<?= (int)$a['id_avis'] ?>">
                  <button class="mini approve" name="action" value="approve" type="submit">✅ Approve</button>
                  <button class="mini reject" name="action" value="reject" type="submit">❌ Reject</button>
                </form>
              <?php else: ?>
                <span class="muted">—</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>

  </main>
</div>
</body>
</html>
