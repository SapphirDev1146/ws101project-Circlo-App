<?php
/**
 * The OTP flow uses PHP mail() and falls back to protected local mail capture.
 * PHP's native mail() transport settings are configured in php.ini; these SMTP
 * credential fields are retained for compatibility but are not used by mail().
 */
return [
    'host' => '',
    'port' => 587,
    'encryption' => 'tls',
    'username' => '',
    'password' => '',
    'from' => 'circlo@localhost',
    'from_name' => 'Circlo',
];
