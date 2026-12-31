<?php
require_once __DIR__ . '/../app/includes/functions.php';
$ok = isset($_GET['ok']);
$registerError = (string)($_SESSION['register_error'] ?? '');
$inviteToken = trim((string)($_GET['invite'] ?? ''));
$validInvite = preg_match('/^[a-f0-9]{48}$/', $inviteToken) === 1;
unset($_SESSION['register_error']);
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow, noarchive, nosnippet">
<title>سامانه همکاری SHADOW-X</title>
<link rel="stylesheet" href="assets/style.css">
<style>
input,select,button{font-family:Tahoma,Arial,sans-serif;font-variant-numeric:lining-nums}
input[type="tel"],input[name="phone"]{direction:ltr;text-align:left}
body{background:#07111f;color:#edf5ff}
.wrap{max-width:720px}
header{padding:18px 0;border-bottom:1px solid #243e58}
.logo{font-size:25px;font-weight:bold}.logo span{color:#32c5ff}
.hero{text-align:center;padding:30px 8px 18px}
.hero p{color:#a7bad0;font-size:14px}
label{display:block;font-size:13px;margin:13px 0 5px;color:#c5d5e5}
.hint{font-size:11px;color:#91a9c1;margin:4px 0}
.consent{display:flex;gap:9px;font-size:12px;color:#b5c8dc;align-items:flex-start}
.consent input{width:18px;margin-top:6px}
.location-card{margin:18px 0;padding:16px;border:1px solid #28617a;border-radius:15px;background:linear-gradient(145deg,#102b3c,#0b1724)}
.location-card h3{margin:0 0 8px;color:#8ce5ff;font-size:15px}
.location-status{font-size:12px;color:#a8c6d8;min-height:22px;margin:8px 0}
.location-consent{display:flex;gap:10px;align-items:flex-start;font-size:12px;line-height:2;color:#d0e2ed}
.location-consent input{width:19px;height:19px;flex:0 0 auto;margin-top:5px;accent-color:#42d7ff}
.location-note{font-size:11px;color:#91aabd;line-height:1.9}
.success{color:#9df2c9;background:#123d32;padding:12px;border-radius:10px}
body{position:relative;isolation:isolate;background:radial-gradient(ellipse at 15% 10%,#123b4d 0,transparent 36%),radial-gradient(ellipse at 90% 45%,#102b3e 0,transparent 38%),#050c16}
body:before{content:"";position:fixed;inset:-40%;z-index:-1;pointer-events:none;background:conic-gradient(from 0deg,transparent,#0b617055,transparent,#174c7955,transparent);filter:blur(75px);animation:ambient 28s linear infinite}
@keyframes ambient{to{transform:rotate(360deg)}}
.logo{letter-spacing:2px;text-shadow:0 0 22px #35caff55}
.hero{position:relative;overflow:hidden;border-color:#24617a;background:linear-gradient(135deg,#102b3cdd,#0a1725ee)}
.hero:after{content:"";position:absolute;width:190px;height:190px;border:1px solid #45d6ff33;border-radius:50%;left:-70px;top:-95px;box-shadow:0 0 0 22px #45d6ff0b,0 0 0 48px #45d6ff08;animation:orbit 12s ease-in-out infinite alternate}
@keyframes orbit{to{transform:translate(25px,22px) rotate(25deg)}}
.trust-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin:18px 0}
.trust-card{display:block;text-decoration:none;color:#e8f7ff;background:#0d2030;border:1px solid #28516a;border-radius:16px;padding:16px;text-align:center;transition:transform .25s,border-color .25s}
.trust-card:hover{transform:translateY(-4px);border-color:#45cfff}
.trust-icon{width:82px;height:82px;margin:0 auto 12px;border-radius:18px;display:grid;place-items:center;background:#f7fbff;border:1px solid #55d5ff88;box-shadow:0 0 24px #35caff22;overflow:hidden}
.trust-icon img{display:block;width:100%;height:100%;object-fit:contain;padding:7px}
.trust-card small{display:block;color:#a9c1d3;font-size:11px;line-height:1.8}
.footer-note{font-size:11px;color:#90a9bc;line-height:2;margin-top:12px}
footer{text-align:center;color:#718ba5;font-size:11px;padding:25px}
</style>
</head>
<body>
<div class="wrap">
<header><div class="logo">SHADOW<span>-X</span></div><div class="hint">سامانه مستقل ثبت درخواست همکاری و گزارش</div></header>
<section class="hero">
<div class="tag">SECURE COMMUNITY · SHADOW-X</div>
<h1>سامانه همکاری SHADOW-X</h1>
<p>فضایی برای ثبت درخواست همکاری، ارائه مستندات و پیگیری مسئولانه گزارش‌ها.</p>
<p class="footer-note">این سامانه مستقل است و وابستگی یا تأیید رسمی از سوی نهادهای انتظامی را ادعا نمی‌کند.</p>
</section>
<section class="panel">
<h2>فرم ثبت درخواست همکاری</h2>
<?php if ($registerError !== ''): ?>
<p class="error" role="alert"><?= e($registerError) ?></p>
<?php endif; ?>
<?php if ($ok): ?>
<p class="success" role="status">درخواست شما ثبت شد.</p>
<?php endif; ?>
<form method="post" action="register.php">
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<?php if ($validInvite): ?><input type="hidden" name="invite_token" value="<?= e($inviteToken) ?>"><?php endif; ?>
<label>نام</label>
<input name="first_name" maxlength="80" autocomplete="given-name" required>
<label>نام خانوادگی</label>
<input name="last_name" maxlength="80" autocomplete="family-name" required>
<label>کشور</label>
<select name="country" id="country" required>
<option value="">کشور را انتخاب کنید</option>
<option>ایران</option><option>آلمان</option><option>آمریکا</option><option>ترکیه</option>
<option>کانادا</option><option>بریتانیا</option><option>فرانسه</option><option>ایتالیا</option>
<option>اسپانیا</option><option>هلند</option><option>سوئد</option><option>نروژ</option>
<option>سوئیس</option><option>عراق</option><option>افغانستان</option><option>امارات</option>
<option>عربستان</option><option>پاکستان</option><option>هند</option><option>استرالیا</option>
</select>
<label>شهر</label>
<input name="city" maxlength="100" placeholder="نام شهر خود را وارد کنید" required>
<label>محله (اختیاری)</label>
<input name="neighborhood" maxlength="100" placeholder="نام محله">
<label>شماره تلفن</label>
<div id="dialCode" class="hint">ابتدا کشور را انتخاب کنید.</div>
<input name="phone" type="tel" inputmode="numeric" dir="ltr" lang="en" maxlength="14" placeholder="مثلاً 9336523356" required>
<p class="hint">شماره را بدون صفر ابتدایی وارد کنید؛ مانند 9336523356</p>
<div class="location-card"><h3>ساخت حساب کاربری</h3><p class="location-note">برای ورودهای بعدی، نام کاربری و رمز عبور خودت را انتخاب کن. اگر با لینک دعوت آمده‌ای، پس از ثبت‌نام درخواست عضویت برای صاحب میز فرستاده می‌شود.</p>
<label>نام کاربری</label><input name="username" minlength="4" maxlength="40" pattern="[A-Za-z0-9_]+" autocomplete="username" required>
<label>رمز عبور</label><input name="password" type="password" minlength="8" maxlength="100" autocomplete="new-password" required>
<p class="hint">نام کاربری فقط حروف انگلیسی، عدد و زیرخط؛ رمز حداقل ۸ نویسه.</p></div>
<section class="location-card">
<h3>🛡️ ثبت اختیاری اطلاعات اتصال</h3>
<p class="location-note">این گزینه اختیاری است. اگر رضایت بدهید و دکمه را بزنید، موقعیت تقریبی دستگاه فقط همان یک‌بار هنگام ثبت‌نام دریافت می‌شود و برای تبدیل مختصات به نام خیابان/محله به سرویس OpenStreetMap ارسال می‌شود. شماره پلاک و واحد ذخیره نمی‌شود. اطلاعات ثبت‌شده فقط در پنل مدیران مجاز نمایش داده می‌شود. می‌توانید برای لغو رضایت و حذف زودتر اطلاعات از پشتیبانی درخواست بدهید. در صورت تأیید همکاری، اطلاعات مکانی حداکثر تا ۶۰ روز نگهداری و سپس پاک می‌شود. موقعیت ذخیره‌شده گرد شده و برای تعیین پلاک یا نشانی خانه استفاده نمی‌شود. رد کردن این گزینه مانع ثبت‌نام نیست.</p>
<label class="location-consent"><input type="checkbox" id="locationConsent" name="location_consent" value="1"><span>با ثبت یک‌باره IP اتصال و موقعیت تقریبی دستگاه هنگام ثبت‌نام برای نمایش محدوده خیابان/محله به مدیران مجاز موافقم. می‌دانم برای تبدیل مختصات به نشانی، مختصات به OpenStreetMap ارسال می‌شود.</span></label>
<p id="locationStatus" class="location-status" role="status" aria-live="polite">این گزینه اختیاری است. پس از فعال‌کردن رضایت، دکمه دریافت موقعیت را بزنید.</p>
<button type="button" id="getLocationButton" style="background:#176b89;margin:8px 0">دریافت موقعیت و نشانی خیابان</button>
<input type="hidden" name="gps_lat" id="gpsLat" value="">
<input type="hidden" name="gps_lon" id="gpsLon" value="">
<input type="hidden" name="gps_address" id="gpsAddress" value="">
</section>
<?php if ($validInvite): ?>
<section class="location-card" style="border-color:#3a8b68">
<h3>دعوت همکاری SHADOW-X</h3>
<p class="location-note">این ثبت‌نام از طریق لینک دعوت یک همکار انجام می‌شود. فقط اگر خودت مایل هستی، گزینه زیر را تأیید کن؛ دعوت به‌تنهایی به معنی عضویت اجباری نیست.</p>
<label class="location-consent"><input type="checkbox" name="team_consent" value="1" required><span>با پیوستن به گروه همکار دعوت‌کننده موافقم.</span></label>
</section>
<?php endif; ?>
<label class="consent">
<input type="checkbox" name="consent" value="1" required>
<span>اطلاعاتی را که در این فرم وارد می‌کنم برای مدیریت درخواست همکاری ذخیره می‌شود. موقعیت تقریبی فقط در صورت انتخاب گزینه جداگانه و اجازه مرورگر دریافت می‌شود. اطلاعات فقط برای هدف اعلام‌شده و توسط افراد مجاز استفاده می‌شود.</span>
</label>
<button type="submit">ثبت درخواست همکاری</button>
</form>
</section>
<section class="panel" style="text-align:center">
<p>قبلاً حساب ساخته‌اید؟</p>
<a href="volunteer_login.php" style="display:block;padding:12px;background:#0b9ccc;color:white;border-radius:10px;text-decoration:none">ورود همکاران</a>
<p><a class="small-link" href="reports.php">ثبت گزارش یا شکایت</a> · <a class="small-link" href="rules.php">قوانین سایت</a></p>
</section>
<section class="panel">
<h2>مراجع و راهنمایی</h2>
<div class="trust-grid">
<a class="trust-card" href="https://enamad.ir/">
<span class="trust-icon"><img src="https://trustseal.enamad.ir/Content/Images/Star/star2.png" alt="تصویر نماد اعتماد الکترونیکی"></span><strong>نماد اعتماد الکترونیکی</strong>

</a>
<a class="trust-card" href="rules.php">
<span class="trust-icon" aria-hidden="true">📜</span><strong>قوانین و مقررات</strong>
<small>مشاهده ضوابط ثبت درخواست، حفظ حریم خصوصی و نحوه بررسی</small>
</a>
</div>
<p class="footer-note">SHADOW-X یک سامانه مستقل است و وابستگی یا تأیید رسمی از سوی نهادهای دولتی را ادعا نمی‌کند. گزارش‌های دارای جنبه کیفری باید از مسیرهای رسمی پیگیری شوند.</p>
</section>
<footer>SHADOW-X | سامانه مستقل همکاری و ثبت گزارش</footer>
</div>
<script>
const codes={'ایران':'+98','آلمان':'+49','آمریکا':'+1','ترکیه':'+90','کانادا':'+1','بریتانیا':'+44','فرانسه':'+33','ایتالیا':'+39','اسپانیا':'+34','هلند':'+31','سوئد':'+46','نروژ':'+47','سوئیس':'+41','عراق':'+964','افغانستان':'+93','امارات':'+971','عربستان':'+966','پاکستان':'+92','هند':'+91','استرالیا':'+61'};
document.getElementById('country').addEventListener('change',function(){document.getElementById('dialCode').textContent=codes[this.value]?'کد کشور: '+codes[this.value]:'ابتدا کشور را انتخاب کنید.';});
const locationConsent=document.getElementById('locationConsent');
const locationStatus=document.getElementById('locationStatus');
const gpsLat=document.getElementById('gpsLat');
const gpsLon=document.getElementById('gpsLon');
const gpsAddress=document.getElementById('gpsAddress');
const getLocationButton=document.getElementById('getLocationButton');

locationConsent.addEventListener('change',function(){
  gpsLat.value=''; gpsLon.value=''; gpsAddress.value='';
  getLocationButton.disabled=!this.checked;
  if(!this.checked){
    locationStatus.textContent='ثبت IP و موقعیت تقریبی غیرفعال شد.';
    return;
  }
  locationStatus.textContent='رضایت فعال شد. برای درخواست موقعیت تقریبی، دکمه دریافت موقعیت را بزنید.';
});
getLocationButton.disabled=true;
getLocationButton.addEventListener('click',function(){
  gpsLat.value=''; gpsLon.value=''; gpsAddress.value='';
  if(!locationConsent.checked){
    locationStatus.textContent='ابتدا باید گزینه رضایت اختیاری را فعال کنید.';
    return;
  }
  if(!window.isSecureContext){
    locationStatus.textContent='این صفحه اتصال امن ندارد. سایت را با نشانی HTTPS باز کنید.';
    return;
  }
  if(!navigator.geolocation){
    locationStatus.textContent='این مرورگر از موقعیت‌یابی پشتیبانی نمی‌کند.';
    return;
  }
  getLocationButton.disabled=true;
  locationStatus.textContent='درخواست موقعیت ارسال شد؛ لطفاً چند لحظه صبر کنید و اجازه مرورگر را تأیید کنید…';
  navigator.geolocation.getCurrentPosition(async function(pos){
    const lat=pos.coords.latitude;
    const lon=pos.coords.longitude;
    gpsLat.value=(Math.round(lat*1000)/1000).toFixed(3);
    gpsLon.value=(Math.round(lon*1000)/1000).toFixed(3);
    locationStatus.textContent='موقعیت تقریبی دریافت شد (دقت اعلامی گوشی: حدود '+Math.round(pos.coords.accuracy)+' متر)؛ در حال پیدا کردن نام خیابان و محله…';
    try{
      const url='https://nominatim.openstreetmap.org/reverse?format=jsonv2&addressdetails=1&zoom=18&lat='+encodeURIComponent(lat)+'&lon='+encodeURIComponent(lon);
      const response=await fetch(url,{headers:{'Accept':'application/json'}});
      if(!response.ok) throw new Error('geocoding_failed');
      const data=await response.json();
      const a=data.address||{};
      const parts=[a.road,a.neighbourhood||a.suburb||a.quarter,a.city||a.town||a.village||a.municipality,a.state,a.country].filter(Boolean);
      gpsAddress.value=[...new Set(parts)].join('، ').slice(0,500);
      locationStatus.textContent=gpsAddress.value
        ? 'نشانی تقریبی خیابان/محله پیدا شد؛ همراه فرم ثبت می‌شود. شماره پلاک و واحد دریافت نمی‌شود.'
        : 'مختصات دریافت شد، اما نام خیابان/محله از سرویس نشانی پیدا نشد.';
    }catch(error){
      gpsAddress.value='';
      locationStatus.textContent='موقعیت تقریبی دریافت شد، اما سرویس تبدیل مختصات به نشانی در دسترس نبود؛ می‌توانید بعداً دوباره تلاش کنید.';
    }
    getLocationButton.disabled=false;
  },function(err){
    const messages={
      1:'اجازه موقعیت‌یابی داده نشد. مجوز Location مرورگر را بررسی کنید.',
      2:'موقعیت دستگاه در دسترس نیست. سرویس مکان گوشی و اتصال اینترنت را بررسی و دوباره تلاش کنید.',
      3:'دریافت موقعیت بیش از حد طول کشید. نزدیک پنجره یا فضای باز دوباره تلاش کنید.'
    };
    gpsAddress.value='';
    locationStatus.textContent=messages[err.code]||'دریافت موقعیت ناموفق بود. دوباره تلاش کنید.';
    getLocationButton.disabled=false;
  },{enableHighAccuracy:true,timeout:20000,maximumAge:0});
});
const phoneInput=document.querySelector('input[name="phone"]');
phoneInput.addEventListener('input',function(){const p='۰۱۲۳۴۵۶۷۸۹',a='٠١٢٣٤٥٦٧٨٩';this.value=this.value.replace(/[۰-۹٠-٩]/g,ch=>{let n=p.indexOf(ch);if(n===-1)n=a.indexOf(ch);return String(n);});});
</script>
</body>
</html>
