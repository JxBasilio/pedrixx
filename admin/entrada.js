// Entrada del panel: cada tecla suelta un rayo que enciende una letra del nombre; al acertar, la vista se mete en la tormenta.
{
const r = document.documentElement, hero = document.querySelector('.hero'), f = document.getElementById('pase'), clave = document.getElementById('clave');
const b = f.querySelector('.btn'), error = document.getElementById('error'), mayus = document.getElementById('mayus');
const letras = [...document.querySelectorAll('#letras i')], quieto = matchMedia('(prefers-reduced-motion:reduce)').matches;
let van = 0, listo = false;
const pintar = n => {
  letras.forEach((l, i) => l.classList.toggle('on', i < n));
  if (n > van && !quieto) {
    const c = letras[Math.min(n, 7) - 1].getBoundingClientRect();
    hero.dispatchEvent(new MouseEvent('click', {clientX: c.left + c.width / 2, clientY: c.top + c.height * .35}));
  }
  van = n;
};
const falla = t => {
  listo = false; b.disabled = false; b.textContent = 'Entrar'; error.textContent = t; error.hidden = false;
  r.classList.remove('fallo'); hero.offsetWidth; r.classList.add('fallo');
  clave.value = ''; pintar(0); clave.focus();
};
clave.addEventListener('input', () => { error.hidden = true; pintar(clave.value.length); });
for (const ev of ['keydown', 'keyup']) clave.addEventListener(ev, e => { if (e.getModifierState) mayus.hidden = !e.getModifierState('CapsLock'); });
f.addEventListener('submit', async e => {
  e.preventDefault();
  if (listo) return;
  listo = true; b.disabled = true; b.textContent = 'Entrando';
  try {
    const x = await fetch('./', {method: 'POST', body: new FormData(f), headers: {'X-Requested-With': 'fetch'}}), d = await x.json();
    if (!d.ir) return falla(d.error || 'No se pudo entrar. Inténtalo otra vez.');
    r.classList.add('entrando'); dispatchEvent(new CustomEvent('entrar', {detail: false}));
    setTimeout(() => location.replace('./' + d.ir), quieto ? 0 : 1000);
  } catch { falla('Se perdió la conexión. Inténtalo otra vez.'); }
});
// Si el navegador ya puso la contraseña guardada
setTimeout(() => { if (clave.value) pintar(clave.value.length); }, 600);
addEventListener('pageshow', e => { if (e.persisted) location.reload(); });
}
