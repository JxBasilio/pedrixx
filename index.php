<?php
declare(strict_types=1);
require __DIR__ . '/inc/base.php';
header('Cache-Control: no-cache');
$discos = filas('SELECT * FROM discos WHERE visible=1 ORDER BY orden,id');
$porDisco = []; $sueltas = [];
foreach (filas('SELECT * FROM canciones WHERE visible=1 ORDER BY orden,id') as $c) {
    if ($c['disco_id'] === null) { if ($c['audio']) $sueltas[] = $c; } else $porDisco[$c['disco_id']][] = $c;
}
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

function plataformas(array $d): string {
    $h = '';
    foreach (['spotify', 'apple', 'deezer'] as $k) if ($d[$k]) $h .= '<a class="btn' . ($h ? ' line' : '') . '" href="' . e($d[$k]) . '">' . REDES[$k] . '</a>';
    return $h ? "<div class=\"acts\">$h</div>" : '';
}
function pistas(array $cs, string $img = ''): string {
    $h = '';
    foreach ($cs as $c) {
        $ad = $c['modo'] === 'adelanto';
        $t = e($c['titulo']);
        if ($c['audio']) $t = '<div><button class="play" type="button" data-src="audio.php?id=' . $c['id'] . '" data-t="' . $t . '" data-s="' . ($ad && $c['segundos'] ? min(SEG_ADELANTO, $c['segundos']) : ($ad ? SEG_ADELANTO : $c['segundos'])) . '" data-img="' . e(imagen($c['portada'] ?: $img)) . '">' . $t . '</button>' . ($ad ? ' <small>Adelanto</small>' : '') . '</div>';
        else $t = "<div>$t</div>";
        $h .= "<li>$t<span>" . tiempo((int) $c['segundos']) . '</span></li>';
    }
    return $h ? "<ol class=\"songs\">$h</ol>" : '';
}
$pt = $top ? ($porDisco[$top['id']] ?? []) : [];
$desc = ajuste('intro') ?: 'Sitio de Pedrixx. Escucha su música.';
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Pedrixx | Música</title>
<meta name="description" content="<?= e($desc) ?>">
<meta name="theme-color" content="#6d0f0b">
<meta property="og:type" content="website">
<meta property="og:title" content="Pedrixx">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:url" content="<?= SITIO ?>">
<?php if ($top && $top['portada']): ?><meta property="og:image" content="<?= e(SITIO . imagen($top['portada'])) ?>">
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
   if (sonido) document.querySelector('.play')?.click(); // si ya hay canciones, suena la primera
   setTimeout(() => { r.classList.remove('entrada', 'entrando'); b.hidden = true; const h = document.querySelector('.hero h1'); h.tabIndex = -1; h.focus({preventScroll: true}); }, matchMedia('(prefers-reduced-motion:reduce)').matches ? 0 : 1000);
  };
  boton.onclick = () => entrar(true); callado.onclick = () => entrar(false);
  addEventListener('keydown', e => { if (e.key === 'Escape' && !b.hidden) entrar(false); });
 }
 }
 </script>
 <div class="in">
  <nav aria-label="Principal"><a class="logo" href="#inicio">Pedrixx</a><div><?php if ($top): ?><a href="#escuchar">Escuchar</a><?php endif ?><a href="#musica">Música</a><?php if ($bio || $foto): ?><a href="#historia">Historia</a><?php endif; if ($redes): ?><a href="#redes">Redes</a><?php endif ?></div></nav>
  <div class="first" id="inicio">
   <h1>Pedrixx</h1>
   <div class="pie">
    <?php if (ajuste('intro')): ?><p><?= nl2br(e(ajuste('intro'))) ?></p><?php endif ?>

    <div class="acts"><?php if ($top): ?><a class="btn" href="#escuchar">Escuchar ahora</a><?php endif ?><a class="btn line" href="#musica">Ver toda la música</a></div>
   </div>
   <p class="toca">Toca la tormenta para soltar un rayo</p>
  </div>
 </div>
