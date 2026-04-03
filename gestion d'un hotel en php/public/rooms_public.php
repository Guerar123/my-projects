<?php
require_once __DIR__ . "/../config/db.php";
$rooms = $pdo->query("SELECT * FROM chambres ORDER BY prix_nuit ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Chambres | La Guerra Palace</title>
  <link rel="stylesheet" href="../assets/css/site.css">
</head>
<body>
<?php include __DIR__ . "/../partials/header.php"; ?>

<div class="wrap section reveal">
  <h2>Nos Chambres</h2>
  <p>Explore toutes nos chambres. Clique sur “Details” pour voir la fiche complète.</p>

  <div class="grid">
    <?php foreach($rooms as $r):
      $img = $r["image_principale"];
      $type = $r["type"];

      $fallback = "../assets/img/room-standard.jpg";
      if ($type === "Luxe") $fallback = "../assets/img/room-luxe.jpg";
      if ($type === "Suite Royale") $fallback = "../assets/img/room-suite.jpg";
      if ($type === "Thématique") $fallback = "../assets/img/room-theme.jpg";

      $imgPath = ($img && $img !== "") ? "../assets/img/" . $img : $fallback;
    ?>
      <article class="card">
        <img src="<?= htmlspecialchars($imgPath) ?>" alt="<?= htmlspecialchars($r["nom"]) ?>">
        <div class="card-body">
          <div class="card-top">
            <h3><?= htmlspecialchars($r["nom"]) ?></h3>
            <span class="badge"><?= htmlspecialchars($type) ?></span>
          </div>
          <div class="meta">
            <div>
              <div class="price"><?= number_format((float)$r["prix_nuit"],0,","," ") ?> FCFA</div>
              <div class="small">Statut: <?= htmlspecialchars($r["statut"]) ?></div>
            </div>
            <a class="link" href="room_details.php?id=<?= (int)$r["id"] ?>">Details</a>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</div>

<?php include __DIR__ . "/../partials/folder.php"; ?>
</body>
</html>
