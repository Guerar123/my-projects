<?php
declare(strict_types=1);
session_start();
// Configuration des chemins (Assurez-vous que les dossiers existent)
$admin_photo = "../assets/img/admin.jpg"; 
/* =========================
   1) Connexion DB
========================= */
$configPath = __DIR__ . "/../config/bd.php";
if (!file_exists($configPath)) {
    $configPath = __DIR__ . "/../config/bd.php";
}
if (!file_exists($configPath)) {
    die("Erreur : fichier de configuration DB introuvable.");
}

// ✅ si pas connecté → login
if (!isset($_SESSION['user'])) {
  header("Location: " . BASE_URL . "/public/auth/login.php");
  exit;
}
require_once $configPath;
$stStaff = $pdo->query("
  SELECT id_personnel, nom, prenom, role, photo
  FROM personnel
  ORDER BY created_at DESC
  LIMIT 6
");
$staffPreview = $stStaff->fetchAll(PDO::FETCH_ASSOC);

function staffName(array $s): string {
  return trim(($s['nom'] ?? '') . ' ' . ($s['prenom'] ?? ''));
}
function staffPhoto(array $s): string {
  $p = (string)($s['photo'] ?? '');
  if ($p !== '') return $p;
  $name = urlencode(staffName($s) ?: 'Staff');
  return "https://ui-avatars.com/api/?name={$name}&background=0f172a&color=ffffff";
}

/* Photo admin */
$admin_photo = "../assets/img/admin.jpg";

/* =========================
   2) KPI
========================= */

// Revenu total
$revenue = (float)$pdo->query("
  SELECT COALESCE(SUM(CASE WHEN total_final > 0 THEN total_final ELSE total END),0)
  FROM reservations
  WHERE statut IN ('CONFIRMED','CHECKED_IN','CHECKED_OUT')
")->fetchColumn();


// Total réservations
$new_bookings = (int)$pdo->query("
    SELECT COUNT(*) FROM reservations WHERE statut <> 'CANCELLED'
")->fetchColumn();

// Check-in / Check-out
$checkin = (int)$pdo->query("
    SELECT COUNT(*) FROM reservations WHERE statut='CHECKED_IN'
")->fetchColumn();

$checkout = (int)$pdo->query("
    SELECT COUNT(*) FROM reservations WHERE statut='CHECKED_OUT'
")->fetchColumn();

/* =========================
   3) OCCUPANCY (SANS ERREUR)
========================= */

$today = date('Y-m-d');

/* Occupied */
$stOcc = $pdo->prepare("
    SELECT COUNT(DISTINCT id_chambre)
    FROM reservations
    WHERE statut='CHECKED_IN'
      AND date_debut <= ?
      AND date_fin > ?
");
$stOcc->execute([$today, $today]);
$rooms_occupied = (int)$stOcc->fetchColumn();

/* Reserved */
$stRes = $pdo->prepare("
    SELECT COUNT(DISTINCT id_chambre)
    FROM reservations
    WHERE statut IN ('PENDING','CONFIRMED')
      AND date_debut <= ?
      AND date_fin > ?
");
$stRes->execute([$today, $today]);
$rooms_reserved = (int)$stRes->fetchColumn();

/* Maintenance */
$rooms_not_ready = (int)$pdo->query("
    SELECT COUNT(*) FROM chambres WHERE statut='MAINTENANCE'
")->fetchColumn();

/* Total chambres */
$rooms_total = (int)$pdo->query("
    SELECT COUNT(*) FROM chambres
")->fetchColumn();

/* Available */
$rooms_available = max(
    0,
    $rooms_total - ($rooms_occupied + $rooms_reserved + $rooms_not_ready)
);

/* KPI array */
$kpi = [
    'revenue' => $revenue,
    'new_bookings' => $new_bookings,
    'checkin' => $checkin,
    'checkout' => $checkout,
    'rooms_total' => $rooms_total,
    'rooms_occupied' => $rooms_occupied,
    'rooms_reserved' => $rooms_reserved,
    'rooms_available' => $rooms_available,
    'rooms_not_ready' => $rooms_not_ready
];

/* =========================
   4) Booking list
========================= */
$stB = $pdo->query("
    SELECT 
        r.id_reservation AS id,
        CONCAT(c.nom,' ',IFNULL(c.prenom,'')) AS client,
        ch.code AS room,
        ch.type AS type,
        r.date_debut,
        r.date_fin,
        r.total,
        r.statut
    FROM reservations r
    JOIN clients c ON c.id_client = r.id_client
    JOIN chambres ch ON ch.id_chambre = r.id_chambre
    ORDER BY r.created_at DESC
    LIMIT 10
");
$bookings = $stB->fetchAll(PDO::FETCH_ASSOC);

function badgeClass(string $s): string {
    return match($s) {
        'PENDING' => 'pending',
        'CONFIRMED' => 'confirmed',
        'CHECKED_IN' => 'checkedin',
        'CHECKED_OUT' => 'checkedout',
        'CANCELLED' => 'cancelled',
        default => 'confirmed'
    };
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>La Guerra Palace | Dashboard</title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        /* Ajustements pour le layout conforme à votre image */
        .charts-section {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        .main-charts {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .chart-container {
            position: relative;
            height: 220px;
            width: 100%;
        }
        .occupancy-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .donut-wrapper {
            position: relative;
            height: 180px;
            width: 180px;
        }
        .donut-label {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
        }
        .donut-label strong { font-size: 20px; display: block; }
    </style>
</head>
<body>

<div class="container">
    <aside class="sidebar">
        <div class="logo-area">
            <i class="fa-solid fa-hotel"></i> <span>La Guerra Palace</span>
        </div>
        <nav>
            <a href="#" class="active"><i class="fa-solid fa-table-cells-large"></i> Dashboard</a>
            <a href="admin_reservations.php"><i class="fa-solid fa-calendar-days"></i> Reservation</a>

            <a href="rooms.php"><i class="fa-solid fa-bed"></i> Rooms</a>

           <a href="staffs.php"><i class="fa-solid fa-users"></i> Staffs</a>
           <a href="admin_paiement.php"><i class="fa-solid fa-users"></i> 💰 Paiements</a>
            <a href="clients.php"><i class="fa-solid fa-user-group"></i> Clients</a>
            <a href="admin_chat.php"><i class="fa-solid fa-comments"></i> Chat</a>


        <a href="admin_analytics.php"><i class="fa-solid fa-chart-line"></i> Analytics</a>
            <a href="admin_reviews.php"><i class="fa-solid fa-star"></i> Reviews</a>
            <a href="admin_settings.php"><i class="fa-solid fa-gear"></i> Settings</a>
        </nav>
    </aside>

    <main class="content">
        <header class="topbar">
            <h1>Dashboard</h1>
            <div class="topbar-right">
                <div class="search-box">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" placeholder="Rechercher...">
                </div>
                <div class="user-profile">
                    <img src="<?= $admin_photo ?>" alt="Admin" onerror="this.src='https://ui-avatars.com/api/?name=Zain+George'">
                    <div class="user-info">
                        <strong>Mme Nankeu Guerar</strong>
                        <span>Admin</span>
                    </div>
                </div>
            </div>
        </header>

        <div class="dashboard-grid" style="grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 20px;">
            <div class="kpi-card">
                <span>Revenu Total</span>
                <h2>$<?= number_format($kpi['revenue']) ?></h2>
                <small class="trend up">▲ 3.41%</small>
            </div>
            <div class="kpi-card">
                <span>Réservations</span>
                <h2><?= $kpi['new_bookings'] ?></h2>
                <small class="trend up">▲ 2.28%</small>
            </div>
            <div class="kpi-card">
                <span>Check-In</span>
                <h2><?= $kpi['checkin'] ?></h2>
                <small class="trend down">▼ 1.56%</small>
            </div>
            <div class="kpi-card">
                <span>Check-Out</span>
                <h2><?= $kpi['checkout'] ?></h2>
                <small class="trend up">▲ 0.97%</small>
            </div>
        </div>

        <div class="charts-section">
            <div class="main-charts">
                <div class="card">
                    <div class="card-header"><h3>Guests</h3></div>
                    <div class="chart-container"><canvas id="guestsChart"></canvas></div>
                </div>
                <div class="card">
                    <div class="card-header"><h3>Revenue</h3></div>
                    <div class="chart-container"><canvas id="revenueChart"></canvas></div>
                </div>
            </div>

            <div class="card occupancy-card">
                <div class="card-header" style="width: 100%;"><h3>Room Occupancy</h3></div>
                <div class="donut-wrapper">
                    <canvas id="occupancyChart"></canvas>
                    <div class="donut-label">
                        <strong><?= $kpi['rooms_total'] ?></strong>
                        <small>Total Rooms</small>
                    </div>
                </div>
                <div style="width: 100%; margin-top: 15px; font-size: 12px;">
                    <div style="display:flex; justify-content: space-between;"><span>Occupied</span> <strong>98</strong></div>
                    <div style="display:flex; justify-content: space-between;"><span>Available</span> <strong>45</strong></div>
                </div>
            </div>
        </div>

        <section class="card">
            <div class="card-header"><h3>Booking List</h3></div>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Client</th>
                        <th>Chambre</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($bookings as $b): ?>
                    <tr>
                        <td>#<?= $b['id'] ?></td>
                        <td><?= $b['client'] ?></td>
                        <td><?= $b['room'] ?> (<?= $b['type'] ?>)</td>
                       <td><span class="status-badge <?= badgeClass($b['statut']) ?>"><?= $b['statut'] ?></span></td>

                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>
</div>
<section class="card" style="margin-top:20px;">
  <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
    <h3>Staffs</h3>
    <a href="staffs.php" style="font-size:13px;text-decoration:none;">Voir tout</a>
  </div>

  <div style="display:grid;grid-template-columns:repeat(6,1fr);gap:12px;">
    <?php foreach($staffPreview as $s): ?>
      <div style="text-align:center;">
        <img
          src="<?= htmlspecialchars(staffPhoto($s)) ?>"
          alt="staff"
          style="width:56px;height:56px;border-radius:50%;object-fit:cover;border:2px solid #e2e8f0;"
          onerror="this.src='https://ui-avatars.com/api/?name=Staff&background=0f172a&color=ffffff'">
        <div style="font-weight:800;font-size:12px;margin-top:6px;">
          <?= htmlspecialchars(staffName($s)) ?>
        </div>
        <div style="font-size:11px;color:#64748b;">
          <?= htmlspecialchars((string)$s['role']) ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<script>
document.addEventListener("DOMContentLoaded", function() {
    
    // 1. COURBE GUESTS (Bleue avec fond)
    new Chart(document.getElementById('guestsChart'), {
        type: 'line',
        data: {
            labels: ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
            datasets: [{
                data: [200, 450, 886, 400, 600, 500, 900],
                borderColor: '#3b82f6',
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                fill: true,
                tension: 0.4,
                pointRadius: 4
            }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: {legend: {display: false}}, 
            scales: { y: {display: false}, x: {grid: {display: false}} } }
    });

    // 2. COURBE REVENUE (Ligne simple)
    new Chart(document.getElementById('revenueChart'), {
        type: 'line',
        data: {
            labels: ['May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
            datasets: [{
                data: [18, 28, 15, 38, 22, 35, 30, 45],
                borderColor: '#3b82f6',
                borderWidth: 3,
                tension: 0.4,
                pointRadius: 0
            }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: {legend: {display: false}}, 
            scales: { y: {display: false}, x: {grid: {display: false}} } }
    });

    // 3. COURBE RONDE (Doughnut) QUI TOURNE
    new Chart(document.getElementById('occupancyChart'), {
        type: 'doughnut',
        data: {
            labels: ['Occupied', 'Available', 'Reserved', 'Not Ready'],
            datasets: [{
                data: [98, 45, 86, 27],
                backgroundColor: ['#3b82f6', '#93c5fd', '#1e293b', '#e2e8f0'],
                borderWidth: 0
            }]
        },
        options: {
            cutout: '80%',
            responsive: true,
            maintainAspectRatio: false,
            animation: {
                animateRotate: true, // La courbe tourne au chargement
                duration: 2500
            },
            plugins: { legend: { display: false } }
        }
    });
});
</script>

</body>
</html>