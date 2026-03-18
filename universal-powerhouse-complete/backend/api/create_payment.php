<?php
/**
 * ============================================================
 * UNIVERSAL POWER HOUSE — Record Payment & Generate Invoice
 * File: backend/api/create_payment.php
 * Method: POST (admin only)
 * Body: { member_id, plan_id, amount, payment_method, payment_date,
 *         transaction_id?, period_start?, period_end?, notes? }
 * ============================================================
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/validation.php';
require_once __DIR__ . '/../utils/invoice_generator.php';
require_once __DIR__ . '/../auth/session.php';

set_cors();
require_admin_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_error('Method not allowed.', 405);

$input = get_input();

$missing = validate_required($input, ['member_id', 'amount', 'payment_method', 'payment_date']);
if ($missing) json_error("Field '$missing' is required.");

$member_id     = sanitize_int($input['member_id']);
$plan_id       = sanitize_int($input['plan_id']       ?? 0);
$amount        = sanitize_float($input['amount']);
$method        = sanitize($input['payment_method'],    20);
$pay_date      = sanitize($input['payment_date'],      10);
$tx_id         = sanitize($input['transaction_id']  ?? '', 100);
$period_start  = sanitize($input['period_start']    ?? '', 10);
$period_end    = sanitize($input['period_end']       ?? '', 10);
$notes         = sanitize($input['notes']            ?? '', 1000);

$allowed_methods = ['cash','upi','card','bank_transfer','other'];

if ($member_id <= 0)  json_error('Invalid member ID.');
if ($amount <= 0)     json_error('Amount must be greater than 0.');
if (!validate_date($pay_date)) json_error('Invalid payment date (expected YYYY-MM-DD).');
if (!validate_enum($method, $allowed_methods)) json_error('Invalid payment method.');

$pdo = get_pdo();

// Verify member exists
$stmt = $pdo->prepare("SELECT id, name FROM members WHERE id = ? LIMIT 1");
$stmt->execute([$member_id]);
if (!$stmt->fetch()) json_error('Member not found.', 404);

// Verify plan exists
$plan = null;
if ($plan_id > 0) {
    $stmt = $pdo->prepare("SELECT id, duration_months, plan_name FROM plans WHERE id = ? LIMIT 1");
    $stmt->execute([$plan_id]);
    $plan = $stmt->fetch();
    if (!$plan) json_error('Plan not found.', 404);
}

try {
    $pdo->beginTransaction();

    // Record payment
    $stmt = $pdo->prepare("
        INSERT INTO payments
            (member_id, plan_id, amount, payment_method, transaction_id,
             payment_date, period_start, period_end, status, notes, recorded_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'completed', ?, ?)
    ");
    $stmt->execute([
        $member_id,
        $plan_id ?: null,
        $amount,
        $method,
        $tx_id ?: null,
        $pay_date,
        $period_start ?: null,
        $period_end   ?: null,
        $notes ?: null,
        current_admin()['id'],
    ]);
    $payment_id = (int)$pdo->lastInsertId();

    // Activate member plan
    if ($plan) {
        // Expire any existing active plan
        $pdo->prepare("
            UPDATE member_plans SET status = 'expired', updated_at = NOW()
            WHERE member_id = ? AND status = 'active'
        ")->execute([$member_id]);

        $start = $period_start ?: $pay_date;
        $end   = $period_end   ?: date('Y-m-d',
                    strtotime("+{$plan['duration_months']} months", strtotime($start)));

        $pdo->prepare("
            INSERT INTO member_plans
                (member_id, plan_id, start_date, end_date, status, assigned_by)
            VALUES (?, ?, ?, ?, 'active', ?)
        ")->execute([$member_id, $plan_id, $start, $end, current_admin()['id']]);

        // Keep member status active
        $pdo->prepare("UPDATE members SET status = 'active' WHERE id = ?")
            ->execute([$member_id]);
    }

    // Generate invoice
    $invoice = create_invoice($payment_id);

    $pdo->commit();

    json_success('Payment recorded and invoice generated.', [
        'payment_id'     => $payment_id,
        'invoice_id'     => $invoice['invoice_id'],
        'invoice_number' => $invoice['invoice_number'],
        'invoice_url'    => '/' . $invoice['html_path'],
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    json_error('Transaction failed: ' . $e->getMessage(), 500);
}
