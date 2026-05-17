<?php
require_once __DIR__ . '/../../includes/auth-guard.php';
require_once __DIR__ . '/../../config/db.php';

$pageTitle  = 'Inventory';
$activePage = 'inventory';
$role       = $_SESSION['user_role'];

// ── Search ─────────────────────────────────────────────────
$search = trim($_GET['q'] ?? '');

if ($search !== '') {
    $stmt = $pdo->prepare('
        SELECT * FROM inventory_items
        WHERE item_name LIKE ? OR brand LIKE ? OR category LIKE ?
        ORDER BY item_name ASC
    ');
    $like = '%' . $search . '%';
    $stmt->execute([$like, $like, $like]);
} else {
    $stmt = $pdo->query('SELECT * FROM inventory_items ORDER BY item_name ASC');
}
$items = $stmt->fetchAll();

// ── Flash messages ─────────────────────────────────────────
$success = $_SESSION['success'] ?? '';
$error   = $_SESSION['error']   ?? '';
unset($_SESSION['success'], $_SESSION['error']);

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="main-content">
  <div class="topbar">
    <span class="topbar-title">Inventory</span>
  </div>

  <div class="page-body">

    <!-- Flash messages -->
    <?php if ($success): ?>
      <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
        <i class="bi bi-check-circle-fill"></i>
        <?= htmlspecialchars($success) ?>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
        <i class="bi bi-exclamation-circle-fill"></i>
        <?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <!-- Page header -->
    <div class="page-header">
      <div>
        <h5>Inventory Items</h5>
        <p class="text-muted small mb-0"><?= count($items) ?> item<?= count($items) !== 1 ? 's' : '' ?> found</p>
      </div>
      <?php if ($role === 'admin'): ?>
        <a href="/repairshop/modules/inventory/add.php" class="btn btn-primary">
          <i class="bi bi-plus-lg me-1"></i> Add Item
        </a>
      <?php endif; ?>
    </div>

    <!-- Search bar -->
    <div class="card mb-3">
      <div class="card-body py-2 px-3">
        <form method="GET" action="" class="d-flex gap-2 align-items-center">
          <i class="bi bi-search text-muted"></i>
          <input
            type="text"
            name="q"
            class="form-control border-0 shadow-none ps-0"
            placeholder="Search by name, brand, or category…"
            value="<?= htmlspecialchars($search) ?>"
            style="font-size:13.5px"
          >
          <?php if ($search): ?>
            <a href="/repairshop/modules/inventory/index.php" class="btn btn-sm btn-outline-secondary">
              Clear
            </a>
          <?php endif; ?>
        </form>
      </div>
    </div>

    <!-- Inventory table -->
    <div class="card">
      <div class="table-responsive">
        <table class="table mb-0">
          <thead>
            <tr>
              <th>Item Name</th>
              <th>Brand</th>
              <th>Category</th>
              <th>Unit</th>
              <th>Quantity</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($items)): ?>
              <tr>
                <td colspan="6" class="text-center text-muted py-5">
                  <i class="bi bi-box-seam fs-3 d-block mb-2"></i>
                  <?= $search ? 'No items matched your search.' : 'No inventory items yet.' ?>
                  <?php if ($role === 'admin' && !$search): ?>
                    <br><a href="/repairshop/modules/inventory/add.php" class="btn btn-sm btn-primary mt-2">
                      Add First Item
                    </a>
                  <?php endif; ?>
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($items as $item): ?>
                <?php
                  $isOut  = $item['quantity'] === 0;
                  $isLow  = !$isOut && $item['quantity'] <= $item['low_stock_threshold'];
                ?>
                <tr>
                  <td>
                    <span class="fw-medium"><?= htmlspecialchars($item['item_name']) ?></span>
                  </td>
                  <td><?= htmlspecialchars($item['brand'] ?? '—') ?></td>
                  <td><?= htmlspecialchars($item['category'] ?? '—') ?></td>
                  <td><?= htmlspecialchars($item['unit']) ?></td>
                  <td>
                    <?php if ($isOut): ?>
                      <span class="badge bg-danger rounded-pill">Out of Stock</span>
                    <?php elseif ($isLow): ?>
                      <span class="text-warning fw-semibold">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        <?= $item['quantity'] ?> <small class="text-muted fw-normal"><?= $item['unit'] ?></small>
                      </span>
                    <?php else: ?>
                      <span class="text-success fw-semibold">
                        <?= $item['quantity'] ?> <small class="text-muted fw-normal"><?= $item['unit'] ?></small>
                      </span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <div class="d-flex gap-1">
                      <!-- Deduct — available to everyone if item is in stock -->
                      <?php if (!$isOut): ?>
                        <a href="/repairshop/modules/inventory/deduct.php?id=<?= $item['item_id'] ?>"
                           class="btn btn-sm btn-outline-warning">
                          <i class="bi bi-dash-circle"></i> Deduct
                        </a>
                      <?php endif; ?>

                      <!-- Edit — admin only -->
                      <?php if ($role === 'admin'): ?>
                        <a href="/repairshop/modules/inventory/edit.php?id=<?= $item['item_id'] ?>"
                           class="btn btn-sm btn-outline-secondary">
                          <i class="bi bi-pencil"></i> Edit
                        </a>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div><!-- /.page-body -->
</div><!-- /.main-content -->

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>