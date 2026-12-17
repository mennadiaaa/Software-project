<?php
/**
 * GET /api/menu/staff_get.php
 * Returns the logged-in staff member's restaurant menu (sections + items).
 * Read-only. Staff can only see their assigned restaurant.
 */
require_once __DIR__ . '/../orders/common.php';   // staff_restaurant(), getDB(), json_out(), require_method()
require_method('GET');

$restaurant = staff_restaurant();
$db = getDB();

$rStmt = $db->prepare('SELECT id, name, category FROM restaurants WHERE id = ? LIMIT 1');
$rStmt->execute([(int)$restaurant['id']]);
$rest = $rStmt->fetch();
if (!$rest) json_error('Restaurant not found', 404);

$sStmt = $db->prepare(
    'SELECT id, name, icon, sort_order
       FROM menu_sections
      WHERE restaurant_id = ?
      ORDER BY sort_order ASC, id ASC'
);
$sStmt->execute([(int)$restaurant['id']]);

$sections = [];
foreach ($sStmt->fetchAll() as $row) {
    $sections[(int)$row['id']] = [
        'id'         => (int)$row['id'],
        'name'       => $row['name'],
        'icon'       => $row['icon'],
        'sort_order' => (int)$row['sort_order'],
        'items'      => [],
    ];
}

if ($sections) {
    $iStmt = $db->prepare(
        'SELECT mi.id, mi.section_id, mi.name, mi.description, mi.price, mi.is_available, mi.stock_qty, mi.sort_order
           FROM menu_items mi
           JOIN menu_sections ms ON ms.id = mi.section_id
          WHERE ms.restaurant_id = ?
          ORDER BY mi.sort_order ASC, mi.id ASC'
    );
    $iStmt->execute([(int)$restaurant['id']]);
    foreach ($iStmt->fetchAll() as $row) {
        $sid = (int)$row['section_id'];
        if (!isset($sections[$sid])) continue;
        $sections[$sid]['items'][] = [
            'id'           => (int)$row['id'],
            'section_id'   => $sid,
            'name'         => $row['name'],
            'description'  => $row['description'],
            'price'        => (float)$row['price'],
            'is_available' => (int)$row['is_available'] === 1,
            'stock_qty'    => $row['stock_qty'] === null ? null : (int)$row['stock_qty'],
            'sort_order'   => (int)$row['sort_order'],
        ];
    }
}

json_out([
    'success'    => true,
    'restaurant' => [
        'id'       => (int)$rest['id'],
        'name'     => $rest['name'],
        'category' => $rest['category'],
    ],
    'sections'   => array_values($sections),
]);