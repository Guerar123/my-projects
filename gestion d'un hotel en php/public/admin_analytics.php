<?php
declare(strict_types=1);
session_start();

define('BASE_URL', '/GUERRA_PALACE');
if (!isset($_SESSION['user']) || (($_SESSION['user']['role'] ?? '') !== 'ADMIN')) {
  header("Location: " . BASE_URL . "/public/auth/login.php");
  exit;
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin • Analytics</title>
<style>
  body{margin:0;font-family:system-ui;background:#0b1220;color:#eaf0ff}
  .layout{display:flex}
  .content{flex:1;padding:20px}
  .card{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.10);border-radius:18px;padding:16px}
</style>
</head>
<body>
<div class="layout">
  <?php require __DIR__ . '/_admin_sidebar.php'; ?>

  <main class="content">
    <h2>📈 Analytics</h2>
    <div class="card">
      Ici tu vas mettre les statistiques : réservations, paiements, revenus, taux d’occupation, etc.
    </div>
  </main>
</div>
</body>
</html>
