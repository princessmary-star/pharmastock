<?php
require_once __DIR__ . '/security.php';

// Hash used so a wrong username takes the same time as a wrong password.
const DUMMY_HASH = '$2y$10$esloY2RVbFajMYRh8jMJu.5Ca.jDocWSrsxwZbZbFfViPXLlbc24G';

/** Returns ['ok'=>bool, 'error'=>string, 'user'=>array|null] */
function attempt_login(string $username, string $password): array
{
    $pdo = db();
    $generic = 'Invalid username or password.';
    if (check_ip_bruteforce()) {
        return ['ok' => false, 'user' => null, 'error' => $generic];
    }

    $st = $pdo->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
    $st->execute([$username]);
    $user = $st->fetch();

    if (!$user) {
        password_verify($password, DUMMY_HASH);
        return fail_login($username, null, $generic);
    }

    if (!$user['is_active']) {
        password_verify($password, DUMMY_HASH);
        return fail_login($username, (int)$user['id'], $generic);
    }

    if (password_verify($password, $user['password_hash'])) {
        $pdo->prepare('UPDATE users SET failed_attempts = 0, locked_until = NULL, last_login = NOW() WHERE id = ?')->execute([$user['id']]);
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }
        return ['ok' => true, 'user' => $user, 'error' => ''];
    }

    $attempts = (int)$user['failed_attempts'] + 1;
    $pdo->prepare('UPDATE users SET failed_attempts = ?, locked_until = NULL WHERE id = ?')->execute([$attempts, $user['id']]);
    return fail_login($username, (int)$user['id'], $generic);
}

function fail_login(string $username, ?int $uid, string $msg): array
{
    audit_log('LOGIN_FAILED', 'Wrong username or password.', $uid, mb_substr($username, 0, 30));
    check_ip_bruteforce();
    return ['ok' => false, 'user' => null, 'error' => $msg];
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    unset($_SESSION['csrf']);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['must_change'] = (int)$user['must_change'];
    audit_log('LOGIN_SUCCESS', 'Logged in.', (int)$user['id'], $user['username']);
}
