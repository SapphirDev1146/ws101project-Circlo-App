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

## Upgrade an existing database (December 2026)

If your `circlo_db` was made from an older `circlo.sql`, run the upgrade once. It keeps all data.

`C:\xampp\php\php.exe database\upgrade.php`

On a host without a command line, open phpMyAdmin, choose the database, open the SQL tab and paste `database/upgrade-2026-12.sql` (remove its `USE circlo_db;` line first).

## Put it online (Railway)

The project has a `Dockerfile` (PHP 8.4 with Apache), so Railway builds it as it is. On every start, `database/install.php` creates the tables if the database is empty. It never touches a database that already has them.

1. Push the project to GitHub.
2. In Railway: **New Project → Deploy from GitHub repo**, then pick the repository and branch.
3. In the same project: **+ Create → Database → MySQL**.
4. Open the app service → **Variables** and add `MYSQL_URL` with the value `${{MySQL.MYSQL_URL}}`. The app reads host, port, user, password and database name from it.
5. App service → **Settings → Volumes**: add a volume with mount path `/var/www/html/uploads`, so photos survive a redeploy.
6. App service → **Settings → Networking → Generate Domain**. If Railway asks for a port, use `8080`.
7. Email: Railway blocks SMTP (Gmail) on the Trial and Hobby plans, so the sign-up code goes through Brevo's HTTPS API. Make a free Brevo account, verify your sender address (Senders, domains & IPs), create an API key (SMTP & API → API keys), then add the variables `CIRCLO_MAIL_BREVO_KEY` (the key) and `CIRCLO_MAIL_FROM` (the verified address).
8. Sign up on the Railway domain and verify the email. Then add the variable `CIRCLO_ADMIN_EMAIL` with that address. Railway redeploys, and the deploy log says "that account is an admin". Log out and in again.

The deploy logs show each start: "Created 12 tables" the first time, then "Tables already exist".

## Put it online (InfinityFree)

1. Upload the project into `htdocs` with the File Manager or FTP.
2. Create a MySQL database in the control panel, then import `database/circlo.sql` in phpMyAdmin (remove the first two lines, `CREATE DATABASE` and `USE`, because the database already exists under another name).
3. Copy `config/database.server.example.php` to `config/database.server.php` and fill in the host, name, user and password from the control panel.
4. InfinityFree has no PHP `mail()`, so the sign-up code needs SMTP. Copy `config/mail.local.example.php` to `config/mail.local.php` and fill it in, for example with a Gmail address and an App password. Both `.local` / `.server` files are ignored by git, so passwords never reach GitHub.
5. Sign up on the live site and check that the code arrives. If it doesn't, `logs/error.log` says why (for example a wrong SMTP password).

Times are saved and shown in Asia/Manila (`config/app.php`). The app sets the same timezone in MySQL on every connection, so "5 minutes ago" is right even if the host's MySQL runs in another timezone.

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
- Timelines: every item shows when it was posted and what happened since; every request keeps its status history; dates read "Just now", "5 hours ago", "Last week"
- Item verification: owners ask an admin to check an item; approved items get a Verified badge, which an edit removes
- Admin reviews: incidents, help requests and donation offers open on a review page with criteria checks, the member's history and related records; declines need a note the member can read
- Donation offers need a photo of the item
- Activity log: sign-ins and failed logins, filters by area, action and dates, paging, and flags for unusual activity
- Sign-up: show/hide password, and a live countdown until the code expires
- Passwords use `password_hash`. Queries that take user input use prepared statements. Pages escape output and check a CSRF token on every form.
