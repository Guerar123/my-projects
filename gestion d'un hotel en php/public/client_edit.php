<?php declare(strict_types=1);
session_start();

define('BASE_URL', '/GUERRA_PALACE');
require_once __DIR__ . '/../config/bd.php';

if (!isset($_SESSION['user']) || (($_SESSION['user']['role'] ?? '') !== 'ADMIN')) {
  header("Location: " . BASE_URL . "/public/auth/login.php");
  exit;
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { die("Client invalide."); }

function defaultRemise(string $f): int {
  return match(strtoupper($f)) {
    'SILVER' => 5,
    'GOLD' => 10,
    'VIP' => 15,
    default => 0
  };
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $fidelite = strtoupper(trim($_POST['fidelite'] ?? 'STANDARD'));
  $remise_pct = trim($_POST['remise_pct'] ?? '');

  if (!in_array($fidelite, ['STANDARD','SILVER','GOLD','VIP'], true)) {
    $error = "Niveau fidélité invalide.";
  } else {
    // ✅ Si admin laisse vide, on applique le % par défaut du niveau
    if ($remise_pct === '') {
      $remise = defaultRemise($fidelite);
    } else {
      $remise = (int)$remise_pct;
      if ($remise < 0) $remise = 0;
      if ($remise > 80) $remise = 80; // limite sécurité
    }

    $upd = $pdo->prepare("UPDATE clients SET fidelite = :f, remise_pct = :r WHERE id_client = :id");
    $upd->execute(['f'=>$fidelite, 'r'=>$remise, 'id'=>$id]);
    $success = "Client mis à jour ✅";
  }
}

/* Récupération client */
$st = $pdo->prepare("SELECT * FROM clients WHERE id_client = ?");
$st->execute([$id]);
$client = $st->fetch(PDO::FETCH_ASSOC);
if (!$client) { die("Client introuvable."); }

/* Résumé réservations */
$sum = $pdo->prepare("
  SELECT 
    COUNT(*) AS nb,
    COALESCE(SUM(CASE WHEN statut <> 'CANCELLED' THEN
      CASE WHEN total_final > 0 THEN total_final ELSE total END
    ELSE 0 END),0) AS total_depense,
    MAX(created_at) AS last_at
  FROM reservations
  WHERE id_client = ?
");
$sum->execute([$id]);
$resume = $sum->fetch(PDO::FETCH_ASSOC);

function h(?string $s): string { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Modifier client - La Guerra Palace</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="../assets/css/style.css">
  <style>
    .grid2{display:grid;grid-template-columns:1fr 1fr;gap:16px}
    .field{display:flex;flex-direction:column;gap:8px;margin:10px 0}
    .inp{padding:10px 12px;border:1px solid #e2e8f0;border-radius:10px}
    .btn{padding:10px 12px;border-radius:10px;border:0;cursor:pointer}
    .btn-primary{background:#0b2a55;color:#fff}
    .btn-ghost{background:#eef3f7;color:#0b2a55;text-decoration:none;display:inline-block}
    .alert{padding:10px 12px;border-radius:10px;margin:10px 0}
    .ok{background:#ecfdf5;color:#065f46}
    .bad{background:#fef2f2;color:#991b1b}
  </style>
</head>
<body>
<div class="container">
  <aside class="sidebar">
    <div class="logo-area">
      <i class="fa-solid fa-hotel"></i> <span>La Guerra Palace</span>
    </div>
    <nav>
      <a href="dashboard.php"><i class="fa-solid fa-table-cells-large"></i> Dashboard</a>
      <a href="clients.php" class="active"><i class="fa-solid fa-user-group"></i> Clients</a>
    </nav>
  </aside>

  <main class="content">
    <header class="topbar">
      <h1>Modifier client</h1>
      <div class="topbar-right">
        <a class="btn-ghost" href="clients.php">← Retour</a>
      </div>
    </header>

    <?php if ($success): ?><div class="alert ok"><?= h($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert bad"><?= h($error) ?></div><?php endif; ?>

    <section class="card">
      <div class="card-header"><h3><?= h($client['nom']) ?> <?= h($client['prenom']) ?> (#<?= (int)$client['id_client'] ?>)</h3></div>

      <div class="grid2">
        <div>
          <p><b>Email :</b> <?= h($client['email']) ?></p>
          <p><b>Téléphone :</b> <?= h($client['telephone']) ?></p>
          <p><b>Nationalité :</b> <?= h($client['nationalite']) ?></p>
          <p><b>Créé :</b> <?= h($client['created_at']) ?></p>
        </div>
        <div>
          <p><b>Réservations :</b> <?= (int)($resume['nb'] ?? 0) ?></p>
          <p><b>Total dépensé :</b> <?= number_format((float)($resume['total_depense'] ?? 0), 0, ' ', ' ') ?></p>
          <p><b>Dernière activité :</b> <?= h($resume['last_at'] ?? '-') ?></p>
        </div>
      </div>

      <hr style="border:0;border-top:1px solid #e2e8f0;margin:14px 0">

      <form method="post">
        <div class="field">
          <label><b>Fidélité</b></label>
          <select class="inp" name="fidelite">
            <?php foreach(['STANDARD','SILVER','GOLD','VIP'] as $f): ?>
              <option value="<?= $f ?>" <?= (strtoupper((string)$client['fidelite'])===$f?'selected':'') ?>><?= $f ?></option>
            <?php endforeach; ?>
          </select>
          <small style="color:#64748b">STANDARD=0%, SILVER=5%, GOLD=10%, VIP=15% (par défaut)</small>
        </div>

        <div class="field">
          <label><b>Remise (%)</b> (laisser vide = valeur par défaut du niveau)</label>
          <input class="inp" type="number" name="remise_pct" min="0" max="80" placeholder="<?= defaultRemise((string)($client['fidelite'] ?? 'STANDARD')) ?>"
                 value="<?= h((string)($client['remise_pct'] ?? 0)) ?>">
        </div>

        <button class="btn btn-primary" type="submit">Enregistrer</button>
      </form>
    </section>
  </main>
</div>
</body>
</html>
