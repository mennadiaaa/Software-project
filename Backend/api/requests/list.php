<?php
// GET -> special requests for the staff member's restaurant (reservations from today onward)
require_once __DIR__ . '/../orders/common.php';   // staff_restaurant()
require_method('GET');
$restaurant = staff_restaurant();

$st = getDB()->prepare(
    "SELECT q.id, q.message, q.status, q.reply, q.created_at,
            r.ref_code, r.date, r.start_hour, r.end_hour, r.guests, r.seating,
            r.status AS reservation_status,
            CONCAT(u.first_name, ' ', u.last_name) AS guest_name
       FROM requests q
       JOIN reservations r ON r.id = q.reservation_id
       LEFT JOIN users u ON u.id = r.user_id
      WHERE r.restaurant_id = ? AND r.date >= CURDATE() AND r.status IN ('pending', 'upcoming')
      ORDER BY (q.status = 'answered'), r.date, r.start_hour, q.id"
);
$st->execute([$restaurant['id']]);
json_out(['restaurant' => $restaurant['name'], 'requests' => $st->fetchAll()]);