</header>
<main>
<?php if ($top): ?>
 <section class="band listen" id="escuchar"><div class="in duo">
  <div><h2><?= e($top['titulo']) ?></h2>
   <?php if ($top['portada']): ?><img class="tapa" src="<?= e(imagen($top['portada'])) ?>" width="560" height="560" loading="lazy" alt=""><?php endif ?>
   <?= plataformas($top) ?></div>
  <?= pistas($pt, $top['portada']) ?>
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
  <div><h2><?= e($d['titulo']) ?></h2><?= pistas($porDisco[$d['id']] ?? [], $d['portada']) ?><?= plataformas($d) ?></div>
 </div></section>
<?php endforeach; if ($tarjetas || $sencillos): ?>
 <section class="band more"><div class="in"><h2>Más música</h2>
  <?php if ($tarjetas): ?><div class="discs"><?php foreach ($tarjetas as $d): ?>
   <article><?php if ($d['portada']): ?><img src="<?= e(imagen($d['portada'])) ?>" width="480" height="480" loading="lazy" alt="Portada de <?= e($d['titulo']) ?>"><?php endif ?><h3><?= e($d['titulo']) ?></h3>
   <?php if ($i = implode(', ', array_filter([$d['tipo'] === 'Otro' ? '' : $d['tipo'], $d['anio']]))): ?><p><?= e($i) ?></p><?php endif ?>
   <?= pistas($porDisco[$d['id']] ?? [], $d['portada']) ?>
   <?php foreach (['spotify', 'apple', 'deezer'] as $k) if ($d[$k]) echo '<a href="' . e($d[$k]) . '">Escuchar en ' . REDES[$k] . '</a> ' ?></article>
  <?php endforeach ?></div><?php endif; if ($sencillos): ?>
  <ul class="singles"><?php foreach ($sencillos as $d): $u = $d['spotify'] ?: $d['apple'] ?: $d['deezer'] ?>
   <li><a<?= $u ? ' href="' . e($u) . '"' : '' ?>><b><?= e($d['titulo']) ?></b><span><?= e($d['anio']) ?></span></a></li><?php endforeach ?></ul><?php endif ?>
 </div></section>
<?php endif ?>
</div>
<?php if ($bio || $foto): ?>
 <section class="band bio" id="historia"><div class="in <?= $bio && $foto ? 'duo' : 'solo' ?>">
  <?php if ($foto): ?><img src="<?= e(imagen($foto)) ?>" width="480" height="480" loading="lazy" alt="Pedrixx"><?php endif ?>
  <div><h2>Historia</h2><p><?= e($bio) ?></p></div></div></section>
<?php endif ?>
</main>
<footer class="band"><div class="in">
 <h2>Pedrixx</h2>
 <?php if ($redes): ?><div class="redes" id="redes"><?php foreach ($redes as $g => $rs): ?>

  <div><h3><?= $g ?></h3><div class="acts"><?php foreach ($rs as $n => $u): ?><a class="btn line" href="<?= e($u) ?>" target="_blank" rel="noopener"><?= $n ?></a><?php endforeach ?></div></div><?php endforeach ?>

 </div><?php endif; if ($wa || $correo): ?>

 <div class="acts"><?php if ($wa): ?><a class="btn" href="https://wa.me/<?= e($wa) ?>">WhatsApp</a><?php endif; if ($correo): ?><a class="btn" href="mailto:<?= e($correo) ?>">Escríbeme</a><?php endif ?></div><?php endif ?>

 <div class="legal"><p><b>© <?= date('Y') ?> Pedrixx. Todos los derechos reservados.</b></p>
 <p>La música, las letras, las portadas y las imágenes de este sitio están protegidas por derechos de autor y pertenecen a su autor o a sus respectivos titulares. Queda prohibido copiarlas, descargarlas, distribuirlas o usarlas sin autorización por escrito.</p>
 <p><a class="dedi" href="dedicatoria/">Dedicatoria de su amigo Basilio</a></p></div>
</div></footer>
<div class="pl" id="pl" role="region" aria-label="Reproductor" hidden><button type="button" id="pp">Pausar</button><b id="pt"></b><span id="ps"></span><input id="pr" type="range" min="0" max="100" step="1" value="0" aria-label="Posición"></div>
<script src="inicio.js?v=<?= filemtime(__DIR__ . '/inicio.js') ?>"></script>
<script src="fiesta.js?v=<?= filemtime(__DIR__ . '/fiesta.js') ?>"></script>
<script src="reproductor.js?v=<?= filemtime(__DIR__ . '/reproductor.js') ?>"></script>
</body>
</html>
