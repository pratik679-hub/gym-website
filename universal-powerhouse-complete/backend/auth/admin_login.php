<?php
/**
 * ============================================================
 * UNIVERSAL POWER HOUSE — Admin Login
 * File: backend/auth/admin_login.php
 * Method: POST
 * Body: { email, password }
 * ============================================================
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/validation.php';
require_once __DIR__ . '/session.php';

set_cors();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}

$input    = get_input();
$email    = sanitize($input['email']    ?? '', 150);
$password = trim($input['password']     ?? '');

// ── Validate ────────────────────────────────────────────────
if (empty($email) || empty($password)) {
    json_error('Email and password are required.');
}
if (!validate_email($email)) {
    json_error('Invalid email address.');
}

// ── Rate limit: max 5 failed attempts per 15 min per IP ─────
$ip  = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$pdo = get_pdo();

// (Simple DB-based rate limiting — works on shared hosting without Redis)
$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM login_attempts
    WHERE ip_address = ? AND success = 0
      AND attempted_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)
");
$stmt->execute([$ip]);
if ((int)$stmt->fetchColumn() >= 5) {
    json_error('Too many failed attempts. Please try again in 15 minutes.', 429);
}

// ── Fetch admin ──────────────────────────────────────────────
$stmt = $pdo->prepare("
    SELECT id, name, email, password_hash, role, is_active
    FROM admins WHERE email = ? LIMIT 1
");
$stmt->execute([$email]);
$admin = $stmt->fetch();

$success = $admin && $admin['is_active'] && password_verify($password, $admin['password_hash']);

// Log attempt
$pdo->prepare("
    INSERT INTO login_attempts (type, ip_address, email, success, attempted_at)
    VALUES ('admin', ?, ?, ?, NOW())
")->execute([$ip, $email, $success ? 1 : 0]);

if (!$success) {
    json_error('Invalid email or password.');
}

// ── Create session ───────────────────────────────────────────
session_regenerate_id(true);
$_SESSION['admin_id']        = $admin['id'];
$_SESSION['admin_name']      = $admin['name'];
$_SESSION['admin_role']      = $admin['role'];
$_SESSION['admin_logged_in'] = true;

// Update last login
$pdo->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?")
    ->execute([$admin['id']]);

json_success('Login successful.', ['redirect' => '/admin/dashboard.php']);
