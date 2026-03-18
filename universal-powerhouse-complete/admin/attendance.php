<?php
require_once __DIR__ . '/../backend/config/db.php';
require_once __DIR__ . '/../backend/auth/session.php';
require_once __DIR__ . '/../backend/utils/admin_layout.php';
require_admin_auth();

$pdo  = get_pdo();
$date = $_GET['date'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = date('Y-m-d');

// Members with today's attendance status
$members = $pdo->prepare("
    SELECT m.id, m.name, m.phone,
           a.status AS att_status, a.check_in_time, a.check_out_time
    FROM members m
    LEFT JOIN attendance a ON a.member_id=m.id AND a.date=?
    WHERE m.status='active'
    ORDER BY m.name ASC
");
$members->execute([$date]);
$members = $members->fetchAll();

$present = array_filter($members, fn($m) => $m['att_status'] === 'present');
$absent  = array_filter($members, fn($m) => $m['att_status'] === 'absent' || $m['att_status'] === null);

// Last 7 days summary
$summary = $pdo->prepare("
    SELECT a.date, COUNT(CASE WHEN a.status='present' THEN 1 END) AS present_count
    FROM attendance a
    WHERE a.date BETWEEN DATE_SUB(?, INTERVAL 6 DAY) AND ?
    GROUP BY a.date ORDER BY a.date
");
$summary->execute([$date, $date]);
$summary = $summary->fetchAll();

admin_header('attendance', 'Attendance');
?>

<div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap;margin-bottom:1.5rem">
  <div style="font-family:var(--font-heading);font-size:1.5rem;color:var(--foreground)">Attendance</div>
  <form method="GET" style="display:flex;gap:.5rem;align-items:center">
    <input type="date" name="date" value="<?= $date ?>" class="filter-select" onchange="this.form.submit()"/>
  </form>
  <span class="badge badge-green"><?= count($present) ?> present</span>
  <span class="badge badge-gray"><?= count($absent) ?> not marked</span>
</div>

<!-- Bulk mark controls -->
<div class="glass-card" style="padding:1.25rem;margin-bottom:1.5rem;display:flex;align-items:center;gap:1rem;flex-wrap:wrap">
  <label style="font-family:var(--font-display);font-size:.85rem;font-weight:600;color:var(--foreground)">Bulk Mark:</label>
  <input type="date" id="att-date" value="<?= $date ?>" class="filter-select"/>
  <select id="att-status" class="filter-select">
    <option value="present">Present</option>
    <option value="absent">Absent</option>
    <option value="late">Late</option>
  </select>
  <span id="selected-count" style="font-family:var(--font-mono);font-size:.75rem;color:var(--primary)"></span>
  <button id="btn-mark-attendance" class="btn btn-primary-sm">Mark Attendance</button>
</div>

<!-- Members table -->
<div class="table-wrap">
  <table class="data-table" id="main-table">
    <thead>
      <tr>
        <th><input type="checkbox" id="select-all" style="accent-color:var(--primary)"/></th>
        <th>Member</th>
        <th>Phone</th>
        <th>Check-In</th>
        <th>Status</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($members as $m): ?>
      <?php
        $s = $m['att_status'];
        $badge = match($s) { 'present'=>'badge-green','absent'=>'badge-red','late'=>'badge-yellow', default=>'badge-gray' };
        $label = $s ?? 'Not marked';
      ?>
      <tr>
        <td><input type="checkbox" class="member-checkbox" value="<?= $m['id'] ?>" style="accent-color:var(--primary)" <?= $s==='present'?'checked':'' ?>/></td>
        <td style="font-weight:600;color:var(--foreground)"><?= htmlspecialchars($m['name']) ?></td>
        <td style="font-family:var(--font-mono);font-size:.78rem"><?= htmlspecialchars($m['phone']) ?></td>
        <td style="font-family:var(--font-mono);font-size:.78rem"><?= $m['check_in_time'] ?? '—' ?></td>
        <td><span class="badge <?= $badge ?>"><?= $label ?></span></td>
        <td>
          <div style="display:flex;gap:.375rem">
            <button class="btn btn-ghost btn-sm" onclick="markOne(<?= $m['id'] ?>,'present','<?= $date ?>')">✓ Present</button>
            <button class="btn btn-ghost btn-sm" onclick="markOne(<?= $m['id'] ?>,'absent','<?= $date ?>')">✕ Absent</button>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (empty($members)): ?><tr class="no-results"><td colspan="6">No active members</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<script>
async function markOne(memberId, status, date) {
  const res = await apiPost('/backend/api/mark_attendance.php', { member_id: memberId, date, status });
  showToast(res.message, res.success ? 'success' : 'error');
  if (res.success) setTimeout(() => location.reload(), 700);
}
</script>

<?php admin_footer(); ?>
