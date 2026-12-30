<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/functions.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin.php');
    exit;
}

verify_csrf();

$id = filter_input(INPUT_POST, 'report_id', FILTER_VALIDATE_INT);
$decision = $_POST['decision'] ?? '';

if (!$id || !in_array($decision, ['approved', 'rejected'], true)) {
    http_response_code(400);
    exit('درخواست نامعتبر است.');
}

$stmt = $pdo->prepare(
    "UPDATE public_reports
     SET status = ?, reviewed_at = CURRENT_TIMESTAMP
     WHERE id = ? AND status = 'pending'"
);
$stmt->execute([$decision, $id]);

header('Location: admin.php');
exit;
