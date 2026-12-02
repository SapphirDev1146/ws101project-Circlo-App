# Circlo

Circlo is a neighborhood web app for giving and lending reusable items, and for organizing help after a disaster. PHP and MySQL save the data.

## Run it on XAMPP

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Open phpMyAdmin: `http://localhost/phpmyadmin`
3. Import `database/circlo.sql`. This creates `circlo_db` with its tables and the item categories. It has no user accounts.
4. Open the project folder in the browser, for example `http://localhost/Circlo%20Final%20Version/`

The app tries MySQL on port 3306, then 3307, with user `root` and no password. To force a port or password, set `CIRCLO_DB_HOST`, `CIRCLO_DB_PORT`, `CIRCLO_DB_NAME`, `CIRCLO_DB_USER`, or `CIRCLO_DB_PASS`.

If the `mysql` command cannot log in, import from the command line. It does not run from the browser.

`C:\xampp\php\php.exe database\import.php`

## Make an admin account

Sign up and verify the email, then run this in phpMyAdmin with that account's `user_id`:

```sql
UPDATE users SET role = 'admin' WHERE user_id = 1;
```

Log out and log in again to open the admin pages.

## Local authentication and email codes

Registration and login use the local database. New accounts must verify their email with a 6-digit code before they can sign in. Passwords are stored with PHP's `password_hash()`. Login failures are rate-limited per IP, sessions are renewed at login, and sessions expire after 30 minutes of inactivity or 8 hours, whichever comes first.

On localhost, if PHP mail delivery is not configured, the verification code is captured in `logs/mail.log`; that directory is excluded from Git and denied by Apache. Codes are hashed in the database, expire after 10 minutes, can be resent after 60 seconds, and allow five attempts. For actual email delivery, configure PHP's mail transport in `php.ini`; `config/mail.php` alone does not provide authenticated SMTP.

## Folders

| Folder | What it holds |
|---|---|
| root, `member/`, `admin/` | The pages. Visitors, signed-in members and admins. |
| `includes/` | Shared PHP: setup, helpers, page layout, database queries |
| `config/` | Database and OTP mail settings |
| `database/` | `circlo.sql` and the command-line importer |
| `css/`, `js/`, `assets/` | Styles, scripts, icons, logo and images |
| `uploads/` | Photos people upload |
| `logs/` | Error, activity and mail logs (not in git) |
| `docs/` | `DESIGN.md`, the design spec |
| `_prototypes/` | The original static HTML pages. The app does not use them. |

`includes/`, `config/`, `database/` and `logs/` are blocked from the browser.

## What the app does

- Sign up, email verification, log in, log out, and two roles (member and admin)
- Items: post, browse, view, edit, remove (hidden, not erased), search and filter
- Requests and handovers
- Incident reports, assistance requests, and donation offers
- Admin: users, categories, listings, incidents, assistance, donations, activity log, CSV download
- Passwords use `password_hash`. Queries that take user input use prepared statements. Pages escape output and check a CSRF token on every form.
