<?php
require_once __DIR__ . '/../../includes/auth-guard.php';
require_once __DIR__ . '/../../includes/role-guard.php';
require_once __DIR__ . '/../../config/db.php';

$pageTitle  = 'Add Parts Used';
$activePage = 'transactions';

$txId = (int)($_GET['id'] ?? 0);
if ($txId === 0) {
    header('Location: /repairshop/modules/transactions/index.php');
    exit;
}

$stmt = $pdo->prepare('
    SELECT t.*, c.full_name AS customer_name
    FROM transactions t
    JOIN customers c ON t.customer_id = c.customer_id
    WHERE t.transaction_id = ?
');
$stmt->execute([$txId]);
$tx = $stmt->fetch();

if (!$tx || in_array($tx['status'], ['Completed','Cancelled'])) {
    $_SESSION['error'] = 'Parts cannot be added to this transaction.';
    header('Location: /repairshop/modules/transactions/view.php?id=' . $txId);
    exit;
}

// Available inventory (in stock only)
$inventory = $pdo->query("
    SELECT item_id, item_name, brand, quantity, unit
    FROM inventory_items
    WHERE quantity > 0
    ORDER BY item_name ASC
")->fetchAll();

$errors  = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $itemIds   = $_POST['item_id']       ?? [];
    $quantities = $_POST['quantity_used'] ?? [];

    if (empty($itemIds)) {
        $errors[] = 'Please add at least one part.';
    }

    $rows = [];
    foreach ($itemIds as $i => $itemId) {
        $itemId = (int)$itemId;
        $qty    = (int)($quantities[$i] ?? 0);

        if ($itemId === 0 || $qty < 1) {
            $errors[] = 'Each part must have a valid item and quantity of at least 1.';
            break;
        }

        // Verify stock
        $check = $pdo->prepare('SELECT quantity, item_name FROM inventory_items WHERE item_id = ?');
        $check->execute([$itemId]);
        $invItem = $check->fetch();

        if (!$invItem) {
            $errors[] = 'One of the selected items does not exist.';
            break;
        }
        if ($qty > $invItem['quantity']) {
            $errors[] = '"' . $invItem['item_name'] . '" only has ' . $invItem['quantity'] . ' in stock. Cannot use ' . $qty . '.';
            break;
        }

        $rows[] = ['item_id' => $itemId, 'qty' => $qty, 'name' => $invItem['item_name']];
    }

    if (empty($errors)) {
        // Insert parts and deduct inventory in a transaction
        $pdo->beginTransaction();
        try {
            foreach ($rows as $row) {
                // Insert transaction_parts record
                $pdo->prepare('
                    INSERT INTO transaction_parts (transaction_id, item_id, quantity_used)
                    VALUES (?, ?, ?)
                ')->execute([$txId, $row['item_id'], $row['qty']]);

                // Deduct from inventory
                $pdo->prepare('
                    UPDATE inventory_items SET quantity = quantity - ? WHERE item_id = ?
                ')->execute([$row['qty'], $row['item_id']]);
            }
            $pdo->commit();

            $_SESSION['success'] = count($rows) . ' part(s) logged and inventory updated.';
            header('Location: /repairshop/modules/transactions/view.php?id=' . $txId);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Something went wrong while saving. Please try again.';
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="main-content">
  <div class="topbar">
    <span class="topbar-title">Add Parts — Transaction #<?= str_pad($txId, 4, '0', STR_PAD_LEFT) ?></span>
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
      <span>Add Parts</span>
    </nav>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger">
        <ul class="mb-0 ps-3">
          <?php foreach ($errors as $e): ?>
            <li><?= htmlspecialchars($e) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <!-- Transaction summary -->
    <div class="alert alert-secondary d-flex gap-3 align-items-center mb-3 py-2">
      <i class="bi bi-info-circle text-primary fs-5"></i>
      <div style="font-size:13.5px">
        <strong><?= htmlspecialchars($tx['appliance_name']) ?></strong>
        — <?= htmlspecialchars($tx['customer_name']) ?>
        <span class="ms-2 text-muted">(<?= htmlspecialchars($tx['status']) ?>)</span>
      </div>
    </div>

    <div class="row justify-content-center">
      <div class="col-lg-8">
        <div class="card">
          <div class="card-header">
            <i class="bi bi-box-seam me-2 text-warning"></i>Parts Used in This Repair
          </div>
          <div class="card-body p-4">
            <form method="POST" id="parts-form" novalidate>

              <!-- Parts rows container -->
              <div id="parts-container">
                <div class="parts-row row g-2 align-items-end mb-3">
                  <div class="col-sm-7">
                    <label class="form-label">Inventory Item <span class="text-danger">*</span></label>
                    <select name="item_id[]" class="form-select item-select" required>
                      <option value="">— Select item —</option>
                      <?php foreach ($inventory as $inv): ?>
                        <option value="<?= $inv['item_id'] ?>"
                                data-qty="<?= $inv['quantity'] ?>"
                                data-unit="<?= htmlspecialchars($inv['unit']) ?>">
                          <?= htmlspecialchars($inv['item_name']) ?>
                          <?= $inv['brand'] ? '(' . htmlspecialchars($inv['brand']) . ')' : '' ?>
                          — <?= $inv['quantity'] ?> <?= $inv['unit'] ?>(s)
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-sm-3">
                    <label class="form-label">Quantity <span class="text-danger">*</span></label>
                    <input type="number" name="quantity_used[]" class="form-control qty-input"
                           min="1" placeholder="1" required>
                  </div>
                  <div class="col-sm-2">
                    <button type="button" class="btn btn-outline-danger btn-sm w-100 remove-row" disabled>
                      <i class="bi bi-trash"></i>
                    </button>
                  </div>
                </div>
              </div>

              <!-- Add row button -->
              <button type="button" id="add-row" class="btn btn-outline-secondary btn-sm mb-4">
                <i class="bi bi-plus-lg me-1"></i> Add Another Part
              </button>

              <div class="d-flex gap-2">
                <button type="submit" class="btn btn-warning px-4 fw-medium">
                  <i class="bi bi-check-lg me-1"></i> Save Parts & Deduct Inventory
                </button>
                <a href="/repairshop/modules/transactions/view.php?id=<?= $txId ?>"
                   class="btn btn-outline-secondary px-4">Cancel</a>
              </div>

            </form>
          </div>
        </div>

        <!-- Stock reference -->
        <div class="card mt-3">
          <div class="card-header">
            <i class="bi bi-list-ul me-2 text-muted"></i>Available Stock Reference
          </div>
          <div class="table-responsive">
            <table class="table mb-0">
              <thead><tr><th>Item</th><th>Brand</th><th>In Stock</th><th>Unit</th></tr></thead>
              <tbody>
                <?php foreach ($inventory as $inv): ?>
                  <tr id="stock-<?= $inv['item_id'] ?>">
                    <td><?= htmlspecialchars($inv['item_name']) ?></td>
                    <td><?= htmlspecialchars($inv['brand'] ?? '—') ?></td>
                    <td>
                      <span class="<?= $inv['quantity'] <= 5 ? 'text-warning fw-semibold' : 'text-success fw-semibold' ?>">
                        <?= $inv['quantity'] ?>
                      </span>
                    </td>
                    <td><?= htmlspecialchars($inv['unit']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

      </div>
    </div>

  </div>
</div>

<script src="/repairshop/assets/js/parts-selector.js"></script>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>