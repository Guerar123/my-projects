<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$supported = ['fr', 'en'];

/* changement de langue via ?lang= */
if (isset($_GET['lang'])) {
    $lang = strtolower(trim($_GET['lang']));
    if (in_array($lang, $supported, true)) {
        $_SESSION['lang'] = $lang;
    }
}

/* langue courante */
$lang = $_SESSION['lang'] ?? 'fr';

/* chargement du dictionnaire */
$file = __DIR__ . '/../lang/' . $lang . '.php';

if (!file_exists($file)) {
    $file = __DIR__ . '/../lang/fr.php';
}

$DICT = require $file;

/* fonction globale */
function t(string $key): string
{
    global $DICT;
    return $DICT[$key] ?? $key;
}
