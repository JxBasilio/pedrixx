<?php
declare(strict_types=1);
// Conversaciones privadas entre un fan y Pedrixx. El fan no tiene cuenta: su navegador guarda una llave.
require __DIR__ . '/base.php';
require __DIR__ . '/correo.php';

function responder(int $c, array $r): never { http_response_code($c); echo json_encode($r, JSON_UNESCAPED_UNICODE); exit; }
function limpio(string $k, int $n): string {
    $s = is_string($_POST[$k] ?? null) ? mb_scrub($_POST[$k]) : '';
    return mb_substr(trim((string) preg_replace('/(?:(?!\x{200D})[\p{C}\s])+/u', ' ', $s)), 0, $n); // 200D une los emojis compuestos
}
function charla(): ?array {
    $t = $_POST['charla'] ?? '';
    return is_string($t) && preg_match('/^[a-f0-9]{40}$/', $t) ? fila('SELECT * FROM charlas WHERE token=?', [$t]) : null;
}
/** Revisa, guarda el mensaje del fan y devuelve su conversación (la crea si es la primera vez). */
function recibir(?array $ch, string $historia): array {
    if (ajuste('sin_respuestas') !== '') responder(503, ['error' => 'Los mensajes están cerrados por ahora.']);
    if ($ch && $ch['bloqueada']) responder(403, ['error' => 'Ya no puedes escribir en esta conversación.']);
    $texto = limpio('texto', 500); $nombre = limpio('nombre', 60); $contacto = limpio('contacto', 120);
    if ($texto === '') responder(422, ['error' => 'Escribe tu mensaje.']);
    if (str_contains($contacto, '@') && !str_starts_with($contacto, '@') && !filter_var($contacto, FILTER_VALIDATE_EMAIL)) responder(422, ['error' => 'Revisa tu correo: parece que le falta algo.']);
    $ip = 'his:' . ($_SERVER['REMOTE_ADDR'] ?? '');
    q('DELETE FROM intentos WHERE hora<?', [time() - 900]);
    if ((int) q('SELECT COUNT(*) FROM intentos WHERE ip=?', [$ip])->fetchColumn() >= 8 || (int) q("SELECT COUNT(*) FROM intentos WHERE ip LIKE 'his:%'")->fetchColumn() >= 150) responder(429, ['error' => 'Enviaste muchos mensajes seguidos. Prueba en 15 minutos.']);
    q('INSERT INTO intentos VALUES(?,?)', [$ip, time()]);
    if (!$ch) {
        q('INSERT INTO charlas(token,creado) VALUES(?,?)', [bin2hex(random_bytes(20)), time()]);
        $ch = fila('SELECT * FROM charlas WHERE id=?', [(int) db()->lastInsertId()]);
    }
    q("UPDATE charlas SET nombre=CASE WHEN ?='' THEN nombre ELSE ? END, contacto=CASE WHEN ?='' THEN contacto ELSE ? END WHERE id=?", [$nombre, $nombre, $contacto, $contacto, $ch['id']]);
    $ch = fila('SELECT * FROM charlas WHERE id=?', [$ch['id']]);
    q('INSERT INTO mensajes(motivo,nombre,correo,texto,historia,creado,charla_id) VALUES(?,?,?,?,?,?,?)', ['Historia', $ch['nombre'], $ch['contacto'], $texto, $historia, time(), $ch['id']]);
    return $ch;
}
/** Le avisa a Pedrixx por correo, máximo una vez por hora. Se llama con la respuesta ya enviada. */
function avisar_pedrixx(array $ch, string $texto): void {
    if (function_exists('litespeed_finish_request')) litespeed_finish_request(); elseif (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
    if ((int) ajuste('aviso_historia') >= time() - 3600 || !($cta = cuenta_correo())) return;
    guardar_ajuste('aviso_historia', (string) time());
    try {
        $de = $ch['nombre'] !== '' ? $ch['nombre'] : 'Alguien';
        (new Correo())->enviar(ajuste('correo') ?: $cta['de'], 'Tienes un mensaje de un fan', plantilla('Tienes un mensaje', '<p style="margin:0 0 22px"><b>' . e($de) . ':</b> ' . e($texto) . '</p>' . boton_correo(SITIO . 'admin/?p=mensajes', 'Responder en el panel'), 'Si llegan más mensajes en la próxima hora, los verás en el panel.'), "$de: $texto\n\n" . SITIO . "admin/?p=mensajes\n");
    } catch (Throwable $x) { error_log('Aviso de mensaje: ' . $x->getMessage()); }
}
