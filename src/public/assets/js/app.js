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

const CONFIG = {
  api: 'api/content.php',
  demo: 'assets/data/demo-content.json',
  hotspotWindow: 45,       // s dat een hotspot maximaal zichtbaar blijft (anders tot de volgende stop)
  seekStep: 5,             // s per pijltoets op de tijdlijn
  dragFullWidth: 120,      // s die een sleepbeweging over de hele schermbreedte overbrugt
  stopAutoClose: 15_000,   // ms zonder aanraking in het stop-paneel → paneel sluit en de film loopt verder
  autoResumeAfter: 30_000, // ms dat de film gepauzeerd staat → film loopt vanzelf verder
  slideInterval: 3_000,    // ms per beeld in de diavoorstelling van een stop (bij 2+ beelden)
  mapShrinkAfter: 10_000,  // ms zonder aanraking op de vergrote kaart → kaart weer klein
};

const $ = (sel) => document.querySelector(sel);
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const el = {
  video: $('#video'), screen: $('#screen'),
  scrub: $('#scrub'), scrubHint: $('#scrub-hint'), bubble: $('#scrub-bubble'), videoError: $('#video-error'),
  hotspot: $('#hotspot'), hotspotTitle: $('#hotspot-title'),
  prev: $('#btn-prev'), next: $('#btn-next'),
  langs: [$('#langs'), $('#intro-langs')],
  play: $('#btn-play'), playLabel: $('#play-label'),
  fullscreen: $('#btn-fullscreen'), colofon: $('#btn-colofon'),

  minimap: $('#minimap'), mapBox: $('#minimap-box'), mapZoom: $('#btn-map-zoom'), chapter: $('#chapter-name'),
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
  player: null,         // HTMLVideoElement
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

/** De film heeft geen geluid van betekenis: geluid staat altijd uit (geen geluidsknop). */
function setSound(on) {
  state.soundOn = on;
  el.video.muted = !on;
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

  renderMap();
  renderMosaic();
  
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
  state.player = el.video;
  el.videoError.hidden = true;
  el.video.replaceChildren();
  el.video.muted = !state.soundOn;
  el.video.loop = false;

  if (!video?.src) {
    el.video.removeAttribute('src');
    el.video.load();
    onVideoError();
    return;
  }

  el.video.src = video.src;
  if (video.poster) el.video.poster = video.poster;
  (video.ondertitels || []).forEach((s) => {
    const tr = document.createElement('track');
    tr.srclang = s.lang;
    tr.label = s.label;
    tr.src = s.src;
    el.video.append(tr);
  });
  el.video.addEventListener('error', onVideoError, { once: true });
}

function onVideoError() {
  // De film is niet af te spelen (of er is nog geen video gekoppeld): toon een melding.
  el.videoError.hidden = false;
  el.videoError.textContent = T('fout_video', 'De film kan nu niet worden afgespeeld.');
}

el.video.addEventListener('ended', () => onEnded());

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
  armStopAutoClose();
}

// Het stop-paneel sluit vanzelf na CONFIG.stopAutoClose zonder aanraking; daarna loopt de film verder.
let stopAutoCloseTimer = 0;
function armStopAutoClose() {
  clearTimeout(stopAutoCloseTimer);
  stopAutoCloseTimer = setTimeout(() => {
    if (!el.dlgStop.open) return;
    // Nog aan het voorlezen? Dan wachten we tot het geluid klaar is.
    if (!el.audio.paused) { armStopAutoClose(); return; }
    state.resumeAfterDialog = true;
    el.dlgStop.close();
  }, CONFIG.stopAutoClose);
}
['pointerdown', 'keydown', 'wheel', 'scroll'].forEach((type) => {
  el.dlgStop.addEventListener(type, () => { if (el.dlgStop.open) armStopAutoClose(); }, { passive: true, capture: true });
});
el.dlgStop.addEventListener('close', () => clearTimeout(stopAutoCloseTimer));

/**
 * Mozaïek van vierkante kleurvlakjes en archiefbeelden (huisstijlelement uit de manual),
 * bovenaan de start-pop-up. Beelden komen uit de stops, dus uit het CMS.
 */
