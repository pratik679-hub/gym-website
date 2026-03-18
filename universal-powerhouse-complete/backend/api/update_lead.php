<?php
/**
 * ============================================================
 * UNIVERSAL POWER HOUSE — Update Lead Status
 * File: backend/api/update_lead.php
 * Method: POST (admin only)
 * Body: { id, status, notes? }
 * ============================================================
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/validation.php';
require_once __DIR__ . '/../auth/session.php';

set_cors();
require_admin_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_error('Method not allowed.', 405);

$input  = get_input();
$id     = sanitize_int($input['id'] ?? 0);
$status = sanitize($input['status'] ?? '', 20);
$notes  = sanitize($input['notes']  ?? '', 1000);

if ($id <= 0) json_error('Lead ID required.');
if (!validate_enum($status, ['new','contacted','converted','lost'])) json_error('Invalid status.');

$pdo = get_pdo();
$pdo->prepare("UPDATE leads SET status=?, notes=COALESCE(NULLIF(?,0),notes), followed_up_at=NOW(), updated_at=NOW() WHERE id=?")
    ->execute([$status, $notes ?: null, $id]);

json_success('Lead status updated to "' . $status . '".');
