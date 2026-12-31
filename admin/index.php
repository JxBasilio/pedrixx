<?php
declare(strict_types=1);
require __DIR__ . '/../inc/base.php';
require __DIR__ . '/../inc/correo.php';
require __DIR__ . '/../inc/codigos.php';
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
        if (($_POST['accion'] ?? '') === 'respaldo' && es_admin()) { require __DIR__ . '/../inc/respaldo.php'; enviar_respaldo(); }
        [$ok, $ir, $mas] = ejecutar((string) ($_POST['accion'] ?? '')) + [2 => []];
        if ($ok && !isset($_POST['lote'])) $_SESSION['ok'] = $ok;
        if ($ajax) { header('Content-Type: application/json'); echo json_encode(['ir' => $ir] + $mas); exit; }
        header('Location: ./' . $ir, true, 303); exit;
    } catch (Aviso $x) {
        if ($ajax) { http_response_code(422); header('Content-Type: application/json'); echo json_encode(['error' => $x->getMessage()]); exit; }
        $error = $x->getMessage();
    }
}
$ok = $_SESSION['ok'] ?? ''; unset($_SESSION['ok']);
$clave = ajuste('clave'); $dentro = es_admin(); $nuevos = $dentro ? (int) q('SELECT COUNT(*) FROM mensajes WHERE leido=0')->fetchColumn() : 0;
$p = $dentro ? (string) ($_GET['p'] ?? 'inicio') : ($clave === '' ? 'instalar' : (in_array($_GET['p'] ?? '', ['olvide', 'codigo'], true) ? $_GET['p'] : 'entrar'));
if (!$dentro && $p === 'codigo' && !codigo_pendiente('entrar')) $p = 'olvide';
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
<html lang="es"<?= $p === 'entrar' ? ' class="entrada"' : '' ?>><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex"><title>Panel de Pedrixx</title>
<link rel="icon" href="../favicon.svg" type="image/svg+xml">
<link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;700&family=Permanent+Marker&display=swap" rel="stylesheet">
<?php if ($p === 'entrar'): ?><link rel="stylesheet" href="../sitio.css?v=<?= filemtime(__DIR__ . '/../sitio.css') ?>">
<link rel="stylesheet" href="entrada.css?v=<?= filemtime(__DIR__ . '/entrada.css') ?>"></head><body>
<div class="hero" data-libre><canvas id="nube" aria-hidden="true"></canvas><canvas id="rayo" aria-hidden="true"></canvas>
<div class="orbita" id="orbita" aria-hidden="true"><?php foreach (filas("SELECT portada FROM discos WHERE visible=1 AND portada<>'' ORDER BY orden,id LIMIT 7") as $d): ?><img src="../<?= e(imagen($d['portada'])) ?>" width="480" height="480" alt=""><?php endforeach ?></div>
<div class="pase"><h1><span class="nv">Entra al panel de Pedrixx</span><b class="letras" id="letras" aria-hidden="true"><i>P</i><i>e</i><i>d</i><i>r</i><i>i</i><i>x</i><i>x</i></b></h1>
<form method="post" action="./" id="pase"><?= csrf() ?><input type="hidden" name="accion" value="entrar">
<p id="error" role="alert"<?= isset($error) ? '' : ' hidden' ?>><?= e($error ?? '') ?></p>
<label for="clave">Contraseña del panel</label><input id="clave" name="clave" type="password" required autocomplete="current-password" autofocus>
<p id="mayus" role="status" hidden>Tienes activadas las mayúsculas.</p>
<button class="btn">Entrar</button></form><div class="salidas"><a href="?p=olvide">¿Olvidaste tu contraseña?</a><a href="../">Volver al sitio</a></div></div></div>
<script src="panel.js?v=<?= filemtime(__DIR__ . '/panel.js') ?>"></script><script src="../inicio.js?v=<?= filemtime(__DIR__ . '/../inicio.js') ?>"></script><script src="entrada.js?v=<?= filemtime(__DIR__ . '/entrada.js') ?>"></script></body></html>
<?php exit; endif ?>
<link rel="stylesheet" href="panel.css?v=<?= filemtime(__DIR__ . '/panel.css') ?>"></head><body>
<header><?= $dentro ? '<a class="logo" href="./">Pedrixx</a>' : '<b class="logo">Pedrixx</b>' ?><?php if ($dentro): ?>
<nav aria-label="Panel"><?php foreach (['inicio' => 'Inicio', 'canciones' => 'Canciones', 'discos' => 'Discos', 'historias' => 'Historias', 'videos' => 'Videos', 'fechas' => 'Fechas', 'mensajes' => 'Mensajes', 'fans' => 'Fans', 'perfil' => 'Mis datos', 'clave' => 'Contraseña'] as $k => $t): ?><a href="?p=<?= $k ?>"<?= str_starts_with($k, rtrim($p, 's')) ? ' aria-current="page"' : '' ?>><?= $t ?><?= $k === 'mensajes' && $nuevos ? ' <b class="globo">' . $nuevos . '<span class="nv"> sin leer</span></b>' : '' ?></a><?php endforeach ?></nav>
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

