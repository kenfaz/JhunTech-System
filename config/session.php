<?php
// Session timeout in seconds (15 minutes)
define('SESSION_TIMEOUT', 900);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Enforce session timeout on inactivity
if (isset($_SESSION['last_activity'])) {
    if (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
        session_unset();
        session_destroy();
        header('Location: /repairshop/auth/login.php?reason=timeout');
        exit;
    }
}

// Refresh last activity timestamp on every request
$_SESSION['last_activity'] = time();