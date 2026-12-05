<?php
require_once __DIR__ . '/db.php';

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

// Feature 4: audit log - who did what and when.
function audit_log(string $action, string $details = '', ?int $uid = null, ?string $username = null): void
{
    $uid      = $uid ?? ($_SESSION['user_id'] ?? null);
    $username = $username ?? ($_SESSION['username'] ?? null);
    $st = db()->prepare('INSERT INTO audit_log (user_id, username, action, details, ip_address) VALUES (?,?,?,?,?)');
    $st->execute([$uid, $username, $action, mb_substr($details, 0, 500), client_ip()]);
}
