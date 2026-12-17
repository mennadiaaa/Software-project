<?php

const LOYALTY_POINTS_PER_EGP_SPENT   = 1;     // earn rate
const LOYALTY_POINTS_PER_EGP_CREDIT  = 100;   // redeem rate

function loyalty_points_for_amount(float $amountPaid): int {
    return max(0, (int)floor($amountPaid * LOYALTY_POINTS_PER_EGP_SPENT));
}

function loyalty_credit_for_points(int $points): int {
    return intdiv(max(0, $points), LOYALTY_POINTS_PER_EGP_CREDIT);
}

/**
 * @return array{credit:int, points:int}
 */
function loyalty_redemption(int $balance, float $subtotal): array {
    $credit = min(loyalty_credit_for_points($balance), (int)floor($subtotal));
    $credit = max(0, $credit);
    return ['credit' => $credit, 'points' => $credit * LOYALTY_POINTS_PER_EGP_CREDIT];
}

function loyalty_log(PDO $pdo, int $userId, ?int $orderId, string $type, int $points): void {
    $pdo->prepare('INSERT INTO loyalty_transactions (user_id, order_id, type, points) VALUES (?, ?, ?, ?)')
        ->execute([$userId, $orderId, $type, $points]);
}

function loyalty_balance(PDO $pdo, int $userId, bool $lock = false): int {
    $st = $pdo->prepare('SELECT loyalty_points FROM users WHERE id = ?' . ($lock ? ' FOR UPDATE' : ''));
    $st->execute([$userId]);
    return (int)$st->fetchColumn();
}

function loyalty_settle_order(PDO $pdo, int $orderId, string $finalStatus): void {
    if (!in_array($finalStatus, ['served', 'declined'], true)) return;

    $st = $pdo->prepare('SELECT user_id, total, points_redeemed FROM orders WHERE id = ? FOR UPDATE');
    $st->execute([$orderId]);
    $order = $st->fetch();
    if (!$order || empty($order['user_id'])) return;            // guest order: nothing to settle

    $claim = $pdo->prepare('UPDATE orders SET points_settled = 1 WHERE id = ? AND points_settled = 0');
    $claim->execute([$orderId]);
    if ($claim->rowCount() === 0) return;                       // already settled

    $userId = (int)$order['user_id'];
    $points = $finalStatus === 'served'
        ? loyalty_points_for_amount((float)$order['total'])
        : (int)$order['points_redeemed'];
    if ($points <= 0) return;

    $pdo->prepare('UPDATE users SET loyalty_points = loyalty_points + ? WHERE id = ?')->execute([$points, $userId]);
    loyalty_log($pdo, $userId, $orderId, $finalStatus === 'served' ? 'earn' : 'refund', $points);
}
