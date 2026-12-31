<?php
declare(strict_types=1);
require __DIR__ . '/inc/base.php';
header('Cache-Control: no-cache');
$discos = filas('SELECT * FROM discos WHERE visible=1 ORDER BY orden,id');
$porDisco = []; $sueltas = [];
foreach (filas('SELECT * FROM canciones WHERE visible=1 ORDER BY orden,id') as $c) {
    if ($c['disco_id'] === null) { if ($c['audio']) $sueltas[] = $c; } else $porDisco[$c['disco_id']][] = $c;
}
limpiar_historias();
$hoy = filas("SELECT h.*,CASE WHEN COALESCE(d.visible,1)=1 THEN c.titulo END AS cancion,c.portada,d.titulo AS disco,d.portada AS tapa FROM historias h LEFT JOIN canciones c ON c.id=h.cancion_id AND c.visible=1 AND c.audio<>'' LEFT JOIN discos d ON d.id=c.disco_id ORDER BY h.creado,h.id");
$videos = filas('SELECT * FROM videos WHERE visible=1 ORDER BY orden,id'); $fechas = proximas(); $contratar = ajuste('sin_contratar') === '';
$registro = ajuste('envio_de') !== '' && ajuste('envio_clave') !== '';
$top = $discos[0] ?? null;
foreach ($discos as $d) if ((string) $d['id'] === ajuste('destacado')) $top = $d;
$anchos = $tarjetas = $sencillos = [];
foreach ($discos as $d) {
    if ($top && $d['id'] === $top['id']) continue;
    if ($d['tipo'] === 'Álbum' && $d['portada']) $anchos[] = $d;
    elseif ($d['portada'] || !empty($porDisco[$d['id']])) $tarjetas[] = $d;
    else $sencillos[] = $d;
}
$redes = [];
foreach (['Sígueme' => SOCIALES, 'Escúchame en' => MUSICA] as $g => $rs) foreach ($rs as $k => $n) if ($u = ajuste($k)) $redes[$g][$n] = $u;
$bio = ajuste('bio'); $foto = ajuste('foto'); $frase = ajuste('frase'); $correo = ajuste('correo'); $wa = ajuste('whatsapp');

