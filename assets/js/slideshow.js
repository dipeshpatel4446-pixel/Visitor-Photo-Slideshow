// TV slideshow: polls api/slideshow.php, fades between photos, avoids repeats.
(function () {
  const base = document.querySelector('meta[name="base-url"]').content;
  const layers = [document.getElementById('layerA'), document.getElementById('layerB')];
  const caption = document.getElementById('caption'), welcome = document.getElementById('welcome'), paused = document.getElementById('paused');
  let photos = [], seen = new Set(), duration = 7, poll = 10, front = 0, currentId = null, timer = null, started = false;

  async function refresh() {
    try {
      const r = await (await fetch(base + '/api/slideshow.php', { cache: 'no-store' })).json();
      if (!r.ok) return;
      duration = r.duration; poll = r.poll;
      paused.style.display = r.enabled ? 'none' : 'flex';
      photos = r.photos;
      const ids = new Set(photos.map(p => p.id));
      seen.forEach(id => { if (!ids.has(id)) seen.delete(id); });   // forget deleted photos
      if (!photos.length || !r.enabled) { stop(); if (r.enabled) welcome.style.display = 'flex'; hideLayers(); }
      else { welcome.style.display = 'none'; if (!started) { started = true; next(); } }
    } catch (e) { /* network hiccup: keep showing what we have */ }
  }
  function stop() { clearTimeout(timer); started = false; currentId = null; caption.style.opacity = 0; }
  function hideLayers() { layers.forEach(l => l.classList.remove('show')); }

  // Pick next photo: unseen (new) photos first; otherwise start a new round; never same photo twice in a row if others exist.
  function pick() {
    let pool = photos.filter(p => !seen.has(p.id));
    if (!pool.length) { seen.clear(); pool = photos.slice(); }
    if (pool.length > 1) pool = pool.filter(p => p.id !== currentId);
    return pool[Math.floor(Math.random() * pool.length)];
  }
  function next() {
    if (!photos.length) return;
    const p = pick(); seen.add(p.id); currentId = p.id;
    const img = new Image();
    img.onload = () => show(p, img.src); img.onerror = () => { timer = setTimeout(next, 500); };
    img.src = p.url;
  }
  function show(p, src) {
    const nxt = 1 - front, L = layers[nxt];
    L.querySelector('img').src = src; L.querySelector('.bg').style.backgroundImage = 'url("' + src + '")';
    caption.textContent = p.name; caption.style.opacity = 1;
    L.classList.add('show'); layers[front].classList.remove('show'); front = nxt;
    timer = setTimeout(next, duration * 1000);
  }

  // Full screen button (auto-hides when idle)
  const fsBtn = document.getElementById('fsBtn'); let idle;
  fsBtn.onclick = () => { document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen().catch(() => {}); };
  document.addEventListener('mousemove', () => { fsBtn.classList.remove('hide'); clearTimeout(idle); idle = setTimeout(() => fsBtn.classList.add('hide'), 3000); });
  document.addEventListener('fullscreenchange', () => { fsBtn.innerHTML = document.fullscreenElement ? '<i class="bi bi-fullscreen-exit"></i>' : '<i class="bi bi-arrows-fullscreen"></i>'; });

  (function loop() { refresh().finally(() => setTimeout(loop, poll * 1000)); })();
})();
