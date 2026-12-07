## Circlo

A neighborhood web application for giving, lending, and borrowing reusable items, and coordinating community donations after local disasters. Built with PHP, MySQL, HTML, CSS, and JavaScript for **WS 101**.

## Setup Instructions (Fresh XAMPP Install)

### Prerequisites
- [XAMPP](https://www.apachefriends.org/) with **PHP 8.0+** and **MySQL / MariaDB**

### Steps
1. **Place the project in XAMPP's `htdocs` folder**
   ```bash
   cd C:\xampp\htdocs
   git clone https://github.com/SapphirDev1146/ws101project-Circlo-App.git
   ```
   *(Or download and extract the repository ZIP into `C:\xampp\htdocs\ws101project-Circlo-App`.)*

2. **Start Apache and MySQL**
   - Open the **XAMPP Control Panel** and click **Start** on both **Apache** and **MySQL**.

3. **Import the database**
   - Open phpMyAdmin at `http://localhost/phpmyadmin`.
   - Click the **Import** tab, select `database/circlo.sql`, and click **Import**.
   - This automatically creates the `circlo_db` database, all required tables, default item categories, and the default admin account.
   - *CLI alternative (optional):*
     ```powershell
     C:\xampp\php\php.exe C:\xampp\htdocs\ws101project-Circlo-App\database\import.php
     ```

4. **Run the app**
   - Open `http://localhost/ws101project-Circlo-App/` in your browser.
   - The app connects automatically to local MySQL (`127.0.0.1`, port `3306` or `3307`, user `root`, blank password).
   - **Testing member sign-up on localhost:** New member accounts require a 6-digit email verification code. On XAMPP without SMTP configured, verification codes are automatically saved to `logs/mail.log`.

---

## Default Admin Account (For Testing)

After importing `database/circlo.sql`, sign in at `http://localhost/ws101project-Circlo-App/login.php` using:

| Field | Value |
|---|---|
| **Email** | `admin@circlo.app` |
| **Password** | `Admin@1234` |
| **Role** | Admin (`admin/index.php`) |

---

## Key Features

- **User Accounts & Role-Based Access:** Sign up with 6-digit email OTP verification, login/logout, session timeouts, login rate limiting, and separate Member and Admin dashboards.
- **Everyday Item Sharing & Admin Review:** Members submit items to give or lend; admins review submitted details and accept (publishing with a **Verified** badge) or reject with feedback.
- **Search, Filters & Requests:** Browse, search, and filter available listings by category, type, and zone; request items, accept/decline requests, and record handovers with full item and request timelines.
- **Disaster Help & Verified Incidents:** Report local incidents with photo uploads, view admin-verified incident reports with images, post prioritized assistance requests, and offer donations with photos.
- **Admin Moderation & Audit Log:** Manage users, categories, item reviews, listings, incidents, assistance requests, and donation offers, plus filterable activity logs with CSV export.
- **Security:** `password_hash()` password storage, prepared PDO statements, output escaping, and CSRF tokens on all forms.
