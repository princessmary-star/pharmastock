<?php
require_once __DIR__ . '/includes/backup.php';
require_login();
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post_str('action', 10);
    try {
        if ($action === 'create') {
            $name = make_backup();
            audit_log('BACKUP_CREATE', "Created encrypted backup $name.");
            flash('ok', "Backup created: $name");
        } elseif ($action === 'restore') {
            $name = post_str('file', 40);
            if (empty($_POST['confirm'])) {
                flash('bad', 'Tick the confirmation box first. Restoring replaces all current data.');
            } else {
                restore_backup($name);
                audit_log('BACKUP_RESTORE', "Restored database from $name.");
                flash('ok', "Database restored from $name.");
            }
        }
    } catch (Throwable $e) {
        error_log($e->getMessage());
        audit_log('BACKUP_ERROR', $action . ' failed.');
        flash('bad', 'Backup action failed: ' . ($e instanceof RuntimeException ? $e->getMessage() : 'unexpected error.'));
    }
    header('Location: backup.php');
    exit;
}

$files = list_backups();
$page_title = 'Backup';
require __DIR__ . '/includes/header.php';
?>
<h1>Backup &amp; restore</h1>
<p class="muted">Backups are saved in the <code>backups/</code> folder and encrypted with AES-256. Copy the latest file to a flash drive or cloud storage. Restoring replaces application data but preserves the current audit log.</p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="create"><button class="btn">Create backup now</button></form>

<div class="card scroll"><h2>Available backups</h2>
<table><tr><th>File</th><th>Size</th><th>Created</th><th></th></tr>
<?php foreach ($files as $f): ?>
<tr><td><?= h($f['name']) ?></td><td><?= number_format($f['size'] / 1024, 1) ?> KB</td><td><?= h(date('Y-m-d H:i:s', $f['time'])) ?></td>
<td class="actions">
  <a class="btn small" href="backup_download.php?f=<?= h(urlencode($f['name'])) ?>">Download</a>
  <form method="post" class="inline" data-confirm="Restore this backup? Current application data will be replaced, but the audit log will be kept.">
    <?= csrf_field() ?><input type="hidden" name="action" value="restore"><input type="hidden" name="file" value="<?= h($f['name']) ?>">
    <label class="check"><input type="checkbox" name="confirm" value="1"> I understand</label>
    <button class="btn small danger">Restore</button></form>
</td></tr>
<?php endforeach; if (!$files): ?><tr><td colspan="4" class="muted">No backups yet.</td></tr><?php endif; ?>
</table></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
