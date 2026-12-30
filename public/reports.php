<?php
require_once __DIR__ . '/../app/includes/functions.php';
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ثبت گزارش | SHADOW-X</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="wrap">
<header class="top">
<div class="logo">SHADOW<span>-X</span></div>
<a class="small-link" href="index.php">صفحه اصلی</a>
</header>

<section class="panel">
<h1>ثبت گزارش جدید</h1>
<p>اطلاعات مربوط به موضوع را با دقت وارد کنید. گزارش پس از ارسال توسط مدیر بررسی می‌شود.</p>

<form method="post" action="submit_report.php">
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

<label>کشور</label>
<input name="country" maxlength="100" required placeholder="مثلاً ایران">

<label>شماره تماس (اختیاری)</label>
<input name="contact_phone" maxlength="40" type="tel" placeholder="با کد کشور">

<label>ایمیل (اختیاری)</label>
<input name="contact_email" maxlength="190" type="email" placeholder="example@email.com">

<label>عنوان گزارش</label>
<input name="title" maxlength="200" required placeholder="موضوع گزارش">

<label>شرح گزارش</label>
<textarea name="description" rows="7" required maxlength="10000" placeholder="شرح اتفاق و اطلاعاتی که شخصاً در اختیار دارید..."></textarea>

<label>لینک مدرک (اختیاری)</label>
<input name="evidence_link" maxlength="1000" type="url" placeholder="https://...">

<label class="privacy">
<input type="checkbox" name="consent" value="1" required>
با ثبت گزارش و استفاده از اطلاعات تماس برای پیگیری همین گزارش موافقم.
</label>

<p class="privacy">اطلاعات هویتی حساس، رمز عبور، اطلاعات بانکی یا مدارک شناسایی را در این فرم وارد نکنید. فقط اطلاعاتی را ارسال کنید که مجاز به اشتراک‌گذاری آن هستید.</p>

<button type="submit">ارسال گزارش برای بررسی</button>
</form>
</section>
</main>
</body>
</html>
