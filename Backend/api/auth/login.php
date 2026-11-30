<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$email    = trim($input['email'] ?? '');
$password = $input['password'] ?? '';

if (!$email || !$password) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Email and password are required']);
    exit;
}

require_once '../../db/connection.php';
$pdo = getDB();

$stmt = $pdo->prepare('SELECT id, first_name, last_name, email, password_hash, role FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch();

$validPassword = $user && (
    md5($password) === $user['password_hash'] ||
    password_verify($password, $user['password_hash'])
);

if (!$validPassword) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid email or password']);
    exit;
}

$_SESSION['user_id'] = $user['id'];
$_SESSION['role']    = $user['role'];
$_SESSION['name']    = $user['first_name'] . ' ' . $user['last_name'];

$response = [
    'success' => true,
    'role'    => $user['role'],
    'name'    => $_SESSION['name'],
];

if ($user['role'] === 'admin') {
    $response['redirect_url'] = '../admin/dashboard.php';

} elseif ($user['role'] === 'staff') {
    $stmt2 = $pdo->prepare(
        'SELECT sa.restaurant_id, r.name AS restaurant_name
         FROM staff_assignments sa
         JOIN restaurants r ON r.id = sa.restaurant_id
         WHERE sa.user_id = ?
         LIMIT 1'
    );
    $stmt2->execute([$user['id']]);
    $assignment = $stmt2->fetch();

    if ($assignment) {
        $_SESSION['restaurant_id']   = $assignment['restaurant_id'];
        $_SESSION['restaurant_name'] = $assignment['restaurant_name'];
        $response['restaurant_id']   = $assignment['restaurant_id'];
        $response['restaurant_name'] = $assignment['restaurant_name'];
    }

    $response['redirect_url'] = '../staff/dashboard.php';

} else {
    $response['redirect_url'] = '../customer/dashboard.php';
}

echo json_encode($response);
