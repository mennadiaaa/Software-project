<?php
// GET -> live data for the staff dashboard and sidebar badges
require_once __DIR__ . '/../orders/common.php';   // staff_restaurant(), getDB(), json_out(), require_method()
require_method('GET');

// Same timezone create.php uses, so "today" means the same thing everywhere
date_default_timezone_set('Africa/Cairo');
$today = date('Y-m-d');

$restaurant = staff_restaurant();
$rid = (int)$restaurant['id'];
$db  = getDB();

function rows(PDO $db, string $sql, array $params): array {
    $st = $db->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

/* Reservations shown on the dashboard:
   - today: every live status
   - later: ALL pending requests (so a new booking always appears) and
            accepted ones for the next 14 days */
$reservations = rows($db,
    "SELECT r.ref_code, r.date, r.start_hour, r.end_hour, r.guests, r.seating, r.status,
            (r.date = ?) AS is_today,
            CONCAT(u.first_name, ' ', u.last_name) AS guest_name
       FROM reservations r
       LEFT JOIN users u ON u.id = r.user_id
      WHERE r.restaurant_id = ?
        AND (
              (r.date = ? AND r.status IN ('pending', 'upcoming', 'past'))
           OR (r.date > ? AND r.status = 'pending')
           OR (r.date > ? AND r.date <= DATE_ADD(?, INTERVAL 14 DAY) AND r.status = 'upcoming')
        )
      ORDER BY r.date, r.start_hour",
    [$today, $rid, $today, $today, $today, $today]);

foreach ($reservations as &$r) { $r['is_today'] = (bool)$r['is_today']; }
unset($r);

/* Tables. guest_name needs migration.sql; if the column isn't there yet,
   fall back so the dashboard still loads. */
try {
    $tables = rows($db,
        'SELECT table_number, seats, status, guest_name FROM tables WHERE restaurant_id = ? ORDER BY table_number',
        [$rid]);
} catch (Throwable $e) {
    error_log('[savoure dashboard] tables.guest_name missing: ' . $e->getMessage());
    $tables = rows($db,
        'SELECT table_number, seats, status FROM tables WHERE restaurant_id = ? ORDER BY table_number',
        [$rid]);
}

$requests = rows($db,
    "SELECT COUNT(*) AS n FROM reservations
      WHERE restaurant_id = ? AND status = 'pending' AND date >= ?",
    [$rid, $today]);

/* Special requests: if the `requests` table doesn't exist yet, show 0
   instead of crashing the whole dashboard. */
$specialCount = 0;
try {
    $special = rows($db,
        "SELECT COUNT(*) AS n FROM requests q
           JOIN reservations r ON r.id = q.reservation_id
          WHERE r.restaurant_id = ? AND q.status = 'pending'
            AND r.date >= ? AND r.status IN ('pending', 'upcoming')",
        [$rid, $today]);
    $specialCount = (int)$special[0]['n'];
} catch (Throwable $e) {
    error_log('[savoure dashboard] requests query failed: ' . $e->getMessage());
}

$pending = rows($db,
    "SELECT COUNT(*) AS n FROM orders WHERE restaurant_id = ? AND status = 'pending'",
    [$rid]);

json_out([
    'restaurant'   => $restaurant['name'],
    'reservations' => $reservations,
    'tables'       => $tables,
    'counts'       => [
        'orders'       => (int)$pending[0]['n'],
        'reservations' => (int)$requests[0]['n'],
        'requests'     => $specialCount,
    ],
]);
