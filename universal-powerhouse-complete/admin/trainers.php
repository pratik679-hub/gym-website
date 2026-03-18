<?php
require_once __DIR__ . '/../backend/config/db.php';
require_once __DIR__ . '/../backend/auth/session.php';
require_once __DIR__ . '/../backend/utils/admin_layout.php';
require_admin_auth();

$pdo = get_pdo();
$trainers = $pdo->query("
    SELECT t.*, (SELECT COUNT(*) FROM members WHERE assigned_trainer=t.id AND status='active') AS member_count
    FROM trainers t ORDER BY sort_order, name
")->fetchAll();

admin_header('trainers', 'Trainers');
?>

<div class="data-section-header" style="margin-bottom:1.5rem">
  <h2 style="font-family:var(--font-heading);font-size:1.5rem;color:var(--foreground)">Trainers</h2>
  <button class="btn btn-primary-sm" onclick="openModal(document.getElementById('add-trainer-tpl').innerHTML,'Add Trainer')">
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:.9rem;height:.9rem"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
    Add Trainer
  </button>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:1.25rem">
  <?php foreach ($trainers as $t): ?>
  <div class="glass-card" style="padding:1.5rem;position:relative">
    <?php if (!$t['is_active']): ?>
      <span class="badge badge-gray" style="position:absolute;top:.75rem;right:.75rem">Inactive</span>
    <?php endif; ?>
    <!-- Avatar -->
    <?php if ($t['photo']): ?>
      <img src="/<?= htmlspecialchars($t['photo']) ?>" alt="" style="width:3.5rem;height:3.5rem;border-radius:9999px;object-fit:cover;margin-bottom:.875rem;border:2px solid rgba(255,100,0,.3)"/>
    <?php else: ?>
      <div style="width:3.5rem;height:3.5rem;border-radius:9999px;background:rgba(255,100,0,.12);display:flex;align-items:center;justify-content:center;margin-bottom:.875rem;font-family:var(--font-heading);font-size:1.5rem;color:var(--primary)"><?= mb_strtoupper(mb_substr($t['name'],0,1)) ?></div>
    <?php endif; ?>
    <div style="font-family:var(--font-display);font-weight:700;color:var(--foreground);font-size:1rem"><?= htmlspecialchars($t['name']) ?></div>
    <?php if ($t['specialization']): ?><div style="font-size:.8rem;color:var(--primary);margin-top:.2rem"><?= htmlspecialchars($t['specialization']) ?></div><?php endif; ?>
    <div style="display:flex;gap:1rem;margin-top:.625rem">
      <?php if ($t['experience_years']): ?><span style="font-family:var(--font-mono);font-size:.68rem;color:var(--muted-foreground)"><?= $t['experience_years'] ?>+ yrs</span><?php endif; ?>
      <span style="font-family:var(--font-mono);font-size:.68rem;color:var(--muted-foreground)"><?= $t['member_count'] ?> members</span>
    </div>
    <?php if ($t['phone']): ?><div style="font-size:.78rem;color:var(--muted-foreground);margin-top:.375rem">📞 <?= htmlspecialchars($t['phone']) ?></div><?php endif; ?>
    <?php if ($t['instagram']): ?><div style="font-size:.78rem;color:var(--muted-foreground)">📸 <?= htmlspecialchars($t['instagram']) ?></div><?php endif; ?>
    <div style="display:flex;gap:.5rem;margin-top:1rem">
      <button class="btn btn-ghost btn-sm" onclick='editTrainer(<?= json_encode($t) ?>)'>Edit</button>
      <button class="btn btn-ghost btn-sm" onclick="quickAction('/backend/api/create_trainer.php',{id:<?= $t['id'] ?>,name:<?= json_encode($t['name']) ?>,is_active:<?= $t['is_active']?0:1 ?>},'<?= $t['is_active']?'Deactivate':'Activate' ?> this trainer?')">
        <?= $t['is_active'] ? 'Deactivate' : 'Activate' ?>
      </button>
    </div>
  </div>
  <?php endforeach; ?>
  <?php if (empty($trainers)): ?>
  <div class="glass-card" style="padding:2rem;text-align:center;color:var(--muted-foreground);grid-column:1/-1">No trainers yet. Add one above.</div>
  <?php endif; ?>
</div>

<template id="add-trainer-tpl">
<form id="add-trainer-form" class="form-grid form-grid-2">
  <input type="hidden" name="id" id="trainer-edit-id" value="0"/>
  <div class="form-field"><label>Full Name *</label><input name="name" required maxlength="100"/></div>
  <div class="form-field"><label>Specialization</label><input name="specialization" placeholder="Strength &amp; Conditioning" maxlength="100"/></div>
  <div class="form-field"><label>Experience (years)</label><input name="experience_years" type="number" min="0" max="50"/></div>
  <div class="form-field"><label>Phone</label><input name="phone" type="tel" maxlength="15"/></div>
  <div class="form-field"><label>Email</label><input name="email" type="email" maxlength="150"/></div>
  <div class="form-field"><label>Instagram</label><input name="instagram" placeholder="@username" maxlength="100"/></div>
  <div class="form-field" style="grid-column:span 2"><label>Bio</label><textarea name="bio" rows="3" maxlength="1000"></textarea></div>
  <div class="form-field"><label>Status</label><select name="is_active"><option value="1">Active</option><option value="0">Inactive</option></select></div>
  <div class="modal-footer" style="grid-column:span 2">
    <button type="button" class="btn btn-ghost" onclick="closeModal()">Cancel</button>
    <button type="submit" class="btn btn-primary-sm">Save Trainer</button>
  </div>
</form>
</template>

<script>
function editTrainer(t) {
  openModal(document.getElementById('add-trainer-tpl').innerHTML,'Edit Trainer');
  document.getElementById('trainer-edit-id').value = t.id;
  document.querySelector('[name=name]').value = t.name;
  document.querySelector('[name=specialization]').value = t.specialization || '';
  document.querySelector('[name=experience_years]').value = t.experience_years || '';
  document.querySelector('[name=phone]').value = t.phone || '';
  document.querySelector('[name=email]').value = t.email || '';
  document.querySelector('[name=instagram]').value = t.instagram || '';
  document.querySelector('[name=bio]').value = t.bio || '';
  document.querySelector('[name=is_active]').value = t.is_active;
}
</script>

<?php admin_footer(); ?>
