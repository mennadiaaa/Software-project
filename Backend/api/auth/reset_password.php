<?php
require_once __DIR__ . '/../api_helpers.php';

require_method('POST');

$in       = read_json_body();
$token    = (string)($in['token'] ?? '');
$password = (string)($in['password'] ?? '');

if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
    json_error('This reset link is invalid or has expired.');
}

// same rules as Frontend/js/passwordRules.js
if (strlen($password) < 8
    || !preg_match('/[A-Z]/', $password)
    || !preg_match('/[a-z]/', $password)
    || !preg_match('/[0-9]/', $password)
    || !preg_match('/[^A-Za-z0-9]/', $password)) {
    json_error('Password needs at least 8 characters, with an uppercase letter, a lowercase letter, a number and a special character.');
}

try {
    $pdo = getDB();
    $pdo->beginTransaction();

    $st = $pdo->prepare(
        'SELECT user_id FROM password_resets
         WHERE token_hash = ? AND expires_at > NOW() LIMIT 1 FOR UPDATE'
    );
    $st->execute([hash('sha256', $token)]);
    $row = $st->fetch();

    if (!$row) {
        $pdo->rollBack();
        json_error('This reset link is invalid or has expired.');
    }

    // hash_password() is the helper in api_helpers.php, so login keeps working
    $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
        ->execute([hash_password($password), $row['user_id']]);

    // the link is single-use
    $pdo->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([$row['user_id']]);

    $pdo->commit();
    json_out(['success' => true, 'message' => 'Password updated. You can now log in.']);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    json_error('Server error. Please try again.', 500);
}