<?php
require_once __DIR__ . "/../config/db.php";

$id = (int)($_GET["id"] ?? 0);
if ($id <= 0) { die("Chambre introuvable."); }

$st = $pdo->prepare("SELECT * FROM chambres WHERE id=? LIMIT 1");
$st->execute([$id]);
$r = $st->fetch();
if (!$r) { die("Chambre introuvable."); }

$type = $r["type"];
$img = $r["image_principale"];

$fallback = "../assets/img/room-standard.jpg";
if ($type === "Luxe") $fallback = "../assets/img/room-luxe.jpg";
if ($type === "Suite Royale") $fallback = "../assets/img/room-suite.jpg";
if ($type === "Thématique") $fallback = "../assets/img/room-theme.jpg";

$imgPath = ($img && $img !== "") ? "../assets/img/" . $img : $fallback;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($r["nom"]) ?> | La Guerra Palace</title>
  <link rel="stylesheet" href="../assets/css/site.css">
</head>
<body>

<?php include __DIR__ . "/../partials/header.php"; ?>

<section class="hero" style="background-image:url('<?= htmlspecialchars($imgPath) ?>');">
  <div class="inner">
    <div>
      <h1><?= htmlspecialchars($r["nom"]) ?></h1>
      <p><?= htmlspecialchars($r["caracteristique_unique"] ?: "Une chambre unique au confort premium.") ?></p>
      <div class="hero-actions">
        <a class="btn gold" href="reservations_public.php?type=<?= urlencode($type) ?>">Book Now</a>
        <a class="btn" href="rooms_public.php">Retour</a>
      </div>
    </div>
  </div>
</section>

<div class="wrap section reveal">
  <h2>Détails</h2>
  <p><?= nl2br(htmlspecialchars($r["description"] ?: "Description à compléter.")) ?></p>

  <div class="grid" style="grid-template-columns:repeat(3,1fr);">
    <div class="card"><div class="card-body">
      <h3>Type</h3><div class="small"><?= htmlspecialchars($type) ?></div>
    </div></div>
    <div class="card"><div class="card-body">
      <h3>Prix/nuit</h3><div class="price"><?= number_format((float)$r["prix_nuit"],0,","," ") ?> FCFA</div>
    </div></div>
    <div class="card"><div class="card-body">
      <h3>Capacité</h3><div class="small"><?= (int)$r["capacite"] ?> personnes</div>
    </div></div>
  </div>
</div>

<?php include __DIR__ . "/../partials/folder.php"; ?>
</body>
</html>
