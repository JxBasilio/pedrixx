{
const $ = id => document.getElementById(id), bs = [...document.querySelectorAll('.play')];
const a = new Audio(), pl = $('pl'), pp = $('pp'), pr = $('pr');
let b = null, moviendo = false;
const mm = s => Math.floor(s / 60) + ':' + String(Math.floor(s % 60)).padStart(2, '0');
// En los adelantos el archivo puede anunciar la duración completa; manda la del botón.
const dur = () => Number(b?.dataset.s) || (isFinite(a.duration) ? a.duration : 0);
const pintar = () => {
  pp.textContent = a.paused ? 'Escuchar' : 'Pausar';
  for (const x of bs) { x.classList.toggle('on', x === b && !a.paused); x.setAttribute('aria-pressed', String(x === b && !a.paused)); }
};
const tocar = () => a.play().catch(e => { if (e.name !== 'AbortError') { $('ps').textContent = 'No disponible'; pintar(); } });
const poner = x => {
  b = x; a.src = x.dataset.src; $('pt').textContent = x.dataset.t; $('ps').textContent = ''; pr.value = 0;
  pl.hidden = false; document.body.classList.add('conpl');
  if ('mediaSession' in navigator) navigator.mediaSession.metadata = new MediaMetadata({title: x.dataset.t, artist: 'Pedrixx', artwork: x.dataset.img ? [{src: x.dataset.img}] : []});
  tocar();
};
const sigue = () => { const n = bs[bs.indexOf(b) + 1]; if (n) poner(n); else { a.pause(); pintar(); } };
for (const x of bs) x.onclick = () => x !== b ? poner(x) : a.paused ? tocar() : a.pause();
pp.onclick = () => a.paused ? tocar() : a.pause();
a.onplay = a.onpause = pintar;
a.onended = sigue;
a.ontimeupdate = () => { const d = dur(); if (!moviendo && d) pr.value = a.currentTime / d * 100; $('ps').textContent = mm(a.currentTime) + (d ? ' / ' + mm(d) : ''); };
pr.oninput = () => { moviendo = true; };
pr.onchange = () => { moviendo = false; const d = dur(); if (d) a.currentTime = pr.value / 100 * d; };
}
