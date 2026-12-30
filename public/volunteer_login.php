<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/functions.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $stmt = $pdo->prepare(
        'SELECT id, username, password_hash
         FROM registrations WHERE username = ? LIMIT 1'
    );
    $stmt->execute([$username]);
    $volunteer = $stmt->fetch();

    if ($volunteer && !empty($volunteer['password_hash'])
        && password_verify($password, $volunteer['password_hash'])) {

        session_regenerate_id(true);
        $_SESSION['volunteer_id'] = (int)$volunteer['id'];
        $_SESSION['volunteer_username'] = $volunteer['username'];

        header('Location: volunteer_dashboard.php');
        exit;
    }

    $error = 'نام کاربری یا رمز عبور اشتباه است.';
}
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ورود داوطلب | SHADOW-X</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="wrap narrow">
<a class="small-link" href="index.php">بازگشت</a>
<form class="panel" method="post">
<h1>ورود داوطلب</h1>

<?php if ($error): ?>
<div class="error"><?= e($error) ?></div>
<?php endif; ?>

<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

<label>نام کاربری انگلیسی
<input name="username" required maxlength="40"
       autocomplete="username" dir="ltr">
</label>

<label>رمز عبور
<input type="password" name="password" required
       autocomplete="current-password" dir="ltr">
</label>

<button type="submit">ورود به حساب</button>
</form>
</main>
</body>
</html>
