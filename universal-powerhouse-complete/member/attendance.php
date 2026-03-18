<?php
require_once __DIR__ . '/../backend/config/db.php';
require_once __DIR__ . '/../backend/auth/session.php';
require_member_auth();

$pdo  = get_pdo();
$mid  = current_member()['id'];
$page = max(1,(int)($_GET['page']??1));
$limit=30; $offset=($page-1)*$limit;

$cStmt=$pdo->prepare("SELECT COUNT(*) FROM attendance WHERE member_id=?"); $cStmt->execute([$mid]);
$total=(int)$cStmt->fetchColumn();
$totalPages=max(1,ceil($total/$limit));

$stmt=$pdo->prepare("SELECT date,check_in_time,check_out_time,status FROM attendance WHERE member_id=? ORDER BY date DESC LIMIT $limit OFFSET $offset");
$stmt->execute([$mid]);
$records=$stmt->fetchAll();

$monthStat=$pdo->prepare("SELECT COUNT(*) FROM attendance WHERE member_id=? AND status='present' AND MONTH(date)=MONTH(NOW()) AND YEAR(date)=YEAR(NOW())");
$monthStat->execute([$mid]);
$thisMonth=(int)$monthStat->fetchColumn();

$totalPresent=$pdo->prepare("SELECT COUNT(*) FROM attendance WHERE member_id=? AND status='present'");
$totalPresent->execute([$mid]);
$allTime=(int)$totalPresent->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>My Attendance — Universal Power House</title>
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
  <h1 style="font-family:var(--font-heading);font-size:2rem;color:var(--foreground);margin-bottom:1.25rem">My Attendance</h1>

  <div style="display:flex;gap:1rem;margin-bottom:1.5rem;flex-wrap:wrap">
    <div class="glass-card" style="padding:1rem 1.5rem;text-align:center">
      <div style="font-family:var(--font-heading);font-size:2rem;color:var(--primary)"><?= $thisMonth ?></div>
      <div style="font-family:var(--font-mono);font-size:.65rem;text-transform:uppercase;letter-spacing:.12em;color:var(--muted-foreground)">This Month</div>
    </div>
    <div class="glass-card" style="padding:1rem 1.5rem;text-align:center">
      <div style="font-family:var(--font-heading);font-size:2rem;color:var(--primary)"><?= $allTime ?></div>
      <div style="font-family:var(--font-mono);font-size:.65rem;text-transform:uppercase;letter-spacing:.12em;color:var(--muted-foreground)">All Time</div>
    </div>
    <div class="glass-card" style="padding:1rem 1.5rem;text-align:center">
      <div style="font-family:var(--font-heading);font-size:2rem;color:var(--primary)"><?= $total ?></div>
      <div style="font-family:var(--font-mono);font-size:.65rem;text-transform:uppercase;letter-spacing:.12em;color:var(--muted-foreground)">Total Records</div>
    </div>
  </div>

  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Date</th><th>Check-In</th><th>Check-Out</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($records as $r): ?>
        <tr>
          <td style="font-family:var(--font-mono);font-size:.85rem"><?= $r['date'] ?></td>
          <td style="font-family:var(--font-mono);font-size:.85rem"><?= $r['check_in_time'] ?? '—' ?></td>
          <td style="font-family:var(--font-mono);font-size:.85rem"><?= $r['check_out_time'] ?? '—' ?></td>
          <td><span class="badge <?= $r['status']==='present'?'badge-green':($r['status']==='late'?'badge-yellow':'badge-red') ?>"><?= $r['status'] ?></span></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($records)): ?><tr class="no-results"><td colspan="4">No attendance records yet</td></tr><?php endif; ?>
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
