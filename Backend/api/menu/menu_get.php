<?php
/**
 * GET api/menu/menu_get.php?restaurant_id=1
 * Returns every section of a restaurant with its items (hidden items included),
 * ordered by sort_order. Admin only.
 */
require_once __DIR__ . '/../api_helpers.php';
require_method('GET');
require_admin();

$restaurantId = isset($_GET['restaurant_id']) ? (int)$_GET['restaurant_id'] : 0;
if ($restaurantId <= 0) json_error('Missing restaurant_id', 400);

$db = getDB();

$r = $db->prepare('SELECT id, name, category FROM restaurants WHERE id = ? LIMIT 1');
$r->execute([$restaurantId]);
$restaurant = $r->fetch();
if (!$restaurant) json_error('Restaurant not found', 404);

$s = $db->prepare(
    'SELECT id, name, icon, sort_order
       FROM menu_sections
      WHERE restaurant_id = ?
      ORDER BY sort_order ASC, id ASC'
);
$s->execute([$restaurantId]);

$sections = [];
foreach ($s->fetchAll() as $row) {
    $sections[(int)$row['id']] = [
        'id'         => (int)$row['id'],
        'name'       => $row['name'],
        'icon'       => $row['icon'],
        'sort_order' => (int)$row['sort_order'],
        'items'      => [],
    ];
}

if ($sections) {
    $i = $db->prepare(
        'SELECT mi.id, mi.section_id, mi.name, mi.description, mi.price, mi.is_available, mi.sort_order
           FROM menu_items mi
           JOIN menu_sections ms ON ms.id = mi.section_id
          WHERE ms.restaurant_id = ?
          ORDER BY mi.sort_order ASC, mi.id ASC'
    );
    $i->execute([$restaurantId]);
    foreach ($i->fetchAll() as $row) {
        $sid = (int)$row['section_id'];
        if (!isset($sections[$sid])) continue;
        $sections[$sid]['items'][] = [
            'id'           => (int)$row['id'],
            'section_id'   => $sid,
            'name'         => $row['name'],
            'description'  => $row['description'],
            'price'        => (float)$row['price'],
            'is_available' => (int)$row['is_available'] === 1,
            'sort_order'   => (int)$row['sort_order'],
        ];
    }
}

json_out([
    'success'    => true,
    'restaurant' => [
        'id'       => (int)$restaurant['id'],
        'name'     => $restaurant['name'],
        'category' => $restaurant['category'],
    ],
    'sections'   => array_values($sections),
]);