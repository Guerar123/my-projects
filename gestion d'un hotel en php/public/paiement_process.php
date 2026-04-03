<?php
declare(strict_types=1);
session_start();

define('BASE_URL', '/guerra_palace');
require_once __DIR__ . '/../config/bd.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') die("Accès invalide.");

$id_reservation = (int)($_POST['id_reservation'] ?? 0);
$methode = $_POST['methode'] ?? '';
$montant = (float)($_POST['montant'] ?? 0);

if ($id_reservation <= 0 || $montant <= 0 || $methode === '') {
  die("Paiement invalide.");
}

/* Générer une référence */
$reference = "LGP-" . date("Ymd") . "-" . rand(1000,9999);

try {
  $pdo->beginTransaction();

  /* Enregistrer paiement */
  $ins = $pdo->prepare("
    INSERT INTO paiements (id_reservation, methode, montant, reference, statut)
    VALUES (?, ?, ?, ?, 'PAYE')
  ");
  $ins->execute([$id_reservation, $methode, $montant, $reference]);

  /* Confirmer réservation */
  $up = $pdo->prepare("
    UPDATE reservations SET statut='CONFIRMED'
    WHERE id_reservation=?
  ");
  $up->execute([$id_reservation]);

  $pdo->commit();

  header("Location: " . BASE_URL . "/public/facture.php?id_reservation=" . $id_reservation);
  exit;

} catch (Exception $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  die("Erreur paiement.");
}