function boton_cancion(array $c, string $img, string $disco): string {
    $ad = $c['modo'] === 'adelanto'; $s = (int) $c['segundos'];
    $datos = ['id' => $c['id'], 't' => $c['titulo'], 'd' => $disco, 's' => $ad ? min(SEG_ADELANTO, $s ?: SEG_ADELANTO) : $s, 'img' => imagen($c['portada'] ?: $img), 'letra' => $c['letra'] === '' ? '' : 1, 'ad' => $ad ? 1 : ''];
    $h = '<button class="play" type="button"';
    foreach ($datos as $k => $v) $h .= " data-$k=\"" . e($v) . '"';
    return $h . '>' . e($c['titulo']) . '</button>';
}
function pistas(array $cs, string $img = '', string $disco = 'Exclusiva'): string {
    $h = '';
    foreach ($cs as $c) $h .= '<li><div>' . ($c['audio'] ? boton_cancion($c, $img, $disco) . ($c['modo'] === 'adelanto' ? ' <small>Adelanto</small>' : '') : e($c['titulo'])) . '</div><span>' . tiempo((int) $c['segundos']) . '</span></li>';
    return $h ? "<ol class=\"songs\">$h</ol>" : '';
}
// Un sencillo que también viene en un disco suena desde ahí
$porTitulo = [];
foreach ($discos as $d) foreach ($porDisco[$d['id']] ?? [] as $c) if ($c['audio']) $porTitulo[mb_strtolower($c['titulo'])] ??= [$c, $d];
$pt = $top ? ($porDisco[$top['id']] ?? []) : [];
$desc = ajuste('intro') ?: 'Sitio de Pedrixx. Escucha su música.';
// Enlace compartido de una canción: ?c=número. La vista previa muestra su título y su portada.
$og = isset($_GET['c']) ? fila("SELECT c.id,c.titulo,c.portada,d.titulo AS disco,d.portada AS tapa FROM canciones c LEFT JOIN discos d ON d.id=c.disco_id WHERE c.id=? AND c.visible=1 AND c.audio<>'' AND COALESCE(d.visible,1)=1", [(int) $_GET['c']]) : null;
$tapa = $og ? ($og['portada'] ?: $og['tapa']) : ($top['portada'] ?? '');
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Pedrixx | Música</title>
<meta name="description" content="<?= e($desc) ?>">
<meta name="theme-color" content="#6d0f0b">
<meta property="og:type" content="website">
<meta property="og:title" content="<?= $og ? e($og['titulo'] . ' | Pedrixx') : 'Pedrixx' ?>">
<meta property="og:description" content="<?= e($og ? 'Escúchala con su letra en el sitio de Pedrixx.' : $desc) ?>">
<meta property="og:url" content="<?= SITIO . ($og ? '?c=' . $og['id'] : '') ?>">
<?php if ($tapa): ?><meta property="og:image" content="<?= e(SITIO . imagen($tapa)) ?>">
<?php endif ?><meta name="twitter:card" content="summary_large_image">
<link rel="canonical" href="<?= SITIO ?>">
<link rel="icon" href="favicon.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;700&family=Permanent+Marker&display=swap" rel="stylesheet">
<link rel="stylesheet" href="sitio.css?v=<?= filemtime(__DIR__ . '/sitio.css') ?>">
</head>
<body>
<section class="fiesta" data-dia="2026-12-31" aria-label="Mensaje de fin de año" hidden><div class="in"><h2>Última noche del 2026</h2><p>Gracias por cada canción que escuchaste y compartiste este año. Disfruta esta noche con tu gente y súbele a la música. ¡Nos vemos en el 2027!</p></div></section>
<section class="fiesta" data-dia="2027-01-01" aria-label="Mensaje de Año Nuevo" hidden><div class="in"><h2>¡Bienvenido, 2027!</h2><p>Feliz Año Nuevo. Que este año te traiga salud, buenos momentos y mucha música. Gracias por empezarlo aquí.</p></div></section>
<script>
{ // Cada mensaje sale solo en su fecha, según el reloj del visitante. Vista previa: ?dia=31 o ?dia=1
const ver = {31: '2026-12-31', 1: '2027-01-01'}[new URLSearchParams(location.search).get('dia')];
const saludo = () => {
  const d = new Date(), hoy = ver || [d.getFullYear(), String(d.getMonth() + 1).padStart(2, '0'), String(d.getDate()).padStart(2, '0')].join('-');
  for (const m of document.querySelectorAll('.fiesta')) m.hidden = m.dataset.dia !== hoy;
};
saludo(); setInterval(saludo, 15000);
}
</script>
<header class="hero">
 <svg class="storm" viewBox="0 0 1200 760" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
  <g fill="none" stroke="#2b0605" stroke-linecap="round" opacity=".5">
   <path stroke-width="70" d="M1300 60C1010-40 640 60 590 330s240 420 480 330 250-370 50-420-330 130-230 230"/>
   <path stroke-width="34" d="M1330 200C1120 20 760 90 700 340s170 330 350 260"/>
   <path stroke-width="46" d="M-60 640c190-110 340-20 520 40s420 130 800 40"/>
  </g>
  <path d="M548-20 470 120l44 8-86 128 40 10-104 190 62-164-46-8 76-134-44-10 82-160z" fill="#ff9a70" opacity=".5"/>
 </svg>
 <canvas id="nube" aria-hidden="true"></canvas><canvas id="rayo" aria-hidden="true"></canvas>
 <div class="orbita" id="orbita" aria-hidden="true"><?php foreach (array_slice(array_filter($discos, fn($d) => $d['portada'] !== ''), 0, 7) as $d): ?><img src="<?= e(imagen($d['portada'])) ?>" width="480" height="480" alt=""><?php endforeach ?></div>
 <canvas id="luces" aria-hidden="true"></canvas>
 <div class="bienv" id="bienv" role="dialog" aria-modal="true" aria-labelledby="bt" hidden>
  <div class="nocturno" hidden><div class="cifra" id="cifra" aria-hidden="true"></div><p class="falta" id="falta"></p><h2 id="ft"></h2><p id="fx"></p></div>
  <h2 id="bt"><span>Bienvenidos al mundo de</span> <b class="nv">Pedrixx</b><b class="letras" id="letras" aria-hidden="true"><i>P</i><i>e</i><i>d</i><i>r</i><i>i</i><i>x</i><i>x</i></b></h2>
  <?php if ($frase): ?><p id="bf">“<?= e($frase) ?>”</p><?php endif ?>

  <div class="acts"><button class="btn" type="button" id="entrar">Entrar con sonido</button><button class="btn line" type="button" id="callado">Entrar en silencio</button></div>
 </div>
 <script>
 { // Bienvenida: una vez por visita. Para volver a verla: ?bienvenida
 const r = document.documentElement, b = document.getElementById('bienv'), k = 'bienvenida', f = document.querySelector('.fiesta:not([hidden])'), marca = k + (f ? f.dataset.dia : '');
 let vista = false; try { vista = sessionStorage.getItem(marca); } catch {}
 const q = new URLSearchParams(location.search);
 if (q.has(k) || (!vista && !location.hash)) {
  if (f) { // 31 de diciembre y 1 de enero: la función de luces está en fiesta.js
   r.classList.add('festejo'); b.setAttribute('aria-labelledby', 'ft'); b.querySelector('.nocturno').hidden = false; b.querySelector('#bt').hidden = true;
   const bf = document.getElementById('bf'); if (bf) bf.hidden = true;
   document.getElementById('ft').textContent = f.querySelector('h2').textContent; document.getElementById('fx').textContent = f.querySelector('p').textContent;
  }
  r.classList.add('entrada'); b.hidden = false;
  const boton = document.getElementById('entrar'), callado = document.getElementById('callado'), texto = boton.textContent;
  if (f) { boton.textContent = 'Continuar'; callado.hidden = true; }
  boton.focus({preventScroll: true, focusVisible: false});
  // En días de fiesta, después de las luces sigue la entrada de siempre
  const seguir = () => {
   if (r.classList.contains('pasando')) return;
   r.classList.add('pasando'); dispatchEvent(new Event('seguir'));
   setTimeout(() => {
    const acts = b.querySelector('.acts'), bf = document.getElementById('bf');
    b.querySelector('.nocturno').hidden = true; document.getElementById('bt').hidden = false; if (bf) bf.hidden = false;
    boton.textContent = texto; callado.hidden = false; b.setAttribute('aria-labelledby', 'bt');
    acts.hidden = true; acts.offsetWidth; acts.hidden = false; // repite la aparición de los botones
    r.classList.remove('pasando', 'festejo', 'luces'); dispatchEvent(new Event('comenzar')); boton.focus({preventScroll: true, focusVisible: false});
   }, matchMedia('(prefers-reduced-motion:reduce)').matches ? 0 : 1000);
  };
  const entrar = sonido => {
   if (r.classList.contains('festejo')) return seguir();
   if (r.classList.contains('entrando')) return;
   try { sessionStorage.setItem(marca, '1'); } catch {}
   r.classList.add('entrando'); dispatchEvent(new CustomEvent('entrar', {detail: sonido}));
   if (sonido) dispatchEvent(new Event('sonar')); // suena la primera canción (reproductor.js)
   setTimeout(() => { r.classList.remove('entrada', 'entrando'); b.hidden = true; const h = document.querySelector('.hero h1'); h.tabIndex = -1; h.focus({preventScroll: true}); }, matchMedia('(prefers-reduced-motion:reduce)').matches ? 0 : 1000);
  };
  boton.onclick = () => entrar(true); callado.onclick = () => entrar(false);
  addEventListener('keydown', e => { if (e.key === 'Escape' && !b.hidden) entrar(false); });
 }
 }
 </script>
 <div class="in">
  <nav aria-label="Principal"><a class="logo" href="#inicio">Pedrixx</a><div><?php if ($hoy): ?><a href="#hoy">Hoy</a><?php endif; if ($top): ?><a href="#escuchar">Escuchar</a><?php endif ?><a href="#musica">Música</a><?php if ($videos): ?><a href="#videos">Videos</a><?php endif; if ($bio): ?><a href="#historia">Historia</a><?php endif; if ($fechas): ?><a href="#fechas">Fechas</a><?php endif; if ($contratar): ?><a href="#contratar">Contratar</a><?php endif; if ($redes): ?><a href="#redes">Redes</a><?php endif ?><button type="button" id="chmenu" hidden>Tus mensajes</button></div></nav>
  <div class="first" id="inicio">
   <h1>Pedrixx</h1>
   <div class="pie">
    <?php if (ajuste('intro')): ?><p><?= nl2br(e(ajuste('intro'))) ?></p><?php endif ?>

    <div class="acts"><?php if ($top): ?><a class="btn" id="ya" href="#escuchar">Escuchar ahora</a><?php endif ?><a class="btn line" href="#musica">Ver toda la música</a></div>
   </div>
   <p class="toca">Toca la tormenta para soltar un rayo</p>
  </div>
 </div>
