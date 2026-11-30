<?php
/**
 * Auth middleware — include this at the top of any protected PHP page.
 *
 * Usage:
 *   require_once '/path/to/Backend/middleware/auth_check.php';
 *   auth_require('admin');   // only admins
 *   auth_require('staff');   // only staff
 *   auth_require('customer');// only customers
 *   // or just include without calling auth_require() to require any logged-in user
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Redirect to login if no session, then optionally enforce a specific role.
 *
 * @param string|null $required_role  'admin' | 'staff' | 'customer' | null (any role)
 */
function auth_require(?string $required_role = null): void
{
    $login_url = '/Frontend/auth/login.php';

    // Not logged in at all
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . $login_url);
        die();
    }

    // Wrong role
    if ($required_role !== null && ($_SESSION['role'] ?? '') !== $required_role) {
        // Redirect to their own dashboard instead of login
        $role = $_SESSION['role'] ?? '';
        switch ($role) {
            case 'admin':
                header('Location: /Frontend/admin/dashboard.php');
                break;
            case 'staff':
                header('Location: /Frontend/staff/dashboard.php');
                break;
            default:
                header('Location: /Frontend/customer/dashboard.php');
        }
        die();
    }
}

// Automatically protect the page — redirect if not logged in
auth_require();
