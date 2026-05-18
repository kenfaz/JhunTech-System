<?php
require_once __DIR__ . '/../../includes/auth-guard.php';
require_once __DIR__ . '/../../config/db.php';

$pageTitle  = 'Transactions';
$activePage = 'transactions';
$role       = $_SESSION['user_role'];

// ── Filters ────────────────────────────────────────────────
$statusFilter = $_GET['status'] ?? '';
$search       = trim($_GET['q'] ?? '');

$where  = [];
$params = [];

if ($statusFilter !== '') {
    $where[]  = 't.status = ?';
    $params[] = $statusFilter;
}
if ($search !== '') {
    $where[]  = '(c.full_name LIKE ? OR t.appliance_name LIKE ? OR c.mobile_number LIKE ?)';
    $like     = '%' . $search . '%';
    $params   = array_merge($params, [$like, $like, $like]);
}

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare("
    SELECT t.transaction_id, t.appliance_name, t.status,
           t.date_submitted, t.date_completed, t.amount,
           c.full_name  AS customer_name,
           c.mobile_number,
           u.full_name  AS technician_name
    FROM transactions t
    JOIN customers c ON t.customer_id      = c.customer_id
    JOIN users     u ON t.assigned_user_id = u.user_id
    $whereSQL
    ORDER BY t.date_submitted DESC
");
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Flash messages
$success = $_SESSION['success'] ?? '';
$error   = $_SESSION['error']   ?? '';
unset($_SESSION['success'], $_SESSION['error']);

$statuses = ['Received','Diagnosed','In Repair','For Pickup','Completed','Cancelled'];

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

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="main-content">
  <div class="topbar">
    <span class="topbar-title">Transactions</span>
  </div>

  <div class="page-body">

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

    <!-- Page header -->
    <div class="page-header">
      <div>
        <h5>Repair Transactions</h5>
        <p class="text-muted small mb-0"><?= count($transactions) ?> record<?= count($transactions) !== 1 ? 's' : '' ?> found</p>
      </div>
      <a href="/modules/transactions/create.php" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> New Transaction
      </a>
    </div>

    <!-- Search + filter bar -->
    <div class="card mb-3">
      <div class="card-body py-2 px-3">
        <form method="GET" class="d-flex gap-2 align-items-center flex-wrap">
          <i class="bi bi-search text-muted"></i>
          <input
            type="text" name="q"
            class="form-control border-0 shadow-none ps-0"
            placeholder="Search customer, appliance, or mobile…"
            value="<?= htmlspecialchars($search) ?>"
            style="font-size:13.5px;min-width:200px;flex:1"
          >
          <select name="status" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
            <option value="">All Statuses</option>
            <?php foreach ($statuses as $s): ?>
              <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= $s ?></option>
            <?php endforeach; ?>
          </select>
          <button class="btn btn-sm btn-primary">Search</button>
          <?php if ($search || $statusFilter): ?>
            <a href="/modules/transactions/index.php" class="btn btn-sm btn-outline-secondary">Clear</a>
          <?php endif; ?>
        </form>
      </div>
    </div>

    <!-- Transactions table -->
    <div class="card">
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
              <th>Amount</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($transactions)): ?>
              <tr>
                <td colspan="8" class="text-center text-muted py-5">
                  <i class="bi bi-clipboard2 fs-3 d-block mb-2"></i>
                  No transactions found.
                  <br>
                  <a href="/modules/transactions/create.php" class="btn btn-sm btn-primary mt-2">
                    Create First Transaction
                  </a>
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($transactions as $tx): ?>
                <tr>
                  <td>
                    <span class="fw-medium text-primary">
                      #<?= str_pad($tx['transaction_id'], 4, '0', STR_PAD_LEFT) ?>
                    </span>
                  </td>
                  <td>
                    <div class="fw-medium"><?= htmlspecialchars($tx['customer_name']) ?></div>
                    <div class="text-muted" style="font-size:12px"><?= htmlspecialchars($tx['mobile_number']) ?></div>
                  </td>
                  <td><?= htmlspecialchars($tx['appliance_name']) ?></td>
                  <td><?= htmlspecialchars($tx['technician_name']) ?></td>
                  <td><?= statusBadge($tx['status']) ?></td>
                  <td class="text-muted" style="font-size:12.5px">
                    <?= date('M j, Y', strtotime($tx['date_submitted'])) ?>
                  </td>
                  <td>
                    <?= $tx['amount'] !== null
                        ? '₱' . number_format($tx['amount'], 2)
                        : '<span class="text-muted">—</span>' ?>
                  </td>
                  <td>
                    <a href="/modules/transactions/view.php?id=<?= $tx['transaction_id'] ?>"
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

  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>