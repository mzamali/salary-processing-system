<?php
/**
 * Payroll Reports & CSV Export Engine
 * Salary Processing System
 */
require_once __DIR__ . '/../includes/functions.php';
requireAuth();

$pdo = getDbConnection();

// Query Filters
$month      = trim($_GET['month'] ?? '');
$year       = trim($_GET['year'] ?? date('Y'));
if (!preg_match('/^\d{4}$/', $year)) {
    $year = date('Y');
}
if ($month !== '' && !preg_match('/^(0[1-9]|1[0-2])$/', $month)) {
    $month = '';
}
$employeeId = (int)($_GET['employee_id'] ?? 0);
$deptId     = (int)($_GET['department_id'] ?? 0);
$isExport   = isset($_GET['export']) && $_GET['export'] === 'csv';

// Base Query
$sql = "
    SELECT 
        p.*,
        COALESCE(p.employee_no_snapshot, e.employee_no) AS employee_no_display,
        COALESCE(p.employee_name_snapshot, CONCAT(e.first_name, ' ', e.last_name)) AS employee_name_display,
        COALESCE(p.job_title_snapshot, e.job_title) AS job_title_display,
        COALESCE(p.department_name_snapshot, d.name) AS department_name_display
    FROM `payroll` p
    JOIN `employees` e ON p.employee_id = e.id
    JOIN `departments` d ON e.department_id = d.id
    WHERE 1=1
";
$params = [];

if ($year !== '') {
    $sql .= " AND p.pay_period LIKE ?";
    $params[] = "$year-%";
}

if ($month !== '') {
    $period = sprintf('%04d-%02d', (int)$year, (int)$month);
    $sql .= " AND p.pay_period = ?";
    $params[] = $period;
}

if ($employeeId > 0) {
    $sql .= " AND p.employee_id = ?";
    $params[] = $employeeId;
}

if ($deptId > 0) {
    $sql .= " AND COALESCE(p.department_id_snapshot, e.department_id) = ?";
    $params[] = $deptId;
}

$sql .= " ORDER BY p.pay_period DESC, e.employee_no ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();

// Handle CSV Export
if ($isExport) {
    $filename = "payroll_report_" . ($month ? "$year-$month" : $year) . ".csv";

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');

    // Output column headers
    fputcsv($output, [
        'Pay Period',
        'Employee Number',
        'Full Name',
        'Department',
        'Job Title',
        'Basic Salary (KES)',
        'Allowances (KES)',
        'Bonuses (KES)',
        'Gross Salary (KES)',
        'Deductions (KES)',
        'Net Salary (KES)',
        'Payment Status',
        'Payment Method',
        'Payment Date'
    ]);

    $totalGross = 0;
    $totalDeductions = 0;
    $totalNet = 0;

    foreach ($records as $r) {
        $totalGross += $r['gross_salary'];
        $totalDeductions += $r['deductions'];
        $totalNet += $r['net_salary'];

        fputcsv($output, [
            spreadsheetSafeCell($r['pay_period']),
            spreadsheetSafeCell($r['employee_no_display']),
            spreadsheetSafeCell($r['employee_name_display']),
            spreadsheetSafeCell($r['department_name_display']),
            spreadsheetSafeCell($r['job_title_display']),
            number_format($r['basic_salary'], 2, '.', ''),
            number_format($r['allowances'], 2, '.', ''),
            number_format($r['bonuses'], 2, '.', ''),
            number_format($r['gross_salary'], 2, '.', ''),
            number_format($r['deductions'], 2, '.', ''),
            number_format($r['net_salary'], 2, '.', ''),
            spreadsheetSafeCell($r['payment_status']),
            spreadsheetSafeCell($r['payment_method']),
            spreadsheetSafeCell($r['payment_date'] ?? 'Pending')
        ]);
    }

    // Summary row
    fputcsv($output, [
        'TOTALS',
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        number_format($totalGross, 2, '.', ''),
        number_format($totalDeductions, 2, '.', ''),
        number_format($totalNet, 2, '.', ''),
        '',
        '',
        ''
    ]);

    fclose($output);
    exit;
}

