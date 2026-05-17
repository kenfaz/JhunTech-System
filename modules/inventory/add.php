<?php
require_once __DIR__ . '/../../includes/auth-guard.php';
require_once __DIR__ . '/../../includes/role-guard.php';
require_once __DIR__ . '/../../config/db.php';

$pageTitle  = 'Add Inventory Item';
$activePage = 'inventory';

$errors = [];
$values = [
    'item_name'           => '',
    'brand'               => '',
    'category'            => '',
    'quantity'            => '',
    'unit'                => 'piece',
    'low_stock_threshold' => '5',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = [
        'item_name'           => trim($_POST['item_name']           ?? ''),
        'brand'               => trim($_POST['brand']               ?? ''),
        'category'            => trim($_POST['category']            ?? ''),
        'quantity'            => trim($_POST['quantity']            ?? ''),
        'unit'                => trim($_POST['unit']                ?? 'piece'),
        'low_stock_threshold' => trim($_POST['low_stock_threshold'] ?? '5'),
    ];

    // Validate
    if ($values['item_name'] === '') {
        $errors['item_name'] = 'Item name is required.';
    }
    if (!is_numeric($values['quantity']) || (int)$values['quantity'] < 0) {
        $errors['quantity'] = 'Quantity must be a whole number of 0 or more.';
    }
    if ($values['unit'] === '') {
        $errors['unit'] = 'Unit is required.';
    }
    if (!is_numeric($values['low_stock_threshold']) || (int)$values['low_stock_threshold'] < 1) {
        $errors['low_stock_threshold'] = 'Threshold must be at least 1.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('
            INSERT INTO inventory_items
                (item_name, brand, category, quantity, unit, low_stock_threshold)
            VALUES (?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $values['item_name'],
            $values['brand']    ?: null,
            $values['category'] ?: null,
            (int)$values['quantity'],
            $values['unit'],
            (int)$values['low_stock_threshold'],
        ]);

        $_SESSION['success'] = 'Item "' . $values['item_name'] . '" added successfully.';
        header('Location: /repairshop/modules/inventory/index.php');
        exit;
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="main-content">
  <div class="topbar">
    <span class="topbar-title">Add Inventory Item</span>
  </div>

  <div class="page-body">

    <!-- Breadcrumb -->
    <nav class="mb-3" style="font-size:13px">
      <a href="/repairshop/modules/inventory/index.php" class="text-muted text-decoration-none">
        <i class="bi bi-box-seam me-1"></i>Inventory
      </a>
      <span class="text-muted mx-2">/</span>
      <span class="text-dark">Add Item</span>
    </nav>

    <div class="row justify-content-center">
      <div class="col-lg-7">
        <div class="card">
          <div class="card-header">
            <i class="bi bi-plus-circle me-2 text-primary"></i>New Inventory Item
          </div>
          <div class="card-body p-4">
            <form method="POST" action="" novalidate>

              <!-- Item name -->
              <div class="mb-3">
                <label class="form-label">Item Name <span class="text-danger">*</span></label>
                <input
                  type="text"
                  name="item_name"
                  class="form-control <?= isset($errors['item_name']) ? 'is-invalid' : '' ?>"
                  placeholder="e.g. Capacitor 10uF 25V"
                  value="<?= htmlspecialchars($values['item_name']) ?>"
                  required
                >
                <?php if (isset($errors['item_name'])): ?>
                  <div class="invalid-feedback"><?= $errors['item_name'] ?></div>
                <?php endif; ?>
              </div>

              <!-- Brand + Category row -->
              <div class="row g-3 mb-3">
                <div class="col-sm-6">
                  <label class="form-label">Brand</label>
                  <input
                    type="text"
                    name="brand"
                    class="form-control"
                    placeholder="e.g. Nichicon"
                    value="<?= htmlspecialchars($values['brand']) ?>"
                  >
                </div>
                <div class="col-sm-6">
                  <label class="form-label">Category</label>
                  <input
                    type="text"
                    name="category"
                    class="form-control"
                    placeholder="e.g. Capacitors"
                    value="<?= htmlspecialchars($values['category']) ?>"
                  >
                </div>
              </div>

              <!-- Quantity + Unit row -->
              <div class="row g-3 mb-3">
                <div class="col-sm-6">
                  <label class="form-label">Initial Quantity <span class="text-danger">*</span></label>
                  <input
                    type="number"
                    name="quantity"
                    class="form-control <?= isset($errors['quantity']) ? 'is-invalid' : '' ?>"
                    placeholder="0"
                    min="0"
                    value="<?= htmlspecialchars($values['quantity']) ?>"
                    required
                  >
                  <?php if (isset($errors['quantity'])): ?>
                    <div class="invalid-feedback"><?= $errors['quantity'] ?></div>
                  <?php endif; ?>
                </div>
                <div class="col-sm-6">
                  <label class="form-label">Unit <span class="text-danger">*</span></label>
                  <select name="unit" class="form-select <?= isset($errors['unit']) ? 'is-invalid' : '' ?>">
                    <?php
                    $units = ['piece','set','roll','tube','pack','box','meter','liter','gram'];
                    foreach ($units as $u):
                    ?>
                      <option value="<?= $u ?>" <?= $values['unit'] === $u ? 'selected' : '' ?>>
                        <?= ucfirst($u) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <?php if (isset($errors['unit'])): ?>
                    <div class="invalid-feedback"><?= $errors['unit'] ?></div>
                  <?php endif; ?>
                </div>
              </div>

              <!-- Low stock threshold -->
              <div class="mb-4">
                <label class="form-label">Low Stock Threshold <span class="text-danger">*</span></label>
                <input
                  type="number"
                  name="low_stock_threshold"
                  class="form-control <?= isset($errors['low_stock_threshold']) ? 'is-invalid' : '' ?>"
                  placeholder="5"
                  min="1"
                  value="<?= htmlspecialchars($values['low_stock_threshold']) ?>"
                  required
                >
                <div class="form-text">
                  An alert will show when quantity reaches this number. Default is 5.
                </div>
                <?php if (isset($errors['low_stock_threshold'])): ?>
                  <div class="invalid-feedback"><?= $errors['low_stock_threshold'] ?></div>
                <?php endif; ?>
              </div>

              <!-- Actions -->
              <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary px-4">
                  <i class="bi bi-plus-circle me-1"></i> Add Item
                </button>
                <a href="/repairshop/modules/inventory/index.php" class="btn btn-outline-secondary px-4">
                  Cancel
                </a>
              </div>

            </form>
          </div>
        </div>
      </div>
    </div>

  </div><!-- /.page-body -->
</div><!-- /.main-content -->

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>