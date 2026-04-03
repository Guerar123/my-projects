<?php
require_once '../keyce-inscription/config/db.php';
$id = $_GET['id'] ?? null;
$stmt = $pdo->prepare("SELECT * FROM inscriptions WHERE id = ?");
$stmt->execute([$id]);
$s = $stmt->fetch();

if (!$s) { header("Location: index.php"); exit(); }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Détails - <?= $s['matricule'] ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
        .profile-card { background: white; max-width: 600px; margin: 40px auto; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .profile-header { background: #f8fafc; padding: 25px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
        .info-grid { padding: 25px; display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .info-item label { display: block; font-size: 0.8rem; color: #64748b; text-transform: uppercase; margin-bottom: 5px; font-weight: 700; }
        .info-item span { font-size: 1rem; color: #1e293b; font-weight: 500; }
        .footer-actions { padding: 20px; background: #f8fafc; display: flex; gap: 10px; justify-content: flex-end; }
        .btn { padding: 8px 16px; border-radius: 6px; text-decoration: none; font-size: 0.9rem; font-weight: 600; }
        .btn-edit { background: #f59e0b; color: white; }
        .btn-del { background: #ef4444; color: white; }
    </style>
</head>
<body>
    <div class="profile-card">
        <div class="profile-header">
            <div>
                <h2 style="margin:0;"><?= $s['nom'] ?> <?= $s['prenom'] ?></h2>
                <code style="color: #2563eb;"><?= $s['matricule'] ?></code>
            </div>
            <span class="badge <?= $s['statut'] ?>"><?= ucfirst(str_replace('_', ' ', $s['statut'])) ?></span>
        </div>
        
        <div class="info-grid">
            <div class="info-item"><label>Email</label><span><?= $s['email'] ?></span></div>
            <div class="info-item"><label>Téléphone</label><span><?= $s['telephone'] ?: 'Non renseigné' ?></span></div>
            <div class="info-item"><label>Filière</label><span><?= $s['filiere'] ?></span></div>
            <div class="info-item"><label>Niveau</label><span><?= $s['niveau'] ?></span></div>
            <div class="info-item"><label>Né(e) le</label><span><?= date('d/m/Y', strtotime($s['date_naissance'])) ?></span></div>
            <div class="info-item"><label>Date Inscription</label><span><?= date('d/m/Y', strtotime($s['annee_scolaire'])) ?></span></div>
        </div>

        <div class="footer-actions">
            <a href="index.php" class="btn" style="background: #e2e8f0; color: #475569;">Retour</a>
            <a href="edit.php?id=<?= $s['id'] ?>" class="btn btn-edit">Modifier</a>
            <a href="delete.php?id=<?= $s['id'] ?>" class="btn btn-del" onclick="return confirm('Supprimer définitivement ?')">Supprimer</a>
        </div>
    </div>
</body>
</html>