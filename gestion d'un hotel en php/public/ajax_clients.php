<?php
declare(strict_types=1);
session_start();

header('Content-Type: application/json; charset=utf-8');

define('BASE_URL', '/GUERRA_PALACE');

$configPath = __DIR__ . "/../config/db.php";
if (!file_exists($configPath)) $configPath = __DIR__ . "/../config/bd.php";
if (!file_exists($configPath)) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'Config DB introuvable']);
  exit;
}
require_once $configPath;

$q = trim($_GET['q'] ?? '');
if ($q === '' || mb_strlen($q) < 2) {
  echo json_encode(['ok'=>true,'items'=>[]]);
  exit;
}

$like = '%' . $q . '%';

$sql = "
SELECT id_client, nom, prenom, email, telephone, nationalite, fidelite, remise_pct
FROM clients
WHERE nom LIKE ? OR prenom LIKE ? OR email LIKE ? OR telephone LIKE ?
ORDER BY created_at DESC
LIMIT 10
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$like, $like, $like, $like]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['ok'=>true,'items'=>$items], JSON_UNESCAPED_UNICODE);
