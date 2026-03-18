<?php
/**
 * ============================================================
 * UNIVERSAL POWER HOUSE — Create Contact Message (Public API)
 * File: backend/api/create_contact.php
 * Method: POST
 * Body: { name, phone, email, message }
 * ============================================================
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/validation.php';

set_cors();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_error('Method not allowed.', 405);

$input = get_input();

$missing = validate_required($input, ['name', 'email', 'message']);
if ($missing) json_error("Field '$missing' is required.");

$name    = sanitize($input['name'],    100);
$phone   = sanitize($input['phone']  ?? '', 15);
$email   = sanitize($input['email'],  150);
$message = sanitize($input['message'], 2000);

if (!validate_email($email))              json_error('Invalid email address.');
if ($phone && !validate_phone($phone))    json_error('Invalid phone number.');
if (mb_strlen($message) < 10)            json_error('Message is too short (minimum 10 characters).');

$pdo = get_pdo();

$pdo->prepare("
    INSERT INTO contact_messages (name, phone, email, message, status)
    VALUES (?, ?, ?, ?, 'unread')
")->execute([$name, $phone ?: null, $email, $message]);

json_success("Thank you {$name}! We'll get back to you within 24 hours.", [
    'contact_id' => (int)$pdo->lastInsertId(),
]);
