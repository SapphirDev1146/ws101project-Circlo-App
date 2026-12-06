<?php

function app_web_base(): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    if ($script === '') {
        return '';
    }
    $dir = dirname($script);
    $folder = basename($dir);
    if ($folder === 'member' || $folder === 'admin') {
        $dir = dirname($dir);
    }
    $dir = str_replace('\\', '/', $dir);
    if ($dir === '/' || $dir === '.' || $dir === '') {
        return '/';
    }
    return rtrim($dir, '/');
}


function app_cookie_path(): string
{
    $base = app_web_base();
    if ($base === '' || $base === '/') {
        return '/';
    }
    $segments = array_map('rawurlencode', explode('/', trim($base, '/')));
    return '/' . implode('/', $segments);
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    try {
        $pdo = circlo_connect();
    } catch (PDOException $error) {
        log_error($error->getMessage());
        throw new RuntimeException('The database is not available.');
    }
    return $pdo;
}

function e(?string $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function log_error(string $message): void
{
    $dir = CIRCLO_ROOT . '/logs';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $line = date('c') . ' ' . $message . PHP_EOL;
    file_put_contents($dir . '/error.log', $line, FILE_APPEND | LOCK_EX);
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = (string) ($_POST['csrf_token'] ?? '');
    $known = (string) ($_SESSION['csrf_token'] ?? '');
    if ($known === '' || $sent === '' || !hash_equals($known, $sent)) {
        http_response_code(403);
        exit('The form expired. Go back, refresh the page, and try again.');
    }
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $now = time();
    $createdAt = (int) ($_SESSION['auth_created_at'] ?? 0);
    $lastActivity = (int) ($_SESSION['auth_last_activity'] ?? 0);
    if ($createdAt < 1 || $lastActivity < 1) {
        $createdAt = $now;
        $lastActivity = $now;
        $_SESSION['auth_created_at'] = $createdAt;
    }
    if ($createdAt > $now || $lastActivity > $now || $now - $lastActivity >= 1800 || $now - $createdAt >= 28800) {
        unset($_SESSION['user_id'], $_SESSION['auth_created_at'], $_SESSION['auth_last_activity'], $_SESSION['pending_user_id']);
        session_regenerate_id(true);
        return null;
    }
    $_SESSION['auth_last_activity'] = $now;
    static $cached = false;
    static $user = null;
    if ($cached) {
        return $user;
    }
    $cached = true;
    try {
        $stmt = db()->prepare(
            'SELECT user_id, full_name, email, zone, role, account_status, email_verified_at
             FROM users WHERE user_id = ?'
        );
        $stmt->execute([(int) $_SESSION['user_id']]);
        $row = $stmt->fetch();
    } catch (Throwable $error) {
        log_error($error->getMessage());
        return null;
    }
    if (!$row || $row['account_status'] !== 'active' || $row['email_verified_at'] === null) {
        unset($_SESSION['user_id'], $_SESSION['auth_created_at'], $_SESSION['auth_last_activity']);
        $user = null;
        return null;
    }
    $user = $row;
    return $user;
}

function require_login(): void
{
    if (current_user() !== null) {
        return;
    }
    header('Location: ' . login_url());
    exit;
}

// Member pages are for members only. An admin who opens one goes to the admin overview.
function require_member(): void
{
    require_login();
    $user = current_user();
    if ($user !== null && $user['role'] === 'admin') {
        header('Location: ' . page_prefix() . 'admin/index.php');
        exit;
    }
}

function require_admin(): void
{
    require_login();
    $user = current_user();
    if ($user !== null && $user['role'] === 'admin') {
        return;
    }
    $prefix = page_prefix();
    header('Location: ' . $prefix . 'member/no-access.php');
    exit;
}

function page_prefix(): string
{
    $folder = basename(dirname(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '')));
    if ($folder === 'member' || $folder === 'admin') {
        return '../';
    }
    return '';
}

function current_app_path(): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $base = rtrim(app_web_base(), '/');
    $relative = $base === '/' ? ltrim($script, '/') : ltrim(substr($script, strlen($base)), '/');
    $query = $_SERVER['QUERY_STRING'] ?? '';
    if ($query !== '') {
        $relative .= '?' . $query;
    }
    return $relative;
}

function login_url(): string
{
    return page_prefix() . 'login.php?next=' . rawurlencode(current_app_path());
}

