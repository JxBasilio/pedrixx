<?php
declare(strict_types=1);
require __DIR__ . '/inc/base.php';
require __DIR__ . '/inc/correo.php';
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ./#contratar', true, 303); exit; }
header('Content-Type: application/json; charset=utf-8');
$responder = function (int $c, string $t): never { http_response_code($c); echo json_encode([$c === 200 ? 'ok' : 'error' => $t], JSON_UNESCAPED_UNICODE); exit; };
$txt = function (string $k, int $n, bool $largo = false): string {
    $s = is_string($_POST[$k] ?? null) ? str_replace("\r\n", "\n", mb_scrub($_POST[$k])) : '';
    $s = (string) preg_replace($largo ? '/[^\P{C}\n]+/u' : '/[\p{C}\s]+/u', ' ', $s);
    return mb_substr(trim($s), 0, $n);
};
$listo = 'Mensaje enviado. Te responderán al correo que dejaste.';
if ($txt('web', 50) !== '') $responder(200, $listo); // campo trampa para robots
if (ajuste('sin_contratar') !== '') $responder(503, 'Los mensajes están cerrados por ahora.');
$m = ['motivo' => $txt('motivo', 30), 'nombre' => $txt('nombre', 80), 'correo' => $txt('correo', 200), 'telefono' => $txt('telefono', 30), 'fecha' => $txt('fecha', 10), 'ciudad' => $txt('ciudad', 100), 'texto' => $txt('texto', 3000, true)];
if (!in_array($m['motivo'], MOTIVOS, true)) $m['motivo'] = MOTIVOS[0];
if ($m['nombre'] === '') $responder(422, 'Escribe tu nombre.');
if (!filter_var($m['correo'], FILTER_VALIDATE_EMAIL)) $responder(422, 'Revisa tu correo: parece que le falta algo.');
if (!fecha_valida($m['fecha'])) $m['fecha'] = '';
if (mb_strlen($m['texto']) < 10) $responder(422, 'Cuéntale un poco más en el mensaje.');
$ip = 'msj:' . ($_SERVER['REMOTE_ADDR'] ?? '');
q('DELETE FROM intentos WHERE hora<?', [time() - 900]);
if ((int) q('SELECT COUNT(*) FROM intentos WHERE ip=?', [$ip])->fetchColumn() >= 4 || (int) q("SELECT COUNT(*) FROM intentos WHERE ip LIKE 'msj:%'")->fetchColumn() >= 40) $responder(429, 'Hubo muchos mensajes seguidos. Prueba de nuevo en 15 minutos.');
q('INSERT INTO intentos VALUES(?,?)', [$ip, time()]);
q('INSERT INTO mensajes(motivo,nombre,correo,telefono,fecha,ciudad,texto,creado) VALUES(?,?,?,?,?,?,?,?)', [...array_values($m), time()]);
// El mensaje ya quedó en el panel; el aviso por correo es un extra y no debe hacer fallar el envío
if ($cta = cuenta_correo()) {
    try {
        $filas = array_filter(['Motivo' => $m['motivo'], 'Nombre' => $m['nombre'], 'Correo' => $m['correo'], 'Teléfono' => $m['telefono'], 'Fecha del evento' => $m['fecha'] ? fecha_larga($m['fecha']) : '', 'Ciudad' => $m['ciudad']]);
        $h = $t = '';
        foreach ($filas as $k => $v) { $h .= '<p style="margin:0 0 6px"><b>' . $k . ':</b> ' . e($v) . '</p>'; $t .= "$k: $v\n"; }
        $h .= '<p style="margin:18px 0 22px">' . nl2br(e($m['texto'])) . '</p>' . boton_correo(SITIO . 'admin/?p=mensajes', 'Ver en el panel');
        (new Correo())->enviar(ajuste('correo') ?: $cta['de'], 'Mensaje nuevo: ' . $m['motivo'] . ' de ' . $m['nombre'], plantilla('Tienes un mensaje', $h, 'Llegó desde el formulario de tu sitio. Para contestar, escribe a ' . e($m['correo']) . '.'), "$t\n{$m['texto']}\n");
    } catch (Throwable $x) { error_log('Aviso de mensaje: ' . $x->getMessage()); }
}
$responder(200, $listo);