<?php elseif (!$dentro && $p === 'olvide'): ?>
<h1>Recupera tu entrada</h1>
<?php if (ajuste('correo_admin') !== ''): ?><p>Te enviaremos un código de 6 números al correo privado que registraste en el panel.</p>
<form method="post" action="./?p=olvide" class="ficha"><?= csrf() ?><input type="hidden" name="accion" value="pedir_codigo"><button>Enviar código</button></form>
<?php else: ?><p>Este panel todavía no tiene un correo privado registrado, así que no se puede enviar un código. Pide ayuda a quien administra el hosting.</p><?php endif ?>
<p><a href="./">Volver a la entrada</a></p>

<?php elseif (!$dentro && $p === 'codigo'): ?>
<h1>Escribe el código</h1>
<p>Lo enviamos a tu correo privado. Si no lo ves, busca en spam. Vence en 15 minutos.</p>
<form method="post" action="./?p=codigo" class="ficha"><?= csrf() ?><input type="hidden" name="accion" value="recuperar">
<?= campo('codigo', 'Código', '', 'class="cod" required inputmode="numeric" autocomplete="one-time-code" maxlength="9" autofocus') ?>
<label for="clave">Contraseña nueva</label><input id="clave" name="clave" type="password" minlength="10" maxlength="72" required autocomplete="new-password"><small>Al menos 10 caracteres.</small>
<label for="clave2">Repite la contraseña</label><input id="clave2" name="clave2" type="password" required autocomplete="new-password">
<button>Guardar y entrar</button></form>
<p>¿No llegó? <a href="?p=olvide">Pide otro código</a></p>

<?php elseif ($p === 'privado'): $pen = codigo_pendiente('correo'); $act = ajuste('correo_admin'); if ($pen): ?>
<h1>Confirma tu correo</h1>
<p>Enviamos un código de 6 números a <b><?= e($pen['correo']) ?></b>. Si no lo ves, busca en spam. Vence en 15 minutos.</p>
<form method="post" action="./?p=privado" class="ficha"><?= csrf() ?><input type="hidden" name="accion" value="confirmar_privado">
<?= campo('codigo', 'Código', '', 'class="cod" required inputmode="numeric" autocomplete="one-time-code" maxlength="9" autofocus') ?>
<button>Confirmar correo</button></form>
<?= boton('otro_correo', 0, 'Usar otro correo') ?>
<?php else: ?>
<h1><?= $act ? 'Cambiar correo privado' : 'Registra tu correo privado' ?></h1>
<p>Si olvidas tu contraseña, ahí te llega un código para crear otra. No aparece en tu sitio. Usa uno que solo abras tú.</p>
<?php if (!cuenta_correo()): ?><p>Primero <a href="?p=fans">conecta el correo del sitio</a>, porque desde ahí se envían los códigos.</p><?php else: ?>
<form method="post" action="./?p=privado" class="ficha"><?= csrf() ?><input type="hidden" name="accion" value="correo_privado">
<?= campo('correo_admin', 'Tu correo privado', (string) ($_POST['correo_admin'] ?? ''), 'type="email" maxlength="200" required autocomplete="email"') ?>
<label for="actual">Contraseña del panel</label><input id="actual" name="actual" type="password" required autocomplete="current-password">
<button>Enviar código</button></form><?php endif; endif ?>
<p><a href="<?= $act ? '?p=clave' : './' ?>"><?= $act ? 'Volver' : 'Ahora no' ?></a></p>

