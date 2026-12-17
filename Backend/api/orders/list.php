<?php
require_once __DIR__ . '/common.php';
require_method('GET');

$restaurant = session_role() === 'admin' ? null : staff_restaurant();

$sql = "SELECT o.id, o.restaurant_id, o.table_id, o.user_id, o.type, o.status, o.total,
               o.subtotal, o.discount, o.points_redeemed, o.pickup_time, o.created_at, t.table_number,
               CONCAT(u.first_name, ' ', u.last_name) AS customer_name
          FROM orders o
          LEFT JOIN tables t ON t.id = o.table_id
          LEFT JOIN users u ON u.id = o.user_id
         WHERE 1=1";
$params = [];

if ($restaurant) {
    $sql .= ' AND o.restaurant_id = ?';
    $params[] = $restaurant['id'];
}

$board = !empty($_GET['board']);
if ($board) $sql .= " AND o.status IN ('pending', 'preparing', 'ready')";

$type = $_GET['type'] ?? '';
if ($type === 'incoming') {
    $sql .= " AND o.status = 'pending'";
} elseif ($type === 'active') {
    $sql .= " AND o.status IN ('preparing', 'ready')";
} elseif (in_array($type, ['dine-in', 'pickup'], true)) {
    $sql .= ' AND o.type = ?';
    $params[] = $type;
}

$status = $_GET['status'] ?? '';
if (in_array($status, ['pending', 'preparing', 'ready', 'served', 'declined'], true)) {
    $sql .= ' AND o.status = ?';
    $params[] = $status;
}

$sql .= ' ORDER BY o.created_at ' . ($board ? 'ASC, o.id ASC' : 'DESC, o.id DESC');

$st = getDB()->prepare($sql);
$st->execute($params);
$orders = $st->fetchAll();

$items = getDB()->prepare('SELECT id, menu_item_id, name, price, qty FROM order_items WHERE order_id = ?');
foreach ($orders as &$order) {
    $items->execute([$order['id']]);
    $order['items'] = $items->fetchAll();
}
unset($order);

json_out($board ? ['restaurant' => $restaurant['name'] ?? 'All restaurants', 'orders' => $orders] : $orders);