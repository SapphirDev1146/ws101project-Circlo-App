<?php
/**
 * Copy this file to config/mail.local.php and fill it in on the server.
 * mail.local.php is ignored by git, so the password never reaches GitHub.
 *
 * Gmail: turn on 2-Step Verification, then create an App password at
 * https://myaccount.google.com/apppasswords and paste it below (no spaces).
 * Brevo: use smtp-relay.brevo.com, port 587, and your SMTP key.
 *
 * encryption: 'tls' for port 587 (STARTTLS) or 'ssl' for port 465.
 */
return [
    'host' => 'smtp.gmail.com',
    'port' => 587,
    'encryption' => 'tls',
    'username' => 'your.address@gmail.com',
    'password' => 'your-16-letter-app-password',
    'from' => 'your.address@gmail.com',
    'from_name' => 'Circlo',
];
