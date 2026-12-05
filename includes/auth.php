<?php
require_once __DIR__ . '/security.php';

// Hash used so a wrong username takes the same time as a wrong password.
const DUMMY_HASH = '$2y$10$esloY2RVbFajMYRh8jMJu.5Ca.jDocWSrsxwZbZbFfViPXLlbc24G';

/** Returns ['ok'=>bool, 'error'=>string, 'user'=>array|null] */
function attempt_login(string $username, string $password): array
{
    $pdo = db();
    // Prepared statement: the username is sent as data, never as part of the SQL.
    $st = $pdo->prepare('SELECT *, (locked_until IS NOT NULL AND locked_until > NOW()) AS is_locked,
                                GREATEST(1, CEIL(TIMESTAMPDIFF(SECOND, NOW(), locked_until) / 60)) AS minutes_left
                         FROM users WHERE username = ? LIMIT 1');
    $st->execute([$username]);
    $user = $st->fetch();
    $generic = 'Invalid username or password.';

    if (!$user) {
        password_verify($password, DUMMY_HASH);
        return fail_login($username, null, $generic);
    }

    // Lock time is over: give the user a fresh start.
    if ($user['locked_until'] !== null && !$user['is_locked']) {
        $pdo->prepare('UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?')->execute([$user['id']]);
        $user['failed_attempts'] = 0;
    }

    // Feature 2: lockout
    if ($user['is_locked']) {
        audit_log('LOGIN_BLOCKED', 'Login attempt while account is locked.', (int)$user['id'], $user['username']);
        return ['ok' => false, 'user' => null, 'error' => 'This account is locked after too many wrong passwords. Try again in about ' . (int)$user['minutes_left'] . ' minute(s) or ask the Admin to unlock it.'];
    }
    if (!$user['is_active']) {
        password_verify($password, DUMMY_HASH);
        return fail_login($username, (int)$user['id'], $generic);
    }

    // Feature 1: compare the typed password with the stored salted hash
    if (password_verify($password, $user['password_hash'])) {
        $pdo->prepare('UPDATE users SET failed_attempts = 0, locked_until = NULL, last_login = NOW() WHERE id = ?')->execute([$user['id']]);
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }
        return ['ok' => true, 'user' => $user, 'error' => ''];
    }

    // Wrong password: count it and lock at the limit.
    $attempts = (int)$user['failed_attempts'] + 1;
    if ($attempts >= MAX_FAILED_ATTEMPTS) {
        $pdo->prepare('UPDATE users SET failed_attempts = ?, locked_until = DATE_ADD(NOW(), INTERVAL ? MINUTE) WHERE id = ?')
            ->execute([$attempts, LOCK_MINUTES, $user['id']]);
        audit_log('ACCOUNT_LOCKED', "Locked for " . LOCK_MINUTES . " minutes after $attempts failed logins.", (int)$user['id'], $user['username']);
    } else {
        $pdo->prepare('UPDATE users SET failed_attempts = ? WHERE id = ?')->execute([$attempts, $user['id']]);
    }
    return fail_login($username, (int)$user['id'], $generic);
}

function fail_login(string $username, ?int $uid, string $msg): array
{
    audit_log('LOGIN_FAILED', 'Wrong username or password.', $uid, mb_substr($username, 0, 30));
    return ['ok' => false, 'user' => null, 'error' => $msg];
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    unset($_SESSION['csrf']);
    $_SESSION['user_id']     = (int)$user['id'];
    $_SESSION['username']    = $user['username'];
    $_SESSION['full_name']   = $user['full_name'];
    $_SESSION['role']        = $user['role'];
    $_SESSION['must_change'] = (int)$user['must_change'];
    audit_log('LOGIN_SUCCESS', 'Logged in.', (int)$user['id'], $user['username']);
}
