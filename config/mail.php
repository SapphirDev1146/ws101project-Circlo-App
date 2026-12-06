<?php
/**
 * Email settings for the sign-up code.
 *
 * With 'host' empty, Circlo uses PHP mail(); on localhost a failed send is
 * captured in logs/mail.log instead. InfinityFree has no mail(), so a public
 * site needs SMTP: copy config/mail.local.example.php to config/mail.local.php
 * (ignored by git) and fill it in there. Never put the password in this file.
 *
 * Hosts that block SMTP (Railway on its Trial and Hobby plans) send through
 * Brevo's HTTPS API instead: set CIRCLO_MAIL_BREVO_KEY and CIRCLO_MAIL_FROM.
 * Every setting can also come from an environment variable, which wins:
 * CIRCLO_MAIL_HOST, _PORT, _ENCRYPTION, _USERNAME, _PASSWORD, _FROM, _FROM_NAME.
 */
$settings = [
    'host' => '',
    'port' => 587,
    'encryption' => 'tls',
    'username' => '',
    'password' => '',
    'from' => 'circlo@localhost',
    'from_name' => 'Circlo',
    'brevo_key' => '',
];
$localFile = __DIR__ . '/mail.local.php';
if (is_file($localFile)) {
    $local = require $localFile;
    if (is_array($local)) {
        $settings = array_merge($settings, $local);
    }
}

foreach (['host', 'port', 'encryption', 'username', 'password', 'from', 'from_name', 'brevo_key'] as $key) {
    $value = getenv('CIRCLO_MAIL_' . strtoupper($key));
    if ($value !== false && $value !== '') {
        $settings[$key] = $key === 'port' ? (int) $value : $value;
    }
}

return $settings;
