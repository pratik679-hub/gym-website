/* ============================================================
   UNIVERSAL POWER HOUSE — Admin Panel JavaScript
   File: assets/js/admin.js
   ============================================================ */

'use strict';

// ── CSRF token from meta tag ─────────────────────────────────
const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';

// ── Toast notifications ──────────────────────────────────────
function showToast(message, type = 'success') {
  const container = document.getElementById('toast-container');
  if (!container) return;
  const icons = { success: '✓', error: '✕', info: 'ℹ', warn: '⚠' };
  const toast = document.createElement('div');
  toast.className = `toast ${type}`;
  toast.innerHTML = `<span class="toast-icon">${icons[type] || '✓'}</span><span>${message}</span>`;
  container.appendChild(toast);
  setTimeout(() => { toast.classList.add('hide'); setTimeout(() => toast.remove(), 350); }, 4000);
}

// ── Modal system ─────────────────────────────────────────────
function openModal(html, title = '') {
  const overlay = document.getElementById('modal-overlay');
  const box = document.getElementById('modal-box');
  if (!overlay || !box) return;
  box.innerHTML = `
    <button class="modal-close-btn" onclick="closeModal()">
      <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
    </button>
    ${title ? `<div class="modal-title">${title}</div>` : ''}
    ${html}
  `;
  overlay.classList.remove('hidden');
  box.classList.remove('hidden');
  document.body.style.overflow = 'hidden';
}

function closeModal() {
  document.getElementById('modal-overlay')?.classList.add('hidden');
  document.getElementById('modal-box')?.classList.add('hidden');
  document.body.style.overflow = '';
}

document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

// ── API fetch helper ─────────────────────────────────────────
async function apiPost(url, data) {
  try {
    const res = await fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
      credentials: 'same-origin',
      body: JSON.stringify(data),
    });
    return await res.json();
  } catch (err) {
    return { success: false, message: 'Network error. Please try again.' };
  }
}

// ── Generic form submit helper ───────────────────────────────
function bindForm(formId, endpoint, onSuccess) {
  const form = document.getElementById(formId);
  if (!form) return;
  form.addEventListener('submit', async function (e) {
    e.preventDefault();
    const btn = form.querySelector('[type=submit]');
    const orig = btn?.textContent;
    if (btn) { btn.disabled = true; btn.textContent = 'Saving…'; }

    const data = Object.fromEntries(new FormData(form).entries());
    const res = await apiPost(endpoint, data);

    if (btn) { btn.disabled = false; btn.textContent = orig; }

    if (res.success) {
      showToast(res.message, 'success');
      form.reset();
      if (typeof onSuccess === 'function') onSuccess(res);
      else setTimeout(() => location.reload(), 1000);
    } else {
      showToast(res.message || 'An error occurred.', 'error');
    }
  });
}

// ── Quick action (single POST) ───────────────────────────────
async function quickAction(url, data, confirmMsg = '') {
  if (confirmMsg && !confirm(confirmMsg)) return;
  const res = await apiPost(url, data);
  showToast(res.message, res.success ? 'success' : 'error');
  if (res.success) setTimeout(() => location.reload(), 900);
}

