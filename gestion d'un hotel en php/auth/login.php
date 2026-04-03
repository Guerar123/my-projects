<?php
declare(strict_types=1);
session_start();

define('BASE_URL', '/GUERRA_PALACE');

require_once __DIR__ . '/../config/bd.php';

$error = "";

// ✅ si déjà connecté → dashboard
if (isset($_SESSION['user'])) {
  header("Location: " . BASE_URL . "../auth/login.php");
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = trim($_POST['email'] ?? ''); 
  $password = $_POST['password'] ?? '';

  if ($email === '' || $password === '') {
    $error = "Veuillez remplir tous les champs.";
  } else {
    $sql = "SELECT id_user, nom, prenom, email, password_hash, role, is_active
            FROM utilisateurs
            WHERE email = :email
            LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
      $error = "Email ou mot de passe incorrect.";
    } elseif ((int)$user['is_active'] !== 1) {
      $error = "Compte désactivé.";
    } elseif (!password_verify($password, $user['password_hash'])) {
      $error = "Email ou mot de passe incorrect.";
    } else {
      session_regenerate_id(true);

      $_SESSION['user'] = [
        'id' => (int)$user['id_user'],
        'nom' => $user['nom'] ?? '',
        'prenom' => $user['prenom'] ?? '',
        'email' => $user['email'] ?? '',
        'role' => $user['role'] ?? '',
      ];

      // last_login (si la colonne existe)
      try {
        $pdo->prepare("UPDATE utilisateurs SET last_login = NOW() WHERE id_user = :id")
            ->execute(['id' => (int)$user['id_user']]);
      } catch (Throwable $e) {
        // ignore
      }

      // ✅ après connexion → dashboard
      header("Location: " . BASE_URL . "/public/dashboard.php");
      exit;
    }
  }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - La Guerra Palace</title>

  <!-- ✅ liens cohérents -->
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/site.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/login.css">
</head>
<body>

<section class="login-hero">
  <div>
    <!-- ✅ retour vers public/home.php -->
    <a href="<?= BASE_URL ?>/public/home.php" class="button">Retour</a>
  </div>

  <div class="login-wrap">
    <div class="login-info">
      <div class="tag">Accès personnel</div>
      <h1>Bienvenue à<br>La Guerra Palace</h1>
      <p>Connectez-vous pour accéder au tableau de bord et gérer les chambres, clients, réservations et paiements.</p>
      <div class="feature">
        <div class="pill">✨ Interface premium</div>
        <div class="pill">🔒 Accès sécurisé</div>
        <div class="pill">📅 Réservations</div>
        <div class="pill">💳 Paiements</div>
      </div>
    </div>

    <div class="login-box">
      <h2>Connexion</h2>
      <p class="hint">Entrez vos identifiants pour continuer.</p>

      <?php if (!empty($error)): ?>
        <div class="alert"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="post" autocomplete="on">
        <div class="field">
          <label>Email</label>
          <div class="input">
            <span>👤</span>
            <input type="email" name="email" placeholder="admin@laguerrapalace.com" required autofocus>
          </div>
        </div>

        <div class="field">
          <label>Mot de passe</label>
          <div class="input">
            <span>🔒</span>
            <input type="password" name="password" placeholder="••••••••" required>
          </div>
        </div>

        <button class="btn-dark" type="submit">Se connecter</button>
      </form>

      <div class="small">© <?= date("Y") ?> La Guerra Palace</div>
    </div>
  </div>
</section>

</body></html> 