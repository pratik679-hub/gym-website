<?php
/**
 * ============================================================
 * UNIVERSAL POWER HOUSE — Create / Update Plan
 * File: backend/api/create_plan.php
 * Method: POST (admin only)
 * Body: { plan_name, duration_months, price, description, features[], id? }
 * ============================================================
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/validation.php';
require_once __DIR__ . '/../auth/session.php';

set_cors();
require_admin_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_error('Method not allowed.', 405);

$input    = get_input();
$plan_id  = sanitize_int($input['id'] ?? 0); // 0 = create new
$is_edit  = $plan_id > 0;

$missing = validate_required($input, ['plan_name', 'duration_months', 'price']);
if ($missing) json_error("Field '$missing' is required.");

$plan_name = sanitize($input['plan_name'],        100);
$duration  = sanitize_int($input['duration_months']);
$price     = sanitize_float($input['price']);
$desc      = sanitize($input['description'] ?? '', 500);
$is_active = isset($input['is_active']) ? (int)(bool)$input['is_active'] : 1;

// Features: accept as JSON array or comma-separated string
$raw_features = $input['features'] ?? [];
if (is_string($raw_features)) {
    $raw_features = array_map('trim', explode(',', $raw_features));
}
$features_clean = array_values(array_filter(array_map(fn($f) => sanitize($f, 200), $raw_features)));
$features_json  = !empty($features_clean) ? json_encode($features_clean) : null;

if ($price <= 0)    json_error('Price must be greater than 0.');
if ($duration <= 0) json_error('Duration must be at least 1 month.');

$pdo = get_pdo();

if ($is_edit) {
    $stmt = $pdo->prepare("SELECT id FROM plans WHERE id = ? LIMIT 1");
    $stmt->execute([$plan_id]);
    if (!$stmt->fetch()) json_error('Plan not found.', 404);

    $pdo->prepare("
        UPDATE plans SET
            plan_name = ?, duration_months = ?, price = ?,
            description = ?, features = ?, is_active = ?, updated_at = NOW()
        WHERE id = ?
    ")->execute([$plan_name, $duration, $price, $desc, $features_json, $is_active, $plan_id]);

    json_success('Plan updated successfully.', ['plan_id' => $plan_id]);
} else {
    $pdo->prepare("
        INSERT INTO plans (plan_name, duration_months, price, description, features, is_active)
        VALUES (?, ?, ?, ?, ?, ?)
    ")->execute([$plan_name, $duration, $price, $desc, $features_json, $is_active]);

    json_success('Plan created successfully.', ['plan_id' => (int)$pdo->lastInsertId()]);
}
