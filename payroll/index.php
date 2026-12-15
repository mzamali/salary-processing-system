<?php
/**
 * Payroll Records Directory & Filter
 * Salary Processing System
 */
require_once __DIR__ . '/../includes/functions.php';
requireAuth();

$pageTitle = 'Salary Processing';
$pdo = getDbConnection();

// Filters
$periodFilter = trim($_GET['period'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$deptFilter   = trim($_GET['dept'] ?? '');

$whereSql = '';
$params = [];

if ($periodFilter !== '') {
    $whereSql .= " AND p.pay_period = ?";
    $params[] = $periodFilter;
}
if ($statusFilter !== '') {
    $whereSql .= " AND p.payment_status = ?";
    $params[] = $statusFilter;
}
if ($deptFilter !== '') {
    $whereSql .= " AND COALESCE(p.department_id_snapshot, e.department_id) = ?";
    $params[] = (int)$deptFilter;
}

$pageSize = 25;
$currentPage = max(1, (int)($_GET['page'] ?? 1));
$countStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM `payroll` p
    JOIN `employees` e ON p.employee_id = e.id
    WHERE 1=1 $whereSql
");
$countStmt->execute($params);
$totalPayroll = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalPayroll / $pageSize));
$currentPage = min($currentPage, $totalPages);
$offset = ($currentPage - 1) * $pageSize;

$sql = "
    SELECT
        p.*,
        COALESCE(p.employee_no_snapshot, e.employee_no) AS employee_no_display,
        COALESCE(p.employee_name_snapshot, CONCAT(e.first_name, ' ', e.last_name)) AS employee_name_display,
        COALESCE(p.department_name_snapshot, d.name) AS department_name_display
    FROM `payroll` p
    JOIN `employees` e ON p.employee_id = e.id
    JOIN `departments` d ON e.department_id = d.id
    WHERE 1=1 $whereSql
    ORDER BY p.pay_period DESC, p.id DESC
    LIMIT $pageSize OFFSET $offset
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$payrollList = $stmt->fetchAll();

// Available Periods
$periods = $pdo->query("SELECT DISTINCT `pay_period` FROM `payroll` ORDER BY `pay_period` DESC")->fetchAll(PDO::FETCH_COLUMN);
$departments = $pdo->query("SELECT id, name FROM `departments` ORDER BY name ASC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Salary Processing & Payroll Records</h1>
    <p class="page-subtitle">Review, calculate, approve, and disburse staff salaries.</p>
  </div>
  <div>
    <a href="create.php" class="btn btn-primary">+ Process New Salary</a>
  </div>
</div>

<!-- Filters Bar -->
<form method="GET" action="index.php" class="filter-bar">
  <div>
    <label style="font-size: 0.82rem; font-weight: 600; color: #475569;">Period:</label>
    <select name="period" class="form-control" style="width: auto; display: inline-block;">
      <option value="">All Periods</option>
      <?php foreach ($periods as $p): ?>
        <option value="<?php echo sanitize($p); ?>" <?php echo $periodFilter === $p ? 'selected' : ''; ?>>
          <?php echo sanitize($p); ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>

  <div>
    <label style="font-size: 0.82rem; font-weight: 600; color: #475569;">Status:</label>
    <select name="status" class="form-control" style="width: auto; display: inline-block;">
      <option value="">All Statuses</option>
      <option value="Pending" <?php echo $statusFilter === 'Pending' ? 'selected' : ''; ?>>Pending</option>
      <option value="Approved" <?php echo $statusFilter === 'Approved' ? 'selected' : ''; ?>>Approved</option>
      <option value="Paid" <?php echo $statusFilter === 'Paid' ? 'selected' : ''; ?>>Paid</option>
    </select>
  </div>

  <div>
    <label style="font-size: 0.82rem; font-weight: 600; color: #475569;">Department:</label>
    <select name="dept" class="form-control" style="width: auto; display: inline-block;">
      <option value="">All Departments</option>
      <?php foreach ($departments as $d): ?>
        <option value="<?php echo $d['id']; ?>" <?php echo $deptFilter == $d['id'] ? 'selected' : ''; ?>>
          <?php echo sanitize($d['name']); ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>

  <button type="submit" class="btn btn-outline btn-sm">Filter</button>
  <?php if ($periodFilter !== '' || $statusFilter !== '' || $deptFilter !== ''): ?>
    <a href="index.php" class="btn btn-outline btn-sm" style="color: #64748b;">Clear</a>
  <?php endif; ?>
</form>

<!-- Table -->
<div class="card">
  <div class="card-header">
    <h3 class="card-title">Salary Records (<?php echo $totalPayroll; ?>)</h3>
  </div>

  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr>
          <th>Period</th>
          <th>Employee</th>
          <th>Department</th>
          <th>Basic Pay</th>
          <th>Allowances</th>
          <th>Bonuses</th>
          <th>Gross Pay</th>
          <th>Deductions</th>
          <th>Net Pay</th>
          <th>Status</th>
          <th style="text-align: right;">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($payrollList)): ?>
          <tr><td colspan="11" style="text-align: center; color: #94a3b8; padding: 30px;">No payroll records match the criteria.</td></tr>
        <?php else: ?>
          <?php foreach ($payrollList as $item): ?>
            <tr>
              <td><strong><?php echo sanitize($item['pay_period']); ?></strong></td>
              <td>
                <strong><?php echo sanitize($item['employee_name_display']); ?></strong><br>
                <small style="color: #64748b;"><?php echo sanitize($item['employee_no_display']); ?></small>
              </td>
              <td><?php echo sanitize($item['department_name_display']); ?></td>
              <td><?php echo formatCurrency($item['basic_salary']); ?></td>
              <td>+<?php echo formatCurrency($item['allowances']); ?></td>
              <td>+<?php echo formatCurrency($item['bonuses']); ?></td>
              <td><strong><?php echo formatCurrency($item['gross_salary']); ?></strong></td>
              <td style="color: #ef4444;">-<?php echo formatCurrency($item['deductions']); ?></td>
              <td><strong style="color: #047857;"><?php echo formatCurrency($item['net_salary']); ?></strong></td>
              <td>
                <span class="status-badge status-<?php echo strtolower($item['payment_status']); ?>">
                  <?php echo sanitize($item['payment_status']); ?>
                </span>
              </td>
              <td style="text-align: right; white-space: nowrap;">
                <a href="payslip.php?id=<?php echo $item['id']; ?>" class="btn btn-outline btn-sm" title="View Payslip">Payslip</a>
                <a href="edit.php?id=<?php echo $item['id']; ?>" class="btn btn-outline btn-sm" title="Edit Record">Edit</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($totalPages > 1): ?>
  <nav aria-label="Payroll pages" style="display: flex; justify-content: center; gap: 12px; margin-top: 20px;">
    <?php if ($currentPage > 1): $query = $_GET; $query['page'] = $currentPage - 1; ?>
      <a class="btn btn-outline btn-sm" href="?<?php echo sanitize(http_build_query($query)); ?>">Previous</a>
    <?php endif; ?>
    <span style="align-self: center;">Page <?php echo $currentPage; ?> of <?php echo $totalPages; ?></span>
    <?php if ($currentPage < $totalPages): $query = $_GET; $query['page'] = $currentPage + 1; ?>
      <a class="btn btn-outline btn-sm" href="?<?php echo sanitize(http_build_query($query)); ?>">Next</a>
    <?php endif; ?>
  </nav>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
