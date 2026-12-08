<?php
require_once __DIR__ . '/audit.php';

function send_security_headers(): void
{
    if (APP_ENV === 'production' && (empty($_SERVER['HTTPS']) || strtolower((string)$_SERVER['HTTPS']) === 'off')) {
        http_response_code(403);
        exit('HTTPS is required.');
    }
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'");
    header('Cache-Control: no-store');
}

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    send_security_headers();
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Strict',
        'secure' => APP_ENV === 'production' || !empty($_SERVER['HTTPS']),
    ]);
    session_start();

    // Session timeout (innovation feature)
    if (isset($_SESSION['last_active']) && (time() - $_SESSION['last_active']) > SESSION_TIMEOUT) {
        audit_log('SESSION_TIMEOUT', 'Logged out after being idle.');
        $_SESSION = [];
        session_destroy();
        session_start();
        $_SESSION['flash'] = ['warn', 'You were logged out because of inactivity. Please log in again.'];
    }
    $_SESSION['last_active'] = time();
}

// ---------- output / input helpers ----------
function h($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function post_str(string $key, int $max = 255): string
{
    return mb_substr(trim((string)($_POST[$key] ?? '')), 0, $max);
}

function valid_username(string $u): bool
{
    return (bool)preg_match('/^[A-Za-z0-9_]{4,30}$/', $u);
}
function valid_phone(string $p): bool
{
    return (bool)preg_match('/^[0-9+\-\s]{7,20}$/', $p);
}
function valid_date(string $d): bool
{
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x && $x->format('Y-m-d') === $d;
}

// Feature 8: extra layer. Prepared statements block SQL injection; this spots attempts and raises an alert.
function detect_injection(string $s): bool
{
    return (bool)preg_match('/([\'"]\s*(or|and)\s+[\'"\d])|(union\s+(all\s+)?select)|(;\s*(drop|delete|update|insert|alter)\s)|(--\s)|(\/\*)|(sleep\s*\()|(<script)/i', $s);
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'] = [$type, $msg];
}

// ---------- CSRF ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}
function csrf_check(): void
{
    $ok = isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']);
    if (!$ok) {
        audit_log('CSRF_BLOCKED', $_SERVER['REQUEST_URI'] ?? '');
        http_response_code(403);
        exit('Invalid or expired form. Go back, refresh the page and try again.');
    }
}

// ---------- login state and roles (Feature 3: RBAC) ----------
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    return ['id' => $_SESSION['user_id'], 'username' => $_SESSION['username'], 'full_name' => $_SESSION['full_name'], 'role' => $_SESSION['role']];
}

function require_login(): void
{
    if (!current_user()) {
        header('Location: login.php');
        exit;
    }
    if (!empty($_SESSION['must_change']) && basename($_SERVER['SCRIPT_NAME']) !== 'change_password.php') {
        header('Location: change_password.php');
        exit;
    }
}

function require_role(string ...$roles): void
{
    $u = current_user();
    if (!$u || !in_array($u['role'], $roles, true)) {
        audit_log('ACCESS_DENIED', 'Tried to open ' . basename($_SERVER['SCRIPT_NAME']) . ' as role ' . ($u['role'] ?? 'none'));
        raise_alert('UNAUTHORIZED_ACCESS', ($u['username'] ?? 'Unknown') . ' tried to open ' . basename($_SERVER['SCRIPT_NAME']) . ' without permission.');
        http_response_code(403);
        exit('403 - You do not have permission to open this page.');
    }
}

// ---------- Feature 2: password rules ----------
function password_errors(string $pw, string $username = ''): array
{
    $e = [];
    if (preg_match('/[^\x20-\x7E]/', $pw))  $e[] = 'printable ASCII characters only (emojis and other Unicode characters are not allowed)';
    if (strlen($pw) < 8)                       $e[] = 'at least 8 characters';
    if (strlen($pw) > 72)                      $e[] = 'at most 72 characters';
    if (!preg_match('/[A-Z]/', $pw))           $e[] = 'one uppercase letter';
    if (!preg_match('/[a-z]/', $pw))           $e[] = 'one lowercase letter';
    if (!preg_match('/\d/', $pw))              $e[] = 'one number';
    if (!preg_match('/[^A-Za-z0-9]/', $pw))    $e[] = 'one special character';
    if ($username !== '' && stripos($pw, $username) !== false) $e[] = 'must not contain the username';
    return $e;
}

// ---------- Feature 6: AES-256-GCM encryption ----------
function encrypt_text(string $plain): string
{
    $iv     = random_bytes(12);
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', APP_KEY, OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $cipher);
}

function decrypt_text(?string $blob): string
{
    if (!$blob) {
        return '';
    }
    $raw = base64_decode($blob, true);
    if ($raw === false || strlen($raw) < 28) {
        return '';
    }
    $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', APP_KEY, OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $plain === false ? '' : $plain;
}

start_secure_session();
