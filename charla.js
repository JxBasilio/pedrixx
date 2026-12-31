// Conversación privada del fan con Pedrixx. La llave se guarda solo en este navegador.
{
const $ = id => document.getElementById(id), d = $('charla'), f = $('chform'), lista = $('chlista'), estado = $('chestado'), aviso = $('chaviso'), menu = $('chmenu');
const leer = () => { try { return localStorage.getItem('pedrixx-charla') || ''; } catch { return ''; } };
const guardar = v => { llave = v; try { v ? localStorage.setItem('pedrixx-charla', v) : localStorage.removeItem('pedrixx-charla'); } catch {} pintar(0); };
let llave = leer(), reloj = 0, ultima = '', revisada = 0;
const pintar = n => {
  menu.hidden = !llave; menu.textContent = n ? `Tus mensajes (${n})` : 'Tus mensajes';
  aviso.hidden = !n; aviso.textContent = n > 1 ? `Pedrixx te respondió (${n})` : 'Pedrixx te respondió';
};
const pedir = async (que, datos = new FormData()) => {
  datos.set('charla', llave); datos.set('que', que);
  const r = await fetch('charla.php', {method: 'POST', body: datos}), j = await r.json();
  if (r.status === 404) guardar('');
  return j;
};
const mostrar = j => {
  if (!j.mensajes) { lista.replaceChildren(); estado.textContent = j.error; f.hidden = true; $('chborrar').hidden = true; ultima = ''; return; }
  const firma = JSON.stringify(j.mensajes);
  if (firma !== ultima) {
    ultima = firma;
    lista.replaceChildren(...j.mensajes.map(m => {
      const li = document.createElement('li'), p = document.createElement('p'), s = document.createElement('small');
      li.className = m.mio ? 'el' : 'yo'; p.textContent = m.texto;
      s.textContent = (m.mio ? 'Pedrixx' : 'Tú') + ', ' + m.hace.toLowerCase() + (m.historia ? '. En su historia “' + m.historia + '”' : '');
      li.append(p, s); return li;
    }));
    lista.scrollTop = lista.scrollHeight;
  }
  f.hidden = j.cerrada; $('chborrar').hidden = false; f.elements.contacto.hidden = j.avisa; f.elements.contacto.disabled = j.avisa;
  if (j.cerrada) estado.textContent = 'Por ahora no se puede escribir en esta conversación.';
  pintar(0);
};
const ver = async () => { try { mostrar(await pedir('ver')); } catch { estado.textContent = 'No hay conexión. Inténtalo otra vez.'; } };
const abrir = () => { if (!d.open) d.showModal(); ultima = ''; estado.textContent = ''; ver(); clearInterval(reloj); reloj = setInterval(() => { if (!document.hidden && llave) ver(); }, 10000); };
const revisar = async () => { if (!llave || d.open || document.hidden || Date.now() - revisada < 30000) return; revisada = Date.now(); try { pintar((await pedir('nuevas')).nuevas || 0); } catch {} };
menu.onclick = aviso.onclick = abrir;
$('chcerrar').onclick = () => d.close();
d.addEventListener('close', () => clearInterval(reloj));
d.addEventListener('click', e => { if (e.target === d) d.close(); });
f.addEventListener('submit', async e => {
  e.preventDefault();
  const b = f.querySelector('button'), t = f.elements.texto; if (b.disabled) return;
  if (!t.value.trim()) return t.focus();
  b.disabled = true; estado.textContent = 'Enviando…';
  try { const j = await pedir('enviar', new FormData(f)); if (j.mensajes) { estado.textContent = ''; t.value = ''; mostrar(j); } else if (llave) estado.textContent = j.error; else mostrar(j); }
  catch { estado.textContent = 'No hay conexión. Inténtalo otra vez.'; }
  b.disabled = false; t.focus();
});
$('chborrar').onclick = async () => {
  if (!confirm('¿Borrar esta conversación? También se borra para Pedrixx.')) return;
  try { const j = await pedir('borrar'); if (j.ok) { guardar(''); d.close(); } else mostrar(j); } catch { estado.textContent = 'No hay conexión. Inténtalo otra vez.'; }
};
addEventListener('charla', e => { if (e.detail) guardar(e.detail); });
const enlace = () => { // desde el correo
  const m = location.hash.match(/^#charla=([a-f0-9]{40})$/); if (!m) return;
  history.replaceState(null, '', location.pathname + location.search); guardar(m[1]); abrir();
};
addEventListener('hashchange', enlace);
document.addEventListener('visibilitychange', revisar); setInterval(revisar, 60000);
pintar(0); enlace(); revisar();
}
