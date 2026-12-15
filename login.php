<?php
/**
 * Administrator Login & Initial Setup
 * Salary Processing System
 */
require_once __DIR__ . '/includes/functions.php';


if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$setupNotice = '';
$databaseReady = true;

// Check if any admin exists in the database. If not, enable bootstrap creation.
$needsInitialSetup = false;
try {
    $pdo = getDbConnection();
    $stmt = $pdo->query("SELECT COUNT(*) FROM `users` WHERE `role` = 'Admin'");
    $adminCount = (int)$stmt->fetchColumn();
    if ($adminCount === 0) {
        $needsInitialSetup = true;
    }
} catch (PDOException $e) {
    error_log('Administrator setup check failed: ' . $e->getMessage());
    $databaseReady = false;
    $setupNotice = 'Unable to load administrator setup. Check the database schema and try again.';
}

// Handle Login or Initial Admin Creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$databaseReady) {
    $error = $setupNotice;
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!verifyCsrfToken($csrfToken)) {
        $error = 'Invalid security token. Please try again.';
    } elseif ($action === 'create_initial_admin' && $needsInitialSetup) {
        // Initial Admin Setup Handler
        $username = trim($_POST['username'] ?? '');
        $fullName = trim($_POST['full_name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        if (empty($username) || empty($fullName) || empty($email) || empty($password)) {
            $error = 'All fields are required to create the administrator account.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please provide a valid email address.';
        } elseif (strlen($password) < 12) {
            $error = 'Password must be at least 12 characters long.';
        } elseif ($password !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            try {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("INSERT INTO `users` (`username`, `email`, `password_hash`, `full_name`, `role`, `is_active`) VALUES (?, ?, ?, ?, 'Admin', 1)");
                $stmt->execute([$username, $email, $hash, $fullName]);

                setFlash('success', 'Initial administrator created successfully. You may now log in.');
                header('Location: login.php');
                exit;
            } catch (PDOException $e) {
                error_log('Initial administrator creation failed: ' . $e->getMessage());
                $error = 'Could not create the administrator account. Please check the details and try again.';
            }
        }
    } else {
        // Standard Login Handler
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            $error = 'Please enter both username and password.';
        } else {
            try {
                $stmt = $pdo->prepare("SELECT `id`, `username`, `email`, `password_hash`, `full_name`, `role`, `is_active` FROM `users` WHERE `username` = ? OR `email` = ? LIMIT 1");
                $stmt->execute([$username, $username]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password_hash'])) {
                    if ((int)$user['is_active'] !== 1) {
                        $error = 'This account has been deactivated. Please contact system support.';
                    } else {
                        // Secure session regeneration
                        session_regenerate_id(true);
                        unset($_SESSION['csrf_token']);
                        $_SESSION['user_id']   = $user['id'];
                        $_SESSION['username']  = $user['username'];
                        $_SESSION['full_name'] = $user['full_name'];
                        $_SESSION['role']      = $user['role'];

                        setFlash('success', 'Welcome back, ' . $user['full_name'] . '!');
                        header('Location: dashboard.php');
                        exit;
                    }
                } else {
                    $error = 'Invalid username/email or password.';
                }
            } catch (PDOException $e) {
                $error = 'Authentication failed. Please verify your database connection.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Administrator Login | <?php echo APP_NAME; ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    body {
      background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
      padding: 20px;
    }
    .login-box {
      width: 100%;
      max-width: 440px;
      background: #ffffff;
      border-radius: var(--radius-lg);
      padding: 40px;
      box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3), 0 10px 10px -5px rgba(0, 0, 0, 0.2);
    }
    .login-header {
      text-align: center;
      margin-bottom: 28px;
    }
    .login-icon {
      font-size: 2.5rem;
      margin-bottom: 10px;
      display: inline-block;
    }
  </style>
</head>
<body>

<div class="login-box">
  <div class="login-header">
    <span class="login-icon">💼</span>
    <h2 style="font-size: 1.5rem; color: #0f172a; margin-bottom: 6px;">Salary Processing System</h2>
    <p style="color: #64748b; font-size: 0.9rem;">
      <?php echo $needsInitialSetup ? 'Initial Administrator Setup' : 'Authorized Personnel Sign In'; ?>
    </p>
  </div>

  <?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?php echo sanitize($error); ?></div>
  <?php endif; ?>
  <?php if (!empty($setupNotice) && empty($error)): ?>
    <div class="alert alert-danger"><?php echo sanitize($setupNotice); ?></div>
  <?php endif; ?>

  <?php renderFlashMessages(); ?>

  <?php if ($needsInitialSetup): ?>
    <!-- First-time Bootstrapping Form -->
    <div class="alert alert-info" style="font-size: 0.88rem;">
      No administrator account was found. Please create the root administrator credentials below.
    </div>
    <form method="POST" action="login.php">
      <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
      <input type="hidden" name="action" value="create_initial_admin">

      <div class="form-group">
        <label for="full_name">Full Name</label>
        <input type="text" id="full_name" name="full_name" class="form-control" placeholder="e.g. System Administrator" required>
      </div>

      <div class="form-group">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" class="form-control" placeholder="e.g. admin" required>
      </div>

      <div class="form-group">
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" class="form-control" placeholder="e.g. admin@school.ac.ke" required>
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" class="form-control" placeholder="At least 12 characters" minlength="12" required>
      </div>

      <div class="form-group">
        <label for="confirm_password">Confirm Password</label>
        <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
      </div>

      <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; padding: 12px;">
        Initialize Admin Account
      </button>
    </form>

  <?php else: ?>
    <!-- Normal Login Form -->
    <form method="POST" action="login.php">
      <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
      <input type="hidden" name="action" value="login">

      <div class="form-group">
        <label for="username">Username or Email</label>
        <input type="text" id="username" name="username" class="form-control" placeholder="admin or email" required autofocus>
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required>
      </div>

      <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; padding: 12px; margin-top: 10px;">
        Secure Log In
      </button>
    </form>

  <?php endif; ?>
</div>

</body>
</html>
