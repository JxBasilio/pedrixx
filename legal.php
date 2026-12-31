<?php
require __DIR__ . '/inc/base.php';
$contratar = ajuste('sin_contratar') === ''; $respuestas = ajuste('sin_respuestas') === ''; $correo = ajuste('correo'); $red = ajuste('instagram') ?: ajuste('facebook');
$contacto = $correo ? 'al correo <a href="mailto:' . e($correo) . '">' . e($correo) . '</a>' : ($red ? 'por mensaje en <a href="' . e($red) . '" target="_blank" rel="noopener">las redes de Pedrixx</a>' : 'por las redes de Pedrixx');
?><!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Términos y privacidad | Pedrixx</title><meta name="description" content="Términos y condiciones, aviso de privacidad y política de privacidad del sitio de Pedrixx.">
<meta name="theme-color" content="#6d0f0b"><link rel="canonical" href="<?= SITIO ?>legal.php"><link rel="icon" href="favicon.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;700&family=Permanent+Marker&display=swap" rel="stylesheet">
<link rel="stylesheet" href="sitio.css?v=<?= filemtime(__DIR__ . '/sitio.css') ?>"></head>
<body><main class="band ley"><div class="in">
<p><a href="./">Volver al sitio de Pedrixx</a></p>
<h1>Términos y privacidad</h1>
<p>Última actualización: 31 de diciembre de 2026</p>
<nav aria-label="Contenido"><a href="#derechos">Derechos de autor</a><a href="#terminos">Términos y condiciones</a><a href="#aviso">Aviso de privacidad</a><a href="#politica">Política de privacidad</a></nav>

<section id="derechos"><h2>Derechos de autor</h2>
<p><b>Copyright © <?= date('Y') ?> Pedrixx. Todos los derechos reservados.</b></p>
<p>Las canciones de esta plataforma están protegidas por derechos de autor y pertenecen a Pedrixx. En las colaboraciones, también pertenecen a los demás autores y titulares que correspondan. Lo mismo aplica a las letras, las portadas, las imágenes y los videos.</p>
<p>Escucharlas aquí no te da ningún derecho sobre ellas.</p></section>

<section id="terminos"><h2>Términos y condiciones</h2>
<p>Al usar este sitio aceptas estos términos. Si no estás de acuerdo, deja de usarlo.</p>
<h3>Lo que puedes hacer</h3>
<ul><li>Escuchar la música y leer las letras para uso personal.</li><li>Compartir los enlaces del sitio y de sus canciones.</li></ul>
<h3>Lo que necesita permiso por escrito de Pedrixx</h3>
<ul><li>Copiar, descargar, distribuir o volver a publicar las canciones, letras, portadas, imágenes o videos.</li><li>Usarlos en videos, anuncios, eventos, remezclas o cualquier actividad comercial.</li><li>Presentarlos como propios.</li></ul>
<h3>Uso del sitio</h3>
<p>No intentes entrar al panel de administración, dañar el sitio ni registrar el correo de otra persona.</p>
<h3>Disponibilidad y enlaces</h3>
<p>El contenido puede cambiar o dejar de estar disponible. Los enlaces a redes sociales y plataformas de música llevan a sitios de otras empresas, con sus propios términos.</p>
<h3>Cambios</h3>
<p>Si estos términos cambian, la versión nueva se publicará en esta página con su fecha.</p></section>

<section id="aviso"><h2>Aviso de privacidad</h2>
<p>Pedrixx es responsable de los datos que se dejan en este sitio.</p>
<p><b>Solo pedimos datos simples, y son opcionales.</b> Puedes escuchar la música, leer las letras y ver las historias sin registrarte ni darnos ningún dato.</p>
<ul><li><b>Si te registras como fan:</b> pedimos tu correo y, si quieres, tu nombre. Sirven para avisarte cuando haya música nueva.</li><?php if ($contratar): ?><li><b>Si escribes para contratar:</b> pedimos tu nombre, tu correo y tu mensaje. El teléfono, la fecha y la ciudad son opcionales. Sirven solo para responderte.</li><?php endif ?><?php if ($respuestas): ?><li><b>Si respondes a una historia:</b> nos llega tu mensaje. Tu nombre y tu correo son opcionales. El correo sirve para avisarte cuando te respondan.</li><?php endif ?><li><b>A quién se los damos:</b> no los vendemos ni los compartimos con fines publicitarios.</li><li><b>Cómo salirte de los avisos:</b> toca “Dejar de recibir avisos” en cualquier correo y se borran tus datos de la lista.</li></ul>
<p><b>No entramos a tu dispositivo.</b> No copiamos ni guardamos tus fotos, contactos, archivos, mensajes ni ubicación.</p></section>

<section id="politica"><h2>Política de privacidad</h2>
<h3>Si te registras como fan</h3>
<p>Guardamos tu correo, tu nombre si lo escribiste, la fecha y si confirmaste el registro. Los conservamos hasta que te salgas de la lista o pidas que se borren.</p>
<?php if ($contratar): ?><h3>Si escribes por el formulario de contrataciones</h3>
<p>Guardamos lo que escribiste y la fecha en el panel privado de Pedrixx, y le puede llegar una copia por correo. Lo conservamos mientras haga falta para atenderte o hasta que pidas que se borre.</p><?php endif ?>
<?php if ($respuestas): ?><h3>Si respondes a una historia</h3>
<p>Guardamos la conversación, las fechas, a qué historia respondiste, si ya viste la respuesta y, si los escribiste, tu nombre y tu correo. Solo la ven tú y Pedrixx, y a él le puede llegar una copia por correo. Se conserva hasta que uno de los dos la borre. Tú puedes hacerlo en “Tus mensajes”, con “Borrar conversación”.</p><?php endif ?>

<h3>Lo que se queda en tu dispositivo</h3>
<p>Tu navegador recuerda tus canciones favoritas, los ajustes del reproductor y las historias que ya viste. Esa información no se nos envía.<?= $respuestas ? ' También recuerda el nombre y el correo que escribas al responder una historia, y guarda una llave que abre tu conversación con Pedrixx. La llave se envía al sitio para mostrarte sus respuestas.' : '' ?> Puedes borrarla cuando quieras desde tu navegador.</p>
<h3>Datos técnicos</h3>
<ul><li>Para evitar abusos, al registrarte<?= $contratar || $respuestas ? ' o enviar un mensaje' : '' ?> se anota de forma temporal la dirección IP de tu conexión.</li><li>El servicio que aloja el sitio puede llevar un registro técnico de las visitas, como la dirección IP y la hora.</li><li>Las letras tipográficas se cargan desde Google Fonts, así que Google recibe la dirección IP de tu conexión.</li><li>Contamos cuántas veces se ve cada historia, sin saber quién la vio.</li></ul>
<p>El sitio no usa anuncios ni herramientas para seguirte por internet.</p>
<h3>Quién más interviene</h3>
<p>Los proveedores de alojamiento y de correo procesan los datos necesarios para que el sitio funcione y los avisos te lleguen.</p>
<h3>Tus derechos</h3>
<p>Puedes pedir ver, corregir o borrar tus datos, u oponerte a que se usen. Escríbenos <?= $contacto ?>.</p>
<h3>Menores de edad</h3>
<p>Si eres menor de edad, pide permiso a tu mamá, papá o tutor antes de registrarte.</p>
<h3>Cambios</h3>
<p>Si esta política cambia, la versión nueva se publicará en esta página con su fecha.</p></section>
</div></main></body></html>
