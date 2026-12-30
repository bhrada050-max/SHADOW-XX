<?php
declare(strict_types=1);

// Security headers and private-page cache prevention.
header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet', true);
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(self), camera=(), microphone=()');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if (session_status() !== PHP_SESSION_ACTIVE) {
    // EthioDeploy terminates HTTPS at its proxy, so honor its forwarded scheme.
    $forwardedProto = strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
    $secure = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || $forwardedProto === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string {
    if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verify_csrf(): void {
    $sent = $_POST['csrf'] ?? '';
    $stored = $_SESSION['csrf'] ?? '';
    if (!is_string($sent) || !is_string($stored) || $sent === '' || !hash_equals($stored, $sent)) {
        http_response_code(419);
        header('Content-Type: text/plain; charset=UTF-8');
        exit('نشست امنیتی منقضی شده است. صفحه را تازه‌سازی کنید و دوباره تلاش کنید.');
    }
}

function require_admin(): void {
    if (empty($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
        header('Location: login.php');
        exit;
    }
}
