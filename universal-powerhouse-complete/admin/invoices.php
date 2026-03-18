<?php
require_once __DIR__ . '/../backend/config/db.php';
require_once __DIR__ . '/../backend/auth/session.php';
require_once __DIR__ . '/../backend/utils/admin_layout.php';
require_admin_auth();

$pdo    = get_pdo();
$search = trim($_GET['q']    ?? '');
$page   = max(1,(int)($_GET['page']??1));
$limit  = 25; $offset = ($page-1)*$limit;

$where = ['1=1']; $params = [];
if ($search) { $where[] = '(m.name LIKE ? OR i.invoice_number LIKE ? OR m.phone LIKE ?)'; $s="%$search%"; $params=[$s,$s,$s]; }
$whereSQL = implode(' AND ',$where);

$cStmt = $pdo->prepare("SELECT COUNT(*) FROM invoices i JOIN members m ON m.id=i.member_id WHERE $whereSQL"); $cStmt->execute($params);
$total = (int)$cStmt->fetchColumn();
$totalPages = max(1,ceil($total/$limit));

$stmt = $pdo->prepare("
    SELECT i.id,i.invoice_number,i.amount,i.tax_amount,i.total_amount,i.pdf_path,i.created_at,
           m.name AS mname, m.phone AS mphone,
           pl.plan_name, py.payment_method, py.payment_date
    FROM invoices i
    JOIN members m ON m.id=i.member_id
    JOIN payments py ON py.id=i.payment_id
    LEFT JOIN plans pl ON pl.id=py.plan_id
    WHERE $whereSQL
    ORDER BY i.created_at DESC
    LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
$invoices = $stmt->fetchAll();

admin_header('invoices','Invoices');
?>

<div class="data-section-header" style="margin-bottom:1rem">
  <h2 style="font-family:var(--font-heading);font-size:1.5rem;color:var(--foreground)">Invoices <span style="color:var(--primary)">(<?= $total ?>)</span></h2>
</div>

<form method="GET" class="filter-bar">
  <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search by member, phone, or invoice #…" class="search-input"/>
  <button type="submit" class="btn btn-ghost">Search</button>
  <?php if ($search): ?><a href="/admin/invoices.php" class="btn btn-ghost">Clear</a><?php endif; ?>
</form>

<div class="table-wrap">
  <table class="data-table" id="main-table">
    <thead><tr><th>Invoice #</th><th>Member</th><th>Plan</th><th>Amount</th><th>Total</th><th>Method</th><th>Date</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach ($invoices as $inv): ?>
      <tr>
        <td style="font-family:var(--font-mono);color:var(--primary);font-size:.8rem"><?= htmlspecialchars($inv['invoice_number']) ?></td>
        <td><div style="font-weight:600"><?= htmlspecialchars($inv['mname']) ?></div><div style="font-family:var(--font-mono);font-size:.72rem;color:var(--muted-foreground)"><?= htmlspecialchars($inv['mphone']) ?></div></td>
        <td><?= htmlspecialchars($inv['plan_name'] ?? '—') ?></td>
        <td>₹<?= number_format($inv['amount'],2) ?></td>
        <td style="font-weight:600;color:var(--primary)">₹<?= number_format($inv['total_amount'],2) ?></td>
        <td><span class="badge badge-blue"><?= ucfirst(str_replace('_',' ',$inv['payment_method'])) ?></span></td>
        <td style="font-family:var(--font-mono);font-size:.78rem"><?= $inv['payment_date'] ?></td>
        <td>
          <?php if ($inv['pdf_path']): ?>
            <div style="display:flex;gap:.375rem">
              <a href="/<?= htmlspecialchars($inv['pdf_path']) ?>" target="_blank" class="btn btn-ghost btn-sm">↓ View</a>
              <a href="/<?= htmlspecialchars($inv['pdf_path']) ?>?print=1" target="_blank" class="btn btn-ghost btn-sm">🖨 Print</a>
            </div>
          <?php else: ?>—<?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (empty($invoices)): ?><tr class="no-results"><td colspan="8">No invoices yet. Record a payment to auto-generate.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<?php if ($totalPages > 1): ?>
<div class="pagination">
  <?php for ($i=1;$i<=$totalPages;$i++): ?>
    <a href="?page=<?= $i ?>&q=<?= urlencode($search) ?>" class="page-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a>
  <?php endfor; ?>
</div>
<?php endif; ?>

<?php admin_footer(); ?>
