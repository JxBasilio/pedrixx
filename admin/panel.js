{
const error = document.getElementById('error');
const avisar = t => { error.textContent = t; error.hidden = false; error.scrollIntoView({block: 'center'}); };

const audio = document.getElementById('audio');
let midiendo = Promise.resolve();
audio?.addEventListener('change', () => {
  const f = audio.files[0], seg = document.getElementById('segundos'), titulo = document.getElementById('titulo');
  seg.value = 0;
  if (!f) return;
  if (!titulo.value) titulo.value = f.name.replace(/\.mp3$/i, '').replace(/_/g, ' ');
  midiendo = new Promise(listo => {
    const a = new Audio(), u = URL.createObjectURL(f);
    const fin = () => { if (isFinite(a.duration)) seg.value = Math.round(a.duration); URL.revokeObjectURL(u); listo(); };
    a.onloadedmetadata = a.onerror = fin; setTimeout(listo, 5000);
    a.preload = 'metadata'; a.src = u;
  });
});

for (const f of document.querySelectorAll('form')) {
  if (f.querySelector('.peligro')) f.addEventListener('submit', e => { if (!confirm('¿Borrar? Esto no se puede deshacer.')) e.preventDefault(); });
  if (!('subida' in f.dataset)) continue;
  f.addEventListener('submit', async e => {
    e.preventDefault();
    const b = f.querySelector('button'), barra = f.querySelector('progress'), texto = b.textContent;
    b.disabled = true; error.hidden = true;
    await midiendo;
    const x = new XMLHttpRequest();
    const falla = t => { b.disabled = false; b.textContent = texto; barra.hidden = true; avisar(t); };
    x.open('POST', './'); x.responseType = 'json'; x.setRequestHeader('X-Requested-With', 'fetch');
    barra.hidden = false;
    x.upload.onprogress = p => { if (p.lengthComputable) { barra.value = p.loaded / p.total * 100; b.textContent = 'Subiendo ' + Math.round(barra.value) + '%'; } };
    x.onerror = () => falla('Se perdió la conexión. Inténtalo otra vez.');
    x.onload = () => x.response?.ir ? location.assign('./' + x.response.ir) : falla(x.response?.error || 'No se pudo guardar. Inténtalo otra vez.');
    x.send(new FormData(f));
  });
}
}
