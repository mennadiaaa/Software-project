<?php
function require_role(string $role): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // never let the browser cache protected pages
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');

    $loginUrl = '../auth/login.php';   // adjust if your login page is elsewhere

    if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== $role) {
        header('Location: ' . $loginUrl);
        exit;
    }
}