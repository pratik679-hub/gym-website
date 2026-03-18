<?php
require_once __DIR__ . '/../backend/config/db.php';
require_once __DIR__ . '/../backend/auth/session.php';
require_once __DIR__ . '/../backend/utils/admin_layout.php';
require_admin_auth();

$pdo    = get_pdo();
$status = trim($_GET['status'] ?? '');
$search = trim($_GET['q']      ?? '');
$page   = max(1,(int)($_GET['page']??1));
$limit  = 25; $offset = ($page-1)*$limit;

$where  = ['1=1']; $params = [];
if ($status) { $where[] = 'status=?';         $params[] = $status; }
if ($search) { $where[] = '(name LIKE ? OR phone LIKE ?)'; $s="%$search%"; $params[]=$s; $params[]=$s; }
$whereSQL = implode(' AND ',$where);

$cStmt = $pdo->prepare("SELECT COUNT(*) FROM leads WHERE $whereSQL"); $cStmt->execute($params);
$total = (int)$cStmt->fetchColumn();
$totalPages = max(1,ceil($total/$limit));

$stmt = $pdo->prepare("SELECT * FROM leads WHERE $whereSQL ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
$stmt->execute($params);
$leads = $stmt->fetchAll();

$counts = $pdo->query("SELECT status, COUNT(*) AS cnt FROM leads GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);

admin_header('leads','Leads');
?>

<div class="data-section-header" style="margin-bottom:1rem">
  <h2 style="font-family:var(--font-heading);font-size:1.5rem;color:var(--foreground)">
    Leads <span style="color:var(--primary)">(<?= $total ?>)</span>
  </h2>
  <div style="display:flex;gap:.625rem;flex-wrap:wrap">
    <span class="badge badge-orange">New: <?= $counts['new'] ?? 0 ?></span>
    <span class="badge badge-blue">Contacted: <?= $counts['contacted'] ?? 0 ?></span>
    <span class="badge badge-green">Converted: <?= $counts['converted'] ?? 0 ?></span>
    <span class="badge badge-gray">Lost: <?= $counts['lost'] ?? 0 ?></span>
  </div>
</div>

<form method="GET" class="filter-bar">
  <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search name or phone…" class="search-input"/>
  <select name="status" class="filter-select" onchange="this.form.submit()">
    <option value="">All Status</option>
    <?php foreach (['new','contacted','converted','lost'] as $s): ?>
      <option value="<?= $s ?>" <?= $status===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
    <?php endforeach; ?>
  </select>
  <button type="submit" class="btn btn-ghost">Search</button>
  <?php if ($search||$status): ?><a href="/admin/leads.php" class="btn btn-ghost">Clear</a><?php endif; ?>
</form>

<div class="table-wrap">
  <table class="data-table" id="main-table">
    <thead><tr><th>Name</th><th>Phone</th><th>Goal</th><th>Source</th><th>Status</th><th>Received</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($leads as $l): ?>
      <?php $badge = match($l['status']){ 'new'=>'badge-orange','contacted'=>'badge-blue','converted'=>'badge-green','lost'=>'badge-gray', default=>'badge-gray' }; ?>
      <tr>
        <td style="font-weight:600"><?= htmlspecialchars($l['name']) ?></td>
        <td>
          <a href="https://wa.me/91<?= preg_replace('/\D/','',$l['phone']) ?>?text=Hi+<?= urlencode($l['name']) ?>!+This+is+Universal+Power+House.+We+noticed+your+interest+in+our+gym." target="_blank" style="color:var(--primary);font-family:var(--font-mono);font-size:.8rem">
            <?= htmlspecialchars($l['phone']) ?> 💬
          </a>
        </td>
        <td><?= ucfirst(str_replace('_',' ',$l['fitness_goal'] ?? '')) ?></td>
        <td><span class="badge badge-gray"><?= htmlspecialchars($l['source']) ?></span></td>
        <td><span class="badge <?= $badge ?>"><?= $l['status'] ?></span></td>
        <td style="font-family:var(--font-mono);font-size:.72rem"><?= substr($l['created_at'],0,16) ?></td>
        <td>
          <div style="display:flex;gap:.375rem;flex-wrap:wrap">
            <?php foreach (['contacted','converted','lost'] as $ns): ?>
              <?php if ($l['status'] !== $ns): ?>
                <button class="btn btn-ghost btn-sm" onclick="updateLeadStatus(<?= $l['id'] ?>,'<?= $ns ?>')">→ <?= ucfirst($ns) ?></button>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (empty($leads)): ?><tr class="no-results"><td colspan="7">No leads found</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<?php if ($totalPages > 1): ?>
<div class="pagination">
  <?php for ($i=1;$i<=$totalPages;$i++): ?>
    <a href="?page=<?= $i ?>&status=<?= urlencode($status) ?>&q=<?= urlencode($search) ?>" class="page-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a>
  <?php endfor; ?>
</div>
<?php endif; ?>

<?php admin_footer(); ?>
