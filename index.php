<?php
require_once __DIR__ . '/includes/security.php';
header('Location: ' . (current_user() ? 'dashboard.php' : 'login.php'));
exit;