function renderMosaic() {
  const box = document.getElementById('intro-mosaic');
  if (!box) return;
  const imgs = [...new Set(stops().flatMap((s) => (s.afbeeldingen || []).map((a) => a.src)))];
  // Vast patroon (2 rijen van 8): b = beeld, anders een kleurvlakje
  const pattern = ['b', 'paars', 'b', 'beige', 'goud', 'b', 'lila', 'b',
    'goud-tint', 'b', 'leisteen', 'b', 'wit', 'b', 'paars', 'warmgrijs'];
  let n = 0;
  box.replaceChildren(...pattern.map((p) => {
    if (p === 'b' && imgs.length) {
      const img = document.createElement('img');
      img.src = imgs[n++ % imgs.length];
      img.alt = '';
      img.loading = 'lazy';
      return img;
    }
    const tile = document.createElement('span');
    tile.className = `t-${p === 'b' ? 'beige' : p}`;
    return tile;
  }));
}

/** Archiefbeelden bij een stop: groot beeld + miniatuurknoppen (geen swipe nodig). Bij 2+ beelden: diavoorstelling. */
let slideTimer = 0;
function stopSlideshow() { clearInterval(slideTimer); slideTimer = 0; }
el.dlgStop.addEventListener('close', stopSlideshow);

function renderGallery(images) {
  stopSlideshow();
  el.stopMedia.hidden = images.length === 0;
  el.stopThumbs.replaceChildren();
  el.stopThumbs.hidden = images.length < 2;
  if (!images.length) {
    el.stopImg.removeAttribute('src');
    return;
  }
  const label = (n) => T('label_afbeelding', 'Afbeelding {n} van {totaal}').replace('{n}', n).replace('{totaal}', images.length);
  let current = 0;
  const startSlideshow = () => {
    stopSlideshow();
    if (images.length < 2) return;
    slideTimer = setInterval(() => show((current + 1) % images.length), CONFIG.slideInterval);
  };
  const show = (i) => {
    current = i;
    const img = images[i];
    el.stopImg.classList.remove('is-entering');
    void el.stopImg.offsetWidth;            // animatie opnieuw starten
    el.stopImg.classList.add('is-entering');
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
    // Tik op een miniatuur: dat beeld tonen; de diavoorstelling telt vanaf daar opnieuw
    b.addEventListener('click', () => { show(i); startSlideshow(); blip('tick'); });
    li.append(b);
    el.stopThumbs.append(li);
  });
  show(0);
  startSlideshow();
}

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
// Echte kaart (OpenStreetMap) met de stops als punten. kaart_x/kaart_y uit het CMS zijn percentages van de kaart.
// Komt de boot bij een stop, dan verschijnt de korte naam (max. 15 tekens) naast dat punt.
// Kaartpunten zijn tikbaar; de pijlknoppen (vorige/volgende stop) zijn het alternatief voor toetsenbord en screenreader.

const LABEL_VOORAF = 6;   // s vóór een stop waarop de naam al verschijnt ("de boot komt eraan")
let mapMe = null;
let mapPts = [];
let mapLabel = null;

const kortLabel = (s) => {
  const k = (s.kort || s.titel || '').trim();
  return k.length > 15 ? `${k.slice(0, 14).trimEnd()}…` : k;
};

function renderMap() {
  const layer = el.minimap;
  layer.replaceChildren();
  state.labelStop = null;
  mapPts = [];

  stops().forEach((s) => {
    const pt = document.createElement('span');
    pt.className = 'map-pt';
    pt.style.left = `${s.x}%`;
    pt.style.top = `${s.y}%`;
    pt.addEventListener('click', () => { seek(s.tijd); safePlay(); });
    layer.append(pt);
    mapPts.push(pt);
  });

  mapMe = document.createElement('span');
  mapMe.className = 'map-me';
  mapLabel = document.createElement('span');
  mapLabel.className = 'map-label';
  mapLabel.hidden = true;
  layer.append(mapMe, mapLabel);
}

// Kaart vergroten: knop in de kaart. Zonder aanraking op de kaart gaat hij na CONFIG.mapShrinkAfter weer terug.
let mapShrinkTimer = 0;
function setMapLarge(on) {
  clearTimeout(mapShrinkTimer);
  el.mapBox.classList.toggle('is-large', on);
  el.mapZoom.setAttribute('aria-expanded', String(on));
  if (on) mapShrinkTimer = setTimeout(() => setMapLarge(false), CONFIG.mapShrinkAfter);
}
el.mapZoom.addEventListener('click', (ev) => {
  ev.stopPropagation();
  setMapLarge(!el.mapBox.classList.contains('is-large'));
  blip('tick');
});
el.mapBox.addEventListener('pointerdown', (ev) => {
  if (ev.target.closest('#btn-map-zoom')) return;
  if (el.mapBox.classList.contains('is-large')) setMapLarge(true);   // timer opnieuw starten
});

