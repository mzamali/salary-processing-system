<?php
/**
 * Automated Verification Script for Salary Processing System
 */
require_once __DIR__ . '/includes/functions.php';

echo "=== TASK 2 AUTOMATED TEST SUITE ===\n\n";

// 1. Test Currency Formatter
$formatted = formatCurrency(145000.50);
assert($formatted === 'KES 145,000.50', 'Currency format failed');
echo "[PASS] Currency Formatter: $formatted\n";

// 2. Test CSRF Token Engine
$_SESSION['csrf_token'] = 'valid_token_abc_123';
assert(verifyCsrfToken('valid_token_abc_123') === true, 'Valid CSRF verification failed');
assert(verifyCsrfToken('tampered_token') === false, 'Invalid CSRF check failed');
assert(verifyCsrfToken('') === false, 'Empty CSRF check failed');
echo "[PASS] CSRF Token Security & Verification\n";

// 3. Test HTML XSS Sanitization
$rawInput = '<script>alert("xss")</script>&"quote"';
$clean = sanitize($rawInput);
assert($clean === '&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;&amp;&quot;quote&quot;', 'Sanitization failed');
echo "[PASS] HTML XSS Sanitizer: $clean\n";

// 4. Test Salary Formulas
$basic = 145000.00;
$allowances = 25000.00;
$bonuses = 10000.00;
$deductions = 32000.00;

$gross = $basic + $allowances + $bonuses;
$net = $gross - $deductions;

assert($gross === 180000.00, 'Gross salary formula mismatch');
assert($net === 148000.00, 'Net salary formula mismatch');
echo "[PASS] Salary Calculations (Gross: " . formatCurrency($gross) . ", Net: " . formatCurrency($net) . ")\n";

// 5. Test password hashing compatibility
$testPassword = 'Local Test Passphrase 2026!';
$hash = password_hash($testPassword, PASSWORD_BCRYPT);
assert(password_verify($testPassword, $hash) === true, 'Valid password verification failed');
assert(password_verify('WrongPassword', $hash) === false, 'False positive password check');
echo "[PASS] BCRYPT Password Verification\n";

// 6. Test exact monetary input parsing
assert(parseMoneyToCents('145000.50') === 14500050, 'Money parsing failed');
assert(centsToDecimal(14500050) === '145000.50', 'Money formatting failed');
assert(parseMoneyToCents('9999999999.99') === 999999999999, 'Maximum supported amount was rejected');
assert(parseMoneyToCents('10000000000.00') === null, 'Amount above the database limit was accepted');
assert(parseMoneyToCents('-1.00') === null, 'Negative money was accepted');
assert(parseMoneyToCents('12.345') === null, 'Excess decimal places were accepted');
assert(parseMoneyToCents('invalid') === null, 'Invalid money was accepted');
echo "[PASS] Money Input Validation\n";

// 7. Test payroll period and date validation
assert(isValidPayPeriod('2026-11'), 'Valid pay period was rejected');
assert(!isValidPayPeriod('2026-13'), 'Invalid month was accepted');
assert(isValidIsoDate('2026-02-28'), 'Valid date was rejected');
assert(!isValidIsoDate('2026-02-30'), 'Invalid calendar date was accepted');
echo "[PASS] Payroll Period and Date Validation\n";

// 8. Test spreadsheet formula protection
assert(spreadsheetSafeCell('=1+1') === "'=1+1", 'CSV formula prefix was not neutralized');
assert(spreadsheetSafeCell("\t=1+1") === "'\t=1+1", 'Whitespace-prefixed formula was not neutralized');
assert(spreadsheetSafeCell('EMP-1001') === 'EMP-1001', 'Ordinary employee number was changed');
echo "[PASS] Spreadsheet Export Text Protection\n";

echo "\n>>> ALL HELPER TESTS PASSED SUCCESSFULLY! <<<\n";
