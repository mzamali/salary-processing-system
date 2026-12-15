<?php
/**
 * Edit Employee Details & Status
 * Salary Processing System
 */
require_once __DIR__ . '/../includes/functions.php';
requireAuth();

$pageTitle = 'Edit Employee';
$pdo = getDbConnection();
$error = '';

$empId = (int)($_GET['id'] ?? 0);
$empStmt = $pdo->prepare("SELECT * FROM `employees` WHERE `id` = ?");
$empStmt->execute([$empId]);
$emp = $empStmt->fetch();

if (!$emp) {
    setFlash('error', 'Employee record not found.');
    header('Location: index.php');
    exit;
}

$departments = $pdo->query("SELECT id, name FROM `departments` ORDER BY name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($csrfToken)) {
        $error = 'Security token mismatch. Please try again.';
    } else {
        $firstName    = trim($_POST['first_name'] ?? '');
        $lastName     = trim($_POST['last_name'] ?? '');
        $email        = trim($_POST['email'] ?? '');
        $phone        = trim($_POST['phone'] ?? '');
        $departmentId = (int)($_POST['department_id'] ?? 0);
        $jobTitle     = trim($_POST['job_title'] ?? '');
        $basicCents   = parseMoneyToCents($_POST['basic_salary'] ?? null);
        $status       = $_POST['employment_status'] ?? 'Active';
        $hireDate     = $_POST['hire_date'] ?? $emp['hire_date'];
        $bankName     = trim($_POST['bank_name'] ?? '');
        $bankAccount  = trim($_POST['bank_account_no'] ?? '');

        if (empty($firstName) || empty($lastName) || empty($email) || empty($departmentId) || empty($jobTitle)) {
            $error = 'Please fill in all mandatory fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please provide a valid email address.';
        } elseif ($basicCents === null) {
            $error = 'Enter a valid basic salary with no more than two decimal places.';
        } elseif (!in_array($status, ['Active', 'Suspended', 'Terminated', 'On Leave'], true)) {
            $error = 'Select a valid employment status.';
        } elseif (!isValidIsoDate($hireDate)) {
            $error = 'Enter a valid hire date.';
        } else {
            try {
                $deptStmt = $pdo->prepare("SELECT COUNT(*) FROM `departments` WHERE `id` = ?");
                $deptStmt->execute([$departmentId]);
                if ((int)$deptStmt->fetchColumn() === 0) {
                    $error = 'Select a valid department.';
                } else {
                    // Check duplicate email in other employee records
                    $dupStmt = $pdo->prepare("SELECT COUNT(*) FROM `employees` WHERE `email` = ? AND `id` != ?");
                    $dupStmt->execute([$email, $empId]);
                    if ((int)$dupStmt->fetchColumn() > 0) {
                        $error = 'Another employee is already registered with this email address.';
                    } else {
                        $updateSql = "
                            UPDATE `employees` SET
                                `first_name` = ?,
                                `last_name` = ?,
                                `email` = ?,
                                `phone` = ?,
                                `department_id` = ?,
                                `job_title` = ?,
                                `basic_salary` = ?,
                                `employment_status` = ?,
                                `hire_date` = ?,
                                `bank_name` = ?,
                                `bank_account_no` = ?
                            WHERE `id` = ?
                        ";
                        $updateStmt = $pdo->prepare($updateSql);
                        $updateStmt->execute([
                            $firstName, $lastName, $email, $phone,
                            $departmentId, $jobTitle, centsToDecimal($basicCents), $status,
                            $hireDate, $bankName, $bankAccount, $empId
                        ]);

                        setFlash('success', "Updated employee record for {$emp['employee_no']} successfully.");
                        header('Location: index.php');
                        exit;
                    }
                }
            } catch (PDOException $e) {
                error_log('Employee update failed: ' . $e->getMessage());
                $error = 'Could not update this employee. Please verify the details and try again.';
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Edit Employee: <?php echo sanitize($emp['employee_no']); ?></h1>
    <p class="page-subtitle">Update employee contract details, salary, or deactivate employment.</p>
  </div>
  <div>
    <a href="index.php" class="btn btn-outline">&larr; Back to Directory</a>
  </div>
</div>

<?php if (!empty($error)): ?>
  <div class="alert alert-danger"><?php echo sanitize($error); ?></div>
<?php endif; ?>

<div class="card" style="max-width: 900px; margin: 0 auto;">
  <div class="card-header">
    <h3 class="card-title">Modify Profile Details</h3>
    <span class="status-badge status-<?php echo strtolower($emp['employment_status']); ?>">
      Current Status: <?php echo sanitize($emp['employment_status']); ?>
    </span>
  </div>

  <div class="card-body">
    <form method="POST" action="edit.php?id=<?php echo $empId; ?>">
      <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">

      <div class="form-grid">
        <div class="form-group">
          <label>Employee Number</label>
          <input type="text" class="form-control" value="<?php echo sanitize($emp['employee_no']); ?>" disabled>
          <div class="form-text">Employee ID cannot be changed once assigned.</div>
        </div>

        <div class="form-group">
          <label for="department_id">Department <span style="color: #ef4444;">*</span></label>
          <select id="department_id" name="department_id" class="form-control" required>
            <?php foreach ($departments as $dept): ?>
              <option value="<?php echo $dept['id']; ?>" <?php echo ($emp['department_id'] == $dept['id']) ? 'selected' : ''; ?>>
                <?php echo sanitize($dept['name']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="first_name">First Name <span style="color: #ef4444;">*</span></label>
          <input type="text" id="first_name" name="first_name" class="form-control" value="<?php echo sanitize($emp['first_name']); ?>" required>
        </div>

        <div class="form-group">
          <label for="last_name">Last Name <span style="color: #ef4444;">*</span></label>
          <input type="text" id="last_name" name="last_name" class="form-control" value="<?php echo sanitize($emp['last_name']); ?>" required>
        </div>

        <div class="form-group">
          <label for="email">Email Address <span style="color: #ef4444;">*</span></label>
          <input type="email" id="email" name="email" class="form-control" value="<?php echo sanitize($emp['email']); ?>" required>
        </div>

        <div class="form-group">
          <label for="phone">Phone Number</label>
          <input type="text" id="phone" name="phone" class="form-control" value="<?php echo sanitize($emp['phone']); ?>">
        </div>

        <div class="form-group">
          <label for="job_title">Job Title <span style="color: #ef4444;">*</span></label>
          <input type="text" id="job_title" name="job_title" class="form-control" value="<?php echo sanitize($emp['job_title']); ?>" required>
        </div>

        <div class="form-group">
          <label for="basic_salary">Basic Salary (KES) <span style="color: #ef4444;">*</span></label>
          <input type="number" step="0.01" min="0" id="basic_salary" name="basic_salary" class="form-control" value="<?php echo sanitize($emp['basic_salary']); ?>" required>
        </div>

        <div class="form-group">
          <label for="employment_status">Employment Status (Active / Inactive)</label>
          <select id="employment_status" name="employment_status" class="form-control">
            <option value="Active" <?php echo ($emp['employment_status'] === 'Active') ? 'selected' : ''; ?>>Active</option>
            <option value="Suspended" <?php echo ($emp['employment_status'] === 'Suspended') ? 'selected' : ''; ?>>Suspended</option>
            <option value="Terminated" <?php echo ($emp['employment_status'] === 'Terminated') ? 'selected' : ''; ?>>Terminated (Deactivated)</option>
            <option value="On Leave" <?php echo ($emp['employment_status'] === 'On Leave') ? 'selected' : ''; ?>>On Leave</option>
          </select>
          <div class="form-text">Deactivating preserves all past payroll & tax records.</div>
        </div>

        <div class="form-group">
          <label for="hire_date">Date of Appointment</label>
          <input type="date" id="hire_date" name="hire_date" class="form-control" value="<?php echo sanitize($emp['hire_date']); ?>">
        </div>

        <div class="form-group">
          <label for="bank_name">Bank Name</label>
          <input type="text" id="bank_name" name="bank_name" class="form-control" value="<?php echo sanitize($emp['bank_name']); ?>">
        </div>

        <div class="form-group">
          <label for="bank_account_no">Bank Account Number</label>
          <input type="text" id="bank_account_no" name="bank_account_no" class="form-control" value="<?php echo sanitize($emp['bank_account_no']); ?>">
        </div>
      </div>

      <div style="margin-top: 25px; display: flex; gap: 12px; justify-content: flex-end;">
        <a href="index.php" class="btn btn-outline">Cancel</a>
        <button type="submit" class="btn btn-primary">Update Profile</button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
