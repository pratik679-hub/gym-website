<?php
require_once __DIR__ . '/../backend/config/db.php';
require_once __DIR__ . '/../backend/auth/session.php';
require_once __DIR__ . '/../backend/utils/admin_layout.php';
require_admin_auth();

$pdo    = get_pdo();
$search = trim($_GET['q']    ?? '');
$month  = trim($_GET['month']?? date('Y-m'));
$page   = max(1,(int)($_GET['page']??1));
$limit  = 25; $offset = ($page-1)*$limit;

$where = ['1=1']; $params = [];
if ($search) { $where[] = '(m.name LIKE ? OR m.phone LIKE ?)'; $s="%$search%"; $params[]=[$s,$s]; $params=$s; $params=[$s,$s]; }
if ($month)  { $where[] = "DATE_FORMAT(py.payment_date,'%Y-%m') = ?"; $params[] = $month; }

// Fix param build
$wParams = [];
if ($search) { $s="%$search%"; $wParams[]=$s; $wParams[]=$s; }
if ($month)  { $wParams[] = $month; }
$whereSQL = '1=1';
if ($search) $whereSQL .= ' AND (m.name LIKE ? OR m.phone LIKE ?)';
if ($month)  $whereSQL .= " AND DATE_FORMAT(py.payment_date,'%Y-%m') = ?";

$cStmt = $pdo->prepare("SELECT COUNT(*) FROM payments py JOIN members m ON m.id=py.member_id WHERE $whereSQL");
$cStmt->execute($wParams);
$total = (int)$cStmt->fetchColumn();
$totalPages = max(1, ceil($total/$limit));

