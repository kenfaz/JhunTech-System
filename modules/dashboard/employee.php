<?php
require_once __DIR__ . '/../../includes/auth-guard.php';
require_once __DIR__ . '/../../config/db.php';

$pageTitle  = 'Dashboard';
$activePage = 'dashboard';

$userId = $_SESSION['user_id'];

// ── Stats for this employee ────────────────────────────────
$myOpen = $pdo->prepare('
  SELECT COUNT(*) FROM transactions
  WHERE assigned_user_id = ? AND status NOT IN ("Completed","Cancelled")
');
$myOpen->execute([$userId]);
$myOpen = $myOpen->fetchColumn();

$myCompleted = $pdo->prepare('
  SELECT COUNT(*) FROM transactions
  WHERE assigned_user_id = ? AND status = "Completed"
');
$myCompleted->execute([$userId]);
$myCompleted = $myCompleted->fetchColumn();

$myInRepair = $pdo->prepare('
  SELECT COUNT(*) FROM transactions
  WHERE assigned_user_id = ? AND status = "In Repair"
');
$myInRepair->execute([$userId]);
$myInRepair = $myInRepair->fetchColumn();

// ── My assigned transactions ───────────────────────────────
$stmt = $pdo->prepare('
  SELECT t.transaction_id, t.appliance_name, t.status,
         t.date_submitted, c.full_name AS customer_name
  FROM transactions t
  JOIN customers c ON t.customer_id = c.customer_id
  WHERE t.assigned_user_id = ?
    AND t.status NOT IN ("Completed","Cancelled")
  ORDER BY t.date_submitted DESC
  LIMIT 10
');
$stmt->execute([$userId]);
$myTx = $stmt->fetchAll();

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
      <p class="text-muted small mb-0">Here are your active repair assignments.</p>
    </div>

    <!-- Stat cards -->
    <div class="row g-3 mb-4">

      <div class="col-sm-4">
        <div class="stat-card">
          <div class="stat-icon" style="background:#eef2ff;color:#4f46e5">
            <i class="bi bi-wrench"></i>
          </div>
          <div>
            <div class="stat-label">My Open Repairs</div>
            <div class="stat-value"><?= $myOpen ?></div>
          </div>
        </div>
      </div>

      <div class="col-sm-4">
        <div class="stat-card">
          <div class="stat-icon" style="background:#fff7ed;color:#c2410c">
            <i class="bi bi-tools"></i>
          </div>
          <div>
            <div class="stat-label">Currently In Repair</div>
            <div class="stat-value"><?= $myInRepair ?></div>
          </div>
        </div>
      </div>

      <div class="col-sm-4">
        <div class="stat-card">
          <div class="stat-icon" style="background:#f0fdf4;color:#15803d">
            <i class="bi bi-check-circle"></i>
          </div>
          <div>
            <div class="stat-label">Total Completed</div>
            <div class="stat-value"><?= $myCompleted ?></div>
          </div>
        </div>
      </div>

    </div>

    <!-- My assigned transactions -->
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-clipboard2-pulse me-2 text-primary"></i>My Active Assignments</span>
        <a href="/repairshop/modules/transactions/create.php" class="btn btn-sm btn-primary">
          <i class="bi bi-plus-lg me-1"></i> New Transaction
        </a>
      </div>
      <div class="table-responsive">
        <table class="table mb-0">
          <thead>
            <tr>
              <th>#</th>
              <th>Customer</th>
              <th>Appliance</th>
              <th>Status</th>
              <th>Date Submitted</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($myTx)): ?>
              <tr>
                <td colspan="6" class="text-center text-muted py-5">
                  <i class="bi bi-clipboard2 fs-3 d-block mb-2"></i>
                  No active assignments.<br>
                  <a href="/repairshop/modules/transactions/create.php" class="btn btn-sm btn-primary mt-2">
                    Create a Transaction
                  </a>
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($myTx as $tx): ?>
                <tr>
                  <td>
                    <span class="fw-medium">
                      #<?= str_pad($tx['transaction_id'], 4, '0', STR_PAD_LEFT) ?>
                    </span>
                  </td>
                  <td><?= htmlspecialchars($tx['customer_name']) ?></td>
                  <td><?= htmlspecialchars($tx['appliance_name']) ?></td>
                  <td><?= statusBadge($tx['status']) ?></td>
                  <td class="text-muted"><?= date('M j, Y', strtotime($tx['date_submitted'])) ?></td>
                  <td>
                    <a href="/repairshop/modules/transactions/view.php?id=<?= $tx['transaction_id'] ?>"
                       class="btn btn-sm btn-outline-secondary">
                      <i class="bi bi-eye"></i> View
                    </a>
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