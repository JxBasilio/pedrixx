{
const error = document.getElementById('error');
const avisar = t => { error.textContent = t; error.hidden = false; error.scrollIntoView({block: 'center'}); };

const medir = f => new Promise(listo => {
  const a = new Audio(), u = URL.createObjectURL(f);
  const fin = () => { listo(isFinite(a.duration) ? Math.round(a.duration) : 0); URL.revokeObjectURL(u); };
  a.onloadedmetadata = a.onerror = fin; setTimeout(fin, 5000);
  a.preload = 'metadata'; a.src = u;
});

const audio = document.getElementById('audio');
let midiendo = Promise.resolve();
audio?.addEventListener('change', () => {
  const f = audio.files[0], seg = document.getElementById('segundos'), titulo = document.getElementById('titulo');
  seg.value = 0;
  if (!f) return;
  if (!titulo.value) titulo.value = f.name.replace(/\.mp3$/i, '').replace(/_/g, ' ');
  midiendo = medir(f).then(n => { seg.value = n; });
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

const v = document.getElementById('varias');
if (v) {
  const discos = JSON.parse(v.dataset.discos), sel = document.getElementById('vdisco'), arch = document.getElementById('varchivos');
  const lista = document.getElementById('vlista'), estado = document.getElementById('vestado'), boton = v.querySelector('button');
  let filas = [], subiendo = false;
  const limpio = t => t.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/\(.*?\)|\[.*?\]/g, '').replace(/[^a-z0-9]/g, '');
  const nombre = f => f.name.replace(/\.mp3$/i, '').replace(/_/g, ' ').trim();
  const sinNumero = t => t.replace(/^\d{1,2}\s*[-.)]\s*|^0\d\s+/, '');
  // Primero busca el nombre exacto; si no, el título que aparece al final del nombre del archivo.
  const reconocer = (f, cs) => {
    const n = nombre(f), partes = [n, sinNumero(n), sinNumero(n.split(' - ').pop())].map(limpio);
    const exacta = cs.find(c => partes.includes(limpio(c.titulo)));
    if (exacta) return exacta;
    return cs.filter(c => limpio(c.titulo).length > 4 && partes[0].endsWith(limpio(c.titulo))).sort((a, b) => limpio(b.titulo).length - limpio(a.titulo).length)[0];
  };
  const revisar = () => {
    const van = filas.filter(x => !x.hecho && x.s.value), usados = van.map(x => x.s.value).filter(x => x !== 'nueva');
    const rep = new Set(usados.filter((x, i) => usados.indexOf(x) !== i));
    for (const x of filas) if (!x.hecho && !x.grande) x.nota.textContent = rep.has(x.s.value) ? 'Esta canción está elegida dos veces' : x.s.value ? (x.s.selectedOptions[0].dataset.tiene ? 'Reemplaza el audio actual' : 'Lista para subir') : 'Elige a qué canción corresponde';
    boton.disabled = subiendo || !van.length || rep.size > 0;
    boton.textContent = van.length ? 'Subir ' + van.length + (van.length === 1 ? ' canción' : ' canciones') : 'Subir canciones';
  };
  const armar = () => {
    const cs = discos.find(d => String(d.id) === sel.value)?.canciones || [], usadas = new Set();
    lista.replaceChildren(); estado.textContent = '';
    filas = [...arch.files].map((f, i) => {
      const li = document.createElement('li'), caja = document.createElement('div'), b = document.createElement('label'), s = document.createElement('select'), nota = document.createElement('small');
      s.id = 'v' + i; b.htmlFor = s.id; b.textContent = f.name; caja.className = 'archivo';
      s.add(new Option('No subir', '')); s.add(new Option('Crear canción nueva', 'nueva'));
      for (const c of cs) { const o = new Option(c.titulo, c.id); if (Number(c.lista)) o.dataset.tiene = '1'; s.add(o); }
      const grande = f.size > v.dataset.tope * 1048576, c = !grande && reconocer(f, cs.filter(c => !usadas.has(c.id)));
      if (c) { s.value = c.id; usadas.add(c.id); }
      if (grande) { s.disabled = true; nota.textContent = 'Pesa más de ' + v.dataset.tope + ' MB'; }
      s.onchange = revisar; caja.append(b, s, nota); li.append(caja); lista.append(li);
      return {f, s, nota, grande, cs};
    });
    revisar();
  };
  sel.onchange = arch.onchange = armar;
  const enviar = (x, modo) => new Promise(async listo => {
    const d = new FormData(), c = x.cs.find(c => String(c.id) === x.s.value);
    const datos = {csrf: v.elements.csrf.value, accion: 'cancion', lote: 1, id: c ? c.id : 0, disco: sel.value, titulo: c ? c.titulo : sinNumero(nombre(x.f)), segundos: await medir(x.f), modo};
    for (const k in datos) d.append(k, datos[k]);
    if (!c || Number(c.visible)) d.append('visible', 'on');
    d.append('audio', x.f);
    const q = new XMLHttpRequest();
    q.open('POST', './'); q.responseType = 'json'; q.setRequestHeader('X-Requested-With', 'fetch');
    q.upload.onprogress = p => { if (p.lengthComputable) x.nota.textContent = 'Subiendo ' + Math.round(p.loaded / p.total * 100) + '%'; };
    q.onerror = () => listo('Se perdió la conexión');
    q.onload = () => listo(q.response?.ir ? '' : q.response?.error || 'No se pudo guardar');
    q.send(d);
  });
  addEventListener('beforeunload', e => { if (subiendo) e.preventDefault(); });
  v.onsubmit = async e => {
    e.preventDefault();
    const van = filas.filter(x => !x.hecho && x.s.value), modo = v.elements.modo.value;
    let bien = 0; const mal = [];
    subiendo = true; boton.disabled = sel.disabled = arch.disabled = true;
    for (const x of van) x.s.disabled = true;
    for (const [i, x] of van.entries()) {
      estado.textContent = 'Subiendo ' + (i + 1) + ' de ' + van.length + '. No cierres esta página.';
      const falla = await enviar(x, modo);
      if (falla) mal.push([x, falla]); else { x.hecho = true; x.nota.textContent = 'Guardada'; bien++; }
    }
    subiendo = false; sel.disabled = arch.disabled = false;
    revisar();
    for (const [x, t] of mal) { x.s.disabled = false; x.nota.textContent = t; }
    estado.textContent = (bien === 1 ? 'Se guardó 1 canción.' : 'Se guardaron ' + bien + ' canciones.') + (mal.length ? (mal.length === 1 ? ' Faltó 1' : ' Faltaron ' + mal.length) + '. Pulsa el botón para intentarlo otra vez.' : '');
  };
}

// Letra: el texto se edita sin ver tiempos; cada línea conserva el suyo si no cambia.
const ed = document.getElementById('editor');
if (ed) {
  const $ = id => document.getElementById(id), area = $('ltexto'), guardar = $('lguardar'), au = $('laudio'), lista = $('llista');
  let ls = JSON.parse(ed.dataset.lineas), i = 0, bs = [], sucio = false;
  const mm = s => String(Math.floor(s / 60)).padStart(2, '0') + ':' + (s % 60).toFixed(2).padStart(5, '0');
  const reales = () => ls.filter(l => l[1]);
  const empacar = () => {
    guardar.value = ls.map(l => l[1] && l[0] !== null ? '[' + mm(l[0]) + '] ' + l[1] : l[1]).join('\n');
    if (!au) return;
    const r = reales(), faltan = r.filter(l => l[0] === null).length, mal = r.findIndex((l, n) => n && l[0] !== null && r[n - 1][0] !== null && l[0] < r[n - 1][0]);
    $('lestado').textContent = !r.length ? '' : faltan ? (faltan === 1 ? 'Falta 1 línea' : 'Faltan ' + faltan + ' líneas') : mal > 0 ? 'La línea ' + (mal + 1) + ' quedó antes que la anterior' : 'Todas las líneas están marcadas';
  };
  const resaltar = mover => {
    bs.forEach((b, n) => b.classList.toggle('aqui', n === i));
    $('lmarcar').disabled = i >= bs.length;
    if (mover) bs[i]?.scrollIntoView({block: 'center', behavior: 'smooth'});
  };
  const listar = () => {
    if (!au) return empacar();
    bs = reales().map((l, n) => {
      const b = document.createElement('button'), t = document.createElement('span'); b.type = 'button';
      t.textContent = l[0] === null ? '--:--' : mm(l[0]); b.append(t, l[1]);
      b.onclick = () => { i = n; const r = reales(); let k = n; while (k > 0 && r[k][0] === null) k--; au.currentTime = Math.max(0, (r[k]?.[0] ?? 0) - 2); resaltar(false); };
      return b;
    });
    lista.replaceChildren(...bs.map(b => { const li = document.createElement('li'); li.append(b); return li; }));
    resaltar(false); empacar();
  };
  area.value = ls.map(l => l[1]).join('\n');
  i = Math.max(0, reales().findIndex(l => l[0] === null)); listar();
  area.oninput = () => {
    sucio = true;
    const nuevas = area.value.split(/\r?\n/).map(t => { const m = t.match(/^\s*\[(\d{1,3}):(\d{1,2}(?:\.\d+)?)\]\s*(.*)$/); return m ? [Number(m[1]) * 60 + Number(m[2]), m[3].trim()] : [null, t.trim()]; });
    // Iguales al principio y al final conservan su tiempo; en medio, solo si no cambió la cantidad de líneas.
    let p = 0, f = 0; const n = nuevas.length, v = ls.length;
    while (p < n && p < v && nuevas[p][1] === ls[p][1]) p++;
    while (f < n - p && f < v - p && nuevas[n - 1 - f][1] === ls[v - 1 - f][1]) f++;
    nuevas.forEach((l, k) => { if (l[0] !== null || !l[1]) return; l[0] = (k < p ? ls[k] : k >= n - f ? ls[k + v - n] : n === v ? ls[k] : [null])[0]; });
    ls = nuevas; i = Math.max(0, reales().findIndex(l => l[0] === null)); listar();
  };
  if (au) {
    $('lmarcar').onclick = () => {
      if (au.paused) { au.play(); return; }
      const l = reales()[i]; if (!l) return;
      sucio = true; l[0] = Math.max(0, au.currentTime - .15 * au.playbackRate); // descuenta lo que tarda el dedo
      bs[i].firstChild.textContent = mm(l[0]); i++; resaltar(true); empacar();
    };
    const nombre = () => { $('lmarcar').textContent = au.paused ? 'Reproducir' : 'Marcar'; }; au.onplay = au.onpause = nombre; nombre();
    $('llento').onclick = e => { au.playbackRate = au.playbackRate === 1 ? .75 : 1; e.currentTarget.setAttribute('aria-pressed', String(au.playbackRate !== 1)); };
  }
  document.querySelector('.guardar').addEventListener('submit', () => { sucio = false; });
  addEventListener('beforeunload', e => { if (sucio) e.preventDefault(); });
}
}
