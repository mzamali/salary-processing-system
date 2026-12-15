<?php
/**
 * Create / Process Payroll Entry
 * Salary Processing System
 */
require_once __DIR__ . '/../includes/functions.php';
requireAuth();

$pageTitle = 'Process Salary';
$pdo = getDbConnection();
$error = '';

$preselectedEmployeeId = (int)($_GET['employee_id'] ?? 0);

// Active employees
$employees = $pdo->query("
    SELECT e.id, e.employee_no, e.first_name, e.last_name, e.basic_salary, d.name AS dept_name 
    FROM `employees` e 
    JOIN `departments` d ON e.department_id = d.id 
    WHERE e.employment_status = 'Active' 
    ORDER BY e.first_name ASC
")->fetchAll();
$initialBasicSalary = $_POST['basic_salary'] ?? '0.00';
if (!isset($_POST['basic_salary'])) {
    foreach ($employees as $employeeOption) {
        if ((int)$employeeOption['id'] === $preselectedEmployeeId) {
            $initialBasicSalary = $employeeOption['basic_salary'];
            break;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($csrfToken)) {
        $error = 'Security token expired. Please try again.';
    } else {
        $employeeId = filter_var($_POST['employee_id'] ?? null, FILTER_VALIDATE_INT);
        $employeeId = $employeeId === false ? 0 : (int)$employeeId;
        $payPeriod    = isset($_POST['pay_period']) && is_string($_POST['pay_period']) ? trim($_POST['pay_period']) : '';
        $basicCents = parseMoneyToCents($_POST['basic_salary'] ?? null);
        $allowanceInput = $_POST['allowances'] ?? '0';
        $bonusInput = $_POST['bonuses'] ?? '0';
        $deductionInput = $_POST['deductions'] ?? '0';
        $allowanceCents = parseMoneyToCents($allowanceInput === '' ? '0' : $allowanceInput);
        $bonusCents = parseMoneyToCents($bonusInput === '' ? '0' : $bonusInput);
        $deductionCents = parseMoneyToCents($deductionInput === '' ? '0' : $deductionInput);
        $paymentMethods = ['Bank Transfer', 'Cheque', 'M-PESA', 'Cash'];
        $paymentMethod = isset($_POST['payment_method']) && is_string($_POST['payment_method']) ? $_POST['payment_method'] : '';
        $notes = isset($_POST['notes']) && is_string($_POST['notes']) ? trim($_POST['notes']) : '';

        if ($employeeId <= 0) {
            $error = 'Please select a valid employee.';
        } elseif (!isValidPayPeriod($payPeriod)) {
            $error = 'Please provide a valid pay period (YYYY-MM).';
        } elseif ($basicCents === null || $allowanceCents === null || $bonusCents === null || $deductionCents === null) {
            $error = 'Enter valid amounts with no more than two decimal places.';
        } elseif (!in_array($paymentMethod, $paymentMethods, true)) {
            $error = 'Please select a valid payment method.';
        } elseif ($basicCents + $allowanceCents + $bonusCents > 999999999999) {
            $error = 'Gross salary exceeds the maximum supported amount.';
        } elseif ($basicCents + $allowanceCents + $bonusCents < $deductionCents) {
            $error = 'Invalid calculation: Total deductions exceed gross earnings resulting in a negative net salary.';
        } else {
            try {
                $employeeStmt = $pdo->prepare("
                    SELECT e.*, d.name AS department_name
                    FROM `employees` e
                    JOIN `departments` d ON d.id = e.department_id
                    WHERE e.id = ? AND e.employment_status = 'Active'
                ");
                $employeeStmt->execute([$employeeId]);
                $employee = $employeeStmt->fetch();

                if (!$employee) {
                    $error = 'Select an active employee to process payroll.';
                } else {
                $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM `payroll` WHERE `employee_id` = ? AND `pay_period` = ?");
                $checkStmt->execute([$employeeId, $payPeriod]);
                if ((int)$checkStmt->fetchColumn() > 0) {
                    $error = "A payroll record for this employee has already been processed for period $payPeriod. Duplicate records are prevented.";
                } else {
                    $pdo->beginTransaction();

                    $grossCents = $basicCents + $allowanceCents + $bonusCents;
                    $netCents = $grossCents - $deductionCents;
                    $insertSql = "
                        INSERT INTO `payroll` (
                            `employee_id`, `pay_period`, `basic_salary`, `allowances`,
                            `bonuses`, `deductions`, `gross_salary`, `net_salary`,
                            `payment_status`, `payment_method`, `payment_date`,
                            `processed_by`, `notes`, `employee_no_snapshot`,
                            `employee_name_snapshot`, `employee_email_snapshot`, `employee_phone_snapshot`,
                            `department_id_snapshot`, `department_name_snapshot`, `job_title_snapshot`,
                            `bank_name_snapshot`, `bank_account_no_snapshot`
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending', ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ";
                    $insertStmt = $pdo->prepare($insertSql);
                    $insertStmt->execute([
                        $employeeId,
                        $payPeriod,
                        centsToDecimal($basicCents),
                        centsToDecimal($allowanceCents),
                        centsToDecimal($bonusCents),
                        centsToDecimal($deductionCents),
                        centsToDecimal($grossCents),
                        centsToDecimal($netCents),
                        $paymentMethod,
                        (int)$_SESSION['user_id'],
                        $notes,
                        $employee['employee_no'],
                        $employee['first_name'] . ' ' . $employee['last_name'],
                        $employee['email'],
                        $employee['phone'],
                        $employee['department_id'],
                        $employee['department_name'],
                        $employee['job_title'],
                        $employee['bank_name'] ?? '',
                        $employee['bank_account_no'] ?? ''
                    ]);
                    $payrollId = $pdo->lastInsertId();

                    // Optional breakdown items
                    if ($allowanceCents > 0) {
                        $pdo->prepare("INSERT INTO `payroll_items` (`payroll_id`, `item_type`, `item_name`, `amount`) VALUES (?, 'Allowance', 'General Staff Allowances', ?)")->execute([$payrollId, centsToDecimal($allowanceCents)]);
                    }
                    if ($bonusCents > 0) {
                        $pdo->prepare("INSERT INTO `payroll_items` (`payroll_id`, `item_type`, `item_name`, `amount`) VALUES (?, 'Bonus', 'Performance / Overtime Bonus', ?)")->execute([$payrollId, centsToDecimal($bonusCents)]);
                    }
                    if ($deductionCents > 0) {
                        $pdo->prepare("INSERT INTO `payroll_items` (`payroll_id`, `item_type`, `item_name`, `amount`) VALUES (?, 'Deduction', 'Total Statutory & Voluntary Deductions', ?)")->execute([$payrollId, centsToDecimal($deductionCents)]);
                    }

                    recordPayrollAudit($pdo, (int)$payrollId, 'created', null, [
                        'pay_period' => $payPeriod,
                        'basic_salary' => centsToDecimal($basicCents),
                        'allowances' => centsToDecimal($allowanceCents),
                        'bonuses' => centsToDecimal($bonusCents),
                        'deductions' => centsToDecimal($deductionCents),
                        'gross_salary' => centsToDecimal($grossCents),
                        'net_salary' => centsToDecimal($netCents),
                        'payment_status' => 'Pending',
                        'payment_method' => $paymentMethod
                    ]);
                    $pdo->commit();
                    setFlash('success', "Payroll record for $payPeriod generated successfully.");
                    header("Location: payslip.php?id=$payrollId");
                    exit;
                }
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Payroll creation failed: ' . $e->getMessage());
                $error = 'Could not save this payroll record. Please verify the details and try again.';
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Process Monthly Salary</h1>
    <p class="page-subtitle">Calculate gross salary, deductions, and net salary for staff in Kenyan Shillings (KES).</p>
  </div>
  <div>
    <a href="index.php" class="btn btn-outline">&larr; Back to Payrolls</a>
  </div>
</div>

<?php if (!empty($error)): ?>
  <div class="alert alert-danger"><?php echo sanitize($error); ?></div>
<?php endif; ?>

<div class="card" style="max-width: 900px; margin: 0 auto;">
  <div class="card-header">
    <h3 class="card-title">Salary Computation Form</h3>
  </div>

  <div class="card-body">
    <form method="POST" action="create.php">
      <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">

      <div class="form-grid">
        <div class="form-group">
          <label for="employeeSelect">Select Employee <span style="color: #ef4444;">*</span></label>
          <select id="employeeSelect" name="employee_id" class="form-control" required>
            <option value="">-- Select Active Employee --</option>
            <?php foreach ($employees as $emp): ?>
              <option value="<?php echo $emp['id']; ?>" 
                      data-salary="<?php echo $emp['basic_salary']; ?>"
                      <?php echo ($preselectedEmployeeId === (int)$emp['id'] || (($_POST['employee_id'] ?? '') == $emp['id'])) ? 'selected' : ''; ?>>
                <?php echo sanitize($emp['first_name'] . ' ' . $emp['last_name'] . ' (' . $emp['employee_no'] . ') — ' . $emp['dept_name']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="pay_period">Pay Period (Month/Year) <span style="color: #ef4444;">*</span></label>
          <input type="month" id="pay_period" name="pay_period" class="form-control" value="<?php echo sanitize($_POST['pay_period'] ?? date('Y-m')); ?>" required>
        </div>

        <div class="form-group">
          <label for="basicSalary">Basic Salary (KES) <span style="color: #ef4444;">*</span></label>
          <input type="number" step="0.01" min="0" id="basicSalary" name="basic_salary" class="form-control" value="<?php echo sanitize($initialBasicSalary); ?>" required>
          <div class="form-text">Auto-populated from employee profile; adjustable if required.</div>
        </div>

        <div class="form-group">
          <label for="allowances">Allowances (House, Transport, etc.) (KES)</label>
          <input type="number" step="0.01" min="0" id="allowances" name="allowances" class="form-control" value="<?php echo sanitize($_POST['allowances'] ?? '0.00'); ?>">
        </div>

        <div class="form-group">
          <label for="bonuses">Bonuses & Overtime (KES)</label>
          <input type="number" step="0.01" min="0" id="bonuses" name="bonuses" class="form-control" value="<?php echo sanitize($_POST['bonuses'] ?? '0.00'); ?>">
        </div>

        <div class="form-group">
          <label for="deductions">Total Deductions (PAYE, NHIF/SHIF, Pension) (KES)</label>
          <input type="number" step="0.01" min="0" id="deductions" name="deductions" class="form-control" value="<?php echo sanitize($_POST['deductions'] ?? '0.00'); ?>">
          <div class="form-text">Entered manually according to statutory rates and loans.</div>
        </div>
      </div>

      <!-- Live Calculated Preview -->
      <div style="background-color: #f8fafc; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 18px; margin: 20px 0;">
        <h4 style="margin-bottom: 12px; color: #334155;">Automated Salary Calculation Preview:</h4>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
          <div>
            <label style="font-weight: 600; font-size: 0.88rem; color: #64748b;">Gross Salary (Basic + Allowances + Bonuses):</label>
            <div style="font-size: 1.35rem; font-weight: 700; color: #0284c7;">
              KES <input type="text" id="grossSalaryOutput" readonly style="border: none; background: transparent; font-weight: inherit; font-size: inherit; color: inherit; width: 180px;">
            </div>
          </div>
          <div>
            <label style="font-weight: 600; font-size: 0.88rem; color: #64748b;">Net Salary (Gross - Deductions):</label>
            <div style="font-size: 1.35rem; font-weight: 700; color: #059669;">
              KES <input type="text" id="netSalaryOutput" readonly style="border: none; background: transparent; font-weight: inherit; font-size: inherit; color: inherit; width: 180px;">
            </div>
          </div>
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label for="payment_method">Payment Method</label>
          <select id="payment_method" name="payment_method" class="form-control">
            <option value="Bank Transfer">Bank Transfer (EFT/RTGS)</option>
            <option value="Cheque">Bank Cheque</option>
            <option value="M-PESA">M-PESA Corporate</option>
            <option value="Cash">Cash</option>
          </select>
        </div>

        <div class="form-group">
          <label for="notes">Administrative Notes</label>
          <input type="text" id="notes" name="notes" class="form-control" placeholder="e.g. Standard monthly salary run">
        </div>
      </div>
      <p class="form-text">New payroll records start as Pending. Approve the record before marking it as Paid.</p>

      <div style="margin-top: 25px; display: flex; gap: 12px; justify-content: flex-end;">
        <a href="index.php" class="btn btn-outline">Cancel</a>
        <button type="submit" class="btn btn-primary">Save & Calculate Payroll</button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
