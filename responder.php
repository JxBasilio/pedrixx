<?php
declare(strict_types=1);
// Mensajes que la gente escribe desde una historia. Llegan a Mensajes en el panel.
require __DIR__ . '/inc/base.php';
require __DIR__ . '/inc/correo.php';
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ./', true, 303); exit; }
header('Content-Type: application/json; charset=utf-8');
$decir = function (int $c, string $t): void { http_response_code($c); echo json_encode([$c === 200 ? 'ok' : 'error' => $t], JSON_UNESCAPED_UNICODE); };
$txt = function (string $k, int $n): string {
    $s = is_string($_POST[$k] ?? null) ? mb_scrub($_POST[$k]) : '';
    return mb_substr(trim((string) preg_replace('/(?:(?!\x{200D})[\p{C}\s])+/u', ' ', $s)), 0, $n); // 200D une los emojis compuestos
};
if ($txt('web', 50) !== '') { $decir(200, 'Mensaje enviado'); exit; } // campo trampa para robots
if (ajuste('sin_respuestas') !== '') { $decir(503, 'Los mensajes están cerrados por ahora.'); exit; }
$h = fila('SELECT * FROM historias WHERE id=? AND creado>?', [(int) ($_POST['id'] ?? 0), time() - DIA]);
if (!$h) { $decir(404, 'Esta historia ya terminó.'); exit; }
$texto = $txt('texto', 500); $nombre = $txt('nombre', 60); $contacto = $txt('contacto', 120);
if ($texto === '') { $decir(422, 'Escribe tu mensaje.'); exit; }
$ip = 'his:' . ($_SERVER['REMOTE_ADDR'] ?? '');
q('DELETE FROM intentos WHERE hora<?', [time() - 900]);
if ((int) q('SELECT COUNT(*) FROM intentos WHERE ip=?', [$ip])->fetchColumn() >= 8 || (int) q("SELECT COUNT(*) FROM intentos WHERE ip LIKE 'his:%'")->fetchColumn() >= 150) { $decir(429, 'Enviaste muchos mensajes seguidos. Prueba en 15 minutos.'); exit; }
q('INSERT INTO intentos VALUES(?,?)', [$ip, time()]);
// La historia se borra en 24 horas, así que se anota cuál era
$cual = ['foto' => 'Foto', 'video' => 'Video'][$h['tipo']] ?? 'Texto';
if ($h['texto'] !== '') $cual .= ': ' . mb_strimwidth((string) preg_replace('/\s+/u', ' ', $h['texto']), 0, 90, '…');
q('INSERT INTO mensajes(motivo,nombre,correo,texto,historia,creado) VALUES(?,?,?,?,?,?)', ['Historia', $nombre, $contacto, $texto, $cual, time()]);
$decir(200, 'Mensaje enviado');
if (function_exists('litespeed_finish_request')) litespeed_finish_request(); elseif (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
// Un solo aviso por correo cada hora, para no llenar el buzón
if ((int) ajuste('aviso_historia') < time() - 3600 && ($cta = cuenta_correo())) {
    guardar_ajuste('aviso_historia', (string) time());
    try {
        $de = $nombre !== '' ? $nombre : 'Alguien';
        (new Correo())->enviar(ajuste('correo') ?: $cta['de'], 'Respondieron a tu historia', plantilla('Respondieron a tu historia', '<p style="margin:0 0 22px"><b>' . e($de) . ':</b> ' . e($texto) . '</p>' . boton_correo(SITIO . 'admin/?p=mensajes', 'Ver en el panel'), 'Si llegan más respuestas en la próxima hora, las verás en el panel.'), "$de: $texto\n\n" . SITIO . "admin/?p=mensajes\n");
    } catch (Throwable $x) { error_log('Aviso de historia: ' . $x->getMessage()); }
}
