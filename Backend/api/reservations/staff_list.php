<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

session_start();

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'staff') {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit;
}

require_once __DIR__ . '/../../db/connection.php';

$pdo = getDB();

$sa = $pdo->prepare("SELECT restaurant_id FROM staff_assignments WHERE user_id = ? LIMIT 1");
$sa->execute([(int)$_SESSION['user_id']]);
$assignment = $sa->fetch();

if (!$assignment) {
    http_response_code(404);
    echo json_encode(['error' => 'No restaurant assigned to this staff member']);
    exit;
}

$restaurantId = (int)$assignment['restaurant_id'];
$today = date('Y-m-d');

$stmt = $pdo->prepare("
    SELECT rv.id, rv.ref_code, rv.date, rv.start_hour, rv.end_hour,
           rv.guests, rv.seating, rv.notes, rv.status,
           u.first_name, u.last_name, u.email
    FROM reservations rv
    LEFT JOIN users u ON u.id = rv.user_id
    WHERE rv.restaurant_id = ? AND rv.date = ? AND rv.status = 'upcoming'
    ORDER BY rv.start_hour ASC
");
$stmt->execute([$restaurantId, $today]);
$reservations = $stmt->fetchAll();

echo json_encode($reservations);
