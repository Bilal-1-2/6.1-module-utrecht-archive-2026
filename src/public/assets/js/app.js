/**
 * De Oudegracht – bezoekersapplicatie voor het digibord van Het Utrechts Archief.
 *
 * F1  videospeler met eigen bediening (knoppen, tijdlijn, slepen)
 * F2  start-pop-up             F3  attract mode (film speelt stil door)
 * F4  inactiviteitsreset       F5  hotspots / stops met info-paneel
 * F6  mini-map                 F7  colofon
 * F8  taalkeuze                F9  geluid (standaard uit)
 * F10 ondertitels
 */
import { DemoFilm } from './demo-film.js';

const CONFIG = {
  api: 'api/content.php',
  demo: 'assets/data/demo-content.json',
  idleWarnAfter: 50_000,   // ms zonder aanraking → waarschuwing
  idleResetAfter: 60_000,  // ms zonder aanraking → reset
  hotspotWindow: 45,       // s dat een hotspot maximaal zichtbaar blijft (anders tot de volgende stop)
  seekStep: 5,             // s per pijltoets op de tijdlijn
  dragFullWidth: 120,      // s die een sleepbeweging over de hele schermbreedte overbrugt
};

const $ = (sel) => document.querySelector(sel);
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const el = {
  video: $('#video'), film: $('#film'), screen: $('#screen'),
  scrub: $('#scrub'), scrubHint: $('#scrub-hint'), bubble: $('#scrub-bubble'), videoError: $('#video-error'),
  hotspot: $('#hotspot'), hotspotTitle: $('#hotspot-title'),
  prev: $('#btn-prev'), next: $('#btn-next'),
  langs: [$('#langs'), $('#intro-langs')],
  subs: $('#btn-subs'), sound: $('#btn-sound'), soundLabel: $('#sound-label'), colofon: $('#btn-colofon'),
  play: $('#btn-play'), playLabel: $('#play-label'),
  track: $('#track'), fill: $('#track-fill'), thumb: $('#track-thumb'), marks: $('#marks'),
  now: $('#time-now'), total: $('#time-total'),
  minimap: $('#minimap'), chapter: $('#chapter-name'), help: $('#btn-help'),
  resetWarning: $('#reset-warning'), stillHere: $('#btn-still-here'),
  dlgIntro: $('#dlg-intro'), start: $('#btn-start'),
  hotspotThumb: $('#hotspot-thumb'),
  dlgStop: $('#dlg-stop'), stopMedia: $('#stop-media'), stopImg: $('#stop-img'), stopCount: $('#stop-count'),
  stopThumbs: $('#stop-thumbs'), stopTime: $('#stop-time'),
  stopTitle: $('#stop-title'), stopText: $('#stop-text'), listen: $('#btn-listen'),
  dlgColofon: $('#dlg-colofon'), status: $('#status'), audio: $('#stop-audio'),
};

const state = {
  content: null,        // laatst geladen inhoud (één taal)
  source: 'api',        // 'api' of 'demo'
  demoData: null,       // demo-content.json als de API niet bereikbaar is
  lang: null,
  defaultLang: null,
  player: null,         // HTMLVideoElement of DemoFilm
  isDemo: false,
  interactive: false,   // false = attract mode
  soundOn: false,
  subsOn: true,
  currentStop: -1,      // index van het huidige hoofdstuk
  hotspotStop: -1,      // index van de stop waarvan de hotspot zichtbaar is
  resumeAfterDialog: false,
  dragging: null,
  lastAnnounced: '',
  lastValueNow: -1,
};

// ---------------------------------------------------------------- hulpfuncties

const T = (key, fallback = '') => state.content?.texts?.[key] ?? fallback;

function fmt(s) {
  s = Math.max(0, Math.floor(s || 0));
  return `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`;
}

