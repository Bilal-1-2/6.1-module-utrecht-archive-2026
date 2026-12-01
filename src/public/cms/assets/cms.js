/* CMS-hulpjes. Alles werkt ook zonder JavaScript; dit maakt het alleen makkelijker. */
(() => {
  'use strict';

  // Bevestiging bij verwijderen e.d.: <form data-confirm="...">
  document.addEventListener('submit', (ev) => {
    const msg = ev.target.closest('form')?.dataset.confirm;
    if (msg && !window.confirm(msg)) ev.preventDefault();
  });

  // Foutmelding bovenaan een formulier krijgt focus, zodat screenreaders hem voorlezen.
  document.querySelector('[data-autofocus]')?.focus();

  const fmt = (s) => {
    s = Math.max(0, s);
    const m = Math.floor(s / 60);
    const r = s - m * 60;
    return `${m}:${Number.isInteger(Math.round(r * 10) / 10) ? String(Math.round(r)).padStart(2, '0') : r.toFixed(1).padStart(4, '0')}`;
  };

  // "Huidige tijd van de video overnemen"
  document.querySelectorAll('[data-take-time]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const video = document.querySelector(btn.dataset.video);
      const input = document.querySelector(btn.dataset.takeTime);
      if (!video || !input) return;
      input.value = fmt(Math.round(video.currentTime * 10) / 10);
      input.focus();
    });
  });

  // Duur automatisch invullen vanuit een gekozen of geüploade video.
  const fillDuration = (target, seconds) => {
    const input = document.querySelector(target);
    if (input && Number.isFinite(seconds) && seconds > 0) input.value = fmt(Math.round(seconds * 10) / 10);
  };
  document.querySelectorAll('video[data-duration-target]').forEach((v) => {
    v.addEventListener('loadedmetadata', () => fillDuration(v.dataset.durationTarget, v.duration));
  });
  document.querySelectorAll('input[type="file"][data-duration-target]').forEach((inp) => {
    inp.addEventListener('change', () => {
      const file = inp.files?.[0];
      if (!file) return;
      const probe = document.createElement('video');
      probe.preload = 'metadata';
      probe.src = URL.createObjectURL(file);
      probe.addEventListener('loadedmetadata', () => {
        fillDuration(inp.dataset.durationTarget, probe.duration);
        URL.revokeObjectURL(probe.src);
      });
    });
  });

  // Kaartkiezer voor de positie van een stop.
  const picker = document.getElementById('map-picker');
  if (picker) {
    const NS = 'http://www.w3.org/2000/svg';
    const ix = document.querySelector(picker.dataset.x);
    const iy = document.querySelector(picker.dataset.y);
    const points = JSON.parse(picker.dataset.points || '[]');
    const el = (name, attrs) => {
      const n = document.createElementNS(NS, name);
      Object.entries(attrs).forEach(([k, v]) => n.setAttribute(k, v));
      return n;
    };
    // Water/route door de bestaande stops
    const others = points.filter((p) => !p.self);
    if (others.length > 1) {
      picker.append(el('polyline', {
        points: others.map((p) => `${p.x},${p.y}`).join(' '),
        fill: 'none', stroke: '#7fa6b8', 'stroke-width': 4, 'stroke-linecap': 'round', 'stroke-linejoin': 'round',
      }));
    }
    others.forEach((p) => picker.append(el('circle', { cx: p.x, cy: p.y, r: 2, fill: '#010044' })));
    const marker = el('g', {});
    marker.append(el('circle', { r: 4.5, fill: '#b2910a', stroke: '#010044', 'stroke-width': 1.2 }));
    marker.append(el('circle', { r: 1.2, fill: '#010044' }));
    picker.append(marker);

    const update = () => {
      const x = Math.min(100, Math.max(0, parseFloat(ix.value) || 0));
      const y = Math.min(100, Math.max(0, parseFloat(iy.value) || 0));
      marker.setAttribute('transform', `translate(${x} ${y})`);
    };
    const place = (ev) => {
      const r = picker.getBoundingClientRect();
      ix.value = (((ev.clientX - r.left) / r.width) * 100).toFixed(1);
      iy.value = (((ev.clientY - r.top) / r.height) * 100).toFixed(1);
      update();
    };
    let dragging = false;
    picker.addEventListener('pointerdown', (ev) => { dragging = true; picker.setPointerCapture(ev.pointerId); place(ev); });
    picker.addEventListener('pointermove', (ev) => { if (dragging) place(ev); });
    picker.addEventListener('pointerup', () => { dragging = false; });
    ix.addEventListener('input', update);
    iy.addEventListener('input', update);
    update();
  }
})();
