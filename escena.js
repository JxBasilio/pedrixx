// Videos propios, foto con rayos y formulario de contrataciones.
{
const d = document.getElementById('cine'), v = d?.querySelector('video');
if (d) {
  for (const b of document.querySelectorAll('[data-video]')) b.onclick = () => {
    dispatchEvent(new Event('callar')); // pausa la música del sitio
    d.querySelector('b').textContent = b.dataset.titulo; v.src = b.dataset.video; d.showModal(); v.play().catch(() => {});
  };
  d.querySelector('button').onclick = () => d.close();
  d.addEventListener('click', e => { if (e.target === d) d.close(); });
  d.addEventListener('close', () => { v.pause(); v.removeAttribute('src'); v.load(); });
}

// Los rayos de la foto se encienden al llegar a ella y cada vez que se toca
const foto = document.querySelector('.retrato');
if (foto && !matchMedia('(prefers-reduced-motion:reduce)').matches) {
  const luz = foto.querySelector('.luz'); let ult = 0;
  const rayo = () => {
    if (performance.now() - ult < 1200) return;
    ult = performance.now();
    luz.animate([{opacity: 0}, {opacity: .8, offset: .08}, {opacity: .25, offset: .22}, {opacity: .6, offset: .3}, {opacity: 0}], {duration: 1100, easing: 'ease-out'});
  };
  foto.addEventListener('click', e => { if (!e.target.closest('a')) rayo(); });
  new IntersectionObserver((e, o) => { if (e[0].isIntersecting) { rayo(); o.disconnect(); } }, {threshold: .45}).observe(foto);
}

document.getElementById('cform')?.addEventListener('submit', async e => {
  e.preventDefault();
  const f = e.currentTarget, b = f.querySelector('button'), s = document.getElementById('cestado');
  b.disabled = true; s.className = ''; s.textContent = 'Enviando…';
  try {
    const r = await fetch('contacto.php', {method: 'POST', body: new FormData(f)}), j = await r.json();
    s.textContent = j.ok || j.error; s.className = j.ok ? 'bien' : 'mal'; if (j.ok) f.reset();
  } catch { s.textContent = 'No hay conexión. Inténtalo otra vez.'; s.className = 'mal'; }
  b.disabled = false;
});
}
