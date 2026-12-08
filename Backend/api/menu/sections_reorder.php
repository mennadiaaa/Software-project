<?php
require_once __DIR__ . '/../api_helpers.php';
require_method('POST');
require_admin();

$in = read_json_body();

$restaurantId = isset($in['restaurant_id']) ? (int)$in['restaurant_id'] : 0;
$ids          = $in['ordered_ids'] ?? null;

if ($restaurantId <= 0)      json_error('Missing restaurant_id', 400);
if (!is_array($ids) || !$ids) json_error('ordered_ids must be a non-empty array', 400);

$ids = array_values(array_map('intval', $ids));

$db = getDB();

// Every id must belong to this restaurant
$place = implode(',', array_fill(0, count($ids), '?'));
$chk = $db->prepare(
    "SELECT id FROM menu_sections WHERE restaurant_id = ? AND id IN ($place)"
);
$chk->execute(array_merge([$restaurantId], $ids));
$found = array_map('intval', $chk->fetchAll(PDO::FETCH_COLUMN));
if (count($found) !== count($ids)) {
    json_error('One or more sections do not belong to this restaurant', 400);
}

$db->beginTransaction();
try {
    $upd = $db->prepare('UPDATE menu_sections SET sort_order = ? WHERE id = ?');
    foreach ($ids as $i => $sid) {
        $upd->execute([$i + 1, $sid]);
    }
    $db->commit();
} catch (Throwable $e) {
    $db->rollBack();
    json_error('Could not reorder sections', 500);
}

json_out(['success' => true]);