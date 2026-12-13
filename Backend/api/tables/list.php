<?php
// GET -> every table of the logged-in staff member's restaurant
require_once __DIR__ . '/../orders/common.php';   // staff_restaurant(), getDB(), json_out(), require_method()
require_method('GET');

$restaurant = staff_restaurant();
$db = getDB();

$st = $db->prepare(
    'SELECT table_number, seats, status, guest_name, note
       FROM tables
      WHERE restaurant_id = ?
      ORDER BY table_number'
);
$st->execute([$restaurant['id']]);

$tables = array_map(fn($t) => [
    'table_number' => (int)$t['table_number'],
    'seats'        => (int)$t['seats'],
    'status'       => $t['status'],
    'guest_name'   => $t['guest_name'],
    'note'         => $t['note'],
], $st->fetchAll());

json_out(['restaurant' => $restaurant['name'], 'tables' => $tables]);