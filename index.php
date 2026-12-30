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
$redes = array_filter(array_map(fn($k) => ajuste($k), array_combine(array_keys(REDES), array_keys(REDES))));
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
$conAudio = (bool) array_filter($pt, fn($c) => $c['audio'] !== '');
$embed = !$conAudio && $top && preg_match('~^https://music\.apple\.com/([\w/%.-]+)~', $top['apple'], $m) ? "https://embed.music.apple.com/$m[1]?theme=dark" : '';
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
<header class="hero">
 <svg class="storm" viewBox="0 0 1200 760" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
  <g fill="none" stroke="#2b0605" stroke-linecap="round" opacity=".5">
   <path stroke-width="70" d="M1300 60C1010-40 640 60 590 330s240 420 480 330 250-370 50-420-330 130-230 230"/>
   <path stroke-width="34" d="M1330 200C1120 20 760 90 700 340s170 330 350 260"/>
   <path stroke-width="46" d="M-60 640c190-110 340-20 520 40s420 130 800 40"/>
  </g>
  <path d="M548-20 470 120l44 8-86 128 40 10-104 190 62-164-46-8 76-134-44-10 82-160z" fill="#ff9a70" opacity=".5"/>
 </svg>
 <div class="in">
  <nav aria-label="Principal"><a class="logo" href="#inicio">Pedrixx</a><div><?php if ($top): ?><a href="#escuchar">Escuchar</a><?php endif ?><a href="#musica">Música</a><?php if ($bio || $foto): ?><a href="#historia">Historia</a><?php endif ?></div></nav>
  <div class="first" id="inicio">
   <div>
    <h1>Pedrixx</h1>
    <?php if (ajuste('intro')): ?><p><?= nl2br(e(ajuste('intro'))) ?></p><?php endif ?>
    <div class="acts"><?php if ($top): ?><a class="btn" href="#escuchar">Escuchar ahora</a><?php endif ?><a class="btn line" href="#musica">Ver toda la música</a></div>
   </div>
   <?php if ($top && $top['portada']): ?><img src="<?= e(imagen($top['portada'])) ?>" width="560" height="560" alt="Portada de <?= e($top['titulo']) ?>"><?php endif ?>
  </div>
 </div>
</header>
<main>
<?php if ($top): ?>
 <section class="band listen" id="escuchar"><div class="in duo">
  <div><h2><?= e($top['titulo']) ?></h2>
   <?php if ($embed): ?><iframe title="Reproductor de <?= e($top['titulo']) ?> en Apple Music" loading="lazy" allow="autoplay *; encrypted-media *" src="<?= e($embed) ?>"></iframe><?php elseif ($top['portada']): ?><img class="tapa" src="<?= e(imagen($top['portada'])) ?>" width="560" height="560" loading="lazy" alt=""><?php endif ?>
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
<section class="band dedi" id="dedicatoria"><div class="in duo">
  <img src="img/dedicatoria.jpg" loading="lazy" alt="Pastel de cumpleaños negro y rojo entre rayos">
  <div><h2>Una dedicatoria para Pedrixx</h2>
   <blockquote>“Sigue creando. Sigue siendo tú. Todavía hay mucho por descubrir.”</blockquote>
   <p>De su amigo Basilio, por su cumpleaños.</p>
   <div class="acts"><a class="btn" href="https://felicidades-bro.ibasilio.com/">Leer la dedicatoria</a></div></div>
 </div></section>
</main>
<footer class="band"><div class="in">
 <div><h2>Pedrixx</h2></div>
 <div class="acts"><?php foreach ($redes as $k => $u): ?><a class="btn line" href="<?= e($u) ?>"><?= REDES[$k] ?></a><?php endforeach; if ($wa): ?><a class="btn" href="https://wa.me/<?= e($wa) ?>">WhatsApp</a><?php endif; if ($correo): ?><a class="btn" href="mailto:<?= e($correo) ?>">Escríbeme</a><?php endif ?></div>
 <div class="legal"><p><b>© <?= date('Y') ?> Pedrixx. Todos los derechos reservados.</b></p>
 <p>La música, las letras, las portadas y las imágenes de este sitio están protegidas por derechos de autor y pertenecen a su autor o a sus respectivos titulares. Queda prohibido copiarlas, descargarlas, distribuirlas o usarlas sin autorización por escrito.</p></div>
</div></footer>
<div class="pl" id="pl" role="region" aria-label="Reproductor" hidden><button type="button" id="pp">Pausar</button><b id="pt"></b><span id="ps"></span><input id="pr" type="range" min="0" max="100" step="1" value="0" aria-label="Posición"></div>
<script src="reproductor.js?v=<?= filemtime(__DIR__ . '/reproductor.js') ?>"></script>
</body>
</html>
