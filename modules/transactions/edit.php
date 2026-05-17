<?php
require_once __DIR__ . '/../../includes/auth-guard.php';
require_once __DIR__ . '/../../includes/role-guard.php';
require_once __DIR__ . '/../../config/db.php';

$pageTitle  = 'Edit Transaction';
$activePage = 'transactions';

$txId = (int)($_GET['id'] ?? 0);
if ($txId === 0) {
    header('Location: /repairshop/modules/transactions/index.php');
    exit;
}

$stmt = $pdo->prepare('
    SELECT t.*, c.full_name AS customer_name, c.mobile_number
    FROM transactions t
    JOIN customers c ON t.customer_id = c.customer_id
    WHERE t.transaction_id = ?
');
$stmt->execute([$txId]);
$tx = $stmt->fetch();

if (!$tx) {
    $_SESSION['error'] = 'Transaction not found.';
    header('Location: /repairshop/modules/transactions/index.php');
    exit;
}

if (in_array($tx['status'], ['Completed', 'Cancelled'])) {
    $_SESSION['error'] = 'Completed or cancelled transactions cannot be edited.';
    header('Location: /repairshop/modules/transactions/view.php?id=' . $txId);
    exit;
}

// Fetch employees for dropdown
$employees = $pdo->query("
    SELECT user_id, full_name FROM users
    WHERE status = 'active' ORDER BY full_name ASC
")->fetchAll();

$errors = [];
$values = [
    'customer_name'      => $tx['customer_name'],
    'mobile_number'      => $tx['mobile_number'],
    'appliance_name'     => $tx['appliance_name'],
    'damage_description' => $tx['damage_description'],
    'assigned_user_id'   => $tx['assigned_user_id'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = [
        'customer_name'      => trim($_POST['customer_name']      ?? ''),
        'mobile_number'      => trim($_POST['mobile_number']      ?? ''),
        'appliance_name'     => trim($_POST['appliance_name']     ?? ''),
        'damage_description' => trim($_POST['damage_description'] ?? ''),
        'assigned_user_id'   => trim($_POST['assigned_user_id']   ?? ''),
    ];

    if ($values['customer_name'] === '')      $errors['customer_name']      = 'Customer name is required.';
    if ($values['mobile_number'] === '')      $errors['mobile_number']      = 'Mobile number is required.';
    if ($values['appliance_name'] === '')     $errors['appliance_name']     = 'Appliance name is required.';
    if ($values['damage_description'] === '') $errors['damage_description'] = 'Damage description is required.';
    if ($values['assigned_user_id'] === '')   $errors['assigned_user_id']   = 'Please assign a technician.';

    if (empty($errors)) {
        // Update customer
        $pdo->prepare('UPDATE customers SET full_name = ?, mobile_number = ? WHERE customer_id = ?')
            ->execute([$values['customer_name'], $values['mobile_number'], $tx['customer_id']]);

        // Update transaction
        $pdo->prepare('
            UPDATE transactions
            SET appliance_name = ?, damage_description = ?, assigned_user_id = ?
            WHERE transaction_id = ?
        ')->execute([
            $values['appliance_name'],
            $values['damage_description'],
            (int)$values['assigned_user_id'],
            $txId,
        ]);

        $_SESSION['success'] = 'Transaction updated successfully.';
        header('Location: /repairshop/modules/transactions/view.php?id=' . $txId);
        exit;
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="main-content">
  <div class="topbar">
    <span class="topbar-title">Edit Transaction #<?= str_pad($txId, 4, '0', STR_PAD_LEFT) ?></span>
  </div>

  <div class="page-body">

    <nav class="mb-3" style="font-size:13px">
      <a href="/repairshop/modules/transactions/index.php" class="text-muted text-decoration-none">
        <i class="bi bi-clipboard2-pulse me-1"></i>Transactions
      </a>
      <span class="text-muted mx-2">/</span>
      <a href="/repairshop/modules/transactions/view.php?id=<?= $txId ?>" class="text-muted text-decoration-none">
        #<?= str_pad($txId, 4, '0', STR_PAD_LEFT) ?>
      </a>
      <span class="text-muted mx-2">/</span>
      <span>Edit</span>
    </nav>

    <div class="row justify-content-center">
      <div class="col-lg-8">
        <div class="card">
          <div class="card-header d-flex justify-content-between">
            <span><i class="bi bi-pencil me-2 text-primary"></i>Edit Transaction</span>
            <span class="text-muted small">ID #<?= $txId ?></span>
          </div>
          <div class="card-body p-4">
            <form method="POST" novalidate>

              <p class="fw-semibold text-muted small text-uppercase mb-2" style="letter-spacing:.05em">Customer</p>
              <div class="row g-3 mb-4">
                <div class="col-sm-6">
                  <label class="form-label">Customer Name <span class="text-danger">*</span></label>
                  <input type="text" name="customer_name"
                         class="form-control <?= isset($errors['customer_name']) ? 'is-invalid':'' ?>"
                         value="<?= htmlspecialchars($values['customer_name']) ?>" required>
                  <?php if (isset($errors['customer_name'])): ?>
                    <div class="invalid-feedback"><?= $errors['customer_name'] ?></div>
                  <?php endif; ?>
                </div>
                <div class="col-sm-6">
                  <label class="form-label">Mobile Number <span class="text-danger">*</span></label>
                  <input type="text" name="mobile_number"
                         class="form-control <?= isset($errors['mobile_number']) ? 'is-invalid':'' ?>"
                         value="<?= htmlspecialchars($values['mobile_number']) ?>" required>
                  <?php if (isset($errors['mobile_number'])): ?>
                    <div class="invalid-feedback"><?= $errors['mobile_number'] ?></div>
                  <?php endif; ?>
                </div>
              </div>

              <hr class="my-4">
              <p class="fw-semibold text-muted small text-uppercase mb-2" style="letter-spacing:.05em">Appliance</p>

              <div class="mb-3">
                <label class="form-label">Appliance Name <span class="text-danger">*</span></label>
                <input type="text" name="appliance_name"
                       class="form-control <?= isset($errors['appliance_name']) ? 'is-invalid':'' ?>"
                       value="<?= htmlspecialchars($values['appliance_name']) ?>" required>
                <?php if (isset($errors['appliance_name'])): ?>
                  <div class="invalid-feedback"><?= $errors['appliance_name'] ?></div>
                <?php endif; ?>
              </div>

              <div class="mb-4">
                <label class="form-label">Damage Description <span class="text-danger">*</span></label>
                <textarea name="damage_description" rows="3"
                          class="form-control <?= isset($errors['damage_description']) ? 'is-invalid':'' ?>"
                          required><?= htmlspecialchars($values['damage_description']) ?></textarea>
                <?php if (isset($errors['damage_description'])): ?>
                  <div class="invalid-feedback"><?= $errors['damage_description'] ?></div>
                <?php endif; ?>
              </div>

              <hr class="my-4">
              <p class="fw-semibold text-muted small text-uppercase mb-2" style="letter-spacing:.05em">Assignment</p>

              <div class="mb-4">
                <label class="form-label">Assigned Technician <span class="text-danger">*</span></label>
                <select name="assigned_user_id"
                        class="form-select <?= isset($errors['assigned_user_id']) ? 'is-invalid':'' ?>" required>
                  <option value="">— Select technician —</option>
                  <?php foreach ($employees as $emp): ?>
                    <option value="<?= $emp['user_id'] ?>"
                      <?= (string)$values['assigned_user_id'] === (string)$emp['user_id'] ? 'selected':'' ?>>
                      <?= htmlspecialchars($emp['full_name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <?php if (isset($errors['assigned_user_id'])): ?>
                  <div class="invalid-feedback"><?= $errors['assigned_user_id'] ?></div>
                <?php endif; ?>
              </div>

              <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary px-4">
                  <i class="bi bi-check-lg me-1"></i> Save Changes
                </button>
                <a href="/repairshop/modules/transactions/view.php?id=<?= $txId ?>"
                   class="btn btn-outline-secondary px-4">Cancel</a>
              </div>

            </form>
          </div>
        </div>
      </div>
    </div>

  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>