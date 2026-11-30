<?php
/**
 * One PDO connection for the whole app.
 * Override with CIRCLO_DB_HOST, CIRCLO_DB_PORT, CIRCLO_DB_NAME, CIRCLO_DB_USER, CIRCLO_DB_PASS.
 */
function circlo_connect(): PDO
{
    $host = getenv('CIRCLO_DB_HOST') ?: '127.0.0.1';
    $name = getenv('CIRCLO_DB_NAME') ?: 'circlo_db';
    $user = getenv('CIRCLO_DB_USER') ?: 'root';
    $pass = getenv('CIRCLO_DB_PASS') !== false ? getenv('CIRCLO_DB_PASS') : '';
    // 3306 is a normal XAMPP port. 3307 is this machine's XAMPP port, because
    // another MySQL service already uses 3306.
    $ports = getenv('CIRCLO_DB_PORT') ? [getenv('CIRCLO_DB_PORT')] : ['3306', '3307'];
    $cacheFile = dirname(__DIR__) . '/logs/db-port.txt';
    if (!getenv('CIRCLO_DB_PORT') && is_file($cacheFile)) {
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
            if (!getenv('CIRCLO_DB_PORT')) {
                @file_put_contents($cacheFile, (string) $port);
            }
            return $pdo;
        } catch (PDOException $error) {
            $lastError = $error;
        }
    }
    throw $lastError instanceof PDOException ? $lastError : new PDOException('Could not connect to MySQL.');
}
