<?php
require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    header('Location: dashboard.php');
    exit;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $result = attempt_login(post_str('username', 30), (string)($_POST['password'] ?? ''));
    if ($result['ok']) {
        login_user($result['user']);
        header('Location: ' . ($result['user']['must_change'] ? 'change_password.php' : 'dashboard.php'));
        exit;
    }
    $error = $result['error'];
}
$page_title = 'Login';
require __DIR__ . '/includes/header.php';
?>
<div class="login-box card">
  <h1>PharmaStock</h1>
  <p class="muted">Pharmacy stock system. Authorized staff only.</p>
  <?php if ($error): ?><div class="alert bad"><?= h($error) ?></div><?php endif; ?>
  <form method="post" autocomplete="off">
    <?= csrf_field() ?>
    <label>Username <input name="username" maxlength="30" required autofocus></label>
    <label>Password <input type="password" name="password" maxlength="72" required></label>
    <button class="btn">Log in</button>
  </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
