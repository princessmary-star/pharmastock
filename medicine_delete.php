<?php
require_once __DIR__ . '/includes/security.php';
require_login();
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $action = post_str('action', 10);
    $st = db()->prepare('SELECT name, is_active FROM medicines WHERE id = ?');
    $st->execute([$id]);
    if ($medicine = $st->fetch()) {
        $active = $action === 'restore' ? 1 : 0;
        db()->prepare('UPDATE medicines SET is_active = ? WHERE id = ?')->execute([$active, $id]);
        audit_log($active ? 'MEDICINE_RESTORE' : 'MEDICINE_ARCHIVE', ($active ? 'Restored' : 'Archived') . " medicine #$id ({$medicine['name']}).");
        flash('ok', $active ? 'Medicine restored.' : 'Medicine archived. Its stock and history were retained.');
    }
}
header('Location: medicines.php');
exit;
