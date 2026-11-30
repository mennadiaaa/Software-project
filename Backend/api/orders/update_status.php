<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

session_start();
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'staff') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$input   = json_decode(file_get_contents('php://input'), true);
$orderId = (int)($input['order_id'] ?? 0);
$status  = $input['status'] ?? '';

if (!$orderId || !in_array($status, ['pending', 'preparing', 'ready', 'served'], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid order_id or status']);
    exit;
}

require_once '../../db/connection.php';
$pdo = getDB();

$stmt = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
$stmt->execute([$status, $orderId]);

echo json_encode(['success' => true]);
