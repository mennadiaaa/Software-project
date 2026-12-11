<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

// Admin only
if (empty($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Forbidden: admin access required']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

$id          = intval($input['id']          ?? 0);
$name        = trim($input['name']          ?? '');
$cuisine     = trim($input['cuisine']       ?? '');
$category    = trim($input['category']      ?? 'International');
$address     = trim($input['address']       ?? '');
$hours       = trim($input['hours']         ?? '');
$description = trim($input['description']   ?? '');
$image_url   = trim($input['image_url']     ?? '');

if ($id <= 0 || !$name) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'id and name are required']);
    exit;
}

// Any category is allowed now (the customer sidebar picks new ones up automatically).
// Normalise spacing/casing so "italian" and "Italian " don't become two categories.
$category = preg_replace('/\s+/', ' ', $category);
$category = $category === '' ? 'International' : mb_convert_case($category, MB_CASE_TITLE, 'UTF-8');
if (mb_strlen($category) > 100) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Category is too long (max 100 characters)']);
    exit;
}

require_once '../../db/connection.php';
$pdo = getDB();

$stmt = $pdo->prepare(
    'UPDATE restaurants
        SET name=?, cuisine=?, category=?, address=?, hours=?, description=?, image_url=?
      WHERE id=?'
);
$stmt->execute([$name, $cuisine, $category, $address, $hours, $description, $image_url, $id]);

if ($stmt->rowCount() === 0) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Restaurant not found or no changes made']);
    exit;
}

echo json_encode(['success' => true]);