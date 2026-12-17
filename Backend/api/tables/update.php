<?php
require_once __DIR__ . '/../orders/common.php';
require_method('POST');

$restaurant = staff_restaurant();
$in = read_json_body();

$number = (int)($in['table_number'] ?? 0);
$status = (string)($in['status'] ?? '');
$guest  = trim((string)($in['guest_name'] ?? ''));
$note   = trim((string)($in['note'] ?? ''));

if ($number <= 0)                                                json_error('Invalid table.');
if (!in_array($status, ['free', 'reserved', 'occupied'], true))  json_error('Invalid status.');
if (mb_strlen($guest) > 100 || mb_strlen($note) > 255)           json_error('Guest name or note is too long.');

if ($status === 'free') { $guest = ''; $note = ''; }

$db = getDB();

$find = $db->prepare('SELECT id FROM tables WHERE restaurant_id = ? AND table_number = ?');
$find->execute([$restaurant['id'], $number]);
$id = $find->fetchColumn();
if (!$id) json_error('Table not found.', 404);

$db->prepare('UPDATE tables SET status = ?, guest_name = ?, note = ? WHERE id = ?')
   ->execute([$status, $guest === '' ? null : $guest, $note === '' ? null : $note, $id]);

json_out([
    'success' => true,
    'table'   => [
        'table_number' => $number,
        'status'       => $status,
        'guest_name'   => $guest === '' ? null : $guest,
        'note'         => $note === '' ? null : $note,
    ],
]);