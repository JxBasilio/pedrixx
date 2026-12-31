<?php
require __DIR__ . '/inc/base.php';
require __DIR__ . '/inc/correo.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer'); // el enlace lleva la clave personal del fan
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$dato = fn(string $k): string => is_string($_GET[$k] ?? null) ? $_GET[$k] : '';

if ($post && $dato('baja') === '') { // Registro desde el sitio
    header('Content-Type: application/json; charset=utf-8');
    $responder = function (int $c, string $t): never { http_response_code($c); echo json_encode([$c === 200 ? 'ok' : 'error' => $t], JSON_UNESCAPED_UNICODE); exit; };
    $txt = fn(string $k, int $n): string => mb_substr(trim((string) preg_replace('/[\p{C}\s]+/u', ' ', is_string($_POST[$k] ?? null) ? mb_scrub($_POST[$k]) : '')), 0, $n);
    $listo = 'Te mandamos un correo. Ábrelo y toca “Confirmar mi correo” para terminar. Si no lo ves, busca en spam.';
    if ($txt('web', 50) !== '') $responder(200, $listo); // campo trampa para robots
    $correo = $txt('correo', 200);
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) $responder(422, 'Revisa tu correo: parece que le falta algo.');
    if (empty($_POST['acepto'])) $responder(422, 'Marca la casilla para poder escribirte.');
    if (!cuenta_correo()) $responder(503, 'El registro todavía no está disponible.');
    $ip = 'fan:' . ($_SERVER['REMOTE_ADDR'] ?? '');
    q('DELETE FROM intentos WHERE hora<?', [time() - 900]);
    if ((int) q('SELECT COUNT(*) FROM intentos WHERE ip=?', [$ip])->fetchColumn() >= 5 || (int) q("SELECT COUNT(*) FROM intentos WHERE ip LIKE 'fan:%'")->fetchColumn() >= 60) $responder(429, 'Hubo muchos intentos. Prueba de nuevo en 15 minutos.');
    q('INSERT INTO intentos VALUES(?,?)', [$ip, time()]);
    q('INSERT OR IGNORE INTO fans(correo,nombre,token,creado) VALUES(?,?,?,?)', [$correo, $txt('nombre', 60), bin2hex(random_bytes(20)), time()]);
    $fan = fila('SELECT * FROM fans WHERE correo=?', [$correo]);
    // Misma respuesta si ya estaba registrado, para no revelar quién es fan
    if (!$fan['confirmado'] && $fan['escrito'] < time() - 600) {
        try { mandar_confirmacion($fan); q('UPDATE fans SET escrito=? WHERE id=?', [time(), $fan['id']]); }
        catch (FalloCorreo $x) { error_log('Registro de fans: ' . $x->getMessage()); $responder(503, 'No pudimos mandarte el correo. Inténtalo más tarde.'); }
    }
    $responder(200, $listo);
}

$fan = null; $baja = $dato('baja') !== ''; $token = $baja ? $dato('baja') : $dato('confirmar');
if (preg_match('/^[a-f0-9]{40}$/', $token)) $fan = fila('SELECT * FROM fans WHERE token=?', [$token]);
$form = false;
if ($baja && $post) {
    if ($fan) { q('DELETE FROM cola WHERE fan_id=?', [$fan['id']]); q('DELETE FROM fans WHERE id=?', [$fan['id']]); }
    $t = 'Listo, ya no te escribiremos'; $x = 'Borramos tu correo de la lista. Puedes volver a registrarte cuando quieras.';
} elseif (!$fan) { http_response_code(404); $t = 'Este enlace ya no sirve'; $x = $baja ? 'Tu correo ya no está en la lista.' : 'Regístrate otra vez en el sitio para recibir un enlace nuevo.'; }
elseif ($baja) { $t = '¿Dejar de recibir avisos?'; $x = 'Borraremos ' . $fan['correo'] . ' de la lista de Pedrixx.'; $form = true; }
else { q('UPDATE fans SET confirmado=? WHERE id=? AND confirmado=0', [time(), $fan['id']]); $t = 'Ya eres parte'; $x = 'Te avisaremos por correo cuando Pedrixx publique música nueva.'; }
?><!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title><?= e($t) ?> | Pedrixx</title><link rel="icon" href="favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="sitio.css?v=<?= filemtime(__DIR__ . '/sitio.css') ?>"></head>
<body><main class="band hoja"><div class="in"><h1><?= e($t) ?></h1><p><?= e($x) ?></p>
<?php if ($form): ?><form method="post" action="fans.php?baja=<?= e($token) ?>"><button class="btn">Sí, dejar de recibirlos</button></form><?php endif ?>
<p><a href="./">Ir al sitio de Pedrixx</a></p></div></main></body></html>
