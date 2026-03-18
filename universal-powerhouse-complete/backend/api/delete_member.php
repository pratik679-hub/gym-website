<?php
/**
 * ============================================================
 * UNIVERSAL POWER HOUSE — Delete Member
 * File: backend/api/delete_member.php
 * Method: POST (super_admin only)
 * Body: { id }
 * ============================================================
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/validation.php';
require_once __DIR__ . '/../auth/session.php';

set_cors();
require_admin_auth();

// Only super_admin can delete
if (current_admin()['role'] !== 'super_admin') {
    json_error('Permission denied. Only super admins can delete members.', 403);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_error('Method not allowed.', 405);

$input     = get_input();
$member_id = sanitize_int($input['id'] ?? 0);
if ($member_id <= 0) json_error('Member ID is required.');

$pdo  = get_pdo();
$stmt = $pdo->prepare("SELECT id, name FROM members WHERE id = ? LIMIT 1");
$stmt->execute([$member_id]);
$member = $stmt->fetch();
if (!$member) json_error('Member not found.', 404);

// Check if member has payments — soft delete instead
$stmt = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE member_id = ?");
$stmt->execute([$member_id]);
$payment_count = (int)$stmt->fetchColumn();

if ($payment_count > 0) {
    // Soft-delete: mark as inactive to preserve financial records
    $pdo->prepare("UPDATE members SET status = 'inactive', updated_at = NOW() WHERE id = ?")
        ->execute([$member_id]);
    json_success("Member '{$member['name']}' has been deactivated (has payment history — records preserved).");
} else {
    // Hard delete only if no payments
    $pdo->prepare("DELETE FROM members WHERE id = ?")->execute([$member_id]);
    json_success("Member '{$member['name']}' has been permanently deleted.");
}
