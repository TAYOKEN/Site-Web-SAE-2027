<?php
date_default_timezone_set('UTC');

if (getenv('APP_ENV') === 'production') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

ini_set('session.use_strict_mode', '1');

$isHttps = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax'
]);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline';");

function getCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool {
    return !empty($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function requireAuth(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: index.php?error=auth_required');
        exit;
    }
}

function checkRateLimit(string $action, int $maxAttempts, int $windowSeconds): bool {
    $now = time();
    $key = 'rate_limit_' . $action;
    $attempts = $_SESSION[$key] ?? [];

    $attempts = array_values(array_filter($attempts, fn(int $ts) => ($now - $ts) < $windowSeconds));
    $_SESSION[$key] = $attempts;

    return count($attempts) < $maxAttempts;
}


function recordRateLimitAttempt(string $action): void {
    $key = 'rate_limit_' . $action;
    $_SESSION[$key][] = time();
}