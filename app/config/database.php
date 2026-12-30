<?php
declare(strict_types=1);

/*
 * Database connection is configured through hosting environment variables.
 * Required: DB_HOST, DB_NAME, DB_USER, DB_PASS
 * Never put real credentials in this file or commit them to GitHub.
 */
$host = getenv('DB_HOST') ?: '';
$name = getenv('DB_NAME') ?: '';
$user = getenv('DB_USER') ?: '';
$pass = getenv('DB_PASS') ?: '';

if ($host === '' || $name === '' || $user === '') {
    http_response_code(500);
    error_log('SHADOW-X: database environment variables are not configured.');
    exit('تنظیمات پایگاه‌داده روی هاست کامل نشده است.');
}

$dsn = 'mysql:host=' . $host . ';dbname=' . $name . ';charset=utf8mb4';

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
    exit('اتصال به پایگاه‌داده برقرار نشد. تنظیمات هاست را بررسی کنید.');
}
