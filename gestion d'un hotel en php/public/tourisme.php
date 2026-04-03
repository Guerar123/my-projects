<?php
// 1. Inclusion avec le bon chemin
require_once('../config/bd.php'); 

try {
    // 2. Utilisation de la variable $pdo définie dans ton fichier bd.php
    $query = "SELECT * FROM services_touristiques WHERE actif = 1";
    $stmt = $pdo->query($query);
    $services = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Erreur lors de la récupération : " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Tourisme - La Guerra Palace</title>
    <style>
        .tour-container { display: flex; flex-wrap: wrap; gap: 20px; padding: 20px; }
        .tour-card { border: 1px solid #ddd; border-radius: 10px; width: 300px; padding: 15px; background: #fff; }
        .price { color: #27ae60; font-weight: bold; }
        .btn-reserve { background: #e67e22; color: white; border: none; padding: 10px; width: 100%; cursor: pointer; border-radius: 5px; }
    </style>
</head>
<body>

<h1>Activités & Tourisme</h1>

<div class="tour-container">
    <?php foreach($services as $row): ?>
    <div class="tour-card">
        <h3><?php echo htmlspecialchars($row['nom']); ?></h3>
        <p><?php echo htmlspecialchars($row['description']); ?></p>
        <p class="price"><?php echo number_format($row['prix'], 0, ',', ' '); ?> FCFA</p>
        
        <form action="reserver_service.php" method="POST">
            <input type="hidden" name="id_service" value="<?php echo $row['id_service']; ?>">
            <button type="submit" class="btn-reserve">Réserver</button>
        </form>
    </div>
    <?php endforeach; ?>
</div>

</body>
</html>