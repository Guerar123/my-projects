<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: ../../auth/login.php");
    exit;
}
require_once __DIR__ . "/../../config/db.php";

$stmt = $pdo->query("
    SELECT rooms.id, rooms.room_number, rooms.status, room_types.name AS type_name, room_types.price
    FROM rooms
    JOIN room_types ON rooms.type_id = room_types.id
    ORDER BY rooms.room_number ASC
");
$rooms = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Chambres | La Guerra Palace</title>
  <link rel="stylesheet" href="../../assets/css/style.css">
  <style>
    .wrap{width:min(1100px,92vw); margin:34px auto;}
    .bar{display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap;
      padding:16px; border:1px solid var(--stroke); border-radius:18px; background:rgba(255,255,255,.06);
    }
    table{width:100%; border-collapse:separate; border-spacing:0 10px; margin-top:14px;}
    th{color:var(--muted); font-weight:600; text-align:left; font-size:12px; padding:0 10px;}
    td{padding:14px 10px;}
    .rowx{
      background: rgba(255,255,255,.06);
      border:1px solid var(--stroke);
      border-radius:16px;
    }
    .tag{padding:6px 10px;border-radius:999px;border:1px solid var(--stroke);font-size:12px;color:var(--muted);}
    .btns a{margin-right:8px;text-decoration:none;}
    .linkbtn{padding:10px 12px;border-radius:12px;border:1px solid var(--stroke);background:rgba(255,255,255,.06);color:var(--text);text-decoration:none;}
    .linkbtn:hover{border-color: rgba(168,85,247,.55);}
  </style>
</head>
<body>

<div class="bg-orb orb1"></div>
<div class="bg-orb orb2"></div>

<div class="wrap">
  <div class="bar">
    <div>
      <div style="font-weight:800;">🏨 Gestion des chambres</div>
      <div style="color:var(--muted); font-size:12px;">Liste des chambres enregistrées</div>
    </div>
    <div>
      <a class="linkbtn" href="../dashboard.php">⬅ Dashboard</a>
      <a class="linkbtn" href="create.php">➕ Ajouter</a>
    </div>
  </div>

  <table>
    <thead>
      <tr>
        <th>Numéro</th>
        <th>Type</th>
        <th>Prix</th>
        <th>Statut</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rooms as $r): ?>
        <tr class="rowx">
          <td><?= htmlspecialchars($r["room_number"]) ?></td>
          <td><?= htmlspecialchars($r["type_name"]) ?></td>
          <td><?= number_format((float)$r["price"], 0, ",", " ") ?> FCFA</td>
          <td><span class="tag"><?= htmlspecialchars($r["status"]) ?></span></td>
          <td class="btns">
            <a class="linkbtn" href="#">✏️ Modifier</a>
            <a class="linkbtn" href="#" onclick="return confirm('Supprimer cette chambre ?')">🗑️ Supprimer</a>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (count($rooms) === 0): ?>
        <tr><td colspan="5" style="color:var(--muted); padding:18px;">Aucune chambre enregistrée.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

</body>
</html>
