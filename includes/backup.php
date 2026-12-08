<?php
require_once __DIR__ . '/security.php';

const BACKUP_TABLES = ['users', 'medicines', 'medicine_batches', 'stock_movements', 'audit_log', 'security_alerts'];

// Feature 7: backup. Dumps every table to JSON, then encrypts the whole file with AES-256-GCM.
function make_backup(): string
{
    $pdo  = db();
    $dump = ['created' => date('c'), 'tables' => []];
    foreach (BACKUP_TABLES as $t) {
        $create = $pdo->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1];
        $dump['tables'][$t] = ['create' => $create, 'rows' => $pdo->query("SELECT * FROM `$t`")->fetchAll()];
    }
    if (!is_dir(BACKUP_DIR)) {
        mkdir(BACKUP_DIR, 0750, true);
    }
    $name = 'backup_' . date('Ymd_His') . '.psbak';
    file_put_contents(BACKUP_DIR . '/' . $name, encrypt_text(json_encode($dump, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)));
    return $name;
}

function valid_backup_name(string $n): bool
{
    return (bool)preg_match('/^backup_\d{8}_\d{6}\.psbak$/', $n) && is_file(BACKUP_DIR . '/' . $n);
}

function list_backups(): array
{
    $files = glob(BACKUP_DIR . '/backup_*.psbak') ?: [];
    rsort($files);
    return array_map(fn($f) => ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f)], $files);
}

// Restore: decrypt (the GCM tag also proves the file was not changed), then rebuild every table.
function restore_backup(string $name): void
{
    if (!valid_backup_name($name)) {
        throw new RuntimeException('Backup file not found.');
    }
    $json = decrypt_text(file_get_contents(BACKUP_DIR . '/' . $name));
    $dump = json_decode($json, true);
    if (!is_array($dump) || empty($dump['tables'])) {
        throw new RuntimeException('Backup is unreadable or was tampered with.');
    }
    $legacyBatchFormat = !isset($dump['tables']['medicine_batches']);
    foreach (BACKUP_TABLES as $t) {
        if ($legacyBatchFormat && $t === 'medicine_batches') continue;
        if (!isset($dump['tables'][$t]['create'], $dump['tables'][$t]['rows'])) {
            throw new RuntimeException("Table $t is missing in the backup.");
        }
    }

    $pdo = db();
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    try {
        foreach (BACKUP_TABLES as $t) {
            if ($t === 'audit_log') continue;
            if ($legacyBatchFormat && $t === 'medicine_batches') continue;
            $pdo->exec("DROP TABLE IF EXISTS `$t`");
            $pdo->exec($dump['tables'][$t]['create']);
            foreach ($dump['tables'][$t]['rows'] as $row) {
                $cols = array_keys($row);
                foreach ($cols as $c) {
                    if (!preg_match('/^[a-z_]+$/', $c)) {
                        throw new RuntimeException('Invalid column name in backup.');
                    }
                }
                $sql = "INSERT INTO `$t` (`" . implode('`,`', $cols) . '`) VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
                $pdo->prepare($sql)->execute(array_values($row));
            }
        }
        if ($legacyBatchFormat) {
            $st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?');
            foreach (['supplier_contact_enc' => 'TEXT NULL', 'is_active' => 'TINYINT(1) NOT NULL DEFAULT 1'] as $column => $definition) {
                $st->execute([DB_NAME, 'medicines', $column]);
                if (!(int)$st->fetchColumn()) {
                    $pdo->exec("ALTER TABLE medicines ADD COLUMN `$column` $definition");
                }
            }
            $pdo->exec('CREATE TABLE medicine_batches (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                medicine_id INT UNSIGNED NOT NULL,
                expiry_date DATE NOT NULL,
                quantity INT UNSIGNED NOT NULL DEFAULT 0,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX (medicine_id, expiry_date),
                FOREIGN KEY (medicine_id) REFERENCES medicines(id) ON DELETE CASCADE
            ) ENGINE=InnoDB');
            $pdo->exec('INSERT INTO medicine_batches (medicine_id, expiry_date, quantity) SELECT id, expiry_date, quantity FROM medicines WHERE quantity > 0');
            $pdo->exec('ALTER TABLE stock_movements ADD COLUMN batch_id INT UNSIGNED NULL, ADD CONSTRAINT fk_stock_movements_batch FOREIGN KEY (batch_id) REFERENCES medicine_batches(id) ON DELETE SET NULL');
        }
    } finally {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
}
