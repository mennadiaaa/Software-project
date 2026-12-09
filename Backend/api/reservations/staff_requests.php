<?php
/* GET: all reservation requests for the staff member's restaurant (today onward). */
require_once __DIR__ . '/../api_helpers.php';
require_method('GET');

if (session_user_id() === null || session_role() !== 'staff') json_error('Forbidden', 403);

$pdo = getDB();
$sa = $pdo->prepare('SELECT restaurant_id FROM staff_assignments WHERE user_id = ? LIMIT 1');
$sa->execute([session_user_id()]);
$a = $sa->fetch();
if (!$a) json_error('No restaurant assigned to this staff member', 404);

$stmt = $pdo->prepare("
    SELECT rv.id, rv.ref_code, rv.date, rv.start_hour, rv.end_hour, rv.guests,
           rv.seating, rv.notes, rv.status,
           u.first_name, u.last_name, u.email
    FROM reservations rv
    LEFT JOIN users u ON u.id = rv.user_id
    WHERE rv.restaurant_id = ? AND rv.date >= CURDATE()
      AND rv.status IN ('pending','upcoming','declined','cancelled')
    ORDER BY rv.date ASC, rv.start_hour ASC
");
$stmt->execute([(int)$a['restaurant_id']]);
json_out($stmt->fetchAll());
