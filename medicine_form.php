<?php
require_once __DIR__ . '/includes/security.php';
require_login();
require_role('admin');
$pdo = db();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$med = ['name' => '', 'generic_name' => '', 'category' => CATEGORIES[0], 'unit' => UNITS[0], 'quantity' => 0,
        'reorder_level' => 20, 'expiry_date' => '', 'supplier_name' => ''];

if ($id) {
    $st = $pdo->prepare('SELECT * FROM medicines WHERE id = ?');
    $st->execute([$id]);
    $med = $st->fetch();
    if (!$med) {
        http_response_code(404);
        exit('Medicine not found.');
    }
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $med['name']          = post_str('name', 100);
    $med['generic_name']  = post_str('generic_name', 100);
    $med['category']      = post_str('category', 40);
    $med['unit']          = post_str('unit', 20);
    $med['expiry_date']   = post_str('expiry_date', 10);
    $med['supplier_name'] = post_str('supplier_name', 100);
    $med['reorder_level'] = post_str('reorder_level', 6);
    if (!$id) {
        $med['quantity'] = post_str('quantity', 6);
    }

    if ($med['name'] === '')                              $errors[] = 'Medicine name is required.';
    if (!in_array($med['category'], CATEGORIES, true))    $errors[] = 'Choose a valid category.';
    if (!in_array($med['unit'], UNITS, true))             $errors[] = 'Choose a valid unit.';
    if (!valid_date($med['expiry_date']))                 $errors[] = 'Expiry date must be a valid date.';
    if (!ctype_digit((string)$med['reorder_level']))      $errors[] = 'Reorder level must be a whole number (0 or more).';
    if (!$id && !ctype_digit((string)$med['quantity']))   $errors[] = 'Starting quantity must be a whole number (0 or more).';

    if (!$errors) {
        if ($id) {
            $pdo->prepare('UPDATE medicines SET name=?, generic_name=?, category=?, unit=?, reorder_level=?, expiry_date=?, supplier_name=? WHERE id=?')
                ->execute([$med['name'], $med['generic_name'] ?: null, $med['category'], $med['unit'], (int)$med['reorder_level'], $med['expiry_date'], $med['supplier_name'] ?: null, $id]);
            audit_log('MEDICINE_EDIT', "Edited medicine #$id ({$med['name']}).");
        } else {
            $pdo->prepare('INSERT INTO medicines (name, generic_name, category, unit, quantity, reorder_level, expiry_date, supplier_name) VALUES (?,?,?,?,?,?,?,?)')
                ->execute([$med['name'], $med['generic_name'] ?: null, $med['category'], $med['unit'], (int)$med['quantity'], (int)$med['reorder_level'], $med['expiry_date'], $med['supplier_name'] ?: null]);
            audit_log('MEDICINE_ADD', "Added medicine {$med['name']} with starting stock {$med['quantity']}.");
        }
        flash('ok', 'Medicine saved.');
        header('Location: medicines.php');
        exit;
    }
}

$page_title = $id ? 'Edit medicine' : 'Add medicine';
require __DIR__ . '/includes/header.php';
?>
<h1><?= h($page_title) ?></h1>
<?php foreach ($errors as $e): ?><div class="alert bad"><?= h($e) ?></div><?php endforeach; ?>
<form method="post" class="card form">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
  <label>Name * <input name="name" maxlength="100" value="<?= h($med['name']) ?>" required></label>
  <label>Generic name <input name="generic_name" maxlength="100" value="<?= h($med['generic_name']) ?>"></label>
  <label>Category
    <select name="category"><?php foreach (CATEGORIES as $c): ?><option <?= $c === $med['category'] ? 'selected' : '' ?>><?= h($c) ?></option><?php endforeach; ?></select></label>
  <label>Unit
    <select name="unit"><?php foreach (UNITS as $c): ?><option <?= $c === $med['unit'] ? 'selected' : '' ?>><?= h($c) ?></option><?php endforeach; ?></select></label>
  <?php if (!$id): ?><label>Starting quantity <input name="quantity" inputmode="numeric" value="<?= h($med['quantity']) ?>"></label>
  <?php else: ?><p class="muted">Current quantity: <?= (int)$med['quantity'] ?>. Change it using Stock In/Out so it is recorded.</p><?php endif; ?>
  <label>Reorder level <input name="reorder_level" inputmode="numeric" value="<?= h($med['reorder_level']) ?>"></label>
  <label>Expiry date * <input type="date" name="expiry_date" value="<?= h($med['expiry_date']) ?>" required></label>
  <label>Supplier name <input name="supplier_name" maxlength="100" value="<?= h($med['supplier_name']) ?>"></label>
  <button class="btn">Save</button> <a class="btn small" href="medicines.php">Cancel</a>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
