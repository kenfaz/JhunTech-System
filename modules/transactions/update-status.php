<?php
require_once __DIR__ . '/../../includes/auth-guard.php';
require_once __DIR__ . '/../../includes/role-guard.php';
require_once __DIR__ . '/../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /repairshop/modules/transactions/index.php');
    exit;
}

$txId   = (int)($_POST['transaction_id'] ?? 0);
$status = trim($_POST['status'] ?? '');

$allowed = ['Received','Diagnosed','In Repair','For Pickup','Completed','Cancelled'];

if ($txId === 0 || !in_array($status, $allowed)) {
    $_SESSION['error'] = 'Invalid status update request.';
    header('Location: /repairshop/modules/transactions/index.php');
    exit;
}

// Fetch current transaction
$stmt = $pdo->prepare('SELECT * FROM transactions WHERE transaction_id = ?');
$stmt->execute([$txId]);
$tx = $stmt->fetch();

if (!$tx) {
    $_SESSION['error'] = 'Transaction not found.';
    header('Location: /repairshop/modules/transactions/index.php');
    exit;
}

if (in_array($tx['status'], ['Completed', 'Cancelled'])) {
    $_SESSION['error'] = 'This transaction is already locked and cannot be updated.';
    header('Location: /repairshop/modules/transactions/view.php?id=' . $txId);
    exit;
}

// Build update based on new status
$fields = ['status = ?'];
$params = [$status];

if ($status === 'Completed') {
    $amount        = trim($_POST['amount']         ?? '');
    $paymentMethod = trim($_POST['payment_method'] ?? '');
    $paymentOther  = trim($_POST['payment_other']  ?? '');

    if ($amount !== '' && is_numeric($amount)) {
        $fields[] = 'amount = ?';
        $params[] = (float)$amount;
    }
    if ($paymentMethod !== '') {
        $fields[] = 'payment_method = ?';
        $params[] = $paymentMethod;
        if ($paymentMethod === 'Other' && $paymentOther !== '') {
            $fields[] = 'payment_other = ?';
            $params[] = $paymentOther;
        }
    }

    $fields[] = 'date_completed = NOW()';
}

if ($status === 'Cancelled') {
    $reason   = trim($_POST['cancellation_reason'] ?? '');
    $fields[] = 'cancellation_reason = ?';
    $params[] = $reason ?: 'No reason provided.';
    $fields[] = 'date_cancelled = NOW()';
}

$params[] = $txId;
$sql = 'UPDATE transactions SET ' . implode(', ', $fields) . ' WHERE transaction_id = ?';
$pdo->prepare($sql)->execute($params);

$_SESSION['success'] = 'Transaction status updated to "' . $status . '".';
header('Location: /repairshop/modules/transactions/view.php?id=' . $txId);
exit;