<?php
declare(strict_types=1);

/*
 * Prefer the managed database URL supplied by EthioDeploy.
 * Local/manual fallback: DB_HOST, DB_NAME, DB_USER, DB_PASS.
 * Never commit database credentials to this file.
 */

$databaseUrl = trim((string) (getenv('DATABASE_URL') ?: ''));
$host = '';
$name = '';
$user = '';
$pass = '';
$port = null;

if ($databaseUrl !== '') {
    $parts = parse_url($databaseUrl);

    if (!is_array($parts) || empty($parts['host']) || empty($parts['path'])) {
        http_response_code(500);
        error_log('SHADOW-X: DATABASE_URL is present but has an invalid format.');
        exit('نشانی اتصال دیتابیس در هاست معتبر نیست.');
    }

    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    if (!in_array($scheme, ['mysql', 'mariadb'], true)) {
        http_response_code(500);
        error_log('SHADOW-X: Unsupported DATABASE_URL scheme.');
        exit('نوع دیتابیس تنظیم‌شده پشتیبانی نمی‌شود.');
    }

    $host = (string) $parts['host'];
    $name = ltrim((string) $parts['path'], '/');
    $user = rawurldecode((string) ($parts['user'] ?? ''));
    $pass = rawurldecode((string) ($parts['pass'] ?? ''));
    $port = isset($parts['port']) ? (int) $parts['port'] : null;

    // Ignore query parameters; providers may include options not needed by PDO.
} else {
    $host = trim((string) (getenv('DB_HOST') ?: ''));
    $name = trim((string) (getenv('DB_NAME') ?: ''));
    $user = (string) (getenv('DB_USER') ?: '');
    $pass = (string) (getenv('DB_PASS') ?: '');
    $portValue = trim((string) (getenv('DB_PORT') ?: ''));
    $port = $portValue !== '' ? (int) $portValue : null;
}

if ($host === '' || $name === '' || $user === '') {
    http_response_code(500);
    error_log('SHADOW-X: database connection settings are incomplete.');
    exit('تنظیمات پایگاه‌داده روی هاست کامل نشده است.');
}

$dsn = 'mysql:host=' . $host;
if ($port !== null && $port > 0) {
    $dsn .= ';port=' . $port;
}
$dsn .= ';dbname=' . $name . ';charset=utf8mb4';

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 8,
    ]);
} catch (PDOException $e) {
    error_log('SHADOW-X database connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('اتصال به پایگاه‌داده برقرار نشد. تنظیمات دیتابیس هاست را بررسی کنید.');
}
