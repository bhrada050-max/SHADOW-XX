<?php
require_once __DIR__ . '/../app/includes/functions.php';
$ok = isset($_GET['ok']);
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>سامانه همکاری SHADOW-X</title>
<style>
input, select, button{font-family:Tahoma,Arial,sans-serif;font-variant-numeric:lining-nums;}
input[type="tel"],input[name="phone"]{direction:ltr;text-align:left;}
*{box-sizing:border-box}
body{margin:0;background:#07111f;color:#edf5ff;font-family:Tahoma;line-height:1.9}
.wrap{max-width:680px;margin:auto;padding:18px}
header{padding:18px 0;border-bottom:1px solid #243e58}
.logo{font-size:25px;font-weight:bold}.logo span{color:#32c5ff}
.hero{text-align:center;padding:30px 8px 18px}
.hero h1{font-size:25px}.hero p{color:#a7bad0;font-size:14px}
.panel{background:#0e1e30;border:1px solid #243e58;border-radius:16px;padding:20px;margin-top:18px}
label{display:block;font-size:13px;margin:13px 0 5px;color:#c5d5e5}
input,select{width:100%;padding:13px;background:#081522;border:1px solid #34516c;border-radius:9px;color:white;font-size:15px}
select option{background:#081522;color:white}
.hint{font-size:11px;color:#91a9c1;margin:4px 0}
button{width:100%;padding:14px;border:0;border-radius:10px;background:#0b9ccc;color:white;font-size:16px;font-weight:bold;margin-top:18px}
.consent{display:flex;gap:9px;font-size:12px;color:#b5c8dc;align-items:flex-start}
.consent input{width:18px;margin-top:6px}
.notice{font-size:12px;color:#a8bfd5;background:#0a1928;padding:13px;border-radius:10px;margin-top:15px}
.success{color:#9df2c9;background:#123d32;padding:12px;border-radius:10px}
footer{text-align:center;color:#718ba5;font-size:11px;padding:25px}
</style>
</head>
<body>
<div class="wrap">
<header><div class="logo">SHADOW<span>-X</span></div></header>

<section class="hero">
<h1>سامانه همکاری SHADOW-X</h1>
<p>فرم ثبت درخواست همکاری داوطلبانه</p>
</section>

<section class="panel">
<h2>فرم ثبت‌نام همکاری</h2>

<?php if ($ok): ?>
<p class="success">درخواست شما ثبت شد.</p>
<?php endif; ?>

<form method="post" action="register.php">
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

<label>نام</label>
<input name="first_name" maxlength="80" autocomplete="given-name" required>

<label>نام خانوادگی</label>
<input name="last_name" maxlength="80" autocomplete="family-name" required>

<label>کشور</label>
<select name="country" id="country" required>
<option value="">کشور را انتخاب کنید</option>
<option>ایران</option>
<option>آلمان</option>
<option>آمریکا</option>
<option>ترکیه</option>
<option>کانادا</option>
<option>بریتانیا</option>
<option>فرانسه</option>
<option>ایتالیا</option>
<option>اسپانیا</option>
<option>هلند</option>
<option>سوئد</option>
<option>نروژ</option>
<option>سوئیس</option>
<option>عراق</option>
<option>افغانستان</option>
<option>امارات</option>
<option>عربستان</option>
<option>پاکستان</option>
<option>هند</option>
<option>استرالیا</option>
</select>

<label>شهر</label>
<input name="city" maxlength="100" placeholder="نام شهر خود را وارد کنید" required>

<label>محله (اختیاری)</label>
<input name="neighborhood" maxlength="100" placeholder="نام محله">

<label>شماره تلفن</label>
<div id="dialCode" class="hint">ابتدا کشور را انتخاب کنید.</div>
<input name="phone" type="tel" inputmode="numeric" dir="ltr" lang="en" maxlength="14"
       placeholder="مثلاً 9336523356" required>
<p class="hint">شماره را بدون صفر ابتدایی وارد کنید؛ مانند 9336523356</p>

<label>نام کاربری انگلیسی</label>
<input name="username" type="text" minlength="3" maxlength="40"
       pattern="[A-Za-z0-9._@-]{3,40}" autocomplete="off" autocorrect="off"
       autocapitalize="none" spellcheck="false" dir="ltr" required>
<p class="hint">فقط حروف انگلیسی، عدد و نقطه یا خط تیره؛ حداقل ۳ کاراکتر.</p>

<label>رمز عبور</label>
<input name="password" type="password" minlength="4" maxlength="72"
       pattern="[A-Za-z0-9@._-]{4,72}" autocomplete="new-password"
       dir="ltr" required>
<p class="hint">حداقل ۴ کاراکتر انگلیسی یا عدد؛ مثلاً momhamadoppp</p>


<label class="consent">
<input type="checkbox" name="consent" value="1" required>
<span>اطلاع دارم که اطلاعات واردشده برای مدیریت درخواست همکاری ذخیره می‌شود. همچنین نشانی IP اتصال هنگام ثبت‌نام برای امنیت سامانه ثبت شده و فقط مدیر مجاز آن را مشاهده می‌کند. با ثبت اطلاعات موافقم.</span>
</label>

<button type="submit">ثبت درخواست همکاری</button>
</form>


</section>

<section class="panel" style="text-align:center">
<p>قبلاً ثبت‌نام کرده‌اید؟</p>
<a href="volunteer_login.php"
   style="display:block;padding:12px;background:#0b9ccc;color:white;border-radius:10px;text-decoration:none">
ورود داوطلب‌ها
</a>
</section>

<footer>SHADOW-X | سامانه همکاری</footer>
</div>

<script>
const codes = {
'ایران':'+98','آلمان':'+49','آمریکا':'+1','ترکیه':'+90',
'کانادا':'+1','بریتانیا':'+44','فرانسه':'+33','ایتالیا':'+39',
'اسپانیا':'+34','هلند':'+31','سوئد':'+46','نروژ':'+47',
'سوئیس':'+41','عراق':'+964','افغانستان':'+93','امارات':'+971',
'عربستان':'+966','پاکستان':'+92','هند':'+91','استرالیا':'+61'
};
document.getElementById('country').addEventListener('change', function(){
    document.getElementById('dialCode').textContent =
        codes[this.value] ? 'کد کشور: ' + codes[this.value] : 'ابتدا کشور را انتخاب کنید.';
});

const phoneInput = document.querySelector('input[name="phone"]');

phoneInput.addEventListener('input', function () {
    const persian = '۰۱۲۳۴۵۶۷۸۹';
    const arabic = '٠١٢٣٤٥٦٧٨٩';

    this.value = this.value.replace(/[۰-۹٠-٩]/g, function(ch) {
        let n = persian.indexOf(ch);
        if (n === -1) n = arabic.indexOf(ch);
        return String(n);
    });
});

</script>
</body>
</html>
