// Upload page: previews, validation, one-file-at-a-time upload with progress bar.
(function () {
  const MAX_FILES = 10, MAX_BYTES = 5 * 1024 * 1024, OK_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
  const base = document.querySelector('meta[name="base-url"]').content;
  const form = document.getElementById('uploadForm'), input = document.getElementById('photoInput');
  const zone = document.getElementById('dropZone'), grid = document.getElementById('previewGrid');
  const bar = document.getElementById('progressBar'), progWrap = document.getElementById('progressWrap');
  const btn = document.getElementById('submitBtn'), countEl = document.getElementById('fileCount');
  let files = [];

  const randomId = () => Array.from(crypto.getRandomValues(new Uint8Array(12))).map(b => b.toString(16).padStart(2, '0')).join('');

  function addFiles(list) {
    for (const f of list) {
      if (files.length >= MAX_FILES) { toast('Maximum ' + MAX_FILES + ' photos per upload.', 'warning'); break; }
      if (!OK_TYPES.includes(f.type)) { toast(f.name + ': only JPG, PNG or WEBP allowed.', 'error'); continue; }
      if (f.size > MAX_BYTES) { toast(f.name + ' is larger than 5 MB.', 'error'); continue; }
      files.push(f);
    }
    render();
  }
  function render() {
    grid.innerHTML = '';
    files.forEach((f, i) => {
      const d = document.createElement('div'); d.className = 'preview-item';
      const img = document.createElement('img'); img.src = URL.createObjectURL(f); img.onload = () => URL.revokeObjectURL(img.src);
      const rm = document.createElement('button'); rm.type = 'button'; rm.className = 'rm'; rm.innerHTML = '&times;'; rm.title = 'Remove';
      rm.onclick = () => { files.splice(i, 1); render(); };
      d.append(img, rm); grid.appendChild(d);
    });
    countEl.textContent = files.length + ' / ' + MAX_FILES + ' photos selected';
  }
  input.addEventListener('change', () => { addFiles(input.files); input.value = ''; });
  zone.addEventListener('click', () => input.click());
  ['dragenter', 'dragover'].forEach(e => zone.addEventListener(e, ev => { ev.preventDefault(); zone.classList.add('drag'); }));
  ['dragleave', 'drop'].forEach(e => zone.addEventListener(e, ev => { ev.preventDefault(); zone.classList.remove('drag'); }));
  zone.addEventListener('drop', ev => addFiles(ev.dataTransfer.files));

  function sendOne(file, extra, onProgress) {
    return new Promise(resolve => {
      const fd = new FormData();
      Object.entries(extra).forEach(([k, v]) => fd.append(k, v));
      fd.append('photos[]', file);
      const xhr = new XMLHttpRequest();
      xhr.open('POST', base + '/api/upload.php');
      xhr.setRequestHeader('X-CSRF-Token', csrf());
      xhr.upload.onprogress = e => e.lengthComputable && onProgress(e.loaded);
      xhr.onload = () => { let j; try { j = JSON.parse(xhr.responseText); } catch (e) { j = { ok: false, error: 'Unexpected server response.' }; } resolve(j); };
      xhr.onerror = () => resolve({ ok: false, error: 'Network error. Check your connection.' });
      xhr.send(fd);
    });
  }

  form.addEventListener('submit', async ev => {
    ev.preventDefault();
    if (!form.reportValidity()) return;
    if (!files.length) return toast('Please choose at least one photo.', 'warning');
    const fields = { name: form.name.value.trim(), email: form.email.value.trim(), consent: form.consent.checked ? '1' : '0', batch_id: randomId() };
    btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Uploading...';
    progWrap.classList.remove('d-none'); bar.style.width = '0%';
    const total = files.reduce((s, f) => s + f.size, 0); let done = 0, ok = 0, last = null; const errors = [];
    for (const f of files) {
      const r = await sendOne(f, fields, loaded => { bar.style.width = Math.round((done + loaded) / total * 100) + '%'; });
      done += f.size;
      if (r.ok) { ok += r.uploaded.length; last = r; (r.errors || []).forEach(e => errors.push(e)); }
      else { errors.push(f.name + ': ' + r.error); if (!last) break; }   // first request failing (bad name/email/consent) stops everything
    }
    bar.style.width = '100%';
    btn.disabled = false; btn.innerHTML = '<i class="bi bi-cloud-arrow-up me-2"></i>Upload photos';
    errors.forEach(e => toast(e, 'error'));
    if (ok > 0) {
      files = []; render(); progWrap.classList.add('d-none');
      showResult(last, ok);
      toast(ok + ' photo(s) uploaded!', 'success');
    } else progWrap.classList.add('d-none');
  });

  function showResult(r, ok) {
    const box = document.getElementById('resultBox'); box.classList.remove('d-none'); box.innerHTML = '';
    const h = document.createElement('div'); h.className = 'alert alert-success';
    h.textContent = (r.returning ? 'Welcome back, ' + r.visitor_name + '! ' : 'Thanks, ' + r.visitor_name + '! ') + ok + ' new photo(s) uploaded. ' +
      (r.status === 'approved' ? 'They will appear on the TV slideshow in a few seconds.' : 'They will appear on the TV after an admin approves them.');
    box.appendChild(h);
    if (r.returning && r.previous.length) {
      const p = document.createElement('p'); p.className = 'fw-semibold'; p.textContent = 'Your previous photos are also in the slideshow:'; box.appendChild(p);
      const g = document.createElement('div'); g.className = 'preview-grid mb-3';
      r.previous.forEach(u => { const d = document.createElement('div'); d.className = 'preview-item'; const i = document.createElement('img'); i.src = u; d.appendChild(i); g.appendChild(d); });
      box.appendChild(g);
    }
    box.scrollIntoView({ behavior: 'smooth' });
  }
})();
