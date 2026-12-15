<?php
/**
 * Shared Header Template
 * Salary Processing System
 */
if (!defined('APP_NAME')) {
    require_once __DIR__ . '/functions.php';
}

$user = getLoggedInUser();
$userName = $user['full_name'] ?? 'Administrator';
$userInitial = strtoupper(substr(trim($userName), 0, 1));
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
        <svg class="brand-mark" aria-hidden="true"><use href="<?php echo $rootPath; ?>assets/img/icons.svg#brand"></use></svg>
        <span class="brand-copy"><strong><?php echo APP_NAME; ?></strong><small>PAYROLL MANAGEMENT</small></span>
      </a>
    </div>

    <nav aria-label="Main navigation">
    <ul class="sidebar-nav" id="primaryNav">
      <li class="nav-item">
        <a href="<?php echo $rootPath; ?>dashboard.php" class="nav-link <?php echo isActiveNav('dashboard.php'); ?>">
          <svg class="icon" aria-hidden="true"><use href="<?php echo $rootPath; ?>assets/img/icons.svg#dashboard"></use></svg>
          <span>Dashboard</span>
        </a>
      </li>

      <li class="nav-item">
        <a href="<?php echo $rootPath; ?>employees/index.php" class="nav-link <?php echo isActiveNav('', 'employees'); ?>">
          <svg class="icon" aria-hidden="true"><use href="<?php echo $rootPath; ?>assets/img/icons.svg#users"></use></svg>
          <span>Employees</span>
        </a>
      </li>

      <li class="nav-item">
        <a href="<?php echo $rootPath; ?>departments/index.php" class="nav-link <?php echo isActiveNav('', 'departments'); ?>">
          <svg class="icon" aria-hidden="true"><use href="<?php echo $rootPath; ?>assets/img/icons.svg#building"></use></svg>
          <span>Departments</span>
        </a>
      </li>

      <li class="nav-item">
        <a href="<?php echo $rootPath; ?>payroll/index.php" class="nav-link <?php echo isActiveNav('', 'payroll'); ?>">
          <svg class="icon" aria-hidden="true"><use href="<?php echo $rootPath; ?>assets/img/icons.svg#wallet"></use></svg>
          <span>Payroll</span>
        </a>
      </li>

      <li class="nav-item">
        <a href="<?php echo $rootPath; ?>reports/index.php" class="nav-link <?php echo isActiveNav('', 'reports'); ?>">
          <svg class="icon" aria-hidden="true"><use href="<?php echo $rootPath; ?>assets/img/icons.svg#chart"></use></svg>
          <span>Reports &amp; Export</span>
        </a>
      </li>

      <li class="nav-item" style="margin-top: 30px;">
        <form method="POST" action="<?php echo $rootPath; ?>logout.php">
          <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
          <button type="submit" class="nav-link nav-logout" data-confirm="Are you sure you want to log out?">
            <svg class="icon" aria-hidden="true"><use href="<?php echo $rootPath; ?>assets/img/icons.svg#logout"></use></svg>
            <span>Sign Out</span>
          </button>
        </form>
      </li>
    </ul>
    </nav>

    <div class="sidebar-footer">
      <span class="user-avatar user-avatar-sidebar"><?php echo sanitize($userInitial); ?></span>
      <span class="sidebar-user-copy"><small>Signed in as</small><strong><?php echo sanitize($userName); ?></strong><span><?php echo sanitize($user['role'] ?? 'Admin'); ?></span></span>
    </div>
  </aside>

  <button class="sidebar-overlay" id="sidebarOverlay" type="button" aria-label="Close navigation"></button>

  <!-- Main Content Wrapper -->
  <div class="main-wrapper">
    <!-- Top Bar -->
    <header class="topbar">
      <div class="topbar-title">
        <button class="topbar-toggle" id="sidebarToggle" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="primaryNav">
          <svg class="icon" aria-hidden="true"><use href="<?php echo $rootPath; ?>assets/img/icons.svg#menu"></use></svg>
        </button>
        <div>
          <span class="topbar-eyebrow">WORKSPACE</span>
          <h3>Payroll administration</h3>
        </div>
      </div>
      <div class="user-profile">
        <span class="topbar-date">
          <svg class="icon icon-small" aria-hidden="true"><use href="<?php echo $rootPath; ?>assets/img/icons.svg#calendar"></use></svg>
          <time datetime="<?php echo date('Y-m-d'); ?>"><?php echo date('D, d M Y'); ?></time>
        </span>
        <span class="profile-divider" aria-hidden="true"></span>
        <span class="user-avatar"><?php echo sanitize($userInitial); ?></span>
        <form method="POST" action="<?php echo $rootPath; ?>logout.php" class="logout-form">
          <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
          <button type="submit" class="btn btn-outline btn-sm" data-confirm="Are you sure you want to log out?">Logout</button>
        </form>
      </div>
    </header>

    <!-- Page Content Area -->
    <main class="content-area">
      <?php renderFlashMessages(); ?>