/** Platte tekst → alinea's (lege regel) en regeleinden. Nooit innerHTML met CMS-tekst. */
function renderRich(container, text) {
  container.replaceChildren();
  String(text || '').split(/\n\s*\n/).forEach((para) => {
    if (!para.trim()) return;
    const p = document.createElement('p');
    para.split('\n').forEach((line, i) => {
      if (i) p.append(document.createElement('br'));
      p.append(line);
    });
    container.append(p);
  });
}

function announce(msg) {
  if (!msg || msg === state.lastAnnounced) return;
  state.lastAnnounced = msg;
  el.status.textContent = msg;
}

const stops = () => state.content?.stops ?? [];
const duration = () => {
  const d = state.player?.duration;
  return Number.isFinite(d) && d > 0 ? d : (state.content?.video?.duur || 240);
};
const time = () => state.player?.currentTime ?? 0;
const isPlaying = () => state.player && !state.player.paused;

// ---------------------------------------------------------------- geluid (F9)

let audioCtx = null;
/** Korte, zachte geluidseffecten met Web Audio; alleen als het geluid aan staat. */
function blip(kind = 'open') {
  if (!state.soundOn) return;
  try {
    audioCtx ??= new (window.AudioContext || window.webkitAudioContext)();
    const o = audioCtx.createOscillator();
    const g = audioCtx.createGain();
    const now = audioCtx.currentTime;
    const [f1, f2] = { open: [520, 780], close: [660, 440], tick: [880, 880], alert: [440, 440] }[kind] ?? [600, 600];
    o.type = 'sine';
    o.frequency.setValueAtTime(f1, now);
    o.frequency.exponentialRampToValueAtTime(f2, now + 0.12);
    g.gain.setValueAtTime(0.0001, now);
    g.gain.exponentialRampToValueAtTime(0.12, now + 0.02);
    g.gain.exponentialRampToValueAtTime(0.0001, now + 0.25);
    o.connect(g).connect(audioCtx.destination);
    o.start(now);
    o.stop(now + 0.3);
  } catch { /* geen audio beschikbaar: geen probleem */ }
}

function setSound(on) {
  state.soundOn = on;
  el.sound.setAttribute('aria-pressed', String(on));
  el.soundLabel.textContent = on ? T('knop_geluid_aan', 'Geluid aan') : T('knop_geluid_uit', 'Geluid uit');
  if (!state.isDemo) el.video.muted = !on;
  if (!on) el.audio.pause();
  if (on) blip('tick');
}

// ---------------------------------------------------------------- inhoud laden (F8)

async function fetchContent(lang) {
  if (state.source === 'api') {
    try {
      const res = await fetch(`${CONFIG.api}${lang ? `?lang=${encodeURIComponent(lang)}` : ''}`, { cache: 'no-store' });
      const type = res.headers.get('content-type') || '';
      if (!res.ok || !type.includes('json')) throw new Error(`API ${res.status}`);
      return await res.json();
    } catch (err) {
      console.warn('API niet bereikbaar, demo-inhoud wordt gebruikt.', err);
      state.source = 'demo';
    }
  }
  state.demoData ??= await (await fetch(CONFIG.demo)).json();
  return fromDemo(state.demoData, lang);
}

/** Zet demo-content.json om naar hetzelfde formaat als de API. */
function fromDemo(data, lang) {
  const def = data.languages.find((l) => l.standaard)?.code ?? data.languages[0].code;
  const code = data.vertalingen[lang] ? lang : def;
  const tr = data.vertalingen[code];
  const fb = data.vertalingen[def];
  return {
    lang: code,
    languages: data.languages,
    texts: { ...fb.texts, ...tr.texts },
    video: data.video,
    stops: data.stops.map((s) => ({
      ...s,
      ...(fb.stops[s.id] ?? {}),
      ...(tr.stops[s.id] ?? {}),
      afbeeldingen: (s.afbeeldingen || []).map((a) => ({ src: a.src, alt: tr.alts?.[a.bestand] ?? fb.alts?.[a.bestand] ?? '' })),
    })).filter((s) => s.titel),
  };
}

