<?php
// GET -> list of all users with their assigned restaurant name
require_once __DIR__ . '/../api_helpers.php';
require_method('GET');
require_admin();

try {
    $sql = "SELECT u.id, u.first_name, u.last_name, u.email, u.role,
                   (SELECT r.name FROM staff_assignments sa
                      JOIN restaurants r ON r.id = sa.restaurant_id
                     WHERE sa.user_id = u.id
                     ORDER BY sa.id DESC LIMIT 1) AS assigned_restaurant,
                   (SELECT sa.restaurant_id FROM staff_assignments sa
                     WHERE sa.user_id = u.id
                     ORDER BY sa.id DESC LIMIT 1) AS restaurant_id
              FROM users u
             ORDER BY u.id DESC";
    $rows = getDB()->query($sql)->fetchAll();
    foreach ($rows as &$r) {
        $r['id'] = (int)$r['id'];
        $r['restaurant_id'] = $r['restaurant_id'] !== null ? (int)$r['restaurant_id'] : null;
    }
    json_out($rows);
} catch (PDOException $e) {
    json_error('Could not load users', 500);
}