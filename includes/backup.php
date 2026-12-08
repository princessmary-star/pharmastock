<?php
require_once __DIR__ . '/security.php';

const BACKUP_TABLES = ['users', 'medicines', 'stock_movements', 'audit_log', 'security_alerts'];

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
    $pdo = db();
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    try {
        foreach (BACKUP_TABLES as $t) {
            if (!isset($dump['tables'][$t])) {
                throw new RuntimeException("Table $t is missing in the backup.");
            }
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
    } finally {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
}
