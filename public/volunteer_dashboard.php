<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/functions.php';

if (empty($_SESSION['volunteer_id'])) {
    header('Location: volunteer_login.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT first_name, last_name, username, country, city, created_at
     FROM registrations WHERE id = ? LIMIT 1'
);
$stmt->execute([(int)$_SESSION['volunteer_id']]);
$volunteer = $stmt->fetch();

if (!$volunteer) {
    unset($_SESSION['volunteer_id'], $_SESSION['volunteer_username']);
    header('Location: volunteer_login.php');
    exit;
}
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>پنل داوطلب | SHADOW-X</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="wrap">
<header class="top">
<div class="logo">SHADOW-X / VOLUNTEER</div>
<a class="small-link" href="volunteer_logout.php">خروج</a>
</header>

<section class="panel">
<h1>پنل داوطلب</h1>
<p>خوش آمدی <?= e($volunteer['first_name']) ?> 🌹</p>
<p><strong>نام کاربری:</strong>
<?= e($volunteer['username']) ?></p>
<p><strong>نام و نام خانوادگی:</strong>
<?= e($volunteer['first_name'].' '.$volunteer['last_name']) ?></p>
<p><strong>کشور:</strong> <?= e($volunteer['country']) ?></p>
<p><strong>شهر:</strong> <?= e($volunteer['city']) ?></p>
<p><strong>تاریخ ثبت‌نام:</strong> <?= e($volunteer['created_at']) ?></p>

<section class="panel">
<h2>اشتراک‌گذاری موقعیت مکانی</h2>
<p>قابلیت ثبت و اشتراک‌گذاری موقعیت مکانی غیرفعال است.</p>
<p role="status">اشتراک موقعیت مکانی غیرفعال است.</p>
</section>
</main>
</body>
</html>
