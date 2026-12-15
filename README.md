# Apime Solutions - Salary Processing System
A custom, robust, and responsive Salary Processing & Payroll System built with **pure PHP (PDO)**, **MySQL/MariaDB**, **HTML5**, **CSS3**, and **vanilla JavaScript**. Developed as an Applied Computer Science undergraduate project.

## Technology Stack & Architectural Principles

- **Backend:** Pure PHP 8+ without third-party frameworks .
- **Database Access:** PHP Data Objects (PDO) with strict prepared statements and parameter binding preventing SQL injection.
- **Frontend:** Handcrafted responsive CSS design system (Sidebar + Topbar layout, metric cards, status badges, and print-ready CSS).
- **Client Interactions:** Vanilla JavaScript for real-time live salary calculations, auto-filling salary baselines, mobile menu toggles, and destructive confirmation modals.
- **Security:**
  - Password hashing via `PASSWORD_BCRYPT`.
  - Cryptographically secure CSRF token generation and validation.
  - Session regeneration on login (`session_regenerate_id(true)`).
  - Strict HTML escaping via `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` on all user-supplied data to block Cross-Site Scripting (XSS).
  - Safe database error handling that hides connection strings and passwords from end users.

## Project Directory Structure

```text
TASK_2_Salary_Processing_System/
  config/
    database.php            # Active PDO database connection and system constants
    database.sample.php     # Sample template without production credentials
  includes/
    functions.php           # Security helpers, CSRF, formatting, session control
    header.php              # Sidebar navigation and administrative topbar
    footer.php              # Application footer and shared scripts
  assets/
    css/style.css           # Complete responsive stylesheet and print styles
    js/main.js              # Client scripts for calculations and toggles
  employees/
    index.php               # Employee directory with search, filter, and pagination
    add.php                 # Employee onboarding form with unique constraint checks
    edit.php                # Profile update and employment deactivation (status)
  departments/
    index.php               # Department creation and deletion with relational guards
  payroll/
    index.php               # Complete payroll records directory
    create.php              # Process monthly salary (Basic + Allowances + Bonuses - Deductions)
    edit.php                # Modify adjustments and change status (Pending -> Approved -> Paid)
    payslip.php             # Printable, official individual employee payslip advice
  reports/
    index.php               # Payroll summary reports with multi-criteria filtering & CSV export
  database/
    schema.sql              # Clean SQL schema script with sample demonstration data
    migrate_payroll_improvements.php # Existing database migration for payroll snapshots and audit history
  index.php                 # Application root entry router
  login.php                 # Administrator login and automated initial setup bootstrap
  logout.php                # Secure session termination
  README.md                 # Complete documentation and setup guide
```



## How to Launch the Application on Windows

### Method 1: PHP Built-In Server (Recommended & Instant)
1. Open PowerShell and navigate to the project directory:
   ```powershell
   cd "C:\xampp\htdocs\TASK_2_Salary_Processing_System"
   ```
2. Run the PHP built-in server:
   ```powershell
   & "C:\xampp\php\php.exe" -S localhost:8080
   ```
3. Open your browser and navigate to:
   [http://localhost:8080](http://localhost:8080)

### Method 2: Via XAMPP Apache `htdocs`
You may copy or symlink the folder into `C:\xampp\htdocs\salary_system` and access it at:
[http://localhost/salary_system](http://localhost/salary_system)

## First Administrator Setup

The schema does not create an administrator with a public default password. After importing it, open the application and use the initial setup form to create the first administrator. Choose a unique password with at least 12 characters. Existing installations are not reset by this change; change any previously used demo credentials yourself.

The sample configuration is intended only for local XAMPP development. Use a dedicated database account with a strong password for any shared or production deployment.

## Updating an Existing Database

After updating the PHP files, run this once from the project root to add payroll snapshots and audit history without deleting existing records:

```powershell
& "C:\xampp\php\php.exe" database\migrate_payroll_improvements.php
```

The migration backfills historical employee details from the current employee records. Earlier historical details cannot be recovered if they had already changed.

## Salary Calculation Business Rules

All figures are in **Kenyan Shillings (KES)**.

1. **Gross Salary:**
   $$\text{Gross Salary} = \text{Basic Salary} + \text{Allowances} + \text{Bonuses}$$
2. **Net Salary:**
   $$\text{Net Salary} = \text{Gross Salary} - \text{Total Deductions}$$
3. **Validations:**
   - No negative numbers allowed for salary components.
   - Duplicate payrolls for the same employee within the same period (e.g. `2026-11`) are strictly rejected.
   - Preserves employee payroll history even if employee status is switched to `Terminated` or `Suspended`.
   - New payrolls start as **Pending**; only Pending records can be approved, and only Approved records can be marked **Paid**. Paid records are locked.
   - Payroll records retain employee and department details as snapshots and record changes in the payroll audit history.

## Testing

Run the helper and validation checks with assertions enabled:

```powershell
& "C:\xampp\php\php.exe" -d zend.assertions=1 -d assert.exception=1 test_suite.php
```

Also manually verify the database-backed flows: create a pending payroll, edit or approve it, mark it paid, confirm the paid record is locked, and inspect its payslip and audit history.
