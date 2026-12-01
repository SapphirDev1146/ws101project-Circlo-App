<?php
/**
 * SMTP settings for the 6-digit email code.
 * Leave host empty on a plain XAMPP install. The code is then written to logs/mail.log
 * so you can finish sign-up without a mail server. Fill these in to send real email.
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
