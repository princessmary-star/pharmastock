<?php
require_once __DIR__ . '/includes/security.php';
require_login();
require_role('admin');
$pdo = db();

$filter = mb_substr(trim((string)($_GET['action'] ?? '')), 0, 40);
$sql = 'SELECT created_at, username, action, details, ip_address FROM audit_log';
$args = [];
if ($filter !== '') { $sql .= ' WHERE action = ?'; $args[] = $filter; }
$st = $pdo->prepare($sql . ' ORDER BY id DESC LIMIT 200');
$st->execute($args);
$rows = $st->fetchAll();
$actions = $pdo->query('SELECT DISTINCT action FROM audit_log ORDER BY action')->fetchAll(PDO::FETCH_COLUMN);

$page_title = 'Audit log';
require __DIR__ . '/includes/header.php';
?>
<h1>Audit log</h1>
<p class="muted">Feature 4: every login, failed login, lock, add, edit, delete and stock change is saved here with the user, time and IP.</p>
<form method="get" class="inline toolbar"><select name="action"><option value="">All actions</option>
  <?php foreach ($actions as $a): ?><option <?= $a === $filter ? 'selected' : '' ?>><?= h($a) ?></option><?php endforeach; ?></select>
  <button class="btn small">Filter</button></form>
<div class="card scroll"><table><tr><th>When</th><th>User</th><th>Action</th><th>Details</th><th>IP</th></tr>
<?php foreach ($rows as $r): ?>
<tr><td><?= h($r['created_at']) ?></td><td><?= h($r['username'] ?? '-') ?></td><td><?= h($r['action']) ?></td><td><?= h($r['details']) ?></td><td><?= h($r['ip_address']) ?></td></tr>
<?php endforeach; ?></table></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
