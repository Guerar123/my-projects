<?php
declare(strict_types=1);
session_start();

define('BASE_URL', '/GUERRA_PALACE');

/* Connexion DB */
$configPath = __DIR__ . "/../config/db.php";
if (!file_exists($configPath)) $configPath = __DIR__ . "/../config/bd.php";
if (!file_exists($configPath)) die("Config DB introuvable.");
require_once $configPath;

/* ✅ Sécurité admin */
if (!isset($_SESSION['user']) || (($_SESSION['user']['role'] ?? '') !== 'ADMIN')) {
  header("Location: " . BASE_URL . "/public/auth/login.php");
  exit;
}

/* Photo admin (optionnel) */
$admin_photo = "../assets/img/admin.jpg";

/* ✅ Recherche */
$q = trim($_GET['q'] ?? '');
$like = '%' . $q . '%';

/* Lire les réservations (les plus récentes d'abord) */
$sql = "
  SELECT
    r.id_reservation,
    r.date_debut,
    r.date_fin,
    r.nb_personnes,
    r.total,
    r.statut,
    r.created_at,
    c.id_client,
    CONCAT(c.nom,' ',IFNULL(c.prenom,'')) AS client_nom,
    c.email,
    c.telephone,
    c.nationalite,
    ch.id_chambre,
    ch.code AS chambre_code,
    ch.type AS chambre_type
  FROM reservations r
  JOIN clients c  ON c.id_client = r.id_client
  JOIN chambres ch ON ch.id_chambre = r.id_chambre
";

$params = [];
if ($q !== '') {
  $sql .= " WHERE
      CONCAT(c.nom,' ',IFNULL(c.prenom,'')) LIKE ?
      OR c.email LIKE ?
      OR c.telephone LIKE ?
      OR c.nationalite LIKE ?
      OR ch.code LIKE ?
      OR ch.type LIKE ?
      OR r.statut LIKE ?
      OR CAST(r.id_reservation AS CHAR) LIKE ?
  ";
  $params = [$like,$like,$like,$like,$like,$like,$like,$like];
}

$sql .= " ORDER BY r.created_at DESC";

$st = $pdo->prepare($sql);
$st->execute($params);
$reservations = $st->fetchAll(PDO::FETCH_ASSOC);

