<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: reports.php');
    exit;
}

verify_csrf();

$country = trim((string)($_POST['country'] ?? ''));
$phone = trim((string)($_POST['contact_phone'] ?? ''));
$email = trim((string)($_POST['contact_email'] ?? ''));
$title = trim((string)($_POST['title'] ?? ''));
$description = trim((string)($_POST['description'] ?? ''));
$link = trim((string)($_POST['evidence_link'] ?? ''));
$consent = isset($_POST['consent']) ? 1 : 0;

if (
    $country === '' || $title === '' || $description === '' ||
    !$consent ||
    mb_strlen($country) > 100 ||
    mb_strlen($phone) > 40 ||
    mb_strlen($email) > 190 ||
    mb_strlen($title) > 200 ||
    mb_strlen($description) > 10000 ||
    mb_strlen($link) > 1000
) {
    http_response_code(400);
    exit('اطلاعات ناقص یا نامعتبر است. به فرم برگردید.');
}

if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    exit('آدرس ایمیل معتبر نیست.');
}

if ($link !== '') {
    $parts = parse_url($link);
    if (
        !filter_var($link, FILTER_VALIDATE_URL) ||
        !isset($parts['scheme']) ||
        !in_array(strtolower($parts['scheme']), ['http', 'https'], true)
    ) {
        http_response_code(400);
        exit('لینک مدرک معتبر نیست.');
    }
}

$reportNumber = 'SX-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));

try {
    $stmt = $pdo->prepare(
        'INSERT INTO public_reports
        (report_number, country, contact_phone, contact_email, title, description, evidence_link, consent)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );

    $stmt->execute([
        $reportNumber,
        $country,
        $phone ?: null,
        $email ?: null,
        $title,
        $description,
        $link ?: null,
        $consent
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    exit('ثبت گزارش انجام نشد. دوباره تلاش کنید.');
}
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>گزارش ثبت شد | SHADOW-X</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="wrap">
<section class="panel">
<h1>گزارش دریافت شد</h1>
<p>گزارش شما برای بررسی مدیر ثبت شد. ثبت گزارش به معنی تأیید محتوای آن نیست.</p>
<p>شماره پیگیری:</p>
<h2><?= e($reportNumber) ?></h2>
<a class="small-link" href="index.php">بازگشت به صفحه اصلی</a>
</section>
</main>
</body>
</html>
