<?php
require_once __DIR__ . '/../app/includes/functions.php';
require_once __DIR__ . '/../app/config/database.php';

function registration_fail(string $message): never {
    $_SESSION['register_error'] = $message;
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}
$sentCsrf = $_POST['csrf'] ?? '';
if (!is_string($sentCsrf) || !hash_equals($_SESSION['csrf'] ?? '', $sentCsrf)) {
    registration_fail('اعتبار فرم منقضی شده است؛ صفحه را تازه‌سازی کنید و دوباره بفرستید.');
}

$countries = [
    'ایران' => '+98', 'آلمان' => '+49', 'آمریکا' => '+1',
    'ترکیه' => '+90', 'کانادا' => '+1', 'بریتانیا' => '+44',
    'فرانسه' => '+33', 'ایتالیا' => '+39', 'اسپانیا' => '+34',
    'هلند' => '+31', 'سوئد' => '+46', 'نروژ' => '+47',
    'سوئیس' => '+41', 'عراق' => '+964', 'افغانستان' => '+93',
    'امارات' => '+971', 'عربستان' => '+966', 'پاکستان' => '+92',
    'هند' => '+91', 'استرالیا' => '+61'
];

$first = trim((string)($_POST['first_name'] ?? ''));
$last = trim((string)($_POST['last_name'] ?? ''));
$country = trim((string)($_POST['country'] ?? ''));
$city = trim((string)($_POST['city'] ?? ''));
$neighborhood = trim((string)($_POST['neighborhood'] ?? ''));
$phoneInput = trim((string)($_POST['phone'] ?? ''));
$username = trim((string)($_POST['username'] ?? ''));
$password = (string)($_POST['password'] ?? '');
$passwordHash = password_hash($password, PASSWORD_DEFAULT);
$consent = isset($_POST['consent']);
$locationConsent = isset($_POST['location_consent']);
$inviteToken = trim((string)($_POST['invite_token'] ?? ''));
$teamConsent = isset($_POST['team_consent']);
$inviterId = null;

if ($inviteToken !== '') {
    if (!preg_match('/^[a-f0-9]{48}$/', $inviteToken) || !$teamConsent) {
        registration_fail('برای پیوستن به گروه دعوت‌کننده، تأیید آگاهانه شما لازم است.');
    }
    $inviteStmt = $pdo->prepare(
        'SELECT id, inviter_registration_id FROM collaborator_invites
         WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1'
    );
    $inviteStmt->execute([hash('sha256', $inviteToken)]);
    $inviteRow = $inviteStmt->fetch();
    if (!$inviteRow) {
        registration_fail('لینک دعوت نامعتبر، منقضی یا قبلاً استفاده شده است.');
    }
    $inviterId = (int)$inviteRow['inviter_registration_id'];
}
$gpsLatInput = trim((string)($_POST['gps_lat'] ?? ''));
$gpsLonInput = trim((string)($_POST['gps_lon'] ?? ''));
$gpsAddressInput = trim((string)($_POST['gps_address'] ?? ''));

if ($first === '' || $last === '' || $city === '' || !isset($countries[$country]) || !$consent ||
    !preg_match('/^[A-Za-z0-9_]{4,40}$/', $username) || strlen($password) < 8 || strlen($password) > 100 ||
    mb_strlen($first) > 80 || mb_strlen($last) > 80 || mb_strlen($city) > 100 || mb_strlen($neighborhood) > 100) {
    registration_fail('اطلاعات ضروری ناقص یا نامعتبر است. نام، نام خانوادگی، کشور، شهر و تأیید قوانین را بررسی کنید.');
}

$map = [
    '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
    '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9'
];
$phoneInput = strtr($phoneInput, $map);
$digits = preg_replace('/[\s\-\(\)]/u', '', $phoneInput);
if (!preg_match('/^[0-9]{6,14}$/', $digits) || $digits[0] === '0') {
    registration_fail('شماره تلفن نامعتبر است؛ شماره را بدون صفر ابتدایی و فقط با ۶ تا ۱۴ رقم وارد کنید.');
}

$phone = $countries[$country] . $digits;

// Save only consent-based connection data and coarse, rounded coordinates (3 decimals).
$ipAddress = null;
$gpsLat = null;
$gpsLon = null;
$gpsAddress = null;
if ($locationConsent) {
    $remoteIp = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    if (filter_var($remoteIp, FILTER_VALIDATE_IP)) {
        $ipAddress = $remoteIp;
    }
    if ($gpsAddressInput !== '' && mb_strlen($gpsAddressInput, 'UTF-8') <= 500) {
        $gpsAddress = $gpsAddressInput;
    }
    if ($gpsLatInput !== '' && $gpsLonInput !== '' &&
        is_numeric($gpsLatInput) && is_numeric($gpsLonInput)) {
        $latValue = (float)$gpsLatInput;
        $lonValue = (float)$gpsLonInput;
        if ($latValue >= -90 && $latValue <= 90 && $lonValue >= -180 && $lonValue <= 180) {
            $gpsLat = number_format(round($latValue, 3), 3, '.', '');
            $gpsLon = number_format(round($lonValue, 3), 3, '.', '');
        }
    }
}

