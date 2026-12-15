
CREATE DATABASE IF NOT EXISTS `salary_processing_system` 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE `salary_processing_system`;

-- --------------------------------------------------------------------
-- 1. Table structure for table `users` (System Administrators)
-- --------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `role` VARCHAR(20) NOT NULL DEFAULT 'Admin',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- --------------------------------------------------------------------
-- 2. Table structure for table `departments`
-- --------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `departments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL UNIQUE,
  `code` VARCHAR(20) NOT NULL UNIQUE,
  `description` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- --------------------------------------------------------------------
-- 3. Table structure for table `employees`
-- --------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `employees` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `employee_no` VARCHAR(30) NOT NULL UNIQUE,
  `first_name` VARCHAR(50) NOT NULL,
  `last_name` VARCHAR(50) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `phone` VARCHAR(30) NOT NULL,
  `department_id` INT NOT NULL,
  `job_title` VARCHAR(100) NOT NULL,
  `basic_salary` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `employment_status` ENUM('Active', 'Suspended', 'Terminated', 'On Leave') NOT NULL DEFAULT 'Active',
  `hire_date` DATE NOT NULL,
  `bank_name` VARCHAR(100) NULL,
  `bank_account_no` VARCHAR(50) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_employees_department` 
    FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) 
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------------------
-- 4. Table structure for table `payroll`
-- --------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `payroll` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `employee_id` INT NOT NULL,
  `pay_period` VARCHAR(7) NOT NULL COMMENT 'Format YYYY-MM, e.g. 2026-11',
  `basic_salary` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `allowances` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `bonuses` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `deductions` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `gross_salary` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `net_salary` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `payment_status` ENUM('Pending', 'Approved', 'Paid') NOT NULL DEFAULT 'Pending',
  `payment_method` VARCHAR(50) NOT NULL DEFAULT 'Bank Transfer',
  `payment_date` DATE NULL,
  `processed_by` INT NULL,
  `notes` TEXT NULL,
  `employee_no_snapshot` VARCHAR(30) NULL,
  `employee_name_snapshot` VARCHAR(101) NULL,
  `employee_email_snapshot` VARCHAR(100) NULL,
  `employee_phone_snapshot` VARCHAR(30) NULL,
  `department_id_snapshot` INT NULL,
  `department_name_snapshot` VARCHAR(100) NULL,
  `job_title_snapshot` VARCHAR(100) NULL,
  `bank_name_snapshot` VARCHAR(100) NULL,
  `bank_account_no_snapshot` VARCHAR(50) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_employee_period` (`employee_id`, `pay_period`),
  CONSTRAINT `fk_payroll_employee` 
    FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) 
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_payroll_processor` 
    FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) 
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------------------
-- 5. Table structure for table `payroll_items`
-- --------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `payroll_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `payroll_id` INT NOT NULL,
  `item_type` ENUM('Allowance', 'Bonus', 'Deduction') NOT NULL,
  `item_name` VARCHAR(100) NOT NULL,
  `amount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_items_payroll` 
    FOREIGN KEY (`payroll_id`) REFERENCES `payroll` (`id`) 
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------------------
-- 6. Table structure for table `payroll_audit_log`
-- --------------------------------------------------------------------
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
) ENGINE=InnoDB;

-- --------------------------------------------------------------------
-- Demonstration Seed Data
-- --------------------------------------------------------------------

-- Seed Departments
INSERT INTO `departments` (`id`, `name`, `code`, `description`) VALUES
(1, 'Administration & Management', 'ADM', 'Executive leadership and office administrative operations'),
(2, 'Human Resources', 'HR', 'Employee relations, recruitment, and organizational welfare'),
(3, 'Finance & Accounting', 'FIN', 'Treasury, accounts payable/receivable, and payroll audit'),
(4, 'Information Technology', 'IT', 'Software systems, infrastructure, and technical support'),
(5, 'Academic Faculty', 'ACAD', 'Teaching staff, laboratory instructors, and academic heads')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Seed Demonstration Employees (Kenyan context with KES salaries)
INSERT INTO `employees` (`id`, `employee_no`, `first_name`, `last_name`, `email`, `phone`, `department_id`, `job_title`, `basic_salary`, `employment_status`, `hire_date`, `bank_name`, `bank_account_no`) VALUES
(1, 'EMP-1001', 'James', 'Kipchoge', 'james.kipchoge@school.ac.ke', '0711223344', 1, 'Operations Director', 145000.00, 'Active', '2021-03-01', 'Equity Bank', '0120198765432'),
(2, 'EMP-1002', 'Faith', 'Wambui', 'faith.wambui@school.ac.ke', '0722334455', 2, 'Senior HR Officer', 95000.00, 'Active', '2022-06-15', 'KCB Bank', '1102938475'),
(3, 'EMP-1003', 'Dennis', 'Otieno', 'dennis.otieno@school.ac.ke', '0733445566', 3, 'Chief Accountant', 110000.00, 'Active', '2020-01-10', 'Absa Bank Kenya', '0309182736'),
(4, 'EMP-1004', 'Mercy', 'Chepngetich', 'mercy.chepngetich@school.ac.ke', '0744556677', 4, 'Senior Systems Engineer', 125000.00, 'Active', '2023-02-01', 'Standard Chartered', '0100293847'),
(5, 'EMP-1005', 'Kevin', 'Mutua', 'kevin.mutua@school.ac.ke', '0755667788', 5, 'Head of Science Department', 88000.00, 'Active', '2019-09-01', 'Co-operative Bank', '0112837465'),
(6, 'EMP-1006', 'Amina', 'Hassan', 'amina.hassan@school.ac.ke', '0766778899', 5, 'Senior Literature Lecturer', 78000.00, 'Active', '2022-08-01', 'NCBA Bank', '1002938471'),
(7, 'EMP-1007', 'Brian', 'Koech', 'brian.koech@school.ac.ke', '0777889900', 4, 'Junior Network Technician', 55000.00, 'Suspended', '2024-01-15', 'Equity Bank', '01202837465')
ON DUPLICATE KEY UPDATE `employee_no` = VALUES(`employee_no`);

-- Seed Demo Payroll Records for Current Period (2026-11)
INSERT INTO `payroll` (`id`, `employee_id`, `pay_period`, `basic_salary`, `allowances`, `bonuses`, `deductions`, `gross_salary`, `net_salary`, `payment_status`, `payment_method`, `payment_date`, `processed_by`, `notes`) VALUES
(1, 1, '2026-11', 145000.00, 25000.00, 10000.00, 32000.00, 180000.00, 148000.00, 'Paid', 'Bank Transfer', '2026-11-28', NULL, 'Standard November disbursement'),
(2, 2, '2026-11', 95000.00, 15000.00, 5000.00, 19500.00, 115000.00, 95500.00, 'Paid', 'Bank Transfer', '2026-11-28', NULL, 'November payroll processed'),
(3, 3, '2026-11', 110000.00, 18000.00, 0.00, 24000.00, 128000.00, 104000.00, 'Approved', 'Bank Transfer', '2026-11-28', NULL, 'Approved pending treasury release'),
(4, 4, '2026-11', 125000.00, 20000.00, 8000.00, 27500.00, 153000.00, 125500.00, 'Approved', 'Bank Transfer', '2026-11-28', NULL, 'Approved with overtime bonus'),
(5, 5, '2026-11', 88000.00, 12000.00, 0.00, 17200.00, 100000.00, 82800.00, 'Pending', 'Bank Transfer', NULL, NULL, 'Draft calculation')
ON DUPLICATE KEY UPDATE `pay_period` = VALUES(`pay_period`);

-- Seed Payroll Items for Records
INSERT INTO `payroll_items` (`payroll_id`, `item_type`, `item_name`, `amount`) VALUES
(1, 'Allowance', 'House Allowance', 18000.00),
(1, 'Allowance', 'Commuter Allowance', 7000.00),
(1, 'Bonus', 'Performance Bonus', 10000.00),
(1, 'Deduction', 'Income Tax (PAYE)', 25000.00),
(1, 'Deduction', 'SHIF / Health Insurance', 4000.00),
(1, 'Deduction', 'NSSF Pension', 3000.00),
(2, 'Allowance', 'House Allowance', 10000.00),
(2, 'Allowance', 'Transport Allowance', 5000.00),
(2, 'Bonus', 'Quarterly Incentive', 5000.00),
(2, 'Deduction', 'Income Tax & Statutory', 19500.00)
ON DUPLICATE KEY UPDATE `amount` = VALUES(`amount`);

UPDATE `payroll` p
JOIN `employees` e ON e.id = p.employee_id
JOIN `departments` d ON d.id = e.department_id
SET
  p.employee_no_snapshot = e.employee_no,
  p.employee_name_snapshot = CONCAT(e.first_name, ' ', e.last_name),
  p.employee_email_snapshot = e.email,
  p.employee_phone_snapshot = e.phone,
  p.department_id_snapshot = e.department_id,
  p.department_name_snapshot = d.name,
  p.job_title_snapshot = e.job_title,
  p.bank_name_snapshot = COALESCE(e.bank_name, ''),
  p.bank_account_no_snapshot = COALESCE(e.bank_account_no, '');
