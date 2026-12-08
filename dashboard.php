<?php
require_once __DIR__ . '/includes/security.php';
require_login();
$pdo = db();
$u = current_user();

$total   = (int)$pdo->query('SELECT COUNT(*) FROM medicines WHERE is_active = 1')->fetchColumn();
$lowN    = (int)$pdo->query('SELECT COUNT(*) FROM medicines WHERE is_active = 1 AND quantity <= reorder_level')->fetchColumn();
$expiredN = (int)$pdo->query('SELECT COUNT(*) FROM medicine_batches b JOIN medicines m ON m.id = b.medicine_id WHERE m.is_active = 1 AND b.quantity > 0 AND b.expiry_date < CURDATE()')->fetchColumn();
$soonN   = (int)$pdo->query('SELECT COUNT(*) FROM medicine_batches b JOIN medicines m ON m.id = b.medicine_id WHERE m.is_active = 1 AND b.quantity > 0 AND b.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)')->fetchColumn();
$low  = $pdo->query('SELECT name, quantity, reorder_level, unit FROM medicines WHERE is_active = 1 AND quantity <= reorder_level ORDER BY quantity LIMIT 8')->fetchAll();
$soon = $pdo->query('SELECT m.name, b.expiry_date, b.quantity FROM medicine_batches b JOIN medicines m ON m.id = b.medicine_id WHERE m.is_active = 1 AND b.quantity > 0 AND b.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) ORDER BY b.expiry_date LIMIT 8')->fetchAll();

$page_title = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<h1>Dashboard</h1>
<div class="stats">
  <div class="card stat"><span><?= $total ?></span>Medicines</div>
  <div class="card stat warn"><span><?= $lowN ?></span>Low stock</div>
  <div class="card stat warn"><span><?= $soonN ?></span>Expiring in 30 days</div>
  <div class="card stat bad"><span><?= $expiredN ?></span>Expired</div>
</div>

<div class="two-col">
  <div class="card"><h2>Low stock</h2>
    <table><tr><th>Medicine</th><th>Qty</th><th>Reorder at</th></tr>
    <?php foreach ($low as $r): ?>
      <tr><td><?= h($r['name']) ?></td><td><?= (int)$r['quantity'] ?> <?= h($r['unit']) ?></td><td><?= (int)$r['reorder_level'] ?></td></tr>
    <?php endforeach; if (!$low): ?><tr><td colspan="3" class="muted">Nothing low. Good.</td></tr><?php endif; ?>
    </table></div>
  <div class="card"><h2>Expiring soon / expired</h2>
    <table><tr><th>Medicine</th><th>Expiry</th><th>Qty</th></tr>
    <?php foreach ($soon as $r): ?>
      <tr><td><?= h($r['name']) ?></td><td><?= h($r['expiry_date']) ?></td><td><?= (int)$r['quantity'] ?></td></tr>
    <?php endforeach; if (!$soon): ?><tr><td colspan="3" class="muted">Nothing expiring.</td></tr><?php endif; ?>
    </table></div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
