<?php
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../loyalty/loyalty.php';
require_method('POST');
$restaurant = staff_restaurant();

$in      = read_json_body();
$orderId = (int)($in['order_id'] ?? 0);
$status  = (string)($in['status'] ?? '');

$from = ['preparing' => 'pending', 'declined' => 'pending', 'ready' => 'preparing', 'served' => 'ready'];
if (!$orderId || !isset($from[$status])) json_error('Invalid order_id or status');

$pdo = getDB();
$pdo->beginTransaction();

$st = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ? AND restaurant_id = ? AND status = ?');
$st->execute([$status, $orderId, $restaurant['id'], $from[$status]]);

if ($st->rowCount() === 0) {
    $pdo->rollBack();
    json_error('This order was already updated or is not yours', 409);
}

loyalty_settle_order($pdo, $orderId, $status);

$pdo->commit();
json_out(['success' => true]);