async function loadLanguage(lang, { keepTime = true } = {}) {
  const t = keepTime ? time() : 0;
  const content = await fetchContent(lang);
  content.stops = [...(content.stops || [])].sort((a, b) => a.tijd - b.tijd);
  const firstLoad = !state.content;
  const videoChanged = state.content?.video?.src !== content.video?.src;
  state.content = content;
  state.lang = content.lang;
  state.defaultLang ??= content.languages.find((l) => l.standaard)?.code ?? content.lang;

  document.documentElement.lang = content.lang;
  if (content.texts.app_titel) document.title = `${content.texts.app_titel} – Het Utrechts Archief`;

  if (firstLoad || videoChanged) setupPlayer(content.video);
  applyTexts();
  renderLangButtons();
  renderMarks();
  renderMinimap();
  updateSubtitles();
  state.currentStop = -1;
  state.hotspotStop = -1;
  if (keepTime && state.player) state.player.currentTime = t;
}

function applyTexts() {
  document.querySelectorAll('[data-text]').forEach((n) => {
    const v = T(n.dataset.text);
    if (v) n.textContent = v;
  });
  document.querySelectorAll('[data-rich]').forEach((n) => renderRich(n, T(n.dataset.rich)));
  document.querySelectorAll('[data-label]').forEach((n) => {
    const v = T(n.dataset.label);
    if (v) n.setAttribute('aria-label', v);
  });
  el.soundLabel.textContent = state.soundOn ? T('knop_geluid_aan', 'Geluid aan') : T('knop_geluid_uit', 'Geluid uit');
  updatePlayButton();
}

function renderLangButtons() {
  const langs = state.content.languages || [];
  el.langs.forEach((group) => {
    group.replaceChildren();
    group.hidden = langs.length < 2;
    langs.forEach((l) => {
      const b = document.createElement('button');
      b.type = 'button';
      b.className = 'btn btn--light';
      b.lang = l.code;
      b.textContent = l.code.toUpperCase();
      b.setAttribute('aria-label', l.naam);
      b.setAttribute('aria-pressed', String(l.code === state.lang));
      b.addEventListener('click', async () => {
        if (l.code === state.lang) return;
        blip('tick');
        await loadLanguage(l.code);
        // Focus terug op dezelfde knop na het opnieuw opbouwen
        group.querySelector(`[lang="${l.code}"]`)?.focus();
      });
      group.append(b);
    });
  });
}

// ---------------------------------------------------------------- speler (F1/F10)

function setupPlayer(video) {
  if (state.player instanceof DemoFilm) state.player.destroy();
  const useVideo = Boolean(video?.src);
  state.isDemo = !useVideo;
  el.video.hidden = !useVideo;
  el.film.hidden = useVideo;
  el.videoError.hidden = true;

  if (useVideo) {
    el.video.replaceChildren();
    el.video.src = video.src;
    if (video.poster) el.video.poster = video.poster;
    (video.ondertitels || []).forEach((s) => {
      const tr = document.createElement('track');
      tr.kind = 'subtitles';
      tr.srclang = s.lang;
      tr.label = s.label;
      tr.src = s.src;
      el.video.append(tr);
    });
    el.video.muted = !state.soundOn;
    el.video.loop = false;
    state.player = el.video;
    el.video.addEventListener('error', onVideoError, { once: true });
    el.video.addEventListener('loadedmetadata', () => {
      updateSubtitles();
      renderMarks();
    }, { once: true });
  } else {
    state.player = new DemoFilm(el.film, video?.duur || 240);
  }
  state.player.addEventListener('ended', onEnded);
  el.subs.hidden = !(useVideo && video.ondertitels?.length);
  el.total.textContent = fmt(duration());
  el.track.setAttribute('aria-valuemax', String(Math.round(duration())));
}

function onVideoError() {
  // De film is niet af te spelen: val terug op de demo-film zodat de stops bruikbaar blijven.
  el.videoError.hidden = false;
  el.videoError.textContent = T('fout_video', 'De film kan nu niet worden afgespeeld.');
  setupPlayer({ ...state.content.video, src: null });
  renderMarks();
  safePlay();
}

