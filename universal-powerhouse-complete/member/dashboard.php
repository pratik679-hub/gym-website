<?php
require_once __DIR__ . '/../backend/config/db.php';
require_once __DIR__ . '/../backend/auth/session.php';
require_member_auth();

$pdo = get_pdo();
$mid = current_member()['id'];

$member = $pdo->prepare("SELECT m.*,t.name AS trainer_name FROM members m LEFT JOIN trainers t ON t.id=m.assigned_trainer WHERE m.id=? LIMIT 1");
$member->execute([$mid]);
$member = $member->fetch();

$plan_stmt = $pdo->prepare("SELECT mp.*,p.plan_name,p.price,p.duration_months FROM member_plans mp JOIN plans p ON p.id=mp.plan_id WHERE mp.member_id=? AND mp.status='active' ORDER BY mp.end_date DESC LIMIT 1");
$plan_stmt->execute([$mid]);
$plan = $plan_stmt->fetch();

$days_left = $plan ? max(0,(int)ceil((strtotime($plan['end_date'])-time())/86400)) : 0;

$att_stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE member_id=? AND status='present' AND MONTH(date)=MONTH(NOW()) AND YEAR(date)=YEAR(NOW())");
$att_stmt->execute([$mid]);
$att_this_month = (int)$att_stmt->fetchColumn();

$pay_stmt = $pdo->prepare("SELECT py.*,pl.plan_name,i.invoice_number,i.pdf_path FROM payments py LEFT JOIN plans pl ON pl.id=py.plan_id LEFT JOIN invoices i ON i.payment_id=py.id WHERE py.member_id=? ORDER BY py.payment_date DESC LIMIT 5");
$pay_stmt->execute([$mid]);
$payments = $pay_stmt->fetchAll();

$recent_att = $pdo->prepare("SELECT date,check_in_time,status FROM attendance WHERE member_id=? ORDER BY date DESC LIMIT 10");
$recent_att->execute([$mid]);
$recent_att = $recent_att->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>My Dashboard — Universal Power House</title>
<meta name="robots" content="noindex,nofollow"/>
<link rel="stylesheet" href="/assets/css/style.css"/>
<link rel="stylesheet" href="/assets/css/admin.css"/>
</head>
<body class="member-body">

<nav id="navbar" class="scrolled">
  <div class="nav-inner">
    <a href="/" class="nav-logo"><span class="line1">UNIVERSAL</span><span class="line2">POWER HOUSE</span></a>
    <div style="display:flex;align-items:center;gap:1rem">
      <span style="font-family:var(--font-display);font-size:.85rem;color:var(--muted-foreground)">Hello, <?= htmlspecialchars($member['name']) ?></span>
      <a href="/backend/auth/logout.php?type=member" class="btn btn-ghost btn-sm">Logout</a>
    </div>
  </div>
</nav>

