// Reproductor propio: barra, letra que se enciende palabra por palabra y un rayo que cae con la canción.
{
const $ = id => document.getElementById(id), bs = [...document.querySelectorAll('.play')];
const temas = [...new Map(bs.map(b => [b.dataset.id, b.dataset])).values()];
const a = new Audio(), cab = $('cab'), hilo = $('hilo'), lienzo = $('ch'), g = lienzo.getContext('2d'), letra = $('letra'), cola = $('cola'), tapa = $('ctapa');
const quieto = matchMedia('(prefers-reduced-motion:reduce)'), PLAY = 'M6 3v18l15-9z', PAUSA = 'M5 3h5v18H5zM14 3h5v18h-5z';
let c = null, lineas = [], botones = [], sinc = false, actual = -1, palabras = -1, libre = 0, azar = false, repetir = false, historia = [], arrastre = null, vez = 0, error = false;
const mm = s => Math.floor(s / 60) + ':' + String(Math.floor(s % 60)).padStart(2, '0');
// En los adelantos el archivo puede anunciar la duración completa; manda la de la canción.
const dur = () => Number(c?.s) || (isFinite(a.duration) ? a.duration : 0);

const pintar = () => {
  const suena = !a.paused;
  for (const id of ['mp', 'cp']) { $(id).setAttribute('aria-label', suena ? 'Pausar' : 'Reproducir'); $(id).querySelector('path').setAttribute('d', suena ? PAUSA : PLAY); }
  for (const x of bs) { const si = x.dataset.id === c?.id; x.classList.toggle('on', si && suena); x.setAttribute('aria-pressed', String(si && suena)); }
  for (const x of cola.querySelectorAll('button')) if (x.dataset.id === c?.id) x.setAttribute('aria-current', 'true'); else x.removeAttribute('aria-current');
  animar(); velar();
};
const decir = t => { if ($('ml').textContent !== t) $('ml').textContent = t; };
const tocar = () => { oir(); return a.play().catch(e => { if (e.name !== 'AbortError' && e.name !== 'NotAllowedError') { error = true; decir('No se pudo reproducir'); $('cd').textContent = 'No se pudo reproducir. Prueba otra vez.'; } pintar(); }); };

// ---- Sonido: ecualizador, ambientes y energía para el rayo.
// En celulares solo se activa si alguien cambia el sonido: procesar el audio puede cortarlo al bloquear la pantalla.
const guardado = (k, d) => { try { return JSON.parse(localStorage.getItem('pedrixx-' + k)) ?? d; } catch { return d; } };
const guardar = (k, v) => { try { localStorage.setItem('pedrixx-' + k, JSON.stringify(v)); } catch {} };
const BANDAS = [['Graves', 60, 'lowshelf'], ['Bajos', 230, 'peaking'], ['Medios', 910, 'peaking'], ['Voz', 3600, 'peaking'], ['Brillo', 12000, 'highshelf']];
const AJUSTES = {Natural: [0, 0, 0, 0, 0], 'Más bajo': [8, 5, -1, 0, 1], 'Voz clara': [-4, -2, 3, 6, 2], Fiesta: [7, 3, -2, 3, 6], Noche: [-5, 1, 2, 0, -6]};
// [velocidad, cantidad de eco, corte de agudos]
const AMBIENTES = {Estudio: [1, 0, 20000], Concierto: [1, .42, 20000], Lenta: [.84, .3, 20000], Rápida: [1.17, 0, 20000], 'Bajo el agua': [1, .15, 700]};
const son = {eq: [0, 0, 0, 0, 0], amb: 'Estudio'};
{ const g0 = guardado('sonido', null); if (Array.isArray(g0?.eq) && g0.eq.length === 5 && g0.eq.every(Number.isFinite)) son.eq = g0.eq.map(v => Math.max(-12, Math.min(12, v))); if (AMBIENTES[g0?.amb]) son.amb = g0.amb; }
const filtro = (x, i) => { const f = x.createBiquadFilter(); [, f.frequency.value, f.type] = BANDAS[i]; f.Q.value = .9; f.gain.value = son.eq[i]; return f; };
// Curva real del ecualizador: sirve para dibujarla y para bajar el volumen justo lo que evita la distorsión.
const N = 96, hz = Float32Array.from({length: N}, (_, i) => 30 * (18000 / 30) ** (i / (N - 1))), OC = window.OfflineAudioContext && new OfflineAudioContext(1, 1, 44100);
const curva = () => {
  const r = new Float32Array(N); if (!OC) return r;
  const m = new Float32Array(N), f = new Float32Array(N);
  BANDAS.forEach((_, i) => { filtro(OC, i).getFrequencyResponse(hz, m, f); for (let j = 0; j < N; j++) r[j] += 20 * Math.log10(m[j]); });
  return r;
};
let ac = null, an = null, datos = null, energia = 0, nodos = null;
const eco = () => {
  const n = ac.sampleRate * 2.4 | 0, b = ac.createBuffer(2, n, ac.sampleRate);
  for (let k = 0; k < 2; k++) { const d = b.getChannelData(k); for (let i = 0; i < n; i++) d[i] = (Math.random() * 2 - 1) * (1 - i / n) ** 3.2; }
  return b;
};
const ajustarSonido = () => {
  const [v, mojado, corte] = AMBIENTES[son.amb];
  a.preservesPitch = a.webkitPreservesPitch = false; a.defaultPlaybackRate = a.playbackRate = v;
  if (!nodos) return;
  const t = ac.currentTime, ir = (p, x) => p.setTargetAtTime(x, t, .04);
  nodos.fs.forEach((f, i) => ir(f.gain, son.eq[i]));
  ir(nodos.pre.gain, 10 ** (-Math.max(0, ...curva()) / 20) * (1 - mojado * .3)); ir(nodos.eco.gain, mojado); ir(nodos.agua.frequency, Math.min(corte, ac.sampleRate / 2.1));
};
const alterado = () => son.eq.some(v => v) || AMBIENTES[son.amb][1] > 0 || AMBIENTES[son.amb][2] < 20000;
const oir = () => {
  const AC = window.AudioContext || window.webkitAudioContext;
  if (ac) { if (ac.state !== 'running') ac.resume().catch(() => {}); return; }
  if (!AC || !(alterado() || matchMedia('(hover:hover) and (pointer:fine)').matches)) return;
  try { if (navigator.audioSession) navigator.audioSession.type = 'playback'; } catch {}
  ac = new AC();
  // Se conecta solo cuando el navegador ya lo dejó arrancar; si no, la canción sonaría muda.
  ac.resume().then(() => {
    if (ac.state !== 'running' || nodos) return;
    const pre = ac.createGain(), fs = BANDAS.map((_, i) => filtro(ac, i)), agua = ac.createBiquadFilter(), cv = ac.createConvolver(), ge = ac.createGain();
    an = ac.createAnalyser(); an.fftSize = 2048; datos = new Uint8Array(an.frequencyBinCount); an.smoothingTimeConstant = .75;
    cv.buffer = eco(); ge.gain.value = 0; agua.type = 'lowpass'; agua.frequency.value = 20000;
    let n = ac.createMediaElementSource(a); for (const x of [pre, ...fs, agua, an, ac.destination]) n = n.connect(x);
    agua.connect(cv); cv.connect(ge); ge.connect(an);
    nodos = {pre, fs, agua, eco: ge}; ajustarSonido();
  }).catch(() => {});
};
const medirEnergia = () => {
  let e = .3 + .12 * Math.sin(a.currentTime * 5);
  if (an) { an.getByteFrequencyData(datos); e = 0; for (let i = 1; i < 180; i++) e += datos[i]; e /= 180 * 255; }
  energia += ((a.paused ? 0 : e) - energia) * .25;
};

// ---- El rayo
let W = 0, H = 0, pts = [], ramas = [], chispazo = null;
const trazarRayo = () => {
  let n = Number(c?.id || 1) * 7919 + 13;
  const az = () => (n = (n * 16807) % 2147483647) / 2147483647; // siempre el mismo rayo para cada canción
  pts = [[.5, 0]]; ramas = [];
  for (let y = 0; y < 1;) {
    y = Math.min(1, y + .012 + az() * .035);
    const x = Math.min(.8, Math.max(.2, pts.at(-1)[0] + (az() - .5) * .42 + (.5 - pts.at(-1)[0]) * .3));
    pts.push([x, y]);
    if (az() < .3 && y < .95) { const l = az() < .5 ? -1 : 1, r = [[x, y]]; for (let i = 0; i < 3; i++) r.push([r.at(-1)[0] + l * (.08 + az() * .13), r.at(-1)[1] + .008 + az() * .02]); ramas.push(r); }
  }
};
const punto = y => { const i = Math.max(1, pts.findIndex(p => p[1] >= y)), [p, q] = [pts[i - 1], pts[i]]; return p[0] + (q[0] - p[0]) * ((y - p[1]) / (q[1] - p[1] || 1)); };
const M = 14; // margen arriba y abajo
const dibujar = () => {
  if (!W || !pts.length) return;
  const d = dur(), k = Math.min(1, arrastre ?? (d ? a.currentTime / d : 0)), Y = y => M + y * (H - 2 * M), mueve = quieto.matches ? 0 : energia;
  const luz = getComputedStyle(cab).getPropertyValue('--luz');
  const linea = (ps, ancho, alfa, col, temblor = 0) => {
    g.globalAlpha = alfa; g.lineWidth = ancho; g.strokeStyle = col; g.beginPath();
    ps.forEach(([x, y], i) => g[i ? 'lineTo' : 'moveTo'](x * W + (Math.random() - .5) * temblor, Y(y)));
    g.stroke();
  };
  g.clearRect(0, 0, W, H);
  linea(pts, 2, .4, luz);
  for (const r of ramas) linea(r, 1, .25, luz);
  const x = punto(k), hechos = [...pts.filter(p => p[1] < k), [x, k]], t = mueve * 7;
  for (const r of ramas) if (r[0][1] < k) linea(r, 1.5, .35 + mueve * .5, luz, t * .4);
  linea(hechos, 14 + mueve * 14, .13 + mueve * .12, luz, t); linea(hechos, 6, .35, luz, t); linea(hechos, 2.5, 1, '#fff', t * .5);
  if (chispazo) { // rama corta que salta cuando empieza una línea
    const v = 1 - (performance.now() - chispazo.t) / 420;
    if (v <= 0) chispazo = null; else linea(chispazo.p.map(([px, py]) => [x + px, k + py]), 3, v, '#fff', 2);
  }
  const r = 16 + mueve * 22, b = g.createRadialGradient(x * W, Y(k), 0, x * W, Y(k), r);
  b.addColorStop(0, '#fff'); b.addColorStop(.25, luz); b.addColorStop(1, 'transparent');
  g.globalAlpha = 1; g.fillStyle = b; g.beginPath(); g.arc(x * W, Y(k), r, 0, 7); g.fill();
  const h = $('hora'), s = k * d; h.textContent = mm(s);
  h.style.transform = `translate(${x < .5 ? W - h.offsetWidth : 0}px,${Math.min(H - 26, Math.max(0, Y(k) - 12))}px)`;
  cab.style.setProperty('--y', k.toFixed(3));
  hilo.setAttribute('aria-valuemax', Math.round(d)); hilo.setAttribute('aria-valuenow', Math.round(s)); hilo.setAttribute('aria-valuetext', mm(s) + ' de ' + mm(d));
};
const medir = () => {
  const e = Math.min(devicePixelRatio || 1, 2); W = hilo.clientWidth; H = hilo.clientHeight;
  lienzo.width = W * e; lienzo.height = H * e; g.setTransform(e, 0, 0, e, 0, 0); g.lineJoin = g.lineCap = 'round'; dibujar();
};
new ResizeObserver(medir).observe(hilo);

// ---- Letra
const centrar = suave => {
  const b = botones[actual]; if (!b || letra.hidden) return;
  letra.scrollTo({top: b.offsetTop - letra.offsetTop - letra.clientHeight * .42 + b.offsetHeight / 2, behavior: suave && !quieto.matches ? 'smooth' : 'instant'});
};
const avanzarLetra = () => {
  if (!sinc) return;
  const s = a.currentTime;
  let i = lineas.length - 1; while (i >= 0 && lineas[i][0] > s + .05) i--;
  if (i !== actual) {
    botones[actual]?.classList.remove('ya'); botones[actual]?.removeAttribute('aria-current');
    actual = i; palabras = -1;
    if (i >= 0) {
      botones[i].classList.add('ya'); botones[i].setAttribute('aria-current', 'true');
      if (!quieto.matches && !a.paused) chispazo = {t: performance.now(), p: [[0, 0], [.14, -.012], [.22, .01], [.36, -.006], [.5, .008]]};
    }
    if (performance.now() > libre) centrar(true);
  }
  if (i < 0) return decir(c.d);
  decir(lineas[i][1]);
  const ps = botones[i].children, largo = lineas[i][1].length, fin = lineas[i + 1]?.[0] ?? s + 9;
  // Las palabras se reparten en el tiempo de la línea, a ritmo de voz si hay una pausa larga.
  const n = Math.ceil((s - lineas[i][0] + .05) / Math.min(fin - lineas[i][0], .7 + largo * .1) * ps.length);
  if (n !== palabras) { palabras = n; for (let j = 0; j < ps.length; j++) ps[j].classList.toggle('on', j < n); }
};
const PANELES = {letra: 'vl', cola: 'vc', sonido: 'vs'};
const ver = v => { for (const k in PANELES) { $(k).hidden = k !== v; $(PANELES[k]).setAttribute('aria-pressed', String(k === v)); } if (v === 'sonido') dibujarEq(); else centrar(false); };
let elegida = '';
for (const k in PANELES) $(PANELES[k]).onclick = () => ver(elegida = k);
const el = (t, x = '', k = '') => { const e = document.createElement(t); e.textContent = x; if (k) e.className = k; return e; };
const cargarLetra = async () => {
  const turno = ++vez;
  lineas = []; botones = []; sinc = false; actual = -1; letra.className = 'letra'; letra.scrollTop = 0;
  letra.replaceChildren(el('p', c.letra ? 'Cargando la letra…' : 'Todavía no está la letra de esta canción.', 'nada'));
  ver(elegida === 'sonido' || cab.classList.contains('escena') && c.letra ? (elegida === 'sonido' ? 'sonido' : 'letra') : c.letra && elegida !== 'cola' ? 'letra' : 'cola');
  if (!c.letra) return;
  let r; try { const x = await fetch('letra.php?id=' + c.id); if (!x.ok) throw 0; r = await x.json(); } catch { if (turno === vez) letra.replaceChildren(el('p', 'No se pudo cargar la letra.', 'nada')); return; }
  if (turno !== vez) return;
  const con = r.filter(l => l[1]);
  sinc = con.every((l, i) => l[0] !== null && (!i || l[0] >= con[i - 1][0]));
  letra.classList.toggle('sinc', sinc);
  letra.replaceChildren(...r.map(l => {
    if (!l[1]) return el('div', '', 'corte');
    if (!sinc) return el('p', l[1]);
    const b = el('button'); b.type = 'button';
    b.append(...l[1].split(/\s+/).flatMap((p, i) => i ? [' ', el('i', p)] : [el('i', p)]));
    b.onclick = () => { libre = 0; irA(l[0]); if (a.paused) tocar(); };
    lineas.push(l); botones.push(b); return b;
  }));
  letra.scrollTop = 0; avanzarLetra();
};
for (const e of ['wheel', 'touchmove', 'keydown']) letra.addEventListener(e, () => { libre = performance.now() + 4000; }, {passive: true});

// ---- El tono sale de la portada: Rojo lacro queda rojo; Color azul, azul.
const tenir = img => {
  try {
    const q = document.createElement('canvas'), x = q.getContext('2d', {willReadFrequently: true}); q.width = q.height = 24; x.drawImage(img, 0, 0, 24, 24);
    const d = x.getImageData(0, 0, 24, 24).data; const X = Array(12).fill(0), Y = Array(12).fill(0), P = Array(12).fill(0); let S = 0;
    for (let i = 0; i < d.length; i += 4) {
      const [r, v, b] = [d[i], d[i + 1], d[i + 2]], M = Math.max(r, v, b), D = M - Math.min(r, v, b); if (!D) continue;
      const h = ((M === r ? (v - b) / D : M === v ? 2 + (b - r) / D : 4 + (r - v) / D) + 6) % 6 * Math.PI / 3, n = Math.round(h * 6 / Math.PI) % 12;
      X[n] += Math.cos(h) * D; Y[n] += Math.sin(h) * D; P[n] += D; S += D;
    }
    const gris = S / 576 < 14, m = P.indexOf(Math.max(...P)); // manda el tono que más aparece; promediar rojo y azul daría morado
    cab.style.setProperty('--h', gris ? 8 : Math.round((Math.atan2(Y[m], X[m]) * 180 / Math.PI + 360) % 360)); cab.style.setProperty('--s', gris ? '30%' : '78%');
  } catch {}
  dibujar();
};
$('ci').onload = e => tenir(e.target);

// ---- Canciones
const poner = (x, suena = true) => {
  c = x; error = false; chispazo = null;
  a.src = 'audio.php?id=' + x.id;
  $('mt').textContent = $('ct').textContent = x.t; $('cd').textContent = x.d + (x.ad ? ' · Adelanto' : ''); decir(x.d);
  const img = x.img || 'favicon.svg'; $('mi').src = $('ci').src = img; tapa.style.setProperty('--dx', '0px');
  $('pl').hidden = false; document.body.classList.add('conpl');
  if ('mediaSession' in navigator) navigator.mediaSession.metadata = new MediaMetadata({title: x.t, artist: 'Pedrixx', album: x.d, artwork: x.img ? [{src: x.img}] : []});
  clearTimeout(borraAviso); verFavs(); trazarRayo(); cargarLetra(); if (suena) tocar(); pintar(); dibujar();
};
const irA = s => { const d = dur(); if (!d) return; a.currentTime = Math.max(0, Math.min(d - .3, s)); avanzarLetra(); dibujar(); };
const alterna = () => { if (!c) return; if (!a.paused) return a.pause(); if (error) return poner(c); tocar(); };
let favs = new Set(guardado('favoritas', [])), soloFavs = false;
const lista = () => { const f = soloFavs ? temas.filter(t => favs.has(t.id)) : []; return f.length ? f : temas; };
const siguiente = auto => {
  const ts = lista();
  if (azar && ts.length > 1) { historia.push(c); const o = ts.filter(t => t !== c); return poner(o[Math.floor(Math.random() * o.length)]); }
  const n = ts[ts.indexOf(c) + 1]; if (n) poner(n); else if (!auto) poner(ts[0]); else pintar();
};
const anterior = () => { if (a.currentTime > 4) return irA(0); if (azar && historia.length) return poner(historia.pop()); const ts = lista(); poner(ts[(Math.max(0, ts.indexOf(c)) - 1 + ts.length) % ts.length]); };

$('clista').append(...temas.map(t => {
  const li = el('li'), b = el('button'), i = el('img'), s = el('span'); b.type = 'button'; b.dataset.id = t.id; i.alt = ''; i.loading = 'lazy'; i.src = t.img || 'favicon.svg';
  s.append(el('b', t.t), el('small', t.d + (t.ad ? ' · Adelanto' : ''))); b.append(i, s, el('small', Number(t.s) ? mm(Number(t.s)) : ''));
  b.onclick = () => t.id === c?.id ? alterna() : poner(t); li.append(b); return li;
}));

const verFavs = () => {
  for (const b of cola.querySelectorAll('[data-id]')) { b.parentNode.hidden = soloFavs && !favs.has(b.dataset.id); b.classList.toggle('fav', favs.has(b.dataset.id)); }
  $('sinfav').hidden = !soloFavs || temas.some(t => favs.has(t.id));
  const si = favs.has(c?.id); $('cf').setAttribute('aria-pressed', String(si)); $('cf').setAttribute('aria-label', si ? 'Quitar de favoritas' : 'Agregar a favoritas');
};
$('cf').onclick = () => { favs.delete(c.id) || favs.add(c.id); guardar('favoritas', [...favs]); verFavs(); };
const marcarChip = (caja, v) => { for (const b of caja.children) b.setAttribute('aria-pressed', String(b.dataset.v === v)); };
$('filtro').onclick = e => { const b = e.target.closest('button'); if (!b) return; soloFavs = b.dataset.v === '1'; marcarChip($('filtro'), b.dataset.v); verFavs(); };

// ---- Compartir y modo escenario
let borraAviso = 0;
const avisar = t => { $('cd').textContent = t; clearTimeout(borraAviso); borraAviso = setTimeout(() => { $('cd').textContent = c.d + (c.ad ? ' · Adelanto' : ''); }, 2500); };
$('cs').onclick = async () => {
  const url = location.origin + location.pathname + '?c=' + c.id;
  try { if (navigator.share) await navigator.share({title: c.t + ' | Pedrixx', url}); else { await navigator.clipboard.writeText(url); avisar('Enlace copiado'); } }
  catch (e) { if (e.name !== 'AbortError') avisar('No se pudo compartir'); }
};
const escena = si => { cab.classList.toggle('escena', si); $('ce').setAttribute('aria-pressed', String(si)); $('ce').setAttribute('aria-label', si ? 'Salir del modo escenario' : 'Modo escenario'); if (si && c.letra) ver(elegida = 'letra'); medir(); setTimeout(() => centrar(false), 50); };
$('ce').onclick = () => escena(!cab.classList.contains('escena'));
// La pantalla no se apaga mientras se lee la letra
let vela = null;
const velar = async () => {
  const si = cab.open && !a.paused && !document.hidden;
  if (!si) { vela?.release().catch(() => {}); vela = null; }
  else if (!vela && navigator.wakeLock) try { vela = await navigator.wakeLock.request('screen'); vela.onrelease = () => { vela = null; }; } catch {}
};

// ---- Panel de sonido
const eq = $('eq'), ge = $('eqc').getContext('2d'), perillas = BANDAS.map(([n], i) => {
  const d = el('div', '', 'banda'), p = el('b'), t = el('span', n);
  d.role = 'slider'; d.tabIndex = 0; d.setAttribute('aria-label', n); d.setAttribute('aria-orientation', 'vertical'); d.setAttribute('aria-valuemin', -12); d.setAttribute('aria-valuemax', 12);
  d.style.left = 10 + i * 20 + '%'; d.append(p, t); eq.append(d);
  d.onkeydown = e => { const s = {ArrowUp: 1, ArrowRight: 1, ArrowDown: -1, ArrowLeft: -1}[e.key]; if (s) { e.preventDefault(); cambiarBanda(i, son.eq[i] + s); } };
  return d;
});
const PIE = 34; // espacio para los nombres
const yDb = (v, h) => 16 + (12 - v) / 24 * (h - 32);
const dibujarEq = () => {
  if ($('sonido').hidden || !cab.open) return;
  const w = eq.clientWidth, h = eq.clientHeight - PIE, e = Math.min(devicePixelRatio || 1, 2), q = $('eqc'), luz = getComputedStyle(cab).getPropertyValue('--luz');
  if (q.width !== Math.round(w * e) || q.height !== Math.round(h * e)) { q.width = Math.round(w * e); q.height = Math.round(h * e); }
  ge.setTransform(e, 0, 0, e, 0, 0); ge.clearRect(0, 0, w, h); ge.lineJoin = ge.lineCap = 'round'; ge.strokeStyle = ge.fillStyle = luz;
  // Las bandas quedan a la misma distancia; el resto de las frecuencias se acomoda entre ellas
  const xs = [30, ...BANDAS.map(b => b[1]), 18000], X = f => { const i = Math.min(5, Math.max(0, xs.findIndex(x => x >= f) - 1)), p = Math.log(f / xs[i]) / Math.log(xs[i + 1] / xs[i]), A = i ? 10 + (i - 1) * 20 : 0, B = i < 5 ? 10 + i * 20 : 100; return (A + (B - A) * p) / 100 * w; };
  if (an && !a.paused) { // la música en vivo, detrás de la curva
    ge.globalAlpha = .3; const n = Math.min(64, w / 7 | 0);
    for (let i = 0; i < n; i++) { const f = 34 * (17000 / 34) ** (i / n), v = datos[Math.min(datos.length - 1, Math.round(f / ac.sampleRate * 2048))] / 255, x = X(f); ge.fillRect(x, h - v * h * .92, Math.max(2, w / n - 3), v * h * .92); }
  }
  ge.globalAlpha = .35; ge.lineWidth = 1; ge.beginPath(); ge.moveTo(0, yDb(0, h)); ge.lineTo(w, yDb(0, h)); ge.stroke();
  const cu = curva(), via = () => { ge.beginPath(); cu.forEach((v, i) => { const t = quieto.matches ? 0 : (Math.random() - .5) * energia * 5; ge[i ? 'lineTo' : 'moveTo'](X(hz[i]), Math.max(3, Math.min(h - 3, yDb(v, h) + t))); }); };
  via(); ge.globalAlpha = .22; ge.lineWidth = 12; ge.stroke(); ge.globalAlpha = 1; ge.lineWidth = 3; ge.strokeStyle = '#fff'; ge.stroke();
  perillas.forEach((d, i) => { const v = son.eq[i], t = (v > 0 ? '+' : v < 0 ? '−' : '') + Math.abs(v); d.firstChild.style.transform = `translateY(${yDb(v, h)}px)`; if (d.firstChild.textContent !== t) d.firstChild.textContent = t; d.setAttribute('aria-valuenow', v); d.setAttribute('aria-valuetext', t + ' decibeles'); });
};
const aplicar = () => {
  guardar('sonido', son); ajustarSonido(); if (!a.paused) oir(); dibujarEq();
  marcarChip($('ajustes'), Object.keys(AJUSTES).find(k => AJUSTES[k].every((v, i) => v === son.eq[i])) || ''); marcarChip($('ambientes'), son.amb);
};
const cambiarBanda = (i, v) => { v = Math.max(-12, Math.min(12, Math.round(v))); if (v !== son.eq[i]) { son.eq[i] = v; aplicar(); } };
let banda = -1;
const moverBanda = e => { const r = eq.getBoundingClientRect(), h = r.height - PIE; cambiarBanda(banda, 12 - (e.clientY - r.top - 16) / (h - 32) * 24); };
eq.onpointerdown = e => { const r = eq.getBoundingClientRect(); banda = Math.max(0, Math.min(4, Math.floor((e.clientX - r.left) / r.width * 5))); eq.setPointerCapture(e.pointerId); e.preventDefault(); perillas[banda].focus({preventScroll: true, focusVisible: false}); moverBanda(e); };
eq.onpointermove = e => { if (banda >= 0) moverBanda(e); };
eq.onpointerup = eq.onpointercancel = () => { banda = -1; };
new ResizeObserver(dibujarEq).observe(eq);
const chips = (id, xs, f) => { $(id).append(...xs.map(([v, t]) => { const b = el('button', t); b.type = 'button'; b.dataset.v = v; b.onclick = () => f(v); return b; })); };
chips('ajustes', Object.keys(AJUSTES).map(k => [k, k]), k => { son.eq = [...AJUSTES[k]]; aplicar(); });
chips('ambientes', Object.keys(AMBIENTES).map(k => [k, k]), k => { son.amb = k; aplicar(); });
// Apagado: se revisa con la hora real, porque los temporizadores se atrasan con la pantalla bloqueada.
let fin = 0, alTerminar = false, quedan = '';
const decirApagado = () => { const t = alTerminar ? 'La música se detiene al terminar esta canción.' : fin ? 'La música se detiene en ' + Math.max(1, Math.ceil((fin - Date.now()) / 60000)) + ' min.' : ''; if (t !== quedan) $('aviso').textContent = quedan = t; };
const programar = v => { alTerminar = v === 'fin'; fin = Number(v) ? Date.now() + v * 60000 : 0; marcarChip($('apagar'), v); decirApagado(); };
chips('apagar', [['', 'Nunca'], ['15', '15 min'], ['30', '30 min'], ['60', '1 hora'], ['fin', 'Al terminar esta canción']], programar);
const revisarApagado = () => { if (fin && Date.now() >= fin) { a.pause(); programar(''); } else if (fin) decirApagado(); };
setInterval(revisarApagado, 5000);
programar(''); aplicar();

// ---- Abrir y cerrar. El botón "atrás" del celular también lo cierra.
const abrir = () => { if (cab.open || !c) return; cab.showModal(); $('ct').focus(); history.pushState({cab: 1}, ''); document.documentElement.style.overflow = 'hidden'; medir(); avanzarLetra(); centrar(false); dibujarEq(); animar(); velar(); };
const cerrar = () => { if (cab.open) history.state?.cab ? history.back() : cab.close(); };
addEventListener('popstate', () => { if (cab.open) cab.close(); });
cab.onclose = () => { velar(); document.documentElement.style.overflow = ''; $('abre').focus({preventScroll: true}); };
cab.oncancel = e => { e.preventDefault(); cerrar(); };
$('abre').onclick = abrir; $('cx').onclick = cerrar;

for (const x of bs) x.onclick = () => { const t = temas.find(t => t.id === x.dataset.id); if (t !== c) poner(t); else if (a.paused) tocar(); else if (cab.open) return a.pause(); abrir(); };
// Enlace compartido (?c=número): deja lista esa canción
const enlazada = temas.find(t => t.id === new URLSearchParams(location.search).get('c'));
// Desde una historia: 'callar' pausa, 'tocar' pone una canción y 'abrir' muestra el reproductor
addEventListener('callar', () => a.pause());
addEventListener('tocar', e => { const t = temas.find(t => t.id === e.detail); if (!t) return; if (t === c) tocar(); else poner(t); });
addEventListener('abrir', () => abrir());
addEventListener('sonar', () => { if (enlazada) { tocar(); setTimeout(abrir, 1100); } else if (temas[0] && !c) poner(temas[0]); });
if (temas[0]) $('ya')?.addEventListener('click', e => { e.preventDefault(); if (!c) poner(temas[0]); else if (a.paused) tocar(); abrir(); });
$('mp').onclick = $('cp').onclick = alterna; $('m1').onclick = $('c1').onclick = anterior; $('m2').onclick = $('c2').onclick = () => siguiente();
$('ca').onclick = e => { azar = !azar; historia = []; e.currentTarget.setAttribute('aria-pressed', String(azar)); };
$('cr').onclick = e => { repetir = !repetir; e.currentTarget.setAttribute('aria-pressed', String(repetir)); };
$('cv').oninput = e => { a.volume = Number(e.target.value); };
a.onplay = a.onpause = pintar;
a.onended = () => { if (alTerminar) { programar(''); pintar(); } else if (repetir) { a.currentTime = 0; tocar(); } else siguiente(true); };
a.ontimeupdate = () => { revisarApagado(); const d = dur(); $('mb').style.transform = `scaleX(${d ? Math.min(1, a.currentTime / d) : 0})`; avanzarLetra(); if (cab.open && !cuadro) dibujar(); };
if ('mediaSession' in navigator) for (const [k, f] of [['play', () => tocar()], ['pause', () => a.pause()], ['previoustrack', anterior], ['nexttrack', () => siguiente()], ['seekto', e => irA(e.seekTime)]]) try { navigator.mediaSession.setActionHandler(k, f); } catch {}

// ---- Arrastrar el rayo para adelantar o regresar
const altura = e => { const r = hilo.getBoundingClientRect(); return Math.max(0, Math.min(1, (e.clientY - r.top - M) / (r.height - 2 * M))); };
hilo.onpointerdown = e => { hilo.setPointerCapture(e.pointerId); arrastre = altura(e); dibujar(); };
hilo.onpointermove = e => { if (arrastre !== null) { arrastre = altura(e); dibujar(); } };
hilo.onpointerup = () => { if (arrastre === null) return; const k = arrastre; arrastre = null; libre = 0; irA(k * dur()); };
hilo.onpointercancel = () => { arrastre = null; dibujar(); };
cab.addEventListener('keydown', e => {
  const salto = {ArrowRight: 5, ArrowLeft: -5, ...(e.target === hilo ? {ArrowDown: 5, ArrowUp: -5, PageDown: 20, PageUp: -20, Home: -1e6, End: 1e6} : {})}[e.key];
  if (e.target.type === 'range' || e.target.closest('.eq')) return;
  if (salto) { e.preventDefault(); libre = 0; irA(a.currentTime + salto); }
  else if (e.key === ' ' && e.target.tagName !== 'BUTTON') { e.preventDefault(); alterna(); }
});

// ---- La portada se inclina con el mouse y se desliza para cambiar de canción
let x0 = null;
tapa.onpointerdown = e => { x0 = e.clientX; tapa.setPointerCapture(e.pointerId); tapa.classList.add('va'); };
tapa.onpointermove = e => {
  if (x0 !== null) return tapa.style.setProperty('--dx', e.clientX - x0 + 'px');
  if (e.pointerType !== 'mouse' || quieto.matches) return;
  const r = tapa.getBoundingClientRect(); tapa.style.setProperty('--ry', ((e.clientX - r.left) / r.width - .5) * 22 + 'deg'); tapa.style.setProperty('--rx', (.5 - (e.clientY - r.top) / r.height) * 22 + 'deg');
};
tapa.onpointerleave = () => { tapa.style.setProperty('--rx', '0deg'); tapa.style.setProperty('--ry', '0deg'); };
tapa.onpointerup = tapa.onpointercancel = e => {
  if (x0 === null) return;
  const d = e.type === 'pointerup' ? e.clientX - x0 : 0; x0 = null; tapa.classList.remove('va'); tapa.style.setProperty('--dx', '0px');
  if (d < -60) siguiente(); else if (d > 60) { a.currentTime = 0; anterior(); }
};

let cuadro = 0;
const animar = () => {
  if (cuadro || quieto.matches || !cab.open) return;
  const paso = () => { medirEnergia(); avanzarLetra(); dibujar(); dibujarEq(); cuadro = cab.open && !document.hidden && (!a.paused || energia > .01 || chispazo) ? requestAnimationFrame(paso) : 0; };
  cuadro = requestAnimationFrame(paso);
};
document.addEventListener('visibilitychange', () => { velar(); if (!document.hidden) { if (ac && !a.paused) oir(); animar(); } });
if (enlazada) { poner(enlazada, false); if (!document.documentElement.classList.contains('entrada')) abrir(); }
}