function onEnded() {
  // Op een expositiescherm loopt de film door: terug naar het begin.
  state.player.currentTime = 0;
  safePlay();
}

function safePlay() {
  const p = state.player?.play();
  if (p?.catch) p.catch(() => { /* autoplay geblokkeerd; de bezoeker kan op Afspelen tikken */ });
  updatePlayButton();
}

function togglePlay() {
  if (isPlaying()) state.player.pause();
  else safePlay();
  updatePlayButton();
  announce(isPlaying() ? T('knop_afspelen', 'Afspelen') : T('knop_pauze', 'Pauze'));
}

function updatePlayButton() {
  const playing = isPlaying();
  el.play.classList.toggle('is-playing', playing);
  // Het label beschrijft de actie die de knop uitvoert
  el.playLabel.textContent = playing ? T('knop_pauze', 'Pauze') : T('knop_afspelen', 'Afspelen');
}

function seek(t) {
  state.player.currentTime = Math.min(Math.max(0, t), Math.max(0, duration() - 0.05));
  update(true);
}

function updateSubtitles() {
  if (state.isDemo) return;
  const tracks = [...el.video.textTracks];
  // Alleen ondertitels in de gekozen taal; geen andere taal als terugval.
  const match = tracks.find((tr) => tr.language === state.lang);
  tracks.forEach((tr) => { tr.mode = state.subsOn && tr === match ? 'showing' : 'disabled'; });
  el.subs.hidden = !match;
  el.subs.setAttribute('aria-pressed', String(state.subsOn));
}

// ---------------------------------------------------------------- stops (F5)

/** Index van het laatste hoofdstuk waarvan het tijdstip is gepasseerd. */
function stopIndexAt(t) {
  const list = stops();
  let idx = -1;
  for (let i = 0; i < list.length; i++) if (list[i].tijd <= t + 0.05) idx = i;
  return idx;
}

function nextStop() {
  const t = time();
  const s = stops().find((x) => x.tijd > t + 0.5);
  if (s) { seek(s.tijd); blip('tick'); } else seek(0);
}

function prevStop() {
  const t = time();
  const list = stops();
  // Binnen 3 s na het begin van een stop: naar de vorige; anders terug naar het begin van deze.
  const s = [...list].reverse().find((x) => x.tijd < t - 3);
  seek(s ? s.tijd : 0);
  blip('tick');
}

function openStop(index) {
  const s = stops()[index];
  if (!s) return;
  state.resumeAfterDialog = isPlaying();
  state.player.pause();
  updatePlayButton();

  el.stopTitle.textContent = s.titel;
  el.stopTime.textContent = fmt(s.tijd);
  renderRich(el.stopText, s.tekst);
  renderGallery(s.afbeeldingen || []);
  el.listen.hidden = !s.geluid;
  el.audio.pause();
  if (s.geluid) el.audio.src = s.geluid;

  el.dlgStop.showModal();
  el.dlgStop.scrollTop = 0;
  blip('open');
}

/** Archiefbeelden bij een stop: groot beeld + miniatuurknoppen (geen swipe nodig). */
function renderGallery(images) {
  el.stopMedia.hidden = images.length === 0;
  el.stopThumbs.replaceChildren();
  el.stopThumbs.hidden = images.length < 2;
  if (!images.length) {
    el.stopImg.removeAttribute('src');
    return;
  }
  const label = (n) => T('label_afbeelding', 'Afbeelding {n} van {totaal}').replace('{n}', n).replace('{totaal}', images.length);
  const show = (i) => {
    const img = images[i];
    el.stopImg.src = img.src;
    el.stopImg.alt = img.alt || '';
    el.stopCount.textContent = images.length > 1 ? `${label(i + 1)} ·` : '';
    [...el.stopThumbs.querySelectorAll('button')].forEach((b, j) => b.setAttribute('aria-pressed', String(i === j)));
  };
  images.forEach((img, i) => {
    const li = document.createElement('li');
    const b = document.createElement('button');
    b.type = 'button';
    b.className = 'thumb';
    b.setAttribute('aria-label', label(i + 1));
    const t = document.createElement('img');
    t.src = img.src;
    t.alt = '';
    t.loading = 'lazy';
    b.append(t);
    b.addEventListener('click', () => { show(i); blip('tick'); });
    li.append(b);
    el.stopThumbs.append(li);
  });
  show(0);
}

