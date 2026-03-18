<?php
require_once __DIR__ . '/../backend/config/db.php';
require_once __DIR__ . '/../backend/auth/session.php';
require_once __DIR__ . '/../backend/utils/admin_layout.php';
require_admin_auth();

$pdo = get_pdo();
$search  = trim($_GET['q']      ?? '');
$status  = trim($_GET['status'] ?? '');
$page    = max(1,(int)($_GET['page'] ?? 1));
$limit   = 20; $offset = ($page-1)*$limit;

$where = ['1=1']; $params = [];
if ($search) { $where[] = '(m.name LIKE ? OR m.phone LIKE ? OR m.email LIKE ?)'; $s="%$search%"; $params=array_merge($params,[$s,$s,$s]); }
if ($status)  { $where[] = 'm.status = ?'; $params[] = $status; }
$whereSQL = implode(' AND ', $where);

$total = (int)$pdo->prepare("SELECT COUNT(*) FROM members m WHERE $whereSQL")->execute($params) ? $pdo->prepare("SELECT COUNT(*) FROM members m WHERE $whereSQL")->execute($params) : 0;
$cStmt = $pdo->prepare("SELECT COUNT(*) FROM members m WHERE $whereSQL"); $cStmt->execute($params); $total = (int)$cStmt->fetchColumn();
$totalPages = max(1, ceil($total / $limit));

