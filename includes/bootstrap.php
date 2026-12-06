<?php
/**
 * Starts the session, loads the database, and turns PHP errors into a log file.
 */

define('CIRCLO_ROOT', dirname(__DIR__));

ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_trans_sid', '0');
ini_set('session.gc_maxlifetime', '28800');

$circloApp = require CIRCLO_ROOT . '/config/app.php';
date_default_timezone_set((string) ($circloApp['timezone'] ?? 'Asia/Manila'));
unset($circloApp);

require_once CIRCLO_ROOT . '/config/database.php';
require_once CIRCLO_ROOT . '/includes/helpers.php';

session_set_cookie_params([
    'lifetime' => 0,
    'path' => app_cookie_path(),
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

set_exception_handler(function (Throwable $error): void {
    log_error($error->getMessage() . ' in ' . $error->getFile() . ':' . $error->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    $home = (basename(dirname($_SERVER['SCRIPT_NAME'] ?? '')) === 'member'
        || basename(dirname($_SERVER['SCRIPT_NAME'] ?? '')) === 'admin')
        ? '../index.php'
        : 'index.php';
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Something went wrong · Circlo</title>';
    echo '<link rel="icon" type="image/png" href="' . e(str_starts_with($home, '../') ? '../assets/logo/icon.png' : 'assets/logo/icon.png') . '">';
    echo '<link rel="stylesheet" href="' . e(str_starts_with($home, '../') ? '../css/tokens.css' : 'css/tokens.css') . '">';
    echo '<link rel="stylesheet" href="' . e(str_starts_with($home, '../') ? '../css/base.css' : 'css/base.css') . '">';
    echo '<link rel="stylesheet" href="' . e(str_starts_with($home, '../') ? '../css/components.css' : 'css/components.css') . '">';
    echo '</head><body><main class="page"><div class="container"><section class="message-panel">';
    echo '<h1>Something went wrong</h1>';
    echo '<p class="lead">Please try again in a moment. If this keeps happening, check that MySQL is running and that circlo_db has been imported.</p>';
    echo '<a class="btn btn--primary" href="' . e($home) . '">Go to home</a>';
    echo '</section></div></main></body></html>';
    exit;
});

require_once CIRCLO_ROOT . '/includes/layout.php';
require_once CIRCLO_ROOT . '/includes/queries.php';
require_once CIRCLO_ROOT . '/includes/activity.php';