<?php elseif ($p === 'inicio'): limpiar_historias();
$n = fila("SELECT COUNT(*) AS c,SUM(audio='') AS a,SUM(audio<>'' AND letra='') AS l FROM canciones WHERE visible=1"); $tot = (int) $n['c'];
$fans = (int) q('SELECT COUNT(*) FROM fans WHERE confirmado>0')->fetchColumn(); $h = fila('SELECT COUNT(*) AS n,COALESCE(SUM(vistas),0) AS v FROM historias');
$cu = fn(int $n, string $u, string $v): string => $n . ' ' . ($n === 1 ? $u : $v);
$falta = [];
if ($nuevos) $falta[] = ['?p=mensajes', 'Contesta tus mensajes', $cu($nuevos, 'mensaje sin leer', 'mensajes sin leer')];
if ($x = count(sin_avisar()) and $fans) $falta[] = ['?p=fans', 'Avisa a tus fans', $cu($x, 'canción nueva sin anunciar', 'canciones nuevas sin anunciar')];
if ($x = (int) $n['a']) $falta[] = ['?p=varias', 'Sube los MP3 que faltan', $cu($x, 'canción sin audio', 'canciones sin audio')];
if ($x = (int) $n['l']) $falta[] = ['?p=canciones', 'Agrega las letras que faltan', $cu($x, 'canción sin letra', 'canciones sin letra')];
if (!cuenta_correo()) $falta[] = ['?p=fans', 'Conecta el correo para tus fans', 'El registro todavía no aparece en tu sitio'];
if (ajuste('correo_admin') === '') array_unshift($falta, ['?p=privado', 'Registra tu correo privado', 'Para recuperar la entrada si olvidas tu contraseña']);
if (ajuste('correo') === '') $falta[] = ['?p=perfil', 'Agrega un correo de contacto', 'También sale en el aviso de privacidad'];
if (($re = (int) ajuste('respaldo')) < time() - 30 * DIA) $falta[] = ['#respaldo', 'Guarda una copia de seguridad', $re ? 'La última es del ' . date('d/m/Y', $re) : 'Todavía no tienes ninguna'];
if (ajuste('bio') === '') $falta[] = ['?p=perfil', 'Cuenta tu historia', 'Todavía está vacía']; ?>
<section class="hero"><canvas id="nube" aria-hidden="true"></canvas><canvas id="rayo" aria-hidden="true"></canvas>
<h1 id="saludo">Hola, Pedrixx</h1>
<p><?= $cu($tot, 'canción', 'canciones') ?> en tu sitio, <?= $cu($fans, 'fan', 'fans') ?> y <?= $h['n'] ? $cu((int) $h['n'], 'historia', 'historias') . ' con ' . $cu((int) $h['v'], 'vista', 'vistas') : 'ninguna historia hoy' ?>.</p>
<div class="acts"><a class="btn" href="?p=historias">Publicar historia</a><a class="btn linea" href="?p=cancion">Subir canción</a><a class="btn linea" href="?p=varias">Subir un disco</a></div></section>
<?php if ($falta): ?><h2>Lo que falta</h2><ul class="lista"><?php foreach ($falta as [$u, $t, $x]): ?><li><a href="<?= e($u) ?>"><b><?= $t ?></b><small><?= $x ?></small></a></li><?php endforeach ?></ul><?php endif ?>
<?php $ds = []; foreach (filas('SELECT * FROM discos ORDER BY orden,id') as $d) if ($d['canciones'] = filas('SELECT id,titulo,audio FROM canciones WHERE disco_id=? ORDER BY orden,id', [$d['id']])) $ds[] = $d;
if ($ds): ?><h2>Tus discos</h2><p>Toca una portada para oír y editar sus canciones.</p>
<div class="tapas"><?php foreach ($ds as $d): ?><button type="button" class="tapa" aria-expanded="false" aria-controls="t<?= $d['id'] ?>"><?= $d['portada'] ? '<img alt="" src="../' . e(imagen($d['portada'])) . '">' : '<i></i>' ?><b><?= e($d['titulo']) ?></b></button><?php endforeach ?></div>
<?php foreach ($ds as $d): ?><section id="t<?= $d['id'] ?>" hidden><h2><?= e($d['titulo']) ?></h2><ul class="lista"><?php foreach ($d['canciones'] as $c): ?><li><a href="?p=cancion&amp;id=<?= $c['id'] ?>"><b><?= e($c['titulo']) ?></b></a><?= $c['audio'] ? '<button type="button" class="mini" data-oir="' . $c['id'] . '" aria-label="Oír ' . e($c['titulo']) . '">Oír</button>' : '<small>Sin audio</small>' ?></li><?php endforeach ?></ul></section><?php endforeach; endif; $peso = 0; foreach (['audio', 'img', 'historias', 'videos'] as $s) foreach (glob(datos() . "/$s/*") ?: [] as $f) $peso += filesize($f); ?>
<h2 id="respaldo">Copia de seguridad</h2><p>Descarga tus canciones, letras, fotos, videos, mensajes y fans en un solo archivo de unos <?= max(1, (int) round($peso / 1048576)) ?> MB. Guárdalo en un lugar privado, porque incluye los correos de tus fans.<?= $re ? ' La última copia es del ' . date('d/m/Y', $re) . '.' : '' ?></p>
<?= boton('respaldo', 0, 'Descargar copia', '', 'btn') ?>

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
<div class="fila"><button>Guardar canción</button><a href="?p=canciones">Cancelar</a></div></form>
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
<div class="fila"><button>Guardar letra</button><a href="?p=canciones">Volver a canciones</a></div></form>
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
<label for="foto">Tu foto vertical (para celular)</label><?= vista(ajuste('foto')) ?><input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp">
<?php if (ajuste('foto')): ?><label class="op"><input type="checkbox" name="quitar_foto"> Quitar la foto</label><?php endif ?>
<label for="foto_ancha">Tu foto horizontal (para computadora)</label><?= vista(ajuste('foto_ancha')) ?><input id="foto_ancha" name="foto_ancha" type="file" accept="image/jpeg,image/png,image/webp">
<?php if (ajuste('foto_ancha')): ?><label class="op"><input type="checkbox" name="quitar_foto_ancha"> Quitar la foto horizontal</label><?php else: ?><small>Si no hay, se usa la vertical.</small><?php endif ?>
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
<div class="fila"><button disabled>Subir canciones</button><a href="?p=canciones">Volver a canciones</a></div></form>

