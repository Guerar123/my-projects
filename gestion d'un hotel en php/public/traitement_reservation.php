<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/../config/bd.php';

/**
 * ✅ BASE_URL auto (évite les erreurs GUERRA_PALACE vs guerra_palace)
 * Si ton script est /guerra_palace/public/xxx.php => root = /guerra_palace
 */
function base_url_root(): string {
  $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])); // /guerra_palace/public
  $root = str_replace('\\', '/', dirname($dir));                  // /guerra_palace
  return $root === '/' ? '' : $root;
}
define('BASE_URL', base_url_root());

function back_to_form(string $msg): void {
  $_SESSION['flash_error'] = $msg;
  header("Location: " . BASE_URL . "/public/reservation.php");
  exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  back_to_form("Accès invalide au formulaire.");
}

/* 2) Récupération */
$id_client_form = (int)($_POST['id_client'] ?? 0);

$prenom    = trim($_POST['first_name'] ?? "");
$nom       = trim($_POST['last_name'] ?? "");
$email     = trim($_POST['email'] ?? "");
$telephone = trim($_POST['telephone'] ?? "");

$type_form  = trim($_POST['type'] ?? "");
$date_debut = trim($_POST['date_arrivee'] ?? "");
$date_fin   = trim($_POST['date_depart'] ?? "");

$nb_personnes = max(1, (int)($_POST['nb_personnes'] ?? 1));
$note_client  = trim($_POST['note_client'] ?? "");

/* 3) Validations */
if ($nom === "" || $prenom === "" || $email === "" || $type_form === "" || $date_debut === "" || $date_fin === "") {
  back_to_form("Veuillez remplir tous les champs obligatoires.");
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  back_to_form("Adresse email invalide.");
}

try {
  $d1 = new DateTime($date_debut);
  $d2 = new DateTime($date_fin);
} catch (Exception $e) {
  back_to_form("Dates invalides.");
}
if ($d2 <= $d1) {
  back_to_form("La date de départ doit être après la date d'arrivée.");
}

/* 4) Map type chambre */
$mapTypes = [
  "Single Room" => "STANDARD",
  "Guest House" => "VILLA",
  "Luxury Room" => "DELUXE",
  "Deluxe Room" => "SUITE",
  "STANDARD" => "STANDARD",
  "DELUXE"   => "DELUXE",
  "SUITE"    => "SUITE",
  "VILLA"    => "VILLA",
];

$type_db = $mapTypes[$type_form] ?? null;
if (!$type_db) {
  back_to_form("Type de chambre invalide.");
}

try {
  $pdo->beginTransaction();

  /* 5) CLIENT */
  $id_client = 0;

  if ($id_client_form > 0) {
    $st = $pdo->prepare("SELECT id_client FROM clients WHERE id_client = ? LIMIT 1");
    $st->execute([$id_client_form]);

    if ($st->fetchColumn()) {
      $id_client = (int)$id_client_form;

      $upC = $pdo->prepare("UPDATE clients SET nom=?, prenom=?, email=?, telephone=? WHERE id_client=?");
      $upC->execute([$nom, $prenom, $email, ($telephone !== "" ? $telephone : null), $id_client]);
    }
  }

  if ($id_client === 0) {
    $stC = $pdo->prepare("SELECT id_client FROM clients WHERE email = ? LIMIT 1");
    $stC->execute([$email]);
    $clientId = $stC->fetchColumn();

    if ($clientId) {
      $id_client = (int)$clientId;
      $upC = $pdo->prepare("UPDATE clients SET nom=?, prenom=?, telephone=? WHERE id_client=?");
      $upC->execute([$nom, $prenom, ($telephone !== "" ? $telephone : null), $id_client]);
    } else {
      $insC = $pdo->prepare("
        INSERT INTO clients (nom, prenom, email, telephone, fidelite, remise_pct)
        VALUES (?, ?, ?, ?, 'STANDARD', 0)
      ");
      $insC->execute([$nom, $prenom, $email, ($telephone !== "" ? $telephone : null)]);
      $id_client = (int)$pdo->lastInsertId();
    }
  }

  /* 6) Remise */
  $stRem = $pdo->prepare("SELECT COALESCE(remise_pct,0) FROM clients WHERE id_client=? LIMIT 1");
  $stRem->execute([$id_client]);
  $remise_pct_client = (int)($stRem->fetchColumn() ?? 0);
  $remise_pct_client = max(0, min(100, $remise_pct_client));

  /* 7) Chambre dispo ACTIVE */
  $sqlRoom = "
    SELECT ch.id_chambre, ch.prix_nuit
    FROM chambres ch
    WHERE ch.type = ?
      AND ch.statut = 'ACTIVE'
      AND ch.id_chambre NOT IN (
        SELECT r.id_chambre
        FROM reservations r
        WHERE r.statut IN ('PENDING','CONFIRMED','CHECKED_IN')
          AND NOT (r.date_fin <= ? OR r.date_debut >= ?)
      )
    ORDER BY ch.id_chambre ASC
    LIMIT 1
  ";
  $stRoom = $pdo->prepare($sqlRoom);
  $stRoom->execute([$type_db, $date_debut, $date_fin]);
  $chambre = $stRoom->fetch(PDO::FETCH_ASSOC);

  if (!$chambre) {
    $pdo->rollBack();
    back_to_form("Désolé, cette catégorie est complète sur ces dates. Essayez d'autres dates ou un autre type de chambre.");
  }

  /* 8) Total */
  $nuits = max(1, (int)$d1->diff($d2)->days);
  $prix_nuit  = (float)$chambre['prix_nuit'];

  $total_base = $nuits * $prix_nuit;
  $remise_montant = round(($total_base * $remise_pct_client) / 100, 2);
  $total_final    = max(0, round($total_base - $remise_montant, 2));

  /* 9) Insert reservation */
  $insR = $pdo->prepare("
    INSERT INTO reservations
      (id_client, id_chambre, date_debut, date_fin, nb_personnes, statut, total, note_client,
       total_base, remise_pct, remise_montant, total_final)
    VALUES
      (?, ?, ?, ?, ?, 'PENDING', ?, ?,
       ?, ?, ?, ?)
  ");
  $insR->execute([
    $id_client,
    (int)$chambre['id_chambre'],
    $date_debut,
    $date_fin,
    $nb_personnes,
    $total_final,
    ($note_client !== "" ? $note_client : null),
    $total_base,
    $remise_pct_client,
    $remise_montant,
    $total_final
  ]);

  $id_reservation = (int)$pdo->lastInsertId();
  $pdo->commit();

  // ✅ redirect OK (GET)
  header("Location: " . BASE_URL . "/public/confirmation_reservation.php?id_reservation=" . $id_reservation);
  exit;

} catch (Exception $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  back_to_form("Erreur technique. Veuillez réessayer.");
}
