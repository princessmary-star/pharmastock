<?php
// Page layout top. Each page sets $page_title before including this file.
$u = current_user();
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($page_title ?? 'PharmaStock') ?> - PharmaStock</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php if ($u): ?>
<header class="topbar">
  <div class="brand">PharmaStock</div>
  <nav>
    <a href="dashboard.php">Dashboard</a>
    <a href="medicines.php">Medicines</a>
    <a href="stock.php">Stock In/Out</a>
    <?php if ($u['role'] === 'admin'): ?>
      <a href="users.php">Users</a>
      <a href="audit_view.php">Audit log</a>
      <a href="backup.php">Backup</a>
    <?php endif; ?>
  </nav>
  <div class="who">
    <a href="change_password.php"><?= h($u['full_name']) ?> (<?= h($u['role']) ?>)</a>
    <form method="post" action="logout.php" class="inline"><?= csrf_field() ?><button class="btn small">Log out</button></form>
  </div>
</header>
<?php endif; ?>
<main class="container">
<?php if ($flash): ?><div class="alert <?= h($flash[0]) ?>"><?= h($flash[1]) ?></div><?php endif; ?>
