<?php
declare(strict_types=1);
/** Descarga un ZIP con la base y los archivos. Se arma al vuelo, sin ocupar espacio extra en el hosting. */
function enviar_respaldo(): never {
    set_time_limit(0); ignore_user_abort(true); ini_set('zlib.output_compression', '0');
    $d = datos(); $tmp = "$d/respaldo-" . bin2hex(random_bytes(8)) . '.tmp';
    register_shutdown_function(fn() => is_file($tmp) && @unlink($tmp));
    db()->exec('VACUUM INTO ' . db()->quote($tmp));
    // La contraseña del correo está guardada tal cual, así que no sale en la copia
    $c = new PDO('sqlite:' . $tmp, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $c->exec("PRAGMA secure_delete=ON; PRAGMA journal_mode=DELETE; DELETE FROM ajustes WHERE clave='envio_clave' OR clave LIKE 'codigo%'; DELETE FROM intentos; VACUUM"); $c = null;
    $leeme = "Copia de seguridad del sitio de Pedrixx, " . date('d/m/Y') . "\r\n\r\nTiene las canciones, letras, fotos, videos, historias, mensajes y la lista de fans.\r\nGuárdala en un lugar privado: incluye los correos de los fans.\r\n\r\nPara restaurarla en Hostinger, entra al administrador de archivos y reemplaza el contenido\r\nde la carpeta " . basename($d) . " con el de la carpeta pedrixx-datos de este ZIP.\r\nDespués entra al panel, abre Fans y vuelve a escribir la contraseña del correo.\r\n";
    $lista = [['LEEME.txt', null, strlen($leeme)], ['pedrixx-datos/pedrixx.sqlite', $tmp, filesize($tmp)]];
    foreach (['audio', 'img', 'historias', 'videos'] as $s) foreach (glob("$d/$s/*") ?: [] as $f) if (is_file($f)) $lista[] = ["pedrixx-datos/$s/" . basename($f), $f, filesize($f)];
    $total = 22; foreach ($lista as [$n, , $t]) $total += $t + 76 + 2 * strlen($n);
    if ($total > 0xFFFFFFF0) throw new Aviso('Hay más de 4 GB de archivos. Descarga la carpeta ' . basename($d) . ' desde Hostinger.');
    session_write_close();
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/zip'); header('Content-Length: ' . $total);
    header('Content-Disposition: attachment; filename="respaldo-pedrixx-' . date('Y-m-d') . '.zip"');
    [$a, $m, $di, $h, $mi] = array_map('intval', explode(' ', date('Y n j G i')));
    $fecha = pack('vv', $h << 11 | $mi << 5, ($a - 1980) << 9 | $m << 5 | $di);
    $indice = ''; $pos = 0;
    foreach ($lista as [$n, $f, $t]) {
        $crc = $f ? hexdec(hash_file('crc32b', $f)) : crc32($leeme);
        $info = pack('vvv', 20, 0, 0) . $fecha . pack('VVVvv', $crc, $t, $t, strlen($n), 0);
        echo "PK\x03\x04$info$n";
        $indice .= "PK\x01\x02" . pack('v', 20) . $info . pack('vvvVV', 0, 0, 0, 0, $pos) . $n;
        $pos += 30 + strlen($n) + $t;
        if (!$f) { echo $leeme; continue; }
        $x = fopen($f, 'rb');
        while (!feof($x) && !connection_aborted()) { echo fread($x, 262144); flush(); }
        fclose($x);
        if (connection_aborted()) exit;
    }
    echo $indice, "PK\x05\x06", pack('vvvvVVv', 0, 0, count($lista), count($lista), strlen($indice), $pos, 0);
    flush();
    if (!connection_aborted()) guardar_ajuste('respaldo', (string) time());
    exit;
}
