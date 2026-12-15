<?php
/**
 * Add New Employee
 * Salary Processing System
 */
require_once __DIR__ . '/../includes/functions.php';
requireAuth();

$pageTitle = 'Add Employee';
$pdo = getDbConnection();
$error = '';

// Fetch all departments
$departments = $pdo->query("SELECT id, name FROM `departments` ORDER BY name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($csrfToken)) {
        $error = 'Security token expired. Please try again.';
    } else {
        $employeeNo   = trim($_POST['employee_no'] ?? '');
        $firstName    = trim($_POST['first_name'] ?? '');
        $lastName     = trim($_POST['last_name'] ?? '');
        $email        = trim($_POST['email'] ?? '');
        $phone        = trim($_POST['phone'] ?? '');
        $departmentId = (int)($_POST['department_id'] ?? 0);
        $jobTitle     = trim($_POST['job_title'] ?? '');
        $basicCents   = parseMoneyToCents($_POST['basic_salary'] ?? null);
        $status       = $_POST['employment_status'] ?? 'Active';
        $hireDate     = $_POST['hire_date'] ?? date('Y-m-d');
        $bankName     = trim($_POST['bank_name'] ?? '');
        $bankAccount  = trim($_POST['bank_account_no'] ?? '');

        // Server-Side Validations
        if (empty($employeeNo) || empty($firstName) || empty($lastName) || empty($email) || empty($departmentId) || empty($jobTitle)) {
            $error = 'Please fill in all mandatory fields indicated with an asterisk (*).';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please provide a valid employee email address.';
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
                // Check duplicate employee number or email
                $dupStmt = $pdo->prepare("SELECT COUNT(*) FROM `employees` WHERE `employee_no` = ? OR `email` = ?");
                $dupStmt->execute([$employeeNo, $email]);
                if ((int)$dupStmt->fetchColumn() > 0) {
                    $error = 'An employee with this Employee Number or Email address already exists in the system.';
                } else {
                    $insertSql = "
                        INSERT INTO `employees` (
                            `employee_no`, `first_name`, `last_name`, `email`, `phone`,
                            `department_id`, `job_title`, `basic_salary`, `employment_status`,
                            `hire_date`, `bank_name`, `bank_account_no`
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ";
                    $insertStmt = $pdo->prepare($insertSql);
                    $insertStmt->execute([
                        $employeeNo, $firstName, $lastName, $email, $phone,
                        $departmentId, $jobTitle, centsToDecimal($basicCents), $status,
                        $hireDate, $bankName, $bankAccount
                    ]);

                    setFlash('success', "Employee $firstName $lastName ($employeeNo) registered successfully.");
                    header('Location: index.php');
                    exit;
                }
                }
            } catch (PDOException $e) {
                error_log('Employee creation failed: ' . $e->getMessage());
                $error = 'Could not save this employee. Please verify the details and try again.';
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Register New Employee</h1>
    <p class="page-subtitle">Enroll an employee into the salary and departmental database.</p>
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
    <h3 class="card-title">Employee Onboarding Profile</h3>
  </div>

  <div class="card-body">
    <form method="POST" action="add.php">
      <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">

      <div class="form-grid">
        <div class="form-group">
          <label for="employee_no">Employee Number <span style="color: #ef4444;">*</span></label>
          <input type="text" id="employee_no" name="employee_no" class="form-control" placeholder="e.g. EMP-1010" value="<?php echo sanitize($_POST['employee_no'] ?? ''); ?>" required>
          <div class="form-text">Unique institutional staff identifier.</div>
        </div>

        <div class="form-group">
          <label for="department_id">Department <span style="color: #ef4444;">*</span></label>
          <select id="department_id" name="department_id" class="form-control" required>
            <option value="">-- Select Department --</option>
            <?php foreach ($departments as $dept): ?>
              <option value="<?php echo $dept['id']; ?>" <?php echo (($_POST['department_id'] ?? '') == $dept['id']) ? 'selected' : ''; ?>>
                <?php echo sanitize($dept['name']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="first_name">First Name <span style="color: #ef4444;">*</span></label>
          <input type="text" id="first_name" name="first_name" class="form-control" value="<?php echo sanitize($_POST['first_name'] ?? ''); ?>" required>
        </div>

        <div class="form-group">
          <label for="last_name">Last Name <span style="color: #ef4444;">*</span></label>
          <input type="text" id="last_name" name="last_name" class="form-control" value="<?php echo sanitize($_POST['last_name'] ?? ''); ?>" required>
        </div>

        <div class="form-group">
          <label for="email">Email Address <span style="color: #ef4444;">*</span></label>
          <input type="email" id="email" name="email" class="form-control" placeholder="name@domain.ac.ke" value="<?php echo sanitize($_POST['email'] ?? ''); ?>" required>
        </div>

        <div class="form-group">
          <label for="phone">Phone Number</label>
          <input type="text" id="phone" name="phone" class="form-control" placeholder="07XX XXX XXX" value="<?php echo sanitize($_POST['phone'] ?? ''); ?>">
        </div>

        <div class="form-group">
          <label for="job_title">Job Title <span style="color: #ef4444;">*</span></label>
          <input type="text" id="job_title" name="job_title" class="form-control" placeholder="e.g. Senior Teacher" value="<?php echo sanitize($_POST['job_title'] ?? ''); ?>" required>
        </div>

        <div class="form-group">
          <label for="basic_salary">Basic Salary (KES) <span style="color: #ef4444;">*</span></label>
          <input type="number" step="0.01" min="0" id="basic_salary" name="basic_salary" class="form-control" placeholder="0.00" value="<?php echo sanitize($_POST['basic_salary'] ?? '0.00'); ?>" required>
        </div>

        <div class="form-group">
          <label for="employment_status">Employment Status</label>
          <select id="employment_status" name="employment_status" class="form-control">
            <option value="Active" selected>Active</option>
            <option value="Suspended">Suspended</option>
            <option value="Terminated">Terminated</option>
            <option value="On Leave">On Leave</option>
          </select>
        </div>

        <div class="form-group">
          <label for="hire_date">Date of Appointment</label>
          <input type="date" id="hire_date" name="hire_date" class="form-control" value="<?php echo sanitize($_POST['hire_date'] ?? date('Y-m-d')); ?>">
        </div>

        <div class="form-group">
          <label for="bank_name">Bank Name</label>
          <input type="text" id="bank_name" name="bank_name" class="form-control" placeholder="e.g. KCB / Equity Bank" value="<?php echo sanitize($_POST['bank_name'] ?? ''); ?>">
        </div>

        <div class="form-group">
          <label for="bank_account_no">Bank Account Number</label>
          <input type="text" id="bank_account_no" name="bank_account_no" class="form-control" placeholder="Account #" value="<?php echo sanitize($_POST['bank_account_no'] ?? ''); ?>">
        </div>
      </div>

      <div style="margin-top: 25px; display: flex; gap: 12px; justify-content: flex-end;">
        <a href="index.php" class="btn btn-outline">Cancel</a>
        <button type="submit" class="btn btn-primary">Enroll Employee</button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
