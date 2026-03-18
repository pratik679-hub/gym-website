<?php
/**
 * ============================================================
 * UNIVERSAL POWER HOUSE — Mark Attendance
 * File: backend/api/mark_attendance.php
 * Method: POST (admin only)
 * Body: { member_id, date, check_in_time?, status?, notes? }
 *       OR { members: [id, id, ...], date, status } (bulk)
 * ============================================================
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/validation.php';
require_once __DIR__ . '/../auth/session.php';

set_cors();
require_admin_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_error('Method not allowed.', 405);

$input  = get_input();
$date   = sanitize($input['date'] ?? date('Y-m-d'), 10);
$status = sanitize($input['status'] ?? 'present', 10);
$notes  = sanitize($input['notes'] ?? '', 255);

if (!validate_date($date))      json_error('Invalid date.');
if (!validate_enum($status, ['present','absent','late'])) json_error('Invalid status value.');

$admin_id = current_admin()['id'];
$pdo      = get_pdo();

// ── Bulk mode ────────────────────────────────────────────────
if (!empty($input['members']) && is_array($input['members'])) {
    $ids = array_filter(array_map('intval', $input['members']));
    if (empty($ids)) json_error('No valid member IDs provided.');

    $inserted = 0;
    $updated  = 0;
    $check_in = date('H:i:s');

    foreach ($ids as $mid) {
        // UPSERT — update if already marked today
        $stmt = $pdo->prepare("
            INSERT INTO attendance (member_id, date, check_in_time, status, marked_by, notes)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                check_in_time = VALUES(check_in_time),
                status = VALUES(status),
                marked_by = VALUES(marked_by),
                notes = VALUES(notes)
        ");
        $stmt->execute([$mid, $date, $check_in, $status, $admin_id, $notes ?: null]);
        if ($pdo->lastInsertId()) $inserted++;
        else $updated++;
    }
    json_success('Bulk attendance marked.', [
        'inserted' => $inserted,
        'updated'  => $updated,
        'date'     => $date,
    ]);
}

// ── Single mode ──────────────────────────────────────────────
$member_id  = sanitize_int($input['member_id'] ?? 0);
$check_in   = sanitize($input['check_in_time'] ?? date('H:i:s'), 8);
$check_out  = sanitize($input['check_out_time'] ?? '', 8);

if ($member_id <= 0) json_error('member_id is required.');

$stmt = $pdo->prepare("SELECT id FROM members WHERE id = ? LIMIT 1");
$stmt->execute([$member_id]);
if (!$stmt->fetch()) json_error('Member not found.', 404);

$stmt = $pdo->prepare("
    INSERT INTO attendance (member_id, date, check_in_time, check_out_time, status, marked_by, notes)
    VALUES (?, ?, ?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE
        check_in_time  = VALUES(check_in_time),
        check_out_time = VALUES(check_out_time),
        status         = VALUES(status),
        marked_by      = VALUES(marked_by),
        notes          = VALUES(notes)
");
$stmt->execute([
    $member_id, $date, $check_in,
    $check_out ?: null, $status, $admin_id, $notes ?: null,
]);

json_success('Attendance marked.', [
    'member_id' => $member_id,
    'date'      => $date,
    'status'    => $status,
]);