function safe_internal_path(string $next): string
{
    $next = str_replace('\\', '/', trim($next));
    if ($next === '' || str_contains($next, '..') || str_contains($next, '://') || str_starts_with($next, '/')) {
        return '';
    }
    if (!preg_match('#^[A-Za-z0-9_./?=&%+\-]+$#', $next)) {
        return '';
    }
    return $next;
}

function redirect_done(string $url, string $done): void
{
    $separator = str_contains($url, '?') ? '&' : '?';
    header('Location: ' . $url . $separator . 'done=' . rawurlencode($done));
    exit;
}

function redirect_to(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function set_old(array $values): void
{
    unset($values['password'], $values['password_confirm'], $values['csrf_token']);
    $GLOBALS['circlo_old'] = $values;
}

function set_errors(array $errors): void
{
    $GLOBALS['circlo_errors'] = $errors;
}

function old(string $field, string $default = ''): string
{
    $value = $GLOBALS['circlo_old'][$field] ?? $default;
    return e((string) $value);
}

function old_raw(string $field, string $default = ''): string
{
    return (string) ($GLOBALS['circlo_old'][$field] ?? $default);
}

function field_error(string $field): string
{
    return (string) ($GLOBALS['circlo_errors'][$field] ?? '');
}

function error_block(string $id, string $field): void
{
    $message = field_error($field);
    $hidden = $message === '' ? ' hidden' : '';
    echo '<p class="field__error" id="' . e($id) . '"' . $hidden . '>';
    echo '<svg class="field__error-icon" viewBox="0 0 20 20" width="16" height="16" aria-hidden="true" focusable="false"><circle cx="10" cy="10" r="8" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M10 6v5M10 14h.01" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>';
    echo '<span class="field__error-text">' . e($message) . '</span></p>';
}

function set_form_error(string $message): void
{
    $_SESSION['form_error'] = $message;
}

function render_form_error(): void
{
    $message = (string) ($_SESSION['form_error'] ?? '');
    unset($_SESSION['form_error']);
    if ($message === '') {
        return;
    }
    echo '<div class="alert alert--error" role="alert">';
    echo '<svg class="alert__icon" viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false"><circle cx="10" cy="10" r="8" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M10 6v5M10 14h.01" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>';
    echo '<p>' . e($message) . '</p></div>';
}

function chosen(string $field, string $value, string $default = ''): string
{
    $current = old_raw($field, $default);
    return $current === $value ? ' checked' : '';
}

function picked(string $field, string $value, string $default = ''): string
{
    $current = old_raw($field, $default);
    return $current === $value ? ' selected' : '';
}

function zones(): array
{
    return [
        'zone-1' => 'Zone 1',
        'zone-2' => 'Zone 2',
        'zone-3' => 'Zone 3',
        'zone-4' => 'Zone 4',
        'zone-5' => 'Zone 5',
    ];
}

function zone_label(string $zone): string
{
    return zones()[$zone] ?? $zone;
}

function incident_types(): array
{
    return [
        'flood' => 'Flood',
        'fire' => 'Fire',
        'typhoon' => 'Typhoon',
        'earthquake' => 'Earthquake',
        'other' => 'Other',
    ];
}

function incident_label(string $type): string
{
    return incident_types()[$type] ?? ucfirst($type);
}

function one_of(?string $value, array $allowed): string
{
    $value = trim((string) $value);
    return in_array($value, $allowed, true) ? $value : '';
}

function clean_text(?string $value, int $max): string
{
    $value = trim((string) $value);
    if (strlen($value) > $max) {
        $value = substr($value, 0, $max);
    }
    return $value;
}

function valid_email(string $email): bool
{
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 190;
}

function valid_date(string $value): bool
{
    $date = DateTime::createFromFormat('Y-m-d', $value);
    return $date instanceof DateTime && $date->format('Y-m-d') === $value;
}

function slugify(string $name): string
{
    $slug = strtolower(trim($name));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    return trim($slug, '-');
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $letters .= strtoupper(substr($part, 0, 1));
    }
    return $letters !== '' ? $letters : '?';
}

function first_name(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    return $parts[0] ?? $name;
}

function format_date(?string $value, bool $withYear = false): string
{
    if ($value === null || $value === '') {
        return '';
    }
    $time = strtotime($value);
    if ($time === false) {
        return '';
    }
    return $withYear ? date('j M Y', $time) : date('j M', $time);
}

