<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/functions.php';

require_admin();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

// پاک‌سازی مختصات پس از پایان زمان اشتراک
$pdo->exec(
    "UPDATE registrations SET
        location_consent = 0,
        location_lat = NULL,
        location_lon = NULL,
        location_updated_at = NULL,
        location_expires_at = NULL
     WHERE location_expires_at IS NOT NULL
       AND location_expires_at <= NOW()"
);

$stmt = $pdo->query(
    "SELECT id, first_name, last_name, city,
            location_lat, location_lon, location_updated_at
     FROM registrations
     WHERE location_consent = 1
       AND location_lat IS NOT NULL
       AND location_lon IS NOT NULL
       AND location_expires_at > NOW()
       AND location_updated_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)
     ORDER BY location_updated_at DESC
     LIMIT 200"
);

$locations = [];

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $locations[] = [
        'name' => $row['first_name'] . ' ' . $row['last_name'],
        'city' => $row['city'],
        'lat' => (float) $row['location_lat'],
        'lon' => (float) $row['location_lon'],
        'updated_at' => $row['location_updated_at']
    ];
}

echo json_encode(
    ['ok' => true, 'locations' => $locations],
    JSON_UNESCAPED_UNICODE
);
