<?php
// Shared helpers for the API endpoints.
// !! ADJUST THIS ONE LINE to wherever your connection.php lives !!
require_once __DIR__ . '/../db/connection.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

/* Any uncaught error (e.g. a failed query) becomes a clean JSON 500
   instead of an HTML error page that the admin JS can't read. */
set_exception_handler(function (Throwable $e) {
    error_log('[savoure api] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode(['success' => false, 'error' => 'Internal server error']);
    exit;
});

function json_out($data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function json_error(string $message, int $code = 400): void {
    json_out(['success' => false, 'error' => $message], $code);
}

function require_method(string $method): void {
    $actual = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($actual === 'OPTIONS') {          // CORS preflight
        http_response_code(204);
        exit;
    }
    if ($actual !== strtoupper($method)) {
        header('Allow: ' . strtoupper($method));
        json_error('Method not allowed', 405);
    }
}

function read_json_body(): array {
    $raw  = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);
    return is_array($data) ? $data : [];
}

/* ---- Session helpers -------------------------------------------------
   Tolerant of the common ways login scripts store the session.
   If your login uses other key names, change them here (only place). */
function session_user_id(): ?int {
    foreach ([$_SESSION['user_id'] ?? null, $_SESSION['id'] ?? null, $_SESSION['user']['id'] ?? null] as $v) {
        if ($v !== null) return (int)$v;
    }
    return null;
}

function session_role(): ?string {
    foreach ([$_SESSION['role'] ?? null, $_SESSION['user_role'] ?? null, $_SESSION['user']['role'] ?? null] as $v) {
        if ($v !== null) return (string)$v;
    }
    return null;
}

function require_admin(): void {
    if (session_user_id() === null) json_error('Not logged in', 401);
    if (session_role() !== 'admin')  json_error('Admin access required', 403);
}

/* ---- Password hashing -------------------------------------------------
   Your seed data uses MD5, so new users are hashed the same way to be able
   to log in with your current login script. If/when your login moves to
   password_verify(), change ONLY these two functions. */
function hash_password(string $plain): string {
    return md5($plain);
}

/* ---- Validation ------------------------------------------------------- */
const VALID_ROLES = ['admin', 'staff', 'customer'];

function validate_user_fields(array $in): array {
    $first = trim((string)($in['firstName'] ?? ''));
    $last  = trim((string)($in['lastName']  ?? ''));
    $email = strtolower(trim((string)($in['email'] ?? '')));
    $role  = (string)($in['role'] ?? '');

    if ($first === '' || $last === '' || $email === '') json_error('First name, last name and email are required.');
    if (mb_strlen($first) > 100 || mb_strlen($last) > 100 || mb_strlen($email) > 255) json_error('One of the fields is too long.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json_error('Please enter a valid email address.');
    if (!in_array($role, VALID_ROLES, true)) json_error('Invalid role.');

    $rid = $in['restaurant_id'] ?? null;
    $rid = ($rid === null || $rid === '') ? null : (int)$rid;

    return [$first, $last, $email, $role, $rid];
}

function assert_restaurant_exists(PDO $db, int $rid): void {
    $st = $db->prepare('SELECT 1 FROM restaurants WHERE id = ?');
    $st->execute([$rid]);
    if (!$st->fetchColumn()) json_error('Selected restaurant does not exist.');
}