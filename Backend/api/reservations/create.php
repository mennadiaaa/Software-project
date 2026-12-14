<?php
/* POST /api/reservations/create.php
   New bookings are saved as 'pending' until a staff member accepts them. */
require_once __DIR__ . '/../api_helpers.php';
require_once __DIR__ . '/../../mail/mailer.php';

require_method('POST');

$uid = session_user_id();
if ($uid === null) json_error('Please sign in first.', 401);

$in = read_json_body();

$restaurantId = (int)($in['restaurant_id'] ?? 0);
$dateStr      = (string)($in['date'] ?? '');
$start        = (int)($in['start_hour'] ?? -1);
$end          = (int)($in['end_hour'] ?? -1);
$guests       = (int)($in['guests'] ?? 0);
$seating      = $in['seating'] ?? null;
$notes        = trim((string)($in['notes'] ?? ''));

const MIN_GUESTS = 1, MAX_GUESTS = 12, MAX_DAYS_AHEAD = 90;
$SLOTS = [13 => 15, 15 => 17, 17 => 19, 19 => 21, 21 => 23];

date_default_timezone_set('Africa/Cairo');

$date = DateTime::createFromFormat('Y-m-d', $dateStr);
if (!$date || $date->format('Y-m-d') !== $dateStr) json_error('Invalid date.');
$date->setTime(0, 0);
$today = new DateTime('today');
if ($date < $today) json_error('You cannot book a date in the past.');
if ($date > (clone $today)->modify('+' . MAX_DAYS_AHEAD . ' days')) json_error('Reservations open up to ' . MAX_DAYS_AHEAD . ' days ahead.');
if (!isset($SLOTS[$start]) || $SLOTS[$start] !== $end) json_error('Invalid time slot.');
if ($date == $today && $start <= (int)date('G')) json_error('That time slot has already passed.');
if ($guests < MIN_GUESTS || $guests > MAX_GUESTS) json_error('Guests must be between ' . MIN_GUESTS . ' and ' . MAX_GUESTS . '.');
if (mb_strlen($notes) > 300) json_error('Special requests are limited to 300 characters.');

$pdo = getDB();
try {
    $pdo->beginTransaction();

    $s = $pdo->prepare('SELECT id, name, category FROM restaurants WHERE id = ? FOR UPDATE');
    $s->execute([$restaurantId]);
    $rest = $s->fetch();
    if (!$rest) { $pdo->rollBack(); json_error('Restaurant not found.', 404); }

    $needsSeating = ($rest['name'] === 'Mo Bistro' || $rest['category'] === 'Egyptian');
    if ($needsSeating) {
        if (!in_array($seating, ['Indoor', 'Outdoor'], true)) { $pdo->rollBack(); json_error('Please choose indoor or outdoor seating.'); }
    } else {
        $seating = null;
    }

    // pending + accepted ('upcoming') both hold a place
    $s = $pdo->prepare("SELECT COUNT(*) FROM reservations
        WHERE user_id = ? AND date = ? AND status IN ('pending','upcoming') AND start_hour < ? AND end_hour > ?");
    $s->execute([$uid, $dateStr, $end, $start]);
    if ($s->fetchColumn() > 0) { $pdo->rollBack(); json_error('You already have a reservation at this time.', 409); }

    $s = $pdo->prepare('SELECT COALESCE(SUM(seats),0) FROM tables WHERE restaurant_id = ?');
    $s->execute([$restaurantId]);
    $capacity = (int)$s->fetchColumn();

    if ($capacity > 0) {
        $s = $pdo->prepare("SELECT COALESCE(SUM(guests),0) FROM reservations
            WHERE restaurant_id = ? AND date = ? AND status IN ('pending','upcoming') AND start_hour < ? AND end_hour > ?");
        $s->execute([$restaurantId, $dateStr, $end, $start]);
        if ((int)$s->fetchColumn() + $guests > $capacity) {
            $pdo->rollBack();
            json_error('Sorry, this time slot is fully booked. Please choose another.', 409);
        }
    }

    $s = $pdo->prepare("INSERT INTO reservations
        (ref_code, user_id, restaurant_id, date, start_hour, end_hour, guests, seating, notes, status)
        VALUES (?,?,?,?,?,?,?,?,?, 'pending')");
    $s->execute(['TMP' . bin2hex(random_bytes(6)), $uid, $restaurantId, $dateStr, $start, $end,
                 $guests, $seating, $notes !== '' ? $notes : null]);
    $id  = (int)$pdo->lastInsertId();
    $ref = sprintf('RSV-%03d', $id);
    $pdo->prepare('UPDATE reservations SET ref_code = ? WHERE id = ?')->execute([$ref, $id]);

    if ($notes !== '') {   // show the special request to staff
        $pdo->prepare('INSERT INTO requests (reservation_id, message) VALUES (?, ?)')->execute([$id, $notes]);
    }

    $pdo->commit();
    send_reservation_email($pdo, $ref, 'received');   // email 1: request received
    json_out(['success' => true, 'ref_code' => $ref, 'reservation_id' => $id, 'status' => 'pending']);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    json_error('Server error while saving reservation.', 500);
}
