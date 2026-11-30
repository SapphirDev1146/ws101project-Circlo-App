# Circlo

Circlo is a neighborhood web app for giving and lending reusable items, and for organizing help after a disaster. The pages keep the existing HTML and CSS design. PHP and MySQL save the data.

## Run it on XAMPP

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Open phpMyAdmin: `http://localhost/phpmyadmin`
3. Import `database/circlo.sql` (this creates `circlo_db` and the sample rows).
4. Open `http://localhost/CircloApp/`

On this computer, Windows MySQL already uses port 3306, and XAMPP MySQL is set to port **3307** in `C:\xampp\mysql\bin\my.ini`. The app tries 3306, then 3307, with user `root` and no password. To force a port or password, set `CIRCLO_DB_HOST`, `CIRCLO_DB_PORT`, `CIRCLO_DB_NAME`, `CIRCLO_DB_USER`, or `CIRCLO_DB_PASS`.

If the `mysql` command cannot log in, import with:

`C:\xampp\php\php.exe database\import.php`

## Test logins

Every sample password is `Circlo123`.

| Email | Role |
|---|---|
| admin@circlo.test | Admin |
| maria@circlo.test | Member |
| carlo@circlo.test | Deactivated member |

## Email codes

XAMPP does not send mail until `config/mail.php` has an SMTP host and username. Until then, each 6-digit code is written to `logs/mail.log` (the code in the database is hashed). Codes expire in 10 minutes, a resend waits 60 seconds, and 5 wrong tries require a new code.

## What the app does

- Sign up, email check, log in, log out, and two roles (member and admin)
- Items: post, browse, view, edit, remove (hidden, not erased), search and filter
- Requests and handovers
- Incident reports, assistance requests, and donation offers
- Admin: users, categories, listings, incidents, assistance, donations, activity log, CSV download
- Passwords use `password_hash`. Queries that take user input use prepared statements. Pages escape output and check a CSRF token on every form.
