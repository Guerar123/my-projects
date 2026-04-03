<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . "/../config/bd.php";

$id = isset($_POST['id_chambre']) ? (int)$_POST['id_chambre'] : 0;
if ($id <= 0) {
  die("ID invalide.");
}

// 1) récupérer photo
$st = $pdo->prepare("SELECT photo FROM chambres WHERE id_chambre = ?");
$st->execute([$id]);
$photoDb = $st->fetchColumn();

// 2) supprimer ligne
$del = $pdo->prepare("DELETE FROM chambres WHERE id_chambre = ?");
$del->execute([$id]);

// 3) supprimer fichier si c'est une photo uploadée dans rooms
if (!empty($photoDb)) {
  $fs = __DIR__ . "/../" . ltrim((string)$photoDb, "./"); // "../assets/..." => "/../assets/..."
  if (str_contains($fs, "/assets/img/rooms/") && is_file($fs)) {
    @unlink($fs);
  }
}

header("Location: rooms.php");
exit;
