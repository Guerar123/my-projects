<?php
declare(strict_types=1);
session_start();

$configPath = __DIR__ . "/../config/db.php";
if (!file_exists($configPath)) $configPath = __DIR__ . "/../config/bd.php";
if (!file_exists($configPath)) die("Erreur : db.php / bd.php introuvable.");
require_once $configPath;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: staffs.php"); exit; }

$id = (int)($_POST['id_personnel'] ?? 0);
if ($id <= 0) { header("Location: staffs.php"); exit; }

function deletePhotoIfLocal(?string $photoPath): void {
  if (!$photoPath) return;
  if (str_starts_with($photoPath, '../assets/uploads/staff/')) {
    $abs = realpath(__DIR__ . '/' . $photoPath);
    if ($abs && is_file($abs)) @unlink($abs);
  }
}

$st = $pdo->prepare("SELECT photo FROM personnel WHERE id_personnel=? LIMIT 1");
$st->execute([$id]);
$photo = $st->fetchColumn();

deletePhotoIfLocal(is_string($photo) ? $photo : null);

$del = $pdo->prepare("DELETE FROM personnel WHERE id_personnel=?");
$del->execute([$id]);

header("Location: staffs.php");
exit;
