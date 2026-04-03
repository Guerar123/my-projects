<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/bd.php';

define('BASE_URL', '/GUERRA_PALACE');

if (!isset($_SESSION['client'])) {
  header("Location: " . BASE_URL . "/public/login_client.php");
  exit;
}

$id_client = (int)($_SESSION['client']['id_client'] ?? 0);
$id_reservation = (int)($_GET['id_reservation'] ?? 0);
if ($id_client <= 0) die("Client invalide.");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $note = (int)($_POST['note'] ?? 0);
  $commentaire = trim($_POST['commentaire'] ?? '');

  if ($note < 1 || $note > 5) die("Note invalide.");

  $st = $pdo->prepare("INSERT INTO avis (id_client, id_reservation, note, commentaire, statut) VALUES (?,?,?,?, 'PENDING')");
  $st->execute([$id_client, $id_reservation ?: null, $note, $commentaire ?: null]);

  $_SESSION['flash'] = "✅ Merci ! Ton avis a été envoyé (en attente de validation).";
  header("Location: " . BASE_URL . "/public/mes_reservations.php");
  exit;
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Laisser un avis</title>
<style>
  body{margin:0;font-family:system-ui;background:#f4f6fb;color:#0f172a}
  .wrap{max-width:720px;margin:50px auto;padding:0 16px}
  .card{background:#fff;border:1px solid #e5e7eb;border-radius:18px;padding:16px;box-shadow:0 20px 60px rgba(2,6,23,.08)}
  .row{margin:12px 0}
  label{font-weight:800}
  textarea,input{width:100%;padding:12px;border-radius:12px;border:1px solid #e5e7eb}
  .stars{display:flex;gap:10px;margin-top:8px}
  .stars label{font-weight:900;cursor:pointer}
  .btn{margin-top:12px;width:100%;padding:14px;border:none;border-radius:999px;background:#0f172a;color:#fff;font-weight:900;cursor:pointer}
</style>
</head>
<body>
<div class="wrap">
  <div class="card">
    <h2>⭐ Laisser un avis</h2>

    <form method="post">
      <div class="row">
        <label>Note (1 à 5)</label>
        <div class="stars">
          <?php for($i=1;$i<=5;$i++): ?>
            <label>
              <input type="radio" name="note" value="<?= $i ?>" required> <?= $i ?>⭐
            </label>
          <?php endfor; ?>
        </div>
      </div>

      <div class="row">
        <label>Commentaire (optionnel)</label>
        <textarea name="commentaire" rows="5" placeholder="Ton expérience à La Guerra Palace..."></textarea>
      </div>

      <button class="btn" type="submit">Envoyer mon avis</button>
    </form>
  </div>
</div>
</body>
</html>
