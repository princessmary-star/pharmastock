<?php
require_once __DIR__ . '/includes/security.php';
require_login();
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $st = db()->prepare('SELECT name FROM medicines WHERE id = ?');
    $st->execute([$id]);
    if ($name = $st->fetchColumn()) {
        db()->prepare('DELETE FROM medicines WHERE id = ?')->execute([$id]);
        audit_log('MEDICINE_DELETE', "Deleted medicine #$id ($name).");
        flash('ok', 'Medicine deleted.');
    }
}
header('Location: medicines.php');
exit;
