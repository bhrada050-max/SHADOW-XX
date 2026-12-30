<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/functions.php';
require_admin();

$rows = $pdo->query(
    'SELECT id,first_name,last_name,country,phone,city,neighborhood,
            consent_privacy,created_at
     FROM registrations ORDER BY id DESC LIMIT 200'
)->fetchAll();

$reports = $pdo->query(
    'SELECT id,report_number,country,contact_phone,contact_email,title,
            description,evidence_link,status,created_at
     FROM public_reports ORDER BY id DESC LIMIT 200'
)->fetchAll();
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow, noarchive">
<title>پنل مدیریت SHADOW-X</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="wrap">
<header class="top">
<div class="logo">SHADOW-X / ADMIN</div>
<a class="small-link" href="logout.php">خروج</a>
</header>
<section class="panel">
<h1>پنل مدیریت</h1>
<p>اطلاعات ثبت‌نام و گزارش‌ها فقط برای بررسی درخواست‌ها و رسیدگی به شکایت‌ها استفاده شوند.</p>
<p>این نسخه موقعیت GPS را دریافت یا نمایش نمی‌دهد و IP ثبت‌نام را در پنل نشان نمی‌دهد.</p>
</section>
<section class="panel">
<h1>گزارش‌های ارسالی</h1>
<p>حداکثر ۲۰۰ گزارش اخیر؛ گزارش ثبت‌شده به‌تنهایی اثبات تخلف نیست.</p>
<?php if (!$reports): ?>
<p>هنوز گزارشی ثبت نشده است.</p>
<?php else: ?>
<?php foreach ($reports as $r): ?>
<div class="panel">
<h2><?= e($r['title']) ?></h2>
<p><strong>شماره پیگیری:</strong> <?= e($r['report_number']) ?></p>
<p><strong>کشور:</strong> <?= e($r['country']) ?></p>
<p><strong>تلفن:</strong> <?= e($r['contact_phone'] ?? '') ?></p>
<p><strong>ایمیل:</strong> <?= e($r['contact_email'] ?? '') ?></p>
<p><strong>شرح گزارش:</strong></p>
<p><?= nl2br(e($r['description'])) ?></p>
<?php if (!empty($r['evidence_link'])): ?>
<p><a href="<?= e($r['evidence_link']) ?>" target="_blank" rel="noopener noreferrer">مشاهده لینک مدرک</a></p>
<?php endif; ?>
<p><strong>وضعیت:</strong> <?= match ($r['status']) {
    'approved' => 'علامت‌گذاری شده برای پیگیری',
    'rejected' => 'بسته شده',
    default => 'در انتظار بررسی'
} ?></p>
<p><strong>تاریخ ثبت:</strong> <?= e($r['created_at']) ?></p>
<?php if ($r['status'] === 'pending'): ?>
<form method="post" action="review_report.php">
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<input type="hidden" name="report_id" value="<?= (int)$r['id'] ?>">
<button type="submit" name="decision" value="approved">علامت‌گذاری برای پیگیری</button>
<button type="submit" name="decision" value="rejected">بستن گزارش</button>
</form>
<?php endif; ?>
</div>
<?php endforeach; ?>
<?php endif; ?>
</section>
<section class="panel">
<h1>درخواست‌های همکاری</h1>
<p>حداکثر ۲۰۰ درخواست اخیر</p>
<div class="table-wrap">
<table>
<thead><tr>
<th>نام و نام خانوادگی</th><th>کشور</th><th>شماره تماس</th>
<th>شهر</th><th>محله اعلام‌شده</th><th>رضایت</th><th>تاریخ ثبت</th>
</tr></thead>
<tbody>
<?php foreach ($rows as $r): ?>
<tr>
<td><?= e($r['first_name'].' '.$r['last_name']) ?></td>
<td><?= e($r['country']) ?></td>
<td dir="ltr"><?= e($r['phone']) ?></td>
<td><?= e($r['city']) ?></td>
<td><?= e($r['neighborhood'] ?? 'وارد نشده') ?></td>
<td><?= !empty($r['consent_privacy']) ? 'ثبت شده' : 'ثبت نشده' ?></td>
<td><?= e($r['created_at']) ?></td>
</tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7">هنوز درخواستی ثبت نشده است.</td></tr><?php endif; ?>
</tbody>
</table>
</div>
<p class="privacy">اطلاعات ثبت‌نام محرمانه است و فقط برای هدف اعلام‌شده استفاده شود.</p>
</section>
</main>
</body>
</html>
