<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in()) {
    echo json_encode(['ok' => false, 'error' => 'not logged in']);
    exit;
}

$articleId = (int) ($_POST['article_id'] ?? 0);
$quantity  = (int) ($_POST['quantity']   ?? 0);

if ($articleId <= 0 || $quantity <= 0) {
    echo json_encode(['ok' => false, 'error' => 'invalid params']);
    exit;
}

$stmt = $pdo->prepare('SELECT article_id FROM articles WHERE article_id = ?');
$stmt->execute([$articleId]);
if (!$stmt->fetch()) {
    echo json_encode(['ok' => false, 'error' => 'unknown article']);
    exit;
}

cart_add($articleId, $quantity);
echo json_encode(['ok' => true, 'count' => cart_count()]);
