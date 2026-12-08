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

// Feature 5: intrusion alert - saved for the admin and also written to the audit log.
function raise_alert(string $type, string $details, ?string $username = null): void
{
    $username = $username ?? ($_SESSION['username'] ?? null);
    $st = db()->prepare('INSERT INTO security_alerts (alert_type, details, username, ip_address) VALUES (?,?,?,?)');
    $st->execute([$type, mb_substr($details, 0, 500), $username, client_ip()]);
    audit_log('ALERT_' . $type, $details, null, $username);
}

// Many failed logins from one IP in 10 minutes (even across different usernames) = brute force.
function check_ip_bruteforce(): bool
{
    $pdo = db();
    $st = $pdo->prepare("SELECT COUNT(*) FROM audit_log WHERE action='LOGIN_FAILED' AND ip_address=? AND created_at > (NOW() - INTERVAL 10 MINUTE)");
    $st->execute([client_ip()]);
    $limited = (int)$st->fetchColumn() >= IP_ALERT_THRESHOLD;
    if (!$limited) return false;

    $st = $pdo->prepare("SELECT COUNT(*) FROM security_alerts WHERE alert_type='BRUTE_FORCE' AND ip_address=? AND created_at > (NOW() - INTERVAL 10 MINUTE)");
    $st->execute([client_ip()]);
    if ((int)$st->fetchColumn() === 0) {
        raise_alert('BRUTE_FORCE', 'Repeated failed logins from this IP address within 10 minutes.');
    }
    return true;
}
