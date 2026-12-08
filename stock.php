<?php
require_once __DIR__ . '/includes/security.php';
require_login();
$pdo = db();
$u = current_user();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $mid     = (int)($_POST['medicine_id'] ?? 0);
    $type    = post_str('movement', 3);
    $qtyRaw  = post_str('quantity', 6);
    $remarks = post_str('remarks', 200);
    $expiry  = post_str('expiry_date', 10);
    $reason  = post_str('out_reason', 10);

    if (detect_injection($remarks)) {
        raise_alert('INJECTION_ATTEMPT', 'Suspicious text in stock remarks: ' . $remarks);
        $errors[] = 'Invalid characters in remarks.';
    }
    if (!in_array($type, ['IN', 'OUT'], true))                  $errors[] = 'Choose Stock In or Stock Out.';
    if (!ctype_digit($qtyRaw) || (int)$qtyRaw < 1 || (int)$qtyRaw > 100000) $errors[] = 'Quantity must be a whole number from 1 to 100000.';
    if ($type === 'IN' && (!valid_date($expiry) || $expiry <= date('Y-m-d'))) $errors[] = 'Stock-in expiry date must be a valid future date.';
    if ($type === 'OUT' && !in_array($reason, ['dispensed', 'writeoff'], true)) $errors[] = 'Choose whether stock was dispensed or written off.';

    if (!$errors) {
        $qty = (int)$qtyRaw;
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT name, quantity FROM medicines WHERE id = ? AND is_active = 1 FOR UPDATE');
            $st->execute([$mid]);
            $m = $st->fetch();
            if (!$m) {
                $errors[] = 'Medicine not found.';
            } elseif ($type === 'IN') {
                $pdo->prepare('INSERT INTO medicine_batches (medicine_id, expiry_date, quantity) VALUES (?,?,?)')
                    ->execute([$mid, $expiry, $qty]);
                $newQty = (int)$m['quantity'] + $qty;
                $pdo->prepare('UPDATE medicines SET quantity = ?, expiry_date = (SELECT MIN(expiry_date) FROM medicine_batches WHERE medicine_id = ? AND quantity > 0) WHERE id = ?')
                    ->execute([$newQty, $mid, $mid]);
                $batchId = (int)$pdo->lastInsertId();
                $pdo->prepare('INSERT INTO stock_movements (medicine_id, batch_id, user_id, movement, quantity, remarks) VALUES (?,?,?,?,?,?)')
                    ->execute([$mid, $batchId, $u['id'], 'IN', $qty, $remarks ?: null]);
                audit_log('STOCK_IN', "{$m['name']}: $qty unit(s), expiry $expiry, new quantity $newQty.");
            } else {
                $batchSql = 'SELECT id, expiry_date, quantity FROM medicine_batches WHERE medicine_id = ? AND quantity > 0';
                if ($reason === 'dispensed') {
                    $batchSql .= ' AND expiry_date > CURDATE()';
                }
                $batchSql .= ' ORDER BY expiry_date, id FOR UPDATE';
                $st = $pdo->prepare($batchSql);
                $st->execute([$mid]);
                $batches = $st->fetchAll();
                $available = array_sum(array_column($batches, 'quantity'));
                if ($qty > $available) {
                    $errors[] = "Not enough eligible stock. {$m['name']} has $available units available for this action.";
                } else {
                    $remaining = $qty;
                    foreach ($batches as $batch) {
                        if ($remaining === 0) break;
                        $used = min($remaining, (int)$batch['quantity']);
                        $pdo->prepare('UPDATE medicine_batches SET quantity = quantity - ? WHERE id = ?')->execute([$used, $batch['id']]);
                        $movementRemarks = $remarks ?: ($reason === 'writeoff' ? 'Damaged/expired write-off' : 'Dispensed');
                        $pdo->prepare('INSERT INTO stock_movements (medicine_id, batch_id, user_id, movement, quantity, remarks) VALUES (?,?,?,?,?,?)')
                            ->execute([$mid, $batch['id'], $u['id'], 'OUT', $used, $movementRemarks]);
                        $remaining -= $used;
                    }
                    $newQty = (int)$m['quantity'] - $qty;
                    $pdo->prepare('UPDATE medicines SET quantity = ?, expiry_date = COALESCE((SELECT MIN(expiry_date) FROM medicine_batches WHERE medicine_id = ? AND quantity > 0), expiry_date) WHERE id = ?')
                        ->execute([$newQty, $mid, $mid]);
                    audit_log('STOCK_OUT', "{$m['name']}: $qty unit(s) (" . ($reason === 'writeoff' ? 'written off' : 'dispensed') . "), new quantity $newQty.");
                }
            }
            $errors ? $pdo->rollBack() : $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log($e->getMessage());
            $errors[] = 'Could not save the stock movement. Please try again.';
        }
        if (!$errors) {
            flash('ok', 'Stock updated.');
            header('Location: stock.php');
            exit;
        }
    }
}

