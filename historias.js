// Registro de fans
document.getElementById('fform')?.addEventListener('submit', async e => {
  e.preventDefault();
  const f = e.currentTarget, b = f.querySelector('button'), s = document.getElementById('festado');
  b.disabled = true; s.className = ''; s.textContent = 'Enviando…';
  try {
    const r = await fetch('fans.php', {method: 'POST', body: new FormData(f)}), j = await r.json();
    s.textContent = j.ok || j.error; s.className = j.ok ? 'bien' : 'mal'; if (j.ok) f.reset();
  } catch { s.textContent = 'No hay conexión. Inténtalo otra vez.'; s.className = 'mal'; }
  b.disabled = false;
});

// Historias del día: un rayo por historia se va llenando mientras se ve.
{
const $ = id => document.getElementById(id), v = $('vh'), hs = [...document.querySelectorAll('.destello')];
if (v && hs.length) {
  const son = new Audio(), medio = $('vmedio'), PAUSA = 'M5 3h5v18H5zM14 3h5v18h-5z', PLAY = 'M6 3v18l15-9z';
  let i = 0, t = 0, antes = 0, cuadro = 0, quieta = false, mudo = false, lista = false, video = null, luego = '', toque = 0, y0 = 0, escribe = false, vistas = [];
  try { vistas = JSON.parse(localStorage.getItem('pedrixx-historias')) || []; } catch {}
  vistas = vistas.filter(x => hs.some(h => h.dataset.id === x));
  const marcar = () => hs.forEach(h => h.classList.toggle('vista', vistas.includes(h.dataset.id)));
  marcar();
  const rayos = hs.map(() => { const x = document.createElement('i'); x.append(document.createElement('i')); $('vrayos').append(x); return x.firstChild; });
  const dura = () => video ? video.duration || 60 : hs[i].dataset.can ? 15 : 7;
  const correr = () => {
    const va = v.open && !quieta && !escribe && !document.hidden;
    $('vpausa').setAttribute('aria-label', quieta ? 'Continuar' : 'Pausar'); $('vpausa').querySelector('path').setAttribute('d', quieta ? PLAY : PAUSA);
    son.muted = mudo; if (video) video.muted = mudo || !!hs[i].dataset.can;
    if (hs[i].dataset.can && va && lista) son.play().catch(() => {}); else son.pause();
    if (va) video?.play().catch(() => { if (video && !video.muted) { video.muted = true; video.play().catch(() => {}); } }); else video?.pause();
    cancelAnimationFrame(cuadro); cuadro = 0; antes = 0; if (va) cuadro = requestAnimationFrame(paso);
  };
  const paso = ahora => {
    if (antes && lista) t = video ? video.currentTime : t + Math.min(2, (ahora - antes) / 1000);
    antes = ahora; rayos[i].style.transform = `scaleX(${Math.min(1, t / dura())})`;
    if (video ? video.ended : t >= dura()) return ir(i + 1);
    cuadro = requestAnimationFrame(paso);
  };
  const ir = n => {
    if (n >= hs.length) return cerrar();
    dejar();
    i = Math.max(0, n); t = 0; lista = false; quieta = false; video?.pause(); video = null; son.pause();
    const h = hs[i].dataset, mia = i;
    rayos.forEach((r, k) => { r.style.transform = `scaleX(${k < i ? 1 : 0})`; });
    $('vmarco').className = 'vmarco ' + h.tipo + (h.tipo === 'texto' ? ' f' + h.fondo : ''); $('vtexto').textContent = h.texto; $('vhace').textContent = h.hace;
    const empezar = () => { if (mia === i && !lista) { lista = true; correr(); } };
    const falla = () => { if (mia !== i) return; video = null; medio.replaceChildren(); if (!h.texto) $('vtexto').textContent = 'No se pudo abrir esta historia en tu equipo.'; empezar(); };
    if (h.tipo === 'texto') { medio.replaceChildren(); lista = true; }
    else {
      const x = document.createElement(h.tipo === 'video' ? 'video' : 'img');
      if (h.tipo === 'video') { x.playsInline = true; x.onplaying = empezar; video = x; } else { x.alt = ''; x.onload = empezar; }
      x.onerror = falla; x.src = h.src; medio.replaceChildren(x);
    }
    const can = $('vcan'); can.hidden = !h.can;
    if (h.can) { can.querySelector('b').textContent = h.t; can.querySelector('img').src = h.img || 'favicon.svg'; son.src = 'audio.php?id=' + h.can + '#t=' + h.ini; }
    $('vmudo').hidden = !h.can && h.tipo !== 'video';
    if (!vistas.includes(h.id)) { vistas.push(h.id); try { localStorage.setItem('pedrixx-historias', JSON.stringify(vistas)); } catch {} marcar(); fetch('historia.php?id=' + h.id, {method: 'POST', keepalive: true}).catch(() => {}); }
    correr();
  };
  // Responder: la historia se detiene mientras escribes. El nombre y el contacto se recuerdan en este equipo.
  const f = $('vresp'), aviso = $('vestado');
  const dejar = () => { if (!escribe) return; escribe = false; f.classList.remove('activa'); f.contains(document.activeElement) && document.activeElement.blur(); correr(); };
  if (f) {
    const c = f.elements; let reloj = 0;
    const decir = (t, mal) => { clearTimeout(reloj); aviso.textContent = t; aviso.classList.toggle('mal', !!mal); if (t && !mal) reloj = setTimeout(() => decir(''), 4500); };
    try { const g = JSON.parse(localStorage.getItem('pedrixx-yo')) || {}; c.nombre.value = g.nombre || ''; c.contacto.value = g.contacto || ''; } catch {}
    f.addEventListener('focusin', () => { if (escribe) return; escribe = true; decir(''); f.classList.add('activa'); correr(); });
    f.addEventListener('submit', async e => {
      e.preventDefault();
      if (!c.texto.value.trim()) return c.texto.focus();
      const b = f.querySelector('button'), d = new FormData(f); if (b.disabled) return;
      d.append('id', hs[i].dataset.id); try { d.append('charla', localStorage.getItem('pedrixx-charla') || ''); } catch {} b.disabled = true; decir('Enviando…');
      try {
        const j = await (await fetch('responder.php', {method: 'POST', body: d})).json();
        decir(j.ok ? 'Enviado. Su respuesta saldrá en Tus mensajes.' : j.error, !j.ok);
        if (j.charla) dispatchEvent(new CustomEvent('charla', {detail: j.charla}));
        if (j.ok) { c.texto.value = ''; try { localStorage.setItem('pedrixx-yo', JSON.stringify({nombre: c.nombre.value, contacto: c.contacto.value})); } catch {} dejar(); }
      } catch { decir('No hay conexión. Inténtalo otra vez.', true); }
      b.disabled = false;
    });
    // Sube la caja cuando el teclado del celular tapa la pantalla
    const tec = () => $('vmarco').style.setProperty('--tec', Math.max(0, innerHeight - visualViewport.height - visualViewport.offsetTop) + 'px');
    if (window.visualViewport) { visualViewport.addEventListener('resize', tec); visualViewport.addEventListener('scroll', tec); }
  }
  const abrir = n => { dispatchEvent(new Event('callar')); v.showModal(); history.pushState({vh: 1}, ''); document.documentElement.style.overflow = 'hidden'; ir(n); };
  const cerrar = () => { if (v.open) history.back(); };
  addEventListener('popstate', () => {
    if (!v.open) return;
    dejar(); v.close(); correr(); video = null; medio.replaceChildren(); document.documentElement.style.overflow = ''; hs[i].focus();
    if (luego) { luego = ''; dispatchEvent(new Event('abrir')); }
  });
  hs.forEach((h, n) => { h.onclick = () => abrir(n); h.setAttribute('aria-label', 'Ver historia ' + (n + 1) + ' de ' + hs.length + (h.dataset.texto ? ': ' + h.dataset.texto : '')); });
  v.addEventListener('cancel', e => { e.preventDefault(); if (escribe) dejar(); else cerrar(); });
  $('vcerrar').onclick = cerrar;
  $('vpausa').onclick = () => { quieta = !quieta; correr(); };
  $('vmudo').onclick = e => { mudo = !mudo; e.currentTarget.setAttribute('aria-pressed', String(mudo)); e.currentTarget.setAttribute('aria-label', mudo ? 'Poner sonido' : 'Quitar sonido'); correr(); };
  $('vcan').onclick = () => { luego = hs[i].dataset.can; son.pause(); dispatchEvent(new CustomEvent('tocar', {detail: luego})); cerrar(); };
  // Tocar un lado cambia de historia; mantener presionado la detiene; deslizar hacia abajo cierra.
  for (const [id, d] of [['vant', -1], ['vsig', 1]]) {
    const z = $(id); let largo = false;
    z.onpointerdown = e => { if (escribe) { dejar(); largo = true; toque = 0; return; } toque = performance.now(); y0 = e.clientY; largo = false; z.setPointerCapture(e.pointerId); quieta = true; correr(); };
    z.onpointerup = e => { if (!toque) return; largo = performance.now() - toque > 300; quieta = false; if (e.clientY - y0 > 90) { largo = true; return cerrar(); } correr(); };
    z.onpointercancel = () => { quieta = false; correr(); };
    z.onclick = () => { if (largo) { largo = false; return; } ir(d < 0 && t > 3 ? i : i + d); };
    z.oncontextmenu = e => e.preventDefault();
  }
  v.addEventListener('keydown', e => { if (escribe) return; if (e.key === 'ArrowRight') ir(i + 1); else if (e.key === 'ArrowLeft') ir(i - 1); });
  document.addEventListener('visibilitychange', () => { if (v.open) correr(); });
}
}
