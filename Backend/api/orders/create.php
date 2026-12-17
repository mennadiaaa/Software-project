<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

session_start();
require_once '../../db/connection.php';
$pdo = getDB();

$input = json_decode(file_get_contents('php://input'), true);
$restaurantId   = !empty($input['restaurant_id']) ? (int)$input['restaurant_id'] : null;
$restaurantName = trim($input['restaurant_name'] ?? '');

if (!$restaurantId && $restaurantName !== '') {
    $rStmt = $pdo->prepare('SELECT id FROM restaurants WHERE name = ? LIMIT 1');
    $rStmt->execute([$restaurantName]);
    $rRow = $rStmt->fetch();
    $restaurantId = $rRow ? (int)$rRow['id'] : null;
}

$items      = $input['items'] ?? [];
$type       = in_array($input['type'] ?? '', ['dine-in', 'pickup'], true) ? $input['type'] : 'pickup';
$tableId    = !empty($input['table_id']) ? (int)$input['table_id'] : null;
$userId     = $_SESSION['user_id'] ?? ($input['user_id'] ?? null);
$pickupTime = $input['pickup_time'] ?? null;

if (!$restaurantId || !is_array($items) || count($items) === 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Restaurant and items are required']);
    exit;
}

/*
 * Prices and names come from the menu, never from the browser.
 * Items are found by menu_item_id, or by name if no numeric id was sent.
 * Must be is_available = 1 AND belong to this restaurant.
 * If stock_qty is set (not NULL), it must be >= requested qty,
 * and we decrement stock_qty inside the same transaction.
 *
 * FOR UPDATE locks the row at read time so concurrent orders can't
 * both see the same stock value and over-decrement.
 */
$menuSql = 'SELECT mi.id, mi.name, mi.price, mi.stock_qty
              FROM menu_items mi
              JOIN menu_sections ms ON ms.id = mi.section_id
             WHERE ms.restaurant_id = ? AND mi.is_available = 1 AND ';
$byId   = $pdo->prepare($menuSql . 'mi.id = ? FOR UPDATE');
$byName = $pdo->prepare($menuSql . 'mi.name = ? LIMIT 1 FOR UPDATE');

/* Two-pass: first validate all items against the DB (no writes yet).
   Then, once we know every item is valid, decrement stock and create the order.
   This avoids decrementing item 1 then failing on item 2. */
$resolved = [];   // [menu_item_id, name, price, qty, stock_qty_before]
$total = 0;

foreach ($items as $item) {
    $menuItemId = $item['menu_item_id'] ?? null;
    if (is_numeric($menuItemId) && (int)$menuItemId > 0) {
        $byId->execute([$restaurantId, (int)$menuItemId]);
        $menuItem = $byId->fetch();
    } else {
        $byName->execute([$restaurantId, trim((string)($item['name'] ?? ''))]);
        $menuItem = $byName->fetch();
    }
    $qty = filter_var($item['qty'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 50]]);

    if (!$menuItem || $qty === false) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'An item is unavailable or has an invalid quantity']);
        exit;
    }

    // Stock check — only if this item tracks stock (stock_qty IS NOT NULL)
    $stockBefore = $menuItem['stock_qty'] === null ? null : (int)$menuItem['stock_qty'];
    if ($stockBefore !== null && $qty > $stockBefore) {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'error'   => $stockBefore === 0
                ? $menuItem['name'] . ' is sold out'
                : $menuItem['name'] . ' only has ' . $stockBefore . ' left',
        ]);
        exit;
    }

    $resolved[] = [
        'id'           => (int)$menuItem['id'],
        'name'         => $menuItem['name'],
        'price'        => (float)$menuItem['price'],
        'qty'          => $qty,
        'stock_before' => $stockBefore,
    ];
    $total += (float)$menuItem['price'] * $qty;
}

try {
    $pdo->beginTransaction();

    // Decrement stock for tracked items (the FOR UPDATE lock above holds until commit)
    $dec = $pdo->prepare('UPDATE menu_items SET stock_qty = stock_qty - ? WHERE id = ? AND stock_qty IS NOT NULL');
    foreach ($resolved as $r) {
        if ($r['stock_before'] !== null) {
            $dec->execute([$r['qty'], $r['id']]);
        }
    }

    $stmt = $pdo->prepare(
        "INSERT INTO orders (restaurant_id, table_id, user_id, type, status, total, pickup_time)
         VALUES (?, ?, ?, ?, 'pending', ?, ?)"
    );
    $stmt->execute([$restaurantId, $tableId, $userId, $type, $total, $pickupTime]);
    $orderId = (int)$pdo->lastInsertId();

    $itemStmt = $pdo->prepare(
        'INSERT INTO order_items (order_id, menu_item_id, name, price, qty) VALUES (?, ?, ?, ?, ?)'
    );
    foreach ($resolved as $r) {
        $itemStmt->execute([$orderId, $r['id'], $r['name'], $r['price'], $r['qty']]);
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'order_id' => $orderId, 'total' => $total]);
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Could not create order']);
}