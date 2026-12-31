<?php
declare(strict_types=1);
require __DIR__ . '/../inc/base.php';
require __DIR__ . '/acciones.php';
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; img-src 'self' blob:; media-src 'self' blob:; style-src 'self' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
iniciar_sesion();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ajax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
    try {
        if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) throw new Aviso('El archivo pesa más de lo que permite el servidor (' . ini_get('post_max_size') . ').');
        if (!hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) throw new Aviso('La página caducó. Recárgala e inténtalo otra vez.');
        [$ok, $ir] = ejecutar((string) ($_POST['accion'] ?? ''));
        if ($ok && !isset($_POST['lote'])) $_SESSION['ok'] = $ok;
        if ($ajax) { header('Content-Type: application/json'); echo json_encode(['ir' => $ir]); exit; }
        header('Location: ./' . $ir, true, 303); exit;
    } catch (Aviso $x) {
        if ($ajax) { http_response_code(422); header('Content-Type: application/json'); echo json_encode(['error' => $x->getMessage()]); exit; }
        $error = $x->getMessage();
    }
}
$ok = $_SESSION['ok'] ?? ''; unset($_SESSION['ok']);
$clave = ajuste('clave'); $dentro = es_admin();
$p = $dentro ? (string) ($_GET['p'] ?? 'canciones') : ($clave === '' ? 'instalar' : 'entrar');
if ($p === 'instalar' && !is_file($f = datos() . '/codigo-instalacion.txt')) {
    file_put_contents($f, strtoupper(implode('-', str_split(bin2hex(random_bytes(8)), 4))) . "\n");
}
function csrf(): string { return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">'; }
function boton(string $accion, int $id, string $txt, string $extra = '', string $clase = 'mini'): string {
    return '<form method="post" action="./">' . csrf() . '<input type="hidden" name="accion" value="' . $accion . '"><input type="hidden" name="id" value="' . $id . '">' . $extra . '<button class="' . $clase . '">' . $txt . '</button></form>';
}
function flechas(string $accion, int $id, string $t): string {
    return boton($accion, $id, '<span aria-hidden="true">↑</span>', '<input type="hidden" name="dir" value="sube">', 'mini" aria-label="Subir ' . e($t))
         . boton($accion, $id, '<span aria-hidden="true">↓</span>', '<input type="hidden" name="dir" value="baja">', 'mini" aria-label="Bajar ' . e($t));
}
function campo(string $n, string $et, string $v = '', string $at = ''): string {
    return "<label for=\"$n\">$et</label><input id=\"$n\" name=\"$n\" value=\"" . e($v) . "\" $at>";
}
function vista(string $f): string { return $f ? '<img class="vista" alt="Imagen actual" src="../' . e(imagen($f)) . '">' : ''; }
?><!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex"><title>Panel de Pedrixx</title>
<link rel="icon" href="../favicon.svg" type="image/svg+xml">
<link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;700&family=Permanent+Marker&display=swap" rel="stylesheet">
<link rel="stylesheet" href="panel.css?v=<?= filemtime(__DIR__ . '/panel.css') ?>"></head><body>
<header><b class="logo">Pedrixx</b><?php if ($dentro): ?>
<nav aria-label="Panel"><?php foreach (['canciones' => 'Canciones', 'discos' => 'Discos', 'perfil' => 'Mis datos', 'clave' => 'Contraseña'] as $k => $t): ?><a href="?p=<?= $k ?>"<?= str_starts_with($k, rtrim($p, 's')) ? ' aria-current="page"' : '' ?>><?= $t ?></a><?php endforeach ?></nav>
<div class="fila"><a href="../" target="_blank" rel="noopener">Ver sitio</a><?= boton('salir', 0, 'Salir') ?></div><?php endif ?></header>
<main>
<p class="aviso mal" id="error" role="alert"<?= isset($error) ? '' : ' hidden' ?>><?= e($error ?? '') ?></p>
<?php if ($ok): ?><p class="aviso" role="status"><?= e($ok) ?></p><?php endif;

if ($p === 'instalar'): ?>
<h1>Crea tu contraseña</h1>
<p>Para comprobar que el sitio es tuyo, abre <b>codigo-instalacion.txt</b> en la carpeta <b><?= e(basename(datos())) ?></b> de tu hosting y copia el código.</p>
<form method="post" action="./" class="ficha"><?= csrf() ?><input type="hidden" name="accion" value="instalar">
<?= campo('codigo', 'Código de instalación', '', 'required autocomplete="off"') ?>
<label for="clave">Contraseña nueva</label><input id="clave" name="clave" type="password" minlength="10" maxlength="72" required autocomplete="new-password"><small>Al menos 10 caracteres.</small>
<label for="clave2">Repite la contraseña</label><input id="clave2" name="clave2" type="password" required autocomplete="new-password">
<button>Crear y entrar</button></form>

<?php elseif ($p === 'entrar'): ?>
<h1>Entra a tu panel</h1>
<form method="post" action="./" class="ficha"><?= csrf() ?><input type="hidden" name="accion" value="entrar">
<label for="clave">Contraseña</label><input id="clave" name="clave" type="password" required autocomplete="current-password" autofocus>
<button>Entrar</button></form>

<?php elseif ($p === 'cancion'):
$c = fila('SELECT * FROM canciones WHERE id=?', [(int) ($_GET['id'] ?? 0)]) ?? ['id' => 0, 'titulo' => '', 'disco_id' => (int) ($_GET['disco'] ?? 0), 'audio' => '', 'modo' => 'adelanto', 'portada' => '', 'visible' => 1]; ?>
<h1><?= $c['id'] ? 'Editar canción' : 'Subir canción' ?></h1>
<?php if ($c['id']): ?><p><a class="btn" href="?p=letra&amp;id=<?= (int) $c['id'] ?>"><?= $c['letra'] ? 'Editar la letra' : 'Agregar la letra' ?></a></p><?php endif ?>
<form method="post" action="./" enctype="multipart/form-data" class="ficha" data-subida><?= csrf() ?><input type="hidden" name="accion" value="cancion"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><input type="hidden" name="segundos" id="segundos" value="0">
<label for="audio">Archivo MP3<?= $c['audio'] ? ' (elige otro para cambiarlo)' : '' ?></label>
<?php if ($c['audio']): ?><audio controls preload="none" src="../audio.php?id=<?= (int) $c['id'] ?>"></audio><?php endif ?>
<input id="audio" name="audio" type="file" accept=".mp3,audio/mpeg"><small>Máximo <?= e(ini_get('upload_max_filesize')) ?>B.</small>
<?= campo('titulo', 'Título', $c['titulo'], 'required maxlength="200"') ?>
<label for="disco">Disco</label><select id="disco" name="disco"><option value="0">Sin disco (sale en Exclusivas)</option><?php foreach (filas('SELECT id,titulo,tipo FROM discos ORDER BY orden') as $d): ?><option value="<?= $d['id'] ?>"<?= $d['id'] == $c['disco_id'] ? ' selected' : '' ?>><?= e($d['titulo'] . ' (' . $d['tipo'] . ')') ?></option><?php endforeach ?></select>
<fieldset><legend>¿Qué escucha la gente?</legend>
<label class="op"><input type="radio" name="modo" value="adelanto"<?= $c['modo'] !== 'completa' ? ' checked' : '' ?>> Solo un adelanto de <?= SEG_ADELANTO ?> segundos</label>
<label class="op"><input type="radio" name="modo" value="completa"<?= $c['modo'] === 'completa' ? ' checked' : '' ?>> La canción completa</label></fieldset>
<label for="portada">Portada propia (opcional)</label><?= vista($c['portada']) ?><input id="portada" name="portada" type="file" accept="image/jpeg,image/png,image/webp">
<label class="op"><input type="checkbox" name="visible"<?= $c['visible'] ? ' checked' : '' ?>> Mostrar en el sitio</label>
<progress max="100" value="0" hidden aria-label="Subida"></progress>
<div class="fila"><button>Guardar canción</button><a href="?">Cancelar</a></div></form>
<?= $c['id'] ? boton('borrar_cancion', (int) $c['id'], 'Borrar canción', '', 'mini peligro') : '' ?>

<?php elseif ($p === 'letra' && ($c = fila('SELECT * FROM canciones WHERE id=?', [(int) ($_GET['id'] ?? 0)]))): ?>
<h1>Letra de <?= e($c['titulo']) ?></h1>
<div class="ficha" id="editor" data-lineas="<?= e(json_encode($c['letra'] === '' ? [] : lineas_letra($c['letra']), JSON_UNESCAPED_UNICODE)) ?>">
<label for="ltexto">1. Escribe o corrige la letra</label><small>Una línea por renglón. Deja un renglón vacío entre estrofas.</small>
<textarea id="ltexto" rows="14" spellcheck="true"></textarea>
<?php if ($c['audio']): ?><h2>2. Marca cuándo empieza cada línea</h2>
<p>Reproduce la canción y pulsa <b>Marcar</b> justo cuando empiece la línea resaltada. Si te equivocas, toca una línea para repetir desde ahí.</p>
<audio id="laudio" controls preload="metadata" src="../audio.php?id=<?= (int) $c['id'] ?>&amp;completa"></audio>
<div class="marcar"><button type="button" id="lmarcar">Marcar</button><button type="button" class="mini" id="llento" aria-pressed="false">Más lento</button><span id="lestado" role="status"></span></div>
<ol class="lineas" id="llista"></ol><?php else: ?><p>Sube el MP3 de esta canción para marcar cuándo empieza cada línea.</p><?php endif ?></div>
<form method="post" action="./" class="ficha guardar" data-subida><?= csrf() ?><input type="hidden" name="accion" value="letra"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><input type="hidden" name="letra" id="lguardar">
<progress max="100" value="0" hidden aria-label="Guardado"></progress>
<div class="fila"><button>Guardar letra</button><a href="?">Volver a canciones</a></div></form>
<?php

elseif ($p === 'discos'): ?>
<div class="titulo"><h1>Discos</h1><a class="btn" href="?p=disco">Agregar disco</a></div><ul class="lista">
<?php foreach (filas('SELECT * FROM discos ORDER BY orden,id') as $d): ?><li id="d<?= $d['id'] ?>"><?= $d['portada'] ? '<img alt="" src="../' . e(imagen($d['portada'])) . '">' : '<i></i>' ?>
<a href="?p=disco&amp;id=<?= $d['id'] ?>"><b><?= e($d['titulo']) ?></b><small><?= e(trim($d['tipo'] . ' ' . $d['anio'])) ?><?= ajuste('destacado') === (string) $d['id'] ? ' · En la portada' : '' ?><?= $d['visible'] ? '' : ' · Oculto' ?></small></a>
<span class="fila"><?= flechas('mover_disco', $d['id'], $d['titulo']) ?></span></li><?php endforeach ?></ul>

<?php elseif ($p === 'disco'):
$d = fila('SELECT * FROM discos WHERE id=?', [(int) ($_GET['id'] ?? 0)]) ?? ['id' => 0, 'titulo' => '', 'tipo' => 'Sencillo', 'anio' => date('Y'), 'portada' => '', 'apple' => '', 'deezer' => '', 'spotify' => '', 'visible' => 1]; ?>
<h1><?= $d['id'] ? 'Editar disco' : 'Agregar disco' ?></h1>
<form method="post" action="./" enctype="multipart/form-data" class="ficha" data-subida><?= csrf() ?><input type="hidden" name="accion" value="disco"><input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
<?= campo('titulo', 'Título', $d['titulo'], 'required maxlength="200"') ?>
<label for="tipo">Tipo</label><select id="tipo" name="tipo"><?php foreach (['Álbum', 'EP', 'Sencillo', 'Otro'] as $t): ?><option<?= $t === $d['tipo'] ? ' selected' : '' ?>><?= $t ?></option><?php endforeach ?></select>
<?= campo('anio', 'Año', $d['anio'], 'inputmode="numeric" maxlength="4"') ?>
<label for="portada">Portada</label><?= vista($d['portada']) ?><input id="portada" name="portada" type="file" accept="image/jpeg,image/png,image/webp">
<label class="op"><input type="checkbox" name="destacado"<?= $d['id'] && ajuste('destacado') === (string) $d['id'] ? ' checked' : '' ?>> Ponerlo en la portada del sitio</label>
<label class="op"><input type="checkbox" name="visible"<?= $d['visible'] ? ' checked' : '' ?>> Mostrar en el sitio</label>
<progress max="100" value="0" hidden aria-label="Subida"></progress>
<div class="fila"><button>Guardar disco</button><a href="?p=discos">Cancelar</a></div></form>
<?php echo $d['id'] ? boton('borrar_disco', (int) $d['id'], 'Borrar disco', '', 'mini peligro') : '';

elseif ($p === 'perfil'): ?>
<h1>Mis datos</h1>
<form method="post" action="./" enctype="multipart/form-data" class="ficha" data-subida><?= csrf() ?><input type="hidden" name="accion" value="perfil">
<label for="intro">Texto de la portada</label><textarea id="intro" name="intro" rows="3" maxlength="400"><?= e(ajuste('intro')) ?></textarea>
<label for="foto">Tu foto</label><?= vista(ajuste('foto')) ?><input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp">
<?php if (ajuste('foto')): ?><label class="op"><input type="checkbox" name="quitar_foto"> Quitar la foto</label><?php endif ?>
<label for="bio">Tu historia</label><textarea id="bio" name="bio" rows="8" maxlength="4000"><?= e(ajuste('bio')) ?></textarea>
<label for="frase">Tu frase</label><textarea id="frase" name="frase" rows="2" maxlength="300"><?= e(ajuste('frase')) ?></textarea>
<?php foreach (REDES as $k => $t) echo campo($k, 'Enlace de ' . $t, ajuste($k), 'inputmode="url"') ?>
<?= campo('correo', 'Correo de contacto (será público)', ajuste('correo'), 'type="email"') . campo('whatsapp', 'WhatsApp con código de país (será público)', ajuste('whatsapp'), 'inputmode="tel"') ?>
<progress max="100" value="0" hidden aria-label="Subida"></progress><button>Guardar mis datos</button></form>

<?php elseif ($p === 'varias'):
$lista = array_map(fn($d) => $d + ['canciones' => filas('SELECT id,titulo,visible,audio<>\'\' AS lista FROM canciones WHERE disco_id=? ORDER BY orden,id', [$d['id']])], filas('SELECT id,titulo FROM discos ORDER BY orden,id'));
$tope = (int) ini_get('upload_max_filesize'); ?>
<h1>Subir un disco completo</h1>
<p>Elige el disco y selecciona todos sus MP3 juntos. El panel reconoce cada canción por el nombre del archivo.</p>
<form class="ficha" id="varias" data-discos="<?= e(json_encode($lista)) ?>" data-tope="<?= $tope ?>"><?= csrf() ?>
<label for="vdisco">Disco</label><select id="vdisco"><?php foreach ($lista as $d): ?><option value="<?= $d['id'] ?>"<?= ajuste('destacado') === (string) $d['id'] ? ' selected' : '' ?>><?= e($d['titulo']) ?></option><?php endforeach ?></select>
<label for="varchivos">Archivos MP3</label><input id="varchivos" type="file" multiple accept=".mp3,audio/mpeg"><small>Máximo <?= $tope ?> MB por canción.</small>
<ul class="lista" id="vlista"></ul>
<fieldset><legend>¿Qué escucha la gente?</legend>
<label class="op"><input type="radio" name="modo" value="adelanto" checked> Solo un adelanto de <?= SEG_ADELANTO ?> segundos</label>
<label class="op"><input type="radio" name="modo" value="completa"> La canción completa</label></fieldset>
<p id="vestado" role="status"></p>
<div class="fila"><button disabled>Subir canciones</button><a href="?">Volver a canciones</a></div></form>

<?php elseif ($p === 'clave'): ?>
<h1>Cambiar contraseña</h1>
<form method="post" action="./?p=clave" class="ficha"><?= csrf() ?><input type="hidden" name="accion" value="clave">
<label for="actual">Contraseña actual</label><input id="actual" name="actual" type="password" required autocomplete="current-password">
<label for="clave">Contraseña nueva</label><input id="clave" name="clave" type="password" minlength="10" maxlength="72" required autocomplete="new-password">
<label for="clave2">Repite la nueva</label><input id="clave2" name="clave2" type="password" required autocomplete="new-password">
<button>Cambiar contraseña</button></form>

<?php else: ?>
<div class="titulo"><h1>Canciones</h1><div class="fila"><a href="?p=varias">Subir un disco completo</a><a class="btn" href="?p=cancion">Subir canción</a></div></div>
<?php foreach ([...filas('SELECT id,titulo FROM discos ORDER BY orden,id'), ['id' => null, 'titulo' => 'Sin disco']] as $d):
$cs = filas('SELECT * FROM canciones WHERE disco_id IS ? ORDER BY orden,id', [$d['id']]); if (!$cs) continue; ?>
<h2><?= e($d['titulo']) ?></h2><ul class="lista">
<?php foreach ($cs as $c): ?><li id="c<?= $c['id'] ?>"><a href="?p=cancion&amp;id=<?= $c['id'] ?>"><b><?= e($c['titulo']) ?></b><small><?= $c['audio'] ? ($c['modo'] === 'completa' ? 'Canción completa' : 'Adelanto') : 'Sin audio' ?> · <?= $c['letra'] ? 'Con letra' : 'Sin letra' ?><?= $c['visible'] ? '' : ' · Oculta' ?></small></a>
<span class="fila"><?= flechas('mover_cancion', $c['id'], $c['titulo']) ?></span></li><?php endforeach ?></ul>
<?php endforeach; endif ?>
</main><script src="panel.js?v=<?= filemtime(__DIR__ . '/panel.js') ?>"></script></body></html>
