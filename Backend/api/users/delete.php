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
$id = (int)($data['id'] ?? 0);

if (!$id) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing user id']);
    exit;
}

// An admin must not delete their own account
if ($id === (int)$_SESSION['user_id']) {
    http_response_code(403);
    echo json_encode(['error' => 'You cannot delete your own account']);
    exit;
}

$pdo = getDB();

// Never delete the last administrator
$roleStmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
$roleStmt->execute([$id]);
$targetRole = $roleStmt->fetchColumn();
if ($targetRole === false) {
    http_response_code(404);
    echo json_encode(['error' => 'User not found']);
    exit;
}
if ($targetRole === 'admin') {
    $admins = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    if ($admins <= 1) {
        http_response_code(403);
        echo json_encode(['error' => 'Cannot delete the last administrator']);
        exit;
    }
}

try {
    $pdo->beginTransaction();

    // Remove staff_assignments first (FK)
    $pdo->prepare("DELETE FROM staff_assignments WHERE user_id = ?")->execute([$id]);

    // Delete user (orders / reservations keep their rows, user_id becomes NULL)
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$id]);

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'Could not delete user']);
    exit;
}

if ($stmt->rowCount() === 0) {
    http_response_code(404);
    echo json_encode(['error' => 'User not found']);
    exit;
}

// Reset AUTO_INCREMENT to MAX(id) + 1 so deleted trailing IDs are reused
$maxId = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) FROM users")->fetchColumn();
$pdo->exec("ALTER TABLE users AUTO_INCREMENT = " . ($maxId + 1));

echo json_encode(['success' => true]);