// ---------------------------------------------------------------- tijdlijn en markeringen

function renderMarks() {
  el.marks.replaceChildren();
  const d = duration();
  stops().forEach((s, i) => {
    const li = document.createElement('li');
    li.style.left = `${(s.tijd / d) * 100}%`;
    const b = document.createElement('button');
    b.type = 'button';
    b.className = 'mark';
    b.textContent = String(i + 1);
    b.setAttribute('aria-label', `${i + 1}. ${s.titel} (${fmt(s.tijd)})`);
    b.addEventListener('click', () => { seek(s.tijd); blip('tick'); });
    li.append(b);
    el.marks.append(li);
  });
  el.total.textContent = fmt(d);
  el.track.setAttribute('aria-valuemax', String(Math.round(d)));
}

function timeFromTrack(clientX) {
  const r = el.track.getBoundingClientRect();
  return Math.min(1, Math.max(0, (clientX - r.left) / r.width)) * duration();
}

el.track.addEventListener('pointerdown', (ev) => {
  el.track.setPointerCapture(ev.pointerId);
  state.dragging = { type: 'track', wasPlaying: isPlaying() };
  state.player.pause();
  seek(timeFromTrack(ev.clientX));
});
el.track.addEventListener('pointermove', (ev) => {
  if (state.dragging?.type === 'track') seek(timeFromTrack(ev.clientX));
});
const endTrackDrag = () => {
  if (state.dragging?.type !== 'track') return;
  if (state.dragging.wasPlaying) safePlay();
  state.dragging = null;
  updatePlayButton();
};
el.track.addEventListener('pointerup', endTrackDrag);
el.track.addEventListener('pointercancel', endTrackDrag);
el.track.addEventListener('keydown', (ev) => {
  const t = time();
  const map = {
    ArrowRight: t + CONFIG.seekStep, ArrowUp: t + CONFIG.seekStep,
    ArrowLeft: t - CONFIG.seekStep, ArrowDown: t - CONFIG.seekStep,
    PageUp: t + 30, PageDown: t - 30, Home: 0, End: duration(),
  };
  if (ev.key in map) {
    ev.preventDefault();
    seek(map[ev.key]);
  }
});

// ---------------------------------------------------------------- slepen over het beeld

el.scrub.addEventListener('pointerdown', (ev) => {
  if (!state.interactive) return;
  el.scrub.setPointerCapture(ev.pointerId);
  state.dragging = { type: 'scrub', x: ev.clientX, start: time(), wasPlaying: isPlaying(), moved: false };
});
el.scrub.addEventListener('pointermove', (ev) => {
  const d = state.dragging;
  if (d?.type !== 'scrub') return;
  const dx = ev.clientX - d.x;
  if (!d.moved && Math.abs(dx) < 12) return;
  if (!d.moved) {
    d.moved = true;
    state.player.pause();
    el.scrub.classList.add('is-dragging');
    el.bubble.hidden = false;
    el.scrubHint.classList.remove('is-shown');
  }
  const span = Math.min(duration(), CONFIG.dragFullWidth);
  seek(d.start + (dx / el.scrub.clientWidth) * span);
  el.bubble.textContent = fmt(time());
});
const endScrub = () => {
  const d = state.dragging;
  if (d?.type !== 'scrub') return;
  state.dragging = null;
  el.scrub.classList.remove('is-dragging');
  el.bubble.hidden = true;
  if (!d.moved) togglePlay();            // korte tik op het beeld = afspelen/pauzeren
  else if (d.wasPlaying) safePlay();
  updatePlayButton();
};
el.scrub.addEventListener('pointerup', endScrub);
el.scrub.addEventListener('pointercancel', endScrub);

