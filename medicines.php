<?php
require_once __DIR__ . '/includes/security.php';
require_login();
$u = current_user();
$isAdmin = $u['role'] === 'admin';

$q = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 60);
if ($q !== '' && detect_injection($q)) {
  raise_alert('INJECTION_ATTEMPT', 'Suspicious text in the medicine search box: ' . $q);
}
$like = '%' . addcslashes($q, '%_\\') . '%';
$st = db()->prepare('SELECT * FROM medicines WHERE name LIKE ? OR generic_name LIKE ? OR category LIKE ? ORDER BY name LIMIT 200');
$st->execute([$like, $like, $like]);
$rows = $st->fetchAll();

$page_title = 'Medicines';
require __DIR__ . '/includes/header.php';
?>
<h1>Medicines</h1>
<div class="toolbar">
  <form method="get" class="inline"><input name="q" value="<?= h($q) ?>" placeholder="Search name, generic, category" maxlength="60"> <button class="btn small">Search</button></form>
  <?php if ($isAdmin): ?><a class="btn" href="medicine_form.php">+ Add medicine</a><?php endif; ?>
</div>
<div class="card scroll">
  <table>
    <tr>
      <th>Name</th>
      <th>Generic</th>
      <th>Category</th>
      <th>Qty</th>
      <th>Expiry</th>
      <th>Supplier</th><?php if ($isAdmin): ?><th>Supplier contact (decrypted)</th>
        <th></th><?php endif; ?>
    </tr>
    <?php foreach ($rows as $r):
      $expired = $r['expiry_date'] < date('Y-m-d');
      $low = $r['quantity'] <= $r['reorder_level']; ?>
      <tr>
        <td><?= h($r['name']) ?></td>
        <td><?= h($r['generic_name']) ?></td>
        <td><?= h($r['category']) ?></td>
        <td><?= (int)$r['quantity'] ?> <?= h($r['unit']) ?> <?php if ($low): ?><span class="badge warn">low</span><?php endif; ?></td>
        <td><?= h($r['expiry_date']) ?> <?php if ($expired): ?><span class="badge bad">expired</span><?php endif; ?></td>
        <td><?= h($r['supplier_name']) ?></td>
        <?php if ($isAdmin): ?>
          <td><?= h(decrypt_text($r['supplier_contact_enc'])) ?></td>
          <td class="actions">
            <a class="btn small" href="medicine_form.php?id=<?= (int)$r['id'] ?>">Edit</a>
            <form method="post" action="medicine_delete.php" class="inline" data-confirm="Delete this medicine and its stock history?">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small danger">Delete</button></form>
          </td>
        <?php endif; ?>
      </tr>
    <?php endforeach;
    if (!$rows): ?><tr>
        <td colspan="8" class="muted">No medicines found.</td>
      </tr><?php endif; ?>
  </table>
</div>
<?php if (!$isAdmin): ?><p class="muted">Staff can view stock and record Stock In/Out. Only the Admin can add, edit or delete medicines.</p><?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>