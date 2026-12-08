<?php
require_once __DIR__ . '/includes/security.php';
require_login();
$u = current_user();
$isAdmin = $u['role'] === 'admin';
$showArchived = $isAdmin && ($_GET['include_archived'] ?? '') === '1';

$q = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 60);
if ($q !== '' && detect_injection($q)) {
  raise_alert('INJECTION_ATTEMPT', 'Suspicious text in the medicine search box: ' . $q);
}
$like = '%' . addcslashes($q, '%_\\') . '%';
$st = db()->prepare('SELECT * FROM medicines WHERE is_active = ? AND (name LIKE ? OR generic_name LIKE ? OR category LIKE ?) ORDER BY name LIMIT 200');
$st->execute([$showArchived ? 0 : 1, $like, $like, $like]);
$rows = $st->fetchAll();
$batchesByMedicine = [];
if ($rows) {
  $ids = array_column($rows, 'id');
  $placeholders = implode(',', array_fill(0, count($ids), '?'));
  $st = db()->prepare("SELECT medicine_id, expiry_date, quantity FROM medicine_batches WHERE medicine_id IN ($placeholders) ORDER BY expiry_date, id");
  $st->execute($ids);
  foreach ($st->fetchAll() as $batch) {
    $batchesByMedicine[$batch['medicine_id']][] = $batch;
  }
}

$page_title = 'Medicines';
require __DIR__ . '/includes/header.php';
?>
<h1>Medicines</h1>
<div class="toolbar">
  <form method="get" class="inline"><input name="q" value="<?= h($q) ?>" placeholder="Search name, generic, category" maxlength="60"> <button class="btn small">Search</button></form>
  <?php if ($isAdmin): ?><a class="btn" href="medicine_form.php">+ Add medicine</a><?php endif; ?>
  <?php if ($isAdmin): ?><a class="btn small" href="medicines.php<?= $showArchived ? '' : '?include_archived=1' ?>"><?= $showArchived ? 'Hide archived' : 'Show archived' ?></a><?php endif; ?>
</div>
<div class="card scroll">
  <table>
    <tr>
      <th>Name</th>
      <th>Generic</th>
      <th>Category</th>
      <th>Qty</th>
      <th>Batch expiry (quantity)</th>
      <th>Supplier</th><?php if ($isAdmin): ?><th>Supplier contact (decrypted)</th>
        <th>Status</th>
        <th></th><?php endif; ?>
    </tr>
    <?php foreach ($rows as $r):
      $medicineBatches = $batchesByMedicine[$r['id']] ?? [];
      $low = $r['quantity'] <= $r['reorder_level']; ?>
      <tr>
        <td><?= h($r['name']) ?></td>
        <td><?= h($r['generic_name']) ?></td>
        <td><?= h($r['category']) ?></td>
        <td><?= (int)$r['quantity'] ?> <?= h($r['unit']) ?> <?php if ($low): ?><span class="badge warn">low</span><?php endif; ?></td>
        <td><?php if ($medicineBatches): ?><?php foreach ($medicineBatches as $batch): ?>
          <?= h($batch['expiry_date']) ?> (<?= (int)$batch['quantity'] ?>)<?php if ($batch['expiry_date'] < date('Y-m-d')): ?> <span class="badge bad">expired</span><?php endif; ?><br>
        <?php endforeach; ?><?php else: ?>No batches<?php endif; ?></td>
        <td><?= h($r['supplier_name']) ?></td>
        <?php if ($isAdmin): ?>
          <td><?= h(decrypt_text($r['supplier_contact_enc'])) ?></td>
          <td><?= $r['is_active'] ? 'Active' : 'Archived' ?></td>
          <td class="actions">
            <a class="btn small" href="medicine_form.php?id=<?= (int)$r['id'] ?>">Edit</a>
            <form method="post" action="medicine_delete.php" class="inline" data-confirm="<?= $r['is_active'] ? 'Archive this medicine? Its stock and history will be kept.' : 'Restore this medicine?' ?>">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="<?= $r['is_active'] ? 'archive' : 'restore' ?>"><button class="btn small <?= $r['is_active'] ? 'danger' : '' ?>"><?= $r['is_active'] ? 'Archive' : 'Restore' ?></button></form>
          </td>
        <?php endif; ?>
      </tr>
    <?php endforeach;
    if (!$rows): ?><tr>
        <td colspan="<?= $isAdmin ? '9' : '6' ?>" class="muted">No medicines found.</td>
      </tr><?php endif; ?>
  </table>
</div>
<?php if (!$isAdmin): ?><p class="muted">Staff can view stock and record Stock In/Out. Only the Admin can add, edit or delete medicines.</p><?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>