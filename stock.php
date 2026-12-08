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

    if (detect_injection($remarks)) {
        raise_alert('INJECTION_ATTEMPT', 'Suspicious text in stock remarks: ' . $remarks);
        $errors[] = 'Invalid characters in remarks.';
    }
    if (!in_array($type, ['IN', 'OUT'], true))                  $errors[] = 'Choose Stock In or Stock Out.';
    if (!ctype_digit($qtyRaw) || (int)$qtyRaw < 1 || (int)$qtyRaw > 100000) $errors[] = 'Quantity must be a whole number from 1 to 100000.';

    if (!$errors) {
        $qty = (int)$qtyRaw;
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT name, quantity FROM medicines WHERE id = ? FOR UPDATE');
            $st->execute([$mid]);
            $m = $st->fetch();
            if (!$m) {
                $errors[] = 'Medicine not found.';
            } elseif ($type === 'OUT' && $qty > (int)$m['quantity']) {
                $errors[] = "Not enough stock. {$m['name']} only has {$m['quantity']} left.";
            } else {
                $newQty = $type === 'IN' ? (int)$m['quantity'] + $qty : (int)$m['quantity'] - $qty;
                $pdo->prepare('UPDATE medicines SET quantity = ? WHERE id = ?')->execute([$newQty, $mid]);
                $pdo->prepare('INSERT INTO stock_movements (medicine_id, user_id, movement, quantity, remarks) VALUES (?,?,?,?,?)')
                    ->execute([$mid, $u['id'], $type, $qty, $remarks ?: null]);
                audit_log('STOCK_' . $type, "{$m['name']}: $qty unit(s), new quantity $newQty.");
            }
            $errors ? $pdo->rollBack() : $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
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

$meds = $pdo->query('SELECT id, name, quantity, unit FROM medicines ORDER BY name')->fetchAll();
$moves = $pdo->query('SELECT s.created_at, m.name, s.movement, s.quantity, s.remarks, u.username
                      FROM stock_movements s JOIN medicines m ON m.id = s.medicine_id LEFT JOIN users u ON u.id = s.user_id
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
            <th>By</th>
            <th>Remarks</th>
        </tr>
        <?php foreach ($moves as $r): ?>
            <tr>
                <td><?= h($r['created_at']) ?></td>
                <td><?= h($r['name']) ?></td>
                <td><?= h($r['movement']) ?></td>
                <td><?= (int)$r['quantity'] ?></td>
                <td><?= h($r['username']) ?></td>
                <td><?= h($r['remarks']) ?></td>
            </tr>
        <?php endforeach;
        if (!$moves): ?><tr>
                <td colspan="6" class="muted">No movements yet.</td>
            </tr><?php endif; ?>
    </table>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>