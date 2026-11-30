<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

require_once '../../db/connection.php';
$pdo = getDB();

$category = isset($_GET['category']) ? trim($_GET['category']) : '';
$search   = isset($_GET['search'])   ? trim($_GET['search'])   : '';

$sql    = 'SELECT id, name, cuisine, category, address, hours, rating, description, image_url FROM restaurants WHERE 1=1';
$params = [];

if ($category !== '') {
    $sql     .= ' AND category = ?';
    $params[] = $category;
}

if ($search !== '') {
    $sql     .= ' AND (name LIKE ? OR cuisine LIKE ? OR address LIKE ?)';
    $like     = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= ' ORDER BY id ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$restaurants = $stmt->fetchAll();

echo json_encode($restaurants);
