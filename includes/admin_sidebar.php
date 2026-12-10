<?php 
require_once __DIR__ . '/session_user.php';

$loggedInUser = savoure_get_logged_in_user();
$admin_id = $loggedInUser ? (string)$loggedInUser['id'] : 'admin';
$current_admin = [
    'id'     => $admin_id,
    'name'   => $loggedInUser ? $loggedInUser['name'] : ($_SESSION['name'] ?? 'Admin'),
    'role'   => 'Administrator',
    'avatar' => $loggedInUser ? $loggedInUser['avatar'] : 'A',
    'email'  => $loggedInUser['email'] ?? '',
];
$page = basename($_SERVER['PHP_SELF']); 
$admin_param = '';
?>
<aside class="sidebar">
    <div class="brand">
        <div class="brand-mark">⚜</div>
        <div>
            <div class="brand-name">Savouré</div>
            <div class="brand-sub">Admin Portal</div>
        </div>
    </div>

    <nav>
        <div class="nav-label">System Control</div>

        <a href="dashboard.php<?= $admin_param ?>" class="nav-link <?= $page === 'dashboard.php' ? 'active' : '' ?>">
            <span class="icon"><i class="fa-solid fa-chart-line"></i></span>
            Dashboard
        </a>

        <a href="user_management.php<?= $admin_param ?>" class="nav-link <?= $page === 'user_management.php' ? 'active' : '' ?>">
            <span class="icon"><i class="fa-solid fa-users-gear"></i></span>
            User Management
        </a>

        <a href="restaurant_management.php<?= $admin_param ?>" class="nav-link <?= $page === 'restaurant_management.php' ? 'active' : '' ?>">
            <span class="icon"><i class="fa-solid fa-store"></i></span>
            Restaurant Management
        </a>
        <a href="menu_management.php<?= $admin_param ?>" class="nav-link <?= $page === 'menu_management.php' ? 'active' : '' ?>">
        <span class="icon"><i class="fa-solid fa-book-open"></i></span>
         Menu Management
         </a>

        <a href="analytics.php<?= $admin_param ?>" class="nav-link <?= $page === 'analytics.php' ? 'active' : '' ?>">
            <span class="icon"><i class="fa-solid fa-chart-pie"></i></span>
            Analytics
        </a>
    </nav>

    <div class="sidebar-foot">
        <a href="profile.php<?= $admin_param ?>"
           class="staff-chip admin-chip"
           title="View my profile"
           style="text-decoration:none;display:flex;align-items:center;gap:10px;border-radius:12px;cursor:pointer;transition:background .2s;"
           onmouseover="this.style.background='rgba(201,169,110,.08)'"
           onmouseout="this.style.background=''">
            <div class="avatar"><?= htmlspecialchars($current_admin['avatar']) ?></div>
            <div>
                <span class="staff-name"><?= htmlspecialchars($current_admin['name']) ?></span>
                <span class="staff-role"><?= htmlspecialchars($current_admin['role']) ?></span>
                <span class="staff-branch"><i class="fa-solid fa-shield-halved"></i> <?= htmlspecialchars($current_admin['email']) ?></span>
            </div>
        </a>

        <a href="../auth/logout.php" class="logout-btn"
           onclick="if (confirm('Log out from Admin Portal?')) { localStorage.removeItem('savoure_current_user'); return true; } return false;">
            <i class="fa-solid fa-right-from-bracket"></i> Logout
        </a>
    </div>
</aside>

<script>
function switchAdminAccount(id, ev) {
    if (ev) ev.preventDefault();
    document.cookie = "admin_account=" + encodeURIComponent(id) + ";path=/;max-age=31536000";
    try { 
        localStorage.setItem('admin_account', id); 
    } catch(e) {}
    const url = new URL(window.location.href);
    url.searchParams.set('admin', id);
    window.location.href = url.toString();
}
</script>