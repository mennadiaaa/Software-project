<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

session_start();
if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require_once '../../db/connection.php';
$pdo = getDB();

$restaurantId = $_SESSION['restaurant_id'] ?? null;
if (!$restaurantId && ($_SESSION['role'] ?? '') === 'staff') {
    $stmt = $pdo->prepare('SELECT restaurant_id FROM staff_assignments WHERE user_id = ? LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    $row = $stmt->fetch();
    $restaurantId = $row['restaurant_id'] ?? null;
}

$sql = "SELECT o.id, o.restaurant_id, o.table_id, o.user_id, o.type, o.status, o.total, o.pickup_time, o.created_at,
               t.table_number, CONCAT(u.first_name, ' ', u.last_name) AS customer_name
        FROM orders o
        LEFT JOIN tables t ON t.id = o.table_id
        LEFT JOIN users u ON u.id = o.user_id
        WHERE 1=1";
$params = [];

if ($restaurantId) {
    $sql .= ' AND o.restaurant_id = ?';
    $params[] = $restaurantId;
}

if (!empty($_GET['type'])) {
    $type = $_GET['type'];
    if ($type === 'incoming') {
        $sql .= " AND o.status = 'pending'";
    } elseif ($type === 'active') {
        $sql .= " AND o.status IN ('preparing', 'ready')";
    } elseif (in_array($type, ['dine-in', 'pickup'], true)) {
        $sql .= ' AND o.type = ?';
        $params[] = $type;
    }
}

if (!empty($_GET['status']) && in_array($_GET['status'], ['pending', 'preparing', 'ready', 'served'], true)) {
    $sql .= ' AND o.status = ?';
    $params[] = $_GET['status'];
}

$sql .= ' ORDER BY o.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$itemStmt = $pdo->prepare('SELECT id, menu_item_id, name, price, qty FROM order_items WHERE order_id = ?');
foreach ($orders as &$order) {
    $itemStmt->execute([$order['id']]);
    $order['items'] = $itemStmt->fetchAll();
}

echo json_encode($orders);
