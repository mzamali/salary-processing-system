<?php
/**
 * Individual Print-Friendly Payslip View
 * Salary Processing System
 */
require_once __DIR__ . '/../includes/functions.php';
requireAuth();

$payrollId = (int)($_GET['id'] ?? 0);
$pdo = getDbConnection();

$stmt = $pdo->prepare("
    SELECT 
        p.*,
        COALESCE(p.employee_no_snapshot, e.employee_no) AS employee_no_display,
        COALESCE(p.employee_name_snapshot, CONCAT(e.first_name, ' ', e.last_name)) AS employee_name_display,
        COALESCE(p.employee_email_snapshot, e.email) AS employee_email_display,
        COALESCE(p.employee_phone_snapshot, e.phone) AS employee_phone_display,
        COALESCE(p.job_title_snapshot, e.job_title) AS job_title_display,
        COALESCE(p.bank_name_snapshot, e.bank_name) AS bank_name_display,
        COALESCE(p.bank_account_no_snapshot, e.bank_account_no) AS bank_account_no_display,
        COALESCE(p.department_name_snapshot, d.name) AS department_name_display,
        u.full_name AS processor_name
    FROM `payroll` p
    JOIN `employees` e ON p.employee_id = e.id
    JOIN `departments` d ON e.department_id = d.id
    LEFT JOIN `users` u ON p.processed_by = u.id
    WHERE p.id = ?
");
$stmt->execute([$payrollId]);
$slip = $stmt->fetch();

if (!$slip) {
    setFlash('error', 'Payslip record not found.');
    header('Location: index.php');
    exit;
}

// Fetch breakdown items if available
$itemsStmt = $pdo->prepare("SELECT * FROM `payroll_items` WHERE `payroll_id` = ?");
$itemsStmt->execute([$payrollId]);
$items = $itemsStmt->fetchAll();

$earningItems = [['Basic Salary', $slip['basic_salary']]];
$deductionItems = [];
$hasAllowances = false;
$hasBonuses = false;
foreach ($items as $item) {
    if ($item['item_type'] === 'Allowance' || $item['item_type'] === 'Bonus') {
        $earningItems[] = [$item['item_name'], $item['amount']];
        $hasAllowances = $hasAllowances || $item['item_type'] === 'Allowance';
        $hasBonuses = $hasBonuses || $item['item_type'] === 'Bonus';
    } elseif ($item['item_type'] === 'Deduction') {
        $deductionItems[] = [$item['item_name'], $item['amount']];
    }
}
if (!$hasAllowances && (float)$slip['allowances'] > 0) {
    $earningItems[] = ['Allowances', $slip['allowances']];
}
if (!$hasBonuses && (float)$slip['bonuses'] > 0) {
    $earningItems[] = ['Bonuses', $slip['bonuses']];
}
if (empty($deductionItems) && (float)$slip['deductions'] > 0) {
    $deductionItems[] = ['Total Deductions', $slip['deductions']];
}

$auditStmt = $pdo->prepare("
    SELECT a.action, a.old_values, a.new_values, a.created_at, u.full_name AS changed_by_name
    FROM `payroll_audit_log` a
    LEFT JOIN `users` u ON u.id = a.changed_by
    WHERE a.payroll_id = ?
    ORDER BY a.id DESC
");
$auditStmt->execute([$payrollId]);
$auditEntries = $auditStmt->fetchAll();

$pageTitle = 'Payslip: ' . $slip['employee_no_display'] . ' (' . $slip['pay_period'] . ')';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header no-print">
  <div>
    <h1 class="page-title">Employee Payslip</h1>
    <p class="page-subtitle">Official payment advice document for <?php echo sanitize($slip['pay_period']); ?>.</p>
  </div>
  <div style="display: flex; gap: 10px;">
    <a href="index.php" class="btn btn-outline">&larr; Back to Payrolls</a>
    <button onclick="window.print()" class="btn btn-primary"><svg class="icon icon-small" aria-hidden="true"><use href="../assets/img/icons.svg#printer"></use></svg>Print / Save Payslip</button>
  </div>
</div>

<div class="payslip-container">
  <!-- Payslip Header -->
  <div class="payslip-header">
    <div>
      <h2 style="font-size: 1.5rem; color: #0f172a; margin-bottom: 4px;">GREEN VALLEY INSTITUTION</h2>
      <p style="color: #64748b; font-size: 0.9rem;">Official Salary Payment Advice & Payslip</p>
      <p style="color: #64748b; font-size: 0.85rem;">P.O. Box 4520 - 20100, Nakuru, Kenya | Tel: +254 712 345 678</p>
    </div>
    <div style="text-align: right;">
      <div style="font-size: 1.1rem; font-weight: 700; color: #0284c7;">PERIOD: <?php echo sanitize($slip['pay_period']); ?></div>
      <p style="font-size: 0.85rem; color: #64748b; margin-top: 4px;">Ref #: SLIP-<?php echo str_pad($slip['id'], 6, '0', STR_PAD_LEFT); ?></p>
      <span class="status-badge status-<?php echo strtolower($slip['payment_status']); ?>" style="margin-top: 6px;">
        Payment: <?php echo sanitize($slip['payment_status']); ?>
      </span>
    </div>
  </div>

  <!-- Employee Info Grid -->
  <div class="payslip-grid">
    <div>
      <table style="width: 100%; font-size: 0.9rem;">
        <tr>
          <td style="color: #64748b; padding: 4px 0; width: 130px;">Employee Name:</td>
          <td><strong><?php echo sanitize($slip['employee_name_display']); ?></strong></td>
        </tr>
        <tr>
          <td style="color: #64748b; padding: 4px 0;">Employee No:</td>
          <td><strong><?php echo sanitize($slip['employee_no_display']); ?></strong></td>
        </tr>
        <tr>
          <td style="color: #64748b; padding: 4px 0;">Department:</td>
          <td><?php echo sanitize($slip['department_name_display']); ?></td>
        </tr>
        <tr>
          <td style="color: #64748b; padding: 4px 0;">Job Designation:</td>
          <td><?php echo sanitize($slip['job_title_display']); ?></td>
        </tr>
      </table>
    </div>

    <div>
      <table style="width: 100%; font-size: 0.9rem;">
        <tr>
          <td style="color: #64748b; padding: 4px 0; width: 130px;">Disbursement Date:</td>
          <td><?php echo sanitize($slip['payment_date'] ?? 'Pending Release'); ?></td>
        </tr>
        <tr>
          <td style="color: #64748b; padding: 4px 0;">Payment Method:</td>
          <td><?php echo sanitize($slip['payment_method']); ?></td>
        </tr>
        <tr>
          <td style="color: #64748b; padding: 4px 0;">Bank:</td>
          <td><?php echo sanitize($slip['bank_name_display'] ?: 'Not Specified'); ?></td>
        </tr>
        <tr>
          <td style="color: #64748b; padding: 4px 0;">Account Number:</td>
          <td><?php echo sanitize($slip['bank_account_no_display'] ?: '—'); ?></td>
        </tr>
      </table>
    </div>
  </div>

  <!-- Breakdown Table -->
  <table class="payslip-table">
    <thead>
      <tr>
        <th style="width: 50%;">Earnings & Credits</th>
        <th style="width: 20%; text-align: right;">Amount (KES)</th>
        <th style="width: 30%;">Deductions & Debits</th>
        <th style="text-align: right;">Amount (KES)</th>
      </tr>
    </thead>
    <tbody>
      <?php for ($i = 0, $rowCount = max(count($earningItems), count($deductionItems)); $i < $rowCount; $i++): ?>
      <tr>
        <td><?php echo sanitize($earningItems[$i][0] ?? ''); ?></td>
        <td style="text-align: right;"><?php echo isset($earningItems[$i]) ? number_format((float)$earningItems[$i][1], 2) : ''; ?></td>
        <td><?php echo sanitize($deductionItems[$i][0] ?? ''); ?></td>
        <td style="text-align: right; color: #ef4444;"><?php echo isset($deductionItems[$i]) ? number_format((float)$deductionItems[$i][1], 2) : ''; ?></td>
      </tr>
      <?php endfor; ?>
      <tr class="payslip-total">
        <td>Total Gross Earnings</td>
        <td style="text-align: right; color: #0284c7;"><?php echo number_format($slip['gross_salary'], 2); ?></td>
        <td>Total Deductions</td>
        <td style="text-align: right; color: #ef4444;"><?php echo number_format($slip['deductions'], 2); ?></td>
      </tr>
    </tbody>
  </table>

  <!-- Net Payable Highlight Strip -->
  <div style="background-color: #ecfdf5; border: 2px solid #a7f3d0; border-radius: 8px; padding: 18px 25px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
    <div>
      <span style="font-size: 0.95rem; font-weight: 600; color: #065f46; text-transform: uppercase;">Net Payable Salary (KES):</span>
      <div style="font-size: 0.82rem; color: #047857;">Calculated as Gross Salary less Deductions</div>
    </div>
    <div style="font-size: 2rem; font-weight: 800; color: #047857;">
      <?php echo formatCurrency($slip['net_salary']); ?>
    </div>
  </div>

  <!-- Signatures Footer -->
  <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-top: 40px; border-top: 1px dashed #cbd5e1; padding-top: 25px; font-size: 0.85rem;">
    <div>
      <p style="margin-bottom: 40px; color: #64748b;">Prepared & Certified By:</p>
      <p><strong><?php echo sanitize($slip['processor_name'] ?? 'System Administrator'); ?></strong></p>
      <p style="color: #64748b;">Payroll & Accounts Directorate</p>
    </div>
    <div style="text-align: right;">
      <p style="margin-bottom: 40px; color: #64748b;">Employee Acknowledgment Signature:</p>
      <p>_____________________________________</p>
      <p style="color: #64748b;">Date: ________________________</p>
    </div>
  </div>
</div>

<?php if (!empty($auditEntries)): ?>
  <div class="card no-print" style="margin-top: 24px;">
    <div class="card-header"><h3 class="card-title">Payroll Audit History</h3></div>
    <div class="table-responsive">
      <table class="data-table">
        <thead><tr><th>Action</th><th>Changed By</th><th>When</th><th>Recorded Values</th></tr></thead>
        <tbody>
          <?php foreach ($auditEntries as $entry): ?>
            <tr>
              <td><?php echo sanitize(ucwords(str_replace('_', ' ', $entry['action']))); ?></td>
              <td><?php echo sanitize($entry['changed_by_name'] ?? 'Former user'); ?></td>
              <td><?php echo sanitize($entry['created_at']); ?></td>
              <td>
                <small>Before: <code><?php echo sanitize($entry['old_values'] ?? '—'); ?></code></small><br>
                <small>After: <code><?php echo sanitize($entry['new_values']); ?></code></small>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
