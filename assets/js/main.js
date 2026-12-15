/**
 * Salary Processing System - Client Scripts
 * Responsive sidebar toggles, automated gross/net calculations, and delete confirmations
 */

document.addEventListener('DOMContentLoaded', () => {
  // 1. Mobile Sidebar Toggle
  const sidebarToggle = document.getElementById('sidebarToggle');
  const sidebar = document.querySelector('.sidebar');
  if (sidebarToggle && sidebar) {
    sidebarToggle.addEventListener('click', () => {
      sidebar.classList.toggle('show');
    });
  }

  // 2. Real-Time Payroll Calculator (Form helper)
  const basicSalaryInput = document.getElementById('basicSalary');
  const allowancesInput = document.getElementById('allowances');
  const bonusesInput = document.getElementById('bonuses');
  const deductionsInput = document.getElementById('deductions');

  const grossSalaryOutput = document.getElementById('grossSalaryOutput');
  const netSalaryOutput = document.getElementById('netSalaryOutput');

  function updateCalculations() {
    if (!basicSalaryInput) return;

    const basic = parseFloat(basicSalaryInput.value) || 0;
    const allowances = parseFloat(allowancesInput?.value) || 0;
    const bonuses = parseFloat(bonusesInput?.value) || 0;
    const deductions = parseFloat(deductionsInput?.value) || 0;

    const gross = basic + allowances + bonuses;
    const net = gross - deductions;

    if (grossSalaryOutput) {
      grossSalaryOutput.value = gross.toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    if (netSalaryOutput) {
      netSalaryOutput.value = net.toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
  }

  if (basicSalaryInput) {
    [basicSalaryInput, allowancesInput, bonusesInput, deductionsInput].forEach(elem => {
      if (elem) elem.addEventListener('input', updateCalculations);
    });
    // Trigger initial calculation
    updateCalculations();
  }

  // 3. Employee selector auto-populates basic salary
  const employeeSelect = document.getElementById('employeeSelect');
  if (employeeSelect && basicSalaryInput) {
    employeeSelect.addEventListener('change', () => {
      const selectedOption = employeeSelect.options[employeeSelect.selectedIndex];
      const salary = selectedOption.getAttribute('data-salary');
      if (salary) {
        basicSalaryInput.value = parseFloat(salary).toFixed(2);
        updateCalculations();
      }
    });
  }

  // 4. Safe Delete / Destructive Action Confirmations
  const confirmActions = document.querySelectorAll('[data-confirm]');
  confirmActions.forEach(element => {
    element.addEventListener('click', (e) => {
      const message = element.getAttribute('data-confirm') || 'Are you sure you want to proceed with this action?';
      if (!confirm(message)) {
        e.preventDefault();
      }
    });
  });
});
