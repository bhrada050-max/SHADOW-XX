<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/functions.php';

if (empty($_SESSION['volunteer_id'])) {
    header('Location: volunteer_login.php');
    exit;
}
$myId = (int)$_SESSION['volunteer_id'];
$accountStmt = $pdo->prepare('SELECT id, first_name, last_name, username, country, city, bio FROM registrations WHERE id = ? LIMIT 1');
$accountStmt->execute([$myId]);
$account = $accountStmt->fetch();
if (!$account) {
    unset($_SESSION['volunteer_id'], $_SESSION['volunteer_username']);
    header('Location: volunteer_login.php');
    exit;
}

$teamStmt = $pdo->prepare('SELECT id, room_code FROM collaboration_teams WHERE owner_registration_id = ? LIMIT 1');
$teamStmt->execute([$myId]);
$team = $teamStmt->fetch();
if (!$team) {
    $code = strtoupper(substr(bin2hex(random_bytes(6)), 0, 10));
    $make = $pdo->prepare('INSERT INTO collaboration_teams (owner_registration_id, room_code) VALUES (?, ?)');
    $make->execute([$myId, $code]);
    $team = ['id' => (int)$pdo->lastInsertId(), 'room_code' => $code];
}
$teamId = (int)$team['id'];
$notice = (string)($_SESSION['room_notice'] ?? '');
unset($_SESSION['room_notice']);
$inviteUrl = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    try {
        if ($action === 'create_invite') {
            $token = bin2hex(random_bytes(24));
            $save = $pdo->prepare('INSERT INTO collaborator_invites (inviter_registration_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 7 DAY))');
            $save->execute([$myId, hash('sha256', $token)]);
            $_SESSION['room_invite_url'] = 'https://shadow-xx.ethiodeploy.app/?invite=' . $token;
            $_SESSION['room_notice'] = 'لینک دعوت ساخته شد و ۷ روز اعتبار دارد.';
        } elseif ($action === 'join_room') {
            $code = strtoupper(trim((string)($_POST['room_code'] ?? '')));
            if (!preg_match('/^[A-F0-9]{10}$/', $code)) {
                throw new RuntimeException('شناسه میز باید ۱۰ نویسه انگلیسی و عددی باشد.');
            }
            $find = $pdo->prepare('SELECT id, owner_registration_id FROM collaboration_teams WHERE room_code = ? LIMIT 1');
            $find->execute([$code]);
            $target = $find->fetch();
            if (!$target) throw new RuntimeException('میزی با این شناسه پیدا نشد.');
            if ((int)$target['owner_registration_id'] === $myId) throw new RuntimeException('این میز متعلق به حساب خودت است.');
            $existing = $pdo->prepare('SELECT id, status, expires_at FROM team_memberships WHERE team_id = ? AND registration_id = ? LIMIT 1');
            $existing->execute([(int)$target['id'], $myId]);
            $membership = $existing->fetch();
            if ($membership && $membership['status'] === 'active' && strtotime($membership['expires_at']) > time()) {
                throw new RuntimeException('عضویت تو در این میز هنوز فعال است.');
            }
            $req = $pdo->prepare('SELECT id, status FROM team_join_requests WHERE team_id = ? AND registration_id = ? LIMIT 1');
            $req->execute([(int)$target['id'], $myId]);
            $oldRequest = $req->fetch();
            if ($oldRequest && $oldRequest['status'] === 'pending') {
                throw new RuntimeException('درخواست قبلی هنوز در انتظار بررسی صاحب میز است.');
            }
            if ($oldRequest) {
                $reset = $pdo->prepare("UPDATE team_join_requests SET status='pending', created_at=NOW(), decided_at=NULL WHERE id=?");
                $reset->execute([(int)$oldRequest['id']]);
            } else {
                $add = $pdo->prepare("INSERT INTO team_join_requests (team_id, registration_id, status) VALUES (?, ?, 'pending')");
                $add->execute([(int)$target['id'], $myId]);
            }
            $_SESSION['room_notice'] = 'درخواست عضویت برای صاحب میز فرستاده شد. پس از تأیید، عضویت ۶۰روزه فعال می‌شود.';
        } elseif ($action === 'decide_request') {
            $requestId = filter_var($_POST['request_id'] ?? null, FILTER_VALIDATE_INT);
            $decision = (string)($_POST['decision'] ?? '');
            if (!$requestId || !in_array($decision, ['approve','reject'], true)) throw new RuntimeException('درخواست معتبر نیست.');
            $pdo->beginTransaction();
            $lock = $pdo->prepare('SELECT id, team_id, registration_id, status FROM team_join_requests WHERE id = ? FOR UPDATE');
            $lock->execute([$requestId]);
            $request = $lock->fetch();
            if (!$request || (int)$request['team_id'] !== $teamId || $request['status'] !== 'pending') {
                $pdo->rollBack();
                throw new RuntimeException('این درخواست وجود ندارد یا قبلاً بررسی شده است.');
            }
            if ($decision === 'approve') {
                $approve = $pdo->prepare("UPDATE team_join_requests SET status='approved', decided_at=NOW() WHERE id=?");
                $approve->execute([$requestId]);
                $member = $pdo->prepare("INSERT INTO team_memberships (team_id, registration_id, status, joined_at, expires_at) VALUES (?, ?, 'active', NOW(), DATE_ADD(NOW(), INTERVAL 60 DAY)) ON DUPLICATE KEY UPDATE status='active', joined_at=NOW(), expires_at=DATE_ADD(NOW(), INTERVAL 60 DAY), left_at=NULL");
                $member->execute([$teamId, (int)$request['registration_id']]);
            } else {
                $reject = $pdo->prepare("UPDATE team_join_requests SET status='rejected', decided_at=NOW() WHERE id=?");
                $reject->execute([$requestId]);
            }
            $pdo->commit();
            $_SESSION['room_notice'] = $decision === 'approve' ? 'درخواست تأیید شد؛ عضویت ۶۰روزه فعال شد.' : 'درخواست رد شد.';
        } elseif ($action === 'leave_room') {
            $membershipId = filter_var($_POST['membership_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$membershipId) throw new RuntimeException('عضویت معتبر نیست.');
            $leave = $pdo->prepare("UPDATE team_memberships SET status='left', left_at=NOW() WHERE id=? AND registration_id=? AND status='active'");
            $leave->execute([$membershipId, $myId]);
            $_SESSION['room_notice'] = $leave->rowCount() ? 'از میز خارج شدی.' : 'عضویت فعال پیدا نشد.';
        } elseif ($action === 'set_password') {
            $newPassword = (string)($_POST['new_password'] ?? '');
            $newUsername = trim((string)($_POST['new_username'] ?? ''));
            if (!preg_match('/^[A-Za-z0-9_]{4,40}$/', $newUsername)) throw new RuntimeException('نام کاربری باید ۴ تا ۴۰ نویسه و فقط شامل حروف انگلیسی، عدد یا زیرخط باشد.');
            if (strlen($newPassword) < 8 || strlen($newPassword) > 100) throw new RuntimeException('رمز باید حداقل ۸ نویسه باشد.');
            $savePassword = $pdo->prepare('UPDATE registrations SET username=?, password_hash=? WHERE id=?');
            $savePassword->execute([$newUsername, password_hash($newPassword, PASSWORD_DEFAULT), $myId]);
            $_SESSION['volunteer_username'] = $newUsername;
            $_SESSION['room_notice'] = 'نام کاربری و رمز عبور حساب ذخیره شد.';
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $_SESSION['room_notice'] = $e instanceof RuntimeException ? $e->getMessage() : 'عملیات انجام نشد؛ لطفاً دوباره تلاش کن.';
        if (!$e instanceof RuntimeException) error_log('SHADOW-X room action: ' . $e->getMessage());
    }
    header('Location: volunteer_dashboard.php');
    exit;
}
$inviteUrl = (string)($_SESSION['room_invite_url'] ?? '');
unset($_SESSION['room_invite_url']);

$expire = $pdo->prepare("UPDATE team_memberships SET status='expired' WHERE team_id=? AND status='active' AND expires_at<=NOW()");
$expire->execute([$teamId]);
$requestsStmt = $pdo->prepare("SELECT q.id, q.created_at, r.first_name, r.last_name, r.username FROM team_join_requests q JOIN registrations r ON r.id=q.registration_id WHERE q.team_id=? AND q.status='pending' ORDER BY q.created_at ASC");
$requestsStmt->execute([$teamId]);
$requests = $requestsStmt->fetchAll();
$membersStmt = $pdo->prepare("SELECT m.id AS membership_id, m.expires_at, r.first_name, r.last_name, r.username FROM team_memberships m JOIN registrations r ON r.id=m.registration_id WHERE m.team_id=? AND m.status='active' AND m.expires_at>NOW() ORDER BY m.joined_at ASC");
$membersStmt->execute([$teamId]);
$members = $membersStmt->fetchAll();
$myRoomsStmt = $pdo->prepare("SELECT m.id AS membership_id, m.expires_at, t.room_code, r.first_name, r.last_name FROM team_memberships m JOIN collaboration_teams t ON t.id=m.team_id JOIN registrations r ON r.id=t.owner_registration_id WHERE m.registration_id=? AND m.status='active' AND m.expires_at>NOW() ORDER BY m.joined_at DESC");
$myRoomsStmt->execute([$myId]);
$myRooms = $myRoomsStmt->fetchAll();
$sentRequestsStmt = $pdo->prepare("SELECT q.status, q.created_at, t.room_code, r.first_name, r.last_name FROM team_join_requests q JOIN collaboration_teams t ON t.id=q.team_id JOIN registrations r ON r.id=t.owner_registration_id WHERE q.registration_id=? AND q.status='pending' ORDER BY q.created_at DESC");
$sentRequestsStmt->execute([$myId]);
$sentRequests = $sentRequestsStmt->fetchAll();
$initial = mb_substr($account['first_name'], 0, 1, 'UTF-8');
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>میز همکاری من | SHADOW-X</title><link rel="stylesheet" href="assets/style.css">
<style>
body{background:radial-gradient(ellipse at 12% 8%,#32106b 0,transparent 35%),#070714;color:#f5efff}
.wrap{width:min(980px,94%);max-width:980px}.room-card{background:linear-gradient(145deg,#191333,#0b1021);border:1px solid #6337a6;border-radius:18px;padding:18px;margin:12px 0}
.room-code{font-size:25px;letter-spacing:3px;text-align:center;direction:ltr;background:#090b18;padding:16px;border-radius:12px;color:#cbb3ff;user-select:all}
.muted{color:#b6a8d1;font-size:13px;line-height:1.9}.member{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;border:1px solid #48366a;border-radius:12px;padding:12px;margin:8px 0}
.member form{margin:0}.member button{width:auto;margin:0}.actions{display:flex;gap:8px;flex-wrap:wrap}.actions form{margin:0}.actions button{width:auto}
</style></head>
<body><main class="wrap">
<header class="top"><div class="logo">SHADOW-X / MY ROOM</div><nav class="actions" aria-label="ناوبری"><a class="small-link" href="index.php">صفحه اصلی</a><a class="small-link" href="volunteer_logout.php">خروج از حساب</a></nav></header>
<section class="panel">
<h1>میز همکاری من</h1><p>سلام <?= e($account['first_name']) ?>؛ این میز متعلق به حساب توست و فقط خودت درخواست‌های عضویت آن را تأیید یا رد می‌کنی.</p>
<?php if ($notice !== ''): ?><p class="success" role="status"><?= e($notice) ?></p><?php endif; ?>
<div class="room-card"><strong>شناسه میز من</strong><p class="muted">برای ارسال درخواست عضویت می‌توانی این شناسه را به دیگران بدهی. شناسه به‌تنهایی اجازه ورود نمی‌دهد.</p><div class="room-code" id="roomCode"><?= e($team['room_code']) ?></div><button type="button" onclick="copyText('roomCode','roomCopy')">کپی شناسه میز</button><p class="muted" id="roomCopy" role="status"></p></div>
<div class="room-card"><h2>دعوت مستقیم</h2><p class="muted">لینک را برای فردی بفرست که خودش مایل به ثبت‌نام و درخواست عضویت است. پس از ثبت‌نام، درخواست برای تو می‌آید و فقط تو می‌توانی تأییدش کنی.</p><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="create_invite"><button type="submit">ساخت لینک دعوت مستقیم</button></form>
<?php if ($inviteUrl !== ''): ?><div class="room-code" style="font-size:14px;letter-spacing:0" id="inviteLink"><?= e($inviteUrl) ?></div><button type="button" onclick="copyText('inviteLink','inviteCopy')">کپی لینک دعوت</button><p class="muted" id="inviteCopy"></p><?php endif; ?></div>
<div class="room-card"><h2>ورود به میز دیگر</h2><p class="muted">شناسه میز را وارد کن تا درخواستت برای صاحب همان میز ارسال شود.</p><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="join_room"><label>شناسه میز</label><input name="room_code" minlength="10" maxlength="10" pattern="[A-Fa-f0-9]{10}" required><button type="submit">درخواست عضویت</button></form></div>
<div class="room-card"><h2>درخواست‌های عضویت میز من</h2>
<?php if (!$requests): ?><p class="muted">درخواستی در انتظار نیست.</p><?php else: foreach ($requests as $req): ?><div class="member"><div><strong><?= e($req['first_name'].' '.$req['last_name']) ?></strong><div class="muted">@<?= e($req['username']) ?> · <?= e($req['created_at']) ?></div></div><div class="actions"><?php foreach (['approve'=>'تأیید','reject'=>'رد'] as $decision=>$label): ?><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="decide_request"><input type="hidden" name="request_id" value="<?= (int)$req['id'] ?>"><input type="hidden" name="decision" value="<?= e($decision) ?>"><button type="submit"><?= e($label) ?></button></form><?php endforeach; ?></div></div><?php endforeach; endif; ?></div>
<div class="room-card"><h2>اعضای میز من</h2>
<?php if (!$members): ?><p class="muted">هنوز عضوی تأیید نشده است.</p><?php else: foreach ($members as $member): ?><div class="member"><div><strong><?= e($member['first_name'].' '.$member['last_name']) ?></strong><div class="muted">@<?= e($member['username']) ?> · اعتبار تا <?= e(date('Y/m/d',strtotime($member['expires_at']))) ?></div></div></div><?php endforeach; endif; ?></div>
<div class="room-card"><h2>درخواست‌های عضویت ارسال‌شده</h2>
<?php if (!$sentRequests): ?><p class="muted">درخواست در انتظار بررسی نداری.</p><?php else: foreach ($sentRequests as $sent): ?><div class="member"><div><strong>میز <?= e($sent['room_code']) ?></strong><div class="muted">صاحب میز: <?= e($sent['first_name'].' '.$sent['last_name']) ?> · درخواست در <?= e($sent['created_at']) ?></div><span class="muted">در انتظار تصمیم صاحب میز</span></div></div><?php endforeach; endif; ?></div>
<div class="room-card"><h2>میزهایی که عضو آن‌ها هستم</h2>
<?php if (!$myRooms): ?><p class="muted">عضو میز دیگری نیستی.</p><?php else: foreach ($myRooms as $room): ?><div class="member"><div><strong>میز <?= e($room['room_code']) ?></strong><div class="muted">صاحب میز: <?= e($room['first_name'].' '.$room['last_name']) ?> · اعتبار تا <?= e(date('Y/m/d',strtotime($room['expires_at']))) ?></div></div><form method="post" onsubmit="return confirm('از این میز خارج می‌شوی. ادامه می‌دهی؟')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="leave_room"><input type="hidden" name="membership_id" value="<?= (int)$room['membership_id'] ?>"><button type="submit">خروج از میز</button></form></div><?php endforeach; endif; ?></div>
<div class="room-card"><h2>تنظیم رمز عبور</h2><p class="muted">اگر با لینک یک‌بارمصرف وارد حساب قدیمی شده‌ای، اینجا برای ورودهای بعدی رمز تعیین کن.</p><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="set_password"><label>نام کاربری</label><input name="new_username" minlength="4" maxlength="40" pattern="[A-Za-z0-9_]+" value="<?= e($account['username']) ?>" required><label>رمز جدید</label><input type="password" name="new_password" minlength="8" maxlength="100" required><button type="submit">ذخیره نام کاربری و رمز</button></form></div>
</section></main>
<script>
async function copyText(id,statusId){const node=document.getElementById(id);const status=document.getElementById(statusId);const value=node?.textContent?.trim()||'';if(!value||!status)return;try{if(navigator.clipboard&&window.isSecureContext){await navigator.clipboard.writeText(value);}else{const field=document.createElement('textarea');field.value=value;field.setAttribute('readonly','');field.style.position='fixed';field.style.opacity='0';document.body.appendChild(field);field.select();const copied=document.execCommand('copy');field.remove();if(!copied)throw new Error('copy_failed');}status.textContent='با موفقیت کپی شد.';}catch(e){status.textContent='کپی خودکار در این مرورگر در دسترس نیست؛ متن را انتخاب و کپی کن.';}}
</script></body></html>