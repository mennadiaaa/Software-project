<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

require_once '../../db/connection.php';
$pdo = getDB();

$restaurant_id   = isset($_GET['restaurant_id'])   ? intval($_GET['restaurant_id'])          : 0;
$restaurant_name = isset($_GET['restaurant_name']) ? trim($_GET['restaurant_name'])           : '';

if ($restaurant_id > 0) {
    $stmtR = $pdo->prepare('SELECT id, name, cuisine FROM restaurants WHERE id = ? LIMIT 1');
    $stmtR->execute([$restaurant_id]);
} elseif ($restaurant_name !== '') {
    $stmtR = $pdo->prepare('SELECT id, name, cuisine FROM restaurants WHERE name = ? LIMIT 1');
    $stmtR->execute([$restaurant_name]);
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Provide restaurant_id or restaurant_name']);
    exit;
}

$restaurant = $stmtR->fetch();
if (!$restaurant) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Restaurant not found']);
    exit;
}

$stmtS = $pdo->prepare(
    'SELECT id, name, icon FROM menu_sections WHERE restaurant_id = ? ORDER BY sort_order ASC, id ASC'
);
$stmtS->execute([$restaurant['id']]);
$sections = $stmtS->fetchAll();

$stmtI = $pdo->prepare(
    'SELECT id, name, description, price, stock_qty FROM menu_items
      WHERE section_id = ? AND is_available = 1
        AND (stock_qty IS NULL OR stock_qty > 0)
      ORDER BY sort_order ASC, id ASC'
);

$result = [];
foreach ($sections as $section) {
    $stmtI->execute([$section['id']]);
    $items = $stmtI->fetchAll();

    $mappedItems = array_map(function($item) {
        return [
            'id'          => (int)$item['id'],
            'name'        => $item['name'],
            'description' => $item['description'],
            'price'       => (float)$item['price'],
            'stock_qty'   => $item['stock_qty'] === null ? null : (int)$item['stock_qty'],
        ];
    }, $items);

    $result[] = [
        'name'  => $section['name'],
        'icon'  => $section['icon'],
        'items' => $mappedItems,
    ];
}

$stmtT = $pdo->prepare(
    'SELECT id, table_number, seats FROM tables WHERE restaurant_id = ? ORDER BY table_number ASC'
);
$stmtT->execute([$restaurant['id']]);
$tables = array_map(function($t) {
    return [
        'id'           => (int)$t['id'],
        'table_number' => (int)$t['table_number'],
        'seats'        => (int)$t['seats'],
    ];
}, $stmtT->fetchAll());

echo json_encode([
    'restaurant_name' => $restaurant['name'],
    'cuisine'         => $restaurant['cuisine'],
    'sections'        => $result,
    'tables'          => $tables,
]);