<?php
declare(strict_types=1);
session_start();

/* Connexion DB */
$configPath = __DIR__ . "/../config/db.php";
if (!file_exists($configPath)) $configPath = __DIR__ . "/../config/bd.php";
if (!file_exists($configPath)) die("Erreur : db.php / bd.php introuvable.");
require_once $configPath;

/* Upload folder */
$uploadDir = __DIR__ . "/../assets/img/rooms/";
$publicPrefix = "../assets/img/rooms/";

if (!is_dir($uploadDir)) @mkdir($uploadDir, 0777, true);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$room = [
  'code' => '',
  'type' => 'STANDARD',
  'prix_nuit' => '',
  'statut' => 'ACTIVE',
  'photo' => ''
];

$error = ""; // ✅ message d’erreur à afficher

if ($id > 0) {
  $st = $pdo->prepare("SELECT * FROM chambres WHERE id_chambre = ?");
  $st->execute([$id]);
  $found = $st->fetch(PDO::FETCH_ASSOC);
  if ($found) {
    $room = array_merge($room, $found);
    if (trim((string)$room['statut']) === '') $room['statut'] = 'ACTIVE';
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $code = strtoupper(trim((string)($_POST['code'] ?? '')));
  $type = trim((string)($_POST['type'] ?? 'STANDARD'));
  $prix = (float)($_POST['prix_nuit'] ?? 0);

  $statut = trim((string)($_POST['statut'] ?? ''));
  if ($statut === '') $statut = 'ACTIVE';
  $statut = strtoupper($statut);

  $photoPath = (string)($room['photo'] ?? '');

  // upload photo
  if (!empty($_FILES['photo']['name']) && is_uploaded_file($_FILES['photo']['tmp_name'])) {
    $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg','jpeg','png','webp'];
    if (!in_array($ext, $allowed, true)) {
      $error = "Format image non supporté (jpg, jpeg, png, webp).";
    } else {
      $newName = "room_" . time() . "_" . rand(1000,9999) . "." . $ext;
      $dest = $uploadDir . $newName;

      if (!move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) {
        $error = "Erreur upload image.";
      } else {
        $photoPath = $publicPrefix . $newName;
      }
    }
  }

  // ✅ Si pas d’erreur upload, on tente INSERT/UPDATE
  if ($error === "") {
    try {
      if ($id > 0) {
        $st = $pdo->prepare("
          UPDATE chambres
          SET code=?, type=?, prix_nuit=?, statut=?, photo=?
          WHERE id_chambre=?
        ");
        $st->execute([$code, $type, $prix, $statut, $photoPath, $id]);
      } else {
        $st = $pdo->prepare("
          INSERT INTO chambres (code, type, prix_nuit, statut, photo)
          VALUES (?,?,?,?,?)
        ");
        $st->execute([$code, $type, $prix, $statut, $photoPath]);
      }

      header("Location: rooms.php");
      exit;

    } catch (PDOException $e) {
      // ✅ Gestion duplicate code
      if ($e->getCode() === "23000") {
        $error = "❌ Le code <b>$code</b> existe déjà. Choisis un autre code (ex: VIL-007).";
      } else {
        $error = "Erreur SQL : " . htmlspecialchars($e->getMessage());
      }
    }
  }

  // pour garder les valeurs dans le formulaire après erreur
  $room['code'] = $code;
  $room['type'] = $type;
  $room['prix_nuit'] = (string)$prix;
  $room['statut'] = $statut;
  $room['photo'] = $photoPath;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $id ? "Modifier" : "Ajouter" ?> chambre | La Guerra Palace</title>

  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="../assets/css/style.css">

  <style>
    .form-card{background:#fff;border-radius:18px;padding:22px;box-shadow:0 10px 30px rgba(15,23,42,.06);max-width:820px}
    .form-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
    .field label{display:block;font-weight:800;font-size:13px;margin-bottom:8px;color:#0f172a}
    .field input,.field select{width:100%;padding:12px 14px;border-radius:12px;border:1px solid #e2e8f0;outline:none}
    .field input:focus,.field select:focus{border-color:#2563eb}
    .form-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:18px}
    .btn{padding:12px 16px;border-radius:12px;border:0;cursor:pointer;font-weight:800;text-decoration:none;display:inline-flex;align-items:center;gap:10px}
    .btn.primary{background:#2563eb;color:#fff}
    .btn.light{background:#f1f5f9;color:#0f172a}
    .preview{display:flex;gap:14px;align-items:center;margin-top:10px;padding:12px;border-radius:14px;background:#f8fafc;border:1px solid #e2e8f0}
    .preview img{width:70px;height:55px;border-radius:12px;object-fit:cover;border:1px solid #e2e8f0}
    .alert{margin-bottom:14px;padding:12px 14px;border-radius:12px;background:#fee2e2;color:#991b1b;border:1px solid #fecaca;font-weight:700}
    @media(max-width:800px){.form-grid{grid-template-columns:1fr}}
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
      <a href="rooms.php" class="active"><i class="fa-solid fa-bed"></i> Rooms</a>
      <a href="staffs.php"><i class="fa-solid fa-users"></i> Staffs</a>
    </nav>
  </aside>

  <main class="content">
    <h1 class="page-title"><?= $id ? "Modifier" : "Ajouter" ?> une chambre</h1>

    <div class="form-card">

      <?php if($error !== ""): ?>
        <div class="alert"><?= $error ?></div>
      <?php endif; ?>

      <form method="post" enctype="multipart/form-data">
        <div class="form-grid">
          <div class="field">
            <label>Code *</label>
            <input type="text" name="code" required value="<?= htmlspecialchars((string)$room['code']) ?>" placeholder="Ex: STD-001">
          </div>

          <div class="field">
            <label>Type *</label>
            <select name="type" required>
              <?php
                $types = ['STANDARD','DELUXE','SUITE','VILLA','LUXURY','SINGLE ROOM','GUEST HOUSE'];
                foreach($types as $t):
                  $sel = (strtoupper((string)$room['type']) === $t) ? 'selected' : '';
              ?>
                <option value="<?= htmlspecialchars($t) ?>" <?= $sel ?>><?= htmlspecialchars($t) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="field">
            <label>Prix / nuit (FCFA) *</label>
            <input type="number" name="prix_nuit" required step="1" min="0"
                   value="<?= htmlspecialchars((string)$room['prix_nuit']) ?>" placeholder="Ex: 180000">
          </div>

          <div class="field">
            <label>Statut (par défaut ACTIVE)</label>
            <select name="statut">
              <?php
                $stList = ['ACTIVE','DISPONIBLE','MAINTENANCE','INACTIVE'];
                $cur = strtoupper(trim((string)$room['statut']));
                if ($cur === '') $cur = 'ACTIVE';
                foreach($stList as $s):
                  $sel = ($cur === $s) ? 'selected' : '';
              ?>
                <option value="<?= $s ?>" <?= $sel ?>><?= $s ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="field" style="grid-column:1/-1;">
            <label>Photo</label>
            <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp">
            <div class="preview">
              <img src="<?= htmlspecialchars($room['photo'] ?: '../assets/img/room-standard.jpg') ?>"
                   onerror="this.src='../assets/img/room-standard.jpg'" alt="preview">
              <div>
                <div style="font-weight:900;color:#0f172a;">Aperçu</div>
                <small style="color:#64748b;">Si tu choisis une nouvelle photo, elle remplace l’ancienne.</small>
              </div>
            </div>
          </div>
        </div>

        <div class="form-actions">
          <a class="btn light" href="rooms.php"><i class="fa-solid fa-arrow-left"></i> Retour</a>
          <button class="btn primary" type="submit"><i class="fa-solid fa-floppy-disk"></i> Enregistrer</button>
        </div>
      </form>
    </div>
  </main>
</div>

</body>
</html>
