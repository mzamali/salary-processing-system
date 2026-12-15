<?php
/**
 * Edit / Update Payroll Record & Payment Status
 * Salary Processing System
 */
require_once __DIR__ . '/../includes/functions.php';
requireAuth();

$pageTitle = 'Edit Payroll Record';
$pdo = getDbConnection();
$error = '';

$payrollId = (int)($_GET['id'] ?? 0);
$payrollStmt = $pdo->prepare("
    SELECT
        p.*,
        COALESCE(p.employee_no_snapshot, e.employee_no) AS employee_no,
        COALESCE(p.employee_name_snapshot, CONCAT(e.first_name, ' ', e.last_name)) AS employee_name,
        COALESCE(p.department_name_snapshot, d.name) AS dept_name
    FROM `payroll` p
    JOIN `employees` e ON p.employee_id = e.id
    JOIN `departments` d ON e.department_id = d.id
    WHERE p.id = ?
");
$payrollStmt->execute([$payrollId]);
$payroll = $payrollStmt->fetch();

if (!$payroll) {
    setFlash('error', 'Payroll entry not found.');
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($csrfToken)) {
        $error = 'Security token expired. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';
        $paymentMethods = ['Bank Transfer', 'Cheque', 'M-PESA', 'Cash'];

        if ($payroll['payment_status'] === 'Paid') {
            $error = 'Paid payroll records are locked and cannot be changed.';
        } elseif (!in_array($action, ['save', 'approve', 'mark_paid'], true)) {
            $error = 'Select a valid payroll action.';
        } else {
            try {
                $pdo->beginTransaction();
                $lockStmt = $pdo->prepare("SELECT * FROM `payroll` WHERE `id` = ? FOR UPDATE");
                $lockStmt->execute([$payrollId]);
                $current = $lockStmt->fetch();

                if (!$current || $current['payment_status'] === 'Paid') {
                    $error = 'This payroll record is no longer available for changes.';
                } elseif ($action === 'mark_paid') {
                    $paymentMethod = $_POST['payment_method'] ?? '';
                    $paymentDate = isset($_POST['payment_date']) && is_string($_POST['payment_date']) ? trim($_POST['payment_date']) : '';
                    if ($current['payment_status'] !== 'Approved') {
                        $error = 'Only an approved payroll can be marked as paid.';
                    } elseif (!in_array($paymentMethod, $paymentMethods, true)) {
                        $error = 'Please select a valid payment method.';
                    } elseif (!isValidIsoDate($paymentDate)) {
                        $error = 'Enter a valid payment date.';
                    } else {
                        $stmt = $pdo->prepare("
                            UPDATE `payroll`
                            SET `payment_status` = 'Paid', `payment_method` = ?, `payment_date` = ?
                            WHERE `id` = ?
                        ");
                        $stmt->execute([$paymentMethod, $paymentDate, $payrollId]);
                        recordPayrollAudit($pdo, $payrollId, 'marked_paid', [
                            'payment_status' => $current['payment_status'],
                            'payment_method' => $current['payment_method'],
                            'payment_date' => $current['payment_date']
                        ], [
                            'payment_status' => 'Paid',
                            'payment_method' => $paymentMethod,
                            'payment_date' => $paymentDate
                        ]);
                    }
                } elseif ($current['payment_status'] !== 'Pending') {
                    $error = 'Only pending payroll amounts can be edited or approved.';
                } else {
                    $basicCents = parseMoneyToCents($_POST['basic_salary'] ?? null);
                    $allowanceInput = $_POST['allowances'] ?? '0';
                    $bonusInput = $_POST['bonuses'] ?? '0';
                    $deductionInput = $_POST['deductions'] ?? '0';
                    $allowanceCents = parseMoneyToCents($allowanceInput === '' ? '0' : $allowanceInput);
                    $bonusCents = parseMoneyToCents($bonusInput === '' ? '0' : $bonusInput);
                    $deductionCents = parseMoneyToCents($deductionInput === '' ? '0' : $deductionInput);

                    if ($basicCents === null || $allowanceCents === null || $bonusCents === null || $deductionCents === null) {
                        $error = 'Enter valid amounts with no more than two decimal places.';
                    } elseif ($basicCents + $allowanceCents + $bonusCents > 999999999999) {
                        $error = 'Gross salary exceeds the maximum supported amount.';
                    } elseif ($basicCents + $allowanceCents + $bonusCents < $deductionCents) {
                        $error = 'Total deductions cannot exceed gross salary.';
                    } else {
                        $grossCents = $basicCents + $allowanceCents + $bonusCents;
                        $netCents = $grossCents - $deductionCents;
                        $newStatus = $action === 'approve' ? 'Approved' : 'Pending';
                        $notes = isset($_POST['notes']) && is_string($_POST['notes']) ? trim($_POST['notes']) : '';

                        $updateStmt = $pdo->prepare("
                            UPDATE `payroll` SET
                                `basic_salary` = ?, `allowances` = ?, `bonuses` = ?,
                                `deductions` = ?, `gross_salary` = ?, `net_salary` = ?,
                                `payment_status` = ?, `notes` = ?
                            WHERE `id` = ?
                        ");
                        $updateStmt->execute([
                            centsToDecimal($basicCents),
                            centsToDecimal($allowanceCents),
                            centsToDecimal($bonusCents),
                            centsToDecimal($deductionCents),
                            centsToDecimal($grossCents),
                            centsToDecimal($netCents),
                            $newStatus,
                            $notes,
                            $payrollId
                        ]);

                        $pdo->prepare("DELETE FROM `payroll_items` WHERE `payroll_id` = ?")->execute([$payrollId]);
                        $itemStmt = $pdo->prepare("
                            INSERT INTO `payroll_items` (`payroll_id`, `item_type`, `item_name`, `amount`)
                            VALUES (?, ?, ?, ?)
                        ");
                        foreach ([
                            ['Allowance', 'General Staff Allowances', $allowanceCents],
                            ['Bonus', 'Performance / Overtime Bonus', $bonusCents],
                            ['Deduction', 'Total Statutory & Voluntary Deductions', $deductionCents]
                        ] as [$type, $name, $amount]) {
                            if ($amount > 0) {
                                $itemStmt->execute([$payrollId, $type, $name, centsToDecimal($amount)]);
                            }
                        }

                        recordPayrollAudit($pdo, $payrollId, $action === 'approve' ? 'approved' : 'updated', [
                            'basic_salary' => $current['basic_salary'],
                            'allowances' => $current['allowances'],
                            'bonuses' => $current['bonuses'],
                            'deductions' => $current['deductions'],
                            'gross_salary' => $current['gross_salary'],
                            'net_salary' => $current['net_salary'],
                            'payment_status' => $current['payment_status'],
                            'notes' => $current['notes']
                        ], [
                            'basic_salary' => centsToDecimal($basicCents),
                            'allowances' => centsToDecimal($allowanceCents),
                            'bonuses' => centsToDecimal($bonusCents),
                            'deductions' => centsToDecimal($deductionCents),
                            'gross_salary' => centsToDecimal($grossCents),
                            'net_salary' => centsToDecimal($netCents),
                            'payment_status' => $newStatus,
                            'notes' => $notes
                        ]);
                    }
                }

                if ($error !== '') {
                    $pdo->rollBack();
                } else {
                    $pdo->commit();
                    setFlash('success', 'Payroll record updated successfully.');
                    header("Location: payslip.php?id=$payrollId");
                    exit;
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Payroll update failed: ' . $e->getMessage());
                $error = 'Could not update this payroll record. Please try again.';
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Payroll: <?php echo sanitize($payroll['employee_no']); ?> (<?php echo sanitize($payroll['pay_period']); ?>)</h1>
    <p class="page-subtitle">Pending payrolls can be edited and approved. Approved payrolls can be marked Paid.</p>
  </div>
  <div>
    <a href="index.php" class="btn btn-outline">&larr; Back to Payrolls</a>
  </div>
</div>

<?php if (!empty($error)): ?>
  <div class="alert alert-danger"><?php echo sanitize($error); ?></div>
<?php endif; ?>

<?php if ($payroll['payment_status'] === 'Paid'): ?>
  <div class="alert alert-info">This payroll has been paid and is locked against further changes.</div>
  <a href="payslip.php?id=<?php echo $payrollId; ?>" class="btn btn-outline">View Payslip</a>
<?php else: ?>
<div class="card" style="max-width: 900px; margin: 0 auto;">
  <div class="card-header">
    <h3 class="card-title">Employee: <?php echo sanitize($payroll['employee_name']); ?> (<?php echo sanitize($payroll['dept_name']); ?>)</h3>
    <span class="status-badge status-<?php echo strtolower($payroll['payment_status']); ?>">
      Status: <?php echo sanitize($payroll['payment_status']); ?>
    </span>
  </div>

  <div class="card-body">
    <form method="POST" action="edit.php?id=<?php echo $payrollId; ?>">
      <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">

      <div class="form-grid">
        <div class="form-group">
          <label>Pay Period</label>
          <input type="text" class="form-control" value="<?php echo sanitize($payroll['pay_period']); ?>" disabled>
        </div>

        <div class="form-group">
          <label for="basicSalary">Basic Salary (KES) <span style="color: #ef4444;">*</span></label>
          <input type="number" step="0.01" min="0" id="basicSalary" name="basic_salary" class="form-control" value="<?php echo sanitize($payroll['basic_salary']); ?>" required <?php echo $payroll['payment_status'] === 'Pending' ? '' : 'disabled'; ?>>
        </div>

        <div class="form-group">
          <label for="allowances">Allowances (KES)</label>
          <input type="number" step="0.01" min="0" id="allowances" name="allowances" class="form-control" value="<?php echo sanitize($payroll['allowances']); ?>" <?php echo $payroll['payment_status'] === 'Pending' ? '' : 'disabled'; ?>>
        </div>

        <div class="form-group">
          <label for="bonuses">Bonuses & Overtime (KES)</label>
          <input type="number" step="0.01" min="0" id="bonuses" name="bonuses" class="form-control" value="<?php echo sanitize($payroll['bonuses']); ?>" <?php echo $payroll['payment_status'] === 'Pending' ? '' : 'disabled'; ?>>
        </div>

        <div class="form-group">
          <label for="deductions">Total Deductions (KES)</label>
          <input type="number" step="0.01" min="0" id="deductions" name="deductions" class="form-control" value="<?php echo sanitize($payroll['deductions']); ?>" <?php echo $payroll['payment_status'] === 'Pending' ? '' : 'disabled'; ?>>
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
          <label for="notes">Notes</label>
          <input type="text" id="notes" name="notes" class="form-control" value="<?php echo sanitize($payroll['notes'] ?? ''); ?>" <?php echo $payroll['payment_status'] === 'Pending' ? '' : 'disabled'; ?>>
        </div>
      </div>

      <?php if ($payroll['payment_status'] === 'Approved'): ?>
        <div class="form-grid">
          <div class="form-group">
            <label for="payment_method">Payment Method</label>
            <select id="payment_method" name="payment_method" class="form-control" required>
              <option value="Bank Transfer" <?php echo ($payroll['payment_method'] === 'Bank Transfer') ? 'selected' : ''; ?>>Bank Transfer</option>
              <option value="Cheque" <?php echo ($payroll['payment_method'] === 'Cheque') ? 'selected' : ''; ?>>Cheque</option>
              <option value="M-PESA" <?php echo ($payroll['payment_method'] === 'M-PESA') ? 'selected' : ''; ?>>M-PESA Corporate</option>
              <option value="Cash" <?php echo ($payroll['payment_method'] === 'Cash') ? 'selected' : ''; ?>>Cash</option>
            </select>
          </div>
          <div class="form-group">
            <label for="payment_date">Disbursement Date</label>
            <input type="date" id="payment_date" name="payment_date" class="form-control" value="<?php echo sanitize($payroll['payment_date'] ?? date('Y-m-d')); ?>" required>
          </div>
        </div>
      <?php endif; ?>

      <div style="margin-top: 25px; display: flex; gap: 12px; justify-content: flex-end;">
        <a href="index.php" class="btn btn-outline">Cancel</a>
        <?php if ($payroll['payment_status'] === 'Pending'): ?>
          <button type="submit" name="action" value="save" class="btn btn-outline">Save Draft</button>
          <button type="submit" name="action" value="approve" class="btn btn-primary">Approve Payroll</button>
        <?php else: ?>
          <button type="submit" name="action" value="mark_paid" class="btn btn-primary">Mark as Paid</button>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
