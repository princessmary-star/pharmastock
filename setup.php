<?php
// Run ONCE after importing database.sql:  http://localhost/pharmastock/setup.php
// Creates the test accounts and sample medicines. DELETE THIS FILE afterwards.
require_once __DIR__ . '/includes/security.php';
$pdo = db();

if ((int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
    exit("Setup already done (users exist). Delete setup.php.\n");
}
$ins = $pdo->prepare('INSERT INTO users (username, full_name, password_hash, role) VALUES (?,?,?,?)');
$ins->execute(['admin', 'Pharmacy Admin', password_hash('Admin@12345', PASSWORD_DEFAULT), 'admin']);
$ins->execute(['staff', 'Pharmacy Staff', password_hash('Staff@12345', PASSWORD_DEFAULT), 'staff']);

$med = $pdo->prepare('INSERT INTO medicines (name, generic_name, category, unit, quantity, reorder_level, expiry_date, supplier_name) VALUES (?,?,?,?,?,?,?,?)');
$batch = $pdo->prepare('INSERT INTO medicine_batches (medicine_id, expiry_date, quantity) VALUES (?,?,?)');
$samples = [
    ['Biogesic 500mg', 'Paracetamol', 'Analgesic', 'tablet', 240, 100, '+10 months', 'Unilab Distribution'],
    ['Amoxil 500mg', 'Amoxicillin', 'Antibiotic', 'capsule', 60, 80, '+6 months', 'Mercury Supply'],
    ['Cetirizine 10mg', 'Cetirizine', 'Antihistamine', 'tablet', 150, 50, '+14 months', 'Mercury Supply'],
    ['Losartan 50mg', 'Losartan', 'Antihypertensive', 'tablet', 15, 40, '+3 weeks', 'Unilab Distribution'],
    ['Vitamin C 500mg', 'Ascorbic acid', 'Vitamin/Supplement', 'tablet', 300, 100, '-1 month', 'HealthPlus Trading'],
];
foreach ($samples as $s) {
    $expiry = date('Y-m-d', strtotime($s[6]));
    $med->execute([$s[0], $s[1], $s[2], $s[3], $s[4], $s[5], $expiry, $s[7]]);
    $batch->execute([(int)$pdo->lastInsertId(), $expiry, $s[4]]);
}
audit_log('SETUP', 'Created test accounts and sample medicines.', null, 'setup');
echo "Setup complete.\nadmin / Admin@12345\nstaff / Staff@12345\nNow DELETE setup.php.\n";
