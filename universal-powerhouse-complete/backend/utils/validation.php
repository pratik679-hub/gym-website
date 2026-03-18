<?php
/**
 * ============================================================
 * UNIVERSAL POWER HOUSE — Input Validation & Sanitization
 * File: backend/utils/validation.php
 * ============================================================
 */

/**
 * Sanitize a string — strip tags, trim, limit length
 */
function sanitize(string $value, int $maxLen = 255): string {
    return mb_substr(trim(strip_tags($value)), 0, $maxLen, 'UTF-8');
}

/**
 * Sanitize integer
 */
function sanitize_int(mixed $value): int {
    return (int) filter_var($value, FILTER_SANITIZE_NUMBER_INT);
}

/**
 * Sanitize float
 */
function sanitize_float(mixed $value): float {
    return (float) filter_var($value, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
}

/**
 * Validate phone number (Indian format + international)
 */
function validate_phone(string $phone): bool {
    return (bool) preg_match('/^[+]?[0-9\s\-]{7,15}$/', $phone);
}

/**
 * Validate email
 */
function validate_email(string $email): bool {
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Validate date (YYYY-MM-DD)
 */
function validate_date(string $date): bool {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

/**
 * Validate required fields, return first missing field name or null
 */
function validate_required(array $data, array $fields): ?string {
    foreach ($fields as $field) {
        if (!isset($data[$field]) || trim((string)$data[$field]) === '') {
            return $field;
        }
    }
    return null;
}

/**
 * Validate enum value
 */
function validate_enum(string $value, array $allowed): bool {
    return in_array($value, $allowed, true);
}

/**
 * Generate a secure random token
 */
function generate_token(int $length = 32): string {
    return bin2hex(random_bytes($length));
}

/**
 * Validate CSRF token (basic session-based)
 */
function csrf_token(): string {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = generate_token(24);
    }
    return $_SESSION['csrf_token'];
}

function validate_csrf(string $token): bool {
    if (session_status() === PHP_SESSION_NONE) session_start();
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