function format_datetime(?string $value): string
{
    if ($value === null || $value === '') {
        return '';
    }
    $time = strtotime($value);
    if ($time === false) {
        return '';
    }
    return date('j M Y, G:i', $time);
}

function iso_date(?string $value): string
{
    if ($value === null || $value === '') {
        return '';
    }
    $time = strtotime($value);
    return $time === false ? '' : date('Y-m-d', $time);
}

function like_term(string $term): string
{
    return '%' . addcslashes($term, '%_\\') . '%';
}

function upload_photo(array $file, string $folder): ?string
{
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($error !== UPLOAD_ERR_OK) {
        $GLOBALS['circlo_upload_error'] = 'The photo could not be uploaded. Try again.';
        return null;
    }
    if ((int) ($file['size'] ?? 0) > 5 * 1024 * 1024) {
        $GLOBALS['circlo_upload_error'] = 'Use a JPG or PNG photo smaller than 5 MB.';
        return null;
    }
    $info = @getimagesize((string) $file['tmp_name']);
    $mime = is_array($info) ? (string) ($info['mime'] ?? '') : '';
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
    if (!isset($extensions[$mime])) {
        $GLOBALS['circlo_upload_error'] = 'Use a JPG or PNG photo.';
        return null;
    }
    if (!in_array($folder, ['items', 'incidents', 'donations'], true)) {
        $GLOBALS['circlo_upload_error'] = 'The photo could not be saved.';
        return null;
    }
    $directory = CIRCLO_ROOT . '/uploads/' . $folder;
    if (!is_dir($directory) && !mkdir($directory, 0755, true)) {
        $GLOBALS['circlo_upload_error'] = 'The photo could not be saved.';
        return null;
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file((string) $file['tmp_name'], $directory . '/' . $filename)) {
        $GLOBALS['circlo_upload_error'] = 'The photo could not be saved. Try again.';
        return null;
    }
    return 'uploads/' . $folder . '/' . $filename;
}

function discard_upload(?string $path): void
{
    if ($path !== null && str_starts_with($path, 'uploads/') && is_file(CIRCLO_ROOT . '/' . $path)) {
        unlink(CIRCLO_ROOT . '/' . $path);
    }
}

function upload_error(): string
{
    return (string) ($GLOBALS['circlo_upload_error'] ?? '');
}

function normalize_ph_mobile(string $raw): ?string
{
    $digits = preg_replace('/[\s\-()]/', '', trim($raw)) ?? '';
    if (preg_match('/^09\d{9}$/', $digits)) {
        return '+63' . substr($digits, 1);
    }
    if (preg_match('/^\+639\d{9}$/', $digits)) {
        return $digits;
    }
    return null;
}

function format_ph_mobile(string $e164): string
{
    if (preg_match('/^\+639(\d{2})(\d{3})(\d{4})$/', $e164, $parts)) {
        return '09' . $parts[1] . ' ' . $parts[2] . ' ' . $parts[3];
    }
    return $e164;
}

function mask_email(string $email): string
{
    $pieces = explode('@', $email, 2);
    if (count($pieces) !== 2 || $pieces[0] === '') {
        return $email;
    }
    $name = $pieces[0];
    $length = strlen($name);
    $masked = $length <= 2
        ? substr($name, 0, 1) . '•••'
        : substr($name, 0, 1) . '•••' . substr($name, -1);
    return $masked . '@' . $pieces[1];
}