$stmt = $pdo->prepare("
    SELECT py.id,py.amount,py.payment_method,py.payment_date,py.transaction_id,py.status,
           m.name AS mname, m.phone AS mphone,
           pl.plan_name,
           i.invoice_number, i.pdf_path
    FROM payments py
    JOIN members m ON m.id=py.member_id
    LEFT JOIN plans pl ON pl.id=py.plan_id
    LEFT JOIN invoices i ON i.payment_id=py.id
    WHERE $whereSQL
    ORDER BY py.payment_date DESC, py.id DESC
    LIMIT $limit OFFSET $offset
");
$stmt->execute($wParams);
$payments = $stmt->fetchAll();

// Summary
$sStmt = $pdo->prepare("SELECT COALESCE(SUM(py.amount),0) FROM payments py JOIN members m ON m.id=py.member_id WHERE $whereSQL AND py.status='completed'");
$sStmt->execute($wParams);
$month_total = (float)$sStmt->fetchColumn();

$plans = $pdo->query("SELECT id,plan_name,price,duration_months FROM plans WHERE is_active=1 ORDER BY duration_months")->fetchAll();
$all_members = $pdo->query("SELECT id,name,phone FROM members WHERE status='active' ORDER BY name")->fetchAll();

admin_header('payments', 'Payments');
?>

<div class="data-section-header" style="margin-bottom:1rem">
  <h2 style="font-family:var(--font-heading);font-size:1.5rem;color:var(--foreground)">
    Payments <span style="color:var(--primary)">(<?= $total ?>)</span>
    <span style="font-size:1rem;color:var(--muted-foreground);margin-left:.75rem">₹<?= number_format($month_total,0) ?> this period</span>
  </h2>
  <button class="btn btn-primary-sm" onclick="openModal(document.getElementById('add-payment-tpl').innerHTML,'Record Payment')">
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:.9rem;height:.9rem"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
    Record Payment
  </button>
</div>

<form method="GET" class="filter-bar">
  <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search member name or phone…" class="search-input"/>
  <input type="month" name="month" value="<?= htmlspecialchars($month) ?>" class="filter-select"/>
  <button type="submit" class="btn btn-ghost">Filter</button>
  <?php if ($search||$month!==date('Y-m')): ?><a href="/admin/payments.php" class="btn btn-ghost">Clear</a><?php endif; ?>
</form>

<div class="table-wrap">
  <table class="data-table">
    <thead><tr><th>Member</th><th>Plan</th><th>Amount</th><th>Method</th><th>Tx ID</th><th>Date</th><th>Status</th><th>Invoice</th></tr></thead>
    <tbody>
    <?php foreach ($payments as $p): ?>
      <tr>
        <td><div style="font-weight:600"><?= htmlspecialchars($p['mname']) ?></div><div style="font-family:var(--font-mono);font-size:.72rem;color:var(--muted-foreground)"><?= htmlspecialchars($p['mphone']) ?></div></td>
        <td><?= htmlspecialchars($p['plan_name'] ?? '—') ?></td>
        <td style="font-weight:600;color:var(--primary)">₹<?= number_format($p['amount'],2) ?></td>
        <td><span class="badge badge-blue"><?= ucfirst(str_replace('_',' ',$p['payment_method'])) ?></span></td>
        <td style="font-family:var(--font-mono);font-size:.72rem;color:var(--muted-foreground)"><?= $p['transaction_id'] ? htmlspecialchars($p['transaction_id']) : '—' ?></td>
        <td style="font-family:var(--font-mono);font-size:.78rem"><?= $p['payment_date'] ?></td>
        <td><span class="badge <?= $p['status']==='completed'?'badge-green':($p['status']==='pending'?'badge-yellow':'badge-red') ?>"><?= $p['status'] ?></span></td>
        <td><?php if ($p['pdf_path']): ?><a href="/<?= htmlspecialchars($p['pdf_path']) ?>" target="_blank" class="btn btn-ghost btn-sm">↓ <?= $p['invoice_number'] ?></a><?php else: ?>—<?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (empty($payments)): ?><tr class="no-results"><td colspan="8">No payments found</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<?php if ($totalPages > 1): ?>
<div class="pagination">
  <?php for ($i=1;$i<=$totalPages;$i++): ?>
    <a href="?page=<?= $i ?>&q=<?= urlencode($search) ?>&month=<?= urlencode($month) ?>" class="page-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a>
  <?php endfor; ?>
</div>
<?php endif; ?>

<template id="add-payment-tpl">
<form id="add-payment-form-direct" class="form-grid form-grid-2">
  <div class="form-field"><label>Member *</label>
    <select name="member_id" required>
      <option value="">Select member…</option>
      <?php foreach ($all_members as $m): ?><option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['name']) ?> — <?= $m['phone'] ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="form-field"><label>Plan</label>
    <select name="plan_id" id="direct-plan-sel">
      <option value="">No plan</option>
      <?php foreach ($plans as $p): ?><option value="<?= $p['id'] ?>" data-price="<?= $p['price'] ?>">₹<?= number_format($p['price'],0) ?> — <?= htmlspecialchars($p['plan_name']) ?> (<?= $p['duration_months'] ?>mo)</option><?php endforeach; ?>
    </select>
  </div>
  <div class="form-field"><label>Amount (₹) *</label><input name="amount" type="number" id="direct-amount" min="1" step="0.01" required/></div>
  <div class="form-field"><label>Payment Method *</label>
    <select name="payment_method" required><option value="cash">Cash</option><option value="upi">UPI</option><option value="card">Card</option><option value="bank_transfer">Bank Transfer</option><option value="other">Other</option></select>
  </div>
  <div class="form-field"><label>Payment Date *</label><input name="payment_date" type="date" value="<?= date('Y-m-d') ?>" required/></div>
  <div class="form-field"><label>Transaction ID</label><input name="transaction_id" placeholder="Optional"/></div>
  <div class="form-field" style="grid-column:span 2"><label>Notes</label><textarea name="notes" rows="2"></textarea></div>
  <div class="modal-footer" style="grid-column:span 2">
    <button type="button" class="btn btn-ghost" onclick="closeModal()">Cancel</button>
    <button type="submit" class="btn btn-primary-sm">Record & Generate Invoice</button>
  </div>
</form>
<script>
document.getElementById('direct-plan-sel')?.addEventListener('change',function(){
  const opt = this.options[this.selectedIndex];
  const price = opt.dataset.price;
  if (price) document.getElementById('direct-amount').value = price;
});
</script>
</template>
<script>
bindForm('add-payment-form-direct','/backend/api/create_payment.php', res => {
  showToast('Payment recorded! Invoice: ' + res.invoice_number, 'success');
  if (res.invoice_url) setTimeout(()=>window.open(res.invoice_url,'_blank'),600);
  setTimeout(()=>{ closeModal(); location.reload(); },1400);
});
</script>
<?php admin_footer(); ?>
