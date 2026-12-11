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

$input         = json_decode(file_get_contents('php://input'), true);
$firstName     = trim($input['firstName'] ?? '');
$lastName      = trim($input['lastName']  ?? '');
$email         = trim($input['email']     ?? '');
$password      = $input['password'] ?? '';
$termsAccepted = ($input['termsAccepted'] ?? false) === true;

if (!$firstName || !$lastName || !$email || !$password) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'All fields are required']);
    exit;
}

if (!$termsAccepted) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'You must accept the Terms and Conditions']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid email address']);
    exit;
}
if (strlen($password) < 8
    || !preg_match('/[A-Z]/', $password)
    || !preg_match('/[a-z]/', $password)
    || !preg_match('/[0-9]/', $password)
    || !preg_match('/[^A-Za-z0-9]/', $password)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Password must be at least 8 characters and include an uppercase letter, a lowercase letter, a number, and a special character.']);
    exit;
}
require_once '../../db/connection.php';
$pdo = getDB();

$stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
if ($stmt->fetch()) {
    http_response_code(409);
    echo json_encode(['success' => false, 'error' => 'That email is already registered']);
    exit;
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare(
    'INSERT INTO users (first_name, last_name, email, password_hash, role) VALUES (?, ?, ?, ?, ?)'
);
$stmt->execute([$firstName, $lastName, $email, $hash, 'customer']);
$newId = $pdo->lastInsertId();

$_SESSION['user_id'] = $newId;
$_SESSION['role']    = 'customer';
$_SESSION['name']    = $firstName . ' ' . $lastName;

echo json_encode([
    'success'      => true,
    'role'         => 'customer',
    'name'         => $_SESSION['name'],
    'redirect_url' => '../customer/dashboard.php',
]);
