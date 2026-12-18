<?php
require_once __DIR__ . '/../../includes/auth_guard.php';
require_role('customer');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order History · Savouré</title>
    <link rel="stylesheet" href="../styles/customer.css">
    <link rel="stylesheet" href="../styles/Mybookings.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .badge.badge-pending   { background: #fff4d6; color: #8a6100; }
        .badge.badge-preparing { background: #eef2ff; color: #3730a3; }
        .badge.badge-ready     { background: #e0f2fe; color: #0369a1; }
        .ord-items { margin-top: 12px; padding-top: 10px; border-top: 1px solid var(--cream); display: flex; flex-direction: column; gap: 4px; }
        .ord-item  { display: flex; justify-content: space-between; font-size: .84rem; gap: 12px; }
        .ord-item-qty { font-weight: 700; color: var(--navy); min-width: 26px; }
        .ord-item-name { flex: 1; color: var(--charcoal); }
        .ord-item-price { font-weight: 600; color: var(--navy); white-space: nowrap; }
        .ord-credit { margin-top: 8px; font-size: .78rem; color: #2d7a5f; font-weight: 600; }
        .ord-total-val { font-family: var(--serif); font-size: 1.2rem; font-weight: 700; color: var(--navy); }
    </style>
</head>
<body>

<div class="shell">
    <?php include '../../includes/custRest_sidebar.php'; ?>

    <div class="main">
        <?php include '../../includes/headerCustomer.php'; ?>

        <main class="content">
            <div class="section-head">
                <div>
                    <span class="section-eye">Orders</span>
                    <h2 class="section-title">Order History</h2>
                </div>
                <a href="allRestaurants.php" class="btn btn-gold"><i class="fa-solid fa-utensils"></i> Browse menus</a>
            </div>

            <div class="stats bk-stats" id="ord-stats"></div>

            <div class="filters" id="ord-filters">
                <button type="button" class="filter-btn active" data-filter="all">All</button>
                <button type="button" class="filter-btn" data-filter="active">In Progress</button>
                <button type="button" class="filter-btn" data-filter="served">Completed</button>
                <button type="button" class="filter-btn" data-filter="declined">Declined</button>
            </div>

            <div class="bk-list" id="ord-list"></div>
        </main>
    </div>
</div>

<div class="toast-zone" id="toast-zone"></div>
<script src="../js/customerOrders.js"></script>
</body>
</html>
