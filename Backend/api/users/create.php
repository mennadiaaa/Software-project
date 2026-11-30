<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

session_start();

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit;
}

require_once __DIR__ . '/../../db/connection.php';

$data = json_decode(file_get_contents('php://input'), true);

$firstName    = trim($data['firstName']    ?? '');
$lastName     = trim($data['lastName']     ?? '');
$email        = trim($data['email']        ?? '');
$password     = $data['password']          ?? '';
$role         = $data['role']              ?? 'customer';
$restaurantId = $data['restaurant_id']     ?? null;

if (!$firstName || !$lastName || !$email || !$password) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing required fields']);
    exit;
}

if (!in_array($role, ['admin', 'staff', 'customer'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid role']);
    exit;
}

$pdo = getDB();

// Check duplicate email
$chk = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$chk->execute([$email]);
if ($chk->fetch()) {
    http_response_code(409);
    echo json_encode(['error' => 'Email already exists']);
    exit;
}

$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, password_hash, role) VALUES (?, ?, ?, ?, ?)");
$stmt->execute([$firstName, $lastName, $email, $hash, $role]);
$newId = (int)$pdo->lastInsertId();

// If staff, insert staff_assignment
if ($role === 'staff' && $restaurantId) {
    $sa = $pdo->prepare("INSERT INTO staff_assignments (user_id, restaurant_id) VALUES (?, ?)");
    $sa->execute([$newId, (int)$restaurantId]);
}

echo json_encode(['success' => true, 'id' => $newId]);
