<?php
require_once __DIR__ . '/includes/security.php';
require_login();
$pdo = db();
$u = current_user();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $old = (string)($_POST['old'] ?? '');
    $new = (string)($_POST['new'] ?? '');
    $rep = (string)($_POST['repeat'] ?? '');

    $st = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
    $st->execute([$u['id']]);
    if (!password_verify($old, (string)$st->fetchColumn())) $errors[] = 'Current password is wrong.';
    if ($new !== $rep)                                      $errors[] = 'New passwords do not match.';
    if ($new === $old)                                      $errors[] = 'New password must be different from the current one.';
    if ($pw_err = password_errors($new, $u['username']))    $errors[] = 'New password needs: ' . implode(', ', $pw_err) . '.';

    if (!$errors) {
        $pdo->prepare('UPDATE users SET password_hash = ?, must_change = 0 WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $u['id']]);
        audit_log('PASSWORD_CHANGE', 'Changed own password.');
        session_regenerate_id(true);
        $_SESSION['must_change'] = 0;
        flash('ok', 'Password changed.');
        header('Location: dashboard.php');
        exit;
    }
    audit_log('PASSWORD_CHANGE_FAILED', 'Password change rejected.');
}

$page_title = 'Change password';
require __DIR__ . '/includes/header.php';
?>
<h1>Change password</h1>
<?php if (!empty($_SESSION['must_change'])): ?><div class="alert warn">You must set a new password before using the system.</div><?php endif; ?>
<?php foreach ($errors as $e): ?><div class="alert bad"><?= h($e) ?></div><?php endforeach; ?>
<form method="post" class="card form" autocomplete="off">
    <?= csrf_field() ?>
    <label>Current password <input type="password" name="old" maxlength="72" required></label>
    <label>New password <input type="password" name="new" maxlength="72" data-strength required></label>
    <div class="meter" id="meter"><span></span></div><small id="meter-text" class="muted"></small>
    <label>Repeat new password <input type="password" name="repeat" maxlength="72" required></label>
    <p class="muted">Rules: 8+ characters, uppercase, lowercase, number, special character, and not your username.</p>
    <button class="btn">Save new password</button>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>