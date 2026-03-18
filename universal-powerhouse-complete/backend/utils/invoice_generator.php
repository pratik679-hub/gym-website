<?php
/**
 * ============================================================
 * UNIVERSAL POWER HOUSE — Invoice Generator
 * File: backend/utils/invoice_generator.php
 * ============================================================
 * Generates a styled HTML invoice (printable as PDF via browser).
 * For server-side PDF: install wkhtmltopdf or mPDF on VPS.
 * On shared hosting (Hostinger), HTML invoice is fully sufficient.
 * ============================================================
 */

require_once __DIR__ . '/../config/db.php';

/**
 * Generate invoice number: UPH-YYYY-XXXXXX
 */
function generate_invoice_number(): string {
    $pdo = get_pdo();
    $year = date('Y');
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM invoices WHERE YEAR(created_at) = ?"
    );
    $stmt->execute([$year]);
    $count = (int)$stmt->fetchColumn() + 1;
    return sprintf('UPH-%s-%05d', $year, $count);
}

/**
 * Create invoice record for a payment
 * @return array ['invoice_id', 'invoice_number', 'html_path']
 */
function create_invoice(int $payment_id): array {
    $pdo = get_pdo();

    // Fetch payment + member + plan details
    $stmt = $pdo->prepare("
        SELECT
            p.id            AS payment_id,
            p.amount,
            p.payment_method,
            p.payment_date,
            p.transaction_id,
            p.notes         AS payment_notes,
            m.id            AS member_id,
            m.name          AS member_name,
            m.phone         AS member_phone,
            m.email         AS member_email,
            pl.plan_name,
            pl.duration_months
        FROM payments p
        JOIN members m  ON m.id  = p.member_id
        LEFT JOIN plans pl ON pl.id = p.plan_id
        WHERE p.id = ?
        LIMIT 1
    ");
    $stmt->execute([$payment_id]);
    $data = $stmt->fetch();

    if (!$data) {
        throw new RuntimeException("Payment #$payment_id not found.");
    }

    // Check if invoice already exists
    $stmt = $pdo->prepare("SELECT id, invoice_number, pdf_path FROM invoices WHERE payment_id = ? LIMIT 1");
    $stmt->execute([$payment_id]);
    $existing = $stmt->fetch();
    if ($existing) {
        return [
            'invoice_id'     => $existing['id'],
            'invoice_number' => $existing['invoice_number'],
            'html_path'      => $existing['pdf_path'],
        ];
    }

    $invoice_number = generate_invoice_number();
    $tax_amount     = round($data['amount'] * TAX_RATE, 2);
    $total_amount   = round($data['amount'] + $tax_amount, 2);

    // Generate HTML invoice file
    $html_filename = $invoice_number . '.html';
    $html_path     = INVOICE_DIR . $html_filename;
    $html_web_path = 'assets/invoices/' . $html_filename;

    $html = render_invoice_html([
        'invoice_number'  => $invoice_number,
        'payment_date'    => $data['payment_date'],
        'member_name'     => $data['member_name'],
        'member_phone'    => $data['member_phone'],
        'member_email'     => $data['member_email'],
        'member_email_html'=> $data['member_email'] ? '<p>✉ ' . htmlspecialchars($data['member_email']) . '</p>' : '',
        'plan_name'       => $data['plan_name'] ?? 'General',
        'duration_months' => $data['duration_months'] ?? 1,
        'payment_method'  => ucfirst(str_replace('_', ' ', $data['payment_method'])),
        'transaction_id'  => $data['transaction_id'],
        'amount'          => $data['amount'],
        'tax_amount'      => $tax_amount,
        'total_amount'    => $total_amount,
    ]);

    file_put_contents($html_path, $html);

    // Save to database
    $stmt = $pdo->prepare("
        INSERT INTO invoices
            (invoice_number, member_id, payment_id, amount, tax_amount, total_amount, pdf_path)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $invoice_number,
        $data['member_id'],
        $payment_id,
        $data['amount'],
        $tax_amount,
        $total_amount,
        $html_web_path,
    ]);

    return [
        'invoice_id'     => $pdo->lastInsertId(),
        'invoice_number' => $invoice_number,
        'html_path'      => $html_web_path,
    ];
}

/**
 * Render the invoice HTML template
 */
