<?php
require_once __DIR__ . '/includes/security.php';
require_login();
require_role('admin');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $pdo->exec('UPDATE security_alerts SET is_read = 1');
  audit_log('ALERTS_REVIEWED', 'Marked all security alerts as read.');
  header('Location: audit_view.php?tab=alerts');
  exit;
}

$tab = ($_GET['tab'] ?? 'log') === 'alerts' ? 'alerts' : 'log';
$filter = mb_substr(trim((string)($_GET['action'] ?? '')), 0, 40);

if ($tab === 'log') {
  $sql = 'SELECT created_at, username, action, details, ip_address FROM audit_log';
  $args = [];
  if ($filter !== '') {
    $sql .= ' WHERE action = ?';
    $args[] = $filter;
  }
  $st = $pdo->prepare($sql . ' ORDER BY id DESC LIMIT 200');
  $st->execute($args);
  $rows = $st->fetchAll();
  $actions = $pdo->query('SELECT DISTINCT action FROM audit_log ORDER BY action')->fetchAll(PDO::FETCH_COLUMN);
} else {
  $rows = $pdo->query('SELECT created_at, alert_type, details, username, ip_address, is_read FROM security_alerts ORDER BY id DESC LIMIT 200')->fetchAll();
}

$page_title = 'Audit & Alerts';
require __DIR__ . '/includes/header.php';
?>
<h1>Audit log &amp; security alerts</h1>
<div class="tabs"><a class="<?= $tab === 'log' ? 'on' : '' ?>" href="audit_view.php">Audit log</a><a class="<?= $tab === 'alerts' ? 'on' : '' ?>" href="audit_view.php?tab=alerts">Intrusion alerts</a></div>

<?php if ($tab === 'log'): ?>
  <form method="get" class="inline toolbar"><select name="action">
      <option value="">All actions</option>
      <?php foreach ($actions as $a): ?><option <?= $a === $filter ? 'selected' : '' ?>><?= h($a) ?></option><?php endforeach; ?>
    </select>
    <button class="btn small">Filter</button>
  </form>
  <div class="card scroll">
    <table>
      <tr>
        <th>When</th>
        <th>User</th>
        <th>Action</th>
        <th>Details</th>
        <th>IP</th>
      </tr>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= h($r['created_at']) ?></td>
          <td><?= h($r['username'] ?? '-') ?></td>
          <td><?= h($r['action']) ?></td>
          <td><?= h($r['details']) ?></td>
          <td><?= h($r['ip_address']) ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
<?php else: ?>
  <form method="post" class="toolbar"><?= csrf_field() ?><button class="btn small">Mark all as read</button></form>
  <div class="card scroll">
    <table>
      <tr>
        <th>When</th>
        <th>Type</th>
        <th>Details</th>
        <th>User</th>
        <th>IP</th>
        <th></th>
      </tr>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= h($r['created_at']) ?></td>
          <td><span class="badge bad"><?= h($r['alert_type']) ?></span></td>
          <td><?= h($r['details']) ?></td>
          <td><?= h($r['username'] ?? '-') ?></td>
          <td><?= h($r['ip_address']) ?></td>
          <td><?= $r['is_read'] ? '' : 'NEW' ?></td>
        </tr>
      <?php endforeach;
      if (!$rows): ?><tr>
          <td colspan="6" class="muted">No alerts.</td>
        </tr><?php endif; ?>
    </table>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>