<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

verify_csrf();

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
$consent = isset($_POST['consent']);

if (
    $first === '' || $last === '' || $city === '' ||
    !isset($countries[$country]) || !$consent ||
    mb_strlen($first) > 80 || mb_strlen($last) > 80 ||
    mb_strlen($city) > 100 || mb_strlen($neighborhood) > 100
) {
    http_response_code(400);
    exit('اطلاعات ناقص یا نامعتبر است.');
}

if (!preg_match('/^[A-Za-z0-9._@-]{3,40}$/', $username)) {
    http_response_code(400);
    exit('نام کاربری دریافتی معتبر نیست. مقدار دریافتی: [' .
        htmlspecialchars($username, ENT_QUOTES, 'UTF-8') . ']');
}

if (!preg_match('/^[A-Za-z0-9@._-]{4,72}$/', $password)) {
    http_response_code(400);
    exit('رمز باید حداقل ۴ کاراکتر انگلیسی یا عدد باشد.');
}

$map = [
    '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4',
    '۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
    '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4',
    '٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9'
];

$phoneInput = strtr($phoneInput, $map);
$digits = preg_replace('/[\s\-\(\)]/u', '', $phoneInput);

if (!preg_match('/^[0-9]{6,14}$/', $digits) || $digits[0] === '0') {
    http_response_code(400);
    exit('شماره را بدون صفر ابتدایی و فقط با ارقام وارد کنید.');
}

$phone = $countries[$country] . $digits;
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

try {
    $stmt = $pdo->prepare(
        'INSERT INTO registrations
        (first_name,last_name,username,password_hash,country,phone,email,
         consent_privacy,location_lat,location_lon,location_consent,city,neighborhood)
        VALUES (?,?,?,?,?,?,NULL,1,NULL,NULL,0,?,?)'
    );

    $stmt->execute([
        $first,
        $last,
        $username,
        $passwordHash,
        $country,
        $phone,
        $city,
        $neighborhood !== '' ? $neighborhood : null
    ]);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        http_response_code(409);
        exit('این نام کاربری قبلاً ثبت شده است. نام دیگری انتخاب کنید.');
    }

    http_response_code(500);
    exit('ثبت اطلاعات انجام نشد. لطفاً بعداً تلاش کنید.');
}

header('Location: index.php?ok=1');
exit;