function create_otp(int $userId): string
{
    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $hash = password_hash($code, PASSWORD_DEFAULT);
    $pdo = db();
    $ownsTransaction = !$pdo->inTransaction();
    if ($ownsTransaction) {
        $pdo->beginTransaction();
    }
    try {
        $close = $pdo->prepare(
            'UPDATE email_verifications SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL'
        );
        $close->execute([$userId]);
        $insert = $pdo->prepare(
            'INSERT INTO email_verifications (user_id, code_hash, attempts, sent_at, expires_at)
             VALUES (?, ?, 0, NOW(), DATE_ADD(NOW(), INTERVAL 10 MINUTE))'
        );
        $insert->execute([$userId, $hash]);
        if ($ownsTransaction) {
            $pdo->commit();
        }
    } catch (Throwable $error) {
        if ($ownsTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
    return $code;
}

function send_otp_email(array $user, string $code): bool
{
    $config = require CIRCLO_ROOT . '/config/mail.php';
    $subject = 'Your Circlo code';
    $body = "Your Circlo code is {$code}.\n\nIt expires in 10 minutes. If you did not sign up, you can ignore this email.";
    if (smtp_send($config, (string) $user['email'], $subject, $body)) {
        return true;
    }
    log_error('Email delivery failed for verification user ' . (int) $user['user_id']);

    $remoteAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    if (!in_array($remoteAddress, ['127.0.0.1', '::1'], true)) {
        log_error('No local verification email transport is available.');
        return false;
    }

    $dir = CIRCLO_ROOT . '/logs';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        log_error('Could not create the local email capture directory.');
        return false;
    }
    $line = date('c') . ' to=' . (string) $user['email'] . ' code=' . $code . PHP_EOL;
    if (file_put_contents($dir . '/mail.log', $line, FILE_APPEND | LOCK_EX) === false) {
        log_error('Could not save the local verification email.');
        return false;
    }
    return true;
}

function smtp_send(array $config, string $to, string $subject, string $body): bool
{
    if (trim((string) ($config['brevo_key'] ?? '')) !== '') {
        return brevo_send($config, $to, $subject, $body);
    }
    if (trim((string) ($config['host'] ?? '')) === '') {
        $headers = 'From: ' . ($config['from_name'] ?? 'Circlo') . ' <' . ($config['from'] ?? 'circlo@localhost') . ">\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        return @mail($to, $subject, $body, $headers);
    }
    try {
        return smtp_deliver($config, $to, $subject, $body);
    } catch (Throwable $error) {
        log_error('SMTP: ' . $error->getMessage());
        return false;
    }
}

/**
 * Sends through Brevo's HTTPS email API, for hosts that block SMTP ports.
 * The sender ('from') must be a sender verified in the Brevo account.
 */
function brevo_send(array $config, string $to, string $subject, string $body): bool
{
    $from = (string) ($config['from'] ?? '');
    if (!valid_email($to) || !valid_email($from)) {
        log_error('Brevo: the To or From address is not valid. Set CIRCLO_MAIL_FROM to your verified sender.');
        return false;
    }
    $payload = json_encode([
        'sender' => ['name' => (string) ($config['from_name'] ?? 'Circlo'), 'email' => $from],
        'to' => [['email' => $to]],
        'subject' => $subject,
        'textContent' => $body,
    ]);
    $context = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/json
Accept: application/json
api-key: " . trim((string) $config['brevo_key']) . "
",
        'content' => $payload,
        'timeout' => 15,
        'ignore_errors' => true,
    ]]);
    $url = (string) ($config['brevo_url'] ?? 'https://api.brevo.com/v3/smtp/email');
    $response = @file_get_contents($url, false, $context);
    $headers = function_exists('http_get_last_response_headers') ? (http_get_last_response_headers() ?? []) : ($http_response_header ?? []);
    $status = preg_match('#^HTTP/\S+\s+(\d{3})#', (string) ($headers[0] ?? ''), $m) ? (int) $m[1] : 0;
    if ($status >= 200 && $status < 300) {
        return true;
    }
    log_error('Brevo: HTTP ' . $status . ' ' . substr((string) $response, 0, 300));
    return false;
}

/**
 * A small SMTP client (STARTTLS on 587 or SSL on 465, AUTH LOGIN), so the
 * site can send codes from hosts without mail(), such as InfinityFree.
 */
