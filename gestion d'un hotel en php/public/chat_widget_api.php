<?php
declare(strict_types=1);
session_start();

$configPath = __DIR__ . "/../config/db.php";
if (!file_exists($configPath)) $configPath = __DIR__ . "/../config/bd.php";
require_once $configPath;

header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

function jsonOut($arr){ echo json_encode($arr); exit; }

/* 1) Démarrer une conversation */
if ($action === 'start') {
  $name  = trim((string)($_POST['name'] ?? ''));
  $email = trim((string)($_POST['email'] ?? ''));

  if ($name === '' || $email === '') jsonOut(['ok'=>false,'error'=>'Nom et email requis']);
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonOut(['ok'=>false,'error'=>'Email invalide']);

  // Si déjà une conversation ouverte pour cet email, on réutilise
  $st = $pdo->prepare("SELECT id_conversation FROM conversations WHERE guest_email=? AND statut='OPEN' ORDER BY id_conversation DESC LIMIT 1");
  $st->execute([$email]);
  $row = $st->fetch(PDO::FETCH_ASSOC);

  if ($row) {
    $_SESSION['chat_conv'] = (int)$row['id_conversation'];
    jsonOut(['ok'=>true,'id_conversation'=>(int)$row['id_conversation']]);
  }

  $ins = $pdo->prepare("INSERT INTO conversations (guest_name, guest_email) VALUES (?, ?)");
  $ins->execute([$name, $email]);
  $id = (int)$pdo->lastInsertId();

  $_SESSION['chat_conv'] = $id;
  jsonOut(['ok'=>true,'id_conversation'=>$id]);
}

/* 2) Envoyer message client */
if ($action === 'send') {
  $id = (int)($_SESSION['chat_conv'] ?? 0);
  $msg = trim((string)($_POST['message'] ?? ''));

  if ($id <= 0) jsonOut(['ok'=>false,'error'=>'Conversation non initialisée']);
  if ($msg === '') jsonOut(['ok'=>false,'error'=>'Message vide']);

  $ins = $pdo->prepare("INSERT INTO messages (id_conversation, sender, message) VALUES (?, 'CLIENT', ?)");
  $ins->execute([$id, $msg]);

  $pdo->prepare("UPDATE conversations SET last_message_at=NOW() WHERE id_conversation=?")->execute([$id]);

  jsonOut(['ok'=>true]);
}

/* 3) Récupérer messages */
if ($action === 'fetch') {
  $id = (int)($_SESSION['chat_conv'] ?? 0);
  if ($id <= 0) jsonOut(['ok'=>true,'messages'=>[]]);

  $st = $pdo->prepare("SELECT sender, message, created_at FROM messages WHERE id_conversation=? ORDER BY created_at ASC LIMIT 300");
  $st->execute([$id]);
  jsonOut(['ok'=>true,'messages'=>$st->fetchAll(PDO::FETCH_ASSOC)]);
}

jsonOut(['ok'=>false,'error'=>'unknown_action']);
