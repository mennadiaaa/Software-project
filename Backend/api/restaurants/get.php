<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

require_once '../../db/connection.php';
$pdo = getDB();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing or invalid id parameter']);
    exit;
}

$stmt = $pdo->prepare('SELECT id, name, cuisine, category, address, hours, rating, description, image_url FROM restaurants WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$restaurant = $stmt->fetch();

if (!$restaurant) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Restaurant not found']);
    exit;
}

echo json_encode($restaurant);
