// Tormenta de la pantalla de inicio: remolino en WebGL y rayos en un segundo lienzo.
{
const hero = document.querySelector('.hero'), nube = document.getElementById('nube'), rayo = document.getElementById('rayo'), h1 = hero.querySelector('h1');
const quieto = matchMedia('(prefers-reduced-motion:reduce)');
const gl = nube.getContext('webgl', {alpha: false, antialias: false, powerPreference: 'low-power'}), g = rayo.getContext('2d');
const V = 'attribute vec2 p;void main(){gl_Position=vec4(p,0.,1.);}';
const F = `precision highp float;uniform vec2 R,C,L;uniform float T,B,Z;
float h(vec3 p){p=fract(p*.3183+.1);p*=17.;return fract(p.x*p.y*p.z*(p.x+p.y+p.z));}
float n(vec3 x){vec3 i=floor(x),f=fract(x);f=f*f*(3.-2.*f);
 return mix(mix(mix(h(i),h(i+vec3(1,0,0)),f.x),mix(h(i+vec3(0,1,0)),h(i+vec3(1,1,0)),f.x),f.y),
  mix(mix(h(i+vec3(0,0,1)),h(i+vec3(1,0,1)),f.x),mix(h(i+vec3(0,1,1)),h(i+vec3(1,1,1)),f.x),f.y),f.z);}
float fbm(vec3 p){float a=.5,s=0.;for(int i=0;i<4;i++){s+=a*n(p);p=p*2.03+7.1;a*=.5;}return s;}
void main(){
 vec2 p=(gl_FragCoord.xy-C*R)/min(R.x,R.y)/Z;p.y*=1.25;
 float r=length(p)+.001,l=log(r),a=-2.1*l-T*.11,c=cos(a),s=sin(a);
 vec2 d=mat2(c,-s,s,c)*(p/r);
 float w=fbm(vec3(d*1.5,l*1.3+T*.07));
 float k=fbm(vec3(d*2.6+w*1.4,l*2.+T*.1+w));
 float m=smoothstep(.28,.72,k);
 vec3 o=mix(vec3(.07,.01,.008),vec3(.50,.06,.04),m);
 o=mix(o,vec3(.93,.24,.13),smoothstep(.60,.86,k)*.85);
 o*=smoothstep(.02,.42,r)*(1.18-.42*smoothstep(.5,1.7,r));
 float q=length((gl_FragCoord.xy-L*R)/min(R.x,R.y));
 o+=B*(.18+m)*vec3(1.,.42,.28)*exp(-q*2.1);
 gl_FragColor=vec4(o,1.);}`;
let u = null, W = 0, H = 0, golpe = [.7, .6], brillo = 0, rayos = [], prox = 900, ult = 0, tiempo = 40, prev = 0, id = 0, visible = true, detalle = 1, paso = document.documentElement.classList.contains('entrada') ? 0 : 1, entra = false, suma = 0, cuenta = 0;

const preparar = () => {
  if (!gl) return false;
  const pr = gl.createProgram();
  for (const [t, src] of [[gl.VERTEX_SHADER, V], [gl.FRAGMENT_SHADER, F]]) { const s = gl.createShader(t); gl.shaderSource(s, src); gl.compileShader(s); gl.attachShader(pr, s); }
  gl.linkProgram(pr);
  if (!gl.getProgramParameter(pr, gl.LINK_STATUS)) return false;
  gl.useProgram(pr);
  gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
  gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
  const p = gl.getAttribLocation(pr, 'p'); gl.enableVertexAttribArray(p); gl.vertexAttribPointer(p, 2, gl.FLOAT, false, 0, 0);
  u = Object.fromEntries(['R', 'C', 'L', 'T', 'B', 'Z'].map(k => [k, gl.getUniformLocation(pr, k)]));
  return true;
};
const nubes = () => {
  if (!u) return;
  gl.uniform2f(u.R, nube.width, nube.height);
  // En la bienvenida el remolino va al centro; al entrar, la vista se mete en él y sale en el inicio.
  const x = paso * paso * (3 - 2 * paso), a = W > 760;
  gl.uniform2f(u.C, .5 + (a ? .19 : .06) * x, .56 + (a ? .06 : .1) * x);
  gl.uniform1f(u.Z, 1 + 5 * Math.sin(Math.PI * x) ** 2);
  gl.uniform2f(u.L, ...golpe); gl.uniform1f(u.T, tiempo); gl.uniform1f(u.B, brillo);
  gl.drawArrays(gl.TRIANGLES, 0, 3);
};
const medir = () => {
  W = hero.clientWidth; H = hero.clientHeight;
  const e = Math.min(.5, 640 / Math.max(W, H)) * detalle, d = Math.min(devicePixelRatio || 1, 2);
  nube.width = W * e; nube.height = H * e; rayo.width = W * d; rayo.height = H * d;
  g.setTransform(d, 0, 0, d, 0, 0); g.lineCap = g.lineJoin = 'round';
  if (u) { gl.viewport(0, 0, nube.width, nube.height); nubes(); }
};
// Quiebra una línea recta por la mitad varias veces para darle forma de rayo.
const quebrar = (a, b, f) => {
  let p = [a, b];
  for (let v = f; p.length < 70; v *= .54) p = p.flatMap((x, i) => {
    const y = p[i + 1]; if (!y) return [x];
    const dx = y[0] - x[0], dy = y[1] - x[1], l = Math.hypot(dx, dy) || 1, o = (Math.random() - .5) * v;
    return [x, [(x[0] + y[0]) / 2 - dy / l * o, (x[1] + y[1]) / 2 + dx / l * o]];
  });
  return p;
};
const caer = (x, y, t) => {
  if (t - ult < 450) return; // menos de tres destellos por segundo
  ult = t;
  const f = Math.max(60, y * .34), tr = quebrar([x + (Math.random() - .5) * W * .35, -10], [x, y], f), partes = [[tr, 1]];
  for (let i = 0; i < 4; i++) {
    const a = tr[8 + Math.floor(Math.random() * (tr.length - 16))], l = y * (.16 + Math.random() * .2), s = Math.random() < .5 ? -1 : 1;
    partes.push([quebrar(a, [a[0] + s * l * .8, a[1] + l], l * .3), .42]);
  }
  rayos.push({partes, t}); golpe = [x / W, 1 - y / H]; brillo = 1;
  (paso ? h1 : document.getElementById('bt')).animate([{textShadow: '0 0 .22em #ff8a5f, .035em .045em 0 #2b0605'}, {textShadow: '0 0 0 #ff8a5f00, .035em .045em 0 #2b0605'}], {duration: 800, easing: 'ease-out'});
};
const trazar = t => {
  g.clearRect(0, 0, W, H);
  rayos = rayos.filter(r => t - r.t < 520);
  for (const r of rayos) {
    const v = 1 - (t - r.t) / 520;
    for (const [p, k] of r.partes) for (const [an, col, al] of [[22, '#ff4a26', .13], [9, '#ff8a5f', .32], [2.6, '#fff3ea', 1]]) {
      g.globalAlpha = al * v; g.strokeStyle = col; g.lineWidth = Math.max(.8, an * k);
      g.beginPath(); p.forEach(([x, y], i) => i ? g.lineTo(x, y) : g.moveTo(x, y)); g.stroke();
    }
  }
  g.globalAlpha = 1;
};
const cuadro = t => {
  id = requestAnimationFrame(cuadro);
  const dt = Math.min(60, t - (prev || t)); prev = t; tiempo += dt / 1000; brillo *= Math.exp(-dt / 190);
  if (entra && paso < 1) paso = Math.min(1, paso + dt / 1700);
  // Si el equipo va lento, dibuja las nubes con menos detalle.
  suma += dt;
  if (++cuenta === 45) { if (suma / 45 > 38 && detalle > .5) { detalle *= .75; medir(); } suma = cuenta = 0; }
  prox -= dt;
  if (prox < 0 && (!entra || paso === 1)) { caer(W * (.45 + Math.random() * .48), H * (.3 + Math.random() * .22), t); prox = 4500 + Math.random() * 4500; }
  nubes(); trazar(t);
};
const decidir = () => {
  cancelAnimationFrame(id); id = 0; prev = 0;
  if (quieto.matches) { rayos = []; brillo = 0; g.clearRect(0, 0, W, H); nubes(); }
  else if (visible && !document.hidden) id = requestAnimationFrame(cuadro);
};
if (preparar()) hero.classList.add('viva');
medir();
new ResizeObserver(medir).observe(hero);
new IntersectionObserver(e => { visible = e[0].isIntersecting; decidir(); }).observe(hero);
document.addEventListener('visibilitychange', decidir);
quieto.addEventListener('change', decidir);
nube.addEventListener('webglcontextlost', () => { u = null; hero.classList.remove('viva'); });
addEventListener('entrar', () => {
  if (quieto.matches) { paso = 1; nubes(); return; }
  ult = 0; caer(W / 2, H * .44, performance.now()); entra = true;
});
hero.addEventListener('click', e => {
  if (quieto.matches || e.target.closest('a,button')) return;
  const b = hero.getBoundingClientRect(); caer(e.clientX - b.left, Math.max(40, e.clientY - b.top), performance.now());
});
decidir();
}
