<?php
require_once __DIR__ . '/config/session.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /repairshop/auth/login.php');
    exit;
}

if ($_SESSION['user_role'] === 'admin') {
    header('Location: /repairshop/modules/dashboard/admin.php');
} else {
    header('Location: /repairshop/modules/dashboard/employee.php');
}
exit;