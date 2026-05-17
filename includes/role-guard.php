<?php
// Include auth-guard first to ensure user is logged in
require_once __DIR__ . '/auth-guard.php';

// Then check role
if ($_SESSION['user_role'] !== 'admin') {
    header('Location: /repairshop/modules/dashboard/employee.php');
    exit;
}