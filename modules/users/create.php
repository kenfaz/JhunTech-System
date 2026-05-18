<?php
require_once __DIR__ . '/../../includes/auth-guard.php';
require_once __DIR__ . '/../../includes/role-guard.php';
require_once __DIR__ . '/../../config/db.php';

$pageTitle  = 'Add Employee';
$activePage = 'users';

$errors = [];
$values = [
    'full_name' => '',
    'email'     => '',
    'role'      => 'employee',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = [
        'full_name' => trim($_POST['full_name'] ?? ''),
        'email'     => trim($_POST['email']     ?? ''),
        'role'      => trim($_POST['role']       ?? 'employee'),
    ];
    $password        = trim($_POST['password']         ?? '');
    $passwordConfirm = trim($_POST['password_confirm'] ?? '');

    // Validate
    if ($values['full_name'] === '') {
        $errors['full_name'] = 'Full name is required.';
    }

    if ($values['email'] === '') {
        $errors['email'] = 'Email address is required.';
    } elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
    } else {
        // Check if email already exists
        $check = $pdo->prepare('SELECT user_id FROM users WHERE email = ?');
        $check->execute([$values['email']]);
        if ($check->fetch()) {
            $errors['email'] = 'This email address is already registered.';
        }
    }

    if ($password === '') {
        $errors['password'] = 'Password is required.';
    } elseif (strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters.';
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $errors['password'] = 'Password must contain at least one uppercase letter.';
    } elseif (!preg_match('/[0-9]/', $password)) {
        $errors['password'] = 'Password must contain at least one number.';
    }

    if ($passwordConfirm === '') {
        $errors['password_confirm'] = 'Please confirm the password.';
    } elseif (!isset($errors['password']) && $password !== $passwordConfirm) {
        $errors['password_confirm'] = 'Passwords do not match.';
    }

    if (!in_array($values['role'], ['admin', 'employee'])) {
        $errors['role'] = 'Invalid role selected.';
    }

    if (empty($errors)) {
        $hashed = password_hash($password, PASSWORD_BCRYPT);

        $pdo->prepare('
            INSERT INTO users (full_name, email, password, role, status)
            VALUES (?, ?, ?, ?, "active")
        ')->execute([
            $values['full_name'],
            $values['email'],
            $hashed,
            $values['role'],
        ]);

        $_SESSION['success'] = 'Account for "' . $values['full_name'] . '" created successfully.';
        header('Location: /modules/users/index.php');
        exit;
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="main-content">
  <div class="topbar">
    <span class="topbar-title">Add Employee</span>
  </div>

  <div class="page-body">

    <!-- Breadcrumb -->
    <nav class="mb-3" style="font-size:13px">
      <a href="/modules/users/index.php" class="text-muted text-decoration-none">
        <i class="bi bi-people me-1"></i>Employees
      </a>
      <span class="text-muted mx-2">/</span>
      <span>Add Employee</span>
    </nav>

    <div class="row justify-content-center">
      <div class="col-lg-7">
        <div class="card">
          <div class="card-header">
            <i class="bi bi-person-plus me-2 text-primary"></i>New Employee Account
          </div>
          <div class="card-body p-4">
            <form method="POST" novalidate>

              <!-- Section: Account info -->
              <p class="fw-semibold text-muted small text-uppercase mb-2" style="letter-spacing:.05em">
                Account Information
              </p>

              <!-- Full name -->
              <div class="mb-3">
                <label class="form-label">Full Name <span class="text-danger">*</span></label>
                <input
                  type="text"
                  name="full_name"
                  class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>"
                  placeholder="e.g. Juan dela Cruz"
                  value="<?= htmlspecialchars($values['full_name']) ?>"
                  required
                  autofocus
                >
                <?php if (isset($errors['full_name'])): ?>
                  <div class="invalid-feedback"><?= $errors['full_name'] ?></div>
                <?php endif; ?>
              </div>

              <!-- Email -->
              <div class="mb-3">
                <label class="form-label">Email Address <span class="text-danger">*</span></label>
                <div class="input-group">
                  <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                  <input
                    type="email"
                    name="email"
                    class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                    placeholder="employee@repairshop.com"
                    value="<?= htmlspecialchars($values['email']) ?>"
                    required
                  >
                  <?php if (isset($errors['email'])): ?>
                    <div class="invalid-feedback"><?= $errors['email'] ?></div>
                  <?php endif; ?>
                </div>
              </div>

              <!-- Role -->
              <div class="mb-4">
                <label class="form-label">Role <span class="text-danger">*</span></label>
                <select
                  name="role"
                  class="form-select <?= isset($errors['role']) ? 'is-invalid' : '' ?>"
                  required
                >
                  <option value="employee" <?= $values['role'] === 'employee' ? 'selected' : '' ?>>
                    Employee — can submit transactions and deduct inventory
                  </option>
                  <option value="admin" <?= $values['role'] === 'admin' ? 'selected' : '' ?>>
                    Admin — full system access
                  </option>
                </select>
                <?php if (isset($errors['role'])): ?>
                  <div class="invalid-feedback"><?= $errors['role'] ?></div>
                <?php endif; ?>
              </div>

              <hr class="my-4">

              <!-- Section: Password -->
              <p class="fw-semibold text-muted small text-uppercase mb-2" style="letter-spacing:.05em">
                Set Password
              </p>

              <!-- Password -->
              <div class="mb-3">
                <label class="form-label">Password <span class="text-danger">*</span></label>
                <div class="input-group">
                  <span class="input-group-text"><i class="bi bi-lock"></i></span>
                  <input
                    type="password"
                    name="password"
                    id="password"
                    class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                    placeholder="Minimum 8 characters"
                    required
                  >
                  <button type="button" class="btn btn-outline-secondary" onclick="togglePass('password','icon-pass')" tabindex="-1">
                    <i class="bi bi-eye" id="icon-pass"></i>
                  </button>
                  <?php if (isset($errors['password'])): ?>
                    <div class="invalid-feedback"><?= $errors['password'] ?></div>
                  <?php endif; ?>
                </div>
                <div class="form-text">
                  Must be at least 8 characters with one uppercase letter and one number.
                </div>
              </div>

              <!-- Confirm password -->
              <div class="mb-4">
                <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
                <div class="input-group">
                  <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                  <input
                    type="password"
                    name="password_confirm"
                    id="password_confirm"
                    class="form-control <?= isset($errors['password_confirm']) ? 'is-invalid' : '' ?>"
                    placeholder="Re-enter password"
                    required
                  >
                  <button type="button" class="btn btn-outline-secondary" onclick="togglePass('password_confirm','icon-confirm')" tabindex="-1">
                    <i class="bi bi-eye" id="icon-confirm"></i>
                  </button>
                  <?php if (isset($errors['password_confirm'])): ?>
                    <div class="invalid-feedback"><?= $errors['password_confirm'] ?></div>
                  <?php endif; ?>
                </div>
              </div>

              <!-- Password strength indicator -->
              <div class="mb-4" id="strength-wrapper" style="display:none">
                <div class="d-flex justify-content-between mb-1">
                  <small class="text-muted">Password strength</small>
                  <small id="strength-label" class="fw-medium"></small>
                </div>
                <div class="progress" style="height:5px;border-radius:4px">
                  <div id="strength-bar" class="progress-bar" style="width:0%;transition:width .3s"></div>
                </div>
              </div>

              <!-- Actions -->
              <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary px-4">
                  <i class="bi bi-person-plus me-1"></i> Create Account
                </button>
                <a href="/modules/users/index.php" class="btn btn-outline-secondary px-4">
                  Cancel
                </a>
              </div>

            </form>
          </div>
        </div>

        <!-- Info card -->
        <div class="alert alert-secondary d-flex gap-2 mt-3" style="font-size:13px">
          <i class="bi bi-info-circle-fill text-primary mt-1 flex-shrink-0"></i>
          <div>
            The employee will use their email and the password you set here to log in.
            Make sure to share the credentials with them securely.
            They can be deactivated at any time from the employee list.
          </div>
        </div>

      </div>
    </div>

  </div>
