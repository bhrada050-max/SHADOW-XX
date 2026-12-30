<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/functions.php';
require_admin();

$rows = $pdo->query(
    'SELECT id,first_name,last_name,country,phone,city,neighborhood,
            consent_privacy,registration_ip,created_at
     FROM registrations ORDER BY id DESC LIMIT 200'
)->fetchAll();

$reports = $pdo->query(
    'SELECT id,report_number,country,contact_phone,contact_email,title,
            description,evidence_link,status,created_at
     FROM public_reports ORDER BY id DESC LIMIT 200'
)->fetchAll();
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>پنل مدیریت SHADOW-X</title>
<link rel="stylesheet" href="assets/style.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
#volunteerMap {
    height: 420px;
    width: 100%;
    border-radius: 12px;
    z-index: 1;
}
.map-status { margin: 12px 0; }
</style>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

</head>
<body>
<main class="wrap">
<header class="top">
<div class="logo">SHADOW-X / ADMIN</div>
<a class="small-link" href="logout.php">خروج</a>
</header>


<section class="panel">
<h1>نقشه موقعیت داوطلبان</h1>
<p>فقط موقعیت داوطلبانی نمایش داده می‌شود که اشتراک‌گذاری را فعال کرده‌اند.</p>
<p id="mapStatus" class="map-status">در حال دریافت موقعیت‌ها...</p>
<div id="volunteerMap" aria-label="نقشه موقعیت داوطلبان"></div>
</section>
<section class="panel">
<h1>گزارش‌های عمومی</h1>
<p>حداکثر ۲۰۰ گزارش اخیر</p>

<?php if (!$reports): ?>
<p>هنوز گزارشی ثبت نشده است.</p>
<?php else: ?>
<?php foreach ($reports as $r): ?>
<div class="panel">
<h2><?= e($r['title']) ?></h2>
<p><strong>شماره پیگیری:</strong> <?= e($r['report_number']) ?></p>
<p><strong>کشور:</strong> <?= e($r['country']) ?></p>
<p><strong>تلفن:</strong> <?= e($r['contact_phone'] ?? '') ?></p>
<p><strong>ایمیل:</strong> <?= e($r['contact_email'] ?? '') ?></p>
<p><strong>شرح گزارش:</strong></p>
<p><?= nl2br(e($r['description'])) ?></p>

<?php if (!empty($r['evidence_link'])): ?>
<p><a href="<?= e($r['evidence_link']) ?>" target="_blank" rel="noopener noreferrer">مشاهده لینک مدرک</a></p>
<?php endif; ?>

<p><strong>وضعیت:</strong>
<?= match ($r['status']) {
    'approved' => 'تأیید شده',
    'rejected' => 'رد شده',
    default => 'در انتظار بررسی'
} ?>
</p>
<p><strong>تاریخ ثبت:</strong> <?= e($r['created_at']) ?></p>

<?php if ($r['status'] === 'pending'): ?>
<form method="post" action="review_report.php">
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<input type="hidden" name="report_id" value="<?= (int)$r['id'] ?>">
<button type="submit" name="decision" value="approved">تأیید گزارش</button>
<button type="submit" name="decision" value="rejected">رد گزارش</button>
</form>
<?php endif; ?>
</div>
<?php endforeach; ?>
<?php endif; ?>
</section>

<section class="panel">
<h1>درخواست‌های همکاری</h1>
<p>حداکثر ۲۰۰ درخواست اخیر</p>

<div class="table-wrap">
<table>
<thead>
<tr>
<th>نام و نام خانوادگی</th>
<th>کشور</th>
<th>شماره بین‌المللی</th>
<th>شهر</th>
<th>محله اعلام‌شده</th>
<th>رضایت</th>
<th>IP ثبت‌نام</th>
<th>تاریخ ثبت</th>
</tr>
</thead>
<tbody>
<?php foreach ($rows as $r): ?>
<tr>
<td><?= e($r['first_name'].' '.$r['last_name']) ?></td>
<td><?= e($r['country']) ?></td>
<td dir="ltr"><?= e($r['phone']) ?></td>
<td><?= e($r['city']) ?></td>
<td><?= e($r['neighborhood'] ?? 'وارد نشده') ?></td>
<td><?= !empty($r['consent_privacy']) ? 'ثبت شده' : 'ثبت نشده' ?></td>
<td dir="ltr"><?= e($r['registration_ip'] ?? 'ثبت نشده') ?></td>
<td><?= e($r['created_at']) ?></td>
</tr>
<?php endforeach; ?>

<?php if (!$rows): ?>
<tr><td colspan="8">هنوز درخواستی ثبت نشده است.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>

<p class="privacy">اطلاعات ثبت‌نام محرمانه است و فقط برای هدف اعلام‌شده استفاده شود.</p>
</section>

<script>
(function () {
    const status = document.getElementById('mapStatus');

    if (typeof L === 'undefined') {
        status.textContent = 'کتابخانه نقشه بارگذاری نشد؛ اتصال اینترنت را بررسی کنید.';
        return;
    }

    const map = L.map('volunteerMap').setView([32, 53], 3);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    const markers = L.layerGroup().addTo(map);
    let firstLoad = true;

    async function refreshLocations() {
        try {
            const response = await fetch('admin_locations.php', {
                cache: 'no-store',
                credentials: 'same-origin'
            });

            if (!response.ok) throw new Error('خطا در دریافت اطلاعات');

            const data = await response.json();
            if (!data.ok) throw new Error('پاسخ نامعتبر');

            markers.clearLayers();

            const points = [];

            data.locations.forEach(item => {
                const marker = L.marker([item.lat, item.lon]);

                const popup = document.createElement('div');
                const name = document.createElement('strong');
                name.textContent = item.name;
                const city = document.createElement('p');
                city.textContent = 'شهر: ' + (item.city || 'ثبت نشده');
                const updated = document.createElement('small');
                updated.textContent = 'آخرین به‌روزرسانی: ' + item.updated_at;

                popup.append(name, city, updated);
                marker.bindPopup(popup);
                marker.addTo(markers);

                points.push([item.lat, item.lon]);
            });

            status.textContent = data.locations.length
                ? 'تعداد موقعیت‌های فعال و تازه: ' + data.locations.length
                : 'در حال حاضر موقعیت فعال و تازه‌ای وجود ندارد.';

            if (firstLoad && points.length) {
                map.fitBounds(points, {padding: [30, 30], maxZoom: 12});
            }
            firstLoad = false;

        } catch (error) {
            status.textContent = 'دریافت موقعیت‌ها ناموفق بود. اتصال را بررسی کنید.';
        }
    }

    refreshLocations();
    setInterval(refreshLocations, 30000);
})();
</script>

</main>
</body>
</html>