/* Helpers */
function statutLabel(string $s): string {
  return match($s) {
    'PENDING'    => 'En attente',
    'CONFIRMED'  => 'Confirmée',
    'CHECKED_IN' => 'Check-in',
    'CHECKED_OUT'=> 'Check-out',
    'CANCELLED'  => 'Annulée',
    default      => $s
  };
}
function statutClass(string $s): string {
  return match($s) {
    'PENDING'    => 'pending',
    'CONFIRMED'  => 'confirmed',
    'CHECKED_IN' => 'checkedin',
    'CHECKED_OUT'=> 'checkedout',
    'CANCELLED'  => 'cancelled',
    default      => 'pending'
  };
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin | Réservations - La Guerra Palace</title>

  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="../assets/css/style.css">

  <style>
    .page-title{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;gap:12px;flex-wrap:wrap}
    .card{background:#fff;border-radius:15px;padding:18px;box-shadow:0 4px 15px rgba(0,0,0,.03)}
    table{width:100%;border-collapse:collapse}
    th{font-size:13px;color:#64748b;text-align:left;padding:12px 8px;border-bottom:1px solid #f1f5f9}
    td{padding:12px 8px;border-bottom:1px solid #f1f5f9;font-size:14px;vertical-align:top}

    .status-badge{
      display:inline-block;padding:6px 12px;border-radius:999px;
      font-size:12px;font-weight:800
    }
    .pending{background:#fef3c7;color:#92400e}
    .confirmed{background:#dcfce7;color:#166534}
    .checkedin{background:#e0f2fe;color:#075985}
    .checkedout{background:#ede9fe;color:#5b21b6}
    .cancelled{background:#fee2e2;color:#991b1b}

    .actions{display:flex;gap:8px;flex-wrap:wrap}
    .btn{
      border:none;cursor:pointer;border-radius:10px;
      padding:8px 10px;font-size:12px;font-weight:700
    }
    .btn-confirm{background:#22c55e;color:#fff}
    .btn-cancel{background:#ef4444;color:#fff}
    .btn-in{background:#0ea5e9;color:#fff}
    .btn-out{background:#8b5cf6;color:#fff}
    .btn:disabled{opacity:.5;cursor:not-allowed}
    .muted{color:#64748b;font-size:12px}

    /* ✅ Search */
    .searchbar{
      display:flex; gap:10px; align-items:center;
      background:#fff; border:1px solid #e2e8f0; border-radius:14px;
      padding:10px 12px;
      min-width: 320px;
      box-shadow:0 4px 15px rgba(0,0,0,.03);
    }
    .searchbar input{
      border:none; outline:none; width:260px; max-width: 55vw; font-size:14px;
    }
    .searchbar button{
      border:none; background:#0b2a55; color:#fff; padding:8px 10px;
      border-radius:10px; cursor:pointer; font-weight:700; font-size:12px;
    }
    .searchbar a{
      font-size:12px; color:#0b2a55; text-decoration:none; font-weight:800;
    }
  </style>
</head>

<body>
<div class="container">

  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="logo-area">
      <i class="fa-solid fa-hotel"></i> <span>La Guerra Palace</span>
    </div>
    <nav>
      <a href="dashboard.php"><i class="fa-solid fa-table-cells-large"></i> Dashboard</a>
      <a href="admin_reservations.php" class="active"><i class="fa-solid fa-calendar-days"></i> Reservation</a>
      <a href="rooms.php"><i class="fa-solid fa-bed"></i> Rooms</a>
      <a href="staffs.php"><i class="fa-solid fa-users"></i> Staffs</a>
      <a href="admin_paiement.php"><i class="fa-solid fa-sack-dollar"></i> Paiements</a>
      <a href="clients.php"><i class="fa-solid fa-user"></i> Clients</a>
      <a href="admin_chat.php"><i class="fa-solid fa-comments"></i> Chat</a>
      <a href="admin_analytics.php"><i class="fa-solid fa-chart-line"></i> Analytics</a>
      <a href="admin_reviews.php"><i class="fa-solid fa-star"></i> Reviews</a>
      <a href="admin_settings.php"><i class="fa-solid fa-gear"></i> Settings</a>
    </nav>
  </aside>

  <main class="content">
    <div class="page-title">
      <div>
        <h1>Réservations</h1>
        <div class="muted">Total : <?= count($reservations) ?></div>
      </div>

      <!-- ✅ Barre de recherche -->
      <form class="searchbar" method="GET" action="admin_reservations.php">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input
          type="text"
          name="q"
          value="<?= htmlspecialchars($q) ?>"
          placeholder="Rechercher: client, email, tel, chambre, statut..."
        >
        <button type="submit">OK</button>
        <?php if ($q !== ''): ?>
          <a href="admin_reservations.php">Reset</a>
        <?php endif; ?>
      </form>
    </div>

    <div class="card">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Client</th>
            <th>Chambre</th>
            <th>Dates</th>
            <th>Pers.</th>
            <th>Total</th>
            <th>Statut</th>
            <th>Actions</th>
          </tr>
        </thead>

        <tbody>
        <?php if (empty($reservations)): ?>
          <tr><td colspan="8" class="muted">Aucune réservation.</td></tr>
        <?php endif; ?>

        <?php foreach ($reservations as $r): ?>
          <tr>
            <td>
              <strong>#<?= (int)$r['id_reservation'] ?></strong><br>
              <span class="muted"><?= htmlspecialchars((string)$r['created_at']) ?></span>
            </td>

            <td>
              <?= htmlspecialchars((string)$r['client_nom']) ?><br>
              <span class="muted"><?= htmlspecialchars((string)$r['email']) ?></span><br>
              <span class="muted"><?= htmlspecialchars((string)$r['telephone']) ?></span><br>
              <span class="muted"><?= htmlspecialchars((string)$r['nationalite']) ?></span>
            </td>

            <td>
              <?= htmlspecialchars((string)$r['chambre_code']) ?><br>
              <span class="muted">(<?= htmlspecialchars((string)$r['chambre_type']) ?>)</span>
            </td>

            <td><?= htmlspecialchars((string)$r['date_debut']) ?> → <?= htmlspecialchars((string)$r['date_fin']) ?></td>

            <td><?= (int)$r['nb_personnes'] ?></td>

            <td><strong><?= number_format((float)$r['total'], 0, ' ', ' ') ?> FCFA</strong></td>

            <td>
              <span class="status-badge <?= statutClass((string)$r['statut']) ?>">
                <?= statutLabel((string)$r['statut']) ?>
              </span>
            </td>

            <td>
              <div class="actions">

                <!-- ✅ CONFIRMER (PENDING seulement) -->
                <form action="reservation_action.php" method="POST" target="_blank" style="display:inline">
                  <input type="hidden" name="id" value="<?= (int)$r['id_reservation'] ?>">
                  <button class="btn btn-confirm" type="submit" name="action" value="confirm"
                    <?= ($r['statut'] !== 'PENDING') ? 'disabled' : '' ?>>
                    Confirmer
                  </button>
                </form>

                <!-- ❌ ANNULER -->
                <form action="reservation_action.php" method="POST" style="display:inline">
                  <input type="hidden" name="id" value="<?= (int)$r['id_reservation'] ?>">
                  <button class="btn btn-cancel" type="submit" name="action" value="cancel"
                    <?= ($r['statut'] === 'CHECKED_OUT' || $r['statut'] === 'CANCELLED') ? 'disabled' : '' ?>>
                    Annuler
                  </button>
                </form>

                <!-- 🟦 CHECK-IN (CONFIRMED seulement) -->
                <form action="reservation_action.php" method="POST" style="display:inline">
                  <input type="hidden" name="id" value="<?= (int)$r['id_reservation'] ?>">
                  <button class="btn btn-in" type="submit" name="action" value="checkin"
                    <?= ($r['statut'] !== 'CONFIRMED') ? 'disabled' : '' ?>>
                    Check-in
                  </button>
                </form>

                <!-- 🟪 CHECK-OUT (CHECKED_IN seulement) -->
                <form action="reservation_action.php" method="POST" style="display:inline">
                  <input type="hidden" name="id" value="<?= (int)$r['id_reservation'] ?>">
                  <button class="btn btn-out" type="submit" name="action" value="checkout"
                    <?= ($r['statut'] !== 'CHECKED_IN') ? 'disabled' : '' ?>>
                    Check-out
                  </button>
                </form>

              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>

      </table>
    </div>
  </main>
</div>
</body>
</html>
