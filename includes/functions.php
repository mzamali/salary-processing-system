<?php
/**
 * Core Application Functions and Security Helpers
 * Salary Processing System
 */

if (session_status() === PHP_SESSION_NONE) {
    $cookieParams = session_get_cookie_params();
    session_set_cookie_params([
        'lifetime' => $cookieParams['lifetime'],
        'path' => $cookieParams['path'],
        'domain' => $cookieParams['domain'],
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', 1);
    session_start();
}

require_once __DIR__ . '/../config/database.php';

/**
 * Escape HTML output to prevent XSS attacks
 */
function sanitize(mixed $data): string {
    return htmlspecialchars((string)($data ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Format currency in Kenyan Shillings
 */
function formatCurrency(float|int|string $amount): string {
    return 'KES ' . number_format((float)$amount, 2);
}

function parseMoneyToCents(mixed $value): ?int {
    if (!is_string($value) && !is_int($value)) {
        return null;
    }

    $value = trim((string)$value);
    if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $value)) {
        return null;
    }

    [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
    $cents = ((int)$whole * 100) + (int)str_pad($fraction, 2, '0');
    return $cents <= 999999999999 ? $cents : null;
}

function centsToDecimal(int $cents): string {
    return intdiv($cents, 100) . '.' . str_pad((string)($cents % 100), 2, '0', STR_PAD_LEFT);
}

function isValidPayPeriod(string $period): bool {
    return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period) === 1;
}

function isValidIsoDate(string $date): bool {
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);
    return $parsed !== false && $parsed->format('Y-m-d') === $date;
}

function spreadsheetSafeCell(mixed $value): string {
    $value = (string)$value;
    return preg_match('/^[\x00-\x20]*[=+\-@]/', $value) ? "'" . $value : $value;
}

function recordPayrollAudit(PDO $pdo, int $payrollId, string $action, ?array $oldValues, array $newValues): void {
    $stmt = $pdo->prepare("
        INSERT INTO `payroll_audit_log`
            (`payroll_id`, `action`, `changed_by`, `old_values`, `new_values`)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $payrollId,
        $action,
        isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null,
        $oldValues === null ? null : json_encode($oldValues, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        json_encode($newValues, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)
    ]);
}

/**
 * Generate or verify CSRF token
 */
function getCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(mixed $token): bool {
    if (!is_string($token) || empty($_SESSION['csrf_token']) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Authentication and Session Access Control
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireAuth(): void {
    if (!isLoggedIn()) {
        $_SESSION['flash_error'] = 'Please log in to access this page.';
        header('Location: ../login.php');
        exit;
    }
}

function requireAuthRoot(): void {
    if (!isLoggedIn()) {
        $_SESSION['flash_error'] = 'Please log in to access this page.';
        header('Location: login.php');
        exit;
    }
}

function getLoggedInUser(): ?array {
    if (!isLoggedIn()) return null;
    return [
        'id'        => $_SESSION['user_id'] ?? null,
        'username'  => $_SESSION['username'] ?? '',
        'full_name' => $_SESSION['full_name'] ?? '',
        'role'      => $_SESSION['role'] ?? 'Admin'
    ];
}

/**
 * Set flash messages for redirects
 */
function setFlash(string $type, string $message): void {
    $_SESSION['flash_' . $type] = $message;
}

function getFlash(string $type): ?string {
    $key = 'flash_' . $type;
    if (isset($_SESSION[$key])) {
        $msg = $_SESSION[$key];
        unset($_SESSION[$key]);
        return $msg;
    }
    return null;
}

/**
 * Helper to display flash message banners
 */
function renderFlashMessages(): void {
    $success = getFlash('success');
    $error = getFlash('error');
    $info = getFlash('info');

    if ($success) {
        echo '<div class="alert alert-success">' . sanitize($success) . '</div>';
    }
    if ($error) {
        echo '<div class="alert alert-danger">' . sanitize($error) . '</div>';
    }
    if ($info) {
        echo '<div class="alert alert-info">' . sanitize($info) . '</div>';
    }
}
