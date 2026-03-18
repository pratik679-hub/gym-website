<?php
/**
 * ============================================================
 * UNIVERSAL POWER HOUSE — Member Login
 * File: backend/auth/member_login.php
 * Method: POST
 * Body: { phone, password }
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
$phone    = sanitize($input['phone']    ?? '', 15);
$password = trim($input['password']     ?? '');

if (empty($phone) || empty($password)) {
    json_error('Phone number and password are required.');
}
if (!validate_phone($phone)) {
    json_error('Invalid phone number format.');
}

$pdo = get_pdo();

// Fetch member with current plan info
$stmt = $pdo->prepare("
    SELECT
        m.id, m.name, m.phone, m.email,
        m.password_hash, m.status,
        mp.plan_id, mp.start_date, mp.end_date, mp.status AS plan_status,
        p.plan_name
    FROM members m
    LEFT JOIN member_plans mp
        ON mp.member_id = m.id AND mp.status = 'active'
        AND mp.end_date >= CURDATE()
    LEFT JOIN plans p ON p.id = mp.plan_id
    WHERE m.phone = ?
    ORDER BY mp.end_date DESC
    LIMIT 1
");
$stmt->execute([$phone]);
$member = $stmt->fetch();

if (!$member || !password_verify($password, $member['password_hash'])) {
    json_error('Invalid phone number or password.');
}
if ($member['status'] === 'suspended') {
    json_error('Your account has been suspended. Please contact the gym.');
}

// Create session
session_regenerate_id(true);
$_SESSION['member_id']        = $member['id'];
$_SESSION['member_name']      = $member['name'];
$_SESSION['member_phone']     = $member['phone'];
$_SESSION['member_logged_in'] = true;

$pdo->prepare("UPDATE members SET last_login = NOW() WHERE id = ?")
    ->execute([$member['id']]);

json_success("Welcome back, {$member['name']}!", [
    'redirect' => '/member/dashboard.php',
    'member'   => [
        'name'        => $member['name'],
        'plan'        => $member['plan_name'] ?? 'No active plan',
        'plan_end'    => $member['end_date'],
        'plan_status' => $member['plan_status'] ?? 'none',
    ],
]);
