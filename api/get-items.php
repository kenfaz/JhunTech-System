<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$items = $pdo->query("
    SELECT item_id, item_name, brand, category, quantity, unit
    FROM inventory_items
    WHERE quantity > 0
    ORDER BY item_name ASC
")->fetchAll();

echo json_encode($items);