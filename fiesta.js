// Bienvenida del 31 de diciembre y del 1 de enero: miles de brasas forman palabras y una cuenta regresiva.
// Pasar el dedo las aparta, tocar lanza un fuego artificial y mantener presionado las junta en un remolino.
{
const raiz = document.documentElement, hero = document.querySelector('.hero'), cv = document.getElementById('luces'), panel = document.getElementById('bienv');
const cifra = document.getElementById('cifra'), falta = document.getElementById('falta'), quieto = matchMedia('(prefers-reduced-motion:reduce)').matches;
const prueba = {31: '31', 1: '1'}[new URLSearchParams(location.search).get('dia')], fin = () => new Date(2027, 0, 1).getTime();
const hoy = () => { const t = new Date().getTime() - fin(); return prueba || (t < 0 ? '31' : '1'); };
const reloj = () => { const s = Math.max(0, Math.ceil((fin() - new Date().getTime()) / 1000)), d = n => String(n).padStart(2, '0'); return d(Math.floor(s / 3600)) + ':' + d(Math.floor(s / 60) % 60) + ':' + d(s % 60); };
const ESCENAS = {31: [['2026', 2600], ['GRACIAS', 2600], ['PEDRIXX', 2400]], 1: [['3', 1000], ['2', 1000], ['1', 1000], ['2027', 3400], ['FELIZ|AÑO|NUEVO', 4200]]};
let dia = '', turno = 0, tic = 0, id = 0, activo = true, W = 0, H = 0, D = 1, gl = null, u = null;
let modo = '', palabra = '', hora = '', prev = 0, sale = 0, cohete = 0;
const ra = {x: 0, y: 0, dentro: false, baja: 0};

const N = innerWidth < 700 ? 7500 : 11000, P = new Float32Array(N * 2), V = new Float32Array(N * 2), T = new Float32Array(N * 2), C = new Float32Array(N * 4), S = new Float32Array(N), L = new Float32Array(N);
const LUGAR = [0, 1, 3, 4, 6, 7, 0, 1, 3, 4, 6, 7, 0, 1, 3, 4, 6, 7, 2, 5], polvo = N - Math.floor(N * .05);
const az = a => (Math.random() - .5) * a;

// Dibuja un texto y guarda los puntos que ocupa, centrados
const formas = {};
const forma = t => formas[t] ??= (() => {
  const c = document.createElement('canvas'), g = c.getContext('2d', {willReadFrequently: true}), f = '170px "Permanent Marker",Impact,sans-serif', R = t.split('|');
  g.font = f; c.width = Math.ceil(Math.max(...R.map(x => g.measureText(x).width))) + 30; c.height = R.length * 165 + 60;
  g.font = f; g.textAlign = 'center'; R.forEach((x, i) => g.fillText(x, c.width / 2, 165 * (i + 1)));
  const d = g.getImageData(0, 0, c.width, c.height).data, p = []; let a = 1e4, b = 0, m = 1e4, n = 0;
  for (let y = 0; y < c.height; y += 2) for (let x = 0; x < c.width; x += 2) if (d[(y * c.width + x) * 4 + 3] > 128) { p.push([x, y]); a = Math.min(a, y); b = Math.max(b, y); m = Math.min(m, x); n = Math.max(n, x); }
  for (const q of p) { q[0] -= (m + n) / 2; q[1] -= (a + b) / 2; }
  return {p, w: n - m, h: b - a};
})();
// Color de brasa: crema arriba, naranja en medio, rojo abajo
const color = (i, v) => { const k = Math.min(1, Math.max(0, v + az(.35))), j = i * 4; C[j] = 1; C[j + 1] = k < .5 ? .91 - k * .8 : .51 - (k - .5) * .62; C[j + 2] = k < .5 ? .83 - k * 1.1 : .28 - (k - .5) * .34; };
const caja = () => { const t = panel.firstElementChild.getBoundingClientRect().top - hero.getBoundingClientRect().top, a = Math.max(70, t - 44); return {w: Math.min(W * .88, 980), h: a, y: 26 + a * (a > 260 ? .56 : .5)}; };
const meta = (i, F, e, x, y) => { const q = F.p[Math.floor(Math.random() * F.p.length)]; T[i * 2] = x + q[0] * e + az(1.6 * e + .6); T[i * 2 + 1] = y + q[1] * e + az(1.6 * e + .6); color(i, .5 + q[1] / F.h); };
const giro = f => { const y = caja().y; for (let i = 0; i < polvo; i++) { const j = i * 2, dx = P[j] - W / 2, dy = P[j + 1] - y, l = Math.hypot(dx, dy) + 30; V[j] += (-dy / l * .9 + dx / l * .5) * f + az(f); V[j + 1] += (dx / l * .9 + dy / l * .5) * f + az(f); } };
const flota = () => { for (let i = polvo; i < N; i++) { T[i * 2] = Math.random() * W; T[i * 2 + 1] = Math.random() * H; color(i, Math.random()); } };
const decir = (t, golpe) => {
  modo = 'palabra'; palabra = t; const b = caja(); if (b.w / b.h > 1.7) t = t.replaceAll('|', ' ');
  const F = forma(t), e = Math.min(b.w / F.w, b.h / F.h, 2.1); if (golpe) giro(golpe);
  for (let i = 0; i < polvo; i++) meta(i, F, e, W / 2, b.y);
};
// Cuenta regresiva: solo se mueven las brasas de los números que cambian
const contar = todo => {
  const t = reloj(), b = caja(), an = 128, dos = 62, total = an * 6 + dos * 2, e = Math.min(b.w / total, b.h / 150, 1.5);
  const xs = []; let x = W / 2 - total * e / 2; for (const c of t) { const w = (c === ':' ? dos : an) * e; xs.push(x + w / 2); x += w; }
  for (let i = 0; i < polvo; i++) { const s = LUGAR[i % LUGAR.length]; if (!todo && t[s] === hora[s]) continue; meta(i, forma(t[s]), e, xs[s], b.y); if (!todo) { V[i * 2] += az(260); V[i * 2 + 1] += az(260) - 60; } }
  hora = t;
};
// Fuego artificial: un grupo de brasas sale volando y luego regresa a su lugar
const cohetes = (x, y, n) => { for (let k = 0; k < n; k++) { const i = Math.floor(Math.random() * polvo), a = Math.random() * 6.283, v = (Math.random() < .5 ? 420 : 250) * (.75 + Math.random() * .35); P[i * 2] = x; P[i * 2 + 1] = y; V[i * 2] = Math.cos(a) * v; V[i * 2 + 1] = Math.sin(a) * v; L[i] = .9 + Math.random() * .5; } };
const empuja = (x, y, r, f) => { for (let i = 0; i < N; i++) { const j = i * 2, dx = P[j] - x, dy = P[j + 1] - y, l = Math.hypot(dx, dy); if (l < r) { const k = (1 - l / r) * f / (l + 1); V[j] += dx * k; V[j + 1] += dy * k; } } };

const cierre = () => {
  clearInterval(tic);
  if (dia === '1') { if (gl) decir('2027', 260); else cifra.textContent = '2027'; falta.textContent = gl ? 'Toca y lanza fuegos artificiales' : ''; }
  else { modo = 'reloj'; falta.textContent = gl ? 'Cuenta regresiva para el 2027. Toca y lanza fuegos artificiales' : 'Cuenta regresiva para el 2027'; if (gl) { giro(300); contar(true); } else cifra.textContent = reloj(); }
  falta.classList.add('ya');
};
const funcion = () => {
  clearTimeout(turno); dia = hoy(); modo = 'palabra'; falta.classList.remove('ya');
  const f = document.querySelector(`.fiesta[data-dia="${dia === '31' ? '2026-12-31' : '2027-01-01'}"]`);
  document.getElementById('ft').textContent = f.querySelector('h2').textContent; document.getElementById('fx').textContent = f.querySelector('p').textContent;
  const va = i => { const s = ESCENAS[dia][i]; if (!s) return cierre(); decir(s[0], i ? 340 : 0); if (s[0] === '2027') for (let k = 0; k < 3; k++) setTimeout(() => cohetes(W * (.2 + .3 * k), H * (.16 + .1 * (k % 2)), 650), k * 550); turno = setTimeout(va, s[1], i + 1); };
  if (gl) va(0); else cierre();
};

const preparar = () => {
  gl = quieto ? null : cv.getContext('webgl', {alpha: true, premultipliedAlpha: true, antialias: false}); if (!gl) return false;
  const pr = gl.createProgram(), sh = (t, s) => { const o = gl.createShader(t); gl.shaderSource(o, s); gl.compileShader(o); gl.attachShader(pr, o); };
  sh(gl.VERTEX_SHADER, 'attribute vec2 p;attribute vec4 c;attribute float s;uniform vec2 r;uniform float d;varying vec4 k;void main(){vec2 q=p/r*2.-1.;gl_Position=vec4(q.x,-q.y,0.,1.);gl_PointSize=s*d;k=c;}');
  sh(gl.FRAGMENT_SHADER, 'precision mediump float;varying vec4 k;void main(){float a=smoothstep(.5,.12,length(gl_PointCoord-.5))*k.a;gl_FragColor=vec4(k.rgb*a,a*.6);}');
  gl.linkProgram(pr); if (!gl.getProgramParameter(pr, gl.LINK_STATUS)) { gl = null; return false; }
  gl.useProgram(pr); gl.enable(gl.BLEND); gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA);
  u = {r: gl.getUniformLocation(pr, 'r'), d: gl.getUniformLocation(pr, 'd')};
  for (const [n, k, a] of [['p', 2, P], ['c', 4, C], ['s', 1, S]]) { const b = gl.createBuffer(), l = gl.getAttribLocation(pr, n); u[n] = b; gl.bindBuffer(gl.ARRAY_BUFFER, b); gl.bufferData(gl.ARRAY_BUFFER, a, gl.DYNAMIC_DRAW); gl.enableVertexAttribArray(l); gl.vertexAttribPointer(l, k, gl.FLOAT, false, 0, 0); }
  return true;
};
const medir = () => {
  W = hero.clientWidth; H = hero.clientHeight; if (!gl) return;
  D = Math.min(devicePixelRatio || 1, 2); cv.width = W * D; cv.height = H * D; gl.viewport(0, 0, cv.width, cv.height); gl.uniform2f(u.r, W, H); gl.uniform1f(u.d, D);
  flota(); if (modo === 'reloj') contar(true); else if (palabra) decir(palabra, 0);
};
const cuadro = t => {
  id = requestAnimationFrame(cuadro);
  const dt = Math.min(.04, (t - (prev || t)) / 1000); prev = t;
  if (modo === 'reloj' && !sale) { if (hoy() !== '31') return funcion(); if (reloj() !== hora) contar(false); }
  if (dia === '1' && palabra !== '3' && palabra !== '2' && palabra !== '1' && !sale && (cohete -= dt) < 0) { cohete = 1.5 + Math.random(); cohetes(W * (.12 + Math.random() * .76), H * (.08 + Math.random() * .3), 420); }
  const junta = ra.baja && t - ra.baja > 260, roce = Math.exp(-dt * 4.6), libre = Math.exp(-dt * 1.5), cy = H * .44;
  if (sale) sale += dt;
  for (let i = 0; i < N; i++) {
    const j = i * 2; let x = P[j], y = P[j + 1], vx = V[j], vy = V[j + 1];
    if (sale) { const dx = W / 2 - x, dy = cy - y, l = Math.hypot(dx, dy) + 8; vx += (dx / l * 2600 - dy / l * 1700) * dt; vy += (dy / l * 2600 + dx / l * 1700) * dt; vx *= Math.exp(-dt * 3); vy *= Math.exp(-dt * 3); C[i * 4 + 3] = Math.min(1, l / 60) * Math.max(0, 1 - sale * 1.05); }
    else if (L[i] > 0) { L[i] -= dt; vy += 190 * dt; vx *= libre; vy *= libre; C[i * 4 + 3] = .95; }
    else if (junta && i < polvo) { const dx = ra.x - x, dy = ra.y - y, l = Math.hypot(dx, dy) + 14; vx += (dx / l * 1500 - dy / l * 1300) * dt; vy += (dy / l * 1500 + dx / l * 1300) * dt; vx *= .985; vy *= .985; }
    else {
      vx += (T[j] - x) * 34 * dt; vy += (T[j + 1] - y) * 34 * dt; vx *= roce; vy *= roce;
      if (ra.dentro) { const dx = x - ra.x, dy = y - ra.y, l = dx * dx + dy * dy; if (l < 6400) { const k = (1 - l / 6400) * 5200 * dt / (Math.sqrt(l) + 4); vx += dx * k; vy += dy * k; } }
      C[i * 4 + 3] += ((i < polvo ? .8 + .2 * Math.sin(t / 260 + i) : .45) - C[i * 4 + 3]) * .12;
    }
    V[j] = vx; V[j + 1] = vy; P[j] = x + vx * dt; P[j + 1] = y + vy * dt;
  }
  gl.bindBuffer(gl.ARRAY_BUFFER, u.p); gl.bufferSubData(gl.ARRAY_BUFFER, 0, P);
  gl.bindBuffer(gl.ARRAY_BUFFER, u.c); gl.bufferSubData(gl.ARRAY_BUFFER, 0, C);
  gl.clear(gl.COLOR_BUFFER_BIT); gl.drawArrays(gl.POINTS, 0, N);
  if (sale > .95) terminar();
};
const terminar = () => { activo = false; cancelAnimationFrame(id); clearTimeout(turno); clearInterval(tic); gl?.getExtension('WEBGL_lose_context')?.loseContext(); cv.remove(); };

