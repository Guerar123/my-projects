<?php
declare(strict_types=1);
session_start();

$configPath = __DIR__ . "/../config/db.php";
if (!file_exists($configPath)) $configPath = __DIR__ . "/../config/bd.php";
if (!file_exists($configPath)) die("Erreur : db.php / bd.php introuvable.");
require_once $configPath;

$q = trim($_GET['q'] ?? '');
$role = trim($_GET['role'] ?? '');
$statut = trim($_GET['statut'] ?? '');

$rolesAllowed = ['ADMIN','RECEPTION','MANAGER','HOUSEKEEPING','SECURITY','CHEF','WAITER','ACCOUNTING'];
$statutAllowed = ['ACTIVE','INACTIVE'];

$where = [];
$params = [];

if ($q !== '') {
  $where[] = "(nom LIKE ? OR prenom LIKE ? OR email LIKE ? OR telephone LIKE ?)";
  $params = array_merge($params, ["%$q%","%$q%","%$q%","%$q%"]);
}
if ($role !== '' && in_array($role, $rolesAllowed, true)) {
  $where[] = "role = ?";
  $params[] = $role;
}
if ($statut !== '' && in_array($statut, $statutAllowed, true)) {
  $where[] = "statut = ?";
  $params[] = $statut;
}

$sql = "SELECT id_personnel, nom, prenom, email, telephone, photo, role, statut, created_at FROM personnel";
if ($where) $sql .= " WHERE " . implode(" AND ", $where);
$sql .= " ORDER BY created_at DESC";

$st = $pdo->prepare($sql);
$st->execute($params);
$staffs = $st->fetchAll(PDO::FETCH_ASSOC);

