<?php
/**
 * Idempotent migration for payroll snapshots and audit history.
 * Run from the project root with: php database/migrate_payroll_improvements.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/database.php';
$pdo = getDbConnection();

$columns = [
    'employee_no_snapshot' => 'VARCHAR(30) NULL',
    'employee_name_snapshot' => 'VARCHAR(101) NULL',
    'employee_email_snapshot' => 'VARCHAR(100) NULL',
    'employee_phone_snapshot' => 'VARCHAR(30) NULL',
    'department_id_snapshot' => 'INT NULL',
    'department_name_snapshot' => 'VARCHAR(100) NULL',
    'job_title_snapshot' => 'VARCHAR(100) NULL',
    'bank_name_snapshot' => 'VARCHAR(100) NULL',
    'bank_account_no_snapshot' => 'VARCHAR(50) NULL'
];

$columnCheck = $pdo->prepare("
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payroll' AND COLUMN_NAME = ?
");

foreach ($columns as $name => $definition) {
    $columnCheck->execute([$name]);
    if ((int)$columnCheck->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE `payroll` ADD COLUMN `$name` $definition");
    }
}

$pdo->exec("
    CREATE TABLE IF NOT EXISTS `payroll_audit_log` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `payroll_id` INT NOT NULL,
        `action` VARCHAR(30) NOT NULL,
        `changed_by` INT NULL,
        `old_values` LONGTEXT NULL,
        `new_values` LONGTEXT NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY `idx_payroll_audit_payroll` (`payroll_id`),
        CONSTRAINT `fk_payroll_audit_payroll`
            FOREIGN KEY (`payroll_id`) REFERENCES `payroll` (`id`)
            ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT `fk_payroll_audit_user`
            FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`)
            ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB
");

$pdo->exec("
    UPDATE `payroll` p
    JOIN `employees` e ON e.id = p.employee_id
    JOIN `departments` d ON d.id = e.department_id
    SET
        p.employee_no_snapshot = COALESCE(p.employee_no_snapshot, e.employee_no),
        p.employee_name_snapshot = COALESCE(p.employee_name_snapshot, CONCAT(e.first_name, ' ', e.last_name)),
        p.employee_email_snapshot = COALESCE(p.employee_email_snapshot, e.email),
        p.employee_phone_snapshot = COALESCE(p.employee_phone_snapshot, e.phone),
        p.department_id_snapshot = COALESCE(p.department_id_snapshot, e.department_id),
        p.department_name_snapshot = COALESCE(p.department_name_snapshot, d.name),
        p.job_title_snapshot = COALESCE(p.job_title_snapshot, e.job_title),
        p.bank_name_snapshot = COALESCE(p.bank_name_snapshot, COALESCE(e.bank_name, '')),
        p.bank_account_no_snapshot = COALESCE(p.bank_account_no_snapshot, COALESCE(e.bank_account_no, ''))
    WHERE
        p.employee_no_snapshot IS NULL
        OR p.employee_name_snapshot IS NULL
        OR p.employee_email_snapshot IS NULL
        OR p.employee_phone_snapshot IS NULL
        OR p.department_id_snapshot IS NULL
        OR p.department_name_snapshot IS NULL
        OR p.job_title_snapshot IS NULL
        OR p.bank_name_snapshot IS NULL
        OR p.bank_account_no_snapshot IS NULL
");

echo "Payroll snapshots and audit table are ready." . PHP_EOL;
