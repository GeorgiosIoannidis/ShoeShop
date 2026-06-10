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

if ($articleId <= 0) {
    echo json_encode(['ok' => false, 'error' => 'invalid id']);
    exit;
}
if ($quantity < 0) $quantity = 0;

cart_set($articleId, $quantity);

$view = build_cart_view($pdo);

$line = null;
foreach ($view['items'] as $it) {
    if ($it['article_id'] === $articleId) { $line = $it; break; }
}

echo json_encode([
    'ok'       => true,
    'count'    => cart_count(),
    'subtotal' => $view['subtotal'],
    'line'     => $line,
]);
