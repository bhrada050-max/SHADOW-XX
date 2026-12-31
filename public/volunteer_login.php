<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/functions.php';

$error = '';
$registered = isset($_GET['registered']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $stmt = $pdo->prepare('SELECT id, username, password_hash, approved_at FROM registrations WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $account = $stmt->fetch();
    if ($account && is_string($account['password_hash']) && $account['password_hash'] !== '' && password_verify($password, $account['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['volunteer_id'] = (int)$account['id'];
        $_SESSION['volunteer_username'] = (string)$account['username'];
        header('Location: volunteer_dashboard.php');
        exit;
    }
    $error = 'نام کاربری یا رمز عبور درست نیست. اگر حساب قدیمی بدون رمز داری، از لینک ورود یک‌بارمصرفی که مدیر صادر کرده استفاده کن.';
}
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>ورود به حساب | SHADOW-X</title><link rel="stylesheet" href="assets/style.css"></head>
<body><main class="wrap narrow">
<header class="top"><div class="logo">SHADOW-X</div><a class="small-link" href="index.php">صفحه اصلی</a></header>
<section class="panel">
<h1>ورود به حساب</h1>
<p class="notice">برای ورود، نام کاربری و رمز عبوری را که هنگام ثبت‌نام ساخته‌ای وارد کن.</p>
<?php if ($registered): ?><p class="success">حساب ساخته شد. حالا با نام کاربری و رمز عبورت وارد شو.</p><?php endif; ?>
<?php if ($error !== ''): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post">
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<label>نام کاربری</label><input name="username" autocomplete="username" required>
<label>رمز عبور</label><input type="password" name="password" autocomplete="current-password" required>
<button type="submit">ورود به حساب</button>
</form>
<p><a class="small-link" href="index.php">ساخت حساب جدید</a></p>
</section></main></body></html>