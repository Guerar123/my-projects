<?php
declare(strict_types=1);
session_start();

$configPath = __DIR__ . "/../config/db.php";
if (!file_exists($configPath)) $configPath = __DIR__ . "/../config/bd.php";
if (!file_exists($configPath)) die("Erreur : db.php / bd.php introuvable.");
require_once $configPath;

$rolesAllowed = ['ADMIN','RECEPTION','MANAGER','HOUSEKEEPING','SECURITY','CHEF','WAITER','ACCOUNTING'];

$id = (int)($_GET['id'] ?? 0);
$isEdit = $id > 0;

$data = [
  'nom' => '',
  'prenom' => '',
  'email' => '',
  'telephone' => '',
  'photo' => '',
  'role' => 'RECEPTION',
  'statut' => 'ACTIVE',
];

if ($isEdit) {
  $st = $pdo->prepare("SELECT * FROM personnel WHERE id_personnel = ? LIMIT 1");
  $st->execute([$id]);
  $row = $st->fetch(PDO::FETCH_ASSOC);
  if (!$row) die("Staff introuvable.");
  $data = array_merge($data, $row);
}

function staffName(array $s): string { return trim(($s['nom'] ?? '').' '.($s['prenom'] ?? '')); }
function photoPreview(array $s): string {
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
  <title><?= $isEdit ? "Modifier" : "Ajouter" ?> Staff | La Guerra Palace</title>

  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="../assets/css/style.css">

  <style>
    .card{background:#fff;border-radius:14px;padding:16px;box-shadow:0 6px 18px rgba(15,23,42,.06);}
    .row{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
    .field label{display:block;font-weight:800;margin-bottom:6px;color:#0f172a;}
    .field input,.field select{width:100%;padding:12px;border:1px solid #e2e8f0;border-radius:12px;outline:none;}
    .actions{display:flex;gap:10px;margin-top:14px;}
    .btn{border:none;padding:10px 14px;border-radius:10px;cursor:pointer;font-weight:800;text-decoration:none;display:inline-flex;gap:8px;align-items:center;}
    .btn-primary{background:#3b82f6;color:#fff;}
    .btn-ghost{background:#f1f5f9;color:#0f172a;}

    .photo-box{display:flex;gap:14px;align-items:center;margin-bottom:14px;padding:12px;border:1px dashed #e2e8f0;border-radius:14px;}
    .avatar{width:72px;height:72px;border-radius:50%;object-fit:cover;border:2px solid #e2e8f0;background:#0f172a;}
    .photo-actions{display:flex;flex-direction:column;gap:8px;flex:1;}
    .hint{font-size:12px;color:#64748b;}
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
      <a href="staffs.php" class="active"><i class="fa-solid fa-users"></i> Staffs</a>
    </nav>
  </aside>

  <main class="content">
    <header class="topbar">
      <h1><?= $isEdit ? "Modifier" : "Ajouter" ?> Staff</h1>
    </header>

    <section class="card">
      <form method="POST" action="staff_save.php" enctype="multipart/form-data">
        <input type="hidden" name="id_personnel" value="<?= $isEdit ? (int)$data['id_personnel'] : 0 ?>">

        <div class="photo-box">
          <img id="previewImg" class="avatar" src="<?= htmlspecialchars(photoPreview($data)) ?>" alt="photo"
               onerror="this.src='https://ui-avatars.com/api/?name=Staff&background=0f172a&color=ffffff'">
          <div class="photo-actions">
            <label><strong>Photo du personnel</strong></label>
            <input type="file" name="photo" accept="image/png,image/jpeg,image/webp" onchange="previewFile(this)">
            <div class="hint">Formats: JPG / PNG / WEBP • Max 2MB</div>

            <?php if (!empty($data['photo'])): ?>
              <label style="display:flex;gap:8px;align-items:center;">
                <input type="checkbox" name="remove_photo" value="1">
                Supprimer la photo actuelle
              </label>
            <?php endif; ?>
          </div>
        </div>

        <div class="row">
          <div class="field">
            <label>Nom *</label>
            <input type="text" name="nom" required value="<?= htmlspecialchars((string)$data['nom']) ?>">
          </div>
          <div class="field">
            <label>Prénom</label>
            <input type="text" name="prenom" value="<?= htmlspecialchars((string)$data['prenom']) ?>">
          </div>

          <div class="field">
            <label>Email</label>
            <input type="email" name="email" value="<?= htmlspecialchars((string)$data['email']) ?>">
          </div>
          <div class="field">
            <label>Téléphone</label>
            <input type="text" name="telephone" value="<?= htmlspecialchars((string)$data['telephone']) ?>">
          </div>

          <div class="field">
            <label>Rôle *</label>
            <select name="role" required>
              <?php foreach($rolesAllowed as $r): ?>
                <option value="<?= $r ?>" <?= ((string)$data['role'] === $r) ? 'selected' : '' ?>><?= $r ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="field">
            <label>Statut *</label>
            <select name="statut" required>
              <option value="ACTIVE" <?= ((string)$data['statut'] === 'ACTIVE') ? 'selected' : '' ?>>ACTIVE</option>
              <option value="INACTIVE" <?= ((string)$data['statut'] === 'INACTIVE') ? 'selected' : '' ?>>INACTIVE</option>
            </select>
          </div>
        </div>

        <div class="actions">
          <button class="btn btn-primary" type="submit">
            <i class="fa-solid fa-check"></i> Enregistrer
          </button>
          <a class="btn btn-ghost" href="staffs.php">
            <i class="fa-solid fa-arrow-left"></i> Retour
          </a>
        </div>
      </form>
    </section>
  </main>
</div>

<script>
function previewFile(input){
  const img = document.getElementById('previewImg');
  if(!input.files || !input.files[0]) return;
  const file = input.files[0];
  img.src = URL.createObjectURL(file);
}
</script>

</body>
</html>
