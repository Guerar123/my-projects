<?php
declare(strict_types=1);
session_start();

define('BASE_URL', '/GUERRA_PALACE');
require_once __DIR__ . '/../config/bd.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user']) || (($_SESSION['user']['role'] ?? '') !== 'ADMIN')) {
  echo json_encode(['ok'=>false,'error'=>'unauthorized']);
  exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

function jsonOut($arr){ echo json_encode($arr); exit; }

if ($action === 'fetch') {
  $id = (int)($_GET['id'] ?? 0);
  if ($id <= 0) jsonOut(['ok'=>true,'messages'=>[]]);

  $st = $pdo->prepare("SELECT sender, message, created_at FROM messages WHERE id_conversation=? ORDER BY created_at ASC LIMIT 500");
  $st->execute([$id]);
  jsonOut(['ok'=>true,'messages'=>$st->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($action === 'send') {
  $id = (int)($_POST['id'] ?? 0);
  $msg = trim((string)($_POST['message'] ?? ''));
  if ($id <= 0) jsonOut(['ok'=>false,'error'=>'bad_id']);
  if ($msg === '') jsonOut(['ok'=>false,'error'=>'empty_message']);

  $ins = $pdo->prepare("INSERT INTO messages (id_conversation, sender, message) VALUES (?, 'ADMIN', ?)");
  $ins->execute([$id, $msg]);

  $pdo->prepare("UPDATE conversations SET last_message_at=NOW() WHERE id_conversation=?")->execute([$id]);

  jsonOut(['ok'=>true]);
}

jsonOut(['ok'=>false,'error'=>'unknown_action']);
