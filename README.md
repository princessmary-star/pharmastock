# PharmaStock - Secure Pharmacy Stock System
IT311 Information Assurance and Security - Performance Innovative Task (Secure Mini System)

A small web system for a neighborhood pharmacy: medicines, stock in/out, expiry and low-stock tracking, with 8 security features built in.
Stack: PHP 8 + MySQL/MariaDB (XAMPP), plain HTML/CSS/JS.

## How to install and run (XAMPP, Windows)
1. Install XAMPP. Open the XAMPP Control Panel and **Start** Apache and MySQL.
2. Copy the `pharmastock` folder to `C:\xampp\htdocs\`.
3. Open http://localhost/phpmyadmin -> **Import** tab -> choose `database.sql` -> **Go**.
   (This creates the `pharmastock` database and all tables.)
   If upgrading an existing installation, back up the database, then run `migrations/20261208_inventory_security.sql` once in phpMyAdmin before using the updated app.
4. Open http://localhost/pharmastock/setup.php once. It creates the test accounts and sample medicines.
5. **Delete `setup.php`** (it only works once, but it should not stay on a real server).
6. Open http://localhost/pharmastock/ and log in.

Local XAMPP defaults use MySQL `root` with no password. For deployment, configure `APP_ENV=production`, `PHARMA_DB_HOST`, `PHARMA_DB_NAME`, `PHARMA_DB_USER`, `PHARMA_DB_PASS`, `PHARMA_KEY` (at least 32 characters), and HTTPS in the web server. Production refuses the development root/no-password configuration and rejects HTTP requests. Set `APP_TIMEZONE` and `MYSQL_TIMEZONE` together if deploying outside Manila.
XAMPP already has the `openssl` and `mbstring` PHP extensions turned on, which this system needs.

**Before using real data:** set `PHARMA_KEY` to a long secret. This is the AES encryption key. If you lose it, encrypted data and backups cannot be opened.

Passwords must be 8–72 printable ASCII characters with uppercase, lowercase, a number, and a special character. Emojis and other Unicode characters are rejected. Admins can issue a one-time temporary password from the Users page; the user must change it at next login. Repeated failures are throttled per IP instead of locking the target account.

Medicines are archived rather than deleted. Stock receipts record an expiry date per batch; dispensed stock consumes earliest-expiring unexpired batches first. Damaged/expired write-offs are recorded separately. Restoring even an older backup preserves the current audit log.

## Test accounts
| Username | Password      | Role  |
|----------|---------------|-------|
| admin    | Admin@12345   | Admin |
| staff    | Staff@12345   | Staff |

Accounts created by the Admin must change their temporary password at first login.

## The 8 security features and where they are in the code
| # | Feature | Where | How to show it in the demo |
|---|---------|-------|----------------------------|
| 1 | Secure login (salted hash) | `includes/auth.php`, `users` table | Open `users` in phpMyAdmin: `password_hash` starts with `$2y$` (bcrypt, salt included). No plain text. |
| 2 | Password rules and IP throttling | `password_errors()` in `includes/security.php`; throttling in `includes/auth.php` | Try a weak password, then repeatedly fail from one IP; the IP is temporarily blocked without locking the account. |
| 3 | Roles (Admin, Staff) | `require_role()` in `includes/security.php` | Log in as `staff`: no Users, Audit, Backup menu; opening `users.php` gives 403. |
| 4 | Audit log | `audit_log()` in `includes/audit.php`; page `audit_view.php` | Do some actions, then open Audit & Alerts as Admin. |
| 5 | Intrusion alert | `raise_alert()` in `includes/audit.php` | Lock an account, try `' OR '1'='1` as username, or open `users.php` as staff. A red banner appears on the Admin dashboard. 5 failed logins from one IP also raise a BRUTE_FORCE alert. |
| 6 | Encryption (AES) | `encrypt_text()` / `decrypt_text()` in `includes/security.php` (AES-256-GCM) | Supplier contact is shown to Admin only; in phpMyAdmin the column `supplier_contact_enc` is unreadable text. |
| 7 | Backup and restore | `includes/backup.php`, page `backup.php` | Create a backup, archive a medicine, restore the backup, and verify the current audit log remains. Backup files are AES-encrypted. |
| 8 | Input validation / SQL injection blocked | PDO prepared statements in `includes/db.php` and every page; checks in `includes/security.php` | Type `' OR 1=1 --` in the search box or login: nothing leaks, and an alert is logged. |

Innovation features: session timeout (10 min idle), password strength meter, CSRF tokens, security headers (CSP, X-Frame-Options), encrypted backups with tamper detection, per-batch expiry tracking, and Manila timezone alignment.

## Project structure
```
config.php            settings (database, rate limit, timeout, timezone, AES key)
database.sql          schema (import first)
migrations/           one-time SQL migration for existing installations
setup.php             one-time seed of test accounts and sample data (delete after use)
login.php logout.php dashboard.php medicines.php medicine_form.php medicine_delete.php
stock.php users.php change_password.php audit_view.php backup.php backup_download.php
includes/             db, audit/alerts, security helpers, auth, backup, page layout
assets/               style.css, app.js
backups/              encrypted backups (blocked from the web by .htaccess)
```

## Notes for the security pack
- Supplier contact numbers are the only encrypted field; passwords are hashed (not encrypted) on purpose.
- The system stores no patient data (data minimization, RA 10173).
- Backups are made by the Admin by clicking a button; there is no automatic schedule.
