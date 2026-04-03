<?php
declare(strict_types=1);
session_start();

/* Connexion DB */
$configPath = __DIR__ . "/../config/bd.php";
if (!file_exists($configPath)) $configPath = __DIR__ . "/../config/bd.php";
if (!file_exists($configPath)) die("Erreur : bd.php / bd.php introuvable.");
require_once $configPath;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: staffs.php");
  exit;
}

$id = (int)($_POST['id_personnel'] ?? 0);
$action = trim($_POST['action'] ?? '');

if ($id <= 0) {
  header("Location: staffs.php");
  exit;
}

$rolesAllowed = ['ADMIN','RECEPTION','MANAGER','HOUSEKEEPING','SECURITY','CHEF','WAITER','ACCOUNTING'];
$statutAllowed = ['ACTIVE','INACTIVE'];

if ($action === 'status') {
  $statut = strtoupper(trim($_POST['statut'] ?? ''));
  if (!in_array($statut, $statutAllowed, true)) {
    header("Location: staffs.php");
    exit;
  }
  $st = $pdo->prepare("UPDATE personnel SET statut = ? WHERE id_personnel = ?");
  $st->execute([$statut, $id]);
}

if ($action === 'role') {
  $role = strtoupper(trim($_POST['role'] ?? ''));
  if (!in_array($role, $rolesAllowed, true)) {
    header("Location: staffs.php");
    exit;
  }
  $st = $pdo->prepare("UPDATE personnel SET role = ? WHERE id_personnel = ?");
  $st->execute([$role, $id]);
}

header("Location: staffs.php");
exit;
