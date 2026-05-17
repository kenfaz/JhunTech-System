<?php
require_once __DIR__ . '/../../includes/auth-guard.php';
require_once __DIR__ . '/../../includes/role-guard.php';
require_once __DIR__ . '/../../config/db.php';

$pageTitle  = 'Edit Inventory Item';
$activePage = 'inventory';

// ── Fetch item ─────────────────────────────────────────────
$itemId = (int)($_GET['id'] ?? 0);
if ($itemId === 0) {
    header('Location: /repairshop/modules/inventory/index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM inventory_items WHERE item_id = ?');
$stmt->execute([$itemId]);
$item = $stmt->fetch();

if (!$item) {
    $_SESSION['error'] = 'Item not found.';
    header('Location: /repairshop/modules/inventory/index.php');
    exit;
}

$errors = [];
$values = [
    'item_name'           => $item['item_name'],
    'brand'               => $item['brand']               ?? '',
    'category'            => $item['category']            ?? '',
    'quantity'            => $item['quantity'],
    'unit'                => $item['unit'],
    'low_stock_threshold' => $item['low_stock_threshold'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = [
        'item_name'           => trim($_POST['item_name']           ?? ''),
        'brand'               => trim($_POST['brand']               ?? ''),
        'category'            => trim($_POST['category']            ?? ''),
        'quantity'            => trim($_POST['quantity']            ?? ''),
        'unit'                => trim($_POST['unit']                ?? ''),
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
            UPDATE inventory_items
            SET item_name           = ?,
                brand               = ?,
                category            = ?,
                quantity            = ?,
                unit                = ?,
                low_stock_threshold = ?
            WHERE item_id = ?
        ');
        $stmt->execute([
            $values['item_name'],
            $values['brand']    ?: null,
            $values['category'] ?: null,
            (int)$values['quantity'],
            $values['unit'],
            (int)$values['low_stock_threshold'],
            $itemId,
        ]);

        $_SESSION['success'] = 'Item "' . $values['item_name'] . '" updated successfully.';
        header('Location: /repairshop/modules/inventory/index.php');
        exit;
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="main-content">
  <div class="topbar">
    <span class="topbar-title">Edit Inventory Item</span>
  </div>

  <div class="page-body">

    <!-- Breadcrumb -->
    <nav class="mb-3" style="font-size:13px">
      <a href="/repairshop/modules/inventory/index.php" class="text-muted text-decoration-none">
        <i class="bi bi-box-seam me-1"></i>Inventory
      </a>
      <span class="text-muted mx-2">/</span>
      <span class="text-dark">Edit Item</span>
    </nav>

    <div class="row justify-content-center">
      <div class="col-lg-7">
        <div class="card">
          <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-pencil me-2 text-primary"></i>Edit Item</span>
            <span class="text-muted small">ID #<?= $itemId ?></span>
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
                  value="<?= htmlspecialchars($values['item_name']) ?>"
                  required
                >
                <?php if (isset($errors['item_name'])): ?>
                  <div class="invalid-feedback"><?= $errors['item_name'] ?></div>
                <?php endif; ?>
              </div>

              <!-- Brand + Category -->
              <div class="row g-3 mb-3">
                <div class="col-sm-6">
                  <label class="form-label">Brand</label>
                  <input
                    type="text"
                    name="brand"
                    class="form-control"
                    value="<?= htmlspecialchars($values['brand']) ?>"
                  >
                </div>
                <div class="col-sm-6">
                  <label class="form-label">Category</label>
                  <input
                    type="text"
                    name="category"
                    class="form-control"
                    value="<?= htmlspecialchars($values['category']) ?>"
                  >
                </div>
              </div>

              <!-- Quantity + Unit -->
              <div class="row g-3 mb-3">
                <div class="col-sm-6">
                  <label class="form-label">Quantity <span class="text-danger">*</span></label>
                  <input
                    type="number"
                    name="quantity"
                    class="form-control <?= isset($errors['quantity']) ? 'is-invalid' : '' ?>"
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
                  min="1"
                  value="<?= htmlspecialchars($values['low_stock_threshold']) ?>"
                  required
                >
                <div class="form-text">Alert shows when quantity reaches this number.</div>
                <?php if (isset($errors['low_stock_threshold'])): ?>
                  <div class="invalid-feedback"><?= $errors['low_stock_threshold'] ?></div>
                <?php endif; ?>
              </div>

              <!-- Actions -->
              <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary px-4">
                  <i class="bi bi-check-lg me-1"></i> Save Changes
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