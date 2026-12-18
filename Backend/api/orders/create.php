<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

session_start();
require_once '../../db/connection.php';
require_once '../loyalty/loyalty.php';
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
$tableNum   = !empty($input['table_number']) ? (int)$input['table_number'] : null;
$userId     = $_SESSION['user_id'] ?? ($input['user_id'] ?? null);
$pickupTime = $type === 'pickup' ? ($input['pickup_time'] ?? null) : null;
$usePoints  = !empty($input['use_points']);

if (!$restaurantId || !is_array($items) || count($items) === 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Restaurant and items are required']);
    exit;
}

if ($type === 'dine-in') {
    if ($tableId) {
        $tStmt = $pdo->prepare('SELECT id FROM tables WHERE id = ? AND restaurant_id = ? LIMIT 1');
        $tStmt->execute([$tableId, $restaurantId]);
        $tableId = $tStmt->fetchColumn() ?: null;
    } elseif ($tableNum) {
        $tStmt = $pdo->prepare('SELECT id FROM tables WHERE restaurant_id = ? AND table_number = ? LIMIT 1');
        $tStmt->execute([$restaurantId, $tableNum]);
        $tableId = $tStmt->fetchColumn() ?: null;
    }
    $tableId = $tableId ? (int)$tableId : null;
} else {
    $tableId = null;
}

/*
 * Dine-in gating: requires an accepted ("upcoming") reservation
 * for this customer at this restaurant today.
 */
if ($type === 'dine-in') {
    if (!$userId) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Please sign in to place a dine-in order.']);
        exit;
    }

    $today = date('Y-m-d');
    $resChk = $pdo->prepare(
        "SELECT id, ref_code
           FROM reservations
          WHERE user_id = ?
            AND restaurant_id = ?
            AND date = ?
            AND status = 'upcoming'
          LIMIT 1"
    );
    $resChk->execute([$userId, $restaurantId, $today]);
    $reservation = $resChk->fetch();

    if (!$reservation) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'error'   => 'You need an accepted reservation at this restaurant for today to place a dine-in order. Please make a reservation first.',
        ]);
        exit;
    }
}

$menuSql = 'SELECT mi.id, mi.name, mi.price, mi.stock_qty
              FROM menu_items mi
              JOIN menu_sections ms ON ms.id = mi.section_id
             WHERE ms.restaurant_id = ? AND mi.is_available = 1 AND ';
$byId   = $pdo->prepare($menuSql . 'mi.id = ? FOR UPDATE');
$byName = $pdo->prepare($menuSql . 'mi.name = ? LIMIT 1 FOR UPDATE');
$resolved = [];   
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

    $dec = $pdo->prepare('UPDATE menu_items SET stock_qty = stock_qty - ? WHERE id = ? AND stock_qty IS NOT NULL');
    foreach ($resolved as $r) {
        if ($r['stock_before'] !== null) {
            $dec->execute([$r['qty'], $r['id']]);
        }
    }

    $subtotal = $total;
    $discount = 0.0;
    $pointsRedeemed = 0;

    if ($usePoints && $userId) {
        $balance = loyalty_balance($pdo, (int)$userId, true);
        $red = loyalty_redemption($balance, $subtotal);
        $discount = (float)$red['credit'];
        $pointsRedeemed = (int)$red['points'];
        $total = max(0.0, $subtotal - $discount);
    }

    $stmt = $pdo->prepare(
        "INSERT INTO orders (restaurant_id, table_id, user_id, type, status, total, subtotal, discount, points_redeemed, pickup_time)
         VALUES (?, ?, ?, ?, 'pending', ?, ?, ?, ?, ?)"
    );
    $stmt->execute([$restaurantId, $tableId, $userId, $type, $total, $subtotal, $discount, $pointsRedeemed, $pickupTime]);
    $orderId = (int)$pdo->lastInsertId();

    if ($pointsRedeemed > 0 && $userId) {
        $pdo->prepare('UPDATE users SET loyalty_points = loyalty_points - ? WHERE id = ?')
            ->execute([$pointsRedeemed, (int)$userId]);
        loyalty_log($pdo, (int)$userId, $orderId, 'redeem', -$pointsRedeemed);
    }

    $itemStmt = $pdo->prepare(
        'INSERT INTO order_items (order_id, menu_item_id, name, price, qty) VALUES (?, ?, ?, ?, ?)'
    );
    foreach ($resolved as $r) {
        $itemStmt->execute([$orderId, $r['id'], $r['name'], $r['price'], $r['qty']]);
    }

    $pdo->commit();
    echo json_encode([
        'success'         => true,
        'order_id'        => $orderId,
        'subtotal'        => $subtotal,
        'discount'        => $discount,
        'points_redeemed' => $pointsRedeemed,
        'total'           => $total,
    ]);
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Could not create order']);
}