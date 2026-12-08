<?php
require_once __DIR__ . '/../api_helpers.php';
require_method('POST');
require_admin();

$in = read_json_body();
$id = isset($in['id']) ? (int)$in['id'] : 0;
if ($id <= 0) json_error('Missing item id', 400);

$db = getDB();

$chk = $db->prepare('SELECT id FROM menu_items WHERE id = ? LIMIT 1');
$chk->execute([$id]);
if (!$chk->fetch()) json_error('Item not found', 404);

$db->prepare('DELETE FROM menu_items WHERE id = ?')->execute([$id]);

json_out(['success' => true]);