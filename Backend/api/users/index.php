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

$pdo = getDB();

$role   = $_GET['role']   ?? '';
$search = $_GET['search'] ?? '';

// Join only each user's most recent assignment so a user never appears twice
$sql = "
    SELECT u.id, u.first_name, u.last_name, u.email, u.role,
           r.name AS assigned_restaurant,
           sa.restaurant_id
    FROM users u
    LEFT JOIN staff_assignments sa
           ON sa.id = (SELECT MAX(sa2.id) FROM staff_assignments sa2 WHERE sa2.user_id = u.id)
    LEFT JOIN restaurants r ON r.id = sa.restaurant_id
    WHERE 1=1
";

$params = [];

if ($role && in_array($role, ['admin', 'staff', 'customer'], true)) {
    $sql .= " AND u.role = ?";
    $params[] = $role;
}

if ($search) {
    $like = '%' . $search . '%';
    $sql .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR r.name LIKE ?)";
    array_push($params, $like, $like, $like, $like);
}

$sql .= " ORDER BY u.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

foreach ($users as &$u) {
    $u['id'] = (int)$u['id'];
    $u['restaurant_id'] = $u['restaurant_id'] !== null ? (int)$u['restaurant_id'] : null;
}
unset($u);

echo json_encode($users);