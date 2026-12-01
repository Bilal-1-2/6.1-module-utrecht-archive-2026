/**
 * Getekende demo-film van de Oudegracht.
 * Wordt gebruikt zolang Het Utrechts Archief de echte video nog niet heeft aangeleverd
 * (of als de video niet kan worden afgespeeld). Het beeld is een functie van de tijd,
 * zodat slepen, springen en terugspoelen precies werken zoals bij een echte video.
 *
 * Dezelfde interface als een HTMLMediaElement voor wat de app gebruikt:
 * currentTime, duration, paused, play(), pause(), addEventListener('ended').
 */

const PAARS = '#010044';
const GOUD = '#b2910a';

// Deterministische "random" zodat elk huis er bij elk tijdstip hetzelfde uitziet.
function rand(seed) {
  let x = Math.sin(seed * 127.1 + 311.7) * 43758.5453;
  return x - Math.floor(x);
}

const FACADES = ['#7a3b2e', '#8e4a35', '#5c2d26', '#a0603f', '#6b4a3a', '#3f3a52', '#9a7b55', '#734236', '#4b2f2a', '#b88a5a'];

export class DemoFilm extends EventTarget {
  constructor(canvas, duration = 240) {
    super();
    this.canvas = canvas;
    this.ctx = canvas.getContext('2d');
    this.duration = duration;
    this._t = 0;
    this.paused = true;
    this._last = 0;
    this.stops = [];
    this._resize = this._resize.bind(this);
    window.addEventListener('resize', this._resize);
    this._resize();
  }

  get currentTime() { return this._t; }
  set currentTime(v) { this._t = Math.min(Math.max(0, v), this.duration); this.render(); }

  play() { this.paused = false; this._last = performance.now(); return Promise.resolve(); }
  pause() { this.paused = true; }

  /** Door de app per animatieframe aangeroepen. */
  tick(now) {
    if (!this.paused) {
      const dt = Math.min(0.1, (now - this._last) / 1000);
      this._t += dt;
      if (this._t >= this.duration) {
        this._t = this.duration;
        this.paused = true;
        this.dispatchEvent(new Event('ended'));
      }
    }
    this._last = now;
    this.render();
  }

  destroy() { window.removeEventListener('resize', this._resize); }

  _resize() {
    const r = this.canvas.getBoundingClientRect();
    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    // Maximaal ±1920 px breed renderen: scherp genoeg en zuinig op een digibord.
    const scale = Math.min(dpr, 1920 / Math.max(1, r.width));
    this.canvas.width = Math.max(1, Math.round(r.width * scale));
    this.canvas.height = Math.max(1, Math.round(r.height * scale));
    this.render();
  }

