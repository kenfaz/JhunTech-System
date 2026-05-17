<?php
require_once __DIR__ . '/../../includes/auth-guard.php';
require_once __DIR__ . '/../../config/db.php';

$pageTitle  = 'Deduct Inventory Item';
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

// Block access if item is out of stock
if ($item['quantity'] === 0) {
    $_SESSION['error'] = '"' . $item['item_name'] . '" is out of stock and cannot be deducted.';
    header('Location: /repairshop/modules/inventory/index.php');
    exit;
}

$errors = [];
$deductQty = '';
$reason    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $deductQty = trim($_POST['deduct_qty'] ?? '');
    $reason    = trim($_POST['reason']     ?? '');

    // Validate
    if (!is_numeric($deductQty) || (int)$deductQty < 1) {
        $errors['deduct_qty'] = 'Quantity to deduct must be at least 1.';
    } elseif ((int)$deductQty > $item['quantity']) {
        $errors['deduct_qty'] = 'Cannot deduct more than available stock (' . $item['quantity'] . ' ' . $item['unit'] . ').';
    }

    if (empty($errors)) {
        $newQty = $item['quantity'] - (int)$deductQty;

        $pdo->prepare('UPDATE inventory_items SET quantity = ? WHERE item_id = ?')
            ->execute([$newQty, $itemId]);

        $_SESSION['success'] = 'Deducted ' . $deductQty . ' ' . $item['unit'] .
                               '(s) from "' . $item['item_name'] . '". ' .
                               'Remaining: ' . $newQty . '.';
        header('Location: /repairshop/modules/inventory/index.php');
        exit;
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="main-content">
  <div class="topbar">
    <span class="topbar-title">Deduct Inventory Item</span>
  </div>

  <div class="page-body">

    <!-- Breadcrumb -->
    <nav class="mb-3" style="font-size:13px">
      <a href="/repairshop/modules/inventory/index.php" class="text-muted text-decoration-none">
        <i class="bi bi-box-seam me-1"></i>Inventory
      </a>
      <span class="text-muted mx-2">/</span>
      <span class="text-dark">Deduct</span>
    </nav>

    <div class="row justify-content-center">
      <div class="col-lg-6">

        <!-- Item summary card -->
        <div class="card mb-3">
          <div class="card-body p-4">
            <div class="d-flex align-items-center gap-3">
              <div class="stat-icon" style="background:#eef2ff;color:#4f46e5;width:48px;height:48px">
                <i class="bi bi-box-seam"></i>
              </div>
              <div>
                <div class="fw-semibold" style="font-size:15px">
                  <?= htmlspecialchars($item['item_name']) ?>
                </div>
                <div class="text-muted small">
                  <?= htmlspecialchars($item['brand'] ?? '') ?>
                  <?= $item['brand'] && $item['category'] ? ' · ' : '' ?>
                  <?= htmlspecialchars($item['category'] ?? '') ?>
                </div>
              </div>
              <div class="ms-auto text-end">
                <?php if ($item['quantity'] <= $item['low_stock_threshold']): ?>
                  <div class="text-warning fw-bold fs-4"><?= $item['quantity'] ?></div>
                  <div class="text-warning small"><i class="bi bi-exclamation-triangle-fill"></i> Low stock</div>
                <?php else: ?>
                  <div class="text-success fw-bold fs-4"><?= $item['quantity'] ?></div>
                  <div class="text-muted small">in stock</div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>

        <!-- Deduct form -->
        <div class="card">
          <div class="card-header">
            <i class="bi bi-dash-circle me-2 text-warning"></i>Deduct Stock
          </div>
          <div class="card-body p-4">
            <form method="POST" action="" novalidate>

              <div class="mb-4">
                <label class="form-label">
                  Quantity to Deduct
                  <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                  <input
                    type="number"
                    name="deduct_qty"
                    class="form-control form-control-lg <?= isset($errors['deduct_qty']) ? 'is-invalid' : '' ?>"
                    placeholder="Enter amount"
                    min="1"
                    max="<?= $item['quantity'] ?>"
                    value="<?= htmlspecialchars($deductQty) ?>"
                    autofocus
                    required
                  >
                  <span class="input-group-text"><?= htmlspecialchars($item['unit']) ?>(s)</span>
                  <?php if (isset($errors['deduct_qty'])): ?>
                    <div class="invalid-feedback"><?= $errors['deduct_qty'] ?></div>
                  <?php endif; ?>
                </div>
                <div class="form-text">
                  Maximum deductible: <strong><?= $item['quantity'] ?> <?= $item['unit'] ?>(s)</strong>
                </div>
              </div>

              <!-- Live remaining preview -->
              <div id="preview" class="alert alert-secondary py-2 small mb-4" style="display:none">
                After deduction: <strong id="preview-qty"></strong> <?= $item['unit'] ?>(s) remaining
              </div>

              <!-- Actions -->
              <div class="d-flex gap-2">
                <button type="submit" class="btn btn-warning px-4 fw-medium">
                  <i class="bi bi-dash-circle me-1"></i> Confirm Deduction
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

<script>
const currentQty  = <?= $item['quantity'] ?>;
const input       = document.querySelector('input[name="deduct_qty"]');
const preview     = document.getElementById('preview');
const previewQty  = document.getElementById('preview-qty');

input.addEventListener('input', () => {
  const val = parseInt(input.value, 10);
  if (!isNaN(val) && val > 0 && val <= currentQty) {
    const remaining = currentQty - val;
    previewQty.textContent = remaining;
    preview.style.display  = 'block';
    preview.className = remaining <= <?= $item['low_stock_threshold'] ?>
      ? 'alert alert-warning py-2 small mb-4'
      : 'alert alert-secondary py-2 small mb-4';
  } else {
    preview.style.display = 'none';
  }
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>