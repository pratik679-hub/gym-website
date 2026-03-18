<?php
require_once __DIR__ . '/../backend/config/db.php';
require_once __DIR__ . '/../backend/auth/session.php';
require_member_auth();

$pdo  = get_pdo();
$mid  = current_member()['id'];
$page = max(1,(int)($_GET['page']??1));
$limit=20; $offset=($page-1)*$limit;

$cStmt=$pdo->prepare("SELECT COUNT(*) FROM payments WHERE member_id=?"); $cStmt->execute([$mid]);
$total=(int)$cStmt->fetchColumn();
$totalPages=max(1,ceil($total/$limit));

$stmt=$pdo->prepare("
    SELECT py.id,py.amount,py.payment_method,py.payment_date,py.status,
           pl.plan_name, i.invoice_number, i.pdf_path, i.total_amount
    FROM payments py
    LEFT JOIN plans pl ON pl.id=py.plan_id
    LEFT JOIN invoices i ON i.payment_id=py.id
    WHERE py.member_id=?
    ORDER BY py.payment_date DESC
    LIMIT $limit OFFSET $offset
");
$stmt->execute([$mid]);
$payments=$stmt->fetchAll();

$totalSpent=$pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE member_id=? AND status='completed'");
$totalSpent->execute([$mid]);
$spent=(float)$totalSpent->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>My Payments — Universal Power House</title>
<meta name="robots" content="noindex,nofollow"/>
<link rel="stylesheet" href="/assets/css/style.css"/>
<link rel="stylesheet" href="/assets/css/admin.css"/>
</head>
<body class="member-body">
<nav id="navbar" class="scrolled">
  <div class="nav-inner">
    <a href="/member/dashboard.php" class="nav-logo"><span class="line1">UNIVERSAL</span><span class="line2">POWER HOUSE</span></a>
    <div style="display:flex;gap:.75rem">
      <a href="/member/dashboard.php" class="btn btn-ghost btn-sm">← Dashboard</a>
      <a href="/backend/auth/logout.php?type=member" class="btn btn-ghost btn-sm">Logout</a>
    </div>
  </div>
</nav>
<div class="member-layout" style="padding-top:6rem">
  <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.75rem;margin-bottom:1.5rem">
    <h1 style="font-family:var(--font-heading);font-size:2rem;color:var(--foreground)">Payments &amp; Invoices</h1>
    <div class="glass-card" style="padding:.75rem 1.25rem">
      <span style="font-family:var(--font-mono);font-size:.7rem;color:var(--muted-foreground)">TOTAL PAID: </span>
      <span style="font-family:var(--font-heading);font-size:1.5rem;color:var(--primary)">₹<?= number_format($spent,0) ?></span>
    </div>
  </div>

  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Plan</th><th>Amount</th><th>Method</th><th>Date</th><th>Status</th><th>Invoice</th></tr></thead>
      <tbody>
      <?php foreach ($payments as $p): ?>
        <tr>
          <td><?= htmlspecialchars($p['plan_name'] ?? '—') ?></td>
          <td style="font-weight:600;color:var(--primary)">₹<?= number_format($p['amount'],2) ?></td>
          <td><span class="badge badge-blue"><?= ucfirst(str_replace('_',' ',$p['payment_method'])) ?></span></td>
          <td style="font-family:var(--font-mono);font-size:.8rem"><?= $p['payment_date'] ?></td>
          <td><span class="badge <?= $p['status']==='completed'?'badge-green':($p['status']==='pending'?'badge-yellow':'badge-red') ?>"><?= $p['status'] ?></span></td>
          <td>
            <?php if ($p['pdf_path']): ?>
              <div style="display:flex;gap:.375rem">
                <a href="/<?= htmlspecialchars($p['pdf_path']) ?>" target="_blank" class="btn btn-ghost btn-sm">↓ <?= htmlspecialchars($p['invoice_number']) ?></a>
                <a href="/<?= htmlspecialchars($p['pdf_path']) ?>?print=1" target="_blank" class="btn btn-ghost btn-sm">🖨</a>
              </div>
            <?php else: ?>—<?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($payments)): ?><tr class="no-results"><td colspan="6">No payments recorded yet</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($totalPages>1): ?>
  <div class="pagination">
    <?php for($i=1;$i<=$totalPages;$i++): ?><a href="?page=<?=$i?>" class="page-btn <?=$i===$page?'active':''?>"><?=$i?></a><?php endfor; ?>
  </div>
  <?php endif; ?>
</div>
</body>
</html>
