<?php
require_once __DIR__ . '/includes/security.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && current_user()) {
    csrf_check();
    audit_log('LOGOUT', 'Logged out.');
    $_SESSION = [];
    session_destroy();
}
header('Location: login.php');
exit;
