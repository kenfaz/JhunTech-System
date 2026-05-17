<?php
require_once __DIR__ . '/../../includes/auth-guard.php';
require_once __DIR__ . '/../../includes/role-guard.php';
require_once __DIR__ . '/../../config/db.php';

$pageTitle  = 'Employees';
$activePage = 'users';

// Fetch all users except current admin
$users = $pdo->prepare("
    SELECT u.user_id, u.full_name, u.email, u.role, u.status,
           u.created_at, u.last_login,
           COUNT(t.transaction_id) AS open_transactions
    FROM users u
    LEFT JOIN transactions t
      ON t.assigned_user_id = u.user_id
     AND t.status NOT IN ('Completed','Cancelled')
    WHERE u.user_id != ?
    GROUP BY u.user_id
    ORDER BY u.full_name ASC
");
$users->execute([$_SESSION['user_id']]);
$users = $users->fetchAll();

// Handle deactivate / reactivate POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $targetId = (int)($_POST['user_id']  ?? 0);
    $action   = trim($_POST['action']    ?? '');

    if ($targetId && in_array($action, ['deactivate','activate'])) {

        if ($action === 'deactivate') {
            // Check open transactions
            $check = $pdo->prepare("
                SELECT COUNT(*) FROM transactions
                WHERE assigned_user_id = ?
                  AND status NOT IN ('Completed','Cancelled')
            ");
            $check->execute([$targetId]);
            $open = $check->fetchColumn();

            if ($open > 0) {
                $_SESSION['error'] = 'This employee has ' . $open . ' open transaction(s). Reassign them before deactivating.';
            } else {
                $pdo->prepare("UPDATE users SET status = 'inactive' WHERE user_id = ?")
                    ->execute([$targetId]);
                $_SESSION['success'] = 'Employee account deactivated.';
            }
        } else {
            $pdo->prepare("UPDATE users SET status = 'active' WHERE user_id = ?")
                ->execute([$targetId]);
            $_SESSION['success'] = 'Employee account reactivated.';
        }
    }

    header('Location: /repairshop/modules/users/index.php');
    exit;
}

$success = $_SESSION['success'] ?? '';
$error   = $_SESSION['error']   ?? '';
unset($_SESSION['success'], $_SESSION['error']);

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="main-content">
  <div class="topbar">
    <span class="topbar-title">Employees</span>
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
        <h5>Employee Accounts</h5>
        <p class="text-muted small mb-0"><?= count($users) ?> account<?= count($users) !== 1 ? 's' : '' ?></p>
      </div>
      <a href="/repairshop/modules/users/create.php" class="btn btn-primary">
        <i class="bi bi-person-plus me-1"></i> Add Employee
      </a>
    </div>

    <div class="card">
      <div class="table-responsive">
        <table class="table mb-0">
          <thead>
            <tr>
              <th>Name</th>
              <th>Email</th>
              <th>Role</th>
              <th>Open Jobs</th>
              <th>Last Login</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($users)): ?>
              <tr>
                <td colspan="7" class="text-center text-muted py-5">
                  <i class="bi bi-people fs-3 d-block mb-2"></i>
                  No employee accounts yet.
                  <br>
                  <a href="/repairshop/modules/users/create.php" class="btn btn-sm btn-primary mt-2">
                    Add First Employee
                  </a>
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($users as $user): ?>
                <?php
                  // Avatar initials
                  $initials = implode('', array_map(
                    fn($w) => strtoupper($w[0]),
                    explode(' ', $user['full_name'])
                  ));
                  $initials = substr($initials, 0, 2);
                ?>
                <tr class="<?= $user['status'] === 'inactive' ? 'table-light' : '' ?>">
                  <td>
                    <div class="d-flex align-items-center gap-2">
                      <div style="
                        width:32px;height:32px;border-radius:50%;
                        background:<?= $user['status'] === 'inactive' ? '#e5e7eb' : '#eef2ff' ?>;
                        color:<?= $user['status'] === 'inactive' ? '#9ca3af' : '#4f46e5' ?>;
                        display:flex;align-items:center;justify-content:center;
                        font-size:12px;font-weight:600;flex-shrink:0
                      ">
                        <?= htmlspecialchars($initials) ?>
                      </div>
                      <span class="fw-medium <?= $user['status'] === 'inactive' ? 'text-muted' : '' ?>">
                        <?= htmlspecialchars($user['full_name']) ?>
                      </span>
                    </div>
                  </td>
                  <td class="text-muted"><?= htmlspecialchars($user['email']) ?></td>
                  <td>
                    <span class="badge <?= $user['role'] === 'admin' ? 'bg-primary' : 'bg-secondary' ?> rounded-pill">
                      <?= ucfirst($user['role']) ?>
                    </span>
                  </td>
                  <td>
                    <?php if ($user['open_transactions'] > 0): ?>
                      <span class="badge bg-warning text-dark rounded-pill">
                        <?= $user['open_transactions'] ?> open
                      </span>
                    <?php else: ?>
                      <span class="text-muted">—</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-muted" style="font-size:12.5px">
                    <?= $user['last_login']
                        ? date('M j, Y g:i A', strtotime($user['last_login']))
                        : 'Never' ?>
                  </td>
                  <td>
                    <?php if ($user['status'] === 'active'): ?>
                      <span class="badge-status badge-completed">
                        <i class="bi bi-circle-fill" style="font-size:8px"></i> Active
                      </span>
                    <?php else: ?>
                      <span class="badge-status badge-cancelled">
                        <i class="bi bi-circle-fill" style="font-size:8px"></i> Inactive
                      </span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <form method="POST" class="d-inline"
                          onsubmit="return confirm('<?= $user['status'] === 'active'
                            ? 'Deactivate this account? They will not be able to log in.'
                            : 'Reactivate this account?' ?>')">
                      <input type="hidden" name="user_id" value="<?= $user['user_id'] ?>">
                      <input type="hidden" name="action"
                             value="<?= $user['status'] === 'active' ? 'deactivate' : 'activate' ?>">
                      <button type="submit"
                              class="btn btn-sm <?= $user['status'] === 'active'
                                ? 'btn-outline-danger'
                                : 'btn-outline-success' ?>">
                        <i class="bi <?= $user['status'] === 'active' ? 'bi-person-dash' : 'bi-person-check' ?>"></i>
                        <?= $user['status'] === 'active' ? 'Deactivate' : 'Reactivate' ?>
                      </button>
                    </form>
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