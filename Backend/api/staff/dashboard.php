<?php
// GET -> live data for the staff dashboard and sidebar badges
require_once __DIR__ . '/../orders/common.php';   // staff_restaurant()
require_method('GET');
$restaurant = staff_restaurant();
$db = getDB();

function rows(PDO $db, string $sql, int $rid): array {
    $st = $db->prepare($sql);
    $st->execute([$rid]);
    return $st->fetchAll();
}

// Today's bookings (any live status) PLUS bookings still to come in the next 14 days.
// The old query used `date = CURDATE()` only, so a booking made for another day never appeared here.
$reservations = rows($db,
    "SELECT r.ref_code, r.date, r.start_hour, r.end_hour, r.guests, r.seating, r.status,
            (r.date = CURDATE()) AS is_today,
            CONCAT(u.first_name, ' ', u.last_name) AS guest_name
       FROM reservations r
       LEFT JOIN users u ON u.id = r.user_id
      WHERE r.restaurant_id = ?
        AND (
              (r.date = CURDATE() AND r.status IN ('pending', 'upcoming', 'past'))
           OR (r.date > CURDATE() AND r.date <= DATE_ADD(CURDATE(), INTERVAL 14 DAY)
               AND r.status IN ('pending', 'upcoming'))
        )
      ORDER BY r.date, r.start_hour", $restaurant['id']);

foreach ($reservations as &$r) { $r['is_today'] = (bool)$r['is_today']; }
unset($r);

$tables = rows($db,
    'SELECT table_number, seats, status, guest_name FROM tables WHERE restaurant_id = ? ORDER BY table_number',
    $restaurant['id']);

$requests = rows($db,
    "SELECT COUNT(*) AS n FROM reservations
      WHERE restaurant_id = ? AND status = 'pending' AND date >= CURDATE()",
    $restaurant['id']);

$pending = rows($db,
    "SELECT COUNT(*) AS n FROM orders WHERE restaurant_id = ? AND status = 'pending'",
    $restaurant['id']);

json_out([
    'restaurant'   => $restaurant['name'],
    'reservations' => $reservations,
    'tables'       => $tables,
    'counts'       => [
        'orders'       => (int)$pending[0]['n'],
        'reservations' => (int)$requests[0]['n'],
        'requests'     => 0,   // the database has no requests table yet
    ],
]);