<?php elseif ($p === 'historias'): limpiar_historias(); ?>
<h1>Historias</h1>
<p>Salen al inicio de tu sitio y se quitan solas en 24 horas.</p>
<form method="post" action="./" enctype="multipart/form-data" class="ficha" id="hform" data-subida><?= csrf() ?><input type="hidden" name="accion" value="historia">
<fieldset><legend>¿Qué quieres publicar?</legend><div class="fila">
<label class="op"><input type="radio" name="clase" value="archivo" checked> Foto o video</label>
<label class="op"><input type="radio" name="clase" value="texto"> Solo texto</label></div></fieldset>
<div class="ficha junta" id="hmedio"><label for="archivo">Foto o video</label><input id="archivo" name="archivo" type="file" accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,video/webm"><small>El video puede durar hasta 1 minuto y pesar hasta <?= (int) ini_get('upload_max_filesize') ?> MB.</small></div>
<fieldset id="hfondos" hidden><legend>Fondo</legend><div class="fondos"><?php foreach (FONDOS as $i => $n): ?><label class="fondo f<?= $i ?>"><input type="radio" name="fondo" value="<?= $i ?>"<?= $i ? '' : ' checked' ?>> <?= $n ?></label><?php endforeach ?></div></fieldset>
<label for="texto">Texto</label><textarea id="texto" name="texto" rows="3" maxlength="220"></textarea>
<label for="hcancion">Música</label><select id="hcancion" name="cancion"><option value="0">Sin música</option><?php foreach (filas('SELECT c.id,c.titulo,c.segundos,c.modo,d.titulo AS disco FROM canciones c LEFT JOIN discos d ON d.id=c.disco_id WHERE ' . CANCION_PUBLICA . ' ORDER BY d.orden,c.orden,c.id') as $c): ?><option value="<?= $c['id'] ?>" data-s="<?= $c['modo'] === 'adelanto' ? SEG_ADELANTO : (int) $c['segundos'] ?>"><?= e($c['titulo'] . ($c['disco'] ? " ({$c['disco']})" : '')) ?></option><?php endforeach ?></select>
<div class="ficha junta" id="hmusica" hidden><label for="hinicio">Empieza en <output id="hmin">0:00</output></label><input id="hinicio" name="inicio" type="range" min="0" max="0" value="0"><button type="button" class="mini" id="hoir">Oír desde ahí</button><small>Si es un video, su sonido se cambia por la canción.</small></div>
<div class="muestra" id="hmuestra" hidden></div>
<progress max="100" value="0" hidden aria-label="Subida"></progress><button>Publicar historia</button></form>
<?php if ($hs = filas('SELECT h.*,c.titulo AS cancion FROM historias h LEFT JOIN canciones c ON c.id=h.cancion_id ORDER BY h.creado DESC')): ?><h2>En tu sitio ahora</h2><ul class="lista">
<?php foreach ($hs as $h): $falta = max(1, (int) ceil(($h['creado'] + DIA - time()) / 3600)); ?><li><?= $h['tipo'] === 'foto' ? '<img alt="" src="../historia.php?id=' . $h['id'] . '">' : '<i class="f' . $h['fondo'] . '"></i>' ?>
<div class="archivo"><b><?= e($h['texto'] !== '' ? mb_strimwidth($h['texto'], 0, 70, '…') : ($h['tipo'] === 'foto' ? 'Foto' : 'Video')) ?></b><small><?= $h['vistas'] ?> <?= $h['vistas'] === 1 ? 'vista' : 'vistas' ?> · Quedan <?= $falta ?> h<?= $h['cancion'] ? ' · ' . e($h['cancion']) : '' ?></small></div>
<?= boton('borrar_historia', (int) $h['id'], 'Borrar', '', 'mini peligro') ?></li><?php endforeach ?></ul><?php endif ?>

