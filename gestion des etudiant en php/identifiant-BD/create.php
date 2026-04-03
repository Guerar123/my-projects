
<?php
require_once '../keyce-inscription/config/db.php';

$errors = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nom = strtoupper(trim($_POST['nom']));
    $prenom = ucwords(strtolower(trim($_POST['prenom'])));
    $email = trim($_POST['email']);
    $date_naissance = $_POST['date_naissance'];
    $telephone = trim($_POST['telephone']);
    $filiere = $_POST['filiere'];
    $niveau = $_POST['niveau'];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'adresse email n'est pas valide.";
    }

    $checkEmail = $pdo->prepare("SELECT id FROM inscriptions WHERE email = ?");
    $checkEmail->execute([$email]);
    if ($checkEmail->fetch()) {
        $errors[] = "Cet email est déjà utilisé pour une autre inscription.";
    }

    if (empty($errors)) {
        $annee_actuelle = date('Y');
        
        $query = $pdo->query("SELECT MAX(id) as last_id FROM inscriptions");
        $res = $query->fetch();
        $next_number = ($res['last_id'] ?? 0) + 1;
        
        $compteur = str_pad($next_number, 4, "0", STR_PAD_LEFT);
        $matricule = "K-" . $annee_actuelle . "-" . $compteur;

        $sql = "INSERT INTO inscriptions (
                    matricule, nom, prenom, date_naissance, 
                    email, telephone, filiere, niveau, 
                    annee_scolaire, statut
                ) VALUES (
                    :matricule, :nom, :prenom, :date_n, 
                    :email, :tel, :filiere, :niveau, 
                    CURDATE(), 'en_attente'
                )";
        
        $stmt = $pdo->prepare($sql);
        
        try {
            $stmt->execute([
                ':matricule' => $matricule,
                ':nom'       => $nom,
                ':prenom'    => $prenom,
                ':date_n'    => $date_naissance,
                ':email'     => $email,
                ':tel'       => $telephone,
                ':filiere'   => $filiere,
                ':niveau'    => $niveau
            ]);

            header("Location: index.php?msg=success");
            exit();
        } catch (PDOException $e) {
            $errors[] = "Erreur technique lors de l'enregistrement : " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keyce - Nouvelle Inscription</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background-color: #f1f5f9;
        }

        .form-card {
            background: white;
            width: 100%;
            max-width: 650px;
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.05);
        }

        .form-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .form-header h1 {
            font-size: 1.5rem;
            color: #1e293b;
            margin: 0;
        }

        .form-header p {
            color: #64748b;
            font-size: 0.9rem;
            margin-top: 5px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .full-width {
            grid-column: span 2;
        }

        .field-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #475569;
        }

        input, select {
            padding: 12px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.2s;
            outline: none;
            background: #f8fafc;
        }

        input:focus, select:focus {
            border-color: #2563eb;
            background: white;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .btn-submit {
            background: #2563eb;
            color: white;
            border: none;
            padding: 14px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            width: 100%;
            margin-top: 20px;
            transition: background 0.3s;
        }

        .btn-submit:hover {
            background: #1d4ed8;
        }

        .btn-back {
            display: inline-block;
            margin-bottom: 20px;
            color: #64748b;
            text-decoration: none;
            font-size: 0.9rem;
        }

        .btn-back:hover {
            color: #1e293b;
        }

        .error-list {
            background: #fff1f2;
            border-left: 4px solid #f43f5e;
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 4px;
        }

        .error-item {
            color: #be123c;
            font-size: 0.85rem;
            list-style: none;
        }
    </style>
</head>
<body>

<div class="form-card">
    <a href="index.php" class="btn-back">← Retour à la liste</a>
    
    <div class="form-header">
        <h1>Inscription Étudiant</h1>
        <p>Remplissez les informations pour créer un nouveau dossier</p>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="error-list">
            <?php foreach ($errors as $error): ?>
                <li class="error-item">⚠️ <?= $error ?></li>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="create.php" class="form-grid">
        <div class="field-group">
            <label>Nom</label>
            <input type="text" name="nom" placeholder="Ex: DOE" value="<?= $_POST['nom'] ?? '' ?>" required>
        </div>

        <div class="field-group">
            <label>Prénom</label>
            <input type="text" name="prenom" placeholder="Ex: John" value="<?= $_POST['prenom'] ?? '' ?>" required>
        </div>

        <div class="field-group full-width">
            <label>Adresse Email</label>
            <input type="email" name="email" placeholder="john.doe@example.com" value="<?= $_POST['email'] ?? '' ?>" required>
        </div>

        <div class="field-group">
            <label>Date de naissance</label>
            <input type="date" name="date_naissance" value="<?= $_POST['date_naissance'] ?? '' ?>" required>
        </div>

        <div class="field-group">
            <label>Téléphone</label>
            <input type="tel" name="telephone" placeholder="6xx xxx xxx" value="<?= $_POST['telephone'] ?? '' ?>">
        </div>

        <div class="field-group">
            <label>Filière</label>
            <select name="filiere" required>
                <option value="">Choisir...</option>
                <option value="Génie Logiciel">Génie Logiciel</option>
                <option value="IABD">IABD</option>
                <option value="RSI">RSI</option>
                <option value="ISRIMC">ISRIMC</option>
            </select>
        </div>

        <div class="field-group">
            <label>Niveau</label>
            <select name="niveau" required>
                <option value="">Choisir...</option>
                <option value="L1">L1</option>
                <option value="L2">L2</option>
                <option value="L3">L3</option>
                <option value="M1">M1</option>
                <option value="M2">M2</option>
            </select>
        </div>

        <div class="full-width">
            <button type="submit" class="btn-submit">Valider l'inscription</button>
        </div>
    </form>
</div>

</body>
</html>