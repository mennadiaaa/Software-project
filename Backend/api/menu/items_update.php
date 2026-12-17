<?php
require_once __DIR__ . '/../api_helpers.php';
require_method('POST');
require_admin();

$in = read_json_body();

$id           = isset($in['id'])           ? (int)$in['id']                : 0;
$name         = trim((string)($in['name'] ?? ''));
$description  = trim((string)($in['description'] ?? ''));
$priceRaw     = $in['price'] ?? null;
$isAvailable  = isset($in['is_available']) ? (int)!!$in['is_available'] : 1;

// Only update stock_qty if the key is actually present in the payload.
// This prevents an old frontend from silently wiping stock_qty to NULL.
$stockProvided = array_key_exists('stock_qty', $in);
$stockQty = null;
if ($stockProvided) {
    $stockRaw = $in['stock_qty'];
    if ($stockRaw !== null && $stockRaw !== '' && !is_numeric($stockRaw)) {
        json_error('Stock quantity must be a number', 400);
    }
    $stockQty = ($stockRaw === null || $stockRaw === '') ? null : max(0, (int)$stockRaw);
}

if ($id <= 0)                    json_error('Missing item id', 400);
if ($name === '')                json_error('Item name is required', 400);
if (mb_strlen($name) > 255)      json_error('Item name is too long', 400);
if (!is_numeric($priceRaw))      json_error('Price must be a number', 400);

$price = round((float)$priceRaw, 2);
if ($price <= 0)                 json_error('Price must be greater than 0', 400);
if ($price > 99999999.99)        json_error('Price is too large', 400);

$db = getDB();

$chk = $db->prepare('SELECT id FROM menu_items WHERE id = ? LIMIT 1');
$chk->execute([$id]);
if (!$chk->fetch()) json_error('Item not found', 404);

if ($stockProvided) {
    $upd = $db->prepare(
        'UPDATE menu_items
            SET name = ?, description = ?, price = ?, is_available = ?, stock_qty = ?
          WHERE id = ?'
    );
    $upd->execute([
        $name,
        $description !== '' ? $description : null,
        $price,
        $isAvailable ? 1 : 0,
        $stockQty,
        $id,
    ]);
} else {
    // No stock_qty in payload — preserve whatever value is in the DB
    $upd = $db->prepare(
        'UPDATE menu_items
            SET name = ?, description = ?, price = ?, is_available = ?
          WHERE id = ?'
    );
    $upd->execute([
        $name,
        $description !== '' ? $description : null,
        $price,
        $isAvailable ? 1 : 0,
        $id,
    ]);
}

json_out(['success' => true]);