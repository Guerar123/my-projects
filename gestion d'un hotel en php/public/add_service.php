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
$categorie = trim($_POST['categorie'] ?? '');
$labelFromForm = trim($_POST['titre'] ?? ($_POST['libelle'] ?? '')); // accepte titre OU libelle
$description = trim($_POST['description'] ?? '');
$prix = (float)($_POST['prix_unitaire'] ?? 0);
$qte = max(1, (int)($_POST['quantite'] ?? 1));

if($id_reservation<=0 || $categorie==='' || $labelFromForm==='' || $prix<=0){
  $_SESSION['flash_error'] = "Service invalide.";
  header("Location: experiences.php?id_reservation=".$id_reservation);
  exit;
}

/* ✅ Détecte automatiquement si la colonne s'appelle 'titre' ou 'libelle' */
try {
  $cols = $pdo->query("DESCRIBE reservation_services")->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
  $_SESSION['flash_error'] = "Table reservation_services introuvable ou inaccessible.";
  header("Location: experiences.php?id_reservation=".$id_reservation);
  exit;
}

$labelCol = in_array('titre', $cols, true) ? 'titre' : (in_array('libelle', $cols, true) ? 'libelle' : null);
if($labelCol === null){
  $_SESSION['flash_error'] = "La table reservation_services doit avoir une colonne 'titre' ou 'libelle'.";
  header("Location: experiences.php?id_reservation=".$id_reservation);
  exit;
}

$total = $prix * $qte;

/* ✅ Si déjà ajouté -> augmenter quantité */
$sqlFind = "SELECT id, quantite, prix_unitaire FROM reservation_services
            WHERE id_reservation=? AND categorie=? AND {$labelCol}=? LIMIT 1";
$st = $pdo->prepare($sqlFind);
$st->execute([$id_reservation, $categorie, $labelFromForm]);
$row = $st->fetch(PDO::FETCH_ASSOC);

if($row){
  $newQte = (int)$row['quantite'] + $qte;
  $newTotal = $newQte * $prix;

  $up = $pdo->prepare("UPDATE reservation_services
                       SET quantite=?, prix_unitaire=?, total=?
                       WHERE id=?");
  $up->execute([$newQte, $prix, $newTotal, (int)$row['id']]);

} else {
  // ✅ Insert compatible (titre/libelle + description si existe)
  $hasDesc = in_array('description', $cols, true);

  if($hasDesc){
    $ins = $pdo->prepare("INSERT INTO reservation_services (id_reservation, categorie, {$labelCol}, description, prix_unitaire, quantite, total)
                          VALUES (?,?,?,?,?,?,?)");
    $ins->execute([$id_reservation, $categorie, $labelFromForm, $description, $prix, $qte, $total]);
  } else {
    $ins = $pdo->prepare("INSERT INTO reservation_services (id_reservation, categorie, {$labelCol}, prix_unitaire, quantite, total)
                          VALUES (?,?,?,?,?,?)");
    $ins->execute([$id_reservation, $categorie, $labelFromForm, $prix, $qte, $total]);
  }
}

/* ✅ Recalcul totals -> reservations */
$sum = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM reservation_services WHERE id_reservation=?");
$sum->execute([$id_reservation]);
$totalServices = (float)$sum->fetchColumn();

$stR = $pdo->prepare("SELECT COALESCE(total_final,total,0) FROM reservations WHERE id_reservation=? LIMIT 1");
$stR->execute([$id_reservation]);
$hebergement = (float)$stR->fetchColumn();

$totalGlobal = $hebergement + $totalServices;

/* si tes colonnes n’existent pas, on n’échoue pas : on tente puis on ignore */
try {
  $upd = $pdo->prepare("UPDATE reservations SET total_services=?, total_global=? WHERE id_reservation=?");
  $upd->execute([$totalServices, $totalGlobal, $id_reservation]);
} catch (Exception $e) {
  // si total_services/total_global n'existent pas encore, tu les ajouteras plus tard
}

$_SESSION['flash_ok'] = "Ajouté à la facture ✅";
header("Location: experiences.php?id_reservation=".$id_reservation);
exit;
