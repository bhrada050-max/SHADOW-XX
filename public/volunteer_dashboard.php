<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/functions.php';

if (empty($_SESSION['volunteer_id'])) {
    header('Location: volunteer_login.php');
    exit;
}
$myId = (int)$_SESSION['volunteer_id'];
$stmt = $pdo->prepare('SELECT id, first_name, last_name, username, country, city, created_at, invited_by_registration_id FROM registrations WHERE id = ? LIMIT 1');
$stmt->execute([$myId]);
$volunteer = $stmt->fetch();
if (!$volunteer) {
    unset($_SESSION['volunteer_id'], $_SESSION['volunteer_username']);
    header('Location: volunteer_login.php');
    exit;
}
$message = '';
$inviteUrl = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_invite') {
    verify_csrf();
    $token = bin2hex(random_bytes(24));
    $save = $pdo->prepare('INSERT INTO collaborator_invites (inviter_registration_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 7 DAY))');
    $save->execute([$myId, hash('sha256', $token)]);
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = preg_replace('/[^a-zA-Z0-9.:-]/', '', (string)($_SERVER['HTTP_HOST'] ?? ''));
    $inviteUrl = $scheme . '://' . $host . '/?invite=' . $token;
    $message = 'لینک دعوت ساخته شد؛ این لینک یک‌بارمصرف و تا ۷ روز معتبر است.';
}
$membersStmt = $pdo->query('SELECT id, first_name, last_name, username, invited_by_registration_id FROM registrations WHERE invited_by_registration_id IS NOT NULL ORDER BY created_at ASC');
$allMembers = $membersStmt->fetchAll();
$pendingStmt = $pdo->prepare('SELECT id, created_at, expires_at FROM collaborator_invites WHERE inviter_registration_id = ? AND used_at IS NULL AND expires_at > NOW() ORDER BY created_at DESC');
$pendingStmt->execute([$myId]);
$pendingInvites = $pendingStmt->fetchAll();
$children = [];
foreach ($allMembers as $member) { $children[(int)$member['invited_by_registration_id']][] = $member; }
function render_team_cards(int $parentId, array $children): void {
    if (empty($children[$parentId])) return;
    echo '<div class="team-children">';
    foreach ($children[$parentId] as $member) {
        echo '<article class="member-card"><div class="member-avatar">' . e(mb_substr($member['first_name'], 0, 1, 'UTF-8')) . '</div><div><strong>' . e($member['first_name'].' '.$member['last_name']) . '</strong><div class="muted">@' . e($member['username']) . '</div><span class="active">عضو پذیرفته‌شده</span></div></article>';
        render_team_cards((int)$member['id'], $children);
    }
    echo '</div>';
}
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>پروفایل همکاران | SHADOW-X</title><link rel="stylesheet" href="assets/style.css">
<style>
body{background:radial-gradient(ellipse at 10% 5%,#32106b 0,transparent 35%),#070714;color:#f5efff}
.wrap{max-width:980px}.team-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
.invite-btn{display:inline-block;background:linear-gradient(120deg,#7b20e8,#3910a0);padding:12px 18px;border-radius:14px;color:white;text-decoration:none;border:1px solid #a66aff}
.profile-card,.member-card{background:linear-gradient(145deg,#191333,#0b1021);border:1px solid #6337a6;border-radius:18px;padding:18px;box-shadow:0 0 24px #7026d522}
.profile-row{display:flex;gap:16px;align-items:center;flex-wrap:wrap}.avatar{width:100px;height:100px;border-radius:25px;display:grid;place-items:center;font-size:42px;background:linear-gradient(135deg,#6823bf,#10152b);border:2px solid #a66aff}
.muted{color:#b6a8d1;font-size:13px;margin:6px 0}.team-children{margin:14px 0 0 22px;padding-right:18px;border-right:2px solid #6b3db5;display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:12px}
.member-card{display:flex;gap:12px;align-items:center}.member-avatar{width:54px;height:54px;flex:0 0 54px;border-radius:16px;display:grid;place-items:center;background:#29184c;border:1px solid #8a51d4;font-size:24px}
.active{display:inline-block;color:#83ffc0;font-size:11px;margin-top:5px}.empty{color:#b9aaca;border:1px dashed #634b82;border-radius:14px;padding:18px;text-align:center}
.invite-output{direction:ltr;word-break:break-all;background:#090b18;padding:12px;border-radius:10px;color:#cbb3ff}
</style></head><body><main class="wrap">
<header class="top team-head"><div class="logo">SHADOW-X / TEAM</div><a class="small-link" href="volunteer_logout.php">خروج</a></header>
<section class="panel">
<div class="team-head"><h1>پروفایل همکاران</h1><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="create_invite"><button class="invite-btn" type="submit">＋ افزودن همکار</button></form></div>
<?php if ($message): ?><p class="success"><?= e($message) ?></p><div class="invite-output" id="inviteUrl"><?= e($inviteUrl) ?></div><button type="button" onclick="navigator.clipboard.writeText(document.getElementById('inviteUrl').textContent).then(()=>alert('کپی شد'))">کپی لینک دعوت</button><?php endif; ?>
<article class="profile-card"><div class="profile-row"><div class="avatar">👑</div><div><h2><?= e($volunteer['first_name'].' '.$volunteer['last_name']) ?></h2><div class="muted">@<?= e($volunteer['username']) ?></div><div class="muted">پروفایل اصلی همکار SHADOW-X</div><p><?= e($volunteer['city']) ?> · <?= e($volunteer['country']) ?></p></div></div><p><a class="small-link" href="samples.php">نمونه‌ها</a> · <a class="small-link" href="reports.php">گزارش‌ها</a></p></article>
<h2>همکاران زیرمجموعه</h2>
<?php if (empty($children[$myId])): ?><div class="empty">هنوز همکاری دعوت‌شده‌ای ثبت نشده است. با «افزودن همکار» لینک دعوت بسازید.</div><?php else: render_team_cards($myId, $children); endif; ?>
<?php if (!empty($pendingInvites)): ?><h3>جایگاه‌های دعوت در انتظار</h3><div class="team-children"><?php foreach ($pendingInvites as $pending): ?><article class="member-card"><div class="member-avatar">＋</div><div><strong>همکار جدید</strong><div class="muted">در انتظار ثبت‌نام و رضایت فرد</div><span style="color:#ffd36b;font-size:11px">دعوت ارسال‌شده · هنوز عضو نیست</span></div></article><?php endforeach; ?></div><?php endif; ?>
<p class="muted">فقط افرادی در این درخت نمایش داده می‌شوند که از طریق دعوت ثبت‌نام کرده و پیوستن به گروه را تأیید کرده باشند.</p>
</section></main></body></html>