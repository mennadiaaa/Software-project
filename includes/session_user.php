<?php
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

require_once __DIR__ . '/../Backend/db/connection.php';

/**
 * Fetch the currently logged-in user from MySQL using $_SESSION['user_id'].
 * Returns null if not logged in or not found.
 */
function savoure_get_logged_in_user(): ?array {
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT id, first_name, last_name, email, role, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        return null;
    }

    $fullName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
    if ($fullName === '') {
        $fullName = $user['email'];
    }

    $user['name']   = $fullName;
    $user['avatar'] = strtoupper(substr($fullName, 0, 1));
    $user['restaurant_id']   = null;
    $user['restaurant_name'] = null;

    if ($user['role'] === 'staff') {
        $rStmt = $pdo->prepare(
            'SELECT sa.restaurant_id, r.name AS restaurant_name
             FROM staff_assignments sa
             JOIN restaurants r ON r.id = sa.restaurant_id
             WHERE sa.user_id = ?
             LIMIT 1'
        );
        $rStmt->execute([$user['id']]);
        $row = $rStmt->fetch();
        if ($row) {
            $user['restaurant_id']   = (int)$row['restaurant_id'];
            $user['restaurant_name'] = $row['restaurant_name'];
        }
    }

    return $user;
}

/**
 * Update the currently logged-in user's name, email, and optionally password in MySQL.
 * Returns array of error strings (empty on success).
 */
function savoure_update_logged_in_profile(int $userId, string $fullName, string $email, string $password = '', string $password2 = ''): array {
    $errors = [];
    if ($fullName === '') $errors[] = 'Name is required.';
    if ($email === '')    $errors[] = 'Email is required.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
    if ($password !== '' && $password !== $password2) $errors[] = 'Passwords do not match.';
    if ($password !== '' && (
        strlen($password) < 8
        || !preg_match('/[A-Z]/', $password)
        || !preg_match('/[a-z]/', $password)
        || !preg_match('/[0-9]/', $password)
        || !preg_match('/[^A-Za-z0-9]/', $password)
    )) {
        $errors[] = 'Password must be at least 8 characters and include an uppercase letter, a lowercase letter, a number, and a special character.';
    }

    if (!empty($errors)) {
        return $errors;
    }

    $pdo = getDB();

    // Check email uniqueness excluding current user
    $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
    $chk->execute([$email, $userId]);
    if ($chk->fetch()) {
        return ['That email address is already in use by another account.'];
    }

    $parts = preg_split('/\s+/', $fullName, 2);
    $firstName = $parts[0] ?? $fullName;
    $lastName  = $parts[1] ?? '';

    if ($password !== '') {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE users SET first_name = ?, last_name = ?, email = ?, password_hash = ? WHERE id = ?');
        $stmt->execute([$firstName, $lastName, $email, $hash, $userId]);
    } else {
        $stmt = $pdo->prepare('UPDATE users SET first_name = ?, last_name = ?, email = ? WHERE id = ?');
        $stmt->execute([$firstName, $lastName, $email, $userId]);
    }

    $_SESSION['name'] = $fullName;
    return [];
}