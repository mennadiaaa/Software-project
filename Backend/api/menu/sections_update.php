<?php
require_once __DIR__ . '/../api_helpers.php';
require_method('POST');
require_admin();

$in = read_json_body();

$id   = isset($in['id'])   ? (int)$in['id']              : 0;
$name = trim((string)($in['name'] ?? ''));
$icon = trim((string)($in['icon'] ?? ''));

if ($id <= 0)                  json_error('Missing section id', 400);
if ($name === '')              json_error('Section name is required', 400);
if (mb_strlen($name) > 255)    json_error('Section name is too long', 400);
if (mb_strlen($icon) > 100)    json_error('Icon is too long', 400);

$db = getDB();

$chk = $db->prepare('SELECT id FROM menu_sections WHERE id = ? LIMIT 1');
$chk->execute([$id]);
if (!$chk->fetch()) json_error('Section not found', 404);

$upd = $db->prepare('UPDATE menu_sections SET name = ?, icon = ? WHERE id = ?');
$upd->execute([$name, $icon ?: null, $id]);

json_out(['success' => true]);