$meds = $pdo->query('SELECT id, name, quantity, unit FROM medicines WHERE is_active = 1 ORDER BY name')->fetchAll();
$moves = $pdo->query('SELECT s.created_at, m.name, s.movement, s.quantity, s.remarks, u.username, b.expiry_date
                      FROM stock_movements s JOIN medicines m ON m.id = s.medicine_id LEFT JOIN users u ON u.id = s.user_id
                      LEFT JOIN medicine_batches b ON b.id = s.batch_id
                      ORDER BY s.id DESC LIMIT 20')->fetchAll();

$page_title = 'Stock In/Out';
require __DIR__ . '/includes/header.php';
?>
<h1>Stock In / Out</h1>
<?php foreach ($errors as $e): ?><div class="alert bad"><?= h($e) ?></div><?php endforeach; ?>
<form method="post" class="card form">
    <?= csrf_field() ?>
    <label>Medicine
        <select name="medicine_id" required>
            <?php foreach ($meds as $m): ?><option value="<?= (int)$m['id'] ?>"><?= h($m['name']) ?> (<?= (int)$m['quantity'] ?> <?= h($m['unit']) ?>)</option><?php endforeach; ?>
        </select></label>
    <label>Type <select name="movement">
            <option value="IN">Stock In (delivery)</option>
            <option value="OUT">Stock Out (dispensed / damaged)</option>
        </select></label>
    <label>Quantity <input name="quantity" inputmode="numeric" required></label>
    <label>Batch expiry date (required for Stock In) <input type="date" name="expiry_date"></label>
    <label>Stock Out reason
        <select name="out_reason">
            <option value="dispensed">Dispensed (unexpired batches only)</option>
            <option value="writeoff">Damaged/expired write-off</option>
        </select>
    </label>
    <label>Remarks <input name="remarks" maxlength="200" placeholder="e.g. Delivery from supplier, Rx #1024"></label>
    <button class="btn">Save movement</button>
</form>
<div class="card scroll">
    <h2>Last 20 movements</h2>
    <table>
        <tr>
            <th>When</th>
            <th>Medicine</th>
            <th>Type</th>
            <th>Qty</th>
            <th>Batch expiry</th>
            <th>By</th>
            <th>Remarks</th>
        </tr>
        <?php foreach ($moves as $r): ?>
            <tr>
                <td><?= h($r['created_at']) ?></td>
                <td><?= h($r['name']) ?></td>
                <td><?= h($r['movement']) ?></td>
                <td><?= (int)$r['quantity'] ?></td>
                <td><?= h($r['expiry_date'] ?? '-') ?></td>
                <td><?= h($r['username']) ?></td>
                <td><?= h($r['remarks']) ?></td>
            </tr>
        <?php endforeach;
        if (!$moves): ?><tr>
                <td colspan="7" class="muted">No movements yet.</td>
            </tr><?php endif; ?>
    </table>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>