/** Welke stop krijgt een naam op de kaart: de stop waar de boot bijna is, anders de huidige. */
function labelStopAt(t) {
  const list = stops();
  const next = list.findIndex((s) => s.tijd > t);
  if (next >= 0 && list[next].tijd - t <= LABEL_VOORAF) return next;
  return stopIndexAt(t);
}

/** Positie van de boot op de kaart, geïnterpoleerd tussen de stops (de film vaart van zuid naar noord). */
function mapPosition(t) {
  const list = stops();
  if (!list.length) return { x: 50, y: 50 };
  if (t <= list[0].tijd) {
    const k = list[0].tijd > 0 ? t / list[0].tijd : 1;
    return { x: list[0].x, y: 100 + (list[0].y - 100) * k };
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
  return { x: last.x, y: last.y * (1 - Math.min(1, k) * 0.5) };
}

// ---------------------------------------------------------------- hoofdlus

function update(force = false) {
  if (!state.player) return;
  const t = time();

  // Hoofdstuk
  const idx = stopIndexAt(t);
  const list = stops();
  if (idx !== state.currentStop || force) {
    state.currentStop = idx;
    const s = list[Math.max(0, idx)];
    el.chapter.textContent = s?.titel ?? T('app_titel', 'De Oudegracht');
    mapPts.forEach((p, i) => {
      p.classList.toggle('is-passed', i < idx);
      p.classList.toggle('is-current', i === idx);
    });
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

  // Positie van de boot op de kaart
  if (mapMe) {
    const p = mapPosition(t);
    mapMe.style.left = `${p.x}%`;
    mapMe.style.top = `${p.y}%`;

    // Naam van de stop waar de boot bij is (of bijna is)
    const li = labelStopAt(t);
    const s = list[li];
    if (s && state.labelStop !== li) {
      state.labelStop = li;
      mapLabel.textContent = kortLabel(s);
      mapLabel.style.top = `${s.y}%`;
      // Rechts van het punt, of links als het punt rechts op de kaart ligt
      mapLabel.classList.toggle('map-label--left', s.x > 55);
      mapLabel.style.left = s.x > 55 ? '' : `${s.x}%`;
      mapLabel.style.right = s.x > 55 ? `${100 - s.x}%` : '';
      mapLabel.hidden = false;
      mapPts.forEach((p, i) => p.classList.toggle('is-labelled', i === li));
    } else if (!s && state.labelStop !== -1) {
      state.labelStop = -1;
      mapLabel.hidden = true;
    }
  }

  // Pijlen uitschakelen waar ze niets doen
  el.prev.disabled = t < 0.5;
}

function loop(now) {
  update();
  checkAutoResume(now);
  requestAnimationFrame(loop);
}

// Staat de film CONFIG.autoResumeAfter stil (zonder open paneel of sleepbeweging), dan loopt hij vanzelf verder.
let pausedSince = 0;
function checkAutoResume(now) {
  const waiting = state.interactive && state.player && !isPlaying()
    && !state.dragging && !document.querySelector('dialog[open]');
  if (!waiting) { pausedSince = 0; return; }
  if (!pausedSince) pausedSince = now;
  else if (now - pausedSince >= CONFIG.autoResumeAfter) {
    pausedSince = 0;
    safePlay();
  }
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
}

// Geen automatische reset: de film loopt eindeloos door (zie onEnded).
// Het startscherm verschijnt alleen bij het (her)laden van de pagina.
el.dlgIntro.addEventListener('close', () => {
  startInteractive();
  blip('close');
});

// ---------------------------------------------------------------- knoppen

el.play.addEventListener('click', togglePlay);

// Volledig scherm (in kioskmodus is de browser al schermvullend; dan is de knop niet nodig maar onschadelijk)
if (document.fullscreenEnabled) {
  el.fullscreen.hidden = false;
  el.fullscreen.addEventListener('click', () => {
    if (document.fullscreenElement) document.exitFullscreen();
    else document.documentElement.requestFullscreen().catch(() => {});
  });
  document.addEventListener('fullscreenchange', () => {
    el.fullscreen.setAttribute('aria-pressed', String(Boolean(document.fullscreenElement)));
  });
}
el.next.addEventListener('click', nextStop);
el.prev.addEventListener('click', prevStop);
el.hotspot.addEventListener('click', () => openStop(state.hotspotStop >= 0 ? state.hotspotStop : state.currentStop));
el.hotspot.addEventListener('blur', () => { if (state.hotspotStop < 0) el.hotspot.hidden = true; });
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
  if (tag === 'BUTTON' && (ev.key === ' ' || ev.key === 'Enter')) return;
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