function render_invoice_html(array $d): string {
    $tax_row = $d['tax_amount'] > 0
        ? "<tr><td>Tax (" . (TAX_RATE * 100) . "%)</td><td>₹" . number_format($d['tax_amount'], 2) . "</td></tr>"
        : '';

    $tx_row = !empty($d['transaction_id'])
        ? "<tr><th>Transaction ID</th><td>{$d['transaction_id']}</td></tr>"
        : '';

    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Invoice {$d['invoice_number']} — Universal Power House</title>
<style>
  @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap');
  *{box-sizing:border-box;margin:0;padding:0}
  body{font-family:'Outfit',sans-serif;background:#f4f4f4;color:#1a1a1a;padding:2rem}
  .invoice-wrap{max-width:740px;margin:0 auto;background:#fff;border-radius:8px;box-shadow:0 2px 20px rgba(0,0,0,.1);overflow:hidden}
  .inv-header{background:#0d0d0d;color:#fff;padding:2rem 2.5rem;display:flex;justify-content:space-between;align-items:flex-start}
  .gym-name .line1{font-size:1.75rem;font-weight:700;letter-spacing:.05em}
  .gym-name .line2{color:#ff6600;font-size:1.75rem;font-weight:700;letter-spacing:.05em}
  .gym-address{font-size:.8rem;color:rgba(255,255,255,.6);margin-top:.5rem;line-height:1.5}
  .inv-meta{text-align:right}
  .inv-meta .inv-label{font-size:.7rem;text-transform:uppercase;letter-spacing:.15em;color:rgba(255,255,255,.5)}
  .inv-meta .inv-number{font-size:1.5rem;font-weight:700;color:#ff6600;margin-top:.25rem}
  .inv-meta .inv-date{font-size:.85rem;color:rgba(255,255,255,.7);margin-top:.25rem}
  .inv-body{padding:2rem 2.5rem}
  .bill-to{margin-bottom:2rem}
  .bill-to h3{font-size:.7rem;text-transform:uppercase;letter-spacing:.15em;color:#999;margin-bottom:.75rem}
  .bill-to .member-name{font-size:1.25rem;font-weight:600}
  .bill-to p{font-size:.875rem;color:#666;margin-top:.25rem}
  .items-table{width:100%;border-collapse:collapse;margin-bottom:1.5rem}
  .items-table th{text-align:left;font-size:.7rem;text-transform:uppercase;letter-spacing:.1em;color:#999;border-bottom:2px solid #eee;padding:.75rem 0;font-weight:600}
  .items-table td{padding:.875rem 0;border-bottom:1px solid #f0f0f0;font-size:.9rem;vertical-align:top}
  .items-table td:last-child{text-align:right;font-weight:500}
  .items-table th:last-child{text-align:right}
  .totals-wrap{display:flex;justify-content:flex-end;margin-bottom:2rem}
  .totals-table{width:280px;border-collapse:collapse}
  .totals-table tr td{padding:.5rem 0;font-size:.9rem;color:#444}
  .totals-table tr td:last-child{text-align:right;font-weight:500}
  .totals-table .total-row{border-top:2px solid #0d0d0d;margin-top:.25rem}
  .totals-table .total-row td{font-size:1.1rem;font-weight:700;color:#0d0d0d;padding-top:.75rem}
  .payment-info{background:#f9f9f9;border-radius:6px;padding:1.25rem 1.5rem;margin-bottom:2rem}
  .payment-info h3{font-size:.7rem;text-transform:uppercase;letter-spacing:.15em;color:#999;margin-bottom:.75rem;font-weight:600}
  .payment-info table{width:100%;border-collapse:collapse}
  .payment-info table th{text-align:left;font-size:.8rem;color:#666;padding:.35rem 0;font-weight:500;width:40%}
  .payment-info table td{font-size:.85rem;color:#333;padding:.35rem 0;font-weight:500}
  .paid-badge{display:inline-block;background:#d4edda;color:#155724;font-size:.75rem;font-weight:700;padding:.35rem .875rem;border-radius:20px;text-transform:uppercase;letter-spacing:.1em;margin-bottom:1.5rem}
  .inv-footer{border-top:1px solid #eee;padding:1.5rem 2.5rem;display:flex;justify-content:space-between;align-items:center;background:#fafafa}
  .inv-footer p{font-size:.8rem;color:#999}
  .inv-footer .contact{font-size:.8rem;color:#666;text-align:right}
  @media print{body{background:#fff;padding:0}.invoice-wrap{box-shadow:none;border-radius:0}}
</style>
</head>
<body>
<div class="invoice-wrap">
  <div class="inv-header">
    <div>
      <div class="gym-name">
        <div class="line1">UNIVERSAL</div>
        <div class="line2">POWER HOUSE</div>
      </div>
      <div class="gym-address">
        First Floor, Millennium Plaza, Plot No 404<br>
        Sector 24, Ulwe, Navi Mumbai — 410206<br>
        📞 +91 88794 22674
      </div>
    </div>
    <div class="inv-meta">
      <div class="inv-label">Invoice</div>
      <div class="inv-number">{$d['invoice_number']}</div>
      <div class="inv-date">Date: {$d['payment_date']}</div>
    </div>
  </div>

  <div class="inv-body">
    <div class="bill-to">
      <h3>Bill To</h3>
      <div class="member-name">{$d['member_name']}</div>
      <p>📞 {$d['member_phone']}</p>
      {$d['member_email_html']}
    </div>

    <span class="paid-badge">✓ Payment Received</span>

    <table class="items-table">
      <thead>
        <tr>
          <th>Description</th>
          <th>Duration</th>
          <th>Amount</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>{$d['plan_name']} Membership</td>
          <td>{$d['duration_months']} Month(s)</td>
          <td>₹{$d['amount']}</td>
        </tr>
      </tbody>
    </table>

    <div class="totals-wrap">
      <table class="totals-table">
        <tr><td>Subtotal</td><td>₹{$d['amount']}</td></tr>
        {$tax_row}
        <tr class="total-row"><td><strong>Total</strong></td><td><strong>₹{$d['total_amount']}</strong></td></tr>
      </table>
    </div>

    <div class="payment-info">
      <h3>Payment Details</h3>
      <table>
        <tr><th>Method</th><td>{$d['payment_method']}</td></tr>
        {$tx_row}
        <tr><th>Status</th><td>Paid</td></tr>
      </table>
    </div>
  </div>

  <div class="inv-footer">
    <p>Thank you for being a valued member of Universal Power House!</p>
    <div class="contact">
      info@universalpowerhouse.com<br>
      www.universalpowerhouse.com
    </div>
  </div>
</div>
<script>
  // Auto-print dialog when opened directly
  if (window.location.search.includes('print=1')) window.print();
</script>
</body>
</html>
HTML;
}