$stmt = $pdo->prepare("
    SELECT m.id,m.name,m.phone,m.email,m.join_date,m.status,m.fitness_goal,
           p.plan_name, mp.end_date, mp.status AS plan_status
    FROM members m
    LEFT JOIN member_plans mp ON mp.member_id=m.id AND mp.status='active'
    LEFT JOIN plans p ON p.id=mp.plan_id
    WHERE $whereSQL
    ORDER BY m.created_at DESC
    LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
$members = $stmt->fetchAll();

$plans   = $pdo->query("SELECT id,plan_name,price,duration_months FROM plans WHERE is_active=1 ORDER BY duration_months")->fetchAll();
$trainers= $pdo->query("SELECT id,name FROM trainers WHERE is_active=1 ORDER BY name")->fetchAll();

admin_header('members', 'Members');
?>

<div class="data-section-header" style="margin-bottom:1.25rem">
  <h2 style="font-family:var(--font-heading);font-size:1.5rem;color:var(--foreground)">Members <span style="color:var(--primary)">(<?= $total ?>)</span></h2>
  <div class="section-actions">
    <button class="btn btn-primary-sm" onclick="openModal(document.getElementById('add-member-tpl').innerHTML,'Add New Member')">
      <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:.9rem;height:.9rem"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
      Add Member
    </button>
  </div>
</div>

<!-- Filters -->
<form method="GET" class="filter-bar" style="margin-bottom:1rem">
  <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search name, phone, email…" class="search-input"/>
  <select name="status" class="filter-select" onchange="this.form.submit()">
    <option value="">All Status</option>
    <?php foreach (['active','inactive','suspended','expired'] as $s): ?>
      <option value="<?= $s ?>" <?= $status===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
    <?php endforeach; ?>
  </select>
  <button type="submit" class="btn btn-ghost">Search</button>
  <?php if ($search||$status): ?><a href="/admin/members.php" class="btn btn-ghost">Clear</a><?php endif; ?>
</form>

<!-- Table -->
<div class="table-wrap">
  <table class="data-table" id="main-table">
    <thead>
      <tr><th>Name</th><th>Phone</th><th>Plan</th><th>Expires</th><th>Joined</th><th>Status</th><th>Actions</th></tr>
    </thead>
    <tbody>
    <?php foreach ($members as $m): ?>
      <?php
        $exp_date = $m['end_date'];
        $days_left = $exp_date ? (int)ceil((strtotime($exp_date)-time())/86400) : null;
        $badge = match($m['status']) { 'active'=>'badge-green','expired'=>'badge-red','suspended'=>'badge-yellow', default=>'badge-gray' };
        $plan_badge = $days_left !== null ? ($days_left <= 7 ? '<span class="badge badge-yellow" style="margin-left:.3rem">Exp soon</span>' : '') : '';
      ?>
      <tr>
        <td>
          <div style="font-weight:600;color:var(--foreground)"><?= htmlspecialchars($m['name']) ?></div>
          <?php if ($m['email']): ?><div style="font-size:.72rem;color:var(--muted-foreground)"><?= htmlspecialchars($m['email']) ?></div><?php endif; ?>
        </td>
        <td style="font-family:var(--font-mono);font-size:.8rem"><?= htmlspecialchars($m['phone']) ?></td>
        <td><?= htmlspecialchars($m['plan_name'] ?? '—') ?><?= $plan_badge ?></td>
        <td style="font-family:var(--font-mono);font-size:.78rem">
          <?= $exp_date ? $exp_date : '—' ?>
          <?php if ($days_left !== null): ?>
            <div style="font-size:.68rem;color:<?= $days_left<=7?'#facc15':'var(--muted-foreground)' ?>"><?= $days_left > 0 ? "$days_left days left" : 'Expired' ?></div>
          <?php endif; ?>
        </td>
        <td style="font-family:var(--font-mono);font-size:.78rem"><?= $m['join_date'] ?></td>
        <td><span class="badge <?= $badge ?>"><?= $m['status'] ?></span></td>
        <td>
          <div style="display:flex;gap:.375rem;flex-wrap:wrap">
            <button class="btn btn-ghost btn-sm btn-icon" title="Record Payment"
              onclick='openPaymentModal(<?= $m["id"] ?>, <?= json_encode($m["name"]) ?>, <?= json_encode($plans) ?>)'>
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:1rem;height:1rem"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg>
            </button>
            <button class="btn btn-danger btn-sm btn-icon" title="Delete"
              onclick="deleteMember(<?= $m['id'] ?>, <?= json_encode($m['name']) ?>)">
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:1rem;height:1rem"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            </button>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (empty($members)): ?><tr class="no-results"><td colspan="7">No members found</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
<div class="pagination">
  <?php for ($i=1; $i<=$totalPages; $i++): ?>
    <a href="?page=<?= $i ?>&q=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>" class="page-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a>
  <?php endfor; ?>
</div>
<?php endif; ?>

<!-- Add Member Template (hidden) -->
<template id="add-member-tpl">
<form id="add-member-form" class="form-grid form-grid-2">
  <div class="form-field"><label>Full Name *</label><input name="name" required maxlength="100"/></div>
  <div class="form-field"><label>Phone *</label><input name="phone" type="tel" required maxlength="15"/></div>
  <div class="form-field"><label>Email</label><input name="email" type="email"/></div>
  <div class="form-field"><label>Date of Birth</label><input name="dob" type="date"/></div>
  <div class="form-field"><label>Gender</label>
    <select name="gender"><option value="">Select…</option><option value="male">Male</option><option value="female">Female</option><option value="other">Other</option></select>
  </div>
  <div class="form-field"><label>Join Date *</label><input name="join_date" type="date" value="<?= date('Y-m-d') ?>" required/></div>
  <div class="form-field"><label>Fitness Goal</label>
    <select name="fitness_goal"><option value="">Select…</option>
      <?php foreach (['weight_loss'=>'Weight Loss','muscle_gain'=>'Muscle Gain','general_fitness'=>'General Fitness','strength_training'=>'Strength Training','cardio'=>'Cardio'] as $v=>$l): ?>
        <option value="<?= $v ?>"><?= $l ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="form-field"><label>Assign Plan</label>
    <select name="plan_id"><option value="">No plan yet</option>
      <?php foreach ($plans as $p): ?><option value="<?= $p['id'] ?>">₹<?= number_format($p['price'],0) ?> — <?= htmlspecialchars($p['plan_name']) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="form-field"><label>Assign Trainer</label>
    <select name="assigned_trainer"><option value="">No trainer</option>
      <?php foreach ($trainers as $t): ?><option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['name']) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="form-field"><label>Password <span style="color:var(--muted-foreground);font-size:.7rem">(default: phone number)</span></label>
    <input name="password" type="password" placeholder="Leave blank = use phone number"/>
  </div>
  <div class="form-field" style="grid-column:span 2"><label>Address</label><input name="address" maxlength="500"/></div>
  <div class="form-field"><label>Notes</label><textarea name="notes" rows="2"></textarea></div>
  <div class="modal-footer" style="grid-column:span 2">
    <button type="button" class="btn btn-ghost" onclick="closeModal()">Cancel</button>
    <button type="submit" class="btn btn-primary-sm">Create Member</button>
  </div>
</form>
</template>

<?php admin_footer(); ?>
