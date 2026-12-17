<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

session_start();

if (empty($_SESSION['user_id'])) {
    echo json_encode(['authenticated' => false]);
    exit;
}

$data = [
    'authenticated' => true,
    'user_id'       => $_SESSION['user_id'],
    'role'          => $_SESSION['role'],
    'name'          => $_SESSION['name'],
];

if (($_SESSION['role'] ?? '') === 'customer') {
    require_once __DIR__ . '/../../db/connection.php';
    $ptsStmt = getDB()->prepare('SELECT loyalty_points FROM users WHERE id = ?');
    $ptsStmt->execute([$_SESSION['user_id']]);
    $data['loyalty_points'] = (int)$ptsStmt->fetchColumn();
}

if (!empty($_SESSION['restaurant_id'])) {
    $data['restaurant_id']   = $_SESSION['restaurant_id'];
    $data['restaurant_name'] = $_SESSION['restaurant_name'];
}

echo json_encode($data);