<?php elseif ($p === 'videos'): ?>
<div class="titulo"><h1>Videos</h1><a class="btn" href="?p=video">Agregar video</a></div>
<?php if (!$vs = filas('SELECT * FROM videos ORDER BY orden,id')): ?><p>El apartado aparece en tu sitio cuando agregues el primero.</p><?php else: ?><p>El primero de la lista sale en grande.</p><ul class="lista">
<?php foreach ($vs as $v): ?><li id="v<?= $v['id'] ?>"><?= $v['portada'] ? '<img alt="" src="../' . e(imagen($v['portada'])) . '">' : '<i></i>' ?><a href="?p=video&amp;id=<?= $v['id'] ?>"><b><?= e($v['titulo']) ?></b><small><?= $v['archivo'] ? 'Se ve en tu sitio' : 'Abre YouTube' ?><?= $v['visible'] ? '' : ' · Oculto' ?></small></a>
<span class="fila"><?= flechas('mover_video', $v['id'], $v['titulo']) ?></span></li><?php endforeach ?></ul><?php endif ?>

<?php elseif ($p === 'video'):
$v = fila('SELECT * FROM videos WHERE id=?', [(int) ($_GET['id'] ?? 0)]) ?? ['id' => 0, 'titulo' => '', 'youtube' => '', 'archivo' => '', 'portada' => '', 'visible' => 1]; ?>
<h1><?= $v['id'] ? 'Editar video' : 'Agregar video' ?></h1>
<form method="post" action="./" enctype="multipart/form-data" class="ficha" data-subida><?= csrf() ?><input type="hidden" name="accion" value="video"><input type="hidden" name="id" value="<?= (int) $v['id'] ?>">
<?= campo('enlace', 'Enlace de YouTube', $v['youtube'] ? 'https://www.youtube.com/watch?v=' . $v['youtube'] : '', 'inputmode="url"') ?><small>Con el enlace basta: el título y la portada se ponen solos.</small>
<label for="archivo">O sube el video, para que se vea en tu sitio<?= $v['archivo'] ? ' (elige otro para cambiarlo)' : '' ?></label><?php if ($v['archivo']): ?><video class="vista" controls preload="metadata" src="../video.php?id=<?= (int) $v['id'] ?>"></video><?php endif ?><input id="archivo" name="archivo" type="file" accept="video/mp4,video/quicktime,video/webm"><small>Máximo <?= (int) ini_get('upload_max_filesize') ?> MB.</small>
<?= campo('titulo', 'Título', $v['titulo'], 'maxlength="200"') ?>
<label for="portada">Portada (opcional)</label><?= vista($v['portada']) ?><input id="portada" name="portada" type="file" accept="image/jpeg,image/png,image/webp">
<label class="op"><input type="checkbox" name="visible"<?= $v['visible'] ? ' checked' : '' ?>> Mostrar en el sitio</label>
<progress max="100" value="0" hidden aria-label="Subida"></progress>
<div class="fila"><button>Guardar video</button><a href="?p=videos">Cancelar</a></div></form>
<?= $v['id'] ? boton('borrar_video', (int) $v['id'], 'Borrar video', '', 'mini peligro') : '' ?>

<?php elseif ($p === 'fechas'): $prox = array_column(proximas(), 'id'); $fs = filas('SELECT * FROM fechas ORDER BY dia,hora'); ?>
<div class="titulo"><h1>Fechas</h1><a class="btn" href="?p=fecha">Agregar fecha</a></div>
<p>Las que ya pasaron se quitan solas del sitio.<?= $prox ? '' : ' El apartado aparece cuando agregues la próxima.' ?></p>
<?php if ($fs): ?><ul class="lista"><?php foreach ($fs as $f): ?><li><a href="?p=fecha&amp;id=<?= $f['id'] ?>"><b><?= e(fecha_larga($f['dia']) . ', ' . $f['ciudad']) ?></b><small><?= e(implode(' · ', array_filter([$f['lugar'], $f['hora'], $f['agotado'] ? 'Agotado' : '', in_array($f['id'], $prox) ? '' : 'Ya pasó']))) ?></small></a></li><?php endforeach ?></ul><?php endif ?>

