<?php
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

$email = trim($_GET['email'] ?? '');
if ($email === '') {
    echo json_encode(['exists' => false]);
    exit;
}
$stmt = $pdo->prepare('SELECT 1 FROM users WHERE email = ?');
$stmt->execute([$email]);
echo json_encode(['exists' => (bool) $stmt->fetch()]);
