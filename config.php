<?php
// Local XAMPP defaults. Set environment variables before deploying.
define('APP_ENV', strtolower(getenv('APP_ENV') ?: 'development'));
define('DB_HOST', getenv('PHARMA_DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('PHARMA_DB_NAME') ?: 'pharmastock');
define('DB_USER', getenv('PHARMA_DB_USER') ?: 'root');
define('DB_PASS', getenv('PHARMA_DB_PASS') !== false ? getenv('PHARMA_DB_PASS') : '');
define('APP_TIMEZONE', getenv('APP_TIMEZONE') ?: 'Asia/Manila');
define('MYSQL_TIMEZONE', getenv('MYSQL_TIMEZONE') ?: '+08:00');
date_default_timezone_set(APP_TIMEZONE);

// ---- Security settings ----
define('SESSION_TIMEOUT', 600);       // idle seconds before auto logout (10 min)
define('IP_ALERT_THRESHOLD', 5);      // failed logins from one IP in 10 min -> intrusion alert
define('ACCOUNT_LOCK_THRESHOLD', 5);  // consecutive failed logins before locking an account
define('ACCOUNT_LOCK_MINUTES', 10);   // duration of an account lock

$appSecret = getenv('PHARMA_KEY');
if (APP_ENV === 'production' && (!$appSecret || strlen($appSecret) < 32 || DB_USER === 'root' || DB_PASS === '')) {
    error_log('Production configuration requires PHARMA_KEY (32+ characters) and a non-root MySQL account with a password.');
    http_response_code(500);
    exit('The application is not configured for production. Contact the administrator.');
}
define('APP_KEY', hash('sha256', $appSecret ?: 'CHANGE_ME_before_real_use_PharmaStock', true));

define('BACKUP_DIR', __DIR__ . '/backups');
const CATEGORIES = ['Antibiotic', 'Analgesic', 'Antihistamine', 'Antihypertensive', 'Antidiabetic', 'Vitamin/Supplement', 'Antacid', 'Other'];
const UNITS = ['tablet', 'capsule', 'bottle', 'box', 'vial', 'sachet', 'tube'];