<?php elseif ($p === 'fecha'):
$f = fila('SELECT * FROM fechas WHERE id=?', [(int) ($_GET['id'] ?? 0)]) ?? ['id' => 0, 'dia' => '', 'hora' => '', 'ciudad' => '', 'lugar' => '', 'enlace' => '', 'agotado' => 0]; ?>
<h1><?= $f['id'] ? 'Editar fecha' : 'Agregar fecha' ?></h1>
<form method="post" action="./" class="ficha" data-subida><?= csrf() ?><input type="hidden" name="accion" value="fecha"><input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
<?= campo('dia', 'Día', $f['dia'], 'type="date" required') . campo('hora', 'Hora (opcional)', $f['hora'], 'type="time"') . campo('ciudad', 'Ciudad', $f['ciudad'], 'required maxlength="100"') . campo('lugar', 'Lugar (opcional)', $f['lugar'], 'maxlength="150"') . campo('enlace', 'Enlace de boletos (opcional)', $f['enlace'], 'inputmode="url"') ?>
<label class="op"><input type="checkbox" name="agotado"<?= $f['agotado'] ? ' checked' : '' ?>> Boletos agotados</label>
<progress max="100" value="0" hidden aria-label="Guardado"></progress>
<div class="fila"><button>Guardar fecha</button><a href="?p=fechas">Cancelar</a></div></form>
<?= $f['id'] ? boton('borrar_fecha', (int) $f['id'], 'Borrar fecha', '', 'mini peligro') : '' ?>

<?php elseif ($p === 'mensajes'): $on = ajuste('sin_contratar') === ''; $re = ajuste('sin_respuestas') === ''; $ms = filas('SELECT * FROM mensajes WHERE charla_id=0 ORDER BY creado DESC,id DESC');
$chs = filas('SELECT c.*,MAX(m.id) AS ult,SUM(m.leido=0) AS sin,COUNT(*) AS n FROM charlas c JOIN mensajes m ON m.charla_id=c.id GROUP BY c.id ORDER BY ult DESC'); ?>
<h1>Mensajes</h1>
<p><?= $on || $re ? 'Llegan desde ' . implode(' y desde ', array_filter([$re ? 'tus historias' : '', $on ? 'el apartado Contrataciones' : ''])) . '.' : 'Tienes cerrados los mensajes, así que no llegan nuevos.' ?><?= ($on || $re) && ($cta = cuenta_correo()) ? ' También te llega un aviso a ' . e(ajuste('correo') ?: $cta['de']) . '.' : '' ?></p>
<?php if (!$ms && !$chs): ?><p>Todavía no hay mensajes.</p><?php endif; foreach ($chs as $c): $id = (int) $c['id']; ?>
<article class="mensaje<?= $c['sin'] ? ' nuevo' : '' ?>" id="c<?= $id ?>"><h2><?= e($c['nombre'] ?: 'Alguien') ?></h2><small><?= e(implode(' · ', array_filter([$c['contacto'], $c['sin'] ? 'Sin leer' : '', $c['bloqueada'] ? 'Bloqueado' : '']))) ?></small>
<ol class="hilo"><?php if ($c['n'] > 30): ?><li class="nota">Se muestran los últimos 30 mensajes.</li><?php endif; foreach (array_reverse(filas('SELECT * FROM mensajes WHERE charla_id=? ORDER BY id DESC LIMIT 30', [$id])) as $m): ?>

