<?php
// GET -> full menu tree for one restaurant (sections + items, including unavailable)
require_once __DIR__ . '/../api_helpers.php';
require_method('GET');
require_admin();

$restaurantId = isset($_GET['restaurant_id']) ? (int)$_GET['restaurant_id'] : 0;
if ($restaurantId <= 0) {
    json_error('Missing restaurant_id', 400);
}

$db = getDB();

$rst = $db->prepare('SELECT id, name FROM restaurants WHERE id = ? LIMIT 1');
$rst->execute([$restaurantId]);
$restaurant = $rst->fetch();
if (!$restaurant) {
    json_error('Restaurant not found', 404);
}

$sec = $db->prepare(
    'SELECT id, name, icon, sort_order
       FROM menu_sections
      WHERE restaurant_id = ?
      ORDER BY sort_order ASC, id ASC'
);
$sec->execute([$restaurantId]);
$sections = $sec->fetchAll();

$itemStmt = $db->prepare(
    'SELECT id, name, description, price, is_available, sort_order
       FROM menu_items
      WHERE section_id = ?
      ORDER BY sort_order ASC, id ASC'
);

$out = [];
foreach ($sections as $s) {
    $itemStmt->execute([$s['id']]);
    $items = [];
    foreach ($itemStmt->fetchAll() as $it) {
        $items[] = [
            'id'           => (int)$it['id'],
            'name'         => $it['name'],
            'description'  => $it['description'],
            'price'        => (float)$it['price'],
            'is_available' => (int)$it['is_available'],
            'sort_order'   => (int)$it['sort_order'],
        ];
    }
    $out[] = [
        'id'         => (int)$s['id'],
        'name'       => $s['name'],
        'icon'       => $s['icon'],
        'sort_order' => (int)$s['sort_order'],
        'items'      => $items,
    ];
}

json_out([
    'restaurant' => ['id' => (int)$restaurant['id'], 'name' => $restaurant['name']],
    'sections'   => $out,
]);