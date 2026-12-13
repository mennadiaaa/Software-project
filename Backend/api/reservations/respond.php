<?php
/* POST {ref_code, action: "accept" | "decline"}  - staff only */
require_once __DIR__ . '/../api_helpers.php';
require_once __DIR__ . '/../../mail/mailer.php';
require_method('POST');

if (session_user_id() === null || session_role() !== 'staff') json_error('Forbidden', 403);

$in     = read_json_body();
$ref    = trim((string)($in['ref_code'] ?? ''));
$action = (string)($in['action'] ?? '');
if ($ref === '' || !in_array($action, ['accept', 'decline'], true)) json_error('Invalid request.');

$pdo = getDB();
$sa = $pdo->prepare('SELECT restaurant_id FROM staff_assignments WHERE user_id = ? LIMIT 1');
$sa->execute([session_user_id()]);
$a = $sa->fetch();
if (!$a) json_error('No restaurant assigned to this staff member', 404);

$newStatus = $action === 'accept' ? 'upcoming' : 'declined';   // upcoming = accepted

$st = $pdo->prepare("UPDATE reservations SET status = ?
                     WHERE ref_code = ? AND restaurant_id = ? AND status = 'pending'");
$st->execute([$newStatus, $ref, (int)$a['restaurant_id']]);

if ($st->rowCount() === 0) json_error('Request not found or already answered.', 404);
// email 2 (confirmed) or email 3 (declined)
$sent = send_reservation_email($pdo, $ref, $action === 'accept' ? 'confirmed' : 'declined');
json_out(['success' => true, 'status' => $newStatus, 'email_sent' => $sent]);
