<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

session_start();

// Admin only
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit;
}

require_once __DIR__ . '/../../db/connection.php';

$pdo = getDB();

$role   = $_GET['role']   ?? '';
$search = $_GET['search'] ?? '';

$sql = "
    SELECT u.id, u.first_name, u.last_name, u.email, u.role,
           r.name AS assigned_restaurant
    FROM users u
    LEFT JOIN staff_assignments sa ON sa.user_id = u.id
    LEFT JOIN restaurants r ON r.id = sa.restaurant_id
    WHERE 1=1
";

$params = [];

if ($role && in_array($role, ['admin', 'staff', 'customer'])) {
    $sql .= " AND u.role = ?";
    $params[] = $role;
}

if ($search) {
    $like = '%' . $search . '%';
    $sql .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR r.name LIKE ?)";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= " ORDER BY u.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

echo json_encode($users);
