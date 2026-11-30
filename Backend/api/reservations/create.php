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

$restaurantId = (int)($data['restaurant_id'] ?? 0);
$date         = $data['date']       ?? '';
$startHour    = (int)($data['start_hour'] ?? 0);
$endHour      = (int)($data['end_hour']   ?? 0);
$guests       = (int)($data['guests']     ?? 1);
$seating      = $data['seating']          ?? null;
$notes        = $data['notes']            ?? '';

if (!$restaurantId || !$date || !$startHour || !$endHour || !$guests) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing required fields']);
    exit;
}

// Validate date format
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid date format']);
    exit;
}

// Generate unique ref_code: RSV- + 6 random alphanumeric chars
function generateRefCode(): string {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $out = '';
    for ($i = 0; $i < 6; $i++) {
        $out .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return 'RSV-' . $out;
}

$pdo = getDB();

// Ensure uniqueness
do {
    $refCode = generateRefCode();
    $chk = $pdo->prepare("SELECT id FROM reservations WHERE ref_code = ?");
    $chk->execute([$refCode]);
} while ($chk->fetch());

$seatingVal = ($seating && in_array($seating, ['Indoor', 'Outdoor'])) ? $seating : null;

$stmt = $pdo->prepare("
    INSERT INTO reservations (ref_code, user_id, restaurant_id, date, start_hour, end_hour, guests, seating, notes, status)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'upcoming')
");
$stmt->execute([
    $refCode,
    (int)$_SESSION['user_id'],
    $restaurantId,
    $date,
    $startHour,
    $endHour,
    $guests,
    $seatingVal,
    trim($notes)
]);

echo json_encode(['success' => true, 'ref_code' => $refCode]);