// ── Inline search/filter ─────────────────────────────────────
function initSearch(inputId, tableId) {
  const input = document.getElementById(inputId);
  const table = document.getElementById(tableId);
  if (!input || !table) return;

  input.addEventListener('input', function () {
    const q = this.value.toLowerCase();
    table.querySelectorAll('tbody tr').forEach(tr => {
      tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  });
}

// ── Status filter ────────────────────────────────────────────
function initStatusFilter(selectId, tableId, colIndex) {
  const sel = document.getElementById(selectId);
  const table = document.getElementById(tableId);
  if (!sel || !table) return;

  sel.addEventListener('change', function () {
    const val = this.value.toLowerCase();
    table.querySelectorAll('tbody tr').forEach(tr => {
      const cell = tr.cells[colIndex];
      tr.style.display = (!val || cell?.textContent.trim().toLowerCase() === val) ? '' : 'none';
    });
  });
}

// ── Attendance bulk select ───────────────────────────────────
function initBulkAttendance() {
  const selectAll = document.getElementById('select-all');
  if (!selectAll) return;

  selectAll.addEventListener('change', function () {
    document.querySelectorAll('.member-checkbox').forEach(cb => { cb.checked = this.checked; });
    updateBulkCount();
  });

  document.querySelectorAll('.member-checkbox').forEach(cb => {
    cb.addEventListener('change', updateBulkCount);
  });

  document.getElementById('btn-mark-attendance')?.addEventListener('click', async function () {
    const ids = [...document.querySelectorAll('.member-checkbox:checked')].map(cb => +cb.value);
    const date = document.getElementById('att-date')?.value || new Date().toISOString().slice(0,10);
    const status = document.getElementById('att-status')?.value || 'present';

    if (!ids.length) { showToast('Please select at least one member.', 'warn'); return; }

    this.disabled = true; this.textContent = 'Marking…';
    const res = await apiPost('/backend/api/mark_attendance.php', { members: ids, date, status });
    this.disabled = false; this.textContent = 'Mark Attendance';
    showToast(res.message, res.success ? 'success' : 'error');
    if (res.success) setTimeout(() => location.reload(), 900);
  });
}

function updateBulkCount() {
  const count = document.querySelectorAll('.member-checkbox:checked').length;
  const el = document.getElementById('selected-count');
  if (el) el.textContent = count > 0 ? `${count} selected` : '';
}

// ── Lead status update ───────────────────────────────────────
function updateLeadStatus(id, status) {
  quickAction('/backend/api/update_lead.php', { id, status },
    `Mark lead as "${status}"?`);
}

// ── Delete member ────────────────────────────────────────────
function deleteMember(id, name) {
  quickAction('/backend/api/delete_member.php', { id },
    `Delete member "${name}"? This cannot be undone.`);
}

// ── Record payment modal ─────────────────────────────────────
function openPaymentModal(memberId, memberName, plans) {
  const planOptions = plans.map(p =>
    `<option value="${p.id}">₹${p.price} — ${p.plan_name} (${p.duration_months}mo)</option>`
  ).join('');

  openModal(`
    <form id="payment-form" class="form-grid">
      <input type="hidden" name="member_id" value="${memberId}"/>
      <div class="form-field">
        <label>Member</label>
        <input type="text" value="${memberName}" disabled style="opacity:.7"/>
      </div>
      <div class="form-field">
        <label>Plan</label>
        <select name="plan_id" required>
          <option value="">Select plan…</option>${planOptions}
        </select>
      </div>
      <div class="form-field">
        <label>Amount (₹) *</label>
        <input type="number" name="amount" min="1" step="0.01" required/>
      </div>
      <div class="form-field">
        <label>Payment Method *</label>
        <select name="payment_method" required>
          <option value="cash">Cash</option>
          <option value="upi">UPI</option>
          <option value="card">Card</option>
          <option value="bank_transfer">Bank Transfer</option>
          <option value="other">Other</option>
        </select>
      </div>
      <div class="form-field">
        <label>Payment Date *</label>
        <input type="date" name="payment_date" value="${new Date().toISOString().slice(0,10)}" required/>
      </div>
      <div class="form-field">
        <label>Transaction ID</label>
        <input type="text" name="transaction_id" placeholder="Optional"/>
      </div>
      <div class="form-field" style="grid-column:span 2">
        <label>Notes</label>
        <textarea name="notes" rows="2" placeholder="Optional notes…"></textarea>
      </div>
      <div class="modal-footer" style="grid-column:span 2">
        <button type="button" class="btn btn-ghost" onclick="closeModal()">Cancel</button>
        <button type="submit" class="btn btn-primary-sm">Record Payment & Generate Invoice</button>
      </div>
    </form>
  `, `Record Payment — ${memberName}`);

  // Auto-fill amount from plan select
  document.querySelector('#payment-form [name=plan_id]')?.addEventListener('change', function () {
    const plan = plans.find(p => p.id == this.value);
    if (plan) document.querySelector('#payment-form [name=amount]').value = plan.price;
  });

  bindForm('payment-form', '/backend/api/create_payment.php', res => {
    showToast(`Payment recorded! Invoice: ${res.invoice_number}`, 'success');
    if (res.invoice_url) {
      setTimeout(() => window.open(res.invoice_url, '_blank'), 800);
    }
    setTimeout(() => { closeModal(); location.reload(); }, 1500);
  });
}

// ── Init on DOM ready ────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  initSearch('table-search', 'main-table');
  initBulkAttendance();
  // Bind any add-forms
  bindForm('add-member-form',  '/backend/api/create_member.php');
  bindForm('add-plan-form',    '/backend/api/create_plan.php');
  bindForm('add-trainer-form', '/backend/api/create_trainer.php');
  bindForm('contact-form',     '/backend/api/create_contact.php');
  bindForm('lead-form',        '/backend/api/create_lead.php');
});