<div class="member-layout" style="padding-top:6rem">

  <?php if ($plan && $days_left <= 7): ?>
  <div class="alert alert-warn" style="margin-bottom:1.5rem">
    ⚠️ Your membership expires in <strong><?= $days_left ?> day(s)</strong> on <?= $plan['end_date'] ?>. Contact us to renew!
    <a href="https://wa.me/918879422674?text=Hi!+I+need+to+renew+my+membership." target="_blank" style="color:var(--primary);margin-left:.5rem">Renew via WhatsApp →</a>
  </div>
  <?php endif; ?>
  <?php if (!$plan): ?>
  <div class="alert alert-warn" style="margin-bottom:1.5rem">
    No active membership. <a href="/plans.html" style="color:var(--primary)">View plans →</a> or <a href="https://wa.me/918879422674" target="_blank" style="color:var(--primary)">contact us</a>.
  </div>
  <?php endif; ?>

  <!-- Plan card -->
  <div class="glass-card member-plan-card">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.75rem">
      <div>
        <div style="font-family:var(--font-mono);font-size:.7rem;text-transform:uppercase;letter-spacing:.15em;color:var(--primary);margin-bottom:.25rem">Current Plan</div>
        <div style="font-family:var(--font-heading);font-size:1.75rem;color:var(--foreground)"><?= $plan ? htmlspecialchars($plan['plan_name']) : 'No Active Plan' ?></div>
      </div>
      <?php if ($plan): ?>
        <span class="badge badge-green" style="font-size:.75rem">Active</span>
      <?php else: ?>
        <span class="badge badge-red">Inactive</span>
      <?php endif; ?>
    </div>
    <?php if ($plan): ?>
    <div class="plan-meta-grid">
      <div class="plan-meta-item"><div class="val"><?= $days_left ?></div><div class="lbl">Days Left</div></div>
      <div class="plan-meta-item"><div class="val"><?= $att_this_month ?></div><div class="lbl">This Month</div></div>
      <div class="plan-meta-item"><div class="val"><?= $plan['start_date'] ?></div><div class="lbl">Start Date</div></div>
      <div class="plan-meta-item"><div class="val"><?= $plan['end_date'] ?></div><div class="lbl">Expires</div></div>
    </div>
    <?php endif; ?>
    <?php if ($member['trainer_name']): ?>
    <div style="margin-top:1rem;font-size:.85rem;color:var(--muted-foreground)">
      Trainer: <span style="color:var(--primary);font-weight:600"><?= htmlspecialchars($member['trainer_name']) ?></span>
    </div>
    <?php endif; ?>
  </div>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem">
    <!-- Payment history -->
    <div class="data-section">
      <div class="data-section-header"><h2>Payment History</h2><a href="/member/payments.php" class="btn btn-ghost btn-sm">All</a></div>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Plan</th><th>Amount</th><th>Date</th><th>Invoice</th></tr></thead>
          <tbody>
          <?php foreach ($payments as $p): ?>
            <tr>
              <td><?= htmlspecialchars($p['plan_name'] ?? '—') ?></td>
              <td style="color:var(--primary);font-weight:600">₹<?= number_format($p['amount'],2) ?></td>
              <td style="font-family:var(--font-mono);font-size:.75rem"><?= $p['payment_date'] ?></td>
              <td><?php if ($p['pdf_path']): ?><a href="/<?= htmlspecialchars($p['pdf_path']) ?>" target="_blank" class="btn btn-ghost btn-sm">↓ View</a><?php else: ?>—<?php endif; ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($payments)): ?><tr class="no-results"><td colspan="4">No payments yet</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Recent attendance -->
    <div class="data-section">
      <div class="data-section-header"><h2>Recent Attendance</h2><a href="/member/attendance.php" class="btn btn-ghost btn-sm">All</a></div>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Date</th><th>Check-In</th><th>Status</th></tr></thead>
          <tbody>
          <?php foreach ($recent_att as $a): ?>
            <tr>
              <td style="font-family:var(--font-mono);font-size:.78rem"><?= $a['date'] ?></td>
              <td style="font-family:var(--font-mono);font-size:.78rem"><?= $a['check_in_time'] ?? '—' ?></td>
              <td><span class="badge <?= $a['status']==='present'?'badge-green':($a['status']==='late'?'badge-yellow':'badge-red') ?>"><?= $a['status'] ?></span></td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($recent_att)): ?><tr class="no-results"><td colspan="3">No attendance recorded</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Quick actions -->
  <div class="glass-card" style="padding:1.5rem;margin-top:1.5rem;display:flex;gap:1rem;flex-wrap:wrap;align-items:center">
    <div style="font-family:var(--font-display);font-weight:600;color:var(--foreground)">Quick Actions:</div>
    <a href="https://wa.me/918879422674?text=Hi!+I+need+help+with+my+membership." target="_blank" class="btn btn-ghost btn-sm">💬 WhatsApp Support</a>
    <a href="/plans.html" class="btn btn-ghost btn-sm">📋 View Plans</a>
    <a href="/contact.html" class="btn btn-ghost btn-sm">✉ Contact Us</a>
    <a href="/backend/auth/logout.php?type=member" class="btn btn-danger btn-sm" style="margin-left:auto">Logout</a>
  </div>

</div>
</body>
</html>
