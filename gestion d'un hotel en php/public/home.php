<?php
// home.php (page d'accueil style "Sun Rise" mais texte La Guerra Palace)

/* ==========================================================
   ✅ AJOUT TOURISME (TEMPORAIRE)
   - Pour l’instant c’est un tableau PHP.
   - Plus tard, tu remplaceras par une requête MySQL (experiences, point_interet, etc.)
========================================================== */
$experiencesHome = [
  [
    "titre" => "City Tour VIP",
    "cat" => "culture",
    "duree" => "3h",
    "prix" => 25000,
    "img" => "../assets/img/exp-0005.jpg",
    "desc" => "Découverte des lieux emblématiques, guide + arrêt photos."
  ],
  [
    "titre" => "Nature & Randonnée",
    "cat" => "nature",
    "duree" => "1 journée",
    "prix" => 35000,
    "img" => "../assets/img/exp-rando.jpg",
    "desc" => "Balade, points de vue, air frais, idéal pour se déconnecter."
  ],
  [
    "titre" => "Food Tour Palace",
    "cat" => "gastro",
    "duree" => "2h",
    "prix" => 20000,
    "img" => "../assets/img/exp-food.jpg",
    "desc" => "Dégustation & adresses locales sélectionnées par notre concierge."
  ],
  [
    "titre" => "Sunset & Chill",
    "cat" => "beach",
    "duree" => "2h",
    "prix" => 30000,
    "img" => "../assets/img/exp-2.jpg",
    "desc" => "Ambiance détente, coucher de soleil, photos, souvenirs."
  ],
  [
    "titre" => "Musée & Histoire",
    "cat" => "culture",
    "duree" => "2h30",
    "prix" => 18000,
    "img" => "../assets/img/exp-05.jpg",
    "desc" => "Parcours guidé pour comprendre la culture et l’histoire locale."
  ],
  [
    "titre" => "Escape Nature",
    "cat" => "nature",
    "duree" => "4h",
    "prix" => 28000,
    "img" => "../assets/img/exp-3.jpg",
    "desc" => "Mini aventure, spots naturels et pause rafraîchissante."
  ],
];

$poiHome = [
  ["nom"=>"Monument & Centre-ville", "info"=>"Balade urbaine, shopping & photos", "dist"=>"~ 12 min"],
  ["nom"=>"Parc / Jardin", "info"=>"Nature, calme, détente", "dist"=>"~ 18 min"],
  ["nom"=>"Musée", "info"=>"Culture & histoire", "dist"=>"~ 20 min"],
  ["nom"=>"Restaurant typique", "info"=>"Saveurs locales, ambiance", "dist"=>"~ 10 min"],
];
?>
<?php
require_once __DIR__ . "/../config/bd.php";

