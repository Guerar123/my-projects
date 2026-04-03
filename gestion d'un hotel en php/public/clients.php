<?php
declare(strict_types=1);
session_start();

define('BASE_URL', '/GUERRA_PALACE');

/* ✅ Connexion DB cohérente (db.php puis bd.php) */
$configPath = __DIR__ . "/../config/db.php";
if (!file_exists($configPath)) $configPath = __DIR__ . "/../config/bd.php";
if (!file_exists($configPath)) die("Config DB introuvable.");
require_once $configPath;

/* ✅ Sécurité admin */
if (!isset($_SESSION['user']) || (($_SESSION['user']['role'] ?? '') !== 'ADMIN')) {
  header("Location: " . BASE_URL . "/auth/login.php");
  exit;
}

/* ✅ Recherche */
$q = trim($_GET['q'] ?? '');
$like = '%' . $q . '%';

/* ✅ Liste clients + stats */
$sql = "
SELECT 
  c.id_client, c.nom, c.prenom, c.email, c.telephone, c.fidelite, c.remise_pct, c.created_at,
  COUNT(r.id_reservation) AS nb_reservations,
  MAX(r.created_at) AS last_reservation_at,
  COALESCE(SUM(
    CASE 
      WHEN r.statut <> 'CANCELLED' THEN 
        CASE 
          WHEN r.total_final IS NOT NULL AND r.total_final > 0 THEN r.total_final 
          ELSE r.total 
        END
      ELSE 0 
    END
  ), 0) AS total_depense
FROM clients c
LEFT JOIN reservations r ON r.id_client = c.id_client
WHERE (
  ? = '' OR
  c.nom LIKE ? OR
  c.prenom LIKE ? OR
  c.email LIKE ? OR
  c.telephone LIKE ?
)
GROUP BY c.id_client

/* ✅ FIX : on trie par la fonction MAX() et pas par l'alias */
ORDER BY (MAX(r.created_at) IS NULL) ASC, MAX(r.created_at) DESC, c.created_at DESC

LIMIT 200
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$q, $like, $like, $like, $like]);
$clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* Helpers */
function h(?string $s): string { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
function badgeFidelite(?string $f): string {
  $f = strtoupper($f ?? 'STANDARD');
  return match($f) {
    'VIP' => 'checkedin',
    'GOLD' => 'confirmed',
    'SILVER' => 'pending',
    default => 'cancelled',
  };
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Clients - La Guerra Palace</title>

  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="../assets/css/style.css">

  <style>
    .toolbar{display:flex;gap:10px;align-items:center;justify-content:space-between;margin:12px 0}
    .toolbar form{display:flex;gap:10px;align-items:center}
    .inp{padding:10px 12px;border:1px solid #e2e8f0;border-radius:10px;min-width:280px}
    .btn{padding:10px 12px;border-radius:10px;border:0;cursor:pointer}
    .btn-primary{background:#0b2a55;color:#fff}
    .btn-ghost{background:#eef3f7;color:#0b2a55;text-decoration:none;display:inline-block}
    .mini{font-size:12px;color:#64748b}
    .pill{display:inline-block;padding:6px 10px;border-radius:999px;background:#eef3f7;font-size:12px}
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
      <a href="clients.php" class="active"><i class="fa-solid fa-user-group"></i> Clients</a>
    </nav>
  </aside>

  <main class="content">
    <header class="topbar">
      <h1>Clients</h1>
      <div class="topbar-right">
        <span class="pill">Fidélité & Réductions</span>
      </div>
    </header>

    <div class="toolbar">
      <form method="get">
        <input class="inp" type="text" name="q" value="<?= h($q) ?>" placeholder="Rechercher : nom, email, téléphone...">
        <button class="btn btn-primary" type="submit">
          <i class="fa-solid fa-magnifying-glass"></i> Chercher
        </button>
        <a class="btn btn-ghost" href="clients.php">Réinitialiser</a>
      </form>

      <div class="mini"><?= count($clients) ?> client(s) affiché(s)</div>
    </div>

    <section class="card">
      <div class="card-header"><h3>Liste des clients</h3></div>

      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Client</th>
            <th>Contact</th>
            <th>Fidélité</th>
            <th>Remise</th>
            <th>Réservations</th>
            <th>Total dépensé</th>
            <th>Dernière activité</th>
            <th>Action</th>
          </tr>
        </thead>

        <tbody>
        <?php if (empty($clients)): ?>
          <tr>
            <td colspan="9" class="mini" style="padding:16px;">Aucun client trouvé.</td>
          </tr>
        <?php endif; ?>

        <?php foreach ($clients as $c): ?>
          <tr>
            <td>#<?= (int)$c['id_client'] ?></td>

            <td>
              <strong><?= h($c['nom']) ?> <?= h($c['prenom']) ?></strong><br>
              <span class="mini">Créé: <?= h($c['created_at']) ?></span>
            </td>

            <td>
              <div><?= h($c['email']) ?></div>
              <div class="mini"><?= h($c['telephone']) ?></div>
            </td>

            <td>
              <span class="status-badge <?= badgeFidelite($c['fidelite']) ?>">
                <?= h($c['fidelite'] ?? 'STANDARD') ?>
              </span>
            </td>

            <td><strong><?= (int)($c['remise_pct'] ?? 0) ?>%</strong></td>

            <td><?= (int)($c['nb_reservations'] ?? 0) ?></td>

            <td><strong><?= number_format((float)($c['total_depense'] ?? 0), 0, ' ', ' ') ?> FCFA</strong></td>

            <td class="mini"><?= h($c['last_reservation_at'] ?? '-') ?></td>

            <td>
              <a class="btn btn-ghost" href="client_edit.php?id=<?= (int)$c['id_client'] ?>">Modifier</a>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </section>
  </main>
</div>

</body>
</html>
