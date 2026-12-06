<?php
/**
 * Prepares the database on a server, safely on every start:
 * 1. Waits for MySQL (on Railway it may start after the app).
 * 2. If the database has no `users` table yet, creates all tables from
 *    circlo.sql. An existing database is never touched.
 * 3. If CIRCLO_ADMIN_EMAIL is set, makes that verified account an admin.
 *
 * Run: php database/install.php   (docker/start.sh runs it on Railway)
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}

$root = dirname(__DIR__);
$app = require $root . '/config/app.php';
date_default_timezone_set((string) ($app['timezone'] ?? 'Asia/Manila'));
require $root . '/config/database.php';

$pdo = null;
for ($try = 1; $try <= 15; $try++) {
    try {
        $pdo = circlo_connect();
        break;
    } catch (PDOException $error) {
        echo "Waiting for MySQL ({$try}/15): " . $error->getMessage() . "\n";
        sleep(2);
    }
}
if (!$pdo) {
    fwrite(STDERR, "Could not reach MySQL. Check the database variables.\n");
    exit(1);
}

$hasUsers = (bool) $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
if ($hasUsers) {
    echo "Database is ready. Tables already exist.\n";
} else {
    echo "Empty database. Creating the Circlo tables...\n";
    $sql = str_replace("\r\n", "\n", (string) file_get_contents(__DIR__ . '/circlo.sql'));
    // The tables go into the database the app connects to, whatever its name.
    $sql = preg_replace('/^(CREATE DATABASE|USE)\b[^\n]*\n/mi', '', $sql);
    $statements = preg_split('/;\s*\n/', $sql);
    foreach ($statements as $statement) {
        if (trim($statement) !== '') {
            $pdo->exec($statement);
        }
    }
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    echo 'Created ' . count($tables) . " tables.\n";
}

$adminEmail = strtolower(trim((string) getenv('CIRCLO_ADMIN_EMAIL')));
if ($adminEmail !== '') {
    $stmt = $pdo->prepare(
        "UPDATE users SET role = 'admin' WHERE email = ? AND email_verified_at IS NOT NULL AND role <> 'admin'"
    );
    $stmt->execute([$adminEmail]);
    $exists = $pdo->prepare('SELECT role, email_verified_at FROM users WHERE email = ?');
    $exists->execute([$adminEmail]);
    $row = $exists->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        echo "CIRCLO_ADMIN_EMAIL: no account with that email yet. Sign up, verify, then restart.\n";
    } elseif ($row['role'] === 'admin') {
        echo "CIRCLO_ADMIN_EMAIL: that account is an admin.\n";
    } else {
        echo "CIRCLO_ADMIN_EMAIL: verify that account's email first, then restart.\n";
    }
}