if (raiz.classList.contains('festejo') && raiz.classList.contains('entrada')) {
  const lugar = e => { const b = hero.getBoundingClientRect(); ra.x = e.clientX - b.left; ra.y = e.clientY - b.top; };
  const suelta = e => { if (!ra.baja) return; const largo = performance.now() - ra.baja > 260; ra.baja = 0; if (e.pointerType !== 'mouse') ra.dentro = false; if (largo) empuja(ra.x, ra.y, 420, 900); };
  hero.addEventListener('pointermove', e => { lugar(e); ra.dentro = !e.target.closest('button'); });
  hero.addEventListener('pointerdown', e => { if (!activo || !gl || e.target.closest('button')) return; lugar(e); ra.dentro = true; ra.baja = performance.now(); empuja(ra.x, ra.y, 230, 620); cohetes(ra.x, ra.y, 480); });
  for (const n of ['pointerup', 'pointercancel']) addEventListener(n, suelta);
  hero.addEventListener('pointerleave', () => ra.dentro = false);
  addEventListener('seguir', () => { clearTimeout(turno); if (gl) sale = .001; else terminar(); });
  document.addEventListener('visibilitychange', () => { cancelAnimationFrame(id); prev = 0; if (activo && gl && !document.hidden) id = requestAnimationFrame(cuadro); });
  Promise.race([document.fonts.load('170px "Permanent Marker"', 'PEDRIXX0123'), new Promise(r => setTimeout(r, 1800))]).catch(() => {}).then(() => {
    if (!activo) return;
    if (preparar()) {
      raiz.classList.add('luces'); medir();
      for (let i = 0; i < N; i++) { const a = Math.random() * 6.283, r = Math.max(W, H) * (.3 + Math.random() * .5); P[i * 2] = W / 2 + Math.cos(a) * r; P[i * 2 + 1] = H / 2 + Math.sin(a) * r; V[i * 2] = -Math.sin(a) * 500; V[i * 2 + 1] = Math.cos(a) * 500; S[i] = (1.6 + Math.random() * 1.9) * (W > 760 ? 1.5 : 1.05); }
      gl.bindBuffer(gl.ARRAY_BUFFER, u.s); gl.bufferSubData(gl.ARRAY_BUFFER, 0, S);
      new ResizeObserver(() => { if (activo && !sale) medir(); }).observe(hero);
      cv.addEventListener('webglcontextlost', () => { if (!activo) return; cancelAnimationFrame(id); gl = null; raiz.classList.remove('luces'); });
      id = requestAnimationFrame(cuadro);
    }
    funcion();
    // Sin brasas (movimiento reducido o sin WebGL) la cuenta sale como texto
    tic = 0; setInterval(() => { if (!activo || gl) return; if (hoy() !== dia) funcion(); else if (dia === '31') cifra.textContent = reloj(); }, 1000);
  });
}
}
