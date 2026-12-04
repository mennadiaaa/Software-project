<?php
/**
 * GET /Software-project/Backend/api/admin/analytics.php
 * Admin-only. Reads users, restaurants and orders tables.
 * Everything below counts only orders from the `orders` table
 * created in the last 30 days (today + previous 29 days).
 */
date_default_timezone_set('Africa/Cairo');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

session_start();
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/../../db/connection.php';

try {
    $pdo = getDB();

    $days    = 30;
    $startTs = date('Y-m-d', strtotime('-' . ($days - 1) . ' days')) . ' 00:00:00';

    /* ---------- Users by role (users table) ---------- */
    $userCounts = ['admin' => 0, 'staff' => 0, 'customer' => 0];
    foreach ($pdo->query("SELECT role, COUNT(*) AS cnt FROM users GROUP BY role") as $row) {
        $userCounts[$row['role']] = (int)$row['cnt'];
    }
    $totalUsers = array_sum($userCounts);

    /* ---------- Card totals (orders from the last 30 days) ---------- */
    $stmt = $pdo->prepare("SELECT COUNT(*) AS orders, COALESCE(SUM(total), 0) AS revenue FROM orders WHERE created_at >= :start");
    $stmt->execute([':start' => $startTs]);
    $t = $stmt->fetch();
    $totalOrders  = (int)$t['orders'];
    $totalRevenue = round((float)$t['revenue'], 2);

    /* ---------- Revenue per restaurant (last 30 days) ---------- */
    $stmt = $pdo->prepare(
        "SELECT r.id, r.name, COALESCE(SUM(o.total), 0) AS revenue
         FROM restaurants r
         LEFT JOIN orders o ON o.restaurant_id = r.id AND o.created_at >= :start
         GROUP BY r.id, r.name
         ORDER BY r.id ASC"
    );
    $stmt->execute([':start' => $startTs]);
    $restRows = $stmt->fetchAll();

    $restaurantNames = [];
    $revenueData     = [];
    foreach ($restRows as $row) {
        $restaurantNames[] = $row['name'];
        $revenueData[]     = round((float)$row['revenue'], 2);
    }

    /* ---------- Orders per day (last 30 days) ---------- */
    $stmt = $pdo->prepare(
        "SELECT DATE(created_at) AS day, COUNT(*) AS cnt
         FROM orders
         WHERE created_at >= :start
         GROUP BY DATE(created_at)"
    );
    $stmt->execute([':start' => $startTs]);

    $dailyMap = [];
    foreach ($stmt->fetchAll() as $r) {
        $dailyMap[$r['day']] = (int)$r['cnt'];
    }

    $labels       = [];
    $orders30Days = [];
    for ($i = $days - 1; $i >= 0; $i--) {
        $ts             = strtotime("-{$i} days");
        $labels[]       = date('M j', $ts);
        $orders30Days[] = $dailyMap[date('Y-m-d', $ts)] ?? 0;
    }

    echo json_encode([
        'totals' => [
            'users'   => $totalUsers,
            'orders'  => $totalOrders,
            'revenue' => $totalRevenue,
        ],
        'user_counts'      => $userCounts,
        'restaurant_names' => $restaurantNames,
        'revenue_data'     => $revenueData,
        'labels'           => $labels,
        'orders_30days'    => $orders30Days,
    ]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to load analytics']);
}