<li<?= $m['mio'] ? ' class="mio"' : '' ?>><p><?= nl2br(e($m['texto'])) ?></p><small><?= $m['mio'] ? 'Tú, ' : '' ?><?= $m['mio'] ? mb_strtolower(hace($m['creado'])) : hace($m['creado']) ?><?= $m['historia'] ? '. En tu historia (' . e($m['historia']) . ')' : '' ?><?= $m['mio'] && $m['id'] <= $c['visto'] ? ', visto' : '' ?></small></li><?php endforeach ?></ol>
<form method="post" action="./" class="ficha contesta"><?= csrf() ?><input type="hidden" name="accion" value="responder"><input type="hidden" name="id" value="<?= $id ?>"><label for="r<?= $id ?>">Tu respuesta</label><textarea id="r<?= $id ?>" name="texto" rows="2" maxlength="1000" required></textarea><button class="btn">Responder</button></form>
<div class="fila"><?php if (preg_match('/^@?([A-Za-z0-9._]{2,30})$/', $c['contacto'], $ig)): ?><a class="btn" href="https://www.instagram.com/<?= e($ig[1]) ?>/" target="_blank" rel="noopener">Abrir su Instagram</a><?php endif ?><?= ($c['sin'] ? boton('charla_leida', $id, 'Marcar leído') : '') . boton('bloquear', $id, $c['bloqueada'] ? 'Desbloquear' : 'Bloquear') . boton('borrar_charla', $id, 'Borrar', '', 'mini peligro') ?></div></article><?php endforeach; foreach ($ms as $m): ?>
<article class="mensaje<?= $m['leido'] ? '' : ' nuevo' ?>" id="m<?= $m['id'] ?>"><h2><?= e($m['nombre'] ?: 'Alguien') ?></h2><small><?= $m['motivo'] === 'Historia' ? 'Respondió a tu historia' . ($m['historia'] ? ' (' . e($m['historia']) . ')' : '') : e($m['motivo']) ?> · <?= date('d/m/Y', $m['creado']) ?><?= $m['leido'] ? '' : ' · Sin leer' ?></small>
<p><?= nl2br(e($m['texto'])) ?></p>
<small><?= e(implode(' · ', array_filter([$m['correo'], $m['telefono'], $m['fecha'] ? 'Evento: ' . fecha_larga($m['fecha']) : '', $m['ciudad']]))) ?></small>
<div class="fila"><?php if (filter_var($m['correo'], FILTER_VALIDATE_EMAIL)): ?><a class="btn" href="mailto:<?= e($m['correo']) ?>?subject=<?= rawurlencode($m['motivo'] === 'Historia' ? 'Pedrixx te respondió' : 'Re: ' . $m['motivo'] . ' con Pedrixx') ?>">Contestar</a><?php elseif (preg_match('/^@?([A-Za-z0-9._]{2,30})$/', $m['correo'], $ig)): ?><a class="btn" href="https://www.instagram.com/<?= e($ig[1]) ?>/" target="_blank" rel="noopener">Contestar en Instagram</a><?php endif ?><?= boton('leido', (int) $m['id'], $m['leido'] ? 'Marcar sin leer' : 'Marcar leído') . boton('borrar_mensaje', (int) $m['id'], 'Borrar', '', 'mini peligro') ?></div></article><?php endforeach ?>
<h2>Mensajes desde tus historias</h2><p><?= $re ? 'La gente puede escribirte mientras ve una historia.' : 'Nadie puede escribirte desde tus historias.' ?></p><?= boton('respuestas', 0, $re ? 'Desactivar mensajes' : 'Activar mensajes') ?>
<h2>Formulario de contrataciones</h2><?= boton('contratar', 0, $on ? 'Ocultar del sitio' : 'Mostrar en el sitio') ?>

<?php elseif ($p === 'fans'): $cta = cuenta_correo(); $pen = pendientes(); $sin = sin_avisar();
$fans = filas('SELECT * FROM fans ORDER BY creado DESC'); $van = count(array_filter($fans, fn($f) => $f['confirmado'])); ?>
<h1>Fans</h1>
<?php if (!$cta): ?><p>Conecta el correo desde el que vas a escribirles. En cuanto funcione, el registro aparece en tu sitio.</p>
<?php else: ?><p><b><?= $van ?></b> <?= $van === 1 ? 'fan confirmado' : 'fans confirmados' ?><?= ($x = count($fans) - $van) ? " y $x por confirmar su correo" : '' ?>.</p>
<?php if ($pen): ?><div class="ficha" id="envio" data-total="<?= $pen['n'] ?>"><?= csrf() ?><h2>Enviando el aviso</h2><p id="eestado" role="status">Faltan <?= $pen['n'] ?>. No cierres esta página.</p><progress max="<?= $pen['n'] ?>" value="0" aria-label="Envío"></progress><button type="button" id="eseguir" hidden>Continuar envío</button></div>
<?= boton('cancelar_envio', 0, 'Cancelar lo que falta', '', 'mini') ?>
<?php elseif ($sin): ?><h2>Avisar de canciones nuevas</h2>
<form method="post" action="./" class="ficha" id="aviso" data-subida><?= csrf() ?><input type="hidden" name="accion" value="avisar">
<fieldset><legend>Canciones en este correo</legend><?php foreach ($sin as $c): ?><label class="op"><input type="checkbox" name="canciones[]" value="<?= $c['id'] ?>" checked> <?= e($c['titulo'] . ($c['disco'] ? " ({$c['disco']})" : '')) ?></label><?php endforeach ?></fieldset>
<label for="mensaje">Mensaje (opcional)</label><textarea id="mensaje" name="mensaje" rows="3" maxlength="600"></textarea>
<progress max="100" value="0" hidden aria-label="Envío"></progress>
<div class="fila"><button<?= $van ? '' : ' disabled' ?>>Avisar a <?= $van ?> <?= $van === 1 ? 'fan' : 'fans' ?></button><button type="button" class="mini" id="probar">Mandarme una prueba</button></div><p id="pestado" role="status"></p></form>
<?= boton('marcar_avisadas', 0, 'No avisar de estas canciones', '', 'mini') ?>
<?php else: ?><p>Cuando publiques una canción nueva, aquí podrás avisarles a todos con un solo correo.</p><?php endif; endif ?>
<?php if ($fans): ?><h2>Lista</h2><ul class="lista"><?php foreach ($fans as $f): ?><li><div class="archivo"><b><?= e($f['correo']) ?></b><small><?= e(($f['nombre'] ? $f['nombre'] . ' · ' : '') . ($f['confirmado'] ? 'Desde el ' . date('d/m/Y', $f['confirmado']) : 'Sin confirmar')) ?></small></div><?= boton('borrar_fan', (int) $f['id'], 'Quitar', '', 'mini peligro') ?></li><?php endforeach ?></ul><?php endif ?>
<h2>Correo para enviar</h2>
<form method="post" action="./" class="ficha" data-subida><?= csrf() ?><input type="hidden" name="accion" value="correo_envio">
<?= campo('envio_de', 'Correo', ajuste('envio_de'), 'type="email" required autocomplete="off"') ?>
<label for="envio_clave">Contraseña de ese correo</label><input id="envio_clave" name="envio_clave" type="password" autocomplete="new-password"<?= $cta ? '' : ' required' ?>><small><?= $cta ? 'Déjala vacía para conservar la actual.' : 'Es la del buzón, no la de Hostinger ni la de este panel.' ?></small>
<details><summary>Si el correo no es de Hostinger</summary><div class="ficha junta"><?= campo('envio_servidor', 'Servidor SMTP', ajuste('envio_servidor') ?: 'smtp.hostinger.com', 'autocapitalize="off"') . campo('envio_puerto', 'Puerto', ajuste('envio_puerto') ?: '465', 'inputmode="numeric"') ?></div></details>
<progress max="100" value="0" hidden aria-label="Conexión"></progress><button>Comprobar y guardar</button></form>
<?= $cta ? boton('quitar_correo', 0, 'Quitar este correo', '', 'mini peligro') : '' ?>