$roomsHome = $pdo->query("
  SELECT id_chambre, code, type, prix_nuit, photo
  FROM chambres
  WHERE statut IN ('DISPONIBLE','ACTIVE')
  ORDER BY id_chambre DESC
  LIMIT 4
")->fetchAll(PDO::FETCH_ASSOC);

function homeRoomPhoto(array $r): string {
  return !empty($r['photo']) ? $r['photo'] : "../assets/img/room-standard.jpg";
}

function starsByType(string $type): int {
  $t = strtolower($type);
  return match(true){
    str_contains($t,'deluxe') => 4,
    str_contains($t,'luxury') => 4,
    str_contains($t,'guest')  => 3,
    str_contains($t,'single') => 2,
    str_contains($t,'villa')  => 5,
    default => 3
  };
}
?>
<?php
// Ta requête SQL doit bien inclure la colonne 'image'
$queryPoi = $pdo->query("SELECT nom, categorie, description, image, dist FROM points_interet LIMIT 4");
$poiHome = $queryPoi->fetchAll(PDO::FETCH_ASSOC);
?>
<?php
// Simulation des données si tu n'as pas encore rempli la table
$poiHome = [
    ["nom" => "Monument & Centre-ville", "categorie" => "Culture", "description" => "Une immersion historique au cœur de la cité.", "dist" => "12 min", "image" => "exp-005.jpg"],
    ["nom" => "Parc / Jardin", "categorie" => "Nature", "description" => "Balade urbaine et jardins botaniques.", "dist" => "18 min", "image" => "parc.jpg"],
    ["nom" => "Musée National", "categorie" => "Culture", "description" => "Découvrez les trésors de la région.", "dist" => "20 min", "image" => "musee.jpg"],
    ["nom" => "Restaurant Typique", "categorie" => "Gastro", "description" => "Saveurs locales et ambiance traditionnelle.", "dist" => "10 min", "image" => "typique.jpg"]
];
?>
<?php
require_once __DIR__ . '/../core/i18n.php';
?>


<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>La Guerra Palace</title>

  <link rel="stylesheet" href="../assets/css/site_sunrise.css">
</head>
<body>

<!-- TOP BAR (réseaux + email + tel + search) -->



<!-- NAVBAR -->
<header class="navbar" id="navbar">
  <div class="nav-inner">
    <div class="brand">
      <div class="brand-title">LA <span>GUERRA</span></div>
      <div class="brand-sub">YOUR DREAMY RESORT</div>
    </div>

    <nav class="nav-links" id="navLinks">
   

      <a class="nav-link active" href="#"><?= t('home') ?></a>
<a class="nav-link" href="#rooms"><?= t('rooms') ?></a>
<a class="nav-link" href="#gallery"><?= t('gallery') ?></a>
<a class="nav-link" href="#contact"><?= t('contact') ?></a>
<a class="nav-link" href="../auth/login.php"><?= t('login') ?></a>

      
    </nav>

    <button class="nav-burger" id="navBurger" aria-label="Menu">☰</button>
  </div>
  <div class="lang-switch">
    <a href="?lang=fr">FR</a>
    |
    <a href="?lang=en">EN</a>
</div>

</header>

<!-- HERO SLIDER -->
<section class="hero" id="home">
  <div class="hero-slides" id="heroSlides">
    <!-- Remplace les images par celles que tu as dans assets/img -->
    <div class="slide active" style="background-image:url('../assets/img/hero-1.jpg')"></div>
    <div class="slide" style="background-image:url('../assets/img/hero-2.jpg')"></div>
    <div class="slide" style="background-image:url('../assets/img/hero-3.jpg')"></div>
  </div>

  <div class="hero-overlay"></div>

  <div class="hero-content">
    <h1 class="hero-title">
      <span class="hero-title-top">LA GUERRA</span>
      <span class="hero-title-bottom">PALACE</span>
    </h1>
    <p class="hero-sub">STAY WITH FRIENDS & FAMILIES</p>
    <p class="hero-desc">COME TO EXPERIENCE PRECIOUS MOMENT WITH US</p>

    <div class="hero-dots" id="heroDots">
      <button class="dot-btn active" data-i="0"></button>
      <button class="dot-btn" data-i="1"></button>
      <button class="dot-btn" data-i="2"></button>
    </div>

   <a href="#" id="learnMoreBtn" class="hero-btn">LEARN MORE</a>

  </div>

  <a href="#reservation" class="scroll-indicator" aria-label="Scroll">
    <span class="mouse">
      <span class="wheel"></span>
    </span>
  </a>
</section>

<!-- ROOM RESERVATION -->
<section class="section-title yellow-bar" id="reservation">
  <div class="container">
    <h2>ROOM RESERVATION</h2>
  </div>
</section>

<section class="section white" id="offers">
  <div class="container">
    <div class="center-head">
      <h3>EXPERIENCE A GOOD STAY, ENJOY FANTASTIC OFFERS</h3>
      <p class="subline">FIND OUR FRIENDLY WELCOMING RECEPTION</p>
    </div>

    <div class="offer-grid" id="offerGrid">
      <button class="offer-card is-active">
        <div class="offer-icon">🛏️</div>
        <div class="offer-name">MASTER BEDROOMS</div>
        <div class="offer-line"></div>
      </button>

      <button class="offer-card">
        <div class="offer-icon">🏙️</div>
        <div class="offer-name">SEA VIEW BALCONY</div>
        <div class="offer-line"></div>
      </button>

      <button class="offer-card">
        <div class="offer-icon">☕</div>
        <div class="offer-name">LARGE CAFE</div>
        <div class="offer-line"></div>
      </button>

      <button class="offer-card">
        <div class="offer-icon">📶</div>
        <div class="offer-name">WIFI COVERAGE</div>
        <div class="offer-line"></div>
      </button>
    </div>
  </div>
</section>

<!-- ABOUT -->
<section class="section-about" id="about">
  <div class="container">
    <div class="about-flex">
      
      <div class="about-text-content">
        <div class="section-badge">Premium Experience</div>
        <h2 class="about-title">The Essence of <br><span class="gold-text">La Guerra Palace</span></h2>
        <p class="about-description">
          Plus qu'un simple séjour, nous offrons une immersion dans l'élégance absolue. 
          Chaque détail, de la conciergerie à nos suites thématiques, est conçu pour 
          faire de vos rêves une réalité palpable.
        </p>
        
        <div class="about-stats">
          <div class="stat-item">
            <span class="stat-number">15+</span>
            <span class="stat-label">Luxury Suites</span>
          </div>
          <div class="stat-item">
            <span class="stat-number">24/7</span>
            <span class="stat-label">Concierge</span>
          </div>
          <div class="stat-item">
            <span class="stat-number">100%</span>
            <span class="stat-label">Satisfaction</span>
          </div>
        </div>
         <a href="#rooms" class="nav-link">Discover Our Rooms</a>
        
      </div>

      <div class="about-visual-grid">
        <div class="img-wrapper main-img-box">
          <img src="../assets/img/learn.jpg" alt="Palace View">
        </div>
        <div class="img-wrapper sub-img-box">
          <img src="../assets/img/g-3.jpg" alt="Spa Experience">
        </div>
        <div class="floating-experience-card">
          <i class="fas fa-award"></i>
          <span>Winner of Excellence 2026</span>
        </div>
      </div>

    </div>
  </div>
</section>

<!-- OUR SERVICES -->
<section class="section services" id="services">
  <div class="container">
    <div class="center-head light">
      <h3>Our Services</h3>
    </div>

    <div class="services-grid">
      <div class="service-box">
        <div class="service-ico">💳</div>
        <h4>Stay First, Pay After!</h4>
        <p>Réservez rapidement, confirmation immédiate et paiement flexible selon disponibilité.</p>
        <ul>
          <li>Chambre décorée, propre & climatisée</li>
          <li>Balcon privé (selon type)</li>
        </ul>
      </div>

      <div class="service-box glass">
        <div class="service-ico">⏰</div>
        <h4>24 Hour Restaurant</h4>
        <p>Service restauration et snacks premium selon les horaires de l’hôtel.</p>
        <ul>
          <li>Room service (selon options)</li>
          <li>Conciergerie & assistance</li>
        </ul>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     ✅ AJOUT TOURISME : EXPERIENCES + PLANNER + POINTS D’INTERET
     (sans supprimer tes sections)
========================================================= -->

<!-- EXPERIENCES -->
<section class="section white" id="tourism">
  <div class="container">
    <div class="center-head">
      <h3>Tourism & <span class="blue">Experiences</span></h3>
      <p class="muted">
        La Guerra Palace, c’est aussi un séjour touristique : activités, itinéraires, découvertes et accompagnement par notre concierge.
      </p>

      <div class="chips" id="expFilter">
        <button class="chip active" data-filter="all"><span class="doty"></span>ALL</button>
        <button class="chip" data-filter="culture"><span class="doty"></span>CULTURE</button>
        <button class="chip" data-filter="nature"><span class="doty"></span>NATURE</button>
        <button class="chip" data-filter="gastro"><span class="doty"></span>GASTRO</button>
        <button class="chip" data-filter="beach"><span class="doty"></span>CHILL</button>
      </div>
    </div>

    <div class="exp-grid">
      <?php foreach($experiencesHome as $e): ?>
        <div class="exp-card" data-cat="<?= htmlspecialchars($e["cat"]); ?>">
          <div class="exp-img" style="background-image:url('<?= htmlspecialchars($e["img"]); ?>')"></div>
          <div class="exp-body">
            <div class="exp-badges">
              <span class="badge yellow"><?= strtoupper(htmlspecialchars($e["cat"])); ?></span>
              <span class="badge"><?= htmlspecialchars($e["duree"]); ?></span>
            </div>
            <div class="exp-title"><?= htmlspecialchars($e["titre"]); ?></div>
            <div class="exp-desc"><?= htmlspecialchars($e["desc"]); ?></div>

            <div class="exp-foot">
              <div class="exp-price"><?= number_format($e["prix"], 0, ",", " "); ?> FCFA</div>
            <button class="exp-btn discover-btn"
  type="button"
  data-title="<?= htmlspecialchars($e["titre"]); ?>"
  data-img="<?= htmlspecialchars($e["img"]); ?>"
  data-desc="<?= htmlspecialchars($e["desc"]); ?>"
  data-price="<?= number_format($e["prix"], 0, ",", " "); ?> FCFA"
  data-duration="<?= htmlspecialchars($e["duree"]); ?>">
  Discover
</button>


            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>



<!-- POINTS D’INTERET -->
<section class="section-poi" id="poi">
    <div class="container">
        <div class="center-head">
            <h3>Explore the <span class="gold-text">Surroundings</span></h3>
            <p class="muted">Laissez notre concierge dessiner votre itinéraire idéal.</p>
        </div>

        <div class="poi-layout">
            <div class="poi-list">
                <?php foreach($poiHome as $index => $p): ?>
                    <div class="poi-card <?= $index === 0 ? 'active' : '' ?>" 
                         onmouseover="updatePoi(<?= $index ?>)">
                        <div class="poi-info">
                            <span class="poi-category"><?= htmlspecialchars($p['categorie']); ?></span>
                            <h4><?= htmlspecialchars($p['nom']); ?></h4>
                            <p><?= htmlspecialchars($p['description']); ?></p>
                        </div>
                        <div class="poi-distance">
                            <i class="fas fa-walking"></i> <?= htmlspecialchars($p['dist']); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="poi-focus">
                <div class="focus-image" id="focusImg" style="background-image: url('../assets/img/<?= $poiHome[0]['image'] ?>');">
                    <div class="focus-overlay">
                        <h2 id="focusTitle"><?= $poiHome[0]['nom'] ?></h2>
                        <p id="focusDesc"><?= $poiHome[0]['description'] ?></p>
                        <a href="#" class="btn-itinerary">Get Itinerary <i class="fas fa-arrow-right"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<section class="section-team" id="team">
    <div class="container">
        <div class="center-head">
            <h3>Meet Our Team</h3>
        </div>

        <div class="team-wrap">
            <div class="team-nav" id="teamAvatars">
                <button class="avatar active" onclick="showMember(0, this)" style="background-image:url('../assets/img/team-2.jpg')"></button>
                <button class="avatar" onclick="showMember(1, this)" style="background-image:url('../assets/img/team-8.jpg')"></button>
                <button class="avatar" onclick="showMember(2, this)" style="background-image:url('../assets/img/team-3.jpg')"></button>
                <button class="avatar" onclick="showMember(3, this)" style="background-image:url('../assets/img/team-4.jpg')"></button>
            </div>

            <div class="team-card">
                <div class="team-photo" id="main-photo" style="background-image:url('../assets/img/team-2.jpg')"></div>
                <div class="team-details">
                    <h4 id="main-name">GAOUM NANKEU GUERAR</h4>
                    <div class="team-role" id="main-role">RECEPTIONIST</div>
                    <p id="main-bio">
                        Accueil, assistance clients, check-in/check-out et suivi des réservations au quotidien.
                    </p>
                    <div class="team-social">
                        <a href="#" class="social-btn fb">f</a>
                        <a href="#" class="social-btn tw">t</a>
                        <a href="#" class="social-btn gp">g+</a>
                        <a href="#" class="social-btn rss">rss</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- OUR GALLERY -->
<section class="section soft" id="gallery">
  <div class="container">
    <div class="center-head">
      <h3>Our Gallery</h3>
    </div>

    <div class="gallery-grid" id="galleryGrid">
      <?php 
      $images = ['g-1.jpg', 'g-2.jpg', 'g-3.jpg', 'g-4.jpg', 'g-5.jpg', 'g-6.jpg', 'hero-2.jpg', 'services-bg.jpg', 'login-bg.jpg'];
      foreach($images as $img): 
      ?>
      <div class="gitem" style="background-image:url('../assets/img/<?= $img ?>')">
        <div class="overlay">
          <div class="overlay-content">
            <p>LA GUERRA PALACE</p>
            <i class="fas fa-image"></i> </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    </div>
</section>
<section class="section white" id="rooms">
  <div class="container">
    <div class="center-head">
      <h3>Rooms And Rates</h3>
    </div>

    <div class="rooms-grid">
      <?php if(empty($roomsHome)): ?>
        <p style="color:#64748b;">Aucune chambre disponible pour le moment.</p>
      <?php endif; ?>

      <?php foreach($roomsHome as $r): ?>
        <?php $stars = starsByType((string)$r['type']); ?>
        <div class="room-card">
          <div class="room-img" style="background-image:url('<?= htmlspecialchars(homeRoomPhoto($r)) ?>')"></div>

          <div class="room-name"><?= htmlspecialchars((string)$r['type']) ?></div>

          <div class="room-stars">
            <?= str_repeat("★", $stars) . str_repeat("☆", max(0, 5-$stars)) ?>
          </div>

          <div class="room-bottom">
            <div class="room-price">
              <span><?= number_format((float)$r['prix_nuit'], 0, ' ', ' ') ?></span> FCFA
            </div>
            <a class="room-book" href="reservation.php?room_id=<?= (int)$r['id_chambre'] ?>">Book Now</a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- TESTIMONIALS -->
<section class="section-testimonials" id="review">
    <div class="container">
        <div class="center-head">
            <h3>What Other Visitors Experienced</h3>
        </div>

        <div class="testi-wrap">
            <div class="testi-left" id="testi-img" style="background-image:url('../assets/img/g1-room.jpg')"></div>

            <div class="testi-right">
                <div id="testi-content">
                    <div class="testi-stars">
                        <span id="testi-stars-icons">★★★★★</span> 
                        <span id="testi-status" class="gold-tag">EXCELLENT SÉJOUR</span>
                    </div>
                    <p class="testi-text" id="testi-quote">
                        “Service impeccable, chambre très propre, ambiance premium. L’expérience Palace est vraiment unique.”
                    </p>
                    <div class="testi-name" id="testi-author">GAOUM Pamela</div>
                </div>

                <div class="testi-nav">
                    <button class="tn active" onclick="changeTesti(0, this)">1</button>
                    <button class="tn" onclick="changeTesti(1, this)">2</button>
                    <button class="tn" onclick="changeTesti(2, this)">3</button>
                    <button class="tn" onclick="changeTesti(3, this)">4</button>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CONTACT (comme image: fond ville + form + map) -->
<section class="contact" id="contact" style="background-image:url('../assets/img/contact-bg.jpg')">
  <div class="contact-overlay"></div>

  <div class="container contact-grid">
    <div class="contact-box">
      <h3>Contact Us</h3>
      <p class="muted-yellow">Sign Up For Our News Letters</p>

      <form class="contact-form" onsubmit="event.preventDefault(); alert('Message envoyé ✅');">
        <label>Full Name:</label>
        <input type="text" placeholder="Votre nom" required>

        <label>Phone Number:</label>
        <input type="text" placeholder="+237 ..." required>

        <label>Email Address:</label>
        <input type="email" placeholder="email@example.com" required>

        <button type="submit">Send Now</button>
      </form>
      <p></p>
      
      <?php
      $pc_ip = "172.20.10.4"; 
$url_guide = "http://" . $pc_ip . "/guerra_palace/public/guide.php";
$qr_api = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode($url_guide);
?>


<div style="
    display: table; 
    width: 120px; 
    height: 150px; 
    border-radius: 12px; 
    background: white; 
    padding: 10px; 
    text-align: center; 
    box-shadow: 0 4px 8px rgba(0,0,0,0.3);
    overflow: hidden;
    margin: 0;
">
    <p style="font-size: 10px; font-weight: bold; margin: 0 0 5px 0; color: #2c3e50; font-family: sans-serif; line-height: 1;">
        GUIDE LOCAL
    </p>
    
    <img src="<?php echo $qr_api; ?>" alt="QR" style="display: block; width: 100px; height: 100px; margin: 0 auto;">
    
    <p style="font-size: 9px; margin: 5px 0 0 0; color: #e67e22; font-weight: bold; font-family: sans-serif; line-height: 1;">
        La Guerra Palace
    </p>
    
</div>
    </div>
    <?php
    ?>
    <div class="contact-box">
      <h3>Connect With Us</h3>
<button type="button" class="chat-open-btn" id="openChatBtn">💬 Live Chat</button>

      <div class="contact-info">
  <p><b>Phone :</b> +237 692 05 17 09</p> 
  <p><b>Email :</b> admin@laguerrapalace.com</p>
  <p><b>Address :</b> Yaoundé, Cameroun</p>
</div>

      <div class="contact-social">
        <a href="#" class="sbtn">f</a>
        <a href="#" class="sbtn">t</a>
        <a href="#" class="sbtn">g+</a>
      </div>

      <div class="map-box">
        <!-- Tu peux remplacer par ton embed réel -->
        <iframe
          title="map"
          src=https://www.google.com/maps?q=Fressia+hotel+Yaounde+Titi+Guarga&z=16&output=embed

          loading="lazy">
        </iframe>
      </div>
    </div>
  </div>
</section>

<footer class="footer">
  <div class="container footer-inner">
    <div>© <?= date("Y"); ?> La Guerra Palace</div>
    <div>Luxury • Booking • Experiences • Explorer</div>
  </div>
</footer>

<script src="../assets/js/home_sunrise.js"></script>
<!-- MODAL Learn More -->
<div class="lgp-modal" id="learnMoreModal" aria-hidden="true">
  <div class="lgp-modal-overlay" data-close="true"></div>

  <div class="lgp-modal-card" role="dialog" aria-modal="true" aria-labelledby="lgpModalTitle">
    <button class="lgp-modal-close" type="button" aria-label="Fermer" data-close="true">×</button>

    <div class="lgp-modal-header">
      <div class="lgp-modal-logo">
        <span class="lgp-logo-text">LA GUERRA PALACE</span>
      </div>
    </div>

    <div class="lgp-modal-body">
      <div class="lgp-modal-image">
        <!-- Mets une image de ton hôtel ici -->
        <img src="../assets/img/learn.jpg" alt="La Guerra Palace">

      </div>

      <h3 id="lgpModalTitle">Bienvenue à La Guerra Palace</h3>
      <p class="lgp-modal-sub">
        Une expérience chic et moderne : confort, sécurité, et services premium pour vos séjours et événements.
      </p>

      <ul class="lgp-modal-list">
        <li><strong>Chambres :</strong> Standard, Deluxe, Suite, Villa</li>
        <li><strong>Services :</strong> Room service, Wi-Fi, piscine, navette, conciergerie</li>
        <li><strong>Réservation :</strong> Confirmation par Whathsapp + suivi par l’administration</li>
      </ul>

      <div class="lgp-modal-actions">
        <a class="lgp-modal-btn" href="reservation.php">Book Now</a>
        <button class="lgp-modal-btn ghost" type="button" data-close="true">Fermer</button>
      </div>
    </div>
  </div>
</div>
<script>
  const btn = document.getElementById("learnMoreBtn");
  const modal = document.getElementById("learnMoreModal");

  function openModal(){
    modal.classList.add("show");
    modal.setAttribute("aria-hidden","false");
    document.body.style.overflow = "hidden";
  }

  function closeModal(){
    modal.classList.remove("show");
    modal.setAttribute("aria-hidden","true");
    document.body.style.overflow = "";
  }

  // Click bouton
  if(btn){
    btn.addEventListener("click", (e) => {
      e.preventDefault();
      openModal();
    });
  }

  // Click overlay ou bouton close
  modal.addEventListener("click", (e) => {
    if(e.target.dataset.close === "true") closeModal();
  });

  // ESC pour fermer
  document.addEventListener("keydown", (e) => {
    if(e.key === "Escape" && modal.classList.contains("show")) closeModal();
  });
</script>

<style>
  .chat-open-btn{
    margin-top:12px;
    padding:10px 14px;
    border:0;
    border-radius:10px;
    cursor:pointer;
    background:#0b2a55;
    color:#fff;
    font-weight:800;
  }

  .chat-modal{position:fixed;inset:0;display:none;align-items:center;justify-content:center;z-index:9999}
  .chat-modal.show{display:flex}
  .chat-overlay{position:absolute;inset:0;background:rgba(0,0,0,.55)}
  .chat-box{
    position:relative;
    width:min(520px, 95vw);
    background:#fff;
    border-radius:16px;
    overflow:hidden;
    box-shadow:0 25px 60px rgba(0,0,0,.25);
  }
  .chat-head{
    display:flex;justify-content:space-between;align-items:center;
    padding:14px 16px;background:#0b2a55;color:#fff
  }
  .chat-head h4{margin:0;font-size:16px}
  .chat-close{background:transparent;border:0;color:#fff;font-size:20px;cursor:pointer}

  .chat-body{padding:14px}
  .chat-form{display:grid;gap:10px;margin-bottom:10px}
  .chat-form input{
    padding:10px 12px;border:1px solid #e2e8f0;border-radius:12px
  }

  .chat-messages{
    height:260px;overflow:auto;
    border:1px solid #e2e8f0;border-radius:12px;
    padding:10px;background:#f8fafc
  }
  .cm{margin:8px 0;max-width:75%;padding:10px 12px;border-radius:14px}
  .cm.client{background:#0ea5e9;color:#fff;margin-left:auto}
  .cm.admin{background:#e2e8f0;color:#0f172a}
  .cm .meta{font-size:11px;opacity:.8;margin-top:4px}

  .chat-send{display:flex;gap:10px;margin-top:10px}
  .chat-send input{
    flex:1;padding:12px;border:1px solid #e2e8f0;border-radius:12px
  }
  .chat-send button{
    padding:12px 14px;border:0;border-radius:12px;background:#0b2a55;color:#fff;font-weight:800;cursor:pointer
  }
  .chat-mini{font-size:12px;color:#64748b;margin-top:6px}
</style>

<div class="chat-modal" id="chatModal" aria-hidden="true">
  <div class="chat-overlay" id="chatOverlay"></div>

  <div class="chat-box" role="dialog" aria-modal="true">
    <div class="chat-head">
      <h4>💬 La Guerra Palace — Assistance</h4>
      <button class="chat-close" id="chatCloseBtn">×</button>
    </div>

    <div class="chat-body">
      <!-- Etape 1: identité -->
      <div class="chat-form" id="chatStartForm">
        <input type="text" id="chatName" placeholder="Votre nom complet" />
        <input type="email" id="chatEmail" placeholder="Votre email (celui de la réservation si possible)" />
        <button type="button" id="chatStartBtn">Démarrer le chat</button>
        <div class="chat-mini" id="chatStartInfo"></div>
      </div>

      <!-- Etape 2: messages -->
      <div id="chatArea" style="display:none;">
        <div class="chat-messages" id="chatMessages"></div>

        <div class="chat-send">
          <input type="text" id="chatMsgInput" placeholder="Écrivez votre message..." />
          <button type="button" id="chatSendBtn">Envoyer</button>
        </div>

        <div class="chat-mini">Réponse de l’hôtel dès que possible ✅</div>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
  const modal = document.getElementById("chatModal");
  const openBtn = document.getElementById("openChatBtn");
  const closeBtn = document.getElementById("chatCloseBtn");
  const overlay = document.getElementById("chatOverlay");

  const startForm = document.getElementById("chatStartForm");
  const startBtn = document.getElementById("chatStartBtn");
  const info = document.getElementById("chatStartInfo");
  const area = document.getElementById("chatArea");

  const nameInp = document.getElementById("chatName");
  const emailInp = document.getElementById("chatEmail");

  const msgBox = document.getElementById("chatMessages");
  const msgInp = document.getElementById("chatMsgInput");
  const sendBtn = document.getElementById("chatSendBtn");

  let poll = null;

  function open(){
    modal.classList.add("show");
    modal.setAttribute("aria-hidden","false");
    document.body.style.overflow = "hidden";
  }
  function close(){
    modal.classList.remove("show");
    modal.setAttribute("aria-hidden","true");
    document.body.style.overflow = "";
    if (poll) clearInterval(poll);
    poll = null;
  }

  function esc(s){
    return (s||"").replaceAll("&","&amp;").replaceAll("<","&lt;").replaceAll(">","&gt;").replaceAll('"',"&quot;");
  }

  async function startChat(){
    info.textContent = "Connexion...";
    const name = nameInp.value.trim();
    const email = emailInp.value.trim();

    const r = await fetch("chat_widget_api.php", {
      method:"POST",
      headers:{'Content-Type':'application/x-www-form-urlencoded'},
      body: new URLSearchParams({action:"start", name, email})
    });
    const data = await r.json();

    if(!data.ok){
      info.textContent = data.error || "Erreur";
      return;
    }

    info.textContent = "Chat démarré ✅";
    startForm.style.display = "none";
    area.style.display = "block";

    await fetchMsgs();
    poll = setInterval(fetchMsgs, 2000);
  }

  async function fetchMsgs(){
    const r = await fetch("chat_widget_api.php?action=fetch");
    const data = await r.json();
    if(!data.ok) return;

    msgBox.innerHTML = "";
    data.messages.forEach(m=>{
      const div = document.createElement("div");
      div.className = "cm " + (m.sender === "CLIENT" ? "client" : "admin");
      div.innerHTML = `<div>${esc(m.message)}</div><div class="meta">${esc(m.created_at)}</div>`;
      msgBox.appendChild(div);
    });
    msgBox.scrollTop = msgBox.scrollHeight;
  }

  async function sendMsg(){
    const message = msgInp.value.trim();
    if(!message) return;

    await fetch("chat_widget_api.php", {
      method:"POST",
      headers:{'Content-Type':'application/x-www-form-urlencoded'},
      body: new URLSearchParams({action:"send", message})
    });
    msgInp.value = "";
    fetchMsgs();
  }

  if(openBtn) openBtn.addEventListener("click", open);
  closeBtn.addEventListener("click", close);
  overlay.addEventListener("click", close);
  document.addEventListener("keydown", (e)=>{ if(e.key==="Escape" && modal.classList.contains("show")) close(); });

  startBtn.addEventListener("click", startChat);
  sendBtn.addEventListener("click", sendMsg);
  msgInp.addEventListener("keydown", (e)=>{ if(e.key==="Enter") sendMsg(); });
})();
</script>
<div class="exp-modal" id="expModal" aria-hidden="true">
  <div class="exp-modal-overlay" data-close="true"></div>

  <div class="exp-modal-card" role="dialog" aria-modal="true">
    <div class="exp-modal-head">
      <div class="exp-modal-brand">LA GUERRA PALACE</div>
      <button class="exp-close" type="button" data-close="true" aria-label="Fermer">×</button>
    </div>

    <div class="exp-modal-body">
      <div class="exp-hero">
        <img id="expModalImg" src="" alt="">
        <div class="exp-hero-badges">
          <span class="exp-pill" id="expModalDuration"></span>
          <span class="exp-pill exp-pill--price" id="expModalPrice"></span>
        </div>
      </div>

      <div class="exp-content">
        <h3 id="expModalTitle" class="exp-title"></h3>
        <p id="expModalDesc" class="exp-desc"></p>

        <div class="exp-actions">
          <a class="exp-cta" href="reservation.php">Réserver</a>
          <button type="button" class="exp-ghost" data-close="true">Fermer</button>
        </div>

        <p class="exp-note">Concierge disponible pour personnaliser votre expérience.</p>
      </div>
    </div>
  </div>
</div>

</div>
<script>
(function(){
  const modal = document.getElementById('expModal');
  const img = document.getElementById('expModalImg');
  const title = document.getElementById('expModalTitle');
  const desc = document.getElementById('expModalDesc');
  const price = document.getElementById('expModalPrice');
  const duration = document.getElementById('expModalDuration');

  function open(){
    modal.classList.add('open');
    modal.setAttribute('aria-hidden','false');
    document.body.style.overflow = 'hidden';
  }
  function close(){
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden','true');
    document.body.style.overflow = '';
  }

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('.discover-btn');

    // ouvrir
    if(btn){
      img.src = btn.dataset.img || "";
      img.alt = btn.dataset.title || "Experience";
      title.textContent = btn.dataset.title || "";
      desc.textContent = btn.dataset.desc || "";
      price.textContent = btn.dataset.price || "";
      duration.textContent = btn.dataset.duration || "";
      open();
      return;
    }

    // fermer (overlay, X, bouton Fermer)
    if(e.target.dataset.close === "true") close();
  });

  document.addEventListener('keydown', (e)=> {
    if(e.key === "Escape" && modal.classList.contains('open')) close();
  });

  img.onerror = () => { img.src = "../assets/img/exp-1.jpg"; };
})();
</script>
<script>
const testimonials = [
    {
        img: '../assets/img/belle.jpg',
        stars: '★★★★★',
        status: 'EXCELLENT SÉJOUR',
        quote: '“Service impeccable, chambre très propre, ambiance premium. L’expérience Palace est vraiment unique.”',
        author: 'GAOUM Pamela'
    },
    {
        img: '../assets/img/law.jpg',
        stars: '★★★★☆',
        status: 'WORTH TO COME AGAIN',
        quote: '“Le lobby est magnifique et le personnel est aux petits soins. Je reviendrai sans hésiter pour mes voyages d\'affaires.”',
        author: 'Rosalind Cloer'
    },
    {
        img: '../assets/img/bath.jpg',
        stars: '★★★★★',
        status: 'INCROYABLE SPA',
        quote: '“Les soins personnalisés et l\'odeur de lavande dans la suite créent une atmosphère de détente totale. Un vrai paradis.”',
        author: 'Emmerance Alice'
    },
    {
        img: '../assets/img/g4-restaurant.jpg',
        stars: '★★★★★',
        status: 'GASTRONOMIE D\'ÉLITE',
        quote: '“Le restaurant du Palace est une découverte culinaire à chaque plat. Le service est digne des plus grands noms.”',
        author: 'Sophie Martin'
    }
];

function changeTesti(index, btn) {
    // 1. Changer l'image avec un effet de fondu
    const imgDiv = document.getElementById('testi-img');
    imgDiv.style.opacity = '0';
    
    setTimeout(() => {
        imgDiv.style.backgroundImage = `url('${testimonials[index].img}')`;
        document.getElementById('testi-stars-icons').innerText = testimonials[index].stars;
        document.getElementById('testi-status').innerText = testimonials[index].status;
        document.getElementById('testi-quote').innerText = testimonials[index].quote;
        document.getElementById('testi-author').innerText = testimonials[index].author;
        imgDiv.style.opacity = '1';
    }, 300);

    // 2. Gérer la classe active sur les boutons
    document.querySelectorAll('.tn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
}
</script>
<script>
const teamMembers = [
    {
        name: "GAOUM NANKEU GUERAR",
        role: "RECEPTIONIST",
        bio: "Accueil, assistance clients, check-in/check-out et suivi des réservations au quotidien.",
        photo: "../assets/img/team-2.jpg"
    },
    {
        name: "Usama Riaz",
        role: "HOTEL MANAGER",
        bio: "Supervision globale des opérations et garantie de la satisfaction client au plus haut niveau.",
        photo: "../assets/img/team-8.jpg"
    },
    {
        name: "Maryam Rao",
        role: "CONCIERGE D'ÉLITE",
        bio: "Experte en itinéraires touristiques et réservations exclusives pour nos résidents VIP.",
        photo: "../assets/img/team-3.jpg"
    },
    {
        name: "Ahmad Murad",
        role: "CHEF DE CUISINE",
        bio: "Maître des saveurs au restaurant du Palace, créateur de l'expérience gastronomique Guerra.",
        photo: "../assets/img/team-4.jpg"
    }
];

function showMember(index, element) {
    // Mise à jour de la photo avec transition
    const mainPhoto = document.getElementById('main-photo');
    mainPhoto.style.opacity = '0.5';
    
    setTimeout(() => {
        mainPhoto.style.backgroundImage = `url('${teamMembers[index].photo}')`;
        document.getElementById('main-name').innerText = teamMembers[index].name;
        document.getElementById('main-role').innerText = teamMembers[index].role;
        document.getElementById('main-bio').innerText = teamMembers[index].bio;
        mainPhoto.style.opacity = '1';
    }, 200);

    // Gérer l'état actif des petits ronds
    document.querySelectorAll('.avatar').forEach(av => av.classList.remove('active'));
    element.classList.add('active');
}
</script>
<script>
document.addEventListener("DOMContentLoaded", function() {
    const filters = document.querySelectorAll(".chip");
    const cards = document.querySelectorAll(".exp-card");

    filters.forEach(filter => {
        filter.addEventListener("click", function() {
            // 1. Gérer l'apparence des boutons
            filters.forEach(f => f.classList.remove("active"));
            this.classList.add("active");

            // 2. Filtrer les cartes
            const category = this.getAttribute("data-filter");

            cards.forEach(card => {
                const cardCat = card.getAttribute("data-cat");
                
                // Animation de sortie
                card.style.opacity = "0";
                card.style.transform = "scale(0.9)";

                setTimeout(() => {
                    if (category === "all" || category === cardCat) {
                        card.style.display = "block";
                        // Animation d'entrée
                        setTimeout(() => {
                            card.style.opacity = "1";
                            card.style.transform = "scale(1)";
                        }, 50);
                    } else {
                        card.style.display = "none";
                    }
                }, 300);
            });
        });
    });
});
</script>
<script>
// On convertit le tableau PHP en objet JavaScript
const poiData = <?= json_encode($poiHome); ?>;

function updatePoi(index) {
    const data = poiData[index];
    const focusImg = document.getElementById('focusImg');
    const focusTitle = document.getElementById('focusTitle');
    const focusDesc = document.getElementById('focusDesc');

    // 1. Transition douce (opacité)
    focusImg.style.opacity = '0.6';

    setTimeout(() => {
        // 2. Changement de l'image de fond
        focusImg.style.backgroundImage = `url('../assets/img/${data.image}')`;
        
        // 3. Changement des textes
        focusTitle.innerText = data.nom;
        focusDesc.innerText = data.description;
        
        // 4. Retour de l'opacité
        focusImg.style.opacity = '1';
    }, 150);

    // 5. Mise en évidence de la carte active à gauche
    const cards = document.querySelectorAll('.poi-card');
    cards.forEach(c => c.classList.remove('active'));
    cards[index].classList.add('active');
}
</script>
<script>
(function() {
    let currentSlide = 0;
    const slides = document.querySelectorAll('#heroSlides .slide');
    const dots = document.querySelectorAll('#heroDots .dot-btn');
    const slideCount = slides.length;
    const intervalTime = 5000; // 5 secondes

    function showSlide(index) {
        // Supprimer la classe active de tous les slides et points
        slides.forEach(slide => slide.classList.remove('active'));
        dots.forEach(dot => dot.classList.remove('active'));

        // Ajouter la classe active au slide et au point correspondant
        slides[index].classList.add('active');
        dots[index].classList.add('active');
        currentSlide = index;
    }

    function nextSlide() {
        let next = (currentSlide + 1) % slideCount;
        showSlide(next);
    }

    // Démarrer le défilement automatique
    let autoSlide = setInterval(nextSlide, intervalTime);

    // Permettre le clic manuel sur les points (Dots)
    dots.forEach((dot, idx) => {
        dot.addEventListener('click', () => {
            clearInterval(autoSlide); // Arrêter l'auto-défilement au clic
            showSlide(idx);
            autoSlide = setInterval(nextSlide, intervalTime); // Redémarrer
        });
    });
})();
</script>
</body>
</html>
