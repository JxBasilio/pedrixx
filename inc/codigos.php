<?php
declare(strict_types=1);
// Códigos de 6 números que llegan al correo privado del administrador.
// Cada código sirve 15 minutos, una sola vez, con 5 intentos y solo en el navegador que lo pidió.
const VIGENCIA = 900;

function mandar_codigo(string $para, string $correo, string $titulo, string $texto): void {
    if (!cuenta_correo()) throw new Aviso('El sitio no tiene un correo conectado para enviar el código. Se conecta en Fans.');
    $log = array_values(array_filter(json_decode(ajuste('codigos_log'), true) ?: [], fn($t) => $t > time() - DIA));
    if ($log && end($log) > time() - 60) throw new Aviso('Acabamos de enviar un código. Espera un minuto para pedir otro.');
    if (count(array_filter($log, fn($t) => $t > time() - 3600)) >= 5 || count($log) >= 12) throw new Aviso('Se pidieron muchos códigos. Prueba más tarde.');
    $log[] = time(); guardar_ajuste('codigos_log', json_encode($log));
    $c = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $pie = 'El código vence en 15 minutos. No se lo des a nadie. Si tú no lo pediste, ignora este correo: tu contraseña no cambia.';
    try {
        $ok = (new Correo())->enviar($correo, "$c es tu código de Pedrixx", plantilla($titulo, '<p style="margin:0 0 16px">' . e($texto) . '</p><p style="margin:0;font-size:36px;font-weight:bold;letter-spacing:6px">' . $c . '</p>', e($pie)), "$texto\n\n$c\n\n$pie");
    } catch (FalloCorreo $x) { throw new Aviso('No se pudo enviar el código: ' . $x->getMessage()); }
    if (!$ok) throw new Aviso('Ese correo no aceptó el mensaje. Revisa que esté bien escrito.');
    $_SESSION["codigo_$para"] = $s = bin2hex(random_bytes(16));
    guardar_ajuste("codigo_$para", json_encode(['hash' => password_hash($c, PASSWORD_DEFAULT), 'vence' => time() + VIGENCIA, 'fallos' => 0, 'sesion' => hash('sha256', $s), 'correo' => $correo]));
}
function codigo_pendiente(string $para): ?array {
    $d = json_decode(ajuste("codigo_$para"), true);
    return $d && $d['vence'] > time() && $d['fallos'] < 5 && hash_equals($d['sesion'], hash('sha256', (string) ($_SESSION["codigo_$para"] ?? ''))) ? $d : null;
}
/** Comprueba el código y lo gasta. Devuelve el correo al que se envió. */
function usar_codigo(string $para): string {
    $d = codigo_pendiente($para);
    if (!$d) throw new Aviso('El código venció o ya se usó. Pide otro.');
    $d['fallos']++; guardar_ajuste("codigo_$para", json_encode($d)); // se cuenta antes de comparar
    if (!password_verify((string) preg_replace('/\D/', '', (string) ($_POST['codigo'] ?? '')), $d['hash'])) throw new Aviso($d['fallos'] >= 5 ? 'Código incorrecto. Ya no quedan intentos: pide otro.' : 'Código incorrecto. Revisa el correo más reciente.');
    guardar_ajuste("codigo_$para", ''); unset($_SESSION["codigo_$para"]);
    return $d['correo'];
}
/** Aviso de seguridad; si no sale, no detiene nada. */
function avisar_seguridad(string $correo, string $texto): void {
    if ($correo === '' || !cuenta_correo()) return;
    $pie = 'Si no fuiste tú, entra al panel y cambia tu contraseña de inmediato.';
    try { (new Correo())->enviar($correo, 'Cambio en tu panel de Pedrixx', plantilla('Cambio en tu panel', '<p style="margin:0 0 22px">' . e($texto) . '</p>' . boton_correo(SITIO . 'admin/', 'Ir al panel'), e($pie)), "$texto\n\n$pie\n" . SITIO . "admin/"); } catch (Throwable $x) { error_log('Aviso de seguridad: ' . $x->getMessage()); }
}
