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
<style>.profile-head{margin:8px 0 22px}.profile-name{font-size:20px;font-weight:bold;color:#e8faff}.profile-sub{font-size:12px;color:#9eb8ca}</style>
</head>
<body>
<main class="wrap">
<header class="top">
<div class="logo">SHADOW-X / VOLUNTEER</div>
<a class="small-link" href="volunteer_logout.php">خروج</a>
</header>

<section class="panel">
<h1>پنل همکار</h1>
<div class="profile-head">
<div class="profile-avatar" aria-label="تصویر پیش‌فرض پروفایل"><?= e(mb_substr($volunteer['first_name'], 0, 1, 'UTF-8')) ?></div>
<div><div class="profile-name"><?= e($volunteer['first_name'].' '.$volunteer['last_name']) ?></div><div class="profile-sub">@<?= e($volunteer['username']) ?></div><div class="profile-sub">پروفایل همکار SHADOW-X</div></div>
</div>
<p>خوش آمدید <?= e($volunteer['first_name']) ?>.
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
