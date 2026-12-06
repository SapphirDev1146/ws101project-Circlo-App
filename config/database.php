<?php
/**
 * One PDO connection for the whole app.
 *
 * Settings come from, in order: config/database.server.php (not in git, for
 * hosts like InfinityFree that cannot set environment variables), then the
 * CIRCLO_DB_HOST, CIRCLO_DB_PORT, CIRCLO_DB_NAME, CIRCLO_DB_USER and
 * CIRCLO_DB_PASS environment variables, then one connection URL in
 * CIRCLO_DB_URL or MYSQL_URL (Railway: mysql://user:pass@host:port/name),
 * then the XAMPP defaults.
 */
function circlo_db_settings(): array
{
    $local = [];
    $localFile = __DIR__ . '/database.server.php';
    if (is_file($localFile)) {
        $loaded = require $localFile;
        $local = is_array($loaded) ? $loaded : [];
    }
    $env = static function (string $key) {
        $value = getenv($key);
        return $value === false ? null : $value;
    };
    $url = [];
    $rawUrl = $env('CIRCLO_DB_URL') ?? $env('MYSQL_URL');
    if ($rawUrl !== null && $rawUrl !== '') {
        $parts = parse_url($rawUrl);
        if (is_array($parts)) {
            $url = [
                'host' => $parts['host'] ?? null,
                'port' => isset($parts['port']) ? (string) $parts['port'] : null,
                'name' => isset($parts['path']) && trim($parts['path'], '/') !== '' ? rawurldecode(trim($parts['path'], '/')) : null,
                'user' => isset($parts['user']) ? rawurldecode($parts['user']) : null,
                'pass' => isset($parts['pass']) ? rawurldecode($parts['pass']) : null,
            ];
        }
    }
    return [
        'host' => $local['host'] ?? $env('CIRCLO_DB_HOST') ?? $url['host'] ?? '127.0.0.1',
        'port' => $local['port'] ?? $env('CIRCLO_DB_PORT') ?? $url['port'] ?? null,
        'name' => $local['name'] ?? $env('CIRCLO_DB_NAME') ?? $url['name'] ?? 'circlo_db',
        'user' => $local['user'] ?? $env('CIRCLO_DB_USER') ?? $url['user'] ?? 'root',
        'pass' => $local['pass'] ?? $local['password'] ?? $env('CIRCLO_DB_PASS') ?? $url['pass'] ?? '',
    ];
}

function circlo_connect(): PDO
{
    $settings = circlo_db_settings();
    $host = (string) $settings['host'];
    $name = (string) $settings['name'];
    $user = (string) $settings['user'];
    $pass = (string) $settings['pass'];
    $fixedPort = $settings['port'] !== null && $settings['port'] !== '' ? (string) $settings['port'] : '';
    // 3306 is a normal XAMPP port. 3307 is this machine's XAMPP port, because
    // another MySQL service already uses 3306.
    $ports = $fixedPort !== '' ? [$fixedPort] : ['3306', '3307'];
    $cacheFile = dirname(__DIR__) . '/logs/db-port.txt';
    if ($fixedPort === '' && is_file($cacheFile)) {
        $cached = trim((string) file_get_contents($cacheFile));
        if ($cached !== '') {
            $ports = array_values(array_unique(array_merge([$cached], $ports)));
        }
    }

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    $lastError = null;
    foreach ($ports as $port) {
        try {
            $pdo = new PDO("mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4", $user, $pass, $options);
            // PHP and MySQL must agree on the clock, or "5 minutes ago" turns
            // into "8 hours ago" on hosts whose MySQL runs in another timezone.
            $pdo->exec("SET time_zone = '" . circlo_utc_offset() . "'");
            if ($fixedPort === '') {
                @file_put_contents($cacheFile, (string) $port);
            }
            return $pdo;
        } catch (PDOException $error) {
            $lastError = $error;
        }
    }
    throw $lastError instanceof PDOException ? $lastError : new PDOException('Could not connect to MySQL.');
}

/** The app timezone's offset as MySQL wants it, e.g. "+08:00". */
function circlo_utc_offset(): string
{
    return (new DateTimeImmutable('now'))->format('P');
}
