<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';

// Already logged in — redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: /index.php');
    exit;
}

$error   = '';
$timeout = isset($_GET['reason']) && $_GET['reason'] === 'timeout';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        $error = 'Please enter your email and password.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? AND status = "active" LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        // echo $user['user_id'];
        // echo $user['full_name'];
        // echo $user['password'];
        if ($user && password_verify($password, $user['password'])) {
            echo "Hello";
            // Regenerate session ID on login (security)
            session_regenerate_id(true);

            $_SESSION['user_id']   = $user['user_id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['last_activity'] = time();

            // Update last_login timestamp
            $pdo->prepare('UPDATE users SET last_login = NOW() WHERE user_id = ?')
                ->execute([$user['user_id']]);

            // Redirect based on role
            if ($user['role'] === 'admin') {
                header('Location: /modules/dashboard/admin.php');
            } else {
                header('Location: /modules/dashboard/employee.php');
            }
            exit;
        } else {
            $error = 'Invalid email or password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — RepairShop</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="/assets/css/main.css" rel="stylesheet">
  <style>
    body {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background-color: #f4f6f9;
    }
    .login-card {
      width: 100%;
      max-width: 420px;
      border: none;
      border-radius: 16px;
      box-shadow: 0 4px 24px rgba(0,0,0,0.08);
    }
    .login-logo {
      width: 56px;
      height: 56px;
      background: #4f46e5;
      border-radius: 14px;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 1rem;
    }
    .login-logo i {
      font-size: 28px;
      color: #fff;
    }
    .btn-primary {
      background-color: #4f46e5;
      border-color: #4f46e5;
    }
    .btn-primary:hover {
      background-color: #4338ca;
      border-color: #4338ca;
    }
    .form-control:focus {
      border-color: #4f46e5;
      box-shadow: 0 0 0 0.2rem rgba(79,70,229,.15);
    }
  </style>
</head>
<body>
  <div class="card login-card p-4">
    <div class="card-body">

      <!-- Logo and title -->
      <div class="text-center mb-4">
        <div class="login-logo">
          <i class="bi bi-tools"></i>
        </div>
        <h4 class="fw-semibold mb-1">RepairShop</h4>
        <p class="text-muted small mb-0">Electronics Repair Management System</p>
      </div>

      <!-- Session timeout notice -->
      <?php if ($timeout): ?>
        <div class="alert alert-warning d-flex align-items-center gap-2 py-2 small" role="alert">
          <i class="bi bi-clock"></i>
          Your session expired due to inactivity. Please log in again.
        </div>
      <?php endif; ?>

      <!-- Error notice -->
      <?php if ($error): ?>
        <div class="alert alert-danger d-flex align-items-center gap-2 py-2 small" role="alert">
          <i class="bi bi-exclamation-circle"></i>
          <?= htmlspecialchars($error) ?>
        </div>
      <?php endif; ?>

      <!-- Login form -->
      <form method="POST" action="" novalidate>
        <div class="mb-3">
          <label for="email" class="form-label fw-medium">Email address</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
            <input
              type="email"
              id="email"
              name="email"
              class="form-control"
              placeholder="you@repairshop.com"
              value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
              required
              autofocus
            >
          </div>
        </div>

        <div class="mb-4">
          <label for="password" class="form-label fw-medium">Password</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input
              type="password"
              id="password"
              name="password"
              class="form-control"
              placeholder="Enter your password"
              required
            >
            <button
              type="button"
              class="btn btn-outline-secondary"
              onclick="togglePassword()"
              tabindex="-1"
            >
              <i class="bi bi-eye" id="toggle-icon"></i>
            </button>
          </div>
        </div>

        <div class="d-grid">
          <button type="submit" class="btn btn-primary fw-medium">
            <i class="bi bi-box-arrow-in-right me-1"></i> Log In
          </button>
        </div>
      </form>

      <p class="text-center text-muted small mt-4 mb-0">
        Contact your administrator if you cannot log in.
      </p>

    </div>
  </div>

  <script>
    function togglePassword() {
      const input = document.getElementById('password');
      const icon  = document.getElementById('toggle-icon');
      if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('bi-eye', 'bi-eye-slash');
      } else {
        input.type = 'password';
        icon.classList.replace('bi-eye-slash', 'bi-eye');
      }
    }
  </script>
</body>
</html>