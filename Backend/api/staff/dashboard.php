<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

session_start();
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'staff') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require_once '../../db/connection.php';
$pdo = getDB();

$restaurantId = $_SESSION['restaurant_id'] ?? null;
if (!$restaurantId) {
    $stmt = $pdo->prepare('SELECT restaurant_id FROM staff_assignments WHERE user_id = ? LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    $row = $stmt->fetch();
    $restaurantId = $row['restaurant_id'] ?? null;
}

if (!$restaurantId) {
    echo json_encode([
        'reservations' => [],
        'tables'       => [],
        'stats'        => ['confirmed' => 0, 'pending' => 0, 'free_tables' => 0, 'occupied_tables' => 0],
    ]);
    exit;
}

$resStmt = $pdo->prepare(
    "SELECT r.id, r.ref_code, r.date, r.start_hour, r.end_hour, r.guests, r.seating, r.notes, r.status,
            CONCAT(u.first_name, ' ', u.last_name) AS guest_name
     FROM reservations r
     LEFT JOIN users u ON u.id = r.user_id
     WHERE r.restaurant_id = ? AND r.status != 'cancelled'
     ORDER BY r.date ASC, r.start_hour ASC
     LIMIT 20"
);
$resStmt->execute([$restaurantId]);
$reservations = $resStmt->fetchAll();

$tblStmt = $pdo->prepare(
    'SELECT id, table_number, seats, status FROM tables WHERE restaurant_id = ? ORDER BY table_number ASC'
);
$tblStmt->execute([$restaurantId]);
$tables = $tblStmt->fetchAll();

$confirmed      = 0;
$pending        = 0;
foreach ($reservations as $res) {
    if ($res['status'] === 'upcoming') $confirmed++;
    else $pending++;
}

$freeTables     = 0;
$occupiedTables = 0;
foreach ($tables as $t) {
    if ($t['status'] === 'free') $freeTables++;
    elseif ($t['status'] === 'occupied') $occupiedTables++;
}

echo json_encode([
    'reservations' => $reservations,
    'tables'       => $tables,
    'stats'        => [
        'confirmed'       => $confirmed,
        'pending'         => $pending,
        'free_tables'     => $freeTables,
        'occupied_tables' => $occupiedTables,
    ],
]);
