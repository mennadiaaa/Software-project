<?php
require_once __DIR__ . '/../api_helpers.php';
require_method('GET');

$uid = session_user_id();
if ($uid === null) json_error('Not authenticated', 401);

$pdo = getDB();
$st = $pdo->prepare("
    SELECT o.id, o.restaurant_id, o.table_id, o.type, o.status, o.total,
           o.subtotal, o.discount, o.points_redeemed, o.pickup_time, o.created_at,
           r.name AS restaurant, t.table_number
    FROM orders o
    JOIN restaurants r ON r.id = o.restaurant_id
    LEFT JOIN tables t ON t.id = o.table_id
    WHERE o.user_id = ?
    ORDER BY o.created_at DESC, o.id DESC
");
$st->execute([$uid]);
$orders = $st->fetchAll();

$itemsStmt = $pdo->prepare('SELECT id, menu_item_id, name, price, qty FROM order_items WHERE order_id = ?');
foreach ($orders as &$order) {
    $itemsStmt->execute([$order['id']]);
    $order['items'] = $itemsStmt->fetchAll();
}
unset($order);

json_out($orders);