</div>

<script>
// Toggle password visibility
function togglePass(inputId, iconId) {
  const input = document.getElementById(inputId);
  const icon  = document.getElementById(iconId);
  if (input.type === 'password') {
    input.type = 'text';
    icon.classList.replace('bi-eye', 'bi-eye-slash');
  } else {
    input.type = 'password';
    icon.classList.replace('bi-eye-slash', 'bi-eye');
  }
}

// Password strength meter
const pwInput       = document.getElementById('password');
const strengthBar   = document.getElementById('strength-bar');
const strengthLabel = document.getElementById('strength-label');
const strengthWrap  = document.getElementById('strength-wrapper');

pwInput.addEventListener('input', () => {
  const val = pwInput.value;
  strengthWrap.style.display = val.length ? 'block' : 'none';

  let score = 0;
  if (val.length >= 8)           score++;
  if (/[A-Z]/.test(val))        score++;
  if (/[0-9]/.test(val))        score++;
  if (/[^A-Za-z0-9]/.test(val)) score++;

  const levels = [
    { pct: '25%', color: '#ef4444', label: 'Weak'      },
    { pct: '50%', color: '#f59e0b', label: 'Fair'      },
    { pct: '75%', color: '#3b82f6', label: 'Good'      },
    { pct:'100%', color: '#10b981', label: 'Strong'    },
  ];

  const level = levels[score - 1] || levels[0];
  strengthBar.style.width           = level.pct;
  strengthBar.style.backgroundColor = level.color;
  strengthLabel.textContent         = level.label;
  strengthLabel.style.color         = level.color;
});

// Live confirm-password match check
const confirmInput = document.getElementById('password_confirm');
confirmInput.addEventListener('input', () => {
  if (confirmInput.value && confirmInput.value !== pwInput.value) {
    confirmInput.classList.add('is-invalid');
  } else {
    confirmInput.classList.remove('is-invalid');
  }
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>