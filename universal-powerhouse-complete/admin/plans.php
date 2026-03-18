<?php
require_once __DIR__ . '/../backend/config/db.php';
require_once __DIR__ . '/../backend/auth/session.php';
require_once __DIR__ . '/../backend/utils/admin_layout.php';
require_admin_auth();

$pdo   = get_pdo();
$plans = $pdo->query("SELECT *, (SELECT COUNT(*) FROM member_plans WHERE plan_id=plans.id AND status='active') AS active_count FROM plans ORDER BY sort_order,price")->fetchAll();

admin_header('plans', 'Membership Plans');
?>

<div class="data-section-header" style="margin-bottom:1.5rem">
  <h2 style="font-family:var(--font-heading);font-size:1.5rem;color:var(--foreground)">Membership Plans</h2>
  <button class="btn btn-primary-sm" onclick="openModal(document.getElementById('add-plan-tpl').innerHTML,'Add New Plan')">
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:.9rem;height:.9rem"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
    Add Plan
  </button>
</div>

<!-- Plans grid -->
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:1.25rem;margin-bottom:2rem">
  <?php foreach ($plans as $p): ?>
  <?php $features = json_decode($p['features'] ?? '[]', true) ?: []; ?>
  <div class="glass-card" style="padding:1.5rem;position:relative;<?= $p['is_active']?'':'opacity:.5' ?>">
    <?php if (!$p['is_active']): ?>
      <span class="badge badge-gray" style="position:absolute;top:.75rem;right:.75rem">Inactive</span>
    <?php endif; ?>
    <div style="font-family:var(--font-heading);font-size:1.5rem;color:var(--foreground)"><?= htmlspecialchars($p['plan_name']) ?></div>
    <div style="font-family:var(--font-heading);font-size:2.5rem;color:var(--primary);margin:.5rem 0">₹<?= number_format($p['price'],0) ?><span style="font-size:1rem;color:var(--muted-foreground)">/<?= $p['duration_months'] ?>mo</span></div>
    <div style="font-family:var(--font-mono);font-size:.7rem;color:var(--primary);margin-bottom:.875rem"><?= $p['active_count'] ?> active members</div>
    <?php if ($p['description']): ?><p style="font-size:.8rem;color:var(--muted-foreground);margin-bottom:.875rem"><?= htmlspecialchars($p['description']) ?></p><?php endif; ?>
    <ul style="list-style:none;display:flex;flex-direction:column;gap:.4rem;margin-bottom:1rem">
      <?php foreach ($features as $f): ?>
        <li style="display:flex;align-items:center;gap:.5rem;font-size:.8rem;color:var(--muted-foreground)">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:.8rem;height:.8rem;color:var(--primary);flex-shrink:0"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
          <?= htmlspecialchars($f) ?>
        </li>
      <?php endforeach; ?>
    </ul>
    <div style="display:flex;gap:.5rem">
      <button class="btn btn-ghost btn-sm"
        onclick='editPlan(<?= json_encode($p) ?>)'>Edit</button>
      <button class="btn btn-ghost btn-sm"
        onclick="quickAction('/backend/api/create_plan.php',{id:<?= $p['id'] ?>,is_active:<?= $p['is_active']?0:1 ?>,plan_name:<?= json_encode($p['plan_name']) ?>,duration_months:<?= $p['duration_months'] ?>,price:<?= $p['price'] ?>},'<?= $p['is_active']?'Deactivate':'Activate' ?> this plan?')">
        <?= $p['is_active'] ? 'Deactivate' : 'Activate' ?>
      </button>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Templates -->
<template id="add-plan-tpl">
<form id="add-plan-form" class="form-grid form-grid-2">
  <input type="hidden" name="id" id="plan-edit-id" value="0"/>
  <div class="form-field"><label>Plan Name *</label><input name="plan_name" required placeholder="Monthly"/></div>
  <div class="form-field"><label>Duration (months) *</label><input name="duration_months" type="number" min="1" required/></div>
  <div class="form-field"><label>Price (₹) *</label><input name="price" type="number" min="1" step="0.01" required/></div>
  <div class="form-field"><label>Active</label><select name="is_active"><option value="1">Yes</option><option value="0">No</option></select></div>
  <div class="form-field" style="grid-column:span 2"><label>Description</label><input name="description" maxlength="500"/></div>
  <div class="form-field" style="grid-column:span 2">
    <label>Features <span style="font-size:.7rem;color:var(--muted-foreground)">(comma-separated)</span></label>
    <textarea name="features" rows="3" placeholder="Full gym access, Locker facility, Cardio zone access"></textarea>
    <div class="field-hint">Enter each feature on a new line or comma-separated</div>
  </div>
  <div class="modal-footer" style="grid-column:span 2">
    <button type="button" class="btn btn-ghost" onclick="closeModal()">Cancel</button>
    <button type="submit" class="btn btn-primary-sm">Save Plan</button>
  </div>
</form>
</template>

<script>
function editPlan(p) {
  openModal(document.getElementById('add-plan-tpl').innerHTML, 'Edit Plan');
  document.getElementById('plan-edit-id').value = p.id;
  document.querySelector('[name=plan_name]').value = p.plan_name;
  document.querySelector('[name=duration_months]').value = p.duration_months;
  document.querySelector('[name=price]').value = p.price;
  document.querySelector('[name=description]').value = p.description || '';
  document.querySelector('[name=is_active]').value = p.is_active;
  const features = JSON.parse(p.features || '[]');
  document.querySelector('[name=features]').value = features.join('\n');
}
</script>

<?php admin_footer(); ?>
