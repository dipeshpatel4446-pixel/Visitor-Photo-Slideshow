// Shared helpers: toast, confirm dialog, CSRF-aware POST, and admin photo buttons.
function csrf() { return document.querySelector('meta[name="csrf-token"]').content; }

function toast(msg, type) {
  const map = { success: 'text-bg-success', error: 'text-bg-danger', danger: 'text-bg-danger', warning: 'text-bg-warning', info: 'text-bg-primary' };
  const box = document.getElementById('toastBox');
  if (!box) return;
  const el = document.createElement('div');
  el.className = 'toast align-items-center border-0 ' + (map[type] || map.info);
  el.innerHTML = '<div class="d-flex"><div class="toast-body"></div><button class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>';
  el.querySelector('.toast-body').textContent = msg;   // textContent = no XSS
  box.appendChild(el);
  const t = new bootstrap.Toast(el, { delay: 4500 });
  el.addEventListener('hidden.bs.toast', () => el.remove());
  t.show();
}

function confirmDialog(message) {
  return new Promise(resolve => {
    const modalEl = document.getElementById('confirmModal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    document.getElementById('confirmText').textContent = message;
    const ok = document.getElementById('confirmOk');
    let answered = false;
    const done = v => { if (answered) return; answered = true; ok.onclick = null; resolve(v); };
    ok.onclick = () => { done(true); modal.hide(); };
    modalEl.addEventListener('hidden.bs.modal', () => done(false), { once: true });
    modal.show();
  });
}

async function postForm(url, data) {
  const fd = new FormData();
  Object.entries(data).forEach(([k, v]) => fd.append(k, v));
  const res = await fetch(url, { method: 'POST', body: fd, headers: { 'X-CSRF-Token': csrf() }, credentials: 'same-origin' });
  let json;
  try { json = await res.json(); } catch (e) { json = { ok: false, error: 'Unexpected server response.' }; }
  return json;
}

// Admin: approve / reject / delete photo, delete visitor (buttons carry data-* attributes)
document.addEventListener('click', async ev => {
  const base = document.querySelector('meta[name="base-url"]').content;
  const pBtn = ev.target.closest('[data-photo-action]');
  if (pBtn) {
    const action = pBtn.dataset.photoAction, id = pBtn.dataset.id;
    if (action === 'delete' && !(await confirmDialog('Delete this photo permanently?'))) return;
    const r = await postForm(base + '/api/photo-actions.php', { action, id });
    if (!r.ok) return toast(r.error || 'Action failed', 'error');
    toast(r.message, 'success');
    const card = document.getElementById('photo-' + id);
    if (action === 'delete') { card && card.remove(); return; }
    const badge = card && card.querySelector('.status-badge');
    if (badge) {
      badge.textContent = r.status[0].toUpperCase() + r.status.slice(1);
      badge.className = 'badge status-badge bg-' + (r.status === 'approved' ? 'success' : 'danger');
    }
    return;
  }
  const vBtn = ev.target.closest('[data-delete-visitor]');
  if (vBtn) {
    if (!(await confirmDialog('Delete this visitor and ALL their photos? This cannot be undone.'))) return;
    const r = await postForm(base + '/api/photo-actions.php', { action: 'delete_visitor', id: vBtn.dataset.deleteVisitor });
    if (!r.ok) return toast(r.error || 'Delete failed', 'error');
    toast(r.message, 'success');
    if (vBtn.dataset.redirect) setTimeout(() => location.href = vBtn.dataset.redirect, 800);
    else { const row = document.getElementById('visitor-' + vBtn.dataset.deleteVisitor); row && row.remove(); }
  }
});
