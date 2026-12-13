<?php
// Shared by the order endpoints.
require_once __DIR__ . '/../api_helpers.php';

/* The restaurant the logged-in staff member is assigned to.
   Read from the database each time, so reassignments apply immediately. */
function staff_restaurant(): array {
    if (session_user_id() === null) json_error('Not logged in', 401);
    if (session_role() !== 'staff')  json_error('Staff access required', 403);

    $st = getDB()->prepare(
        'SELECT r.id, r.name FROM staff_assignments sa
           JOIN restaurants r ON r.id = sa.restaurant_id
          WHERE sa.user_id = ?
          ORDER BY sa.id DESC LIMIT 1'
    );
    $st->execute([session_user_id()]);
    $row = $st->fetch();
    if (!$row) json_error('You are not assigned to a restaurant', 403);
    return $row;
}
