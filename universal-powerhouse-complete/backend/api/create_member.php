<?php
/**
 * ============================================================
 * UNIVERSAL POWER HOUSE — Create Member
 * File: backend/api/create_member.php
 * Method: POST (admin only)
 * ============================================================
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/validation.php';
require_once __DIR__ . '/../auth/session.php';

set_cors();
require_admin_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_error('Method not allowed.', 405);

$input = get_input();

// Validate required fields
$missing = validate_required($input, ['name', 'phone', 'join_date']);
if ($missing) json_error("Field '$missing' is required.");

$name     = sanitize($input['name'],       100);
$phone    = sanitize($input['phone'],       15);
$email    = sanitize($input['email']   ?? '', 150);
$dob      = sanitize($input['dob']     ?? '', 10);
$gender   = sanitize($input['gender']  ?? '', 10);
$goal     = sanitize($input['fitness_goal'] ?? '', 50);
$join     = sanitize($input['join_date'],   10);
$address  = sanitize($input['address'] ?? '', 500);
$trainer  = sanitize_int($input['assigned_trainer'] ?? 0);
$notes    = sanitize($input['notes']   ?? '', 1000);
$plan_id  = sanitize_int($input['plan_id'] ?? 0);
$password = trim($input['password']    ?? '');

if (!validate_phone($phone))  json_error('Invalid phone number.');
if ($email && !validate_email($email)) json_error('Invalid email address.');
if (!validate_date($join))    json_error('Invalid join date (expected YYYY-MM-DD).');
if ($dob && !validate_date($dob)) json_error('Invalid date of birth.');
if ($gender && !validate_enum($gender, ['male','female','other'])) json_error('Invalid gender.');

// Default password = phone number (member can change later)
$password_hash = password_hash($password ?: $phone, PASSWORD_BCRYPT, ['cost' => 12]);

$pdo = get_pdo();

// Check duplicate phone
$stmt = $pdo->prepare("SELECT id FROM members WHERE phone = ? LIMIT 1");
$stmt->execute([$phone]);
if ($stmt->fetch()) json_error("A member with phone $phone already exists.");

// Check duplicate email
if ($email) {
    $stmt = $pdo->prepare("SELECT id FROM members WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    if ($stmt->fetch()) json_error("A member with email $email already exists.");
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        INSERT INTO members
            (name, phone, email, password_hash, date_of_birth, gender,
             address, assigned_trainer, fitness_goal, join_date, notes, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
    ");
    $stmt->execute([
        $name, $phone, $email ?: null, $password_hash,
        $dob ?: null, $gender ?: null, $address ?: null,
        $trainer ?: null, $goal ?: null, $join, $notes ?: null,
    ]);
    $member_id = (int)$pdo->lastInsertId();

    // Optionally assign plan immediately
    if ($plan_id > 0) {
        $stmt = $pdo->prepare("SELECT duration_months FROM plans WHERE id = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$plan_id]);
        $plan = $stmt->fetch();
        if ($plan) {
            $start = $join;
            $end   = date('Y-m-d', strtotime("+{$plan['duration_months']} months", strtotime($join)));
            $pdo->prepare("
                INSERT INTO member_plans (member_id, plan_id, start_date, end_date, status, assigned_by)
                VALUES (?, ?, ?, ?, 'active', ?)
            ")->execute([$member_id, $plan_id, $start, $end, current_admin()['id']]);
        }
    }

    $pdo->commit();
    json_success('Member created successfully.', ['member_id' => $member_id]);

} catch (Exception $e) {
    $pdo->rollBack();
    json_error('Failed to create member. Please try again.', 500);
}
