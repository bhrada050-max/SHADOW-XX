<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'approve_collaborator') {
    verify_csrf();
    $registrationId = filter_var($_POST['registration_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$registrationId || $registrationId < 1) {
        http_response_code(400); exit('شناسه درخواست معتبر نیست.');
    }
    $check = $pdo->prepare('SELECT id, location_consent FROM registrations WHERE id = ? LIMIT 1');
    $check->execute([$registrationId]);
    $target = $check->fetch();
    if (!$target) { http_response_code(404); exit('درخواست پیدا نشد.'); }
    $pdo->beginTransaction();
    try {
        $approve = $pdo->prepare('UPDATE registrations SET approved_at = COALESCE(approved_at, NOW()), location_expires_at = CASE WHEN location_consent = 1 AND location_expires_at IS NULL THEN DATE_ADD(NOW(), INTERVAL 60 DAY) ELSE location_expires_at END WHERE id = ?');
        $approve->execute([$registrationId]);
        $rawToken = bin2hex(random_bytes(32));
        $saveToken = $pdo->prepare('INSERT INTO collaborator_access_tokens (registration_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 7 DAY))');
        $saveToken->execute([$registrationId, hash('sha256', $rawToken)]);
        $pdo->commit();
        $_SESSION['issued_access_link'] = 'https://shadow-xx.ethiodeploy.app/magic_login.php?token=' . $rawToken;
        $_SESSION['issued_access_name'] = (string)($target['id']);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('SHADOW-X collaborator approval failed: ' . $e->getMessage());
        http_response_code(500); exit('صدور لینک ورود انجام نشد. ساختار دیتابیس را بررسی کنید.');
    }
    header('Location: admin.php'); exit;
}

// Remove consent-based location data once its 60-day retention period ends.
$pdo->exec("UPDATE registrations SET location_consent = 0, registration_ip = NULL, gps_lat_approx = NULL, gps_lon_approx = NULL, gps_address = NULL, location_expires_at = NULL WHERE location_expires_at IS NOT NULL AND location_expires_at <= NOW()");

$linkIssued = (string)($_SESSION['issued_access_link'] ?? '');
$linkIssuedId = (string)($_SESSION['issued_access_name'] ?? '');
unset($_SESSION['issued_access_link'], $_SESSION['issued_access_name']);

$q = trim((string) ($_GET['q'] ?? ''));
if (mb_strlen($q, 'UTF-8') > 100) $q = mb_substr($q, 0, 100, 'UTF-8');

$sql = 'SELECT r.id, r.first_name, r.last_name, r.username, r.country, r.phone,
               r.email, r.city, r.neighborhood, r.bio, r.consent_privacy,
               r.location_consent, r.registration_ip, r.gps_lat_approx, r.gps_lon_approx, r.gps_address,
               r.invited_by_registration_id, r.approved_at, r.created_at,
               inviter.first_name AS inviter_first_name,
               inviter.last_name AS inviter_last_name,
               inviter.username AS inviter_username
        FROM registrations r
        LEFT JOIN registrations inviter ON inviter.id = r.invited_by_registration_id';
$params = [];
if ($q !== '') {
    $sql .= ' WHERE r.first_name LIKE ? OR r.last_name LIKE ? OR r.username LIKE ?
              OR r.phone LIKE ? OR r.city LIKE ?';
    $needle = '%' . $q . '%';
    $params = [$needle, $needle, $needle, $needle, $needle];
}
$sql .= ' ORDER BY r.id DESC LIMIT 200';
$userStmt = $pdo->prepare($sql);
$userStmt->execute($params);
$rows = $userStmt->fetchAll();

// Append-only application audit: record each admin page view of consented location data.
$adminId = (int) $_SESSION['user_id'];
$auditInsert = $pdo->prepare(
    'INSERT INTO location_access_logs (actor_user_id, registration_id, action_name)
     VALUES (?, ?, ?)'
);
foreach ($rows as $row) {
    if (!empty($row['location_consent']) &&
        (!empty($row['registration_ip']) || !empty($row['gps_address']) ||
         ($row['gps_lat_approx'] !== null && $row['gps_lon_approx'] !== null))) {
        $auditInsert->execute([$adminId, (int) $row['id'], 'view_location']);
    }
}
$locationLogs = $pdo->query(
    'SELECT l.actor_user_id, l.registration_id, l.action_name, l.created_at,
            r.username AS registration_username
     FROM location_access_logs l
     LEFT JOIN registrations r ON r.id = l.registration_id
     ORDER BY l.id DESC LIMIT 100'
)->fetchAll();

$reports = $pdo->query(
    'SELECT id, report_number, country, contact_phone, contact_email, title,
            description, evidence_link, status, created_at
     FROM public_reports ORDER BY id DESC LIMIT 200'
)->fetchAll();

$totalUsers = (int) $pdo->query('SELECT COUNT(*) FROM registrations')->fetchColumn();
$totalReports = (int) $pdo->query('SELECT COUNT(*) FROM public_reports')->fetchColumn();
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow, noarchive, nosnippet">
<title>پنل مدیریت SHADOW-X</title>
<link rel="stylesheet" href="assets/style.css">
<style>
.admin-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin:16px 0}
.admin-stat{padding:16px;border:1px solid #31516b;border-radius:14px;background:#0b2030}
.admin-stat strong{display:block;font-size:26px;color:#7ce4ff}
.user-card{border:1px solid #2c536d;border-radius:14px;padding:14px;margin:12px 0;background:#0b1b2a}
.user-card summary{cursor:pointer;font-weight:bold;display:flex;gap:8px;justify-content:space-between;flex-wrap:wrap}
.user-meta{color:#a9c1d3;font-size:12px;font-weight:normal}
.user-details{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px;margin-top:16px}
.user-field{padding:10px;background:#071522;border-radius:10px;overflow-wrap:anywhere}
.user-field small{display:block;color:#90a9bc;margin-bottom:5px}
.search-row{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.search-row input{flex:1;min-width:170px}
.search-row button{width:auto;margin:0}
.notice{color:#b6cadd;font-size:12px;line-height:2}
.report-card{border:1px solid #2c536d;border-radius:14px;padding:14px;margin:12px 0}
@media(max-width:600px){.user-details{grid-template-columns:1fr}.search-row button{width:100%}}
</style>
</head>
<body>
<main class="wrap">
<header class="top">
<div class="logo">SHADOW-X / ADMIN</div>
<a class="small-link" href="logout.php">خروج امن</a>
</header>

<section class="panel">
<h1>پنل مدیریت</h1>
<p>مدیریت درخواست‌های همکاری و گزارش‌های ثبت‌شده در سامانه.</p>
<div class="admin-stats">
<div class="admin-stat"><strong><?= $totalUsers ?></strong><span>کل ثبت‌نام‌ها</span></div>
<div class="admin-stat"><strong><?= $totalReports ?></strong><span>کل گزارش‌ها</span></div>
</div>
</section>

<section class="panel">
<h1>مدیریت کاربران ثبت‌نام‌شده</h1>
<?php if ($linkIssued !== ''): ?><div class="user-field"><strong>لینک ورود اختصاصی صادر شد (اعتبار ۷ روز، فقط یک‌بار قابل استفاده):</strong><p dir="ltr" style="overflow-wrap:anywhere"><?= e($linkIssued) ?></p><button type="button" onclick="navigator.clipboard.writeText(<?= json_encode($linkIssued) ?>).then(()=>alert('لینک کپی شد'))">کپی لینک ورود</button><p class="notice">این لینک را فقط به صاحب حساب بدهید. اگر گم شد، برای او لینک تازه صادر کنید.</p></div><?php endif; ?>
<p class="notice">کاربرانی که همکار ندارند نیز در این فهرست هستند. اطلاعات مکانی فقط در صورت رضایت جداگانه فرد نمایش داده می‌شود؛ دسترسی به این صفحه محدود به مدیران احراز هویت‌شده است.</p>
<form method="get" class="search-row">
<input type="search" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="جست‌وجو با نام، نام خانوادگی، نام کاربری، تلفن یا شهر">
<button type="submit">جست‌وجو</button>
<?php if ($q !== ''): ?><a class="small-link" href="admin.php">پاک‌کردن</a><?php endif; ?>
</form>
<p class="notice">نمایش حداکثر ۲۰۰ نتیجه اخیر از <?= $totalUsers ?> ثبت‌نام.</p>

<?php if (!$rows): ?>
<p>موردی پیدا نشد.</p>
<?php else: ?>
<?php foreach ($rows as $r): ?>
<details class="user-card">
<summary>
<span><?= e($r['first_name'] . ' ' . $r['last_name']) ?> <span class="user-meta">@<?= e($r['username']) ?></span></span>
<span class="user-meta">شناسه #<?= (int) $r['id'] ?> · <?= e($r['created_at']) ?></span>
</summary>
<div class="user-details">
<div class="user-field"><small>نام و نام خانوادگی</small><?= e($r['first_name'] . ' ' . $r['last_name']) ?></div>
<div class="user-field"><small>نام کاربری</small><span dir="ltr"><?= e($r['username']) ?></span></div>
<div class="user-field"><small>کشور</small><?= e($r['country']) ?></div>
<div class="user-field"><small>شماره تماس ثبت‌شده</small><span dir="ltr"><?= e($r['phone']) ?></span></div>
<div class="user-field"><small>ایمیل</small><?= e($r['email'] ?: 'ثبت نشده') ?></div>
<div class="user-field"><small>شهر اعلام‌شده</small><?= e($r['city'] ?: 'ثبت نشده') ?></div>
<div class="user-field"><small>محله اعلام‌شده</small><?= e($r['neighborhood'] ?: 'ثبت نشده') ?></div>
<div class="user-field"><small>بیوگرافی</small><?= $r['bio'] !== null && $r['bio'] !== '' ? nl2br(e($r['bio'])) : 'ثبت نشده' ?></div>
<div class="user-field"><small>رضایت حریم خصوصی</small><?= !empty($r['consent_privacy']) ? 'تأیید شده' : 'تأیید نشده' ?></div>
<div class="user-field"><small>رضایت اختیاری اطلاعات اتصال</small><?= !empty($r['location_consent']) ? 'داده شده' : 'داده نشده' ?></div>
<?php if (!empty($r['location_consent'])): ?>
<div class="user-field"><small>IP عمومی هنگام ثبت‌نام</small><span dir="ltr"><?= e($r['registration_ip'] ?: 'ثبت نشده') ?></span></div>
<div class="user-field"><small>نشانی تقریبی خیابان/محله</small>
<?php if (!empty($r['gps_address'])): ?>
<?= e((string)$r['gps_address']) ?>
<?php else: ?>نشانی از سرویس نقشه دریافت نشده است.<?php endif; ?>
<p class="notice">شماره پلاک و واحد ذخیره نمی‌شود؛ نشانی ممکن است تقریبی باشد.</p>
</div>
<div class="user-field"><small>مختصات تقریبی GPS</small>
<?php if ($r['gps_lat_approx'] !== null && $r['gps_lon_approx'] !== null): ?>
<span dir="ltr"><?= e((string)$r['gps_lat_approx']) ?>, <?= e((string)$r['gps_lon_approx']) ?></span>
<?php else: ?>مختصات دریافت نشده است.<?php endif; ?>
</div>
<?php else: ?>
<div class="user-field"><small>اطلاعات اتصال</small>کاربر با ثبت IP و موقعیت تقریبی موافقت نکرده است.</div>
<?php endif; ?>
<div class="user-field"><small>وضعیت همکار</small>
<?php if (!empty($r['invited_by_registration_id'])): ?>
دعوت‌شده توسط <?= e(trim(($r['inviter_first_name'] ?? '') . ' ' . ($r['inviter_last_name'] ?? ''))) ?> (@<?= e($r['inviter_username'] ?? '') ?>)
<?php else: ?>
ثبت‌نام مستقیم؛ دعوت‌کننده‌ای ثبت نشده
<?php endif; ?>
</div>
<div class="user-field"><small>تاریخ ثبت‌نام</small><?= e($r['created_at']) ?></div>
<div class="user-field"><small>وضعیت همکاری</small><?= !empty($r['approved_at']) ? 'تأیید شده در ' . e($r['approved_at']) : 'در انتظار تأیید' ?></div>
<?php if (empty($r['approved_at'])): ?><form method="post" style="grid-column:1/-1"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="approve_collaborator"><input type="hidden" name="registration_id" value="<?= (int)$r['id'] ?>"><button type="submit" onclick="return confirm('همکاری این فرد تأیید و لینک ورود اختصاصی صادر شود؟')">تأیید همکاری و ساخت لینک ورود</button></form><?php else: ?><form method="post" style="grid-column:1/-1"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="approve_collaborator"><input type="hidden" name="registration_id" value="<?= (int)$r['id'] ?>"><button type="submit">صدور لینک ورود تازه</button></form><?php endif; ?>
</div>
</details>
<?php endforeach; ?>
<?php endif; ?>
</section>

<section class="panel">
<h1>گزارش دسترسی به اطلاعات مکانی</h1>
<p class="notice">هر بار که مدیر این صفحه را برای مشاهده اطلاعات مکانی رضایت‌داده‌شده باز می‌کند، رویداد آن در این فهرست ثبت می‌شود. این گزارش از داخل پنل قابل ویرایش یا حذف نیست؛ مدیران دارای دسترسی مستقیم به پایگاه‌داده همچنان می‌توانند داده‌های دیتابیس را تغییر دهند.</p>
<?php if (!$locationLogs): ?>
<p>هنوز رویدادی ثبت نشده است.</p>
<?php else: ?>
<?php foreach ($locationLogs as $log): ?>
<div class="user-field">
مشاهده اطلاعات مکانی حساب @<?= e($log['registration_username'] ?? 'حساب حذف‌شده') ?>
 · مدیر با شناسه <?= (int) $log['actor_user_id'] ?>
 · <?= e($log['created_at']) ?>
</div>
<?php endforeach; ?>
<?php endif; ?>
</section>

<section class="panel">
<h1>گزارش‌های ارسالی</h1>
<p class="notice">گزارش ثبت‌شده به‌تنهایی اثبات تخلف نیست؛ فقط برای بررسی منصفانه استفاده شود.</p>
<?php if (!$reports): ?>
<p>هنوز گزارشی ثبت نشده است.</p>
<?php else: ?>
<?php foreach ($reports as $r): ?>
<article class="report-card">
<h2><?= e($r['title']) ?></h2>
<p><strong>شماره پیگیری:</strong> <?= e($r['report_number']) ?></p>
<p><strong>کشور:</strong> <?= e($r['country']) ?></p>
<p><strong>تلفن تماس:</strong> <?= e($r['contact_phone'] ?? 'ثبت نشده') ?></p>
<p><strong>ایمیل:</strong> <?= e($r['contact_email'] ?? 'ثبت نشده') ?></p>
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
<input type="hidden" name="report_id" value="<?= (int) $r['id'] ?>">
<button type="submit" name="decision" value="approved">علامت‌گذاری برای پیگیری</button>
<button type="submit" name="decision" value="rejected">بستن گزارش</button>
</form>
<?php endif; ?>
</article>
<?php endforeach; ?>
<?php endif; ?>
</section>
</main>
</body>
</html>
