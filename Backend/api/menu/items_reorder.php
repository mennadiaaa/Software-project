<?php
require_once __DIR__ . '/../api_helpers.php';
require_method('POST');
require_admin();

$in = read_json_body();

$sectionId = isset($in['section_id']) ? (int)$in['section_id'] : 0;
$ids       = $in['ordered_ids'] ?? null;

if ($sectionId <= 0)          json_error('Missing section_id', 400);
if (!is_array($ids) || !$ids) json_error('ordered_ids must be a non-empty array', 400);

$ids = array_values(array_map('intval', $ids));

$db = getDB();

$place = implode(',', array_fill(0, count($ids), '?'));
$chk = $db->prepare(
    "SELECT id FROM menu_items WHERE section_id = ? AND id IN ($place)"
);
$chk->execute(array_merge([$sectionId], $ids));
$found = array_map('intval', $chk->fetchAll(PDO::FETCH_COLUMN));
if (count($found) !== count($ids)) {
    json_error('One or more items do not belong to this section', 400);
}

$db->beginTransaction();
try {
    $upd = $db->prepare('UPDATE menu_items SET sort_order = ? WHERE id = ?');
    foreach ($ids as $i => $iid) {
        $upd->execute([$i + 1, $iid]);
    }
    $db->commit();
} catch (Throwable $e) {
    $db->rollBack();
    json_error('Could not reorder items', 500);
}

json_out(['success' => true]);