<?php
require_once __DIR__ . '/../../includes/auth-guard.php';
require_once __DIR__ . '/../../config/db.php';

$pageTitle  = 'New Transaction';
$activePage = 'transactions';

// Fetch active employees for technician dropdown
$employees = $pdo->query("
    SELECT user_id, full_name FROM users
    WHERE status = 'active'
    ORDER BY full_name ASC
")->fetchAll();

$errors = [];
$values = [
    'customer_name'      => '',
    'mobile_number'      => '',
    'appliance_name'     => '',
    'damage_description' => '',
    'assigned_user_id'   => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = [
        'customer_name'      => trim($_POST['customer_name']      ?? ''),
        'mobile_number'      => trim($_POST['mobile_number']      ?? ''),
        'appliance_name'     => trim($_POST['appliance_name']     ?? ''),
        'damage_description' => trim($_POST['damage_description'] ?? ''),
        'assigned_user_id'   => trim($_POST['assigned_user_id']   ?? ''),
    ];

    // Validate
    if ($values['customer_name'] === '') {
        $errors['customer_name'] = 'Customer name is required.';
    }
    if ($values['mobile_number'] === '') {
        $errors['mobile_number'] = 'Mobile number is required.';
    } elseif (!preg_match('/^(09|\+639)\d{9}$/', $values['mobile_number'])) {
        $errors['mobile_number'] = 'Enter a valid PH mobile number (e.g. 09171234567).';
    }
    if ($values['appliance_name'] === '') {
        $errors['appliance_name'] = 'Appliance name is required.';
    }
    if ($values['damage_description'] === '') {
        $errors['damage_description'] = 'Damage description is required.';
    }
    if ($values['assigned_user_id'] === '') {
        $errors['assigned_user_id'] = 'Please assign a technician.';
    }

    if (empty($errors)) {
        // Insert or find customer
        $stmt = $pdo->prepare('SELECT customer_id FROM customers WHERE mobile_number = ? LIMIT 1');
        $stmt->execute([$values['mobile_number']]);
        $existing = $stmt->fetch();

        if ($existing) {
            $customerId = $existing['customer_id'];
            // Update name in case it changed
            $pdo->prepare('UPDATE customers SET full_name = ? WHERE customer_id = ?')
                ->execute([$values['customer_name'], $customerId]);
        } else {
            $pdo->prepare('INSERT INTO customers (full_name, mobile_number) VALUES (?, ?)')
                ->execute([$values['customer_name'], $values['mobile_number']]);
            $customerId = $pdo->lastInsertId();
        }

        // Insert transaction
        $pdo->prepare('
            INSERT INTO transactions
                (customer_id, assigned_user_id, appliance_name, damage_description, status)
            VALUES (?, ?, ?, ?, "Received")
        ')->execute([
            $customerId,
            (int)$values['assigned_user_id'],
            $values['appliance_name'],
            $values['damage_description'],
        ]);

        $txId = $pdo->lastInsertId();
        $_SESSION['success'] = 'Transaction #' . str_pad($txId, 4, '0', STR_PAD_LEFT) . ' created successfully.';
        header('Location: /repairshop/modules/transactions/view.php?id=' . $txId);
        exit;
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="main-content">
  <div class="topbar">
    <span class="topbar-title">New Transaction</span>
  </div>

  <div class="page-body">

    <!-- Breadcrumb -->
    <nav class="mb-3" style="font-size:13px">
      <a href="/repairshop/modules/transactions/index.php" class="text-muted text-decoration-none">
        <i class="bi bi-clipboard2-pulse me-1"></i>Transactions
      </a>
      <span class="text-muted mx-2">/</span>
      <span>New Transaction</span>
    </nav>

    <div class="row justify-content-center">
      <div class="col-lg-8">
        <div class="card">
          <div class="card-header">
            <i class="bi bi-plus-circle me-2 text-primary"></i>New Repair Transaction
          </div>
          <div class="card-body p-4">
            <form method="POST" novalidate>

              <!-- Section: Customer -->
              <p class="fw-semibold text-muted small text-uppercase mb-2" style="letter-spacing:.05em">
                Customer Information
              </p>

              <div class="row g-3 mb-4">
                <div class="col-sm-6">
                  <label class="form-label">Customer Name <span class="text-danger">*</span></label>
                  <input
                    type="text" name="customer_name"
                    class="form-control <?= isset($errors['customer_name']) ? 'is-invalid' : '' ?>"
                    placeholder="e.g. Maria Santos"
                    value="<?= htmlspecialchars($values['customer_name']) ?>"
                    required
                  >
                  <?php if (isset($errors['customer_name'])): ?>
                    <div class="invalid-feedback"><?= $errors['customer_name'] ?></div>
                  <?php endif; ?>
                </div>
                <div class="col-sm-6">
                  <label class="form-label">Mobile Number <span class="text-danger">*</span></label>
                  <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-phone"></i></span>
                    <input
                      type="text" name="mobile_number"
                      class="form-control <?= isset($errors['mobile_number']) ? 'is-invalid' : '' ?>"
                      placeholder="09XXXXXXXXX"
                      value="<?= htmlspecialchars($values['mobile_number']) ?>"
                      required
                    >
                    <?php if (isset($errors['mobile_number'])): ?>
                      <div class="invalid-feedback"><?= $errors['mobile_number'] ?></div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>

              <hr class="my-4">

              <!-- Section: Appliance -->
              <p class="fw-semibold text-muted small text-uppercase mb-2" style="letter-spacing:.05em">
                Appliance Details
              </p>

              <div class="mb-3">
                <label class="form-label">Appliance Name <span class="text-danger">*</span></label>
                <input
                  type="text" name="appliance_name"
                  class="form-control <?= isset($errors['appliance_name']) ? 'is-invalid' : '' ?>"
                  placeholder="e.g. Electric Fan, Rice Cooker, Flat Iron"
                  value="<?= htmlspecialchars($values['appliance_name']) ?>"
                  required
                >
                <?php if (isset($errors['appliance_name'])): ?>
                  <div class="invalid-feedback"><?= $errors['appliance_name'] ?></div>
                <?php endif; ?>
              </div>

              <div class="mb-4">
                <label class="form-label">Damage Description <span class="text-danger">*</span></label>
                <textarea
                  name="damage_description"
                  class="form-control <?= isset($errors['damage_description']) ? 'is-invalid' : '' ?>"
                  rows="3"
                  placeholder="Describe the damage or issue with the appliance…"
                  required
                ><?= htmlspecialchars($values['damage_description']) ?></textarea>
                <?php if (isset($errors['damage_description'])): ?>
                  <div class="invalid-feedback"><?= $errors['damage_description'] ?></div>
                <?php endif; ?>
              </div>

              <hr class="my-4">

              <!-- Section: Assignment -->
              <p class="fw-semibold text-muted small text-uppercase mb-2" style="letter-spacing:.05em">
                Assignment
              </p>

              <div class="mb-4">
                <label class="form-label">Assigned Technician <span class="text-danger">*</span></label>
                <select
                  name="assigned_user_id"
                  class="form-select <?= isset($errors['assigned_user_id']) ? 'is-invalid' : '' ?>"
                  required
                >
                  <option value="">— Select a technician —</option>
                  <?php foreach ($employees as $emp): ?>
                    <option
                      value="<?= $emp['user_id'] ?>"
                      <?= (string)$values['assigned_user_id'] === (string)$emp['user_id'] ? 'selected' : '' ?>
                    >
                      <?= htmlspecialchars($emp['full_name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <?php if (isset($errors['assigned_user_id'])): ?>
                  <div class="invalid-feedback"><?= $errors['assigned_user_id'] ?></div>
                <?php endif; ?>
              </div>

              <!-- Actions -->
              <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary px-4">
                  <i class="bi bi-check-lg me-1"></i> Submit Transaction
                </button>
                <a href="/repairshop/modules/transactions/index.php" class="btn btn-outline-secondary px-4">
                  Cancel
                </a>
              </div>

            </form>
          </div>
        </div>
      </div>
    </div>

  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>