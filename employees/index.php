<?php
/**
 * Employee Management Directory
 * Salary Processing System
 */
require_once __DIR__ . '/../includes/functions.php';
requireAuth();

$pageTitle = 'Employees';
$pdo = getDbConnection();

// Handle Search and Filter Query
$search = trim($_GET['search'] ?? '');
$filterDept = trim($_GET['dept'] ?? '');
$filterStatus = trim($_GET['status'] ?? '');

$whereSql = '';
$params = [];

if ($search !== '') {
    $whereSql .= " AND (e.employee_no LIKE ? OR e.first_name LIKE ? OR e.last_name LIKE ? OR e.email LIKE ?)";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($filterDept !== '') {
    $whereSql .= " AND e.department_id = ?";
    $params[] = (int)$filterDept;
}

if ($filterStatus !== '') {
    $whereSql .= " AND e.employment_status = ?";
    $params[] = $filterStatus;
}

$pageSize = 25;
$currentPage = max(1, (int)($_GET['page'] ?? 1));
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM `employees` e WHERE 1=1 $whereSql");
$countStmt->execute($params);
$totalEmployees = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalEmployees / $pageSize));
$currentPage = min($currentPage, $totalPages);
$offset = ($currentPage - 1) * $pageSize;

$sql = "
    SELECT e.*, d.name AS department_name
    FROM `employees` e
    JOIN `departments` d ON e.department_id = d.id
    WHERE 1=1 $whereSql
    ORDER BY e.id DESC
    LIMIT $pageSize OFFSET $offset
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$employees = $stmt->fetchAll();

// All Departments for dropdown
$allDepts = $pdo->query("SELECT id, name FROM `departments` ORDER BY name ASC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Employee Directory</h1>
    <p class="page-subtitle">Manage employee contracts, basic salary compensation, and active statuses.</p>
  </div>
  <div>
    <a href="add.php" class="btn btn-primary">+ Add New Employee</a>
  </div>
</div>

<!-- Search & Filtering Bar -->
<form method="GET" action="index.php" class="filter-bar">
  <div style="flex: 1; min-width: 200px;">
    <input type="text" name="search" class="form-control" placeholder="Search by name, EMP#, email..." value="<?php echo sanitize($search); ?>">
  </div>

  <div style="min-width: 170px;">
    <select name="dept" class="form-control">
      <option value="">All Departments</option>
      <?php foreach ($allDepts as $d): ?>
        <option value="<?php echo $d['id']; ?>" <?php echo $filterDept == $d['id'] ? 'selected' : ''; ?>>
          <?php echo sanitize($d['name']); ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>

  <div style="min-width: 150px;">
    <select name="status" class="form-control">
      <option value="">All Statuses</option>
      <option value="Active" <?php echo $filterStatus === 'Active' ? 'selected' : ''; ?>>Active</option>
      <option value="Suspended" <?php echo $filterStatus === 'Suspended' ? 'selected' : ''; ?>>Suspended</option>
      <option value="Terminated" <?php echo $filterStatus === 'Terminated' ? 'selected' : ''; ?>>Terminated</option>
      <option value="On Leave" <?php echo $filterStatus === 'On Leave' ? 'selected' : ''; ?>>On Leave</option>
    </select>
  </div>

  <button type="submit" class="btn btn-outline">Search</button>
  <?php if ($search !== '' || $filterDept !== '' || $filterStatus !== ''): ?>
    <a href="index.php" class="btn btn-outline" style="color: #64748b;">Clear</a>
  <?php endif; ?>
</form>

<!-- Employee Data Table -->
<div class="card">
  <div class="card-header">
    <h3 class="card-title">Enrolled Staff Records (<?php echo $totalEmployees; ?>)</h3>
  </div>

  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr>
          <th>EMP Number</th>
          <th>Full Name</th>
          <th>Department</th>
          <th>Job Title</th>
          <th>Basic Salary</th>
          <th>Status</th>
          <th>Date Joined</th>
          <th style="text-align: right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($employees)): ?>
          <tr><td colspan="8" style="text-align: center; color: #94a3b8; padding: 30px;">No employees match the specified filters.</td></tr>
        <?php else: ?>
          <?php foreach ($employees as $emp): ?>
            <tr>
              <td><strong style="color: #0284c7;"><?php echo sanitize($emp['employee_no']); ?></strong></td>
              <td>
                <strong><?php echo sanitize($emp['first_name'] . ' ' . $emp['last_name']); ?></strong><br>
                <small style="color: #64748b;"><?php echo sanitize($emp['email']); ?> | <?php echo sanitize($emp['phone']); ?></small>
              </td>
              <td><?php echo sanitize($emp['department_name']); ?></td>
              <td><?php echo sanitize($emp['job_title']); ?></td>
              <td><strong><?php echo formatCurrency($emp['basic_salary']); ?></strong></td>
              <td>
                <span class="status-badge status-<?php echo strtolower(str_replace(' ', '', $emp['employment_status'])); ?>">
                  <?php echo sanitize($emp['employment_status']); ?>
                </span>
              </td>
              <td style="color: #64748b; font-size: 0.88rem;"><?php echo sanitize($emp['hire_date']); ?></td>
              <td style="text-align: right; white-space: nowrap;">
                <a href="edit.php?id=<?php echo $emp['id']; ?>" class="btn btn-outline btn-sm">Edit</a>
                <a href="../payroll/create.php?employee_id=<?php echo $emp['id']; ?>" class="btn btn-primary btn-sm" title="Calculate pay">Pay</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($totalPages > 1): ?>
  <nav class="pagination" aria-label="Employee pages" style="display: flex; justify-content: center; gap: 12px; margin-top: 20px;">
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
