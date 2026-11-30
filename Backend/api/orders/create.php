<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

session_start();
require_once '../../db/connection.php';
$pdo = getDB();

$input = json_decode(file_get_contents('php://input'), true);
$restaurantId   = !empty($input['restaurant_id']) ? (int)$input['restaurant_id'] : null;
$restaurantName = trim($input['restaurant_name'] ?? '');

if (!$restaurantId && $restaurantName !== '') {
    $rStmt = $pdo->prepare('SELECT id FROM restaurants WHERE name = ? LIMIT 1');
    $rStmt->execute([$restaurantName]);
    $rRow = $rStmt->fetch();
    $restaurantId = $rRow ? (int)$rRow['id'] : null;
}

$items      = $input['items'] ?? [];
$type       = in_array($input['type'] ?? '', ['dine-in', 'pickup'], true) ? $input['type'] : 'pickup';
$tableId    = !empty($input['table_id']) ? (int)$input['table_id'] : null;
$userId     = $_SESSION['user_id'] ?? ($input['user_id'] ?? null);
$total      = (float)($input['total'] ?? 0);
$pickupTime = $input['pickup_time'] ?? null;

if (!$restaurantId || !is_array($items) || count($items) === 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Restaurant and items are required']);
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "INSERT INTO orders (restaurant_id, table_id, user_id, type, status, total, pickup_time)
         VALUES (?, ?, ?, ?, 'pending', ?, ?)"
    );
    $stmt->execute([$restaurantId, $tableId, $userId, $type, $total, $pickupTime]);
    $orderId = (int)$pdo->lastInsertId();

    $itemStmt = $pdo->prepare(
        'INSERT INTO order_items (order_id, menu_item_id, name, price, qty) VALUES (?, ?, ?, ?, ?)'
    );
    foreach ($items as $item) {
        $menuItemId = !empty($item['menu_item_id']) && is_numeric($item['menu_item_id']) ? (int)$item['menu_item_id'] : null;
        $itemStmt->execute([
            $orderId,
            $menuItemId,
            $item['name'] ?? 'Item',
            (float)($item['price'] ?? 0),
            (int)($item['qty'] ?? 1),
        ]);
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'order_id' => $orderId]);
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Could not create order']);
}