// Compute aggregates for view
$totalBasic = 0;
$totalAllowances = 0;
$totalBonuses = 0;
$totalGross = 0;
$totalDeductions = 0;
$totalNet = 0;

foreach ($records as $r) {
    $totalBasic += (float)$r['basic_salary'];
    $totalAllowances += (float)$r['allowances'];
    $totalBonuses += (float)$r['bonuses'];
    $totalGross += (float)$r['gross_salary'];
    $totalDeductions += (float)$r['deductions'];
    $totalNet += (float)$r['net_salary'];
}

// Dropdown sources
$departments = $pdo->query("SELECT id, name FROM `departments` ORDER BY name ASC")->fetchAll();
$employees = $pdo->query("SELECT id, employee_no, first_name, last_name FROM `employees` ORDER BY first_name ASC")->fetchAll();

$pageTitle = 'Payroll Reports';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Payroll Reports & Audit</h1>
    <p class="page-subtitle">Generate departmental payroll summaries, audit disbursements, and export to CSV spreadsheet.</p>
  </div>
  <div>
    <!-- CSV Export Link keeping query parameters -->
    <?php
    $exportParams = $_GET;
    $exportParams['export'] = 'csv';
    $exportQuery = http_build_query($exportParams);
    ?>
    <a href="index.php?<?php echo $exportQuery; ?>" class="btn btn-success">
      <svg class="icon icon-small" aria-hidden="true"><use href="../assets/img/icons.svg#download"></use></svg>
      Export to CSV / Excel
    </a>
  </div>
</div>

<!-- Report Filter Form -->
<form method="GET" action="index.php" class="filter-bar">
  <div>
    <label style="font-size: 0.82rem; font-weight: 600; color: #475569;">Year:</label>
    <select name="year" class="form-control" style="width: auto; display: inline-block;">
      <?php for ($y = date('Y') + 1; $y >= 2022; $y--): ?>
        <option value="<?php echo $y; ?>" <?php echo $year == $y ? 'selected' : ''; ?>><?php echo $y; ?></option>
      <?php endfor; ?>
    </select>
  </div>

  <div>
    <label style="font-size: 0.82rem; font-weight: 600; color: #475569;">Month:</label>
    <select name="month" class="form-control" style="width: auto; display: inline-block;">
      <option value="">All Months</option>
      <?php for ($m = 1; $m <= 12; $m++): ?>
        <option value="<?php echo sprintf('%02d', $m); ?>" <?php echo $month == sprintf('%02d', $m) ? 'selected' : ''; ?>>
          <?php echo date('F', mktime(0, 0, 0, $m, 10)); ?>
        </option>
      <?php endfor; ?>
    </select>
  </div>

  <div>
    <label style="font-size: 0.82rem; font-weight: 600; color: #475569;">Department:</label>
    <select name="department_id" class="form-control" style="width: auto; display: inline-block;">
      <option value="">All Departments</option>
      <?php foreach ($departments as $d): ?>
        <option value="<?php echo $d['id']; ?>" <?php echo $deptId == $d['id'] ? 'selected' : ''; ?>>
          <?php echo sanitize($d['name']); ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>

  <div>
    <label style="font-size: 0.82rem; font-weight: 600; color: #475569;">Employee:</label>
    <select name="employee_id" class="form-control" style="width: auto; display: inline-block;">
      <option value="">All Personnel</option>
      <?php foreach ($employees as $e): ?>
        <option value="<?php echo $e['id']; ?>" <?php echo $employeeId == $e['id'] ? 'selected' : ''; ?>>
          <?php echo sanitize($e['first_name'] . ' ' . $e['last_name'] . ' (' . $e['employee_no'] . ')'); ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>

  <button type="submit" class="btn btn-outline btn-sm">Generate Report</button>
  <a href="index.php" class="btn btn-outline btn-sm" style="color: #64748b;">Reset</a>
</form>

