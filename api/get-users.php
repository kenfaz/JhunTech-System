<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$users = $pdo->query("
    SELECT user_id, full_name, role
    FROM users
    WHERE status = 'active'
    ORDER BY full_name ASC
")->fetchAll();

echo json_encode($users);