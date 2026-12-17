<?php
require_once __DIR__ . '/../api_helpers.php';
require_once __DIR__ . '/loyalty.php';
require_method('GET');

$uid = session_user_id();
if ($uid === null) json_error('Not logged in', 401);

$pdo     = getDB();
$balance = loyalty_balance($pdo, $uid);

$history = [];
if (!empty($_GET['history'])) {
    $st = $pdo->prepare(
        'SELECT order_id, type, points, created_at FROM loyalty_transactions
          WHERE user_id = ? ORDER BY id DESC LIMIT 10'
    );
    $st->execute([$uid]);
    $history = $st->fetchAll();
}

json_out([
    'success'         => true,
    'points'          => $balance,
    'credit_egp'      => loyalty_credit_for_points($balance),
    'points_per_egp'  => LOYALTY_POINTS_PER_EGP_SPENT,
    'points_per_credit_egp' => LOYALTY_POINTS_PER_EGP_CREDIT,
    'history'         => $history,
]);