<!-- Financial Aggregates Strip -->
<div class="metrics-grid">
  <div class="metric-card">
    <div class="metric-icon icon-blue"><svg class="icon" aria-hidden="true"><use href="../assets/img/icons.svg#dashboard"></use></svg></div>
    <div class="metric-info">
      <h4>Records Found</h4>
      <div class="value"><?php echo count($records); ?></div>
      <span style="font-size: 0.8rem; color: #64748b;">Filter Matches</span>
    </div>
  </div>

  <div class="metric-card">
    <div class="metric-icon icon-green"><svg class="icon" aria-hidden="true"><use href="../assets/img/icons.svg#banknote"></use></svg></div>
    <div class="metric-info">
      <h4>Cumulative Gross Pay</h4>
      <div class="value" style="font-size: 1.35rem; color: #0284c7;"><?php echo formatCurrency($totalGross); ?></div>
      <span style="font-size: 0.8rem; color: #64748b;">Basic + Allowances</span>
    </div>
  </div>

  <div class="metric-card">
    <div class="metric-icon icon-yellow"><svg class="icon" aria-hidden="true"><use href="../assets/img/icons.svg#chart"></use></svg></div>
    <div class="metric-info">
      <h4>Cumulative Deductions</h4>
      <div class="value" style="font-size: 1.35rem; color: #b45309;"><?php echo formatCurrency($totalDeductions); ?></div>
      <span style="font-size: 0.8rem; color: #64748b;">Taxes & Deductions</span>
    </div>
  </div>

  <div class="metric-card">
    <div class="metric-icon icon-purple"><svg class="icon" aria-hidden="true"><use href="../assets/img/icons.svg#wallet"></use></svg></div>
    <div class="metric-info">
      <h4>Cumulative Net Pay</h4>
      <div class="value" style="font-size: 1.35rem; color: #047857;"><?php echo formatCurrency($totalNet); ?></div>
      <span style="font-size: 0.8rem; color: #64748b;">Total Net Payable</span>
    </div>
  </div>
</div>

<!-- Report Table -->
<div class="card">
  <div class="card-header">
    <h3 class="card-title">Payroll Report Summary</h3>
  </div>

  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr>
          <th>Period</th>
          <th>EMP Number</th>
          <th>Employee Name</th>
          <th>Department</th>
          <th>Basic Pay</th>
          <th>Gross Pay</th>
          <th>Deductions</th>
          <th>Net Pay</th>
          <th>Status</th>
          <th style="text-align: right;">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($records)): ?>
          <tr><td colspan="10" style="text-align: center; color: #94a3b8; padding: 30px;">No payroll records found for the selected filter parameters.</td></tr>
        <?php else: ?>
          <?php foreach ($records as $r): ?>
            <tr>
              <td><strong><?php echo sanitize($r['pay_period']); ?></strong></td>
              <td><?php echo sanitize($r['employee_no_display']); ?></td>
              <td><strong><?php echo sanitize($r['employee_name_display']); ?></strong></td>
              <td><?php echo sanitize($r['department_name_display']); ?></td>
              <td><?php echo formatCurrency($r['basic_salary']); ?></td>
              <td><strong><?php echo formatCurrency($r['gross_salary']); ?></strong></td>
              <td style="color: #ef4444;">-<?php echo formatCurrency($r['deductions']); ?></td>
              <td><strong style="color: #047857;"><?php echo formatCurrency($r['net_salary']); ?></strong></td>
              <td>
                <span class="status-badge status-<?php echo strtolower($r['payment_status']); ?>">
                  <?php echo sanitize($r['payment_status']); ?>
                </span>
              </td>
              <td style="text-align: right;">
                <a href="../payroll/payslip.php?id=<?php echo $r['id']; ?>" class="btn btn-outline btn-sm">Payslip</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
      <?php if (!empty($records)): ?>
        <tfoot>
          <tr style="background: #f1f5f9; font-weight: 700;">
            <td colspan="4" style="padding: 14px 18px;">REPORT TOTALS (<?php echo count($records); ?> Records)</td>
            <td style="padding: 14px 18px;"><?php echo formatCurrency($totalBasic); ?></td>
            <td style="padding: 14px 18px; color: #0284c7;"><?php echo formatCurrency($totalGross); ?></td>
            <td style="padding: 14px 18px; color: #ef4444;">-<?php echo formatCurrency($totalDeductions); ?></td>
            <td style="padding: 14px 18px; color: #047857;"><?php echo formatCurrency($totalNet); ?></td>
            <td colspan="2"></td>
          </tr>
        </tfoot>
      <?php endif; ?>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
