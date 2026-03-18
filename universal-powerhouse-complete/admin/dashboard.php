<?php
require_once __DIR__ . '/../backend/config/db.php';
require_once __DIR__ . '/../backend/auth/session.php';
require_once __DIR__ . '/../backend/utils/admin_layout.php';
require_once __DIR__ . '/../backend/utils/validation.php';
require_admin_auth();

$pdo = get_pdo();

// Stats
$active_members = (int)$pdo->query("SELECT COUNT(*) FROM members WHERE status='active'")->fetchColumn();
$new_leads      = (int)$pdo->query("SELECT COUNT(*) FROM leads WHERE status='new'")->fetchColumn();
$unread_msgs    = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status='unread'")->fetchColumn();

$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE MONTH(payment_date)=MONTH(NOW()) AND YEAR(payment_date)=YEAR(NOW()) AND status='completed'");
$stmt->execute();
$month_revenue = (float)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE date=CURDATE() AND status='present'");
$stmt->execute();
$today_att = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM member_plans WHERE status='active' AND end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 7 DAY)");
$stmt->execute();
$expiring = (int)$stmt->fetchColumn();

// Recent data
$recent_members = $pdo->query("
    SELECT m.id,m.name,m.phone,m.status,p.plan_name,mp.end_date
    FROM members m
    LEFT JOIN member_plans mp ON mp.member_id=m.id AND mp.status='active'
    LEFT JOIN plans p ON p.id=mp.plan_id
    ORDER BY m.created_at DESC LIMIT 7
")->fetchAll();

$recent_payments = $pdo->query("
    SELECT py.amount,py.payment_method,py.payment_date,m.name AS mname,
           pl.plan_name,i.invoice_number,i.pdf_path
    FROM payments py
    JOIN members m ON m.id=py.member_id
    LEFT JOIN plans pl ON pl.id=py.plan_id
    LEFT JOIN invoices i ON i.payment_id=py.id
    ORDER BY py.created_at DESC LIMIT 6
")->fetchAll();

$recent_leads = $pdo->query("
    SELECT id,name,phone,fitness_goal,status,created_at
    FROM leads ORDER BY created_at DESC LIMIT 6
")->fetchAll();

admin_header('dashboard', 'Dashboard');
?>

<!-- Stat cards -->
<div class="stat-cards">
  <div class="stat-card">
    <div class="stat-card-icon"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg></div>
    <div class="stat-card-value"><?= $active_members ?></div>
    <div class="stat-card-label">Active Members</div>
    <div class="stat-card-glow"></div>
  </div>
  <div class="stat-card">
    <div class="stat-card-icon"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg></div>
    <div class="stat-card-value">₹<?= number_format($month_revenue,0) ?></div>
    <div class="stat-card-label">Month Revenue</div>
    <div class="stat-card-glow"></div>
  </div>
  <div class="stat-card">
    <div class="stat-card-icon"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg></div>
    <div class="stat-card-value"><?= $today_att ?></div>
    <div class="stat-card-label">Today's Attendance</div>
    <div class="stat-card-glow"></div>
  </div>
  <div class="stat-card">
    <div class="stat-card-icon"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg></div>
    <div class="stat-card-value"><?= $new_leads ?></div>
    <div class="stat-card-label">New Leads</div>
    <div class="stat-card-glow"></div>
  </div>
</div>

<?php if ($expiring > 0): ?>
<div class="alert alert-warn" style="margin-bottom:1.25rem">
  ⚠️ <strong><?= $expiring ?> membership(s)</strong> expire within 7 days.
  <a href="/admin/members.php" style="color:var(--primary);margin-left:.5rem;font-weight:600">View →</a>
</div>
<?php endif; ?>
<?php if ($unread_msgs > 0): ?>
<div class="alert alert-info" style="margin-bottom:1.25rem">
  💬 <strong><?= $unread_msgs ?> unread contact message(s)</strong> waiting for reply.
</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem;margin-bottom:1.25rem">
  <!-- Recent Members -->
  <div class="data-section">
    <div class="data-section-header">
      <h2>Recent Members</h2>
      <a href="/admin/members.php" class="btn btn-ghost btn-sm">View All</a>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Name</th><th>Phone</th><th>Plan</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($recent_members as $m): ?>
          <tr>
            <td><a href="/admin/members.php?id=<?= $m['id'] ?>" style="color:var(--primary)"><?= htmlspecialchars($m['name']) ?></a></td>
            <td style="font-family:var(--font-mono);font-size:.75rem"><?= htmlspecialchars($m['phone']) ?></td>
            <td><?= htmlspecialchars($m['plan_name'] ?? '—') ?></td>
            <td><span class="badge <?= $m['status']==='active'?'badge-green':($m['status']==='expired'?'badge-red':'badge-gray') ?>"><?= $m['status'] ?></span></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($recent_members)): ?><tr class="no-results"><td colspan="4">No members yet</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Recent Leads -->
  <div class="data-section">
    <div class="data-section-header">
      <h2>Recent Leads</h2>
      <a href="/admin/leads.php" class="btn btn-ghost btn-sm">View All</a>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Name</th><th>Phone</th><th>Goal</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($recent_leads as $l): ?>
          <tr>
            <td><?= htmlspecialchars($l['name']) ?></td>
            <td style="font-family:var(--font-mono);font-size:.75rem"><?= htmlspecialchars($l['phone']) ?></td>
            <td><?= ucfirst(str_replace('_',' ',$l['fitness_goal'] ?? '')) ?></td>
            <td><span class="badge <?= $l['status']==='new'?'badge-orange':($l['status']==='converted'?'badge-green':'badge-gray') ?>"><?= $l['status'] ?></span></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($recent_leads)): ?><tr class="no-results"><td colspan="4">No leads yet</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Recent Payments -->
<div class="data-section">
  <div class="data-section-header">
    <h2>Recent Payments</h2>
    <a href="/admin/payments.php" class="btn btn-ghost btn-sm">View All</a>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Member</th><th>Plan</th><th>Amount</th><th>Method</th><th>Date</th><th>Invoice</th></tr></thead>
      <tbody>
      <?php foreach ($recent_payments as $p): ?>
        <tr>
          <td><?= htmlspecialchars($p['mname']) ?></td>
          <td><?= htmlspecialchars($p['plan_name'] ?? '—') ?></td>
          <td style="color:var(--primary);font-weight:600">₹<?= number_format($p['amount'],2) ?></td>
          <td><?= ucfirst(str_replace('_',' ',$p['payment_method'])) ?></td>
          <td style="font-family:var(--font-mono);font-size:.75rem"><?= $p['payment_date'] ?></td>
          <td><?php if ($p['pdf_path']): ?><a href="/<?= htmlspecialchars($p['pdf_path']) ?>" target="_blank" class="btn btn-ghost btn-sm">↓ View</a><?php else: ?>—<?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($recent_payments)): ?><tr class="no-results"><td colspan="6">No payments yet</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php admin_footer(); ?>