</header>
<main>
<?php if ($hoy): ?>
 <section class="band hoy" id="hoy"><div class="in"><h2>Hoy</h2>
  <ul class="destellos"><?php foreach ($hoy as $h): $src = $h['archivo'] ? 'historia.php?id=' . $h['id'] : '' ?>

   <li><button type="button" class="destello f<?= $h['fondo'] ?>" data-id="<?= $h['id'] ?>" data-tipo="<?= $h['tipo'] ?>" data-fondo="<?= $h['fondo'] ?>" data-src="<?= $src ?>" data-texto="<?= e($h['texto']) ?>" data-hace="<?= hace($h['creado']) ?>"<?php if ($h['cancion']): ?> data-can="<?= $h['cancion_id'] ?>" data-ini="<?= $h['inicio'] ?>" data-t="<?= e($h['cancion']) ?>" data-img="<?= e(imagen($h['portada'] ?: $h['tapa'])) ?>"<?php endif ?>><?php
    if ($h['tipo'] === 'foto'): ?><img src="<?= $src ?>" alt="" loading="lazy"><?php elseif ($h['tipo'] === 'video'): ?><video src="<?= $src ?>#t=0.1" muted playsinline preload="metadata" tabindex="-1"></video><?php else: ?><q><?= e($h['texto']) ?></q><?php endif ?><span><?= hace($h['creado']) ?></span></button></li><?php endforeach ?>

  </ul></div></section>
