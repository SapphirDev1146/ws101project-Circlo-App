<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('index.php');
}
csrf_check();
$leaving = current_user();
if ($leaving) {
    log_activity((int) $leaving['user_id'], 'Logged out', 'account', (int) $leaving['user_id'], null);
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', $params['secure'], $params['httponly']);
}
session_destroy();
setcookie('circlo_email', '', [
    'expires' => time() - 3600,
    'path' => app_cookie_path(),
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
header('Location: index.php');
exit;
