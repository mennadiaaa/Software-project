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

$staffCount    = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'staff'")->fetchColumn();
$customerCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();

// Restaurants and total revenue per restaurant
$restRows = $pdo->query(
    "SELECT r.id, r.name, COALESCE(SUM(o.total), 0) AS revenue
     FROM restaurants r
     LEFT JOIN orders o ON o.restaurant_id = r.id
     GROUP BY r.id, r.name
     ORDER BY r.id ASC"
)->fetchAll();

$restaurantNames = [];
$revenueData     = [];
foreach ($restRows as $row) {
    $restaurantNames[] = $row['name'];
    $revenueData[]     = (float)$row['revenue'];
}

// Orders count per day for the last 30 days
$dailyRows = $pdo->query(
    "SELECT DATE(created_at) AS day, COUNT(*) AS cnt
     FROM orders
     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)
     GROUP BY DATE(created_at)"
)->fetchAll();

$dailyMap = [];
foreach ($dailyRows as $r) {
    $dailyMap[$r['day']] = (int)$r['cnt'];
}

$labels       = [];
$orders30Days = [];
for ($i = 29; $i >= 0; $i--) {
    $ts = strtotime("-{$i} days");
    $key = date('Y-m-d', $ts);
    $labels[]       = date('M j', $ts);
    $orders30Days[] = $dailyMap[$key] ?? 0;
}

echo json_encode([
    'user_counts'      => ['staff' => $staffCount, 'customer' => $customerCount],
    'restaurant_names' => $restaurantNames,
    'revenue_data'     => $revenueData,
    'labels'           => $labels,
    'orders_30days'    => $orders30Days,
]);