  render() {
    const { ctx } = this;
    const W = this.canvas.width;
    const H = this.canvas.height;
    if (W < 2 || H < 2) return;
    const t = this._t;
    const p = t / this.duration;        // 0..1 voortgang
    const u = H / 100;                  // hoogte-eenheid
    const travel = t * u * 9;           // afgelegde afstand (px) — de boot vaart naar rechts

    // Lucht: van ochtend naar gouden avond
    const sky = ctx.createLinearGradient(0, 0, 0, H * 0.55);
    sky.addColorStop(0, mix('#9fc3d9', '#2a2770', p));
    sky.addColorStop(1, mix('#f4ead2', '#e9b964', p));
    ctx.fillStyle = sky;
    ctx.fillRect(0, 0, W, H);

    // Zon
    ctx.fillStyle = `rgba(255, 236, 170, ${0.65 - p * 0.2})`;
    ctx.beginPath();
    ctx.arc(W * (0.2 + p * 0.6), H * (0.1 + p * 0.28), u * 5, 0, Math.PI * 2);
    ctx.fill();

    // Wolken (traag)
    ctx.fillStyle = 'rgba(255,255,255,.55)';
    for (let i = 0; i < 6; i++) {
      const x = mod(i * W * 0.37 - travel * 0.05, W * 1.4) - W * 0.2;
      const y = H * (0.06 + rand(i) * 0.14);
      cloud(ctx, x, y, u * (4 + rand(i + 9) * 4));
    }

    // Domtoren in de verte: komt in beeld rond 2/3 van de film
    const domX = W * 0.5 + (t - this.duration * 0.68) * -u * 2.2;
    if (domX > -W * 0.2 && domX < W * 1.2) domTower(ctx, domX, H * 0.47, u);

    // Achterste rij huizen (parallax), voorste rij met werven
    houses(ctx, W, H, u, travel * 0.45, H * 0.47, 0.62, 1000);
    houses(ctx, W, H, u, travel, H * 0.56, 1, 0);

    // Werf (kade op waterniveau) met werfkelders
    const wharfTop = H * 0.56;
    ctx.fillStyle = '#8b7d6b';
    ctx.fillRect(0, wharfTop, W, u * 7);
    ctx.fillStyle = '#5b4f43';
    const archW = u * 9;
    for (let x = -mod(travel, archW * 1.6); x < W; x += archW * 1.6) {
      ctx.beginPath();
      ctx.moveTo(x, wharfTop + u * 7);
      ctx.lineTo(x, wharfTop + u * 3);
      ctx.quadraticCurveTo(x + archW / 2, wharfTop - u * 0.5, x + archW, wharfTop + u * 3);
      ctx.lineTo(x + archW, wharfTop + u * 7);
      ctx.fill();
    }
    ctx.fillStyle = '#a89a86';
    ctx.fillRect(0, wharfTop + u * 7, W, u * 1.2);

    // Water
    const waterTop = wharfTop + u * 8.2;
    const water = ctx.createLinearGradient(0, waterTop, 0, H);
    water.addColorStop(0, mix('#4d7d92', '#3a3a6e', p));
    water.addColorStop(1, mix('#1e4153', '#12123a', p));
    ctx.fillStyle = water;
    ctx.fillRect(0, waterTop, W, H - waterTop);

    // Rimpelingen en weerspiegeling
    ctx.strokeStyle = 'rgba(255,255,255,.18)';
    ctx.lineWidth = Math.max(1, u * 0.25);
    for (let i = 0; i < 40; i++) {
      const y = waterTop + (H - waterTop) * rand(i + 50);
      const x = mod(rand(i + 80) * W * 1.5 - travel * (1.1 + rand(i) * 0.4) + Math.sin(t * 1.3 + i) * u, W * 1.5) - W * 0.25;
      const len = u * (3 + rand(i + 20) * 6);
      ctx.beginPath();
      ctx.moveTo(x, y);
      ctx.lineTo(x + len, y);
      ctx.stroke();
    }

    // Brug: elke ±40 seconden vaart de boot onder een brug door
    const bridgeEvery = 40 * u * 9;
    const bx = W * 1.1 - mod(travel + W * 0.3, bridgeEvery);
    if (bx > -W * 0.6 && bx < W * 1.2) bridge(ctx, bx, wharfTop, waterTop, u);

    // Voorsteven van de rondvaartboot onderin (kijkrichting)
    boat(ctx, W, H, u, t);

    // Vignet
    const vg = ctx.createRadialGradient(W / 2, H / 2, H * 0.3, W / 2, H / 2, H * 0.95);
    vg.addColorStop(0, 'rgba(1,0,68,0)');
    vg.addColorStop(1, 'rgba(1,0,68,.45)');
    ctx.fillStyle = vg;
    ctx.fillRect(0, 0, W, H);
  }
}

function houses(ctx, W, H, u, offset, base, scale, seedBase) {
  const unit = u * 11 * scale;
  const first = Math.floor(offset / unit) - 1;
  const count = Math.ceil(W / unit) + 3;
  for (let k = 0; k < count; k++) {
    const i = first + k;
    const seed = i + seedBase;
    const w = unit * (0.85 + rand(seed) * 0.3);
    const x = i * unit - offset;
    const h = u * scale * (20 + rand(seed + 1) * 14);
    const top = base - h;
    const color = FACADES[Math.floor(rand(seed + 2) * FACADES.length)];
    ctx.fillStyle = scale < 1 ? shade(color, -0.25) : color;
    ctx.fillRect(x, top, w + 1, h);

    // Gevel: trap-, klok- of tuitgevel
    const kind = Math.floor(rand(seed + 3) * 3);
    ctx.beginPath();
    if (kind === 0) {
      const steps = 3, sw = w / (steps * 2), sh = u * scale * 2.2;
      ctx.moveTo(x, top);
      for (let s = 0; s < steps; s++) { ctx.lineTo(x + sw * s, top - sh * s); ctx.lineTo(x + sw * (s + 1), top - sh * s); }
      ctx.lineTo(x + w - sw * steps, top - sh * steps);
      for (let s = steps - 1; s >= 0; s--) { ctx.lineTo(x + w - sw * (s + 1), top - sh * s); ctx.lineTo(x + w - sw * s, top - sh * s); }
      ctx.lineTo(x + w, top);
    } else if (kind === 1) {
      ctx.moveTo(x + w * 0.15, top);
      ctx.quadraticCurveTo(x + w * 0.2, top - u * scale * 6, x + w * 0.5, top - u * scale * 8);
      ctx.quadraticCurveTo(x + w * 0.8, top - u * scale * 6, x + w * 0.85, top);
    } else {
      ctx.moveTo(x, top);
      ctx.lineTo(x + w / 2, top - u * scale * 7);
      ctx.lineTo(x + w, top);
    }
    ctx.closePath();
    ctx.fill();

    // Ramen
    ctx.fillStyle = scale < 1 ? 'rgba(255,230,160,.35)' : 'rgba(240,232,210,.85)';
    const cols = 2 + Math.floor(rand(seed + 4) * 2);
    const rows = Math.max(2, Math.floor(h / (u * scale * 6.5)));
    const ww = w / (cols * 2 + 1);
    const wh = u * scale * 3.6;
    for (let r = 0; r < rows; r++) {
      for (let c = 0; c < cols; c++) {
        const wx = x + ww * (1 + c * 2);
        const wy = top + u * scale * 2.5 + r * (h - u * scale * 4) / rows;
        ctx.fillRect(wx, wy, ww, wh);
      }
    }
    // Voeg tussen de huizen
    ctx.fillStyle = 'rgba(0,0,0,.25)';
    ctx.fillRect(x + w - 1, top, 2, h);
  }
}

