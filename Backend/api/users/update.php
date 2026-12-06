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

$data = json_decode(file_get_contents('php://input'), true) ?: [];

$id           = (int)($data['id']            ?? 0);
$firstName    = trim($data['firstName']       ?? '');
$lastName     = trim($data['lastName']        ?? '');
$email        = trim($data['email']           ?? '');
$role         = $data['role']                 ?? '';
$restaurantId = !empty($data['restaurant_id']) ? (int)$data['restaurant_id'] : null;
$newPassword  = $data['password']             ?? '';   // optional

if (!$id || !$firstName || !$lastName || !$email || !in_array($role, ['admin', 'staff', 'customer'], true)) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing or invalid fields']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['error' => 'Please enter a valid email address']);
    exit;
}

if ($newPassword !== '' && strlen($newPassword) < 8) {
    http_response_code(400);
    echo json_encode(['error' => 'Password must be at least 8 characters']);
    exit;
}

$pdo = getDB();

// Does the user exist, and what is their current role?
$cur = $pdo->prepare("SELECT role FROM users WHERE id = ?");
$cur->execute([$id]);
$currentRole = $cur->fetchColumn();
if ($currentRole === false) {
    http_response_code(404);
    echo json_encode(['error' => 'User not found']);
    exit;
}

// Don't let the system end up with no admin / admin lock themselves out
if ($currentRole === 'admin' && $role !== 'admin') {
    $admins = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    if ($id === (int)$_SESSION['user_id'] || $admins <= 1) {
        http_response_code(403);
        echo json_encode(['error' => 'You cannot remove the last / your own administrator role']);
        exit;
    }
}

// Check email not taken by another user
$chk = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
$chk->execute([$email, $id]);
if ($chk->fetch()) {
    http_response_code(409);
    echo json_encode(['error' => 'Email already in use by another user']);
    exit;
}

// Staff assignment must point at a real restaurant
if ($role === 'staff' && $restaurantId) {
    $rchk = $pdo->prepare("SELECT id FROM restaurants WHERE id = ?");
    $rchk->execute([$restaurantId]);
    if (!$rchk->fetch()) {
        http_response_code(400);
        echo json_encode(['error' => 'Selected restaurant does not exist']);
        exit;
    }
}

try {
    $pdo->beginTransaction();

    if ($newPassword !== '') {
        $stmt = $pdo->prepare("UPDATE users SET first_name=?, last_name=?, email=?, role=?, password_hash=? WHERE id=?");
        $stmt->execute([$firstName, $lastName, $email, $role, password_hash($newPassword, PASSWORD_DEFAULT), $id]);
    } else {
        $stmt = $pdo->prepare("UPDATE users SET first_name=?, last_name=?, email=?, role=? WHERE id=?");
        $stmt->execute([$firstName, $lastName, $email, $role, $id]);
    }

    // Update staff_assignments
    $pdo->prepare("DELETE FROM staff_assignments WHERE user_id = ?")->execute([$id]);
    if ($role === 'staff' && $restaurantId) {
        $sa = $pdo->prepare("INSERT INTO staff_assignments (user_id, restaurant_id) VALUES (?, ?)");
        $sa->execute([$id, $restaurantId]);
    }

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'Could not update user']);
    exit;
}

echo json_encode(['success' => true]);