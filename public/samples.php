<?php
require_once __DIR__ . '/../app/includes/functions.php';
if (empty($_SESSION['volunteer_id'])) {
    header('Location: volunteer_login.php');
    exit;
}
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>نمونه‌ها | SHADOW-X</title><link rel="stylesheet" href="assets/style.css"></head>
<body><main class="wrap narrow"><header class="top"><div class="logo">SHADOW-X / SAMPLES</div><a class="small-link" href="volunteer_dashboard.php">بازگشت به پروفایل</a></header><section class="panel"><h1>نمونه‌های من</h1><div style="padding:24px;text-align:center;border:1px dashed #41627a;border-radius:14px;color:#a9c1d3">هنوز نمونه‌ای اضافه نشده است.</div><p class="hint">وقتی قابلیت افزودن نمونه فعال شود، مواردی که خودتان انتخاب می‌کنید اینجا نمایش داده می‌شوند.</p></section></main></body></html>