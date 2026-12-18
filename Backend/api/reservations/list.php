<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

session_start();

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

require_once __DIR__ . '/../../db/connection.php';

$pdo = getDB();

$stmt = $pdo->prepare("
    SELECT rv.id, rv.ref_code, rv.date, rv.start_hour, rv.end_hour,
           rv.guests, rv.seating, rv.notes, rv.status, rv.created_at,
           r.name AS restaurant, r.image_url,
           q.status AS request_status, q.reply AS request_reply, q.answered_at AS request_answered_at
    FROM reservations rv
    JOIN restaurants r ON r.id = rv.restaurant_id
    LEFT JOIN requests q ON q.reservation_id = rv.id
    WHERE rv.user_id = ?
    ORDER BY rv.date DESC, rv.start_hour DESC
");
$stmt->execute([(int)$_SESSION['user_id']]);
$reservations = $stmt->fetchAll();

echo json_encode($reservations);
