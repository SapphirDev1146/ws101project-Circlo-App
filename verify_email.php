<?php
$query = (string) ($_SERVER['QUERY_STRING'] ?? '');
header('Location: verify-email.php' . ($query !== '' ? '?' . $query : ''), true, 308);
exit;