// ---------------------------------------------------------------- mini-map (F6)

const SVG = 'http://www.w3.org/2000/svg';
const svgEl = (name, attrs = {}) => {
  const n = document.createElementNS(SVG, name);
  Object.entries(attrs).forEach(([k, v]) => n.setAttribute(k, v));
  return n;
};
let mapMe = null;
let mapPts = [];

function renderMinimap() {
  const svg = el.minimap;
  svg.replaceChildren();
  svg.setAttribute('role', 'img');
  const list = stops();
  mapPts = [];

  // Decoratieve straten
  [[8, 30, 92, 34], [6, 62, 94, 58], [20, 5, 28, 95], [80, 4, 72, 96]].forEach(([x1, y1, x2, y2]) => {
    svg.append(svgEl('line', { x1, y1, x2, y2, class: 'street' }));
  });

  if (list.length) {
    const pts = list.map((s) => `${s.x},${s.y}`);
    // De gracht loopt door tot buiten de kaart, van noord naar zuid
    const first = list[0];
    const last = list[list.length - 1];
    const path = `${first.x},0 ${pts.join(' ')} ${last.x},100`;
    svg.append(svgEl('polyline', { points: path, class: 'water-edge' }));
    svg.append(svgEl('polyline', { points: path, class: 'water' }));
  }

  list.forEach((s, i) => {
    // Kaartpunten zijn tikbaar; de genummerde knoppen onder de tijdlijn zijn het toegankelijke alternatief.
    const hit = svgEl('circle', { cx: s.x, cy: s.y, r: 9, class: 'hit' });
    const pt = svgEl('circle', { cx: s.x, cy: s.y, r: 3.2, class: 'pt' });
    const go = () => { seek(s.tijd); blip('tick'); };
    hit.addEventListener('click', go);
    pt.addEventListener('click', go);
    svg.append(pt, hit);
    mapPts.push(pt);
  });

  const north = svgEl('text', { x: 92, y: 10, class: 'north', 'text-anchor': 'middle' });
  north.textContent = 'N';
  svg.append(north, svgEl('path', { d: 'M92 12 L92 20 M89 15 L92 12 L95 15', stroke: '#010044', 'stroke-width': 1, fill: 'none' }));

  mapMe = svgEl('g', {});
  mapMe.append(svgEl('circle', { r: 3.5, class: 'me-ring' }), svgEl('circle', { r: 3.5, class: 'me' }));
  svg.append(mapMe);
}

/** Positie op de kaart: geïnterpoleerd tussen de twee stops rond het huidige tijdstip. */
function mapPosition(t) {
  const list = stops();
  if (!list.length) return { x: 50, y: 50 };
  if (t <= list[0].tijd) {
    const k = list[0].tijd > 0 ? t / list[0].tijd : 1;
    return { x: list[0].x, y: list[0].y * k };
  }
  for (let i = 0; i < list.length - 1; i++) {
    const a = list[i], b = list[i + 1];
    if (t >= a.tijd && t <= b.tijd) {
      const k = (t - a.tijd) / Math.max(0.001, b.tijd - a.tijd);
      return { x: a.x + (b.x - a.x) * k, y: a.y + (b.y - a.y) * k };
    }
  }
  const last = list[list.length - 1];
  const k = (t - last.tijd) / Math.max(0.001, duration() - last.tijd);
  return { x: last.x, y: last.y + (100 - last.y) * Math.min(1, k) };
}

// ---------------------------------------------------------------- hoofdlus

