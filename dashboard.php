<?php
/**
 * Admin Dashboard
 * Salary Processing System
 */
require_once __DIR__ . '/includes/functions.php';
requireAuthRoot();

$pageTitle = 'Dashboard';
$pdo = getDbConnection();

// Selected Pay Period (defaults to current month: YYYY-MM)
$selectedPeriod = $_GET['period'] ?? date('Y-m');

// 1. Employee Statistics
$totalEmployeesStmt = $pdo->query("SELECT COUNT(*) FROM `employees`");
$totalEmployees = (int)$totalEmployeesStmt->fetchColumn();

$activeEmployeesStmt = $pdo->query("SELECT COUNT(*) FROM `employees` WHERE `employment_status` = 'Active'");
$activeEmployees = (int)$activeEmployeesStmt->fetchColumn();

// 2. Financial Metrics for Selected Period
$metricsStmt = $pdo->prepare("
    SELECT 
        COUNT(*) AS total_records,
        COALESCE(SUM(basic_salary), 0) AS total_basic,
        COALESCE(SUM(allowances), 0) AS total_allowances,
        COALESCE(SUM(bonuses), 0) AS total_bonuses,
        COALESCE(SUM(gross_salary), 0) AS total_gross,
        COALESCE(SUM(deductions), 0) AS total_deductions,
        COALESCE(SUM(net_salary), 0) AS total_net
    FROM `payroll`
    WHERE `pay_period` = ?
");
$metricsStmt->execute([$selectedPeriod]);
$periodMetrics = $metricsStmt->fetch();

// 3. Recent Payroll Records
$recentPayrollStmt = $pdo->query("
    SELECT 
        p.id,
        p.pay_period,
        p.gross_salary,
        p.deductions,
        p.net_salary,
        p.payment_status,
        p.created_at,
        COALESCE(p.employee_no_snapshot, e.employee_no) AS employee_no_display,
        COALESCE(p.employee_name_snapshot, CONCAT(e.first_name, ' ', e.last_name)) AS employee_name_display,
        COALESCE(p.department_name_snapshot, d.name) AS department_name_display
    FROM `payroll` p
    JOIN `employees` e ON p.employee_id = e.id
    JOIN `departments` d ON e.department_id = d.id
    ORDER BY p.id DESC
    LIMIT 6
");
$recentPayrolls = $recentPayrollStmt->fetchAll();

// Available Periods for Dropdown
$periodsStmt = $pdo->query("SELECT DISTINCT `pay_period` FROM `payroll` ORDER BY `pay_period` DESC");
$availablePeriods = $periodsStmt->fetchAll(PDO::FETCH_COLUMN);
if (!in_array($selectedPeriod, $availablePeriods)) {
    array_unshift($availablePeriods, $selectedPeriod);
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Executive Dashboard</h1>
    <p class="page-subtitle">Overview of workforce headcount, current payroll metrics, and recent disbursements.</p>
  </div>

  <!-- Period Filter -->
  <form method="GET" action="dashboard.php" class="filter-bar" style="margin-bottom: 0; padding: 10px 16px;">
    <label for="period" style="font-weight: 600; font-size: 0.88rem;">Payroll Month:</label>
    <input type="month" id="period" name="period" value="<?php echo sanitize($selectedPeriod); ?>" class="form-control" style="width: auto; padding: 6px 12px;">
    <button type="submit" class="btn btn-outline btn-sm">Filter Month</button>
  </form>
</div>

<!-- Metrics Cards Grid -->
<div class="metrics-grid">
  <div class="metric-card">
    <div class="metric-icon icon-blue"><svg class="icon" aria-hidden="true"><use href="assets/img/icons.svg#users"></use></svg></div>
    <div class="metric-info">
      <h4>Total Staff</h4>
      <div class="value"><?php echo $totalEmployees; ?></div>
      <span style="font-size: 0.8rem; color: #10b981;"><?php echo $activeEmployees; ?> Active Personnel</span>
    </div>
  </div>

  <div class="metric-card">
    <div class="metric-icon icon-green"><svg class="icon" aria-hidden="true"><use href="assets/img/icons.svg#banknote"></use></svg></div>
    <div class="metric-info">
      <h4>Gross Payroll (<?php echo sanitize($selectedPeriod); ?>)</h4>
      <div class="value" style="font-size: 1.35rem;"><?php echo formatCurrency($periodMetrics['total_gross']); ?></div>
      <span style="font-size: 0.8rem; color: #64748b;"><?php echo $periodMetrics['total_records']; ?> Processed Slips</span>
    </div>
  </div>

  <div class="metric-card">
    <div class="metric-icon icon-yellow"><svg class="icon" aria-hidden="true"><use href="assets/img/icons.svg#chart"></use></svg></div>
    <div class="metric-info">
      <h4>Total Deductions</h4>
      <div class="value" style="font-size: 1.35rem; color: #b45309;"><?php echo formatCurrency($periodMetrics['total_deductions']); ?></div>
      <span style="font-size: 0.8rem; color: #64748b;">Statutory & Voluntary</span>
    </div>
  </div>

  <div class="metric-card">
    <div class="metric-icon icon-purple"><svg class="icon" aria-hidden="true"><use href="assets/img/icons.svg#wallet"></use></svg></div>
    <div class="metric-info">
      <h4>Net Disbursement</h4>
      <div class="value" style="font-size: 1.35rem; color: #6d28d9;"><?php echo formatCurrency($periodMetrics['total_net']); ?></div>
      <span style="font-size: 0.8rem; color: #64748b;">Actual Net Payable</span>
    </div>
  </div>
</div>

<!-- Quick Action Shortcuts -->
<div class="card" style="margin-bottom: 24px;">
  <div class="card-body" style="padding: 18px 24px; display: flex; gap: 14px; flex-wrap: wrap; align-items: center;">
    <span style="font-weight: 600; color: #334155;">Quick Actions:</span>
    <a href="employees/add.php" class="btn btn-outline btn-sm"><svg class="icon icon-small" aria-hidden="true"><use href="assets/img/icons.svg#user-plus"></use></svg>Add Employee</a>
    <a href="payroll/create.php" class="btn btn-primary btn-sm"><svg class="icon icon-small" aria-hidden="true"><use href="assets/img/icons.svg#wallet"></use></svg>Process Payroll</a>
    <a href="departments/index.php" class="btn btn-outline btn-sm"><svg class="icon icon-small" aria-hidden="true"><use href="assets/img/icons.svg#building"></use></svg>Departments</a>
    <a href="reports/index.php" class="btn btn-outline btn-sm"><svg class="icon icon-small" aria-hidden="true"><use href="assets/img/icons.svg#chart"></use></svg>Payroll Report</a>
  </div>
</div>

<!-- Recent Payroll Entries Table -->
<div class="card">
  <div class="card-header">
    <h3 class="card-title">Recent Payroll Records</h3>
    <a href="payroll/index.php" class="btn btn-outline btn-sm">View All Payrolls &rarr;</a>
  </div>

  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr>
          <th>Pay Period</th>
          <th>Employee</th>
          <th>Department</th>
          <th>Gross Salary</th>
          <th>Deductions</th>
          <th>Net Salary</th>
          <th>Status</th>
          <th style="text-align: right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($recentPayrolls)): ?>
          <tr>
            <td colspan="8" style="text-align: center; color: #94a3b8; padding: 30px;">
              No payroll records found for this period. Click <a href="payroll/create.php">here to process salary</a>.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($recentPayrolls as $record): ?>
            <tr>
              <td><strong><?php echo sanitize($record['pay_period']); ?></strong></td>
              <td>
                <strong><?php echo sanitize($record['employee_name_display']); ?></strong><br>
                <small style="color: #64748b;"><?php echo sanitize($record['employee_no_display']); ?></small>
              </td>
              <td><?php echo sanitize($record['department_name_display']); ?></td>
              <td><?php echo formatCurrency($record['gross_salary']); ?></td>
              <td style="color: #ef4444;">-<?php echo formatCurrency($record['deductions']); ?></td>
              <td><strong style="color: #047857;"><?php echo formatCurrency($record['net_salary']); ?></strong></td>
              <td>
                <span class="status-badge status-<?php echo strtolower($record['payment_status']); ?>">
                  <?php echo sanitize($record['payment_status']); ?>
                </span>
              </td>
              <td style="text-align: right;">
                <a href="payroll/payslip.php?id=<?php echo $record['id']; ?>" class="btn btn-outline btn-sm">Payslip</a>
                <a href="payroll/edit.php?id=<?php echo $record['id']; ?>" class="btn btn-outline btn-sm">Edit</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
