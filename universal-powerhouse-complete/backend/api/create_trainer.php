<?php
/**
 * ============================================================
 * UNIVERSAL POWER HOUSE — Create / Update Trainer
 * File: backend/api/create_trainer.php
 * Method: POST (admin only)
 * ============================================================
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/validation.php';
require_once __DIR__ . '/../auth/session.php';

set_cors();
require_admin_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_error('Method not allowed.', 405);

$input     = get_input();
$id        = sanitize_int($input['id'] ?? 0);
$name      = sanitize($input['name']            ?? '', 100);
$spec      = sanitize($input['specialization']  ?? '', 100);
$exp       = sanitize_int($input['experience_years'] ?? 0);
$phone     = sanitize($input['phone']           ?? '', 15);
$email     = sanitize($input['email']           ?? '', 150);
$insta     = sanitize($input['instagram']       ?? '', 100);
$bio       = sanitize($input['bio']             ?? '', 1000);
$is_active = isset($input['is_active']) ? (int)(bool)$input['is_active'] : 1;

if (empty($name)) json_error('Trainer name is required.');
if ($email && !validate_email($email)) json_error('Invalid email address.');

$pdo = get_pdo();

if ($id > 0) {
    $pdo->prepare("UPDATE trainers SET name=?,specialization=?,experience_years=?,phone=?,email=?,instagram=?,bio=?,is_active=?,updated_at=NOW() WHERE id=?")
        ->execute([$name,$spec,$exp,$phone?:null,$email?:null,$insta?:null,$bio?:null,$is_active,$id]);
    json_success('Trainer updated.', ['trainer_id' => $id]);
} else {
    $pdo->prepare("INSERT INTO trainers (name,specialization,experience_years,phone,email,instagram,bio,is_active) VALUES (?,?,?,?,?,?,?,?)")
        ->execute([$name,$spec,$exp,$phone?:null,$email?:null,$insta?:null,$bio?:null,$is_active]);
    json_success('Trainer added.', ['trainer_id' => (int)$pdo->lastInsertId()]);
}