function update(force = false) {
  if (!state.player) return;
  const t = time();
  const d = duration();
  const pct = Math.min(100, (t / d) * 100);

  el.fill.style.width = `${pct}%`;
  el.thumb.style.left = `${pct}%`;
  el.now.textContent = fmt(t);
  const sec = Math.floor(t);
  if (force || sec !== state.lastValueNow) {
    state.lastValueNow = sec;
    el.track.setAttribute('aria-valuenow', String(sec));
    el.track.setAttribute('aria-valuetext', `${fmt(t)} / ${fmt(d)}`);
  }

  // Hoofdstuk
  const idx = stopIndexAt(t);
  const list = stops();
  if (idx !== state.currentStop || force) {
    state.currentStop = idx;
    const s = list[Math.max(0, idx)];
    el.chapter.textContent = s?.titel ?? T('app_titel', 'De Oudegracht');
    [...el.marks.querySelectorAll('.mark')].forEach((m, i) => {
      m.classList.toggle('is-passed', i < idx);
      m.classList.toggle('is-current', i === idx);
      if (i === idx) m.setAttribute('aria-current', 'step'); else m.removeAttribute('aria-current');
    });
    mapPts.forEach((p, i) => p.classList.toggle('is-passed', i <= idx));
    el.minimap.setAttribute('aria-label', `${T('label_kaart', 'Kaart van de route')}: ${el.chapter.textContent}`);
    if (state.interactive && idx >= 0) announce(`${T('label_hoofdstuk', 'Nu:')} ${list[idx].titel}`);
  }

  // Hotspot: zichtbaar vanaf het tijdstip van de stop, tot de volgende stop of hotspotWindow
  let hs = -1;
  if (idx >= 0) {
    const s = list[idx];
    const until = Math.min(s.tijd + CONFIG.hotspotWindow, list[idx + 1]?.tijd ?? Infinity);
    if (t >= s.tijd - 0.05 && t < until) hs = idx;
  }
  if (hs !== state.hotspotStop) {
    state.hotspotStop = hs;
    if (hs >= 0) {
      el.hotspotTitle.textContent = list[hs].titel;
      // Het eerste archiefbeeld verschijnt in de knop, op het moment dat die plek in beeld is.
      const first = list[hs].afbeeldingen?.[0];
      el.hotspot.classList.toggle('has-thumb', Boolean(first));
      el.hotspotThumb.hidden = !first;
      if (first) el.hotspotThumb.src = first.src;
      el.hotspot.setAttribute('aria-label', `${list[hs].titel} – ${T('knop_meer', 'Tik voor meer')}`);
      el.hotspot.hidden = false;
      requestAnimationFrame(() => el.hotspot.classList.add('is-visible'));
    } else {
      el.hotspot.classList.remove('is-visible');
      // Niet verbergen als de knop focus heeft (geen focusverlies voor toetsenbordgebruikers)
      if (document.activeElement !== el.hotspot) el.hotspot.hidden = true;
    }
  }

  // Mini-map
  if (mapMe) {
    const p = mapPosition(t);
    mapMe.setAttribute('transform', `translate(${p.x.toFixed(2)} ${p.y.toFixed(2)})`);
  }

  // Pijlen uitschakelen waar ze niets doen
  el.prev.disabled = t < 0.5;
}

function loop(now) {
  if (state.player instanceof DemoFilm) state.player.tick(now);
  update();
  requestAnimationFrame(loop);
}

// ---------------------------------------------------------------- start, hulp en reset (F2/F3/F4)

function showIntro(asHelp = false) {
  el.start.textContent = asHelp ? T('knop_sluiten', 'Sluiten') : T('knop_start', 'Start');
  el.start.dataset.help = asHelp ? '1' : '';
  if (!asHelp) {
    state.interactive = false;
    document.body.classList.remove('is-interactive');
  }
  if (!el.dlgIntro.open) el.dlgIntro.showModal();
  el.start.focus();
}

function startInteractive() {
  const wasInteractive = state.interactive;
  state.interactive = true;
  document.body.classList.add('is-interactive');
  if (!wasInteractive) {
    // Eerste aanraking: film vanaf het begin, bediening zichtbaar, hint over slepen
    seek(0);
    safePlay();
    el.scrubHint.classList.add('is-shown');
    setTimeout(() => el.scrubHint.classList.remove('is-shown'), 6000);
  }
  resetIdle();
}

el.dlgIntro.addEventListener('close', () => {
  startInteractive();
  blip('close');
});
el.help.addEventListener('click', () => showIntro(true));