<?php endif; if ($top): ?>
 <section class="band listen" id="escuchar"><div class="in duo">
  <div><h2><?= e($top['titulo']) ?></h2>
   <?php if ($top['portada']): ?><img class="tapa" src="<?= e(imagen($top['portada'])) ?>" width="560" height="560" loading="lazy" alt=""><?php endif ?></div>
  <?= pistas($pt, $top['portada'], $top['titulo']) ?>
 </div></section>
<?php endif; if ($sueltas): ?>
 <section class="band new"><div class="in"><h2>Exclusivas</h2><?= pistas($sueltas) ?></div></section>
<?php endif; if ($frase): ?>
 <section class="band say"><div class="in"><blockquote>“<?= e($frase) ?>”</blockquote><p>Pedrixx</p></div></section>
<?php endif ?>
<div id="musica">
<?php foreach ($anchos as $d): ?>
 <section class="band azul"><div class="in duo">
  <img src="<?= e(imagen($d['portada'])) ?>" width="480" height="480" loading="lazy" alt="Portada de <?= e($d['titulo']) ?>">
  <div><h2><?= e($d['titulo']) ?></h2><?= pistas($porDisco[$d['id']] ?? [], $d['portada'], $d['titulo']) ?></div>
 </div></section>
<?php endforeach; if ($tarjetas || $sencillos): ?>
 <section class="band more"><div class="in"><h2>Más música</h2>
  <?php if ($tarjetas): ?><div class="discs"><?php foreach ($tarjetas as $d): ?>
   <article><?php if ($d['portada']): ?><img src="<?= e(imagen($d['portada'])) ?>" width="480" height="480" loading="lazy" alt="Portada de <?= e($d['titulo']) ?>"><?php endif ?><h3><?= e($d['titulo']) ?></h3>
   <?php if ($i = implode(', ', array_filter([$d['tipo'] === 'Otro' ? '' : $d['tipo'], $d['anio']]))): ?><p><?= e($i) ?></p><?php endif ?>
   <?= pistas($porDisco[$d['id']] ?? [], $d['portada'], $d['titulo']) ?></article>
  <?php endforeach ?></div><?php endif; if ($sencillos): ?>
  <ul class="singles"><?php foreach ($sencillos as $d): [$c, $de] = $porTitulo[mb_strtolower($d['titulo'])] ?? [null, null] ?>
   <li><?= $c ? boton_cancion($c, $de['portada'], $de['titulo']) : '<b>' . e($d['titulo']) . '</b>' ?><span><?= e($d['anio']) ?></span></li><?php endforeach ?></ul><?php endif ?>
 </div></section>
