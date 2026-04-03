<?php
require_once '../keyce-inscription/config/db.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM inscriptions WHERE id = ?");
        $stmt->execute([$id]);
        
        // Redirection avec un message succès
        header("Location: index.php?msg=deleted");
        exit();
    } catch (PDOException $e) {
        die("Erreur lors de la suppression : " . $e->getMessage());
    }
} else {
    header("Location: index.php");
    exit();
}