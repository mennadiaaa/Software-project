<?php
require_once __DIR__ . '/../api_helpers.php';
require_method('POST');
require_admin();

$in = read_json_body();

$restaurantId = isset($in['restaurant_id']) ? (int)$in['restaurant_id'] : 0;
$name         = trim((string)($in['name'] ?? ''));
$icon         = trim((string)($in['icon'] ?? ''));

if ($restaurantId <= 0)        json_error('Missing restaurant_id', 400);
if ($name === '')              json_error('Section name is required', 400);
if (mb_strlen($name) > 255)    json_error('Section name is too long', 400);
if (mb_strlen($icon) > 100)    json_error('Icon is too long', 400);

$db = getDB();

$chk = $db->prepare('SELECT id FROM restaurants WHERE id = ? LIMIT 1');
$chk->execute([$restaurantId]);
if (!$chk->fetch()) json_error('Restaurant not found', 404);

$max = $db->prepare('SELECT COALESCE(MAX(sort_order), 0) FROM menu_sections WHERE restaurant_id = ?');
$max->execute([$restaurantId]);
$nextOrder = (int)$max->fetchColumn() + 1;

$ins = $db->prepare(
    'INSERT INTO menu_sections (restaurant_id, name, icon, sort_order) VALUES (?, ?, ?, ?)'
);
$ins->execute([$restaurantId, $name, $icon ?: null, $nextOrder]);

json_out(['success' => true, 'id' => (int)$db->lastInsertId()], 201);