<?php endif ?>
</div>
<?php if ($videos): ?>
 <section class="band videos" id="videos"><div class="in"><h2>Videos</h2>
  <ul class="vids"><?php foreach ($videos as $v): $cu = '<span class="cuadro">' . ($v['portada'] ? '<img src="' . e(imagen($v['portada'])) . '" width="1280" height="720" loading="lazy" alt="">' : ($v['archivo'] ? '<video src="video.php?id=' . $v['id'] . '#t=0.5" muted playsinline preload="metadata" tabindex="-1"></video>' : '')) . '</span><b>' . e($v['titulo']) . '</b>' ?>

   <li><?php if ($v['archivo']): ?><button type="button" data-video="video.php?id=<?= $v['id'] ?>" data-titulo="<?= e($v['titulo']) ?>"><?= $cu ?></button><?php else: ?><a href="https://www.youtube.com/watch?v=<?= e($v['youtube']) ?>" target="_blank" rel="noopener"><?= $cu ?></a><?php endif ?></li><?php endforeach ?>

  </ul><?php if (ajuste('youtube')): ?><div class="acts"><a class="btn line" href="<?= e(ajuste('youtube')) ?>" target="_blank" rel="noopener">Ver todos sus videos</a></div><?php endif ?></div></section>
<?php endif; if ($foto): $ancha = ajuste('foto_ancha') ?: $foto ?>
 <section class="retrato<?= $bio ? ' con' : '' ?>" id="historia"><picture><source media="(min-width:761px)" srcset="<?= e(imagen($ancha)) ?>"><img src="<?= e(imagen($foto)) ?>" width="899" height="1599" loading="lazy" alt="Pedrixx"></picture><i class="luz" aria-hidden="true"></i>
  <div class="in"><div><h2><?= $bio ? 'Historia' : 'Pedrixx' ?></h2><?php if ($bio): ?><p><?= e($bio) ?></p><?php endif ?></div></div></section>
<?php elseif ($bio): ?>
 <section class="band bio" id="historia"><div class="in solo"><div><h2>Historia</h2><p><?= e($bio) ?></p></div></div></section>
<?php endif; if ($fechas): ?>
 <section class="band fechas" id="fechas"><div class="in"><h2>Próximas fechas</h2>
  <ul><?php foreach ($fechas as $f): [$fa, $fm, $fd] = array_map('intval', explode('-', $f['dia'])) ?>

   <li><time datetime="<?= e($f['dia'] . ($f['hora'] ? 'T' . $f['hora'] : '')) ?>"><b><?= $fd ?></b><?= MESES[$fm - 1] ?><?= $fa !== (int) date('Y') ? " $fa" : '' ?></time><div><h3><?= e($f['ciudad']) ?></h3><p><?= e(implode(', ', array_filter([$f['lugar'], $f['hora'] ? $f['hora'] . ' h' : '']))) ?></p></div><?php if ($f['agotado']): ?><strong>Agotado</strong><?php elseif ($f['enlace']): ?><a class="btn" href="<?= e($f['enlace']) ?>" target="_blank" rel="noopener">Boletos</a><?php endif ?></li><?php endforeach ?>

  </ul></div></section>
