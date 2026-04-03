<?php
declare(strict_types=1);
session_start();

define('BASE_URL', '/GUERRA_PALACE');

require_once __DIR__ . '/../config/bd.php';

if (!isset($_SESSION['user']) || (($_SESSION['user']['role'] ?? '') !== 'ADMIN')) {
  header("Location: " . BASE_URL . "/public/auth/login.php");
  exit;
}

$id = (int)($_POST['id'] ?? 0);
$action = strtolower(trim($_POST['action'] ?? ''));

if ($id <= 0) die("ID réservation invalide.");

$allowed = ['confirm','cancel','checkin','checkout'];
if (!in_array($action, $allowed, true)) die("Action invalide.");

try {
  if ($action === 'confirm') {
    // ✅ update DB DIRECTEMENT
    $pdo->prepare("UPDATE reservations SET statut='CONFIRMED', updated_at=NOW() WHERE id_reservation=?")
        ->execute([$id]);

    // ✅ récupérer infos pour whatsapp
    $st = $pdo->prepare("
      SELECT r.id_reservation, r.date_debut, r.date_fin, r.total_final,
             c.nom, c.prenom, c.telephone,
             ch.code AS chambre_code, ch.type AS chambre_type
      FROM reservations r
      JOIN clients c ON c.id_client = r.id_client
      JOIN chambres ch ON ch.id_chambre = r.id_chambre
      WHERE r.id_reservation=?
      LIMIT 1
    ");
    $st->execute([$id]);
    $row = $st->fetch(PDO::FETCH_ASSOC);

    $tel = preg_replace('/\D+/', '', (string)($row['telephone'] ?? ''));
    if ($tel && str_starts_with($tel, '0')) $tel = '237' . ltrim($tel, '0');
    if ($tel && !str_starts_with($tel, '237')) $tel = '237' . $tel;

    $msg =
"✅ *La Guerra Palace* — Réservation confirmée !
Client: {$row['prenom']} {$row['nom']}
Chambre: {$row['chambre_code']} ({$row['chambre_type']})
Dates: {$row['date_debut']} → {$row['date_fin']}
Total: " . number_format((float)$row['total_final'],0,',',' ') . " FCFA
Merci 🙏";

    // ✅ redirection WhatsApp (sans bloquer la confirmation)
    $wa = "https://wa.me/{$tel}?text=" . urlencode($msg);

    header("Location: " . $wa);
    exit;
  }

  // autres actions
  if ($action === 'cancel') {
    $pdo->prepare("UPDATE reservations SET statut='CANCELLED', updated_at=NOW() WHERE id_reservation=?")
        ->execute([$id]);
  }
  if ($action === 'checkin') {
    $pdo->prepare("UPDATE reservations SET statut='CHECKIN', updated_at=NOW() WHERE id_reservation=?")
        ->execute([$id]);
  }
  if ($action === 'checkout') {
    $pdo->prepare("UPDATE reservations SET statut='CHECKOUT', updated_at=NOW() WHERE id_reservation=?")
        ->execute([$id]);
  }

  header("Location: " . BASE_URL . "/public/admin_dashboard.php?ok=1");
  exit;

} catch (Throwable $e) {
  die("Erreur: " . $e->getMessage());
}
