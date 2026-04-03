<?php
declare(strict_types=1);
session_start();

/* Connexion DB */
$configPath = __DIR__ . "/../config/bd.php";
if (!file_exists($configPath)) $configPath = __DIR__ . "/../config/bd.php";
if (!file_exists($configPath)) die("Erreur : bd.php / bd.php introuvable.");
require_once $configPath;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: rooms.php");
  exit;
}

$id = (int)($_POST['id_chambre'] ?? 0);
$statut = strtoupper(trim($_POST['statut'] ?? ''));

$allowed = ['ACTIVE','INACTIVE','MAINTENANCE'];
if ($id <= 0 || !in_array($statut, $allowed, true)) {
  header("Location: rooms.php");
  exit;
}

$st = $pdo->prepare("UPDATE chambres SET statut = ? WHERE id_chambre = ?");
$st->execute([$statut, $id]);

header("Location: rooms.php");
exit;
