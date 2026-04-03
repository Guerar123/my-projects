<?php
require_once '../keyce-inscription/config/db.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: index.php");
    exit();
}

// 1. Récupération des données de l'étudiant
$stmt = $pdo->prepare("SELECT * FROM inscriptions WHERE id = ?");
$stmt->execute([$id]);
$s = $stmt->fetch();

if (!$s) {
    header("Location: index.php");
    exit();
}

$errors = [];
$success = false;

// 2. Traitement de la modification
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nom = strtoupper(trim($_POST['nom']));
    $prenom = ucwords(strtolower(trim($_POST['prenom'])));
    $email = trim($_POST['email']);
    $telephone = trim($_POST['telephone']);
    $filiere = $_POST['filiere'];
    $niveau = $_POST['niveau'];
    $statut = $_POST['statut'];
    $date_naissance = $_POST['date_naissance'];

    // Validation email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Format d'email invalide.";
    }

    // Vérification unicité email (sauf pour cet ID)
    $checkEmail = $pdo->prepare("SELECT id FROM inscriptions WHERE email = ? AND id != ?");
    $checkEmail->execute([$email, $id]);
    if ($checkEmail->fetch()) {
        $errors[] = "Cet email est déjà utilisé par un autre étudiant.";
    }

    if (empty($errors)) {
        $sql = "UPDATE inscriptions SET 
                nom = ?, prenom = ?, email = ?, telephone = ?, 
                filiere = ?, niveau = ?, statut = ?, date_naissance = ? 
                WHERE id = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$nom, $prenom, $email, $telephone, $filiere, $niveau, $statut, $date_naissance, $id]);
        
        // Redirection vers le détail avec message de succès
        header("Location: view.php?id=$id&msg=updated");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier - <?= $s['matricule'] ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background-color: #f1f5f9;
            margin: 0;
            font-family: 'Segoe UI', sans-serif;
        }

        .edit-card {
            background: white;
            width: 100%;
            max-width: 700px;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.05);
        }

        .header-box {
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 20px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .matricule-badge {
            background: #e0e7ff;
            color: #4338ca;
            padding: 5px 12px;
            border-radius: 6px;
            font-family: monospace;
            font-weight: bold;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .full { grid-column: span 2; }

        .field { display: flex; flex-direction: column; gap: 6px; }

        label { font-size: 0.85rem; font-weight: 600; color: #475569; }

        input, select {
            padding: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 0.95rem;
            background: #fff;
        }

        input[readonly] { background: #f8fafc; cursor: not-allowed; color: #94a3b8; }

        .status-section {
            background: #fff7ed;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #ffedd5;
            margin-top: 10px;
        }

        .btn-save {
            background: #2563eb;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            margin-top: 20px;
        }

        .error-msg {
            background: #fee2e2;
            color: #991b1b;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>

<div class="edit-card">
    <div class="header-box">
        <div>
            <h1 style="margin:0; font-size: 1.4rem;">Modifier le dossier</h1>
            <a href="view.php?id=<?= $id ?>" style="color: #64748b; font-size: 0.8rem; text-decoration: none;">← Annuler et retourner</a>
        </div>
        <span class="matricule-badge"><?= $s['matricule'] ?></span>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="error-msg">
            <?php foreach ($errors as $e) echo "<div>• $e</div>"; ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="form-grid">
        <div class="field">
            <label>Matricule (Non modifiable)</label>
            <input type="text" value="<?= $s['matricule'] ?>" readonly>
        </div>

        <div class="field">
            <label>Date de naissance</label>
            <input type="date" name="date_naissance" value="<?= $s['date_naissance'] ?>" required>
        </div>

        <div class="field">
            <label>Nom</label>
            <input type="text" name="nom" value="<?= htmlspecialchars($s['nom']) ?>" required>
        </div>

        <div class="field">
            <label>Prénom</label>
            <input type="text" name="prenom" value="<?= htmlspecialchars($s['prenom']) ?>" required>
        </div>

        <div class="field full">
            <label>Email</label>
            <input type="email" name="email" value="<?= htmlspecialchars($s['email']) ?>" required>
        </div>

        <div class="field">
            <label>Téléphone</label>
            <input type="text" name="telephone" value="<?= htmlspecialchars($s['telephone']) ?>">
        </div>

        <div class="field">
            <label>Filière</label>
            <select name="filiere">
                <?php 
                $filieres = ["Génie Logiciel", "IABD", "RSI", "ISRIMC"];
                foreach($filieres as $f) {
                    $sel = ($s['filiere'] == $f) ? 'selected' : '';
                    echo "<option value='$f' $sel>$f</option>";
                }
                ?>
            </select>
        </div>

        <div class="field">
            <label>Niveau</label>
            <select name="niveau">
                <?php 
                $niveaux = ["L1", "L2", "L3", "M1", "M2"];
                foreach($niveaux as $n) {
                    $sel = ($s['niveau'] == $n) ? 'selected' : '';
                    echo "<option value='$n' $sel>$n</option>";
                }
                ?>
            </select>
        </div>

        <div class="field status-section">
            <label style="color: #9a3412;">Statut de l'inscription</label>
            <select name="statut">
                <option value="en_attente" <?= $s['statut'] == 'en_attente' ? 'selected' : '' ?>>En attente</option>
                <option value="validee" <?= $s['statut'] == 'validee' ? 'selected' : '' ?>>Validée</option>
                <option value="refusee" <?= $s['statut'] == 'refusee' ? 'selected' : '' ?>>Refusée</option>
            </select>
        </div>

        <div class="full">
            <button type="submit" class="btn-save">Enregistrer les modifications</button>
        </div>
    </form>
</div>

</body>
</html>