<?php endif; if ($contratar): ?>
 <section class="band fans contratar" id="contratar"><div class="in duo">
  <div><h2>Contrataciones</h2><p class="lead">Lleva a Pedrixx a tu evento, propón una colaboración o pide una entrevista.</p></div>
  <form id="cform" action="contacto.php" method="post">
   <label for="cmotivo">¿Para qué lo buscas?</label><select id="cmotivo" name="motivo"><?php foreach (MOTIVOS as $m): ?><option><?= $m ?></option><?php endforeach ?></select>
   <label for="cnombre">Tu nombre</label><input id="cnombre" name="nombre" required maxlength="80" autocomplete="name">
   <label for="ccorreo">Tu correo</label><input id="ccorreo" name="correo" type="email" required maxlength="200" autocomplete="email">
   <label for="ctel">Teléfono (opcional)</label><input id="ctel" name="telefono" type="tel" maxlength="30" autocomplete="tel">
   <div class="par"><div><label for="cfecha">Fecha del evento (opcional)</label><input id="cfecha" name="fecha" type="date"></div><div><label for="cciudad">Ciudad (opcional)</label><input id="cciudad" name="ciudad" maxlength="100"></div></div>
   <label for="ctexto">Mensaje</label><textarea id="ctexto" name="texto" rows="5" required minlength="10" maxlength="3000"></textarea>
   <input class="web" name="web" tabindex="-1" autocomplete="off" aria-hidden="true">
   <p class="nota">Tus datos se usan solo para responderte. <a href="legal.php#aviso" target="_blank">Aviso de privacidad</a></p>
   <button class="btn">Enviar mensaje</button><p id="cestado" role="status"></p>
  </form></div></section>
<?php endif ?>
<?php if ($registro): ?>
 <section class="band fans" id="fans"><div class="in duo">
  <div><h2>Sé el primero en escuchar</h2><p class="lead">Deja tu correo y te avisamos cuando Pedrixx publique música nueva.</p></div>
  <form id="fform" action="fans.php" method="post" novalidate>
   <label for="fnombre">Tu nombre (opcional)</label><input id="fnombre" name="nombre" maxlength="60" autocomplete="given-name">
   <label for="fcorreo">Tu correo</label><input id="fcorreo" name="correo" type="email" required maxlength="200" autocomplete="email" aria-describedby="festado">
   <input class="web" name="web" tabindex="-1" autocomplete="off" aria-hidden="true">
   <label class="op"><input type="checkbox" name="acepto" value="1"><span>Acepto recibir correos sobre su música nueva. Mi correo se usa solo para eso y puedo salirme cuando quiera. <a href="legal.php#aviso" target="_blank">Aviso de privacidad</a></span></label>
   <button class="btn">Registrarme</button><p id="festado" role="status"></p>
  </form></div></section>
<?php endif ?>
</main>
<footer class="band"><div class="in">
 <h2>Pedrixx</h2>
 <?php if ($redes): ?><div class="redes" id="redes"><?php foreach ($redes as $g => $rs): ?>

  <div><h3><?= $g ?></h3><div class="acts"><?php foreach ($rs as $n => $u): ?><a class="btn line" href="<?= e($u) ?>" target="_blank" rel="noopener"><?= $n ?></a><?php endforeach ?></div></div><?php endforeach ?>

 </div><?php endif; if ($wa || $correo): ?>

 <div class="acts"><?php if ($wa): ?><a class="btn" href="https://wa.me/<?= e($wa) ?>">WhatsApp</a><?php endif; if ($correo): ?><a class="btn" href="mailto:<?= e($correo) ?>">Escríbeme</a><?php endif ?></div><?php endif ?>

 <div class="legal"><p><b>Copyright © <?= date('Y') ?> Pedrixx. Todos los derechos reservados.</b></p>
 <p>Las canciones de esta plataforma están protegidas por derechos de autor y pertenecen a Pedrixx, igual que sus letras, portadas e imágenes. En las colaboraciones, también pertenecen a sus demás titulares. Queda prohibido copiarlas, descargarlas, distribuirlas o usarlas sin autorización por escrito.</p>
 <p>Solo pedimos datos simples y son opcionales. No copiamos ni guardamos información de tu dispositivo.</p>
 <nav class="avisos" aria-label="Avisos legales"><a href="legal.php#terminos">Términos y condiciones</a><a href="legal.php#aviso">Aviso de privacidad</a><a href="legal.php#politica">Política de privacidad</a></nav>
 <p><a class="dedi" href="dedicatoria/">Dedicatoria de su amigo Basilio</a></p></div>
</div></footer>
<div class="pl" id="pl" role="region" aria-label="Reproductor" hidden>
 <button type="button" class="abre" id="abre"><img id="mi" alt="" width="52" height="52"><span><b id="mt"></b><small id="ml"></small></span></button>
 <button type="button" class="ico solo-ancho" id="m1" aria-label="Canción anterior"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h3v16H5zM20 4v16L9 12z"/></svg></button><button type="button" class="ico" id="mp" aria-label="Reproducir"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3v18l15-9z"/></svg></button><button type="button" class="ico" id="m2" aria-label="Canción siguiente"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 4h3v16h-3zM4 4v16l11-8z"/></svg></button>
 <i id="mb"></i>
