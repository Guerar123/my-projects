<?php
declare(strict_types=1);
session_start();

define('BASE_URL', '/GUERRA_PALACE');
require_once __DIR__ . '/../config/bd.php';

/* ✅ Sécurité admin */
if (!isset($_SESSION['user']) || (($_SESSION['user']['role'] ?? '') !== 'ADMIN')) {
  header("Location: " . BASE_URL . "/public/auth/login.php");
  exit;
}

/* ✅ Recherche */
$q = trim($_GET['q'] ?? '');
$like = '%' . $q . '%';

/* ✅ Conversations */
$sql = "
SELECT
  c.id_conversation,
  c.guest_name,
  c.guest_email,
  c.statut,
  c.last_message_at,
  c.created_at,
  (SELECT message FROM messages m WHERE m.id_conversation=c.id_conversation ORDER BY m.created_at DESC LIMIT 1) AS last_message,
  (SELECT COUNT(*) FROM messages m WHERE m.id_conversation=c.id_conversation AND m.sender='CLIENT') AS nb_client_msgs
FROM conversations c
WHERE (
  ? = '' OR
  c.guest_name LIKE ? OR
  c.guest_email LIKE ?
)
ORDER BY c.last_message_at DESC
LIMIT 200
";
$st = $pdo->prepare($sql);
$st->execute([$q, $like, $like]);
$convs = $st->fetchAll(PDO::FETCH_ASSOC);

function h(?string $s): string { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin | Chat - La Guerra Palace</title>

  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="../assets/css/style.css">

  <style>
    .toolbar{display:flex;justify-content:space-between;align-items:center;margin:12px 0;gap:10px}
    .toolbar form{display:flex;gap:10px;align-items:center}
    .inp{padding:10px 12px;border:1px solid #e2e8f0;border-radius:10px;min-width:280px}
    .btn{padding:10px 12px;border-radius:10px;border:0;cursor:pointer;font-weight:800}
    .btn-primary{background:#0b2a55;color:#fff}
    .btn-ghost{background:#eef3f7;color:#0b2a55;text-decoration:none;display:inline-block}
    .mini{font-size:12px;color:#64748b}
    .status{display:inline-block;padding:6px 10px;border-radius:999px;font-size:12px;font-weight:900}
    .open{background:#dcfce7;color:#166534}
    .closed{background:#fee2e2;color:#991b1b}
    .row{display:flex;justify-content:space-between;gap:12px}
    .card2{background:#fff;border-radius:15px;padding:16px;box-shadow:0 4px 15px rgba(0,0,0,.03);margin-bottom:12px}
    .lastmsg{color:#334155;font-size:13px;margin-top:6px}
  </style>
</head>
<body>

<div class="container">
  <aside class="sidebar">
    <div class="logo-area">
      <i class="fa-solid fa-hotel"></i> <span>La Guerra Palace</span>
    </div>
    <nav>
      <a href="dashboard.php"><i class="fa-solid fa-table-cells-large"></i> Dashboard</a>
      <a href="admin_reservations.php"><i class="fa-solid fa-calendar-days"></i> Reservation</a>
      <a href="rooms.php"><i class="fa-solid fa-bed"></i> Rooms</a>
      <a href="staffs.php"><i class="fa-solid fa-users"></i> Staffs</a>
      <a href="clients.php"><i class="fa-solid fa-user-group"></i> Clients</a>
      <a href="admin_chat.php" class="active"><i class="fa-solid fa-comments"></i> Chat</a>
    </nav>
  </aside>

  <main class="content">
    <header class="topbar">
      <h1>Chat Clients</h1>
      <div class="topbar-right">
        <span class="mini"><?= count($convs) ?> conversation(s)</span>
      </div>
    </header>

    <div class="toolbar">
      <form method="get">
        <input class="inp" type="text" name="q" value="<?= h($q) ?>" placeholder="Rechercher nom/email...">
        <button class="btn btn-primary" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Chercher</button>
        <a class="btn btn-ghost" href="admin_chat.php">Réinitialiser</a>
      </form>
    </div>

    <?php if(empty($convs)): ?>
      <div class="card2"><div class="mini">Aucune conversation trouvée.</div></div>
    <?php endif; ?>

    <?php foreach($convs as $c): ?>
      <div class="card2">
        <div class="row">
          <div>
            <div style="font-weight:900;">
              <?= h($c['guest_name'] ?? 'Client') ?>
              <span class="mini">— <?= h($c['guest_email'] ?? '-') ?></span>
            </div>
            <div class="lastmsg"><?= h($c['last_message'] ?? '—') ?></div>
            <div class="mini">Dernier message : <?= h($c['last_message_at']) ?></div>
          </div>

          <div style="text-align:right;">
            <div class="status <?= ($c['statut']==='OPEN') ? 'open' : 'closed' ?>">
              <?= h($c['statut']) ?>
            </div>
            <div class="mini" style="margin-top:8px;">Msgs client: <?= (int)$c['nb_client_msgs'] ?></div>
            <a class="btn btn-ghost" style="margin-top:10px;display:inline-block;"
               href="admin_chat_view.php?id=<?= (int)$c['id_conversation'] ?>">
              Ouvrir
            </a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>

  </main>
</div>

</body>
</html>
