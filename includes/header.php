<?php
/**
 * Shared Header Template
 * Salary Processing System
 */
if (!defined('APP_NAME')) {
    require_once __DIR__ . '/functions.php';
}

$user = getLoggedInUser();
$currentPage = basename($_SERVER['PHP_SELF']);
$currentDir = basename(dirname($_SERVER['PHP_SELF']));

// Determine active navigation item
function isActiveNav(string $page, string $dir = ''): string {
    global $currentPage, $currentDir;
    if ($dir !== '' && $currentDir === $dir) return 'active';
    if ($dir === '' && $currentPage === $page) return 'active';
    return '';
}

$scriptDirectory = str_replace('\\', '/', dirname(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/')));
if (in_array($currentDir, ['employees', 'departments', 'payroll', 'reports'], true)) {
    $scriptDirectory = str_replace('\\', '/', dirname($scriptDirectory));
}
$rootPath = rtrim($scriptDirectory, '/') . '/';
if ($rootPath === '/') {
    $rootPath = '/';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo isset($pageTitle) ? sanitize($pageTitle) . ' | ' : ''; ?><?php echo APP_NAME; ?></title>
  <link rel="stylesheet" href="<?php echo $rootPath; ?>assets/css/style.css">
</head>
<body>

<div class="app-wrapper">
  <!-- Sidebar Navigation -->
  <aside class="sidebar">
    <div class="sidebar-header">
      <a href="<?php echo $rootPath; ?>dashboard.php" class="sidebar-brand">
        <span>💼</span> <?php echo APP_NAME; ?>
      </a>
    </div>

    <ul class="sidebar-nav">
      <li class="nav-item">
        <a href="<?php echo $rootPath; ?>dashboard.php" class="nav-link <?php echo isActiveNav('dashboard.php'); ?>">
          <span>📊</span> Dashboard
        </a>
      </li>

      <li class="nav-item">
        <a href="<?php echo $rootPath; ?>employees/index.php" class="nav-link <?php echo isActiveNav('', 'employees'); ?>">
          <span>👥</span> Employees
        </a>
      </li>

      <li class="nav-item">
        <a href="<?php echo $rootPath; ?>departments/index.php" class="nav-link <?php echo isActiveNav('', 'departments'); ?>">
          <span>🏢</span> Departments
        </a>
      </li>

      <li class="nav-item">
        <a href="<?php echo $rootPath; ?>payroll/index.php" class="nav-link <?php echo isActiveNav('', 'payroll'); ?>">
          <span>💵</span> Process Salary
        </a>
      </li>

      <li class="nav-item">
        <a href="<?php echo $rootPath; ?>reports/index.php" class="nav-link <?php echo isActiveNav('', 'reports'); ?>">
          <span>📑</span> Reports & Export
        </a>
      </li>

      <li class="nav-item" style="margin-top: 30px;">
        <form method="POST" action="<?php echo $rootPath; ?>logout.php">
          <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
          <button type="submit" class="nav-link" style="width: 100%; border: 0; background: transparent; text-align: left; cursor: pointer;" data-confirm="Are you sure you want to log out?">
            <span>🚪</span> Sign Out
          </button>
        </form>
      </li>
    </ul>

    <div class="sidebar-footer">
      <p>Signed in as:<br><strong><?php echo sanitize($user['full_name'] ?? 'Administrator'); ?></strong></p>
      <span class="user-badge" style="margin-top: 5px; display: inline-block;"><?php echo sanitize($user['role'] ?? 'Admin'); ?></span>
    </div>
  </aside>

  <!-- Main Content Wrapper -->
  <div class="main-wrapper">
    <!-- Top Bar -->
    <header class="topbar">
      <button class="topbar-toggle" id="sidebarToggle" aria-label="Toggle navigation">☰</button>
      <div>
        <h3 style="font-size: 1.1rem; color: #1e293b; margin: 0;">Payroll Administration Portal</h3>
      </div>
      <div class="user-profile">
        <span style="font-size: 0.9rem; color: #64748b;">Today: <?php echo date('D, d M Y'); ?></span>
        <form method="POST" action="<?php echo $rootPath; ?>logout.php" style="display: inline;">
          <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
          <button type="submit" class="btn btn-outline btn-sm" style="margin-left: 10px;" data-confirm="Are you sure you want to log out?">Logout</button>
        </form>
      </div>
    </header>

    <!-- Page Content Area -->
    <main class="content-area">
      <?php renderFlashMessages(); ?>
