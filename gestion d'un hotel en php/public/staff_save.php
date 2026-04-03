<?php
declare(strict_types=1);
session_start();

$configPath = __DIR__ . "/../config/bd.php";
if (!file_exists($configPath)) $configPath = __DIR__ . "/../config/bd.php";
if (!file_exists($configPath)) die("Erreur : bd.php / bd.php introuvable.");
require_once $configPath;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: staffs.php"); exit; }

$id = (int)($_POST['id_personnel'] ?? 0);

/* Toggle statut (liste) */
if (isset($_POST['toggle_status']) && $id > 0) {
  $st = $pdo->prepare("SELECT statut FROM personnel WHERE id_personnel = ? LIMIT 1");
  $st->execute([$id]);
  $cur = (string)$st->fetchColumn();
  if ($cur === '') { header("Location: staffs.php"); exit; }

  $next = ($cur === 'ACTIVE') ? 'INACTIVE' : 'ACTIVE';
  $up = $pdo->prepare("UPDATE personnel SET statut = ? WHERE id_personnel = ?");
  $up->execute([$next, $id]);

  header("Location: staffs.php"); exit;
}

/* Helpers photo */
function deletePhotoIfLocal(?string $photoPath): void {
  if (!$photoPath) return;
  // On supprime seulement si ça pointe vers ../assets/uploads/staff/
  if (str_starts_with($photoPath, '../assets/uploads/staff/')) {
    $abs = realpath(__DIR__ . '/' . $photoPath);
    if ($abs && is_file($abs)) @unlink($abs);
  }
}
function uploadPhoto(string $fieldName): ?string {
  if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) return null;
  if ($_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) throw new RuntimeException("Erreur upload photo.");

  $tmp = $_FILES[$fieldName]['tmp_name'];
  $size = (int)$_FILES[$fieldName]['size'];
  if ($size > 2 * 1024 * 1024) throw new RuntimeException("Photo trop lourde (max 2MB).");

  $finfo = new finfo(FILEINFO_MIME_TYPE);
  $mime = $finfo->file($tmp);

  $ext = match ($mime) {
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    default      => throw new RuntimeException("Format photo invalide (jpg/png/webp)."),
  };

  $uploadDir = realpath(__DIR__ . '/../assets/uploads/staff');
  if (!$uploadDir) throw new RuntimeException("Dossier uploads introuvable : assets/uploads/staff");
  if (!is_writable($uploadDir)) throw new RuntimeException("Dossier uploads non accessible en écriture.");

  $name = 'staff_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
  $destAbs = $uploadDir . DIRECTORY_SEPARATOR . $name;

  if (!move_uploaded_file($tmp, $destAbs)) throw new RuntimeException("Impossible d’enregistrer la photo.");

  // Chemin relatif utilisé dans le site
  return "../assets/uploads/staff/" . $name;
}

/* Create / Update */
$nom = trim($_POST['nom'] ?? '');
$prenom = trim($_POST['prenom'] ?? '');
$email = trim($_POST['email'] ?? '');
$telephone = trim($_POST['telephone'] ?? '');
$role = strtoupper(trim($_POST['role'] ?? 'RECEPTION'));
$statut = strtoupper(trim($_POST['statut'] ?? 'ACTIVE'));

$rolesAllowed = ['ADMIN','RECEPTION','MANAGER','HOUSEKEEPING','SECURITY','CHEF','WAITER','ACCOUNTING'];
$statutAllowed = ['ACTIVE','INACTIVE'];

if ($nom === '') die("Nom obligatoire.");
if (!in_array($role, $rolesAllowed, true)) die("Rôle invalide.");
if (!in_array($statut, $statutAllowed, true)) die("Statut invalide.");
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) die("Email invalide.");

try {
  $pdo->beginTransaction();

  $oldPhoto = null;
  if ($id > 0) {
    $st = $pdo->prepare("SELECT photo FROM personnel WHERE id_personnel=? LIMIT 1");
    $st->execute([$id]);
    $oldPhoto = $st->fetchColumn();
    if ($oldPhoto === false) throw new RuntimeException("Staff introuvable.");
  }

  // Option supprimer photo actuelle
  if ($id > 0 && isset($_POST['remove_photo']) && $_POST['remove_photo'] === '1') {
    deletePhotoIfLocal(is_string($oldPhoto) ? $oldPhoto : null);
    $oldPhoto = null;
    $pdo->prepare("UPDATE personnel SET photo=NULL WHERE id_personnel=?")->execute([$id]);
  }

  // Upload nouvelle photo (si fournie) => remplace l’ancienne
  $newPhoto = uploadPhoto('photo'); // peut retourner null
  if ($newPhoto !== null) {
    deletePhotoIfLocal(is_string($oldPhoto) ? $oldPhoto : null);
    $oldPhoto = $newPhoto; // pour update/insert
  }

  if ($id > 0) {
    $sql = "UPDATE personnel SET nom=?, prenom=?, email=?, telephone=?, photo=?, role=?, statut=? WHERE id_personnel=?";
    $st = $pdo->prepare($sql);
    $st->execute([$nom, $prenom ?: null, $email ?: null, $telephone ?: null, $oldPhoto, $role, $statut, $id]);
  } else {
    $sql = "INSERT INTO personnel (nom, prenom, email, telephone, photo, role, statut) VALUES (?,?,?,?,?,?,?)";
    $st = $pdo->prepare($sql);
    $st->execute([$nom, $prenom ?: null, $email ?: null, $telephone ?: null, $oldPhoto, $role, $statut]);
  }

  $pdo->commit();
  header("Location: staffs.php");
  exit;

} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  if (str_contains($e->getMessage(), 'Duplicate') || str_contains($e->getMessage(), 'UNIQUE')) {
    die("Erreur : cet email existe déjà.");
  }
  die("Erreur : " . $e->getMessage());
}
