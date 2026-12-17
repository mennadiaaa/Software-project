<?php
require_once __DIR__ . '/../api_helpers.php';
require_once __DIR__ . '/../../mail/mailer.php';

require_method('POST');

$in    = read_json_body();
$email = strtolower(trim((string)($in['email'] ?? '')));

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_error('Please enter a valid email address.');
}

// Same answer whether or not the email exists, so nobody can probe which emails have accounts
$generic = ['success' => true, 'message' => 'If that email is registered, a reset link has been sent.'];

try {
    $pdo = getDB();

    $st = $pdo->prepare('SELECT id, first_name, last_name FROM users WHERE email = ? LIMIT 1');
    $st->execute([$email]);
    $user = $st->fetch();
    if (!$user) json_out($generic);

    // only one active reset link per user
    $pdo->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([$user['id']]);

    $token = bin2hex(random_bytes(32));
    $pdo->prepare(
        'INSERT INTO password_resets (user_id, token_hash, expires_at)
         VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))'
    )->execute([$user['id'], hash('sha256', $token)]);

    // change this base URL if the project is ever hosted somewhere else
    $link = 'http://localhost/Software-project/Frontend/auth/reset_password.php?token=' . $token;

    if (MAIL_ENABLED) {
        $btn = '<p style="text-align:center;margin:0;"><a href="' . htmlspecialchars($link) . '" ' .
               'style="display:inline-block;background:#1b2a4a;color:#ffffff;text-decoration:none;font-weight:bold;font-size:14px;padding:13px 26px;border-radius:8px;">' .
               'Reset my password</a></p>';
        $rows = mail_row('Account', $email) . mail_row('Link valid for', '30 minutes');
        $html = mail_layout(
            'Password reset', '#a8843e',
            'Reset your password',
            'Hi ' . htmlspecialchars($user['first_name']) . ', we received a request to reset your Savouré password. ' .
            'The link can be used once. If you did not ask for this, you can safely ignore this email.',
            $rows, $btn
        );
        [$ok, $err] = mail_transport($email, trim($user['first_name'] . ' ' . $user['last_name']), 'Reset your Savouré password', $html);
        mail_log('password reset to ' . $email . ' -> ' . ($ok ? 'SENT' : 'FAILED') . ' | ' . $err);
    }

    json_out($generic);
} catch (Throwable $e) {
    json_error('Server error. Please try again.', 500);
}