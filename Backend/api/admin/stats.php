<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

session_start();
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require_once '../../db/connection.php';
$pdo = getDB();

$totalUsers       = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$staffCount       = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'staff'")->fetchColumn();
$customerCount    = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
$totalRestaurants = (int)$pdo->query('SELECT COUNT(*) FROM restaurants')->fetchColumn();

echo json_encode([
    'total_users'       => $totalUsers,
    'staff_count'       => $staffCount,
    'customer_count'    => $customerCount,
    'total_restaurants' => $totalRestaurants,
]);
