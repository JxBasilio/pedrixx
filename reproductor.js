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
  animar();
};
const decir = t => { if ($('ml').textContent !== t) $('ml').textContent = t; };
const tocar = () => { oir(); return a.play().catch(e => { if (e.name !== 'AbortError' && e.name !== 'NotAllowedError') { error = true; decir('No se pudo reproducir'); $('cd').textContent = 'No se pudo reproducir. Prueba otra vez.'; } pintar(); }); };

// ---- Energía de la música. Solo en computadora: en celulares, analizar el audio lo corta al bloquear la pantalla.
let ac = null, an = null, datos = null, energia = 0;
const oir = () => {
  if (ac || !matchMedia('(hover:hover) and (pointer:fine)').matches || !window.AudioContext) return;
  ac = new AudioContext();
  // Se conecta solo si el navegador ya lo dejó arrancar; si no, la canción sonaría muda.
  ac.resume().then(() => {
    if (ac.state !== 'running') return;
    an = ac.createAnalyser(); an.fftSize = 256; datos = new Uint8Array(24);
    ac.createMediaElementSource(a).connect(an); an.connect(ac.destination);
  }).catch(() => {});
};
const medirEnergia = () => {
  let e = .3 + .12 * Math.sin(a.currentTime * 5);
  if (an) { an.getByteFrequencyData(datos); e = datos.reduce((s, v) => s + v, 0) / datos.length / 255; }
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
const ver = v => { letra.hidden = v !== 'letra'; cola.hidden = !letra.hidden; $('vl').setAttribute('aria-pressed', String(!letra.hidden)); $('vc').setAttribute('aria-pressed', String(letra.hidden)); centrar(false); };
let elegida = '';
$('vl').onclick = () => ver(elegida = 'letra'); $('vc').onclick = () => ver(elegida = 'cola');
const el = (t, x = '', k = '') => { const e = document.createElement(t); e.textContent = x; if (k) e.className = k; return e; };
const cargarLetra = async () => {
  const turno = ++vez;
  lineas = []; botones = []; sinc = false; actual = -1; letra.className = 'letra'; letra.scrollTop = 0;
  letra.replaceChildren(el('p', c.letra ? 'Cargando la letra…' : 'Todavía no está la letra de esta canción.', 'nada'));
  ver(c.letra && elegida !== 'cola' ? 'letra' : 'cola');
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
  trazarRayo(); cargarLetra(); if (suena) tocar(); pintar(); dibujar();
};
const irA = s => { const d = dur(); if (!d) return; a.currentTime = Math.max(0, Math.min(d - .3, s)); avanzarLetra(); dibujar(); };
const alterna = () => { if (!c) return; if (!a.paused) return a.pause(); if (error) return poner(c); tocar(); };
const siguiente = auto => {
  if (azar && temas.length > 1) { historia.push(c); const o = temas.filter(t => t !== c); return poner(o[Math.floor(Math.random() * o.length)]); }
  const n = temas[temas.indexOf(c) + 1]; if (n) poner(n); else if (!auto) poner(temas[0]); else pintar();
};
const anterior = () => { if (a.currentTime > 4) return irA(0); if (azar && historia.length) return poner(historia.pop()); poner(temas[(temas.indexOf(c) - 1 + temas.length) % temas.length]); };

cola.append(...temas.map(t => {
  const li = el('li'), b = el('button'), i = el('img'), s = el('span'); b.type = 'button'; b.dataset.id = t.id; i.alt = ''; i.loading = 'lazy'; i.src = t.img || 'favicon.svg';
  s.append(el('b', t.t), el('small', t.d + (t.ad ? ' · Adelanto' : ''))); b.append(i, s, el('small', Number(t.s) ? mm(Number(t.s)) : ''));
  b.onclick = () => t.id === c?.id ? alterna() : poner(t); li.append(b); return li;
}));

// ---- Abrir y cerrar. El botón "atrás" del celular también lo cierra.
const abrir = () => { if (cab.open || !c) return; cab.showModal(); $('ct').focus(); history.pushState({cab: 1}, ''); document.documentElement.style.overflow = 'hidden'; medir(); avanzarLetra(); centrar(false); animar(); };
const cerrar = () => { if (cab.open) history.state?.cab ? history.back() : cab.close(); };
addEventListener('popstate', () => { if (cab.open) cab.close(); });
cab.onclose = () => { document.documentElement.style.overflow = ''; $('abre').focus({preventScroll: true}); };
cab.oncancel = e => { e.preventDefault(); cerrar(); };
$('abre').onclick = abrir; $('cx').onclick = cerrar;

for (const x of bs) x.onclick = () => { const t = temas.find(t => t.id === x.dataset.id); if (t !== c) poner(t); else if (a.paused) tocar(); else if (cab.open) return a.pause(); abrir(); };
addEventListener('sonar', () => { if (temas[0] && !c) poner(temas[0]); });
if (temas[0]) $('ya')?.addEventListener('click', e => { e.preventDefault(); if (!c) poner(temas[0]); else if (a.paused) tocar(); abrir(); });
$('mp').onclick = $('cp').onclick = alterna; $('m1').onclick = $('c1').onclick = anterior; $('m2').onclick = $('c2').onclick = () => siguiente();
$('ca').onclick = e => { azar = !azar; historia = []; e.currentTarget.setAttribute('aria-pressed', String(azar)); };
$('cr').onclick = e => { repetir = !repetir; e.currentTarget.setAttribute('aria-pressed', String(repetir)); };
$('cv').oninput = e => { a.volume = Number(e.target.value); };
a.onplay = a.onpause = pintar;
a.onended = () => { if (repetir) { a.currentTime = 0; tocar(); } else siguiente(true); };
a.ontimeupdate = () => { const d = dur(); $('mb').style.transform = `scaleX(${d ? Math.min(1, a.currentTime / d) : 0})`; avanzarLetra(); if (cab.open && !cuadro) dibujar(); };
if ('mediaSession' in navigator) for (const [k, f] of [['play', () => tocar()], ['pause', () => a.pause()], ['previoustrack', anterior], ['nexttrack', () => siguiente()], ['seekto', e => irA(e.seekTime)]]) try { navigator.mediaSession.setActionHandler(k, f); } catch {}

// ---- Arrastrar el rayo para adelantar o regresar
const altura = e => { const r = hilo.getBoundingClientRect(); return Math.max(0, Math.min(1, (e.clientY - r.top - M) / (r.height - 2 * M))); };
hilo.onpointerdown = e => { hilo.setPointerCapture(e.pointerId); arrastre = altura(e); dibujar(); };
hilo.onpointermove = e => { if (arrastre !== null) { arrastre = altura(e); dibujar(); } };
hilo.onpointerup = () => { if (arrastre === null) return; const k = arrastre; arrastre = null; libre = 0; irA(k * dur()); };
hilo.onpointercancel = () => { arrastre = null; dibujar(); };
cab.addEventListener('keydown', e => {
  const salto = {ArrowRight: 5, ArrowLeft: -5, ...(e.target === hilo ? {ArrowDown: 5, ArrowUp: -5, PageDown: 20, PageUp: -20, Home: -1e6, End: 1e6} : {})}[e.key];
  if (e.target.type === 'range') return;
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
  const paso = () => { medirEnergia(); avanzarLetra(); dibujar(); cuadro = cab.open && !document.hidden && (!a.paused || energia > .01 || chispazo) ? requestAnimationFrame(paso) : 0; };
  cuadro = requestAnimationFrame(paso);
};
document.addEventListener('visibilitychange', () => { if (!document.hidden) animar(); });
}
