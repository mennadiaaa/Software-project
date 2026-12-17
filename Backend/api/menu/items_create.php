<?php
require_once __DIR__ . '/../api_helpers.php';
require_method('POST');
require_admin();

$in = read_json_body();

$sectionId    = isset($in['section_id'])   ? (int)$in['section_id']        : 0;
$name         = trim((string)($in['name'] ?? ''));
$description  = trim((string)($in['description'] ?? ''));
$priceRaw     = $in['price'] ?? null;
$isAvailable  = isset($in['is_available']) ? (int)!!$in['is_available'] : 1;
$stockRaw = $in['stock_qty'] ?? null;
if ($stockRaw !== null && $stockRaw !== '' && !is_numeric($stockRaw)) {
    json_error('Stock quantity must be a number', 400);
}
$stockQty = ($stockRaw === null || $stockRaw === '') ? null : max(0, (int)$stockRaw);
if ($sectionId <= 0)             json_error('Missing section_id', 400);
if ($name === '')                json_error('Item name is required', 400);
if (mb_strlen($name) > 255)      json_error('Item name is too long', 400);
if (!is_numeric($priceRaw))      json_error('Price must be a number', 400);

$price = round((float)$priceRaw, 2);
if ($price <= 0)                 json_error('Price must be greater than 0', 400);
if ($price > 99999999.99)        json_error('Price is too large', 400);

$db = getDB();

$chk = $db->prepare('SELECT id FROM menu_sections WHERE id = ? LIMIT 1');
$chk->execute([$sectionId]);
if (!$chk->fetch()) json_error('Section not found', 404);

$max = $db->prepare('SELECT COALESCE(MAX(sort_order), 0) FROM menu_items WHERE section_id = ?');
$max->execute([$sectionId]);
$nextOrder = (int)$max->fetchColumn() + 1;
$ins = $db->prepare(
    'INSERT INTO menu_items (section_id, name, description, price, is_available, stock_qty, sort_order)
     VALUES (?, ?, ?, ?, ?, ?, ?)'
);
$ins->execute([
    $sectionId,
    $name,
    $description !== '' ? $description : null,
    $price,
    $isAvailable ? 1 : 0,
    $stockQty,
    $nextOrder,
]);
json_out(['success' => true, 'id' => (int)$db->lastInsertId()], 201);