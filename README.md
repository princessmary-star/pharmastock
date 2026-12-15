# PharmaStock

**Secure Pharmacy Stock System**
IT311 Information Assurance and Security • Performance Innovative Task (Secure Mini System)

## Overview

A small web system for a neighborhood pharmacy. It tracks medicines, stock in and out, expiry dates, and low-stock levels, with 8 security features built in.

| Item | Details |
| --- | --- |
| Stack | PHP 8, MySQL / MariaDB (XAMPP), plain HTML / CSS / JS |
| Platform | XAMPP on Windows |
| Security features | 8 built in |

## How to Install and Run

### Using XAMPP on Windows

1. Install XAMPP. Open the XAMPP Control Panel and Start Apache and MySQL.
2. Copy the `pharmastock` folder to `C:\xampp\htdocs`.
3. Open http://localhost/phpmyadmin → Import tab → choose `database.sql` → Go. This creates the `pharmastock` database and all tables.
4. Open http://localhost/pharmastock/setup.php once. It creates the test accounts and sample medicines.
5. Delete `setup.php`. It only works once, but it should not stay on a real server.
6. Open http://localhost/pharmastock/ and log in.

## Configuration Notes

- If your MySQL root user has a password, change `DB_USER` / `DB_PASS` in `config.php`.
- XAMPP already enables the `openssl` and `mbstring` PHP extensions this system needs.
- The app uses Apache `mod_rewrite` for clean URLs. Keep the module enabled (it is by default in XAMPP).
- Pages work without the `.php` suffix, for example http://localhost/pharmastock/login.

**Before using real data:** set the environment variable `PHARMA_KEY` to a long secret (or replace the text in `APP_KEY` in `config.php`). This is the AES encryption key. If you lose it, encrypted data and backups cannot be opened.

## Test Accounts

| Username | Password | Role |
| --- | --- | --- |
| admin | Admin@12345 | Admin |
| staff | Staff@12345 | Staff |

Accounts created by the Admin must change their temporary password at first login.

## Login Lockout

- Five consecutive incorrect passwords lock that user account for 10 minutes.
- A correct login clears the failed-attempt counter; the next login after lock expiry clears it too.
- Admins can also clear the account lock from the Users page.
- Separately, five failed logins from the same IP within 10 minutes trigger a brute-force alert and temporarily block login attempts from that IP.
- When either lockout applies, the login page reports a temporary lockout instead of incorrectly saying the credentials are invalid. Wait 10 minutes before retrying.

## Project Structure

| File / Folder | Purpose |
| --- | --- |
| `config.php` | Settings: database, lockout, timeout, AES key |
| `database.sql` | Schema (import first) |
| `setup.php` | One-time seed of test accounts and sample data (delete after use) |
| `login.php`, `logout.php` | Sign in and sign out |
| `dashboard.php` | Overview of stock, expiry, and low-stock alerts |
| `medicines.php`, `medicine_form.php`, `medicine_delete.php` | Manage the medicine list |
| `stock.php` | Stock in / out |
| `users.php`, `change_password.php` | User accounts and password changes |
| `audit_view.php` | Audit log viewer |
| `backup.php`, `backup_download.php` | Create and download encrypted backups |
| `includes/` | Database, audit / alerts, security helpers, auth, backup, page layout |
| `assets/` | `style.css`, `app.js` |
| `backups/` | Encrypted backups (blocked from the web by `.htaccess`) |

## Notes for the Security Pack

- **Encryption:** supplier contact numbers are the only encrypted field.
- **Passwords:** hashed, not encrypted, on purpose.
- **Data minimization:** the system stores no patient data (RA 10173).
- **Backups:** made by the Admin with a button click. There is no automatic schedule.