<?php
// POST {order_id, status} -> move one of this restaurant's orders forward
require_once __DIR__ . '/common.php';
require_method('POST');
$restaurant = staff_restaurant();

$in      = read_json_body();
$orderId = (int)($in['order_id'] ?? 0);
$status  = (string)($in['status'] ?? '');

// new status => the status the order must currently have
$from = ['preparing' => 'pending', 'declined' => 'pending', 'ready' => 'preparing', 'served' => 'ready'];
if (!$orderId || !isset($from[$status])) json_error('Invalid order_id or status');

$st = getDB()->prepare('UPDATE orders SET status = ? WHERE id = ? AND restaurant_id = ? AND status = ?');
$st->execute([$status, $orderId, $restaurant['id'], $from[$status]]);

if ($st->rowCount() === 0) json_error('This order was already updated or is not yours', 409);
json_out(['success' => true]);