function smtp_deliver(array $config, string $to, string $subject, string $body): bool
{
    $host = (string) $config['host'];
    $port = (int) ($config['port'] ?? 587);
    $encryption = strtolower((string) ($config['encryption'] ?? 'tls'));
    $fromAddress = (string) ($config['from'] ?? '');
    $fromName = (string) ($config['from_name'] ?? 'Circlo');
    if (!valid_email($to) || !valid_email($fromAddress)) {
        throw new RuntimeException('Invalid sender or recipient address.');
    }

    $remote = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $context = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host]]);
    $socket = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $context);
    if (!$socket) {
        throw new RuntimeException("Could not connect to {$host}:{$port} ({$errstr}).");
    }
    stream_set_timeout($socket, 15);

    $read = static function () use ($socket): array {
        $text = '';
        while (($line = fgets($socket, 515)) !== false) {
            $text .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        return [(int) substr($text, 0, 3), $text];
    };
    // $label is what goes in the error log, so credentials never do.
    $send = static function (string $command, array $expect, string $label = '') use ($socket, $read): void {
        fwrite($socket, $command . "\r\n");
        [$code, $text] = $read();
        if (!in_array($code, $expect, true)) {
            throw new RuntimeException('SMTP answered ' . $code . ' to ' . ($label !== '' ? $label : $command) . ': ' . trim($text));
        }
    };

    try {
        [$code, $greeting] = $read();
        if ($code !== 220) {
            throw new RuntimeException('SMTP greeting failed: ' . trim($greeting));
        }
        $name = preg_replace('/[^A-Za-z0-9.-]/', '', (string) ($_SERVER['SERVER_NAME'] ?? 'localhost')) ?: 'localhost';
        $send('EHLO ' . $name, [250]);
        if ($encryption === 'tls') {
            $send('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                throw new RuntimeException('Could not start TLS.');
            }
            $send('EHLO ' . $name, [250]);
        }
        if ((string) ($config['username'] ?? '') !== '') {
            $send('AUTH LOGIN', [334]);
            $send(base64_encode((string) $config['username']), [334], 'username');
            $send(base64_encode((string) ($config['password'] ?? '')), [235], 'password');
        }
        $send('MAIL FROM:<' . $fromAddress . '>', [250]);
        $send('RCPT TO:<' . $to . '>', [250, 251], 'RCPT TO');
        $send('DATA', [354]);

        $domain = explode('@', $fromAddress)[1] ?? 'circlo';
        $headers = [
            'Date: ' . date('r'),
            'From: =?UTF-8?B?' . base64_encode($fromName) . '?= <' . $fromAddress . '>',
            'To: <' . $to . '>',
            'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
        ];
        $lines = preg_split("/\r\n|\n|\r/", $body) ?: [];
        // Dot-stuffing: a line that starts with "." gets a second one.
        $lines = array_map(static fn (string $line): string => str_starts_with($line, '.') ? '.' . $line : $line, $lines);
        $send(implode("\r\n", $headers) . "\r\n\r\n" . implode("\r\n", $lines) . "\r\n.", [250], 'message');
        fwrite($socket, "QUIT\r\n");
        return true;
    } finally {
        fclose($socket);
    }
}

