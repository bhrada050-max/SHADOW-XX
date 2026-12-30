<?php
http_response_code(410);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

echo json_encode([
    'ok' => false,
    'message' => 'اشتراک موقعیت مکانی در این نسخه غیرفعال است.'
], JSON_UNESCAPED_UNICODE);
