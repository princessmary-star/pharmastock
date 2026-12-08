<?php
// ---- Database (default XAMPP values) ----
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'pharmastock');
define('DB_USER', 'root');
define('DB_PASS', '');

// ---- Security settings ----
define('MAX_FAILED_ATTEMPTS', 3);     // lock the account after 3 wrong passwords
define('LOCK_MINUTES', 15);           // how long the account stays locked
define('SESSION_TIMEOUT', 600);       // idle seconds before auto logout (10 min)
define('IP_ALERT_THRESHOLD', 5);      // failed logins from one IP in 10 min -> intrusion alert

// AES-256 key. Set a real secret in the PHARMA_KEY environment variable
// (or replace the text below) BEFORE you enter real data. Never commit the real key.
define('APP_KEY', hash('sha256', getenv('PHARMA_KEY') ?: 'CHANGE_ME_before_real_use_PharmaStock', true));

define('BACKUP_DIR', __DIR__ . '/backups');
const CATEGORIES = ['Antibiotic', 'Analgesic', 'Antihistamine', 'Antihypertensive', 'Antidiabetic', 'Vitamin/Supplement', 'Antacid', 'Other'];
const UNITS = ['tablet', 'capsule', 'bottle', 'box', 'vial', 'sachet', 'tube'];
