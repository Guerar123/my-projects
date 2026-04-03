<?php
require_once '../keyce-inscription/config/db.php';

$statut_filtre = $_GET['statut'] ?? '';
$sql = "SELECT * FROM inscriptions";
$params = [];

if ($statut_filtre !== '') {
    $sql .= " WHERE statut = :statut";
    $params[':statut'] = $statut_filtre;
}

$sql .= " ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$inscriptions = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Keyce - Gestion Inscriptions</title>
    <style>
        :root {
    --primary: #2563eb;
    --secondary: #64748b;
    --success: #22c55e;
    --danger: #ef4444;
    --warning: #f59e0b;
    --bg: #f8fafc;
    --text: #1e293b;
}

body {
    font-family: 'Segoe UI', system-ui, sans-serif;
    background-color: var(--bg);
    color: var(--text);
    margin: 0;
    padding: 20px;
}

.container {
    max-width: 1100px;
    margin: 0 auto;
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.btn-add {
    background-color: var(--primary);
    color: white;
    padding: 10px 20px;
    text-decoration: none;
    border-radius: 6px;
    font-weight: 600;
    transition: 0.3s;
}

.btn-add:hover { opacity: 0.9; }

.filters {
    display: flex;
    gap: 15px;
    align-items: center;
    margin-bottom: 20px;
    background: #f1f5f9;
    padding: 15px;
    border-radius: 8px;
}

select {
    padding: 8px;
    border: 1px solid #cbd5e1;
    border-radius: 4px;
    outline: none;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
}

th {
    text-align: left;
    background: #f8fafc;
    padding: 15px;
    color: var(--secondary);
    text-transform: uppercase;
    font-size: 0.85rem;
    border-bottom: 2px solid #e2e8f0;
}

td {
    padding: 15px;
    border-bottom: 1px solid #e2e8f0;
}

.badge {
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
}

.en_attente { background: #fef3c7; color: #92400e; }
.validee { background: #dcfce7; color: #166534; }
.refusee { background: #fee2e2; color: #991b1b; }

.actions a {
    text-decoration: none;
    margin-right: 10px;
    font-size: 0.9rem;
    font-weight: 500;
}

.view { color: var(--primary); }
.edit { color: var(--warning); }
.delete { color: var(--danger); }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>Inscriptions <small style="color: var(--secondary); font-weight: 400;">(<?= count($inscriptions) ?>)</small></h1>
        <a href="create.php" class="btn-add">+ Nouvelle inscription</a>
    </div>

    <div class="filters">
        <span>Filtrer par :</span>
        <form method="GET">
            <select name="statut" onchange="this.form.submit()">
                <option value="">Tous les dossiers</option>
                <option value="en_attente" <?= $statut_filtre == 'en_attente' ? 'selected' : '' ?>>En attente</option>
                <option value="validee" <?= $statut_filtre == 'validee' ? 'selected' : '' ?>>Validées</option>
                <option value="refusee" <?= $statut_filtre == 'refusee' ? 'selected' : '' ?>>Refusées</option>
            </select>
        </form>
    </div>

    <table>
        <thead>
            <tr>
                <th>Matricule</th>
                <th>Étudiant</th>
                <th>Filière & Niveau</th>
                <th>Statut</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($inscriptions as $row): ?>
            <tr>
                <td><strong><?= $row['matricule'] ?></strong></td>
                <td>
                    <div style="font-weight: 600;"><?= htmlspecialchars($row['nom']) ?></div>
                    <div style="font-size: 0.85rem; color: var(--secondary);"><?= htmlspecialchars($row['prenom']) ?></div>
                </td>
                <td>
                    <?= htmlspecialchars($row['filiere']) ?> 
                    <span style="color: var(--secondary); font-size: 0.9rem;">(<?= $row['niveau'] ?>)</span>
                </td>
                <td>
                    <span class="badge <?= $row['statut'] ?>">
                        <?= str_replace('_', ' ', $row['statut']) ?>
                    </span>
                </td>
                <td class="actions">
                    <a href="view.php?id=<?= $row['id'] ?>" class="view">Détails</a>
                    <a href="edit.php?id=<?= $row['id'] ?>" class="edit">Modifier</a>
                    <a href="delete.php?id=<?= $row['id'] ?>" class="delete" onclick="return confirm('Supprimer ce dossier ?')">Supprimer</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

</body>
</html>