<?php
// $activePage must be set by the including page e.g. 'inventory', 'transactions'
$activePage = $activePage ?? '';
$role       = $_SESSION['user_role'] ?? 'employee';
$userName   = $_SESSION['user_name'] ?? 'User';

// Avatar initials from name
$initials = implode('', array_map(fn($w) => strtoupper($w[0]), explode(' ', $userName)));
$initials = substr($initials, 0, 2);

$dashLink = $role === 'admin'
  ? '/repairshop/modules/dashboard/admin.php'
  : '/repairshop/modules/dashboard/employee.php';
?>
<aside class="sidebar">

  <!-- Brand -->
  <a href="<?= $dashLink ?>" class="sidebar-brand">
    <div class="sidebar-brand-icon">
      <i class="bi bi-tools"></i>
    </div>
    <div>
      <div class="sidebar-brand-name">RepairShop</div>
      <div class="sidebar-brand-sub">Management System</div>
    </div>
  </a>

  <!-- Main navigation -->
  <div class="sidebar-section">Main</div>
  <ul class="sidebar-nav">
    <li>
      <a href="<?= $dashLink ?>" class="<?= $activePage === 'dashboard' ? 'active' : '' ?>">
        <i class="bi bi-speedometer2"></i> Dashboard
      </a>
    </li>
    <li>
      <a href="/repairshop/modules/inventory/index.php" class="<?= $activePage === 'inventory' ? 'active' : '' ?>">
        <i class="bi bi-box-seam"></i> Inventory
      </a>
    </li>
    <li>
      <a href="/repairshop/modules/transactions/index.php" class="<?= $activePage === 'transactions' ? 'active' : '' ?>">
        <i class="bi bi-clipboard2-pulse"></i> Transactions
      </a>
    </li>
  </ul>

  <!-- Admin-only navigation -->
  <?php if ($role === 'admin'): ?>
    <div class="sidebar-section">Admin</div>
    <ul class="sidebar-nav">
      <li>
        <a href="/repairshop/modules/users/index.php" class="<?= $activePage === 'users' ? 'active' : '' ?>">
          <i class="bi bi-people"></i> Employees
        </a>
      </li>
    </ul>
  <?php endif; ?>

  <!-- Sidebar footer — user info + logout -->
  <div class="sidebar-footer">
    <div class="sidebar-user">
      <div class="sidebar-user-avatar"><?= htmlspecialchars($initials) ?></div>
      <div style="overflow:hidden">
        <div class="sidebar-user-name"><?= htmlspecialchars($userName) ?></div>
        <div class="sidebar-user-role"><?= htmlspecialchars($role) ?></div>
      </div>
    </div>
    <ul class="sidebar-nav" style="margin-top:4px">
      <li>
        <a href="/repairshop/auth/logout.php" style="color:#fca5a5">
          <i class="bi bi-box-arrow-left"></i> Log Out
        </a>
      </li>
    </ul>
  </div>

</aside>