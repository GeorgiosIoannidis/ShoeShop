<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in()) {
    echo json_encode(['online' => 0, 'error' => 'not logged in']);
    exit;
}

$stmt = $pdo->query(
    "SELECT COUNT(*) AS c FROM users
     WHERE last_activity IS NOT NULL
       AND last_activity >= DATE_SUB(NOW(), INTERVAL 2 MINUTE)"
);
$row = $stmt->fetch();
echo json_encode(['online' => (int) ($row['c'] ?? 0)]);