function check_otp(int $userId, string $code): string
{
    if (!preg_match('/^\d{6}$/', $code)) {
        return 'invalid';
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'SELECT verification_id, code_hash, attempts, expires_at
             FROM email_verifications
             WHERE user_id = ? AND used_at IS NULL
             ORDER BY sent_at DESC, verification_id DESC
             LIMIT 1
             FOR UPDATE'
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        if (!$row || strtotime((string) $row['expires_at']) < time() || (int) $row['attempts'] >= 5) {
            $pdo->commit();
            return 'expired';
        }
        if (!password_verify($code, (string) $row['code_hash'])) {
            $update = $pdo->prepare(
                'UPDATE email_verifications SET attempts = attempts + 1
                 WHERE verification_id = ? AND used_at IS NULL'
            );
            $update->execute([(int) $row['verification_id']]);
            $pdo->commit();
            return ((int) $row['attempts'] + 1) >= 5 ? 'expired' : 'invalid';
        }

        $used = $pdo->prepare(
            'UPDATE email_verifications SET used_at = NOW()
             WHERE verification_id = ? AND used_at IS NULL'
        );
        $used->execute([(int) $row['verification_id']]);
        if ($used->rowCount() !== 1) {
            $pdo->rollBack();
            return 'expired';
        }
        $verify = $pdo->prepare(
            'UPDATE users SET email_verified_at = NOW()
             WHERE user_id = ? AND account_status = \'active\' AND email_verified_at IS NULL'
        );
        $verify->execute([$userId]);
        if ($verify->rowCount() !== 1) {
            $pdo->commit();
            return 'expired';
        }
        $pdo->commit();
        return 'verified';
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function resend_wait_seconds(int $userId): int
{
    // MySQL does the maths, so a PHP/MySQL clock difference can't skew it.
    $stmt = db()->prepare(
        'SELECT TIMESTAMPDIFF(SECOND, sent_at, NOW()) FROM email_verifications
         WHERE user_id = ? ORDER BY sent_at DESC, verification_id DESC LIMIT 1'
    );
    $stmt->execute([$userId]);
    $elapsed = $stmt->fetchColumn();
    if ($elapsed === false || $elapsed === null) {
        return 0;
    }
    $elapsed = max(0, (int) $elapsed);
    return $elapsed < 60 ? 60 - $elapsed : 0;
}

/** Seconds until the newest unused code stops working (0 if none works). */
function otp_seconds_left(int $userId): int
{
    $stmt = db()->prepare(
        'SELECT TIMESTAMPDIFF(SECOND, NOW(), expires_at) FROM email_verifications
         WHERE user_id = ? AND used_at IS NULL AND attempts < 5
         ORDER BY sent_at DESC, verification_id DESC LIMIT 1'
    );
    $stmt->execute([$userId]);
    $left = $stmt->fetchColumn();
    return $left === false || $left === null ? 0 : max(0, (int) $left);
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['user_id'];
    $_SESSION['auth_created_at'] = time();
    $_SESSION['auth_last_activity'] = time();
    unset($_SESSION['pending_user_id'], $_SESSION['csrf_token']);
}

function login_attempts_limited(): bool
{
    $ipAddress = clean_text((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 45);
    $stmt = db()->prepare(
        "SELECT COUNT(*) FROM activity_logs
         WHERE action = 'Failed login'
           AND ip_address = ?
           AND created_at >= NOW() - INTERVAL 15 MINUTE"
    );
    $stmt->execute([$ipAddress]);
    return (int) $stmt->fetchColumn() >= 10;
}

function record_login_failure(string $email = ''): void
{
    $stmt = db()->prepare(
        "INSERT INTO activity_logs (actor_id, action, entity_type, entity_id, details, ip_address)
         VALUES (NULL, 'Failed login', 'account', NULL, ?, ?)"
    );
    $stmt->execute([
        $email !== '' && valid_email($email) ? 'Wrong email or password for ' . mask_email($email) : 'Credentials rejected',
        clean_text((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 45),
    ]);
}

function log_activity(?int $actorId, string $action, string $entityType, ?int $entityId, ?string $details): void
{
    $allowed = ['items', 'requests', 'incidents', 'donations', 'admin', 'account', 'verifications'];
    if (!in_array($entityType, $allowed, true)) {
        $entityType = 'admin';
    }
    try {
        $stmt = db()->prepare(
            'INSERT INTO activity_logs (actor_id, action, entity_type, entity_id, details, ip_address)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $actorId,
            clean_text($action, 100),
            $entityType,
            $entityId,
            $details === null ? null : clean_text($details, 500),
            clean_text((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 45),
        ]);
        $line = date('c') . ' actor=' . (string) $actorId . ' ' . $action
            . ' ' . $entityType . '#' . (string) $entityId . ' ' . (string) $details . PHP_EOL;
        file_put_contents(CIRCLO_ROOT . '/logs/activity.log', $line, FILE_APPEND | LOCK_EX);
    } catch (Throwable $error) {
        log_error($error->getMessage());
    }
}

function urgency_order_sql(): string
{
    return "(status IN ('resolved', 'declined')), FIELD(urgency, 'high', 'medium', 'low'), created_at ASC";
}

function category_icon(string $slug): string
{
    $stmt = db()->prepare('SELECT icon FROM categories WHERE slug = ?');
    $stmt->execute([$slug]);
    $icon = $stmt->fetchColumn();
    return $icon ? (string) $icon : 'tag';
}

function icon_svg(string $base, string $name, string $class = 'icon'): string
{
    return '<svg class="' . e($class) . '" aria-hidden="true" focusable="false"><use href="'
        . e($base . 'assets/icons/icons.svg#' . $name) . '"></use></svg>';
}

function status_badge(string $status, string $base = ''): string
{
    $map = [
        'available' => ['success', 'circle-check', 'Available'],
        'reserved' => ['warning', 'clock', 'Reserved'],
        'given' => ['neutral', 'gift', 'Given'],
        'lent' => ['neutral', 'arrow-left-right', 'Lent'],
        'hidden' => ['neutral', 'eye-off', 'Hidden'],
        'pending' => ['warning', 'hourglass', 'Pending'],
        'accepted' => ['success', 'check', 'Accepted'],
        'declined' => ['neutral', 'circle-x', 'Declined'],
        'completed' => ['success', 'circle-check', 'Completed'],
        'cancelled' => ['neutral', 'circle-x', 'Cancelled'],
        'reported' => ['neutral', 'flag', 'Reported'],
        'verified' => ['success', 'shield-check', 'Verified'],
        'rejected' => ['danger', 'circle-x', 'Rejected'],
        'resolved' => ['success', 'circle-check', 'Resolved'],
        'in_progress' => ['warning', 'clock', 'In progress'],
        'delivered' => ['success', 'truck', 'Delivered'],
        'approved' => ['success', 'shield-check', 'Approved'],
        'item_verified' => ['success', 'shield-check', 'Verified item'],
        'email_verified' => ['success', 'check', 'Email verified'],
        'email_unverified' => ['warning', 'circle-alert', 'Email not verified'],
        'new_account' => ['warning', 'clock', 'New account'],
        'active' => ['success', 'circle-check', 'Active'],
        'deactivated' => ['danger', 'circle-x', 'Deactivated'],
        'high' => ['danger', 'triangle-alert', 'High urgency'],
        'medium' => ['warning', 'circle-alert', 'Medium urgency'],
        'low' => ['neutral', 'arrow-down', 'Low urgency'],
    ];
    $item = $map[$status] ?? ['neutral', 'tag', ucfirst(str_replace('_', ' ', $status))];
    return '<span class="badge badge--' . $item[0] . '">' . icon_svg($base, $item[1]) . e($item[2]) . '</span>';
}

function listing_phrase(string $type): string
{
    return $type === 'lend' ? 'To lend' : 'To give';
}

function listing_icon(string $type): string
{
    return $type === 'lend' ? 'arrow-left-right' : 'gift';
}

function need_summary(array $need): string
{
    $people = (int) $need['people'];
    $word = $people === 1 ? 'person' : 'people';
    return incident_label((string) $need['incident_type']) . ' · ' . $people . ' ' . $word
        . ' affected · Needs ' . (string) $need['quantity_text'];
}

function show_not_found(string $base, string $title, string $message, string $backHref, string $backLabel): void
{
    http_response_code(404);
    html_head($title . ' · Circlo', $message, $base);
    $user = current_user();
    if ($user && $user['role'] === 'admin') {
        render_header_admin($base === '../' ? 'admin' : 'root', '');
    } elseif ($user) {
        render_header_member($base === '../' ? 'member' : 'root', '');
    } else {
        render_header_visitor('');
    }
    echo '<main id="main" class="page"><div class="container"><section class="message-panel">';
    echo '<h1>' . e($title) . '</h1>';
    echo '<p class="lead">' . e($message) . '</p>';
    echo '<a class="btn btn--primary" href="' . e($backHref) . '">' . e($backLabel) . '</a>';
    echo '</section></div></main>';
    if (!$user) {
        render_footer($base);
    }
    html_end([]);
    exit;
}

function paginate(int $total, int $page, int $perPage): array
{
    $pages = max(1, (int) ceil($total / max(1, $perPage)));
    $page = max(1, min($page, $pages));
    return [
        'page' => $page,
        'pages' => $pages,
        'offset' => ($page - 1) * $perPage,
        'total' => $total,
    ];
}

function render_pagination(string $path, int $page, int $pages): void
{
    if ($pages < 2) {
        return;
    }
    $build = function (int $target) use ($path): string {
        $params = $_GET;
        unset($params['done']);
        $params['page'] = $target;
        return $path . '?' . http_build_query($params);
    };
    echo '<nav class="pagination" aria-label="Pagination"><ul class="pagination__list">';
    if ($page <= 1) {
        echo '<li><span class="pagination__link" aria-disabled="true">‹ Previous</span></li>';
    } else {
        echo '<li><a class="pagination__link" href="' . e($build($page - 1)) . '">‹ Previous</a></li>';
    }
    for ($i = 1; $i <= $pages; $i++) {
        if ($i === $page) {
            echo '<li><a class="pagination__link" href="' . e($build($i)) . '" aria-current="page" aria-label="Page ' . $i . '">' . $i . '</a></li>';
        } else {
            echo '<li><a class="pagination__link" href="' . e($build($i)) . '" aria-label="Page ' . $i . '">' . $i . '</a></li>';
        }
    }
    if ($page >= $pages) {
        echo '<li><span class="pagination__link" aria-disabled="true">Next ›</span></li>';
    } else {
        echo '<li><a class="pagination__link" href="' . e($build($page + 1)) . '">Next ›</a></li>';
    }
    echo '</ul></nav>';
}

function count_label(int $count, string $singular, string $plural): string
{
    return $count . ' ' . ($count === 1 ? $singular : $plural);
}

function success_icon(): string
{
    return '<svg class="alert__icon" viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="10" cy="10" r="8"/><path d="m6.5 10.25 2.25 2.25 4.75-4.75"/></svg>';
}

function decide_item_request(int $requestId, string $decision, int $actorId): string
{
    if (!in_array($decision, ['accept', 'decline'], true)) {
        return 'Choose accept or decline.';
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'SELECT r.request_id, r.status, r.item_id, i.owner_id, i.listing_status, i.title, u.full_name AS requester_name
             FROM item_requests r
             JOIN items i ON i.item_id = r.item_id
             JOIN users u ON u.user_id = r.requester_id
             WHERE r.request_id = ?
             FOR UPDATE'
        );
        $stmt->execute([$requestId]);
        $row = $stmt->fetch();
        if (!$row || (int) $row['owner_id'] !== $actorId) {
            $pdo->rollBack();
            return 'That request could not be found.';
        }
        if ($row['status'] !== 'pending') {
            $pdo->rollBack();
            return 'That request has already been answered.';
        }
        if ($decision === 'accept') {
            if ($row['listing_status'] !== 'available') {
                $pdo->rollBack();
                return 'This item is no longer available, so the request cannot be accepted.';
            }
            $pdo->prepare("UPDATE item_requests SET status = 'accepted' WHERE request_id = ?")->execute([$requestId]);
            record_request_event($requestId, 'accepted', $actorId);
            $pdo->prepare("UPDATE items SET listing_status = 'reserved' WHERE item_id = ?")->execute([(int) $row['item_id']]);
            $others = $pdo->prepare("SELECT request_id FROM item_requests WHERE item_id = ? AND status = 'pending' AND request_id <> ? FOR UPDATE");
            $others->execute([(int) $row['item_id'], $requestId]);
            $otherIds = array_map('intval', $others->fetchAll(PDO::FETCH_COLUMN));
            $pdo->prepare("UPDATE item_requests SET status = 'declined' WHERE item_id = ? AND status = 'pending' AND request_id <> ?")
                ->execute([(int) $row['item_id'], $requestId]);
            foreach ($otherIds as $otherId) {
                record_request_event($otherId, 'declined', $actorId, 'The owner gave the item to someone else.');
            }
            log_activity($actorId, 'Accepted a request', 'requests', $requestId, $row['title'] . ' for ' . $row['requester_name']);
        } else {
            $pdo->prepare("UPDATE item_requests SET status = 'declined' WHERE request_id = ?")->execute([$requestId]);
            record_request_event($requestId, 'declined', $actorId);
            log_activity($actorId, 'Declined a request', 'requests', $requestId, $row['title']);
        }
        $pdo->commit();
        return '';
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        log_error($error->getMessage());
        return 'The request could not be saved. Please try again.';
    }
}

function cancel_item_request(int $requestId, int $actorId): string
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'SELECT r.request_id, r.status, r.requester_id, i.title
             FROM item_requests r
             JOIN items i ON i.item_id = r.item_id
             WHERE r.request_id = ?
             FOR UPDATE'
        );
        $stmt->execute([$requestId]);
        $row = $stmt->fetch();
        if (!$row || (int) $row['requester_id'] !== $actorId) {
            $pdo->rollBack();
            return 'That request could not be found.';
        }
        if ($row['status'] !== 'pending') {
            $pdo->rollBack();
            return 'Only a pending request can be cancelled.';
        }
        $pdo->prepare("UPDATE item_requests SET status = 'cancelled' WHERE request_id = ?")->execute([$requestId]);
        record_request_event($requestId, 'cancelled', $actorId);
        $pdo->commit();
        log_activity($actorId, 'Cancelled a request', 'requests', $requestId, (string) $row['title']);
        return '';
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        log_error($error->getMessage());
        return 'The request could not be cancelled. Please try again.';
    }
}
