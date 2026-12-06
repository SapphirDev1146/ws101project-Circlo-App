<?php
/**
 * Runs database/upgrade-2026-12.sql on the local XAMPP database, once.
 * Run: C:\xampp\php\php.exe database\upgrade.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}
require dirname(__DIR__) . '/config/database.php';
date_default_timezone_set('Asia/Manila');
$pdo = circlo_connect();
$done = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'item_verifications'"
)->fetchColumn();
if ($done > 0) {
    echo "Already upgraded. Nothing to do.\n";
    exit(0);
}
$sql = (string) file_get_contents(__DIR__ . '/upgrade-2026-12.sql');
$sql = preg_replace('/^\s*USE\s+\w+\s*;\s*$/mi', '', $sql);
$sql = preg_replace('/^\s*--.*$/m', '', (string) $sql);
foreach (array_filter(array_map('trim', explode(';', (string) $sql))) as $statement) {
    $pdo->exec($statement);
}
echo "Upgrade done.\n";