function badgeClass(string $s): string { return $s === 'ACTIVE' ? 'ok' : 'off'; }
function staffName(array $s): string {
  return trim(($s['nom'] ?? '').' '.($s['prenom'] ?? ''));
}
function staffPhotoUrl(array $s): string {
  // photo stockée comme "../assets/uploads/staff/xxx.jpg" ou null
  $p = (string)($s['photo'] ?? '');
  if ($p !== '') return $p;

  $name = urlencode(staffName($s) ?: 'Staff');
  return "https://ui-avatars.com/api/?name={$name}&background=0f172a&color=ffffff";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Staffs | La Guerra Palace</title>

  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="../assets/css/style.css">

  <style>
    .card{background:#fff;border-radius:14px;padding:14px;box-shadow:0 6px 18px rgba(15,23,42,.06);}
    .page-head{display:flex;justify-content:space-between;align-items:center;gap:12px;margin:10px 0 16px;}
    .filters{display:flex;flex-wrap:wrap;gap:10px;align-items:center;}
    .filters input,.filters select{padding:10px 12px;border:1px solid #e2e8f0;border-radius:10px;outline:none;min-width:180px;}
    .btn{border:none;padding:10px 14px;border-radius:10px;cursor:pointer;font-weight:800;display:inline-flex;align-items:center;gap:8px;text-decoration:none}
    .btn-primary{background:#3b82f6;color:#fff;}
    .btn-ghost{background:#f1f5f9;color:#0f172a;}
    .btn-danger{background:#ef4444;color:#fff;}
    table{width:100%;border-collapse:collapse;}
    th{font-size:13px;color:#64748b;padding:12px 10px;border-bottom:1px solid #f1f5f9;text-align:left;}
    td{padding:12px 10px;border-bottom:1px solid #f1f5f9;font-size:14px;vertical-align:middle;}
    .muted{color:#64748b;font-size:12px;}
    .badge{font-size:12px;font-weight:900;padding:6px 10px;border-radius:999px;display:inline-block;}
    .badge.ok{background:#dcfce7;color:#166534;}
    .badge.off{background:#e2e8f0;color:#334155;}
    .actions{display:flex;gap:8px;flex-wrap:wrap;}
    .btn-small{padding:8px 10px;border-radius:10px;font-size:12px;font-weight:900;border:none;cursor:pointer;text-decoration:none;display:inline-flex;gap:6px;align-items:center;}
    .b-blue{background:#3b82f6;color:#fff;}
    .b-ok{background:#22c55e;color:#fff;}
    .b-off{background:#ef4444;color:#fff;}
    .b-gray{background:#f1f5f9;color:#0f172a;}

    .staff-cell{display:flex;align-items:center;gap:10px;}
    .avatar{
      width:42px;height:42px;border-radius:50%;
      object-fit:cover;border:2px solid #e2e8f0;
      background:#0f172a;
    }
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
      <a href="staffs.php" class="active"><i class="fa-solid fa-users"></i> Staffs</a>
      <a href="#"><i class="fa-solid fa-chart-line"></i> Analytics</a>
      <a href="#"><i class="fa-solid fa-star"></i> Reviews</a>
      <a href="#"><i class="fa-solid fa-gear"></i> Settings</a>
    </nav>
  </aside>

  <main class="content">
    <header class="topbar">
      <h1>Staffs</h1>
      <div class="topbar-right">
        <div class="search-box">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input form="filtersForm" name="q" type="text" placeholder="Rechercher..." value="<?= htmlspecialchars($q) ?>">
        </div>
      </div>
    </header>

    <div class="page-head">
      <form id="filtersForm" class="filters" method="GET" action="staffs.php">
        <input type="text" name="q" placeholder="Nom / Email / Téléphone" value="<?= htmlspecialchars($q) ?>">
        <select name="role">
          <option value="">Rôle (Tous)</option>
          <?php foreach($rolesAllowed as $r): ?>
            <option value="<?= $r ?>" <?= $role===$r ? 'selected' : '' ?>><?= $r ?></option>
          <?php endforeach; ?>
        </select>
        <select name="statut">
          <option value="">Statut (Tous)</option>
          <option value="ACTIVE" <?= $statut==='ACTIVE'?'selected':'' ?>>ACTIVE</option>
          <option value="INACTIVE" <?= $statut==='INACTIVE'?'selected':'' ?>>INACTIVE</option>
        </select>
        <button class="btn btn-primary" type="submit"><i class="fa-solid fa-filter"></i> Filtrer</button>
        <a class="btn btn-ghost" href="staffs.php"><i class="fa-solid fa-rotate-left"></i> Reset</a>
      </form>

      <a class="btn btn-primary" href="staff_form.php">
        <i class="fa-solid fa-plus"></i> Ajouter Staff
      </a>
    </div>

    <section class="card">
      <?php if(empty($staffs)): ?>
        <p class="muted">Aucun membre du personnel trouvé.</p>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>Personnel</th>
              <th>Contact</th>
              <th>Rôle</th>
              <th>Statut</th>
              <th>Créé</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach($staffs as $s): ?>
            <tr>
              <td>
                <div class="staff-cell">
                  <img class="avatar"
                       src="<?= htmlspecialchars(staffPhotoUrl($s)) ?>"
                       alt="photo"
                       onerror="this.src='https://ui-avatars.com/api/?name=Staff&background=0f172a&color=ffffff'">
                  <div>
                    <strong><?= htmlspecialchars(staffName($s)) ?></strong><br>
                    <span class="muted">#<?= (int)$s['id_personnel'] ?></span>
                  </div>
                </div>
              </td>
              <td>
                <div><?= htmlspecialchars((string)($s['email'] ?? '')) ?></div>
                <div class="muted"><?= htmlspecialchars((string)($s['telephone'] ?? '')) ?></div>
              </td>
              <td><strong><?= htmlspecialchars((string)($s['role'] ?? '')) ?></strong></td>
              <td>
                <span class="badge <?= badgeClass((string)($s['statut'] ?? 'INACTIVE')) ?>">
                  <?= htmlspecialchars((string)($s['statut'] ?? '')) ?>
                </span>
              </td>
              <td class="muted"><?= htmlspecialchars((string)($s['created_at'] ?? '')) ?></td>
              <td>
                <div class="actions">
                  <a class="btn-small b-blue" href="staff_form.php?id=<?= (int)$s['id_personnel'] ?>">
                    <i class="fa-solid fa-pen"></i> Modifier
                  </a>

                  <form method="POST" action="staff_save.php" style="margin:0;">
                    <input type="hidden" name="id_personnel" value="<?= (int)$s['id_personnel'] ?>">
                    <input type="hidden" name="toggle_status" value="1">
                    <?php if(($s['statut'] ?? '') === 'ACTIVE'): ?>
                      <button class="btn-small b-off" type="submit"><i class="fa-solid fa-user-slash"></i> Désactiver</button>
                    <?php else: ?>
                      <button class="btn-small b-ok" type="submit"><i class="fa-solid fa-user-check"></i> Activer</button>
                    <?php endif; ?>
                  </form>

                  <form method="POST" action="staff_delete.php" style="margin:0;" onsubmit="return confirm('Supprimer ce staff ?');">
                    <input type="hidden" name="id_personnel" value="<?= (int)$s['id_personnel'] ?>">
                    <button class="btn-small btn-danger" type="submit"><i class="fa-solid fa-trash"></i> Supprimer</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </section>

  </main>
</div>
</body>
</html>
