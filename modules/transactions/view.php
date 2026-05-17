<?php
require_once __DIR__ . '/../../includes/auth-guard.php';
require_once __DIR__ . '/../../config/db.php';

$pageTitle  = 'Transaction Detail';
$activePage = 'transactions';
$role       = $_SESSION['user_role'];

$txId = (int)($_GET['id'] ?? 0);
if ($txId === 0) {
    header('Location: /repairshop/modules/transactions/index.php');
    exit;
}

// Fetch transaction with customer and technician
$stmt = $pdo->prepare('
    SELECT t.*, c.full_name AS customer_name, c.mobile_number,
           u.full_name AS technician_name
    FROM transactions t
    JOIN customers c ON t.customer_id      = c.customer_id
    JOIN users     u ON t.assigned_user_id = u.user_id
    WHERE t.transaction_id = ?
');
$stmt->execute([$txId]);
$tx = $stmt->fetch();

if (!$tx) {
    $_SESSION['error'] = 'Transaction not found.';
    header('Location: /repairshop/modules/transactions/index.php');
    exit;
}

// Fetch parts used
$parts = $pdo->prepare('
    SELECT tp.record_id, tp.quantity_used,
           i.item_name, i.brand, i.unit, i.item_id
    FROM transaction_parts tp
    JOIN inventory_items i ON tp.item_id = i.item_id
    WHERE tp.transaction_id = ?
');
$parts->execute([$txId]);
$parts = $parts->fetchAll();

// Flash messages
$success = $_SESSION['success'] ?? '';
$error   = $_SESSION['error']   ?? '';
unset($_SESSION['success'], $_SESSION['error']);

$statusList = ['Received','Diagnosed','In Repair','For Pickup','Completed'];
$currentIdx = array_search($tx['status'], $statusList);

function statusBadge(string $status): string {
    $map = [
        'Received'   => ['class'=>'badge-received',   'icon'=>'bi-inbox'],
        'Diagnosed'  => ['class'=>'badge-diagnosed',  'icon'=>'bi-search'],
        'In Repair'  => ['class'=>'badge-in-repair',  'icon'=>'bi-wrench'],
        'For Pickup' => ['class'=>'badge-for-pickup', 'icon'=>'bi-bag-check'],
        'Completed'  => ['class'=>'badge-completed',  'icon'=>'bi-check-circle'],
        'Cancelled'  => ['class'=>'badge-cancelled',  'icon'=>'bi-x-circle'],
    ];
    $s = $map[$status] ?? ['class'=>'badge-received','icon'=>'bi-circle'];
    return '<span class="badge-status '.$s['class'].'">
              <i class="bi '.$s['icon'].'"></i> '.htmlspecialchars($status).'
            </span>';
}

$isLocked = in_array($tx['status'], ['Completed', 'Cancelled']);

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="main-content">
  <div class="topbar">
    <span class="topbar-title">
      Transaction #<?= str_pad($txId, 4, '0', STR_PAD_LEFT) ?>
    </span>
  </div>

  <div class="page-body">

    <!-- Breadcrumb -->
    <nav class="mb-3" style="font-size:13px">
      <a href="/repairshop/modules/transactions/index.php" class="text-muted text-decoration-none">
        <i class="bi bi-clipboard2-pulse me-1"></i>Transactions
      </a>
      <span class="text-muted mx-2">/</span>
      <span>#<?= str_pad($txId, 4, '0', STR_PAD_LEFT) ?></span>
    </nav>

    <?php if ($success): ?>
      <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2">
        <i class="bi bi-check-circle-fill"></i><?= htmlspecialchars($success) ?>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-circle-fill"></i><?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <div class="row g-3">

      <!-- Left column: details -->
      <div class="col-lg-8">

        <!-- Transaction info card -->
        <div class="card mb-3">
          <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-file-text me-2 text-primary"></i>Transaction Details</span>
            <div class="d-flex gap-2 align-items-center">
              <?= statusBadge($tx['status']) ?>
              <?php if ($role === 'admin' && !$isLocked): ?>
                <a href="/repairshop/modules/transactions/edit.php?id=<?= $txId ?>"
                   class="btn btn-sm btn-outline-secondary">
                  <i class="bi bi-pencil"></i> Edit
                </a>
              <?php endif; ?>
            </div>
          </div>
          <div class="card-body p-4">
            <div class="row g-3">

              <div class="col-sm-6">
                <div class="text-muted small mb-1">Customer</div>
                <div class="fw-semibold"><?= htmlspecialchars($tx['customer_name']) ?></div>
              </div>
              <div class="col-sm-6">
                <div class="text-muted small mb-1">Mobile Number</div>
                <div class="fw-semibold">
                  <i class="bi bi-phone me-1 text-muted"></i>
                  <?= htmlspecialchars($tx['mobile_number']) ?>
                </div>
              </div>
              <div class="col-sm-6">
                <div class="text-muted small mb-1">Appliance</div>
                <div class="fw-semibold"><?= htmlspecialchars($tx['appliance_name']) ?></div>
              </div>
              <div class="col-sm-6">
                <div class="text-muted small mb-1">Assigned Technician</div>
                <div class="fw-semibold"><?= htmlspecialchars($tx['technician_name']) ?></div>
              </div>
              <div class="col-12">
                <div class="text-muted small mb-1">Damage Description</div>
                <div class="p-3 rounded" style="background:#f9fafb;font-size:13.5px;line-height:1.6">
                  <?= nl2br(htmlspecialchars($tx['damage_description'])) ?>
                </div>
              </div>

              <?php if ($tx['amount'] !== null || $tx['payment_method'] !== null): ?>
                <div class="col-sm-6">
                  <div class="text-muted small mb-1">Transaction Amount</div>
                  <div class="fw-semibold fs-5 text-success">
                    <?= $tx['amount'] !== null ? '₱' . number_format($tx['amount'], 2) : '—' ?>
                  </div>
                </div>
                <div class="col-sm-6">
                  <div class="text-muted small mb-1">Payment Method</div>
                  <div class="fw-semibold">
                    <?= $tx['payment_method']
                        ? htmlspecialchars($tx['payment_method'] === 'Other'
                            ? $tx['payment_other']
                            : $tx['payment_method'])
                        : '—' ?>
                  </div>
                </div>
              <?php endif; ?>

              <?php if ($tx['cancellation_reason']): ?>
                <div class="col-12">
                  <div class="text-muted small mb-1">Cancellation Reason</div>
                  <div class="alert alert-danger py-2 mb-0" style="font-size:13.5px">
                    <?= htmlspecialchars($tx['cancellation_reason']) ?>
                  </div>
                </div>
              <?php endif; ?>

              <div class="col-sm-6">
                <div class="text-muted small mb-1">Date Submitted</div>
                <div><?= date('F j, Y g:i A', strtotime($tx['date_submitted'])) ?></div>
              </div>
              <?php if ($tx['date_completed']): ?>
                <div class="col-sm-6">
                  <div class="text-muted small mb-1">Date Completed</div>
                  <div><?= date('F j, Y g:i A', strtotime($tx['date_completed'])) ?></div>
                </div>
              <?php endif; ?>

            </div>
          </div>
        </div>

        <!-- Parts used card -->
        <div class="card">
          <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-box-seam me-2 text-warning"></i>Parts Used</span>
            <?php if ($role === 'admin' && !$isLocked): ?>
              <a href="/repairshop/modules/transactions/parts.php?id=<?= $txId ?>"
                 class="btn btn-sm btn-outline-warning">
                <i class="bi bi-plus-lg me-1"></i> Add Parts
              </a>
            <?php endif; ?>
          </div>
          <div class="table-responsive">
            <table class="table mb-0">
              <thead>
                <tr>
                  <th>Item</th>
                  <th>Brand</th>
                  <th>Qty Used</th>
                  <th>Unit</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($parts)): ?>
                  <tr>
                    <td colspan="4" class="text-center text-muted py-4">
                      <i class="bi bi-box-seam d-block fs-4 mb-1"></i>
                      No parts logged yet.
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($parts as $part): ?>
                    <tr>
                      <td class="fw-medium"><?= htmlspecialchars($part['item_name']) ?></td>
                      <td><?= htmlspecialchars($part['brand'] ?? '—') ?></td>
                      <td><?= $part['quantity_used'] ?></td>
                      <td><?= htmlspecialchars($part['unit']) ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

      </div>

      <!-- Right column: status + actions -->
      <div class="col-lg-4">

        <!-- Status timeline -->
        <div class="card mb-3">
          <div class="card-header">
            <i class="bi bi-arrow-right-circle me-2 text-primary"></i>Repair Status
          </div>
          <div class="card-body p-4">

            <?php if ($tx['status'] !== 'Cancelled'): ?>
              <div class="d-flex flex-column gap-2 mb-3">
                <?php foreach ($statusList as $i => $s): ?>
                  <?php
                    $done    = $currentIdx !== false && $i < $currentIdx;
                    $current = $currentIdx !== false && $i === $currentIdx;
                  ?>
                  <div class="d-flex align-items-center gap-2">
                    <div style="
                      width:28px;height:28px;border-radius:50%;flex-shrink:0;
                      display:flex;align-items:center;justify-content:center;font-size:13px;
                      background:<?= $done ? '#d1fae5' : ($current ? '#4f46e5' : '#f3f4f6') ?>;
                      color:<?= $done ? '#065f46' : ($current ? '#fff' : '#9ca3af') ?>;
                      border: 2px solid <?= $done ? '#6ee7b7' : ($current ? '#4f46e5' : '#e5e7eb') ?>;
                    ">
                      <?php if ($done): ?>
                        <i class="bi bi-check"></i>
                      <?php else: ?>
                        <?= $i + 1 ?>
                      <?php endif; ?>
                    </div>
                    <span style="font-size:13.5px;font-weight:<?= $current ? '600' : '400' ?>;
                                 color:<?= $current ? '#111827' : ($done ? '#6b7280' : '#9ca3af') ?>">
                      <?= $s ?>
                    </span>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <div class="text-center text-muted py-2">
                <i class="bi bi-x-circle fs-3 text-danger d-block mb-1"></i>
                This transaction was cancelled.
              </div>
            <?php endif; ?>

            <!-- Status update — admin only -->
            <?php if ($role === 'admin' && !$isLocked): ?>
              <hr>
              <form method="POST" action="/repairshop/modules/transactions/update-status.php">
                <input type="hidden" name="transaction_id" value="<?= $txId ?>">
                <label class="form-label fw-medium">Update Status</label>
                <select name="status" class="form-select form-select-sm mb-2">
                  <?php foreach ($statusList as $s): ?>
                    <option value="<?= $s ?>" <?= $tx['status'] === $s ? 'selected' : '' ?>>
                      <?= $s ?>
                    </option>
                  <?php endforeach; ?>
                  <option value="Cancelled">Cancelled</option>
                </select>

                <!-- Payment fields (shown when Completed is chosen) -->
                <div id="payment-fields" style="display:<?= $tx['status'] === 'Completed' ? 'block' : 'none' ?>">
                  <label class="form-label fw-medium mt-1">Amount (₱)</label>
                  <input type="number" name="amount" step="0.01" min="0"
                         class="form-control form-control-sm mb-2"
                         placeholder="0.00"
                         value="<?= htmlspecialchars($tx['amount'] ?? '') ?>">
                  <label class="form-label fw-medium">Payment Method</label>
                  <select name="payment_method" class="form-select form-select-sm mb-2">
                    <option value="">— Select —</option>
                    <?php foreach (['Cash','Card','GCash','Other'] as $pm): ?>
                      <option value="<?= $pm ?>" <?= $tx['payment_method'] === $pm ? 'selected' : '' ?>>
                        <?= $pm ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <div id="other-field" style="display:<?= $tx['payment_method'] === 'Other' ? 'block' : 'none' ?>">
                    <input type="text" name="payment_other" class="form-control form-control-sm mb-2"
                           placeholder="Specify payment method"
                           value="<?= htmlspecialchars($tx['payment_other'] ?? '') ?>">
                  </div>
                </div>

                <!-- Cancellation reason -->
                <div id="cancel-field" style="display:none">
                  <label class="form-label fw-medium mt-1">Cancellation Reason</label>
                  <textarea name="cancellation_reason" class="form-control form-control-sm mb-2"
                            rows="2" placeholder="Reason for cancellation…"></textarea>
                </div>

                <button type="submit" class="btn btn-primary btn-sm w-100">
                  <i class="bi bi-arrow-right-circle me-1"></i> Update Status
                </button>
              </form>
            <?php endif; ?>

          </div>
        </div>

      </div>
    </div>

  </div>
</div>

<script>
const statusSelect = document.querySelector('select[name="status"]');
const paymentFields = document.getElementById('payment-fields');
const cancelField   = document.getElementById('cancel-field');
const otherField    = document.getElementById('other-field');
const paymentMethod = document.querySelector('select[name="payment_method"]');

if (statusSelect) {
  statusSelect.addEventListener('change', () => {
    paymentFields.style.display = statusSelect.value === 'Completed'  ? 'block' : 'none';
    cancelField.style.display   = statusSelect.value === 'Cancelled'  ? 'block' : 'none';
  });
}
if (paymentMethod) {
  paymentMethod.addEventListener('change', () => {
    otherField.style.display = paymentMethod.value === 'Other' ? 'block' : 'none';
  });
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>