</div>
<dialog class="cab" id="cab" aria-labelledby="ct">
 <button type="button" class="ico cx" id="cx" aria-label="Volver al sitio"><svg viewBox="0 0 24 24" aria-hidden="true" class="tr"><path d="M4 8l8 8 8-8"/></svg></button>
 <button type="button" class="ico ce" id="ce" aria-label="Modo escenario" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true" class="tr"><path d="M4 9V4h5M15 4h5v5M20 15v5h-5M9 20H4v-5"/></svg></button>
 <div class="ctapa" id="ctapa"><img id="ci" alt="" width="480" height="480" draggable="false"></div>
 <div class="cinfo"><h2 id="ct" tabindex="-1"></h2><div class="acc"><p id="cd"></p><button type="button" class="ico" id="cf" aria-label="Agregar a favoritas" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true" class="tr"><path d="M12 20.5C5 15.6 3 12.4 3 9a4.6 4.6 0 0 1 9-1.6A4.6 4.6 0 0 1 21 9c0 3.400-2 6.600-9 11.500z"/></svg></button><button type="button" class="ico" id="cs" aria-label="Compartir canción"><svg viewBox="0 0 24 24" aria-hidden="true" class="tr"><path d="M12 15V3M7.500 7.500L12 3l4.500 4.500M5 12v8h14v-8"/></svg></button></div></div>
 <div class="ctl"><button type="button" class="ico" id="ca" aria-label="Orden al azar" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true" class="tr"><path d="M3 6h4l10 12h4M3 18h4l3-3.6M14 9.6L17 6h4M18 3l3 3-3 3M18 15l3 3-3 3"/></svg></button><button type="button" class="ico" id="c1" aria-label="Canción anterior"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h3v16H5zM20 4v16L9 12z"/></svg></button><button type="button" class="ico gordo" id="cp" aria-label="Reproducir"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3v18l15-9z"/></svg></button><button type="button" class="ico" id="c2" aria-label="Canción siguiente"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 4h3v16h-3zM4 4v16l11-8z"/></svg></button><button type="button" class="ico" id="cr" aria-label="Repetir esta canción" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true" class="tr"><path d="M4 12V9a3 3 0 0 1 3-3h13M17 3l3 3-3 3M20 12v3a3 3 0 0 1-3 3H4M7 21l-3-3 3-3"/></svg></button>
  <label class="vol"><span>Volumen</span><input id="cv" type="range" min="0" max="1" step=".01" value="1"></label></div>
 <div class="hilo" id="hilo" role="slider" tabindex="0" aria-label="Posición de la canción" aria-orientation="vertical" aria-valuemin="0"><canvas id="ch"></canvas><b id="hora"></b></div>
 <div class="cder">
  <div class="vistas"><button type="button" id="vl" aria-pressed="false">Letra</button><button type="button" id="vc" aria-pressed="false">Canciones</button><button type="button" id="vs" aria-pressed="false">Sonido</button></div>
  <div class="letra" id="letra"></div>
  <div class="cola" id="cola"><div class="chips" id="filtro"><button type="button" data-v="" aria-pressed="true">Todas</button><button type="button" data-v="1" aria-pressed="false">Mis favoritas</button></div><p class="nada" id="sinfav" hidden>Toca el corazón de una canción para guardarla aquí.</p><ol id="clista"></ol></div>
  <div class="sonido" id="sonido">
   <h3>Ecualizador</h3>
   <div class="chips" id="ajustes"></div>
   <div class="eq" id="eq"><canvas id="eqc" aria-hidden="true"></canvas></div>
   <h3>Ambiente</h3>
   <div class="chips" id="ambientes"></div>
   <h3>Apagar la música</h3>
   <div class="chips" id="apagar"></div>
   <p id="aviso" role="status"></p>
  </div>
 </div>
