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
$id = (int)($data['id'] ?? 0);

if (!$id) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing user id']);
    exit;
}

$pdo = getDB();

// Remove staff_assignments first (FK)
$pdo->prepare("DELETE FROM staff_assignments WHERE user_id = ?")->execute([$id]);

// Delete user
$stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
$stmt->execute([$id]);

if ($stmt->rowCount() === 0) {
    http_response_code(404);
    echo json_encode(['error' => 'User not found']);
    exit;
}

// Reset AUTO_INCREMENT to MAX(id) + 1 so deleted trailing IDs are reused
$maxId = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) FROM users")->fetchColumn();
$pdo->exec("ALTER TABLE users AUTO_INCREMENT = " . ($maxId + 1));

echo json_encode(['success' => true]);
