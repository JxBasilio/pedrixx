<?php
declare(strict_types=1);
if (!defined('RAIZ')) { http_response_code(403); exit; }

class Aviso extends Exception {}
function texto(string $k, int $max = 200): string { return mb_substr(trim((string) (is_string($_POST[$k] ?? null) ? $_POST[$k] : '')), 0, $max); }
function enlace(string $k): string {
    $u = texto($k, 500);
    if ($u === '') return '';
    if (!preg_match('~^https?://~i', $u)) $u = 'https://' . $u;
    if (!filter_var($u, FILTER_VALIDATE_URL)) throw new Aviso('Este enlace no es válido: ' . $u);
    return $u;
}
function subida(string $k): ?string {
    $a = $_FILES[$k] ?? null;
    if (!$a || $a['error'] === UPLOAD_ERR_NO_FILE) return null;
    if (in_array($a['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) throw new Aviso('El archivo pesa más de lo que permite el servidor (' . ini_get('upload_max_filesize') . ').');
    if ($a['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($a['tmp_name'])) throw new Aviso('El archivo no llegó completo. Inténtalo otra vez.');
    return $a['tmp_name'];
}
function guardar_imagen(string $k, string $anterior): string {
    if (!$t = subida($k)) return $anterior;
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][(@getimagesize($t) ?: [2 => 0])[2]] ?? null;
    if (!$ext) throw new Aviso('La imagen debe ser JPG, PNG o WebP.');
    if (filesize($t) > 8 * 1048576) throw new Aviso('La imagen no puede pesar más de 8 MB.');
    $n = bin2hex(random_bytes(16)) . ".$ext";
    if (!move_uploaded_file($t, datos() . "/img/$n")) throw new Aviso('No se pudo guardar la imagen.');
    borrar_imagen($anterior);
    return $n;
}
function borrar_imagen(string $f): void { if ($f !== '' && !str_contains($f, '/')) @unlink(datos() . "/img/$f"); }
function borrar_audio(string $f): void { if ($f !== '' && !str_contains($f, '/')) @unlink(datos() . "/audio/$f"); }
function guardar_audio(string $anterior): string {
    if (!$t = subida('audio')) return $anterior;
    $c = (string) file_get_contents($t, false, null, 0, 3);
    $mp3 = $c === 'ID3' || (strlen($c) === 3 && ord($c[0]) === 0xFF && (ord($c[1]) & 0xE0) === 0xE0 && (ord($c[1]) & 0x06) === 0x02);
    if (!$mp3) throw new Aviso('La canción debe ser un archivo MP3.');
    $n = bin2hex(random_bytes(16)) . '.mp3';
    if (!move_uploaded_file($t, datos() . "/audio/$n")) throw new Aviso('No se pudo guardar la canción.');
    borrar_audio($anterior);
    return $n;
}
function clave_nueva(): string {
    $c = (string) ($_POST['clave'] ?? '');
    if (strlen($c) < 10) throw new Aviso('La contraseña debe tener al menos 10 caracteres.');
    if (strlen($c) > 72) throw new Aviso('La contraseña es demasiado larga.');
    if ($c !== (string) ($_POST['clave2'] ?? '')) throw new Aviso('Las contraseñas no coinciden.');
    return password_hash($c, PASSWORD_DEFAULT);
}
function frenar_intentos(): void {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    q('DELETE FROM intentos WHERE hora<?', [time() - 900]);
    if ((int) q('SELECT COUNT(*) FROM intentos WHERE ip=?', [$ip])->fetchColumn() >= 6) throw new Aviso('Demasiados intentos. Espera 15 minutos.');
    q('INSERT INTO intentos VALUES(?,?)', [$ip, time()]);
}
function entrar(): void {
    q('DELETE FROM intentos WHERE ip=?', [$_SERVER['REMOTE_ADDR'] ?? '']);
    session_regenerate_id(true);
    $_SESSION['admin'] = hash('sha256', ajuste('clave'));
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
function mover(string $tabla, array $lista): void {
    $ids = array_column($lista, 'id'); $i = array_search((int) ($_POST['id'] ?? 0), array_map('intval', $ids), true);
    $j = $i === false ? -1 : $i + (($_POST['dir'] ?? '') === 'sube' ? -1 : 1);
    if ($i !== false && isset($ids[$j])) [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
    db()->beginTransaction();
    foreach ($ids as $n => $id) q("UPDATE $tabla SET orden=? WHERE id=?", [$n + 1, $id]);
    db()->commit();
}

function guardar_historia(): array {
    if (!$t = subida('archivo')) throw new Aviso('Elige una foto o un video.');
    $c = (string) file_get_contents($t, false, null, 0, 12);
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][(@getimagesize($t) ?: [2 => 0])[2]] ?? null;
    $tipo = $ext ? 'foto' : 'video';
    if (!$ext) $ext = substr($c, 4, 4) === 'ftyp' && !preg_match('/^(hei|hev|mif|avi)/', substr($c, 8, 4)) ? 'mp4' : (str_starts_with($c, "\x1A\x45\xDF\xA3") ? 'webm' : null);
    if (!$ext) throw new Aviso('Usa una foto JPG, PNG o WebP, o un video MP4, MOV o WebM.');
    $n = bin2hex(random_bytes(16)) . ".$ext";
    if (!move_uploaded_file($t, datos() . "/historias/$n")) throw new Aviso('No se pudo guardar la historia.');
    return [$tipo, $n];
}
/** Saca el código de 11 letras de cualquier enlace de YouTube. */
function codigo_youtube(string $u): string {
    return preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?(?:[^#]*&)?v=|shorts/|embed/|live/))([\w-]{11})(?![\w-])~i', $u, $m) ? $m[1] : '';
}
function bajar(string $u): string { return (string) @file_get_contents($u, false, stream_context_create(['http' => ['timeout' => 8]]), 0, 3 * 1048576); }
/** Portada del video en YouTube, para no tener que subirla. */
function portada_youtube(string $y): string {
    foreach (['maxresdefault', 'sddefault', 'hqdefault'] as $t) if (str_starts_with($b = bajar("https://i.ytimg.com/vi/$y/$t.jpg"), "\xFF\xD8")) {
        $n = bin2hex(random_bytes(16)) . '.jpg';
        return file_put_contents(datos() . "/img/$n", $b) ? $n : '';
    }
    return '';
}
function guardar_video(string $anterior): string {
    if (!$t = subida('archivo')) return $anterior;
    $c = (string) file_get_contents($t, false, null, 0, 12);
    $ext = substr($c, 4, 4) === 'ftyp' && !preg_match('/^(hei|hev|mif|avi)/', substr($c, 8, 4)) ? 'mp4' : (str_starts_with($c, "\x1A\x45\xDF\xA3") ? 'webm' : null);
    if (!$ext) throw new Aviso('El video debe ser MP4, MOV o WebM.');
    $n = bin2hex(random_bytes(16)) . ".$ext";
    if (!move_uploaded_file($t, datos() . "/videos/$n")) throw new Aviso('No se pudo guardar el video.');
    borrar_video($anterior);
    return $n;
}
function borrar_video(string $f): void { if ($f !== '') @unlink(datos() . "/videos/$f"); }
/** Canciones publicadas que todavía no se anuncian a los fans. */
function sin_avisar(): array { return filas('SELECT c.id,c.titulo,d.titulo AS disco FROM canciones c LEFT JOIN discos d ON d.id=c.disco_id WHERE c.avisada=0 AND ' . CANCION_PUBLICA . ' ORDER BY d.orden,c.orden,c.id'); }
function pendientes(): ?array { return fila('SELECT envio_id, COUNT(*) AS n FROM cola WHERE estado=0 GROUP BY envio_id ORDER BY envio_id LIMIT 1'); }

/** Ejecuta la acción y devuelve [mensaje, página de destino, datos extra]. */
function ejecutar(string $accion): array {
    if ($accion === 'instalar') {
        if (ajuste('clave') !== '') throw new Aviso('El panel ya está configurado.');
        frenar_intentos();
        $f = datos() . '/codigo-instalacion.txt';
        if (!is_file($f) || !hash_equals(trim((string) file_get_contents($f)), strtoupper(texto('codigo', 40)))) throw new Aviso('El código de instalación no es correcto.');
        $h = clave_nueva();
        q("INSERT INTO ajustes VALUES('clave',?)", [$h]);
        @unlink($f); entrar();
        return ['Listo. Ya puedes administrar tu sitio.', '?p=privado'];
    }
    if ($accion === 'entrar') {
        frenar_intentos();
        if (!password_verify((string) ($_POST['clave'] ?? ''), ajuste('clave'))) throw new Aviso('Contraseña incorrecta.');
        entrar();
        return ['', ajuste('correo_admin') === '' ? '?p=privado' : '?'];
    }
    if ($accion === 'pedir_codigo') {
        if (ajuste('correo_admin') === '') throw new Aviso('Este panel todavía no tiene un correo privado registrado.');
        mandar_codigo('entrar', ajuste('correo_admin'), 'Recupera tu entrada', 'Usa este código para crear una contraseña nueva en tu panel.');
        return ['', '?p=codigo'];
    }
    if ($accion === 'recuperar') {
        $h = clave_nueva(); // primero la contraseña, para no gastar el código si no coincide
        $c = usar_codigo('entrar');
        guardar_ajuste('clave', $h); q('DELETE FROM intentos WHERE ip=?', [$_SERVER['REMOTE_ADDR'] ?? '']); entrar();
        avisar_seguridad($c, 'Se creó una contraseña nueva con un código enviado a este correo.');
        return ['Contraseña cambiada. Se cerraron las demás sesiones.', '?'];
    }
    if (!es_admin()) throw new Aviso('Tu sesión terminó. Vuelve a entrar.');
    $id = (int) ($_POST['id'] ?? 0);
    switch ($accion) {
        case 'salir':
            $_SESSION = []; session_regenerate_id(true);
            return ['', '?'];
        case 'cancion':
            $c = $id ? fila('SELECT * FROM canciones WHERE id=?', [$id]) : ['audio' => '', 'portada' => '', 'segundos' => 0, 'disco_id' => null];
            if (!$c) throw new Aviso('Esa canción ya no existe.');
            if (($t = texto('titulo')) === '') throw new Aviso('Escribe el título de la canción.');
            $disco = (int) ($_POST['disco'] ?? 0) ?: null;
            if ($disco && !fila('SELECT id FROM discos WHERE id=?', [$disco])) throw new Aviso('Ese disco ya no existe.');
            $nuevo = isset($_FILES['audio']) && $_FILES['audio']['error'] === UPLOAD_ERR_OK;
            $portada = guardar_imagen('portada', $c['portada']);
            $audio = guardar_audio($c['audio']);
            $seg = $nuevo ? min(86400, max(0, (int) ($_POST['segundos'] ?? 0))) : (int) $c['segundos'];
            $modo = ($_POST['modo'] ?? '') === 'completa' ? 'completa' : 'adelanto';
            $vis = isset($_POST['visible']) ? 1 : 0;
            if ($id) q('UPDATE canciones SET titulo=?,disco_id=?,segundos=?,audio=?,modo=?,portada=?,visible=? WHERE id=?', [$t, $disco, $seg, $audio, $modo, $portada, $vis, $id]);
            else q('INSERT INTO canciones(titulo,disco_id,segundos,audio,modo,portada,visible,orden) VALUES(?,?,?,?,?,?,?,(SELECT COALESCE(MAX(orden),0)+1 FROM canciones WHERE disco_id IS ?))', [$t, $disco, $seg, $audio, $modo, $portada, $vis, $disco]);
            $id = $id ?: (int) db()->lastInsertId();
            // Si no tiene letra y el MP3 la trae dentro, se usa esa
            if ($nuevo && ($l = letra_de_mp3(datos() . '/audio/' . $audio)) !== '') q("UPDATE canciones SET letra=? WHERE id=? AND letra=''", [$l, $id]);
            return ["Se guardó “{$t}”.", '?p=canciones'];
        case 'letra':
            if (!$c = fila('SELECT titulo FROM canciones WHERE id=?', [$id])) throw new Aviso('Esa canción ya no existe.');
            q('UPDATE canciones SET letra=? WHERE id=?', [texto('letra', 20000), $id]);
            return ["Se guardó la letra de “{$c['titulo']}”.", '?p=letra&id=' . $id];
        case 'borrar_cancion':
            if ($c = fila('SELECT * FROM canciones WHERE id=?', [$id])) { q('DELETE FROM canciones WHERE id=?', [$id]); borrar_audio($c['audio']); borrar_imagen($c['portada']); }
            return ['Canción borrada.', '?p=canciones'];
        case 'mover_cancion':
            if ($c = fila('SELECT disco_id FROM canciones WHERE id=?', [$id])) mover('canciones', filas('SELECT id FROM canciones WHERE disco_id IS ? ORDER BY orden,id', [$c['disco_id']]));
            return ['', '?p=canciones#c' . $id];
        case 'disco':
            $d = $id ? fila('SELECT * FROM discos WHERE id=?', [$id]) : ['portada' => ''];
            if (!$d) throw new Aviso('Ese disco ya no existe.');
            if (($t = texto('titulo')) === '') throw new Aviso('Escribe el título del disco.');
            $tipo = in_array($_POST['tipo'] ?? '', ['Álbum', 'EP', 'Sencillo', 'Otro'], true) ? $_POST['tipo'] : 'Otro';
            $anio = texto('anio', 4);
            if ($anio !== '' && !preg_match('/^\d{4}$/', $anio)) throw new Aviso('El año debe tener cuatro números.');
            $v = [$t, $tipo, $anio, isset($_POST['visible']) ? 1 : 0, guardar_imagen('portada', $d['portada'])];
            if ($id) q('UPDATE discos SET titulo=?,tipo=?,anio=?,visible=?,portada=? WHERE id=?', [...$v, $id]);
            else { q('INSERT INTO discos(titulo,tipo,anio,visible,portada,orden) VALUES(?,?,?,?,?,(SELECT COALESCE(MAX(orden),0)+1 FROM discos))', $v); $id = (int) db()->lastInsertId(); }
            if (isset($_POST['destacado'])) guardar_ajuste('destacado', (string) $id);
            return ["Se guardó “{$t}”.", '?p=discos'];
        case 'borrar_disco':
            if ($d = fila('SELECT * FROM discos WHERE id=?', [$id])) {
                db()->beginTransaction();
                q('UPDATE canciones SET disco_id=NULL,visible=0 WHERE disco_id=?', [$id]);
                q('DELETE FROM discos WHERE id=?', [$id]);
                db()->commit();
                borrar_imagen($d['portada']);
            }
            return ['Disco borrado. Sus canciones quedaron ocultas en “Sin disco”.', '?p=discos'];
        case 'mover_disco':
            mover('discos', filas('SELECT id FROM discos ORDER BY orden,id'));
            return ['', '?p=discos#d' . $id];
        case 'perfil':
            $v = ['intro' => texto('intro', 400), 'bio' => texto('bio', 4000), 'frase' => texto('frase', 300), 'whatsapp' => (string) preg_replace('/\D/', '', texto('whatsapp', 30)), 'correo' => texto('correo')];
            if ($v['correo'] !== '' && !filter_var($v['correo'], FILTER_VALIDATE_EMAIL)) throw new Aviso('El correo no es válido.');
            foreach (REDES as $r => $_) $v[$r] = enlace($r);
            foreach (['foto', 'foto_ancha'] as $k) {
                $v[$k] = guardar_imagen($k, ajuste($k));
                if (isset($_POST["quitar_$k"])) { borrar_imagen($v[$k]); $v[$k] = ''; }
            }
            foreach ($v as $k => $x) guardar_ajuste($k, $x);
            return ['Tus datos se guardaron.', '?p=perfil'];
        case 'video':
            $v = $id ? fila('SELECT * FROM videos WHERE id=?', [$id]) : ['youtube' => '', 'archivo' => '', 'portada' => '', 'titulo' => ''];
            if (!$v) throw new Aviso('Ese video ya no existe.');
            $u = texto('enlace', 500); $y = codigo_youtube($u);
            if ($u !== '' && $y === '') throw new Aviso('Ese enlace no es de un video de YouTube.');
            $arch = guardar_video($v['archivo']);
            if ($y === '' && $arch === '') throw new Aviso('Pega el enlace de YouTube o sube el video.');
            $t = texto('titulo');
            if ($t === '' && $y) $t = mb_substr(trim((string) (json_decode(bajar('https://www.youtube.com/oembed?format=json&url=' . rawurlencode("https://www.youtube.com/watch?v=$y")), true)['title'] ?? '')), 0, 200);
            if ($t === '') { if ($arch !== $v['archivo']) borrar_video($arch); throw new Aviso('Escribe el título del video.'); }
            $por = guardar_imagen('portada', $v['portada']);
            if ($y && ($por === '' || ($y !== $v['youtube'] && $por === $v['portada']))) { if ($n = portada_youtube($y)) { borrar_imagen($por); $por = $n; } }
            $x = [$t, $y, $arch, $por, isset($_POST['visible']) ? 1 : 0];
            if ($id) q('UPDATE videos SET titulo=?,youtube=?,archivo=?,portada=?,visible=? WHERE id=?', [...$x, $id]);
            else q('INSERT INTO videos(titulo,youtube,archivo,portada,visible,orden) VALUES(?,?,?,?,?,(SELECT COALESCE(MIN(orden),1)-1 FROM videos))', $x);
            return ["Se guardó “{$t}”.", '?p=videos'];
        case 'borrar_video':
            if ($v = fila('SELECT * FROM videos WHERE id=?', [$id])) { q('DELETE FROM videos WHERE id=?', [$id]); borrar_video($v['archivo']); borrar_imagen($v['portada']); }
            return ['Video borrado.', '?p=videos'];
        case 'mover_video':
            mover('videos', filas('SELECT id FROM videos ORDER BY orden,id'));
            return ['', '?p=videos#v' . $id];
        case 'fecha':
            $f = texto('dia', 10); $h = texto('hora', 5); $c = texto('ciudad', 100);
            if (!fecha_valida($f)) throw new Aviso('Elige el día del show.');
            if ($c === '') throw new Aviso('Escribe la ciudad.');
            if ($h !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $h)) throw new Aviso('La hora no es válida.');
            $x = [$f, $h, $c, texto('lugar', 150), enlace('enlace'), isset($_POST['agotado']) ? 1 : 0];
            if ($id) q('UPDATE fechas SET dia=?,hora=?,ciudad=?,lugar=?,enlace=?,agotado=? WHERE id=?', [...$x, $id]);
            else q('INSERT INTO fechas(dia,hora,ciudad,lugar,enlace,agotado) VALUES(?,?,?,?,?,?)', $x);
            return ['Se guardó la fecha de ' . $c . '.', '?p=fechas'];
        case 'borrar_fecha':
            q('DELETE FROM fechas WHERE id=?', [$id]);
            return ['Fecha borrada.', '?p=fechas'];
        case 'responder':
            $ch = fila('SELECT * FROM charlas WHERE id=?', [$id]);
            if (!$ch) throw new Aviso('Esa conversación ya no existe. Quizá el fan la borró.');
            $tx = mb_substr(trim(str_replace("\r\n", "\n", mb_scrub((string) ($_POST['texto'] ?? '')))), 0, 1000);
            if ($tx === '') throw new Aviso('Escribe tu respuesta.');
            q("INSERT INTO mensajes(motivo,nombre,correo,texto,creado,leido,charla_id,mio) VALUES('Respuesta','Pedrixx','',?,?,1,?,1)", [$tx, time(), $id]);
            q('UPDATE mensajes SET leido=1 WHERE charla_id=?', [$id]);
            $ir = '?p=mensajes#c' . $id; $u = SITIO . '#charla=' . $ch['token'];
            if (!filter_var($ch['contacto'], FILTER_VALIDATE_EMAIL) || !cuenta_correo()) return ['Respuesta enviada. La verá cuando vuelva a entrar a tu sitio.', $ir];
            if ($ch['avisado']) return ['Respuesta enviada. Ya tiene un aviso en su correo que no ha abierto.', $ir];
            try {
                $pie = 'Te escribimos porque dejaste tu correo al mandarle un mensaje a Pedrixx. No compartas este enlace: abre tu conversación.';
                if (!(new Correo())->enviar($ch['contacto'], 'Pedrixx te respondió', plantilla('Pedrixx te respondió', '<p style="margin:0 0 22px">' . nl2br(e($tx)) . '</p>' . boton_correo($u, 'Ver la conversación'), e($pie)), "Pedrixx te respondió:\n\n$tx\n\nVer la conversación: $u\n\n$pie")) throw new FalloCorreo('Dirección rechazada.');
                q('UPDATE charlas SET avisado=1 WHERE id=?', [$id]);
            } catch (FalloCorreo $x) { return ['La respuesta ya está en tu sitio, pero no salió el aviso por correo: ' . $x->getMessage(), $ir]; }
            return ['Respuesta enviada, con aviso a su correo.', $ir];
        case 'charla_leida':
            q('UPDATE mensajes SET leido=1 WHERE charla_id=?', [$id]);
            return ['', '?p=mensajes#c' . $id];
        case 'bloquear':
            q('UPDATE charlas SET bloqueada=1-bloqueada WHERE id=?', [$id]);
            return ['', '?p=mensajes#c' . $id];
        case 'borrar_charla':
            q('DELETE FROM mensajes WHERE charla_id=?', [$id]); q('DELETE FROM charlas WHERE id=?', [$id]);
            return ['Conversación borrada.', '?p=mensajes'];
        case 'leido':
            q('UPDATE mensajes SET leido=1-leido WHERE id=?', [$id]);
            return ['', '?p=mensajes#m' . $id];
        case 'borrar_mensaje':
            q('DELETE FROM mensajes WHERE id=?', [$id]);
            return ['Mensaje borrado.', '?p=mensajes'];
        case 'respuestas':
            $no = ajuste('sin_respuestas') === '' ? '1' : '';
            guardar_ajuste('sin_respuestas', $no);
            return [$no ? 'Ya nadie puede escribirte desde tus historias.' : 'Ya te pueden escribir desde tus historias.', '?p=mensajes'];
        case 'contratar':
            $no = ajuste('sin_contratar') === '' ? '1' : '';
            guardar_ajuste('sin_contratar', $no);
            return [$no ? 'El formulario ya no aparece en tu sitio.' : 'El formulario ya aparece en tu sitio.', '?p=mensajes'];
        case 'historia':
            limpiar_historias();
            $tx = texto('texto', 220); $tipo = 'texto'; $arch = '';
            $s = (int) ($_POST['cancion'] ?? 0) ?: null;
            if ($s && !($c = fila('SELECT c.segundos,c.modo FROM canciones c LEFT JOIN discos d ON d.id=c.disco_id WHERE c.id=? AND ' . CANCION_PUBLICA, [$s]))) throw new Aviso('Esa canción no está publicada.');
            if (($_POST['clase'] ?? '') === 'texto') { if ($tx === '') throw new Aviso('Escribe el texto de tu historia.'); }
            else [$tipo, $arch] = guardar_historia();
            $ini = $s ? min(max(0, (int) ($_POST['inicio'] ?? 0)), max(0, ($c['modo'] === 'adelanto' ? SEG_ADELANTO : (int) $c['segundos']) - 15)) : 0;
            q('INSERT INTO historias(tipo,archivo,texto,fondo,cancion_id,inicio,creado) VALUES(?,?,?,?,?,?,?)', [$tipo, $arch, $tx, min(count(FONDOS) - 1, max(0, (int) ($_POST['fondo'] ?? 0))), $s, $ini, time()]);
            return ['Tu historia ya está en el sitio. Se quita sola en 24 horas.', '?p=historias'];
        case 'borrar_historia':
            if ($h = fila('SELECT * FROM historias WHERE id=?', [$id])) { q('DELETE FROM historias WHERE id=?', [$id]); if ($h['archivo']) @unlink(datos() . '/historias/' . $h['archivo']); }
            return ['Historia borrada.', '?p=historias'];
        case 'correo_envio':
            $v = ['de' => texto('envio_de'), 'clave' => (string) ($_POST['envio_clave'] ?? '') ?: ajuste('envio_clave'), 'servidor' => strtolower(texto('envio_servidor', 120)) ?: 'smtp.hostinger.com', 'puerto' => (int) ($_POST['envio_puerto'] ?? 465)];
            if (!filter_var($v['de'], FILTER_VALIDATE_EMAIL)) throw new Aviso('El correo no es válido.');
            if ($v['clave'] === '') throw new Aviso('Escribe la contraseña de ese correo.');
            if (!preg_match('/^[a-z0-9.-]+$/', $v['servidor']) || $v['puerto'] < 1 || $v['puerto'] > 65535) throw new Aviso('Revisa el servidor y el puerto.');
            try { new Correo($v); } catch (FalloCorreo $x) { throw new Aviso($x->getMessage()); }
            foreach ($v as $k => $x) guardar_ajuste("envio_$k", (string) $x);
            return ['El correo funciona. El registro de fans ya aparece en tu sitio.', '?p=fans'];
        case 'quitar_correo':
            foreach (['de', 'clave', 'servidor', 'puerto'] as $k) guardar_ajuste("envio_$k", '');
            return ['Se quitó el correo. El registro de fans ya no aparece en tu sitio.', '?p=fans'];
        case 'borrar_fan':
            q('DELETE FROM cola WHERE fan_id=?', [$id]); q('DELETE FROM fans WHERE id=?', [$id]);
            return ['Se quitó de la lista.', '?p=fans'];
        case 'avisar': case 'probar_aviso':
            $ids = array_values(array_intersect(array_column(sin_avisar(), 'id'), array_map('intval', array_filter((array) ($_POST['canciones'] ?? []), 'is_scalar'))));
            if (!$ids) throw new Aviso('Elige al menos una canción.');
            $m = texto('mensaje', 600);
            if ($accion === 'probar_aviso') {
                try { [$a, $h, $t] = aviso_canciones($ids, $m, 'prueba'); (new Correo())->enviar(ajuste('envio_de'), "Prueba: $a", $h, $t); } catch (FalloCorreo $x) { throw new Aviso($x->getMessage()); }
                return ['', '', ['dicho' => 'Prueba enviada a ' . ajuste('envio_de') . '.']];
            }
            if (!cuenta_correo()) throw new Aviso('Primero configura el correo.');
            if (pendientes()) throw new Aviso('Todavía hay un aviso enviándose. Termínalo primero.');
            db()->beginTransaction();
            q('INSERT INTO envios(canciones,mensaje,creado) VALUES(?,?,?)', [json_encode($ids), $m, time()]);
            $n = q('INSERT INTO cola(envio_id,fan_id) SELECT ?,id FROM fans WHERE confirmado>0', [(int) db()->lastInsertId()])->rowCount();
            if (!$n) { db()->rollBack(); throw new Aviso('Todavía no hay fans confirmados.'); }
            foreach ($ids as $i) q('UPDATE canciones SET avisada=1 WHERE id=?', [$i]);
            db()->commit();
            return ['', '?p=fans'];
        case 'marcar_avisadas':
            foreach (sin_avisar() as $c) q('UPDATE canciones SET avisada=1 WHERE id=?', [$c['id']]);
            return ['Listo. No se avisará de esas canciones.', '?p=fans'];
        case 'enviar_lote':
            // Manda pocos por vez; el panel repite hasta terminar. El candado evita correos dobles con dos pestañas abiertas.
            $candado = fopen(datos() . '/envio.lock', 'c');
            if (!flock($candado, LOCK_EX | LOCK_NB)) throw new Aviso('El aviso ya se está enviando en otra ventana.');
            session_write_close();
            if ($p = pendientes()) {
                $e = fila('SELECT * FROM envios WHERE id=?', [$p['envio_id']]);
                try {
                    $correo = new Correo();
                    foreach (filas('SELECT f.* FROM cola k JOIN fans f ON f.id=k.fan_id WHERE k.envio_id=? AND k.estado=0 LIMIT 8', [$e['id']]) as $f) {
                        $est = fn(int $n) => q('UPDATE cola SET estado=? WHERE envio_id=? AND fan_id=?', [$n, $e['id'], $f['id']]);
                        $est(3);
                        try { $est($correo->enviar($f['correo'], ...aviso_canciones(json_decode($e['canciones'], true), $e['mensaje'], $f['token'])) ? 1 : 2); }
                        catch (FalloCorreo $x) { $est(0); throw $x; }
                    }
                } catch (FalloCorreo $x) { throw new Aviso($x->getMessage() . ' Los que faltan quedaron guardados: puedes continuar más tarde.'); }
            }
            return ['', '', ['quedan' => (int) (pendientes()['n'] ?? 0)]];
        case 'cancelar_envio':
            q('DELETE FROM cola WHERE estado=0');
            return ['Se canceló lo que faltaba por enviar.', '?p=fans'];
        case 'correo_privado':
            $c = texto('correo_admin', 200);
            if (!filter_var($c, FILTER_VALIDATE_EMAIL)) throw new Aviso('Revisa el correo: parece que le falta algo.');
            frenar_intentos();
            if (!password_verify((string) ($_POST['actual'] ?? ''), ajuste('clave'))) throw new Aviso('La contraseña actual no es correcta.');
            mandar_codigo('correo', $c, 'Confirma tu correo privado', 'Escribe este código en tu panel para confirmar que este correo es tuyo.');
            return ['', '?p=privado'];
        case 'confirmar_privado':
            $antes = ajuste('correo_admin'); $c = usar_codigo('correo');
            guardar_ajuste('correo_admin', $c);
            if ($antes !== '' && strcasecmp($antes, $c)) avisar_seguridad($antes, 'El correo privado de tu panel cambió. Los códigos ya no llegarán aquí.');
            return ['Correo privado confirmado. Ahí te llegará el código si olvidas tu contraseña.', '?p=clave'];
        case 'otro_correo':
            guardar_ajuste('codigo_correo', '');
            return ['', '?p=privado'];
        case 'clave':
            frenar_intentos();
            if (!password_verify((string) ($_POST['actual'] ?? ''), ajuste('clave'))) throw new Aviso('La contraseña actual no es correcta.');
            guardar_ajuste('clave', clave_nueva()); entrar();
            avisar_seguridad(ajuste('correo_admin'), 'La contraseña de tu panel cambió.');
            return ['Contraseña cambiada. Se cerraron las demás sesiones.', '?p=clave'];
    }
    throw new Aviso('No reconozco esa acción.');
}