let idleWarnTimer = 0;
let idleResetTimer = 0;
function resetIdle() {
  clearTimeout(idleWarnTimer);
  clearTimeout(idleResetTimer);
  if (!el.resetWarning.hidden) el.resetWarning.hidden = true;
  if (!state.interactive) return;
  idleWarnTimer = setTimeout(showResetWarning, CONFIG.idleWarnAfter);
  idleResetTimer = setTimeout(resetToAttract, CONFIG.idleResetAfter);
}

function showResetWarning() {
  el.resetWarning.hidden = false;
  el.stillHere.focus();
  blip('alert');
}

async function resetToAttract() {
  el.resetWarning.hidden = true;
  [el.dlgStop, el.dlgColofon].forEach((d) => d.open && d.close());
  el.audio.pause();
  setSound(false);
  state.subsOn = true;
  if (state.lang !== state.defaultLang) await loadLanguage(state.defaultLang, { keepTime: false });
  updateSubtitles();
  seek(0);
  safePlay();
  showIntro(false);
}

el.stillHere.addEventListener('click', resetIdle);
['pointerdown', 'keydown', 'wheel'].forEach((type) => {
  document.addEventListener(type, () => {
    if (state.interactive && el.resetWarning.hidden) resetIdle();
  }, { passive: true, capture: true });
});

// ---------------------------------------------------------------- knoppen

el.play.addEventListener('click', togglePlay);
el.next.addEventListener('click', nextStop);
el.prev.addEventListener('click', prevStop);
el.hotspot.addEventListener('click', () => openStop(state.hotspotStop >= 0 ? state.hotspotStop : state.currentStop));
el.hotspot.addEventListener('blur', () => { if (state.hotspotStop < 0) el.hotspot.hidden = true; });
el.sound.addEventListener('click', () => setSound(!state.soundOn));
el.subs.addEventListener('click', () => { state.subsOn = !state.subsOn; updateSubtitles(); });
el.colofon.addEventListener('click', () => {
  state.resumeAfterDialog = isPlaying();
  el.dlgColofon.showModal();
  blip('open');
});
el.listen.addEventListener('click', () => {
  el.audio.currentTime = 0;
  el.audio.play().catch(() => {});
});

[el.dlgStop, el.dlgColofon].forEach((dlg) => {
  dlg.addEventListener('close', () => {
    el.audio.pause();
    blip('close');
    if (state.resumeAfterDialog) safePlay();
    state.resumeAfterDialog = false;
  });
  // Tik naast het paneel (op de achtergrond) sluit het ook
  dlg.addEventListener('click', (ev) => { if (ev.target === dlg) dlg.close(); });
});

// Toetsenbord: spatie = afspelen/pauze, pijlen = stops (als er geen invoerelement focus heeft)
document.addEventListener('keydown', (ev) => {
  if (!state.interactive || document.querySelector('dialog[open]')) return;
  const tag = document.activeElement?.tagName;
  if (document.activeElement === el.track || tag === 'BUTTON' && (ev.key === ' ' || ev.key === 'Enter')) return;
  if (ev.key === ' ') { ev.preventDefault(); togglePlay(); }
  else if (ev.key === 'ArrowRight') { ev.preventDefault(); nextStop(); }
  else if (ev.key === 'ArrowLeft') { ev.preventDefault(); prevStop(); }
});

// ---------------------------------------------------------------- opstarten

async function init() {
  try {
    await loadLanguage(null, { keepTime: false });
  } catch (err) {
    console.error(err);
    el.videoError.hidden = false;
    el.videoError.textContent = 'De inhoud kan op dit moment niet worden geladen.';
    return;
  }
  setSound(false);
  document.body.classList.remove('is-loading');
  // Attract mode: de film speelt stil (muted) achter de start-pop-up
  safePlay();
  showIntro(false);
  if (reducedMotion) el.scrubHint.classList.add('is-shown');
  requestAnimationFrame(loop);
}

init();