function domTower(ctx, x, base, u) {
  ctx.fillStyle = '#6e6a86';
  const w = u * 7;
  ctx.fillRect(x - w / 2, base - u * 34, w, u * 34);
  ctx.fillRect(x - w * 0.38, base - u * 44, w * 0.76, u * 10);
  // Lantaarn
  ctx.beginPath();
  ctx.moveTo(x - w * 0.3, base - u * 44);
  ctx.lineTo(x - w * 0.22, base - u * 51);
  ctx.lineTo(x + w * 0.22, base - u * 51);
  ctx.lineTo(x + w * 0.3, base - u * 44);
  ctx.fill();
  ctx.fillRect(x - u * 0.3, base - u * 55, u * 0.6, u * 4);
  ctx.fillStyle = 'rgba(255,255,255,.35)';
  for (let i = 0; i < 4; i++) ctx.fillRect(x - u * 0.8, base - u * (30 - i * 7), u * 1.6, u * 4);
}

function bridge(ctx, x, wharfTop, waterTop, u) {
  const w = u * 70;
  ctx.fillStyle = '#7d6b5a';
  ctx.fillRect(x, wharfTop - u * 4, w, u * 5);
  ctx.beginPath();
  ctx.moveTo(x, wharfTop + u);
  ctx.lineTo(x, waterTop + u * 2);
  ctx.lineTo(x + w * 0.2, waterTop + u * 2);
  ctx.quadraticCurveTo(x + w / 2, wharfTop - u * 2, x + w * 0.8, waterTop + u * 2);
  ctx.lineTo(x + w, waterTop + u * 2);
  ctx.lineTo(x + w, wharfTop + u);
  ctx.closePath();
  ctx.fill();
  ctx.fillStyle = PAARS;
  ctx.fillRect(x, wharfTop - u * 6, w, u * 0.8);
  for (let i = 0; i <= 10; i++) ctx.fillRect(x + (w / 10) * i - u * 0.3, wharfTop - u * 6, u * 0.6, u * 2.4);
}

function boat(ctx, W, H, u, t) {
  const bob = Math.sin(t * 2.1) * u * 0.4;
  ctx.fillStyle = PAARS;
  ctx.beginPath();
  ctx.moveTo(W * 0.28, H + 2);
  ctx.quadraticCurveTo(W * 0.5, H * 0.86 + bob, W * 0.72, H + 2);
  ctx.closePath();
  ctx.fill();
  ctx.strokeStyle = GOUD;
  ctx.lineWidth = u * 0.7;
  ctx.beginPath();
  ctx.moveTo(W * 0.31, H + 2);
  ctx.quadraticCurveTo(W * 0.5, H * 0.89 + bob, W * 0.69, H + 2);
  ctx.stroke();
}

function cloud(ctx, x, y, r) {
  ctx.beginPath();
  ctx.arc(x, y, r, 0, Math.PI * 2);
  ctx.arc(x + r * 1.1, y - r * 0.4, r * 1.2, 0, Math.PI * 2);
  ctx.arc(x + r * 2.3, y, r * 0.9, 0, Math.PI * 2);
  ctx.fill();
}

function mod(a, n) { return ((a % n) + n) % n; }

function hex(c) { const n = parseInt(c.slice(1), 16); return [(n >> 16) & 255, (n >> 8) & 255, n & 255]; }
function mix(a, b, k) {
  const A = hex(a), B = hex(b);
  return `rgb(${A.map((v, i) => Math.round(v + (B[i] - v) * k)).join(',')})`;
}
function shade(c, k) {
  return `rgb(${hex(c).map((v) => Math.round(Math.max(0, Math.min(255, v * (1 + k))))).join(',')})`;
}
