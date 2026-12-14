<?php
require_once __DIR__ . '/includes/security.php';
require_login();
require_role('admin');
$pdo = db();
$me = current_user();
$errors = [];
$form = ['username' => '', 'full_name' => '', 'role' => 'staff'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post_str('action', 20);

    if ($action === 'create') {
        $form['username']  = post_str('username', 30);
        $form['full_name'] = post_str('full_name', 100);
        $form['role']      = post_str('role', 10);
        $pw                = (string)($_POST['password'] ?? '');

        if (!valid_username($form['username']))            $errors[] = 'Username must be 4-30 letters, numbers or underscore.';
        if ($form['full_name'] === '' || detect_injection($form['full_name'])) $errors[] = 'Enter a valid full name.';
        if (!in_array($form['role'], ['admin', 'staff'], true)) $errors[] = 'Choose a valid role.';
        if ($pw_err = password_errors($pw, $form['username'])) $errors[] = 'Password needs: ' . implode(', ', $pw_err) . '.';
        if (!$errors) {
            $st = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
            $st->execute([$form['username']]);
            if ($st->fetchColumn()) $errors[] = 'That username is already taken.';
        }
        if (!$errors) {
            $pdo->prepare('INSERT INTO users (username, full_name, password_hash, role, must_change) VALUES (?,?,?,?,1)')
                ->execute([$form['username'], $form['full_name'], password_hash($pw, PASSWORD_DEFAULT), $form['role']]);
            audit_log('USER_CREATE', "Created {$form['role']} account '{$form['username']}'.");
            flash('ok', 'User created. They must change the password at first login.');
            header('Location: users.php');
            exit;
        }
    } elseif (in_array($action, ['reset_password', 'unlock', 'toggle'], true)) {
        $uid = (int)($_POST['id'] ?? 0);
        $st = $pdo->prepare('SELECT username, is_active FROM users WHERE id = ?');
        $st->execute([$uid]);
        if ($t = $st->fetch()) {
            if ($action === 'reset_password') {
                do {
                    $temporaryPassword = bin2hex(random_bytes(6)) . 'Aa1!';
                } while (stripos($temporaryPassword, $t['username']) !== false || password_errors($temporaryPassword, $t['username']));
                $hash = password_hash($temporaryPassword, PASSWORD_DEFAULT);
                $pdo->prepare('UPDATE users SET password_hash = ?, must_change = 1, failed_attempts = 0, locked_until = NULL WHERE id = ?')
                    ->execute([$hash, $uid]);
                audit_log('USER_PASSWORD_RESET', "Reset password for '{$t['username']}'.");
                flash('ok', "Temporary password for {$t['username']}: $temporaryPassword. Share it securely; they must change it at next login.");
            } elseif ($action === 'unlock') {
                $pdo->prepare('UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?')->execute([$uid]);
                audit_log('USER_UNLOCK', "Unlocked account '{$t['username']}'.");
                flash('ok', 'Account unlocked.');
            } elseif ($uid === (int)$me['id']) {
                flash('bad', 'You cannot deactivate your own account.');
            } else {
                $new = $t['is_active'] ? 0 : 1;
                $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?')->execute([$new, $uid]);
                audit_log($new ? 'USER_ACTIVATE' : 'USER_DEACTIVATE', "Account '{$t['username']}' " . ($new ? 'activated.' : 'deactivated.'));
                flash('ok', 'Account updated.');
            }
        }
        header('Location: users.php');
        exit;
    }
}

$users = $pdo->query('SELECT id, username, full_name, role, is_active, failed_attempts, locked_until, locked_until > NOW() AS account_locked, last_login FROM users ORDER BY id')->fetchAll();
$page_title = 'Users';
require __DIR__ . '/includes/header.php';
?>
<h1>User accounts</h1>
<?php foreach ($errors as $e): ?><div class="alert bad"><?= h($e) ?></div><?php endforeach; ?>
<div class="card scroll">
    <table>
        <tr>
            <th>Username</th>
            <th>Name</th>
            <th>Role</th>
            <th>Status</th>
            <th>Last login</th>
            <th></th>
        </tr>
        <?php foreach ($users as $r): ?>
            <tr>
                <td><?= h($r['username']) ?></td>
                <td><?= h($r['full_name']) ?></td>
                <td><?= h($r['role']) ?></td>
                <td><?php if (!$r['is_active']): ?><span class="badge warn">inactive</span><?php else: ?><span class="badge ok">active</span><?php endif; ?><?php if (!empty($r['account_locked'])): ?> <span class="badge bad">locked until <?= h($r['locked_until']) ?></span><?php endif; ?><?php if ((int)$r['failed_attempts'] > 0): ?> <small class="muted"><?= (int)$r['failed_attempts'] ?> failed attempts</small><?php endif; ?></td>
                <td><?= h($r['last_login'] ?? 'never') ?></td>
                <td class="actions">
                    <?php if ($r['locked_until'] !== null || $r['failed_attempts'] > 0): ?>
                        <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="unlock"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small">Unlock</button></form>
                    <?php endif; ?>
                    <form method="post" class="inline" data-confirm="Generate a temporary password for this user?">
                        <?= csrf_field() ?><input type="hidden" name="action" value="reset_password"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small">Reset password</button>
                    </form>
                    <?php if ((int)$r['id'] !== (int)$me['id']): ?>
                        <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small"><?= $r['is_active'] ? 'Deactivate' : 'Activate' ?></button></form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>

<h2>Create user</h2>
<form method="post" class="card form" autocomplete="off">
    <?= csrf_field() ?><input type="hidden" name="action" value="create">
    <label>Username <input name="username" maxlength="30" value="<?= h($form['username']) ?>" required></label>
    <label>Full name <input name="full_name" maxlength="100" value="<?= h($form['full_name']) ?>" required></label>
    <label>Role <select name="role">
            <option value="staff" <?= $form['role'] === 'staff' ? 'selected' : '' ?>>Staff</option>
            <option value="admin" <?= $form['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
        </select></label>
    <label>Temporary password <input type="password" name="password" maxlength="72" data-strength required></label>
    <div class="meter" id="meter"><span></span></div><small id="meter-text" class="muted"></small>
    <button class="btn">Create user</button>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>