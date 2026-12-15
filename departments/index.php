<?php
/**
 * Department Management
 * Salary Processing System
 */
require_once __DIR__ . '/../includes/functions.php';
requireAuth();

$pageTitle = 'Departments';
$pdo = getDbConnection();
$error = '';

// Handle Create / Delete Department
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!verifyCsrfToken($csrfToken)) {
        setFlash('error', 'Security token mismatch. Please try again.');
        header('Location: index.php');
        exit;
    }

    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $description = trim($_POST['description'] ?? '');

        if (empty($name) || empty($code)) {
            setFlash('error', 'Department Name and Department Code are required.');
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO `departments` (`name`, `code`, `description`) VALUES (?, ?, ?)");
                $stmt->execute([$name, $code, $description]);
                setFlash('success', 'Department created successfully.');
            } catch (PDOException $e) {
                error_log('Department creation failed: ' . $e->getMessage());
                setFlash('error', 'Could not create the department. Check that the name and code are unique.');
            }
        }
        header('Location: index.php');
        exit;
    }

    if ($action === 'delete') {
        $deptId = (int)($_POST['department_id'] ?? 0);
        try {
            // Check if department has assigned employees
            $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM `employees` WHERE `department_id` = ?");
            $checkStmt->execute([$deptId]);
            $count = (int)$checkStmt->fetchColumn();

            if ($count > 0) {
                setFlash('error', 'Cannot delete department: ' . $count . ' employee(s) are assigned to it.');
            } else {
                $delStmt = $pdo->prepare("DELETE FROM `departments` WHERE `id` = ?");
                $delStmt->execute([$deptId]);
                setFlash('success', 'Department deleted successfully.');
            }
        } catch (PDOException $e) {
            error_log('Department deletion failed: ' . $e->getMessage());
            setFlash('error', 'Could not delete the department. Please try again.');
        }
        header('Location: index.php');
        exit;
    }
}

// Fetch Departments with employee counts
$departmentsStmt = $pdo->query("
    SELECT 
        d.id,
        d.name,
        d.code,
        d.description,
        COUNT(e.id) AS employee_count
    FROM `departments` d
    LEFT JOIN `employees` e ON d.id = e.department_id
    GROUP BY d.id
    ORDER BY d.name ASC
");
$departments = $departmentsStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Departments</h1>
    <p class="page-subtitle">Organize and manage institutional operational units.</p>
  </div>
</div>

<div class="form-grid" style="grid-template-columns: 1fr 2fr; align-items: flex-start;">
  <!-- Add Department Form -->
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Add Department</h3>
    </div>
    <div class="card-body">
      <form method="POST" action="index.php">
        <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
        <input type="hidden" name="action" value="create">

        <div class="form-group">
          <label for="name">Department Name <span style="color: #ef4444;">*</span></label>
          <input type="text" id="name" name="name" class="form-control" placeholder="e.g. Finance & Accounts" required>
        </div>

        <div class="form-group">
          <label for="code">Code <span style="color: #ef4444;">*</span></label>
          <input type="text" id="code" name="code" class="form-control" placeholder="e.g. FIN" required>
        </div>

        <div class="form-group">
          <label for="description">Description</label>
          <textarea id="description" name="description" rows="3" class="form-control" placeholder="Brief scope of responsibility..."></textarea>
        </div>

        <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center;">
          Save Department
        </button>
      </form>
    </div>
  </div>

  <!-- Departments List -->
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Active Departments (<?php echo count($departments); ?>)</h3>
    </div>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Code</th>
            <th>Department Name</th>
            <th>Description</th>
            <th>Staff Count</th>
            <th style="text-align: right;">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($departments)): ?>
            <tr><td colspan="5" style="text-align: center; color: #94a3b8; padding: 25px;">No departments registered yet.</td></tr>
          <?php else: ?>
            <?php foreach ($departments as $dept): ?>
              <tr>
                <td><strong style="color: #0284c7;"><?php echo sanitize($dept['code']); ?></strong></td>
                <td><strong><?php echo sanitize($dept['name']); ?></strong></td>
                <td style="color: #64748b; font-size: 0.88rem;"><?php echo sanitize($dept['description'] ?? '—'); ?></td>
                <td>
                  <span class="status-badge" style="background: #e2e8f0; color: #334155;">
                    <?php echo (int)$dept['employee_count']; ?> Employees
                  </span>
                </td>
                <td style="text-align: right;">
                  <form method="POST" action="index.php" style="display: inline;">
                    <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="department_id" value="<?php echo $dept['id']; ?>">
                    <button type="submit" class="btn btn-danger btn-sm" data-confirm="Are you sure you want to delete department '<?php echo sanitize($dept['name']); ?>'?">
                      Delete
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