<?php elseif ($p === 'clave'): ?>
<h1>Cambiar contraseña</h1>
<form method="post" action="./?p=clave" class="ficha"><?= csrf() ?><input type="hidden" name="accion" value="clave">
<label for="actual">Contraseña actual</label><input id="actual" name="actual" type="password" required autocomplete="current-password">
<label for="clave">Contraseña nueva</label><input id="clave" name="clave" type="password" minlength="10" maxlength="72" required autocomplete="new-password">
<label for="clave2">Repite la nueva</label><input id="clave2" name="clave2" type="password" required autocomplete="new-password">
<button>Cambiar contraseña</button></form>
<h2>Correo privado</h2><?php if ($c = ajuste('correo_admin')): ?><p>Si olvidas tu contraseña, el código llega a <b><?= e($c) ?></b>.<?= cuenta_correo() ? '' : ' Falta conectar el correo del sitio en Fans para poder enviarlo.' ?></p><p><a href="?p=privado">Cambiar correo privado</a></p>
<?php else: ?><p>Todavía no tienes uno. Sin él no podrás recuperar la entrada si olvidas tu contraseña.</p><p><a class="btn" href="?p=privado">Registrar correo privado</a></p><?php endif ?>

<?php else: ?>
<div class="titulo"><h1>Canciones</h1><div class="fila"><a href="?p=varias">Subir un disco completo</a><a class="btn" href="?p=cancion">Subir canción</a></div></div>
<?php if (($n = count(sin_avisar())) && fila('SELECT id FROM fans WHERE confirmado>0 LIMIT 1')): ?><p class="aviso"><?= $n === 1 ? 'Tienes 1 canción nueva sin anunciar.' : "Tienes $n canciones nuevas sin anunciar." ?> <a href="?p=fans">Avisar a tus fans</a></p><?php endif ?>
<?php foreach ([...filas('SELECT id,titulo FROM discos ORDER BY orden,id'), ['id' => null, 'titulo' => 'Sin disco']] as $d):
$cs = filas('SELECT * FROM canciones WHERE disco_id IS ? ORDER BY orden,id', [$d['id']]); if (!$cs) continue; ?>
<h2><?= e($d['titulo']) ?></h2><ul class="lista">
<?php foreach ($cs as $c): ?><li id="c<?= $c['id'] ?>"><a href="?p=cancion&amp;id=<?= $c['id'] ?>"><b><?= e($c['titulo']) ?></b><small><?= $c['audio'] ? ($c['modo'] === 'completa' ? 'Canción completa' : 'Adelanto') : 'Sin audio' ?> · <?= $c['letra'] ? 'Con letra' : 'Sin letra' ?><?= $c['visible'] ? '' : ' · Oculta' ?></small></a>
<span class="fila"><?= flechas('mover_cancion', $c['id'], $c['titulo']) ?></span></li><?php endforeach ?></ul>
<?php endforeach; endif ?>
</main><script src="panel.js?v=<?= filemtime(__DIR__ . '/panel.js') ?>"></script><?php if ($p === 'inicio'): ?><script src="../inicio.js?v=<?= filemtime(__DIR__ . '/../inicio.js') ?>"></script><?php endif ?></body></html>
