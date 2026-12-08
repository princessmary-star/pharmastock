<?php
require_once __DIR__ . '/includes/backup.php';
require_login();
require_role('admin');

$name = (string)($_GET['f'] ?? '');
if (!valid_backup_name($name)) {
    http_response_code(404);
    exit('Backup not found.');
}
audit_log('BACKUP_DOWNLOAD', "Downloaded $name.");
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $name . '"');
header('Content-Length: ' . filesize(BACKUP_DIR . '/' . $name));
readfile(BACKUP_DIR . '/' . $name);
