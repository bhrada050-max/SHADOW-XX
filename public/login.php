<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/functions.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $stmt = $pdo->prepare('SELECT id, username, password_hash, is_admin FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $u = $stmt->fetch();
    if ($u && (int)$u['is_admin'] === 1 && password_verify($password, $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$u['id'];
        $_SESSION['username'] = $u['username'];
        $_SESSION['is_admin'] = true;
        header('Location: admin.php'); exit;
    }
    $error = 'نام کاربری یا رمز عبور مدیر اشتباه است.';
}
?>
<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>ورود مدیر</title><link rel="stylesheet" href="assets/style.css"></head>
<body><main class="wrap narrow"><a class="small-link" href="index.php">بازگشت</a><form class="panel" method="post">
<h1>ورود مدیر</h1><?php if($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<label>نام کاربری<input name="username" required autocomplete="username"></label>
<label>رمز عبور<input type="password" name="password" required autocomplete="current-password"></label>
<button type="submit">ورود</button></form></main></body></html>
