<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Succès | La Guerra Palace</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body style="display: flex; justify-content: center; align-items: center; height: 100vh; background: #f4f7f6;">
    <div style="text-align: center; background: white; padding: 40px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
        <div style="font-size: 50px; color: #22c55e;">✔</div>
        <h1 style="color: #333;">Réservation Confirmée !</h1>
        <p style="color: #666;">Merci pour votre confiance. Votre numéro de réservation est le <strong>#<?= $_GET['id'] ?? '000' ?></strong>.</p>
        <p>L'équipe de <strong>La Guerra Palace</strong> vous contactera bientôt.</p>
        <a href="home.php" style="display: inline-block; margin-top: 20px; padding: 10px 20px; background: #3498db; color: white; text-decoration: none; border-radius: 5px;">Retour à l'accueil</a>
    </div>
</body>
</html>