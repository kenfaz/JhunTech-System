<?php
require_once __DIR__ . '/../../includes/auth-guard.php';
require_once __DIR__ . '/../../includes/role-guard.php';
require_once __DIR__ . '/../../config/db.php';

$pageTitle  = 'Dashboard';
$activePage = 'dashboard';

// ── Stats ──────────────────────────────────────────────────
$totalItems = $pdo->query('SELECT COUNT(*) FROM inventory_items')->fetchColumn();

$lowStock = $pdo->query('
  SELECT COUNT(*) FROM inventory_items
  WHERE quantity <= low_stock_threshold AND quantity > 0
')->fetchColumn();

$outOfStock = $pdo->query('
  SELECT COUNT(*) FROM inventory_items WHERE quantity = 0
')->fetchColumn();

$totalTransactions = $pdo->query('SELECT COUNT(*) FROM transactions')->fetchColumn();

$openTransactions = $pdo->query('
  SELECT COUNT(*) FROM transactions
  WHERE status NOT IN ("Completed","Cancelled")
')->fetchColumn();

$completedToday = $pdo->query('
  SELECT COUNT(*) FROM transactions
  WHERE status = "Completed" AND DATE(date_completed) = CURDATE()
')->fetchColumn();

// ── Recent transactions (last 8) ───────────────────────────
$recentTx = $pdo->query('
  SELECT t.transaction_id, t.appliance_name, t.status,
         t.date_submitted, c.full_name AS customer_name,
         u.full_name AS technician_name
  FROM transactions t
  JOIN customers c ON t.customer_id   = c.customer_id
  JOIN users     u ON t.assigned_user_id = u.user_id
  ORDER BY t.date_submitted DESC
  LIMIT 8
')->fetchAll();

// ── Low stock items ────────────────────────────────────────
$lowStockItems = $pdo->query('
  SELECT item_name, brand, quantity, low_stock_threshold
  FROM inventory_items
  WHERE quantity <= low_stock_threshold
  ORDER BY quantity ASC
  LIMIT 6
')->fetchAll();

// ── Status badge helper ────────────────────────────────────
function statusBadge(string $status): string {
    $map = [
        'Received'   => ['class' => 'badge-received',   'icon' => 'bi-inbox'],
        'Diagnosed'  => ['class' => 'badge-diagnosed',  'icon' => 'bi-search'],
        'In Repair'  => ['class' => 'badge-in-repair',  'icon' => 'bi-wrench'],
        'For Pickup' => ['class' => 'badge-for-pickup', 'icon' => 'bi-bag-check'],
        'Completed'  => ['class' => 'badge-completed',  'icon' => 'bi-check-circle'],
        'Cancelled'  => ['class' => 'badge-cancelled',  'icon' => 'bi-x-circle'],
    ];
    $s = $map[$status] ?? ['class' => 'badge-received', 'icon' => 'bi-circle'];
    return '<span class="badge-status ' . $s['class'] . '">
              <i class="bi ' . $s['icon'] . '"></i> ' . htmlspecialchars($status) .
            '</span>';
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="main-content">
  <div class="topbar">
    <span class="topbar-title">Dashboard</span>
    <span class="text-muted small"><?= date('l, F j, Y') ?></span>
  </div>

  <div class="page-body">

    <!-- Welcome -->
    <div class="mb-4">
      <h5 class="fw-semibold mb-0">
        Good <?= date('H') < 12 ? 'morning' : (date('H') < 18 ? 'afternoon' : 'evening') ?>,
        <?= htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]) ?> 👋
      </h5>
      <p class="text-muted small mb-0">Here's what's happening in the shop today.</p>
    </div>

    <!-- Stat cards -->
    <div class="row g-3 mb-4">

      <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
          <div class="stat-icon" style="background:#eef2ff;color:#4f46e5">
            <i class="bi bi-clipboard2-pulse"></i>
          </div>
          <div>
            <div class="stat-label">Open Repairs</div>
            <div class="stat-value"><?= $openTransactions ?></div>
          </div>
        </div>
      </div>

      <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
          <div class="stat-icon" style="background:#f0fdf4;color:#15803d">
            <i class="bi bi-check-circle"></i>
          </div>
          <div>
            <div class="stat-label">Completed Today</div>
            <div class="stat-value"><?= $completedToday ?></div>
          </div>
        </div>
      </div>

      <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
          <div class="stat-icon" style="background:#fff7ed;color:#c2410c">
            <i class="bi bi-exclamation-triangle"></i>
          </div>
          <div>
            <div class="stat-label">Low Stock Items</div>
            <div class="stat-value"><?= $lowStock ?></div>
          </div>
        </div>
      </div>

      <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
          <div class="stat-icon" style="background:#fef2f2;color:#991b1b">
            <i class="bi bi-box-seam"></i>
          </div>
          <div>
            <div class="stat-label">Out of Stock</div>
            <div class="stat-value"><?= $outOfStock ?></div>
          </div>
        </div>
      </div>

    </div>

    <div class="row g-3">

      <!-- Recent transactions -->
      <div class="col-xl-8">
        <div class="card">
          <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-clipboard2-pulse me-2 text-primary"></i>Recent Transactions</span>
            <a href="/repairshop/modules/transactions/index.php" class="btn btn-sm btn-outline-primary">
              View All
            </a>
          </div>
          <div class="table-responsive">
            <table class="table mb-0">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Customer</th>
                  <th>Appliance</th>
                  <th>Technician</th>
                  <th>Status</th>
                  <th>Date</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($recentTx)): ?>
                  <tr>
                    <td colspan="6" class="text-center text-muted py-4">
                      <i class="bi bi-inbox fs-4 d-block mb-1"></i>No transactions yet
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($recentTx as $tx): ?>
                    <tr>
                      <td>
                        <a href="/repairshop/modules/transactions/view.php?id=<?= $tx['transaction_id'] ?>"
                           class="fw-medium text-decoration-none">
                          #<?= str_pad($tx['transaction_id'], 4, '0', STR_PAD_LEFT) ?>
                        </a>
                      </td>
                      <td><?= htmlspecialchars($tx['customer_name']) ?></td>
                      <td><?= htmlspecialchars($tx['appliance_name']) ?></td>
                      <td><?= htmlspecialchars($tx['technician_name']) ?></td>
                      <td><?= statusBadge($tx['status']) ?></td>
                      <td class="text-muted"><?= date('M j, Y', strtotime($tx['date_submitted'])) ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Low stock panel -->
      <div class="col-xl-4">
        <div class="card h-100">
          <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-exclamation-triangle me-2 text-warning"></i>Low Stock Alert</span>
            <a href="/repairshop/modules/inventory/index.php" class="btn btn-sm btn-outline-secondary">
              View All
            </a>
          </div>
          <div class="card-body p-0">
            <?php if (empty($lowStockItems)): ?>
              <div class="text-center text-muted py-5">
                <i class="bi bi-check-circle fs-4 d-block mb-1 text-success"></i>
                All stock levels are healthy
              </div>
            <?php else: ?>
              <ul class="list-group list-group-flush">
                <?php foreach ($lowStockItems as $item): ?>
                  <li class="list-group-item px-4 py-3">
                    <div class="d-flex justify-content-between align-items-center">
                      <div>
                        <div class="fw-medium" style="font-size:13.5px">
                          <?= htmlspecialchars($item['item_name']) ?>
                        </div>
                        <div class="text-muted" style="font-size:12px">
                          <?= htmlspecialchars($item['brand'] ?? '—') ?>
                        </div>
                      </div>
                      <span class="badge <?= $item['quantity'] == 0 ? 'bg-danger' : 'bg-warning text-dark' ?> rounded-pill">
                        <?= $item['quantity'] ?> left
                      </span>
                    </div>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>
        </div>
      </div>

    </div>
  </div><!-- /.page-body -->
</div><!-- /.main-content -->

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>