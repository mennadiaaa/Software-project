<?php


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 *
 * @param string|null $required_role  'admin' | 'staff' | 'customer' | null (any role)
 */
function auth_require(?string $required_role = null): void
{
    $login_url = '/Frontend/auth/login.php';

    if (empty($_SESSION['user_id'])) {
        header('Location: ' . $login_url);
        die();
    }

    if ($required_role !== null && ($_SESSION['role'] ?? '') !== $required_role) {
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

auth_require();
