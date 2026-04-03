<?php
require_once('../config/bd.php'); 
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id_service'])) {
    // On suppose que l'ID du client est stocké en session après sa connexion
    $id_client = $_SESSION['user_id'] ?? 1; // '1' est un exemple si tu n'as pas encore géré la session
    $id_service = $_POST['id_service'];
    $date_prestation = date('Y-m-d'); 

    try {
        $sql = "INSERT INTO reservations_tourisme (id_client, id_service, date_prestation) VALUES (?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id_client, $id_service, $date_prestation]);

        echo "<script>alert('Merci ! Votre demande pour ce service a été enregistrée.'); window.location.href='tourisme.php';</script>";
    } catch (PDOException $e) {
        die("Erreur de réservation : " . $e->getMessage());
    }
}