</dialog>
<?php if ($hoy): ?><dialog class="vh" id="vh" aria-label="Historias de Pedrixx">
 <div class="vmarco" id="vmarco"><div class="vmedio" id="vmedio"></div><p id="vtexto"></p>
  <button type="button" class="vz" id="vant" aria-label="Historia anterior"></button><button type="button" class="vz der" id="vsig" aria-label="Historia siguiente"></button>
  <div class="varriba"><div class="vrayos" id="vrayos" aria-hidden="true"></div><div class="vfila"><b>Pedrixx</b><span id="vhace"></span>
   <button type="button" class="ico" id="vpausa" aria-label="Pausar"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h5v18H5zM14 3h5v18h-5z"/></svg></button><button type="button" class="ico" id="vmudo" aria-label="Quitar sonido" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true" class="tr"><path d="M4 9v6h4l5 4V5L8 9z"/><path class="onda" d="M16.500 9a4 4 0 0 1 0 6M19 6.500a8 8 0 0 1 0 11"/></svg></button><button type="button" class="ico" id="vcerrar" aria-label="Cerrar"><svg viewBox="0 0 24 24" aria-hidden="true" class="tr"><path d="M5 5l14 14M19 5L5 19"/></svg></button></div></div>
  <button type="button" class="vcan" id="vcan" hidden><img alt="" width="44" height="44"><span><b></b><small>Escuchar completa</small></span></button>
<?php if (ajuste('sin_respuestas') === ''): ?>  <form class="vresp" id="vresp" autocomplete="on"><p id="vestado" role="status"></p>
   <div class="vquien"><input name="nombre" maxlength="60" autocomplete="name" placeholder="Tu nombre (opcional)" aria-label="Tu nombre (opcional)"><input name="contacto" maxlength="120" inputmode="email" autocapitalize="none" spellcheck="false" placeholder="Tu correo, para avisarte si te responde" aria-label="Tu correo, para avisarte si te responde (opcional)"></div>
   <input class="trampa" name="web" tabindex="-1" autocomplete="off" aria-hidden="true">
   <div class="vlinea"><input name="texto" maxlength="500" autocomplete="off" enterkeyhint="send" placeholder="Escríbele a Pedrixx" aria-label="Escríbele a Pedrixx"><button aria-label="Enviar mensaje"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13 1L4 14h6l-2 9 11-14h-7z"/></svg></button></div></form>
<?php endif ?> </div>
</dialog><?php endif ?>

<?php if (array_filter($videos, fn($v) => $v['archivo'] !== '')): ?><dialog class="cine" id="cine" aria-label="Video"><div><b></b><button type="button" class="btn line">Cerrar</button></div><video controls playsinline></video></dialog>
<?php endif ?><script src="inicio.js?v=<?= filemtime(__DIR__ . '/inicio.js') ?>"></script>
<script src="fiesta.js?v=<?= filemtime(__DIR__ . '/fiesta.js') ?>"></script>
<script src="reproductor.js?v=<?= filemtime(__DIR__ . '/reproductor.js') ?>"></script>
<button type="button" class="chaviso" id="chaviso" hidden></button>
<dialog class="charla" id="charla" aria-labelledby="chtit"><div class="chcaja"><header><h2 id="chtit">Tus mensajes</h2><button type="button" class="ico" id="chcerrar" aria-label="Cerrar"><svg viewBox="0 0 24 24" aria-hidden="true" class="tr"><path d="M5 5l14 14M19 5L5 19"/></svg></button></header>
 <ol id="chlista" tabindex="0" aria-label="Conversación con Pedrixx" aria-live="polite"></ol><p id="chestado" role="status"></p>
 <form id="chform"><input name="contacto" type="email" maxlength="120" autocomplete="email" placeholder="Tu correo, para avisarte si te responde" aria-label="Tu correo, para avisarte si te responde (opcional)" hidden disabled><div class="vlinea"><input name="texto" maxlength="500" autocomplete="off" enterkeyhint="send" placeholder="Escríbele a Pedrixx" aria-label="Escríbele a Pedrixx"><button aria-label="Enviar mensaje"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13 1L4 14h6l-2 9 11-14h-7z"/></svg></button></div></form>
 <button type="button" id="chborrar">Borrar conversación</button></div></dialog>
<script src="charla.js?v=<?= filemtime(__DIR__ . '/charla.js') ?>"></script>
<script src="historias.js?v=<?= filemtime(__DIR__ . '/historias.js') ?>"></script>
<script src="escena.js?v=<?= filemtime(__DIR__ . '/escena.js') ?>"></script>
</body>
</html>
