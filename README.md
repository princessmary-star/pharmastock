# PharmaStock
IT311 Secure Mini System - features included in this version:
1. Secure login (salted bcrypt hash)  2. Password rules and lockout  3. Roles (Admin, Staff)  4. Audit log

Pharmacy stock basics are included so the audit log has something to record: medicines list, add/edit/delete (Admin), Stock In/Out, low-stock and expiry warnings.
Not included yet: intrusion alert, AES encryption, backup and restore, injection alerts, session timeout.

## Install (XAMPP)
1. Start Apache and MySQL in the XAMPP Control Panel.
2. Copy this folder to `C:\xampp\htdocs\pharmastock\`.
3. Open http://localhost/phpmyadmin -> Import tab -> choose `database.sql` -> Go.
4. Open http://localhost/pharmastock/setup.php once, then delete `setup.php`.
5. Open http://localhost/pharmastock/ and log in.

Uses the database `pharmastock`. If you already have a database with this name, drop it in phpMyAdmin before importing.

## Test accounts
| Username | Password    | Role  |
|----------|-------------|-------|
| admin    | Admin@12345 | Admin |
| staff    | Staff@12345 | Staff |

## Where each feature is
| Feature | File |
|---|---|
| 1 Secure login | `includes/auth.php` (`password_verify`), `setup.php` and `users.php` (`password_hash`) |
| 2 Password rules and lockout | `password_errors()` in `includes/security.php`; lockout in `includes/auth.php`; limits in `config.php` |
| 3 Roles | `require_role()` in `includes/security.php`; menus in `includes/header.php` |
| 4 Audit log | `audit_log()` in `includes/audit.php`; page `audit_view.php` |
