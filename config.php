<?php
// ---- Database (default XAMPP values) ----
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'pharmastock');
define('DB_USER', 'root');
define('DB_PASS', '');

// ---- Security settings ----
define('MAX_FAILED_ATTEMPTS', 3);     // lock the account after 3 wrong passwords
define('LOCK_MINUTES', 15);           // how long the account stays locked

const CATEGORIES = ['Antibiotic', 'Analgesic', 'Antihistamine', 'Antihypertensive', 'Antidiabetic', 'Vitamin/Supplement', 'Antacid', 'Other'];
const UNITS = ['tablet', 'capsule', 'bottle', 'box', 'vial', 'sachet', 'tube'];
