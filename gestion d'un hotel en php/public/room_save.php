<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . "/../config/bd.php";

/**
 * Nettoyage simple
 */
function clean(string $v): string {
  return trim($v);
}

$id = isset($_POST['id_chambre']) && $_POST['id_chambre'] !== '' ? (int)$_POST['id_chambre'] : null;

$code  = clean($_POST['code'] ?? '');
$type  = clean($_POST['type'] ?? '');
$prix  = (float)($_POST['prix_nuit'] ?? 0);
$statut = clean($_POST['statut'] ?? 'DISPONIBLE');

if ($code === '' || $type === '' || $prix <= 0) {
  die("Champs invalides (code, type, prix).");
}

/**
 * 1) Récupérer ancienne photo si édition
 */
$oldPhotoDb = null;
if ($id) {
  $stOld = $pdo->prepare("SELECT photo FROM chambres WHERE id_chambre = ?");
  $stOld->execute([$id]);
  $oldPhotoDb = $stOld->fetchColumn();
}

/**
 * 2) Upload photo (si fournie)
 */
$uploadDirFs = __DIR__ . "/../assets/img/rooms/";   // chemin disque
$uploadDirDb = "../assets/img/rooms/";             // chemin pour navigateur (depuis /public)

if (!is_dir($uploadDirFs)) {
  mkdir($uploadDirFs, 0777, true);
}

$photoPathDb = $oldPhotoDb ?: null;

if (!empty($_FILES['photo']['name']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
  $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
  $allowed = ['jpg', 'jpeg', 'png', 'webp'];

  if (!in_array($ext, $allowed, true)) {
    die("Format image non autorisé. Utilise jpg, jpeg, png, webp.");
  }

  // Sécurité : limite taille (ex: 3 Mo)
  if (($_FILES['photo']['size'] ?? 0) > 3 * 1024 * 1024) {
    die("Image trop lourde (max 3 Mo).");
  }

  $newName = "room_" . time() . "_" . random_int(1000, 9999) . "." . $ext;
  $destFs  = $uploadDirFs . $newName;

  if (!move_uploaded_file($_FILES['photo']['tmp_name'], $destFs)) {
    die("Upload échoué.");
  }

  // ✅ valeur stockée en BD
  $photoPathDb = $uploadDirDb . $newName;

  // Si on remplace une ancienne photo => supprimer l’ancienne du disque (optionnel mais propre)
  if (!empty($oldPhotoDb)) {
    $oldFs = __DIR__ . "/../" . ltrim($oldPhotoDb, "./"); // convertit ../assets/... => /../assets/...
    // sécurité : seulement si c'est bien dans assets/img/rooms
    if (str_contains($oldFs, "/assets/img/rooms/") && is_file($oldFs)) {
      @unlink($oldFs);
    }
  }
}

/**
 * 3) INSERT / UPDATE
 */
if ($id) {
  $sql = "UPDATE chambres
          SET code = ?, type = ?, prix_nuit = ?, statut = ?, photo = ?
          WHERE id_chambre = ?";
  $st = $pdo->prepare($sql);
  $st->execute([$code, $type, $prix, $statut, $photoPathDb, $id]);
} else {
  $sql = "INSERT INTO chambres (code, type, prix_nuit, statut, photo)
          VALUES (?, ?, ?, ?, ?)";
  $st = $pdo->prepare($sql);
  $st->execute([$code, $type, $prix, $statut, $photoPathDb]);
}

// ✅ retour vers la liste
header("Location: rooms.php");
exit;
