<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/functions.php';

if (empty($_SESSION['volunteer_id'])) {
    header('Location: volunteer_login.php');
    exit;
}
$myId = (int) $_SESSION['volunteer_id'];
$stmt = $pdo->prepare('SELECT id, first_name, last_name, username, country, city, neighborhood, bio, location_consent, created_at, invited_by_registration_id FROM registrations WHERE id = ? LIMIT 1');
$stmt->execute([$myId]);
$volunteer = $stmt->fetch();
if (!$volunteer) {
    unset($_SESSION['volunteer_id'], $_SESSION['volunteer_username']);
    header('Location: volunteer_login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'revoke_location') {
    verify_csrf();
    $clearLocation = $pdo->prepare('UPDATE registrations SET location_consent = 0, registration_ip = NULL, gps_lat_approx = NULL, gps_lon_approx = NULL, gps_address = NULL WHERE id = ?');
    $clearLocation->execute([$myId]);
    $_SESSION['profile_message'] = 'رضایت لغو شد و اطلاعات مکانی ذخیره‌شده پاک شد.';
    header('Location: volunteer_dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_profile') {
    verify_csrf();
    $bio = trim((string) ($_POST['bio'] ?? ''));
    if (mb_strlen($bio, 'UTF-8') > 240) {
        $_SESSION['profile_message'] = 'معرفی کوتاه نباید بیشتر از ۲۴۰ نویسه باشد.';
    } else {
        $saveProfile = $pdo->prepare('UPDATE registrations SET bio = ? WHERE id = ?');
        $saveProfile->execute([$bio !== '' ? $bio : null, $myId]);
        $_SESSION['profile_message'] = 'پروفایل با موفقیت به‌روزرسانی شد.';
    }
    header('Location: volunteer_dashboard.php');
    exit;
}

$message = (string) ($_SESSION['profile_message'] ?? '');
unset($_SESSION['profile_message']);
$inviteUrl = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_invite') {
    verify_csrf();
    $token = bin2hex(random_bytes(24));
    $save = $pdo->prepare('INSERT INTO collaborator_invites (inviter_registration_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 7 DAY))');
    $save->execute([$myId, hash('sha256', $token)]);
    $inviteUrl = 'https://shadow-xx.ethiodeploy.app/?invite=' . $token;
    $message = 'لینک اختصاصی ساخته شد؛ یک‌بارمصرف است و تا ۷ روز اعتبار دارد.';
}

$membersStmt = $pdo->query('SELECT id, first_name, last_name, username, invited_by_registration_id FROM registrations WHERE invited_by_registration_id IS NOT NULL ORDER BY created_at ASC');
$allMembers = $membersStmt->fetchAll();
$pendingStmt = $pdo->prepare('SELECT id, created_at, expires_at FROM collaborator_invites WHERE inviter_registration_id = ? AND used_at IS NULL AND expires_at > NOW() ORDER BY created_at DESC');
$pendingStmt->execute([$myId]);
$pendingInvites = $pendingStmt->fetchAll();
$children = [];
foreach ($allMembers as $member) {
    $children[(int) $member['invited_by_registration_id']][] = $member;
}
function render_team_cards(int $parentId, array $children): void {
    if (empty($children[$parentId])) return;
    echo '<div class="team-children">';
    foreach ($children[$parentId] as $member) {
        echo '<article class="member-card"><div class="member-avatar">' . e(mb_substr($member['first_name'], 0, 1, 'UTF-8')) . '</div><div><strong>' . e($member['first_name'] . ' ' . $member['last_name']) . '</strong><div class="muted">@' . e($member['username']) . '</div><span class="active">عضو ثبت‌نام‌کرده از طریق دعوت</span></div></article>';
        render_team_cards((int) $member['id'], $children);
    }
    echo '</div>';
}
$initial = mb_substr($volunteer['first_name'], 0, 1, 'UTF-8');
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>پروفایل من | SHADOW-X</title>
<link rel="stylesheet" href="assets/style.css">
<style>
body{background:radial-gradient(ellipse at 10% 5%,#32106b 0,transparent 35%),#070714;color:#f5efff}
.wrap{width:min(980px,94%);max-width:980px}
.team-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
.nav-links{display:flex;gap:10px;flex-wrap:wrap}
.nav-links a{color:#d8c6ff;text-decoration:none;padding:8px 12px;border:1px solid #49346a;border-radius:12px}
.invite-btn{display:inline-flex;align-items:center;justify-content:center;width:auto;min-width:170px;background:linear-gradient(120deg,#7b20e8,#3910a0);padding:12px 18px;border-radius:14px;color:white;border:1px solid #a66aff}
.profile-card,.member-card{background:linear-gradient(145deg,#191333,#0b1021);border:1px solid #6337a6;border-radius:18px;padding:18px;box-shadow:0 0 24px #7026d522;min-width:0}
.profile-row{display:flex;gap:18px;align-items:center;flex-wrap:wrap}
.avatar{width:104px;height:104px;flex:0 0 104px;border-radius:50%;display:grid;place-items:center;font-size:38px;font-weight:bold;background:linear-gradient(135deg,#6823bf,#10152b);border:2px solid #a66aff;box-shadow:0 0 0 7px #8c4de522,0 0 30px #8c4de544}
.muted{color:#b6a8d1;font-size:13px;margin:6px 0}
.team-children{margin:14px 0 0;padding-right:16px;border-right:2px solid #6b3db5;display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,230px),1fr));gap:12px}
.member-card{display:flex;gap:12px;align-items:center}
.member-avatar{width:50px;height:50px;flex:0 0 50px;border-radius:50%;display:grid;place-items:center;background:#29184c;border:1px solid #8a51d4;font-size:21px}
.active{display:inline-block;color:#83ffc0;font-size:11px;margin-top:5px}
.empty{color:#b9aaca;border:1px dashed #634b82;border-radius:14px;padding:18px;text-align:center}
.invite-output{direction:ltr;word-break:break-all;background:#090b18;padding:12px;border-radius:10px;color:#cbb3ff;user-select:all}
.profile-form textarea{min-height:100px;resize:vertical}
.profile-form button{max-width:220px}
.action-row{display:flex;gap:12px;align-items:center;flex-wrap:wrap}
.action-row form{margin:0}
.action-row button{margin-top:0}
@media(max-width:600px){.wrap{width:calc(100% - 20px);margin:10px auto}.panel{padding:14px}.profile-row{align-items:flex-start}.avatar{width:82px;height:82px;flex-basis:82px;font-size:30px}.invite-btn{width:100%}.action-row,.action-row form{width:100%}.action-row button{width:100%}}
</style>
</head>
<body>
<main class="wrap">
<header class="top team-head">
  <div class="logo">SHADOW-X / PROFILE</div>
  <nav class="nav-links"><a href="index.php">صفحه اصلی</a><a href="reports.php">گزارش‌ها</a><a href="volunteer_logout.php">خروج</a></nav>
</header>

<section class="panel">
  <div class="team-head">
    <div><span class="tag">حساب همکار</span><h1>پروفایل من</h1></div>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="create_invite">
      <button class="invite-btn" type="submit">＋ افزودن همکار</button>
    </form>
  </div>

  <?php if ($message !== ''): ?><p class="success" role="status"><?= e($message) ?></p><?php endif; ?>
  <?php if ($inviteUrl !== ''): ?>
    <div class="profile-card">
      <strong>لینک اختصاصی دعوت شما</strong>
      <p class="muted">این لینک را فقط برای فردی بفرست که خودش مایل به ثبت‌نام و همکاری است. لینک یک‌بارمصرف و ۷ روزه است.</p>
      <div class="invite-output" id="inviteUrl"><?= e($inviteUrl) ?></div>
      <button type="button" onclick="copyInvite()">کپی لینک اختصاصی</button>
      <p id="copyStatus" class="muted" role="status" aria-live="polite"></p>
    </div>
  <?php endif; ?>

  <article class="profile-card">
    <div class="profile-row">
      <div class="avatar" aria-hidden="true"><?= e($initial) ?></div>
      <div>
        <h2><?= e($volunteer['first_name'] . ' ' . $volunteer['last_name']) ?></h2>
        <div class="muted" dir="ltr">@<?= e($volunteer['username']) ?></div>
        <div class="muted"><?= e($volunteer['city'] ?? '') ?> · <?= e($volunteer['country']) ?></div>
        <div class="muted">عضویت از <?= e(date('Y/m/d', strtotime($volunteer['created_at']))) ?></div>
      </div>
    </div>
    <?php if (!empty($volunteer['bio'])): ?><p><?= nl2br(e($volunteer['bio'])) ?></p><?php else: ?><p class="muted">هنوز معرفی کوتاهی برای پروفایل ننوشته‌اید.</p><?php endif; ?>
  </article>

  <article class="profile-card">
    <h2>حریم خصوصی و اطلاعات مکانی</h2>
    <p class="muted"><?= !empty($volunteer['location_consent']) ? 'رضایت ثبت اطلاعات اتصال/موقعیت شما فعال است.' : 'رضایت ثبت اطلاعات مکانی شما فعال نیست.' ?></p>
    <?php if (!empty($volunteer['location_consent'])): ?>
    <form method="post" onsubmit="return confirm('با لغو رضایت، IP و اطلاعات مکانی ذخیره‌شده پاک می‌شود. ادامه می‌دهید؟')">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="revoke_location">
      <button type="submit">لغو رضایت و پاک‌کردن اطلاعات مکانی</button>
    </form>
    <?php endif; ?>
  </article>

  <article class="profile-card profile-form">
    <h2>ویرایش معرفی پروفایل</h2>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="update_profile">
      <label for="bio">بیوگرافی کوتاه (حداکثر ۲۴۰ نویسه)</label>
      <textarea id="bio" name="bio" maxlength="240" placeholder="چند جمله کوتاه درباره فعالیت و هدف همکاری‌ات بنویس…"><?= e((string) ($volunteer['bio'] ?? '')) ?></textarea>
      <button type="submit">ذخیره تغییرات پروفایل</button>
    </form>
  </article>

  <h2>همکاران دعوت‌شده من</h2>
  <?php if (empty($children[$myId])): ?>
    <div class="empty">هنوز همکار دعوت‌شده‌ای ثبت نشده است. با دکمه «افزودن همکار» لینک اختصاصی بساز.</div>
  <?php else: render_team_cards($myId, $children); endif; ?>

  <?php if (!empty($pendingInvites)): ?>
    <h3>دعوت‌های در انتظار</h3>
    <div class="team-children">
      <?php foreach ($pendingInvites as $pending): ?>
        <article class="member-card"><div class="member-avatar">＋</div><div><strong>لینک دعوت فعال</strong><div class="muted">در انتظار ثبت‌نام داوطلبانه</div><span class="active">اعتبار تا <?= e(date('Y/m/d', strtotime($pending['expires_at']))) ?></span></div></article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <p class="muted">فقط حساب‌هایی نمایش داده می‌شوند که از لینک دعوت شما ثبت‌نام کرده‌اند و رضایت پیوستن را تأیید کرده‌اند.</p>
</section>
</main>
<script>
async function copyInvite(){
  const value=document.getElementById('inviteUrl')?.textContent?.trim()||'';
  const status=document.getElementById('copyStatus');
  try{
    await navigator.clipboard.writeText(value);
    status.textContent='لینک کپی شد.';
  }catch(e){
    status.textContent='کپی خودکار ممکن نیست؛ لینک را لمس طولانی کن و کپی را انتخاب کن.';
  }
}
</script>
</body>
</html>