try {
    $pdo->beginTransaction();
    if ($inviterId !== null) {
        $lockInvite = $pdo->prepare('SELECT id FROM collaborator_invites WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() FOR UPDATE');
        $lockInvite->execute([hash('sha256', $inviteToken)]);
        if (!$lockInvite->fetch()) {
            $pdo->rollBack();
            registration_fail('این لینک دعوت همین حالا استفاده شده یا اعتبارش تمام شده است.');
        }
    }

    $stmt = $pdo->prepare(
        'INSERT INTO registrations
        (first_name,last_name,username,password_hash,country,phone,email,consent_privacy,city,neighborhood,location_consent,registration_ip,gps_lat_approx,gps_lon_approx,gps_address,invited_by_registration_id)
        VALUES (?,?,?,?,?,?,NULL,1,?,?,?,?,?,?,?,?)'
    );
    $stmt->execute([$first,$last,$username,$passwordHash,$country,$phone,$city,$neighborhood !== '' ? $neighborhood : null,$locationConsent ? 1 : 0,$ipAddress,$gpsLat,$gpsLon,$gpsAddress,$inviterId]);
    $newRegistrationId = (int)$pdo->lastInsertId();

    // Every account gets its own room; the room code is an identifier, not an access password.
    $ownRoomCode = strtoupper(substr(bin2hex(random_bytes(6)), 0, 10));
    $makeOwnRoom = $pdo->prepare('INSERT INTO collaboration_teams (owner_registration_id, room_code) VALUES (?, ?)');
    $makeOwnRoom->execute([$newRegistrationId, $ownRoomCode]);

    if ($inviterId !== null) {
        $findTeam = $pdo->prepare('SELECT id FROM collaboration_teams WHERE owner_registration_id = ? LIMIT 1');
        $findTeam->execute([$inviterId]);
        $teamId = $findTeam->fetchColumn();
        if (!$teamId) {
            $ownerRoomCode = strtoupper(substr(bin2hex(random_bytes(6)), 0, 10));
            $makeOwnerRoom = $pdo->prepare('INSERT INTO collaboration_teams (owner_registration_id, room_code) VALUES (?, ?)');
            $makeOwnerRoom->execute([$inviterId, $ownerRoomCode]);
            $teamId = (int)$pdo->lastInsertId();
        }
        $request = $pdo->prepare("INSERT INTO team_join_requests (team_id, registration_id, status) VALUES (?, ?, 'pending')");
        $request->execute([(int)$teamId, $newRegistrationId]);
        $useInvite = $pdo->prepare('UPDATE collaborator_invites SET used_at = NOW() WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()');
        $useInvite->execute([hash('sha256', $inviteToken)]);
        if ($useInvite->rowCount() !== 1) {
            throw new RuntimeException('Invitation was already used.');
        }
    }
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    if (!$e instanceof PDOException) {
        error_log('SHADOW-X invitation registration error: ' . $e->getMessage());
        registration_fail('ثبت‌نام از طریق دعوت انجام نشد؛ لطفاً دوباره تلاش کنید.');
    }
    if ($e->getCode() === '23000') {
        registration_fail('این نام کاربری قبلاً ثبت شده است؛ یک نام کاربری دیگر انتخاب کنید.');
    }
    error_log('SHADOW-X registration database error: ' . $e->getMessage());
    $state = (string)$e->getCode();
    if ($state === '42S02') {
        registration_fail('جدول ثبت‌نام در پایگاه‌داده وجود ندارد؛ فایل database.sql و سپس database-migration.sql باید روی دیتابیس درست اجرا شوند.');
    }
    if ($state === '42S22') {
        registration_fail('ساختار پایگاه‌داده قدیمی است و ستون‌های لازم را ندارد؛ database-migration.sql را اجرا کنید.');
    }
    registration_fail('ثبت‌نام به‌دلیل خطای پایگاه‌داده انجام نشد. تنظیمات DB_HOST، DB_NAME، DB_USER و DB_PASS در هاست و دسترسی کاربر دیتابیس را بررسی کنید.');
}

header('Location: volunteer_login.php?registered=1');
exit;
