<?php
require_once __DIR__ . '/includes/security.php';
require_login();
require_role('admin');
$pdo = db();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$batches = [];
$med = [
    'name' => '',
    'generic_name' => '',
    'category' => CATEGORIES[0],
    'unit' => UNITS[0],
    'quantity' => 0,
    'reorder_level' => 20,
    'expiry_date' => '',
    'supplier_name' => '',
    'supplier_contact' => ''
];

if ($id) {
    $st = $pdo->prepare('SELECT * FROM medicines WHERE id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) {
        http_response_code(404);
        exit('Medicine not found.');
    }
    $med = $row + ['supplier_contact' => decrypt_text($row['supplier_contact_enc'])];
    $st = $pdo->prepare('SELECT expiry_date, quantity FROM medicine_batches WHERE medicine_id = ? ORDER BY expiry_date, id');
    $st->execute([$id]);
    $batches = $st->fetchAll();
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $med['name']             = post_str('name', 100);
    $med['generic_name']     = post_str('generic_name', 100);
    $med['category']         = post_str('category', 40);
    $med['unit']             = post_str('unit', 20);
    if (!$id) {
        $med['expiry_date'] = post_str('expiry_date', 10);
    }
    $med['supplier_name']    = post_str('supplier_name', 100);
    $med['supplier_contact'] = post_str('supplier_contact', 20);
    $med['reorder_level']    = post_str('reorder_level', 6);
    if (!$id) {
        $med['quantity'] = post_str('quantity', 6);
    }

    foreach (['name' => $med['name'], 'generic' => $med['generic_name'], 'supplier' => $med['supplier_name']] as $label => $val) {
        if (detect_injection($val)) {
            raise_alert('INJECTION_ATTEMPT', "Suspicious text in medicine form ($label): $val");
            $errors[] = 'Invalid characters in the ' . $label . ' field.';
        }
    }
    if ($med['name'] === '')                                   $errors[] = 'Medicine name is required.';
    if (!in_array($med['category'], CATEGORIES, true))         $errors[] = 'Choose a valid category.';
    if (!in_array($med['unit'], UNITS, true))                  $errors[] = 'Choose a valid unit.';
    if (!$id && (!valid_date($med['expiry_date']) || $med['expiry_date'] <= date('Y-m-d'))) $errors[] = 'Expiry date must be a valid future date.';
    if (!ctype_digit((string)$med['reorder_level']))           $errors[] = 'Reorder level must be a whole number (0 or more).';
    if (!$id && !ctype_digit((string)$med['quantity']))        $errors[] = 'Starting quantity must be a whole number (0 or more).';
    if ($med['supplier_contact'] !== '' && !valid_phone($med['supplier_contact'])) $errors[] = 'Supplier contact must be a phone number (digits, +, -, spaces).';

    if (!$errors) {
        $enc = $med['supplier_contact'] === '' ? null : encrypt_text($med['supplier_contact']);
        if ($id) {
            $pdo->prepare('UPDATE medicines SET name=?, generic_name=?, category=?, unit=?, reorder_level=?, expiry_date=?, supplier_name=?, supplier_contact_enc=? WHERE id=?')
                ->execute([$med['name'], $med['generic_name'] ?: null, $med['category'], $med['unit'], (int)$med['reorder_level'], $med['expiry_date'], $med['supplier_name'] ?: null, $enc, $id]);
            audit_log('MEDICINE_EDIT', "Edited medicine #$id ({$med['name']}).");
        } else {
            $pdo->beginTransaction();
            try {
                $pdo->prepare('INSERT INTO medicines (name, generic_name, category, unit, quantity, reorder_level, expiry_date, supplier_name, supplier_contact_enc) VALUES (?,?,?,?,?,?,?,?,?)')
                    ->execute([$med['name'], $med['generic_name'] ?: null, $med['category'], $med['unit'], (int)$med['quantity'], (int)$med['reorder_level'], $med['expiry_date'], $med['supplier_name'] ?: null, $enc]);
                $medicineId = (int)$pdo->lastInsertId();
                if ((int)$med['quantity'] > 0) {
                    $pdo->prepare('INSERT INTO medicine_batches (medicine_id, expiry_date, quantity) VALUES (?,?,?)')
                        ->execute([$medicineId, $med['expiry_date'], (int)$med['quantity']]);
                }
                audit_log('MEDICINE_ADD', "Added medicine {$med['name']} with starting stock {$med['quantity']}.");
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log($e->getMessage());
                $errors[] = 'Could not save the medicine. Please try again.';
            }
        }
        if (!$errors) {
            flash('ok', 'Medicine saved.');
            header('Location: medicines.php');
            exit;
        }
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
    <?php if (!$id): ?>
        <label>Starting quantity <input name="quantity" inputmode="numeric" value="<?= h($med['quantity']) ?>"></label>
        <label>First batch expiry date * <input type="date" name="expiry_date" value="<?= h($med['expiry_date']) ?>" required></label>
    <?php else: ?>
        <p class="muted">Current quantity: <?= (int)$med['quantity'] ?>. Adjust it using Stock In/Out so it is recorded.</p>
        <p><strong>Batch expiry dates:</strong>
            <?php foreach ($batches as $index => $batch): ?>
                <?= h($batch['expiry_date']) ?> (<?= (int)$batch['quantity'] ?> units)<?= $index < count($batches) - 1 ? ', ' : '' ?>
            <?php endforeach; ?>
            <?php if (!$batches): ?>No batch stock recorded.<?php endif; ?>
        </p>
    <?php endif; ?>
    <label>Reorder level <input name="reorder_level" inputmode="numeric" value="<?= h($med['reorder_level']) ?>"></label>
    <label>Supplier name <input name="supplier_name" maxlength="100" value="<?= h($med['supplier_name']) ?>"></label>
    <label>Supplier contact no. <small>(stored encrypted with AES-256)</small> <input name="supplier_contact" maxlength="20" value="<?= h($med['supplier_contact']) ?>"></label>
    <button class="btn">Save</button> <a class="btn small" href="medicines.php">Cancel</a>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>