<?php
// POST {id, reply?} -> answer one of this restaurant's requests
require_once __DIR__ . '/../orders/common.php';
require_method('POST');
$restaurant = staff_restaurant();

$in    = read_json_body();
$id    = (int)($in['id'] ?? 0);
$reply = trim((string)($in['reply'] ?? ''));
if (!$id) json_error('Missing request id');
if (mb_strlen($reply) > 1000) json_error('Replies are limited to 1000 characters');
if ($reply === '') $reply = 'Request acknowledged.';

$st = getDB()->prepare(
    "UPDATE requests q JOIN reservations r ON r.id = q.reservation_id
        SET q.status = 'answered', q.reply = ?, q.replied_by = ?, q.answered_at = NOW()
      WHERE q.id = ? AND r.restaurant_id = ? AND q.status = 'pending'"
);
$st->execute([$reply, session_user_id(), $id, $restaurant['id']]);

if ($st->rowCount() === 0) json_error('Request not found or already answered', 409);
json_out(['success' => true]);