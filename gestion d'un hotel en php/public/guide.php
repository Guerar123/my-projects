<?php
require_once __DIR__ . "/../config/bd.php";

// On récupère les points d'intérêt (POI)
try {
    $points = $pdo->query("SELECT * FROM points_interet")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $points = [];
}

// On définit les catégories pour les icônes
function getCatIcon($cat) {
    return match(strtolower($cat)) {
        'culture' => '🏛️',
        'nature'  => '🌳',
        'gastro'  => '🍴',
        'beach', 'chill' => '🏖️',
        default   => '📍'
    };
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Guide Local | La Guerra Palace</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root { --gold: #d4af37; --dark: #1a2b48; --light: #f8fafc; }
    body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; background: var(--light); color: var(--dark); line-height: 1.6; }
    
    /* Header spécial Mobile */
    .guide-header { background: var(--dark); color: white; padding: 30px 20px; text-align: center; border-bottom: 4px solid var(--gold); }
    .guide-header h1 { font-size: 1.5rem; margin: 0; letter-spacing: 2px; }
    .guide-header p { font-size: 0.9rem; opacity: 0.8; margin-top: 5px; }

    .container { padding: 20px; max-width: 600px; margin: 0 auto; }

    /* Cartes Touristiques */
    .poi-card { background: white; border-radius: 15px; overflow: hidden; margin-bottom: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); transition: 0.3s; }
    .poi-img { width: 100%; height: 180px; background-size: cover; background-position: center; position: relative; }
    .poi-badge { position: absolute; top: 15px; right: 15px; background: var(--gold); color: black; padding: 4px 12px; border-radius: 20px; font-weight: bold; font-size: 0.7rem; }
    
    .poi-body { padding: 20px; }
    .poi-body h2 { font-size: 1.2rem; margin: 0 0 10px 0; color: var(--dark); }
    .poi-body p { font-size: 0.9rem; color: #64748b; margin-bottom: 15px; }
    
    .poi-meta { display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #eee; padding-top: 15px; }
    .dist { font-size: 0.8rem; font-weight: bold; color: var(--gold); }
    
    .btn-maps { background: var(--dark); color: white; text-decoration: none; padding: 8px 15px; border-radius: 8px; font-size: 0.8rem; display: flex; align-items: center; gap: 8px; }

    /* Footer interactif */
    .guide-footer { text-align: center; padding: 40px 20px; font-size: 0.8rem; color: #94a3b8; }
    .whatsapp-btn { background: #25d366; color: white; padding: 15px; border-radius: 50px; display: inline-flex; align-items: center; gap: 10px; text-decoration: none; font-weight: bold; margin-bottom: 20px; box-shadow: 0 4px 10px rgba(37,211,102,0.3); }
  </style>
</head>
<body>

<header class="guide-header">
    <h1>LA GUERRA PALACE</h1>
    <p>Votre Compagnon de Voyage à Yaoundé</p>
</header>

<div class="container">
    <a href="https://wa.me/237692051709" class="whatsapp-btn">
        <i class="fab fa-whatsapp"></i> Demander un chauffeur privé
    </a>

    <h3>📍 Lieux à découvrir</h3>

    <?php if(empty($points)): ?>
        <p>Notre concierge prépare vos prochaines découvertes...</p>
    <?php else: ?>
        <?php foreach($points as $p): ?>
        <div class="poi-card">
            <div class="poi-img" style="background-image: url('../assets/img/<?= htmlspecialchars($p['image'] ?? 'exp-005.jpg') ?>');">
                <span class="poi-badge"><?= getCatIcon($p['categorie']) ?> <?= strtoupper(htmlspecialchars($p['categorie'])) ?></span>
            </div>
            <div class="poi-body">
                <h2><?= htmlspecialchars($p['nom']) ?></h2>
                <p><?= htmlspecialchars($p['description']) ?></p>
                <div class="poi-meta">
                    <span class="dist"><i class="fas fa-walking"></i> <?= htmlspecialchars($p['dist'] ?? '15 min') ?></span>
                    <a href="https://www.google.com/maps/search/?api=1&query=<?= urlencode($p['nom'] . ' Yaoundé') ?>" target="_blank" class="btn-maps">
                        <i class="fas fa-map-marker-alt"></i> S'y rendre
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>

</div>

<footer class="guide-footer">
    <p>© 2026 La Guerra Palace - Luxury Explorer</p>
    <p>Besoin d'aide ? Scannez le code au lobby.</p>
</footer>

</body>
</html>