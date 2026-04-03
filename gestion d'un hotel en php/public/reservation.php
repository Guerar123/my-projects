<?php
declare(strict_types=1);
session_start();

// Connexion DB (pour récupérer les types si tu veux)
$configPath = __DIR__ . "/../config/bd.php";

$types = [];
if (file_exists($configPath)) {
require_once $configPath;

 try {
 $types = $pdo->query("SELECT DISTINCT type FROM chambres ORDER BY type")->fetchAll(PDO::FETCH_ASSOC);
 } catch (Exception $e) {
 $types = [];
 }
}

// Flash message (optionnel)
$flash_error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
 <title>Réserver | La Guerra Palace</title>
 <meta name="viewport" content="width=device-width, initial-scale=1.0">

 <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
 <link rel="stylesheet" href="../assets/css/style.css">
 <link rel="stylesheet" href="../assets/css/booknow.css">

 <style>
 .bn-section-body{ padding: 16px !important; }
 .bn-field label{ font-size: 13px; margin-bottom: 6px; }
 .bn-field input, .bn-field select{
 padding: 10px 12px !important;
 font-size: 14px !important;
 border-radius: 12px !important;
 }
 .bn-row{ gap: 12px; }
.bn-alert{
background:#fff3f3;border:1px solid rgba(239,68,68,.25);
color:#8a1f1f;border-radius:14px;padding:12px 14px;margin:12px 0;
 font-weight:800;
 }
 </style>
</head>
<body>

<div class="bn-page">
 <div class="bn-wrap">

 <header class="bn-hero">
<div class="bn-badge"><i class="fa-solid fa-hotel"></i> La Guerra Palace</div>
<h1>Book Now</h1>
<p>Réservez en quelques secondes. Nous vous recontactons pour confirmation.</p>
 </header>

 <?php if ($flash_error !== ''): ?>
<div class="bn-alert"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($flash_error) ?></div>
 <?php endif; ?>

 <!-- ✅ IMPORTANT : on poste vers le traitement -->
 <form class="bn-form" action="traitement_reservation.php" method="POST">
 <div class="bn-grid-layout">

<!-- PERSONAL -->
 <section class="bn-section mirror">
<div class="bn-section-header">
 <span><i class="fa-regular fa-user"></i> Personal Information</span>
 <small>* obligatoire</small>
 </div>

<div class="bn-section-body">
<div class="bn-field">
<label>First Name*</label>
<input type="text" name="first_name" placeholder="Ex: guerar" required>
</div>

 <div class="bn-field">
 <label>Last Name*</label>
 <input type="text" name="last_name" placeholder="Ex: nankeu" required>
 </div>

 <div class="bn-field">
 <label>Email*</label>
<input type="email" name="email" placeholder="ex: guerar@email.com" required>
</div>

 <div class="bn-field">
 <label>Téléphone*</label>
 <input type="text" name="telephone" placeholder="Ex: +237 6xx xx xx xx" required>
</div>

 <div class="bn-tip">
 <i class="fa-solid fa-circle-info"></i>
 Vos informations restent confidentielles.
</div>
 </div>
 </section>

 <!-- RESERVATION -->
<section class="bn-section mirror">
 <div class="bn-section-header">
 <span><i class="fa-regular fa-calendar-check"></i> Reservation Information</span>
 <small>* obligatoire</small>
 </div>
 <div class="bn-section-body">
 <div class="bn-field">
<label>Type Of Room*</label>

 <select name="type" required>
<?php if (!empty($types)): ?>
<?php foreach($types as $t): ?>
 <?php
 $val = $t['type']; // STANDARD/DELUXE/SUITE/VILLA
 $label = match($val) {
'STANDARD' => 'Single Room (120 000 FCFA)',
 'DELUXE'  => 'Luxury Room (220 000 FCFA)',
 'SUITE' => 'Deluxe Room (320 000 FCFA)',
'VILLA' => 'Guest House (180 000 FCFA)',
 default => $val
 };
 ?>
 <option value="<?= htmlspecialchars($val) ?>"><?= htmlspecialchars($label) ?></option>
<?php endforeach; ?>
 <?php else: ?>
 <option value="STANDARD">Single Room (120 000 FCFA)</option>
 <option value="VILLA">Guest House (180 000 FCFA)</option>
 <option value="DELUXE">Luxury Room (220 000 FCFA)</option>
 <option value="SUITE">Deluxe Room (320 000 FCFA)</option>
 <?php endif; ?>
 </select>
 </div>

 <div class="bn-field">
 <label>Nombre de personnes*</label>
<select name="nb_personnes" required>
 <option value="1">1 personne (seul)</option>
 <option value="2">2 personnes</option>
<option value="3">3 personnes</option>
<option value="4">4 personnes</option>
 <option value="5">5 personnes</option>
</select>
 </div>

 <div class="bn-row">
 <div class="bn-field">
 <label>Check-In*</label>
 <input type="date" name="date_arrivee" required>
 </div>

 <div class="bn-field">
 <label>Check-Out*</label>
 <input type="date" name="date_depart" required>
 </div>
</div>

 <div class="bn-summary">
 <div class="bn-summary-left">
 <strong>Confirmation</strong>
 <span>Un Message Whatsapp vous sera envoyé après validation.</span>
</div>
 <i class="fa-solid fa-shield-halved"></i>
</div>
</div>
</section>


 <button class="bn-submit-btn" type="submit">
 <span>CONFIRMER LA RÉSERVATION</span>
 <i class="fa-solid fa-arrow-right"></i>
</button>

<div class="bn-footer-note">
 En cliquant, vous acceptez nos conditions de réservation.
</div>
</form>

</div>
</div>

</body>
</html>
