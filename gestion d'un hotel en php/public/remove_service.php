<?php
declare(strict_types=1);
session_start();
define('BASE_URL','/guerra_palace');
require_once __DIR__ . '/../config/bd.php';

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
  header("Location: " . BASE_URL . "/public/home.php");
  exit;
}

$id_reservation = (int)($_POST['id_reservation'] ?? 0);
$id = (int)($_POST['id'] ?? 0);

if($id_reservation<=0 || $id<=0){
  $_SESSION['flash_error'] = "Suppression impossible.";
  header("Location: experiences.php?id_reservation=".$id_reservation);
  exit;
}

$del = $pdo->prepare("DELETE FROM reservation_services WHERE id=? AND id_reservation=?");
$del->execute([$id, $id_reservation]);

/* Recalcul totals */
$sum = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM reservation_services WHERE id_reservation=?");
$sum->execute([$id_reservation]);
$totalServices = (float)$sum->fetchColumn();

$stR = $pdo->prepare("SELECT COALESCE(total_final,total,0) FROM reservations WHERE id_reservation=? LIMIT 1");
$stR->execute([$id_reservation]);
$hebergement = (float)$stR->fetchColumn();

$totalGlobal = $hebergement + $totalServices;

$upd = $pdo->prepare("UPDATE reservations SET total_services=?, total_global=? WHERE id_reservation=?");
$upd->execute([$totalServices, $totalGlobal, $id_reservation]);

$_SESSION['flash_ok'] = "Service retiré ✅";
header("Location: experiences.php?id_reservation=".$id_reservation);
exit;
