<?php
/**
 * ============================================================
 * UNIVERSAL POWER HOUSE — Update Member
 * File: backend/api/update_member.php
 * Method: POST (admin only)
 * Body: { id, name, phone, email, status, ... }
 * ============================================================
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/validation.php';
require_once __DIR__ . '/../auth/session.php';

set_cors();
require_admin_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_error('Method not allowed.', 405);

$input     = get_input();
$member_id = sanitize_int($input['id'] ?? 0);

if ($member_id <= 0) json_error('Member ID is required.');

$pdo  = get_pdo();
$stmt = $pdo->prepare("SELECT id FROM members WHERE id = ? LIMIT 1");
$stmt->execute([$member_id]);
if (!$stmt->fetch()) json_error('Member not found.', 404);

// Build dynamic update
$fields  = [];
$params  = [];
$allowed = [
    'name'              => ['sanitize', 100],
    'phone'             => ['sanitize', 15],
    'email'             => ['sanitize', 150],
    'date_of_birth'     => ['sanitize', 10],
    'gender'            => ['sanitize', 10],
    'address'           => ['sanitize', 500],
    'fitness_goal'      => ['sanitize', 50],
    'notes'             => ['sanitize', 1000],
    'status'            => ['enum', ['active','inactive','suspended','expired']],
    'assigned_trainer'  => ['int', null],
];

foreach ($allowed as $key => [$type, $opt]) {
    if (!array_key_exists($key, $input)) continue;

    if ($type === 'sanitize') {
        $val = sanitize((string)$input[$key], (int)$opt);
    } elseif ($type === 'enum') {
        $val = sanitize((string)$input[$key], 20);
        if (!validate_enum($val, $opt)) json_error("Invalid value for '$key'.");
    } else {
        $val = sanitize_int($input[$key]);
        $val = $val > 0 ? $val : null;
    }

    // Extra validation
    if ($key === 'phone' && !validate_phone($val)) json_error('Invalid phone number.');
    if ($key === 'email' && $val && !validate_email($val)) json_error('Invalid email.');
    if ($key === 'date_of_birth' && $val && !validate_date($val)) json_error('Invalid date of birth.');

    $fields[] = "`$key` = ?";
    $params[]  = $val;
}

// Password change
if (!empty($input['password'])) {
    $fields[]  = '`password_hash` = ?';
    $params[]  = password_hash(trim($input['password']), PASSWORD_BCRYPT, ['cost' => 12]);
}

if (empty($fields)) json_error('No fields provided for update.');

$params[] = $member_id;
$pdo->prepare("UPDATE members SET " . implode(', ', $fields) . " WHERE id = ?")
    ->execute($params);

json_success('Member updated successfully.');
