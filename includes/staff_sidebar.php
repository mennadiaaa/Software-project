<?php
require_once __DIR__ . '/staff_context.php';
$page = basename($_SERVER['PHP_SELF']);
?>

<style>
.sidebar nav { min-height: 0; overflow-y: auto; }
.sidebar .nav-badge { margin-left: auto; }
</style>

<script>
    window.SAVOURE_STAFF_RESTAURANT = <?= json_encode($assigned_restaurant) ?>;
    try { localStorage.setItem('savoure_active_restaurant', <?= json_encode($assigned_restaurant) ?>); } catch(e){}
</script>

<aside class="sidebar">
    <div class="brand">
        <div class="brand-mark">⚜</div>
        <div>
            <div class="brand-name">Savouré</div>
            <div class="restaurant-name"><?= htmlspecialchars($current_staff['restaurant']) ?></div>
            <div class="brand-sub">Staff Portal</div>
        </div>
    </div>

    <nav>
        <div class="nav-label">Menu</div>

        <a href="dashboard.php<?= $staff_param ?>" class="nav-link <?= $page === 'dashboard.php' ? 'active' : '' ?>">
            <span class="icon"><i class="fa-solid fa-gauge-high"></i></span>
            Dashboard
        </a>
        <a href="menu.php<?= $staff_param ?>" class="nav-link <?= $page === 'menu.php' ? 'active' : '' ?>">
    <span class="icon"><i class="fa-solid fa-book-open"></i></span>
    Menu
</a>
        <a href="tables.php<?= $staff_param ?>" class="nav-link <?= $page === 'tables.php' ? 'active' : '' ?>">
            <span class="icon"><i class="fa-solid fa-table-cells-large"></i></span>
            Manage Tables
        </a>
        <a href="orders.php<?= $staff_param ?>" class="nav-link <?= $page === 'orders.php' ? 'active' : '' ?>">
            <span class="icon"><i class="fa-solid fa-utensils"></i></span>
            Orders
            <span class="nav-badge" id="orders-badge" style="display:none;">0</span>
        </a>
        <a href="requests.php<?= $staff_param ?>" class="nav-link <?= $page === 'requests.php' ? 'active' : '' ?>">
            <span class="icon"><i class="fa-solid fa-comment-dots"></i></span>
            Requests
            <span class="nav-badge" id="req-badge" style="display:none;">0</span>
        </a>
        <a href="reservations.php<?= $staff_param ?>" class="nav-link <?= $page === 'reservations.php' ? 'active' : '' ?>">
            <span class="icon"><i class="fa-solid fa-calendar-check"></i></span>
            Reservations
            <span class="nav-badge" id="res-badge" style="display:none;">0</span>
        </a>
    </nav>

    <div class="sidebar-foot">
        <a href="profile.php<?= $staff_param ?>"
           class="staff-chip"
           title="View my profile"
           style="text-decoration:none;display:flex;align-items:center;gap:10px;border-radius:12px;cursor:pointer;transition:background .2s;"
           onmouseover="this.style.background='rgba(201,169,110,.08)'"
           onmouseout="this.style.background=''">
            <div class="avatar"><?= htmlspecialchars($current_staff['avatar']) ?></div>
            <div>
                <span class="staff-name"><?= htmlspecialchars($current_staff['name']) ?></span>
                <span class="staff-role"><?= htmlspecialchars($current_staff['role']) ?></span>
                <span class="staff-branch"><i class="fa-solid fa-utensils"></i> <?= htmlspecialchars($assigned_restaurant) ?></span>
            </div>
        </a>
        <a href="../auth/logout.php" class="logout-btn"
           onclick="if (confirm('Log out?')) { localStorage.removeItem('savoure_current_user'); return true; } return false;">
            <i class="fa-solid fa-right-from-bracket"></i> Logout
        </a>
    </div>
</aside>

<script>
(function () {
    const URL = '/Software-project/Backend/api/staff/dashboard.php';

    function setBadge(id, n) {
        const el = document.getElementById(id);
        if (!el) return;
        el.textContent = n;
        el.style.display = n > 0 ? '' : 'none';
    }

    async function refresh() {
        try {
            const res = await fetch(URL, { credentials: 'same-origin', cache: 'no-store' });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();
            setBadge('orders-badge', data.counts.orders);
            setBadge('req-badge', data.counts.requests);
            setBadge('res-badge', data.counts.reservations);
            document.querySelectorAll('.sidebar .restaurant-name').forEach(el => el.textContent = data.restaurant);
            document.dispatchEvent(new CustomEvent('savoure:data', { detail: data }));
        } catch (e) {
            console.error('Could not load staff data:', e);
        }
    }

    window.SavoureLive = { refresh: refresh };
    document.addEventListener('DOMContentLoaded', refresh);
    setInterval(refresh, 5000);
})();
</script>