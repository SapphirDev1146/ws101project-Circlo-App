<?php
/**
 * One-time importer used when the mysql command-line client cannot log in.
 * Run: C:\xampp\php\php.exe database\import.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}
$host = '127.0.0.1';
$user = 'root';
$pass = '';
$pdo = null;
foreach (['3306', '3307'] as $port) {
    try {
        $pdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::MYSQL_ATTR_MULTI_STATEMENTS => true,
        ]);
        echo "Connected on port {$port}\n";
        break;
    } catch (PDOException $error) {
        echo "Port {$port}: " . $error->getMessage() . "\n";
    }
}
if (!$pdo) {
    exit(1);
}
$sql = file_get_contents(__DIR__ . '/circlo.sql');
$pdo->exec($sql);
$count = $pdo->query('SELECT COUNT(*) FROM circlo_db.users')->fetchColumn();
echo "Users: {$count}\n";
