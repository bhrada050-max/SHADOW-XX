<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/functions.php';

$token = trim((string)($_GET['token'] ?? ''));
if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
    http_response_code(400);
    exit('لینک ورود معتبر نیست یا ناقص است.');
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare(
        'SELECT t.id AS token_id, r.id, r.username
         FROM collaborator_access_tokens t
         INNER JOIN registrations r ON r.id = t.registration_id
         WHERE t.token_hash = ? AND t.used_at IS NULL
           AND t.expires_at > NOW() AND r.approved_at IS NOT NULL
         LIMIT 1 FOR UPDATE'
    );
    $stmt->execute([hash('sha256', $token)]);
    $account = $stmt->fetch();
    if (!$account) {
        $pdo->rollBack();
        http_response_code(410);
        exit('این لینک استفاده شده یا اعتبارش تمام شده است. از مدیر بخواهید لینک تازه صادر کند.');
    }

    $consume = $pdo->prepare('UPDATE collaborator_access_tokens SET used_at = NOW() WHERE id = ? AND used_at IS NULL');
    $consume->execute([(int)$account['token_id']]);
    if ($consume->rowCount() !== 1) {
        $pdo->rollBack();
        http_response_code(410);
        exit('این لینک قبلاً استفاده شده است.');
    }
    $pdo->commit();

    session_regenerate_id(true);
    $_SESSION['volunteer_id'] = (int)$account['id'];
    $_SESSION['volunteer_username'] = (string)$account['username'];
    header('Location: volunteer_dashboard.php');
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('SHADOW-X magic login failed: ' . $e->getMessage());
    http_response_code(500);
    exit('ورود انجام نشد. لطفاً از مدیر بخواهید لینک تازه صادر کند.');
}
