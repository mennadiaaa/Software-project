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

$data = json_decode(file_get_contents('php://input'), true);
$refCode = trim($data['ref_code'] ?? '');

if (!$refCode) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing ref_code']);
    exit;
}

$pdo = getDB();

// customer can cancel a waiting request or an accepted reservation
$stmt = $pdo->prepare("
    UPDATE reservations
    SET status = 'cancelled'
    WHERE ref_code = ? AND user_id = ? AND status IN ('pending','upcoming')
");
$stmt->execute([$refCode, (int)$_SESSION['user_id']]);

if ($stmt->rowCount() === 0) {
    http_response_code(404);
    echo json_encode(['error' => 'Reservation not found or cannot be cancelled']);
    exit;
}

echo json_encode(['success' => true]);
