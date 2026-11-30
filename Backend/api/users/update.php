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

$id           = (int)($data['id']            ?? 0);
$firstName    = trim($data['firstName']       ?? '');
$lastName     = trim($data['lastName']        ?? '');
$email        = trim($data['email']           ?? '');
$role         = $data['role']                 ?? '';
$restaurantId = $data['restaurant_id']        ?? null;

if (!$id || !$firstName || !$lastName || !$email || !in_array($role, ['admin', 'staff', 'customer'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing or invalid fields']);
    exit;
}

$pdo = getDB();

// Check email not taken by another user
$chk = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
$chk->execute([$email, $id]);
if ($chk->fetch()) {
    http_response_code(409);
    echo json_encode(['error' => 'Email already in use by another user']);
    exit;
}

$stmt = $pdo->prepare("UPDATE users SET first_name=?, last_name=?, email=?, role=? WHERE id=?");
$stmt->execute([$firstName, $lastName, $email, $role, $id]);

// Update staff_assignments
$pdo->prepare("DELETE FROM staff_assignments WHERE user_id = ?")->execute([$id]);
if ($role === 'staff' && $restaurantId) {
    $sa = $pdo->prepare("INSERT INTO staff_assignments (user_id, restaurant_id) VALUES (?, ?)");
    $sa->execute([$id, (int)$restaurantId]);
}

echo json_encode(['success' => true]);
