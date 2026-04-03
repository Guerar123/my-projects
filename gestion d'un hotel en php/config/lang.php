<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Détecter le choix de l'utilisateur
if (isset($_GET['lang'])) {
    $_SESSION['lang'] = ($_GET['lang'] === 'en') ? 'en' : 'fr';
}

// 2. Définir la langue active (par défaut FR)
$lang = $_SESSION['lang'] ?? 'fr';

// 3. Le dictionnaire
$translations = [
    'fr' => [
        'home' => 'Accueil',
        'about' => 'À Propos',
        'gallery' => 'Galerie',
        'rooms' => 'Chambres',
        'contact' => 'Contact',
        'hero_title' => 'LA GUERRA PALACE',
        'hero_sub' => 'RESTEZ AVEC VOS AMIS ET VOTRE FAMILLE',
        'btn_learn' => 'EN SAVOIR PLUS',
        'book_now' => 'RÉSERVER'
    ],
    'en' => [
        'home' => 'Home',
        'about' => 'About',
        'gallery' => 'Gallery',
        'rooms' => 'Rooms',
        'contact' => 'Contact Us',
        'hero_title' => 'LA GUERRA PALACE',
        'hero_sub' => 'STAY WITH FRIENDS & FAMILIES',
        'btn_learn' => 'LEARN MORE',
        'book_now' => 'BOOK NOW'
    ]
];

// Fonction pour afficher le texte traduit
function __($key) {
    global $translations, $lang;
    return $translations[$lang][$key] ?? $key;
}
?>