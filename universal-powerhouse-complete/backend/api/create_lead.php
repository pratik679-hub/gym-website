<?php
/**
 * ============================================================
 * UNIVERSAL POWER HOUSE — Create Lead (Public API)
 * File: backend/api/create_lead.php
 * Method: POST (public — no auth required)
 * Body: { name, phone, fitness_goal, source? }
 * ============================================================
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/validation.php';

set_cors();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_error('Method not allowed.', 405);

$input = get_input();

$missing = validate_required($input, ['name', 'phone', 'fitness_goal']);
if ($missing) json_error("Field '$missing' is required.");

$name         = sanitize($input['name'],         100);
$phone        = sanitize($input['phone'],          15);
$fitness_goal = sanitize($input['fitness_goal'],   50);
$source       = sanitize($input['source'] ?? 'popup', 50);

$allowed_goals = ['weight_loss','muscle_gain','general_fitness','strength_training','cardio'];

if (!validate_phone($phone))            json_error('Invalid phone number.');
if (!validate_enum($fitness_goal, $allowed_goals)) json_error('Invalid fitness goal selected.');

$pdo = get_pdo();

// Rate limit: 1 lead per phone per 12 hours
$stmt = $pdo->prepare("
    SELECT id FROM leads
    WHERE phone = ? AND created_at > DATE_SUB(NOW(), INTERVAL 12 HOUR)
    LIMIT 1
");
$stmt->execute([$phone]);
if ($stmt->fetch()) {
    // Don't expose this as an error to the user — just acknowledge
    json_success("Thanks {$name}! We'll contact you soon.", ['already_exists' => true]);
}

$stmt = $pdo->prepare("
    INSERT INTO leads (name, phone, fitness_goal, source, status)
    VALUES (?, ?, ?, ?, 'new')
");
$stmt->execute([$name, $phone, $fitness_goal, $source]);

json_success("Thanks {$name}! We'll contact you soon for your FREE trial session.", [
    'lead_id' => (int)$pdo->lastInsertId(),
]);
