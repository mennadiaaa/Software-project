<?php
/**
 * GET api/restaurants/stats.php
 * Totals for the Restaurant Management stat cards, plus per-restaurant
 * counts (staff, sections, dishes) shown on each restaurant card. Admin only.
 */
require_once __DIR__ . '/../api_helpers.php';
require_method('GET');
require_admin();

$db = getDB();

$totals = $db->query(
    "SELECT
        (SELECT COUNT(*) FROM restaurants) AS total_restaurants,
        (SELECT COUNT(DISTINCT NULLIF(TRIM(cuisine), '')) FROM restaurants) AS active_cuisines,
        (SELECT COUNT(DISTINCT sa.user_id)
           FROM staff_assignments sa
           JOIN users u ON u.id = sa.user_id
          WHERE u.role = 'staff') AS assigned_staff"
)->fetch();

$rows = $db->query(
    "SELECT r.id,
            (SELECT COUNT(*) FROM staff_assignments sa WHERE sa.restaurant_id = r.id) AS staff,
            (SELECT COUNT(*) FROM menu_sections ms WHERE ms.restaurant_id = r.id)     AS sections,
            (SELECT COUNT(*) FROM menu_items mi
               JOIN menu_sections ms ON ms.id = mi.section_id
              WHERE ms.restaurant_id = r.id)                                          AS items
       FROM restaurants r"
)->fetchAll();

$perRestaurant = [];
foreach ($rows as $row) {
    $perRestaurant[(int)$row['id']] = [
        'staff'    => (int)$row['staff'],
        'sections' => (int)$row['sections'],
        'items'    => (int)$row['items'],
    ];
}

json_out([
    'success'           => true,
    'total_restaurants' => (int)$totals['total_restaurants'],
    'active_cuisines'   => (int)$totals['active_cuisines'],
    'assigned_staff'    => (int)$totals['assigned_staff'],
    'per_restaurant'    => (object)$perRestaurant,
]);