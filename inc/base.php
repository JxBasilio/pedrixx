<?php
declare(strict_types=1);
const RAIZ = __DIR__ . '/..';
const SITIO = 'https://pedrixx.ibasilio.com/';
const SEG_ADELANTO = 30;
const SOCIALES = ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'tiktok' => 'TikTok', 'youtube' => 'YouTube'];
const MUSICA = ['spotify' => 'Spotify', 'apple' => 'Apple Music', 'deezer' => 'Deezer', 'amazon' => 'Amazon Music'];
const REDES = SOCIALES + MUSICA;
const DIA = 86400; // lo que dura una historia
const MOTIVOS = ['Show o evento', 'Colaboración', 'Prensa', 'Otro'];
const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
const FONDOS = ['Tormenta', 'Azul', 'Noche', 'Fuego', 'Claro'];
/** Condición para canciones que cualquiera puede oír (c: canciones, d: discos). */
const CANCION_PUBLICA = "c.visible=1 AND c.audio<>'' AND COALESCE(d.visible,1)=1";

ini_set('display_errors', '0');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');

/** Carpeta privada: fuera de la parte pública del hosting siempre que se pueda. */
function datos(): string {
    static $dir = null;
    if ($dir !== null) return $dir;
    $raiz = str_replace('\\', '/', (string) realpath(RAIZ));
    $p = strpos($raiz . '/', '/public_html/');
    $fuera = ($p !== false ? substr($raiz, 0, $p) : dirname($raiz)) . '/pedrixx-datos';
    foreach ([getenv('PEDRIXX_DATOS') ?: $fuera, $raiz . '/datos'] as $d) {
        if ((is_dir($d) || @mkdir($d, 0700, true)) && is_writable($d)) {
            if (!is_file("$d/.htaccess")) file_put_contents("$d/.htaccess", "Require all denied\n");
            foreach (['audio', 'img', 'historias', 'videos'] as $s) if (!is_dir("$d/$s")) mkdir("$d/$s", 0700);
            return $dir = $d;
        }
    }
    throw new RuntimeException('No se puede escribir en la carpeta de datos');
}

function db(): PDO {
    static $db = null;
    if ($db) return $db;
    $db = new PDO('sqlite:' . datos() . '/pedrixx.sqlite', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $db->exec('PRAGMA busy_timeout=5000');
    if ((int) $db->query('PRAGMA user_version')->fetchColumn() < 10) {
        $db->exec('BEGIN IMMEDIATE');
        $v = (int) $db->query('PRAGMA user_version')->fetchColumn();
        require_once __DIR__ . '/inicial.php';
        if ($v < 1) crear_inicial($db);
        if ($v < 2) agregar_redes($db);
        if ($v < 4) $db->exec("UPDATE ajustes SET valor='https://www.facebook.com/Pedrixx2001' WHERE clave='facebook' AND valor IN ('https://www.facebook.com/PedrixxOfficial','https://www.facebook.com/pedrixxbv')");
        if ($v < 5) {
            $db->exec("ALTER TABLE canciones ADD COLUMN letra TEXT NOT NULL DEFAULT ''");
            $u = $db->prepare('UPDATE canciones SET letra=? WHERE id=?');
            foreach ($db->query("SELECT id,audio FROM canciones WHERE audio!=''")->fetchAll() as $c) if (($l = letra_de_mp3(datos() . '/audio/' . $c['audio'])) !== '') $u->execute([$l, $c['id']]);
        }
        if ($v < 6) {
            $db->exec("CREATE TABLE fans(id INTEGER PRIMARY KEY, correo TEXT NOT NULL UNIQUE COLLATE NOCASE, nombre TEXT NOT NULL DEFAULT '', token TEXT NOT NULL UNIQUE, confirmado INTEGER NOT NULL DEFAULT 0, creado INTEGER NOT NULL, escrito INTEGER NOT NULL DEFAULT 0)");
            $db->exec("CREATE TABLE historias(id INTEGER PRIMARY KEY, tipo TEXT NOT NULL, archivo TEXT NOT NULL DEFAULT '', texto TEXT NOT NULL DEFAULT '', fondo INTEGER NOT NULL DEFAULT 0, cancion_id INTEGER, inicio INTEGER NOT NULL DEFAULT 0, vistas INTEGER NOT NULL DEFAULT 0, creado INTEGER NOT NULL)");
            $db->exec("CREATE TABLE envios(id INTEGER PRIMARY KEY, canciones TEXT NOT NULL, mensaje TEXT NOT NULL DEFAULT '', creado INTEGER NOT NULL)");
            // estado: 0 pendiente, 1 enviado, 2 rechazado, 3 en camino
            $db->exec('CREATE TABLE cola(envio_id INTEGER NOT NULL, fan_id INTEGER NOT NULL, estado INTEGER NOT NULL DEFAULT 0, PRIMARY KEY(envio_id,fan_id))');
            $db->exec('ALTER TABLE canciones ADD COLUMN avisada INTEGER NOT NULL DEFAULT 0');
            $db->exec("UPDATE canciones SET avisada=1 WHERE audio<>''");
        }
        if ($v < 7) { // letras sacadas del audio: solo llenan canciones que siguen sin letra
            $u = $db->prepare("UPDATE canciones SET letra=? WHERE id=? AND titulo=? AND letra=''");
            foreach (json_decode((string) file_get_contents(__DIR__ . '/letras.json'), true) ?: [] as $c) $u->execute([$c['letra'], $c['id'], $c['titulo']]);
        }
        if ($v < 8) {
            $db->exec("CREATE TABLE videos(id INTEGER PRIMARY KEY, titulo TEXT NOT NULL, youtube TEXT NOT NULL DEFAULT '', archivo TEXT NOT NULL DEFAULT '', portada TEXT NOT NULL DEFAULT '', visible INTEGER NOT NULL DEFAULT 1, orden INTEGER NOT NULL DEFAULT 0)");
            $db->exec("CREATE TABLE fechas(id INTEGER PRIMARY KEY, dia TEXT NOT NULL, hora TEXT NOT NULL DEFAULT '', ciudad TEXT NOT NULL, lugar TEXT NOT NULL DEFAULT '', enlace TEXT NOT NULL DEFAULT '', agotado INTEGER NOT NULL DEFAULT 0)");
            $db->exec("CREATE TABLE mensajes(id INTEGER PRIMARY KEY, motivo TEXT NOT NULL, nombre TEXT NOT NULL, correo TEXT NOT NULL, telefono TEXT NOT NULL DEFAULT '', fecha TEXT NOT NULL DEFAULT '', ciudad TEXT NOT NULL DEFAULT '', texto TEXT NOT NULL, creado INTEGER NOT NULL, leido INTEGER NOT NULL DEFAULT 0)");
            agregar_videos($db);
        }
        if ($v < 9) $db->exec("ALTER TABLE mensajes ADD COLUMN historia TEXT NOT NULL DEFAULT ''");
        if ($v < 10) { // conversaciones: mio=1 es lo que escribe Pedrixx; visto es lo último que vio el fan
            $db->exec("CREATE TABLE charlas(id INTEGER PRIMARY KEY, token TEXT NOT NULL UNIQUE, nombre TEXT NOT NULL DEFAULT '', contacto TEXT NOT NULL DEFAULT '', bloqueada INTEGER NOT NULL DEFAULT 0, visto INTEGER NOT NULL DEFAULT 0, avisado INTEGER NOT NULL DEFAULT 0, creado INTEGER NOT NULL)");
            $db->exec('ALTER TABLE mensajes ADD COLUMN charla_id INTEGER NOT NULL DEFAULT 0'); $db->exec('ALTER TABLE mensajes ADD COLUMN mio INTEGER NOT NULL DEFAULT 0');
            $db->exec('CREATE INDEX mensajes_charla ON mensajes(charla_id,id)');
        }
        $db->exec('PRAGMA user_version=10');
        $db->exec('COMMIT');
    }
    return $db;
}

function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function filas(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function fila(string $sql, array $p = []): ?array { return q($sql, $p)->fetch() ?: null; }

function ajuste(string $k): string {
    return (string) (q('SELECT valor FROM ajustes WHERE clave=?', [$k])->fetchColumn() ?: '');
}
function guardar_ajuste(string $k, string $v): void { q('REPLACE INTO ajustes(clave,valor) VALUES(?,?)', [$k, $v]); }

function e(mixed $s): string { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function imagen(?string $f): string {
    if (!$f) return '';
    return str_starts_with($f, 'img/') ? $f : 'imagen.php?f=' . rawurlencode($f);
}
function fecha_valida(string $f): bool { return preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $f, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]); }
function fecha_larga(string $f): string { [$a, $m, $d] = array_map('intval', explode('-', $f)); return "$d de " . MESES[$m - 1] . " de $a"; }
/** Fechas de hoy en adelante, según la hora del centro de México. */
function proximas(): array { return filas('SELECT * FROM fechas WHERE dia>=? ORDER BY dia,hora', [(new DateTime('now', new DateTimeZone('America/Mexico_City')))->format('Y-m-d')]); }
function tiempo(int $s): string { return $s > 0 ? sprintf('%d:%02d', intdiv($s, 60), $s % 60) : ''; }

/** Letra guardada como "[mm:ss.cc] línea" o texto simple. Devuelve [[segundos|null, texto], ...]. */
function lineas_letra(string $s): array {
    $r = [];
    foreach (preg_split('/\R/u', trim($s)) ?: [] as $l) {
        $t = null;
        if (preg_match('/^\s*\[(\d{1,3}):(\d{1,2}(?:\.\d{1,3})?)\]\s*/', $l, $m)) { $t = (int) $m[1] * 60 + (float) $m[2]; $l = substr($l, strlen($m[0])); }
        $r[] = [$t, trim($l)];
    }
    return $r;
}

/** Saca la letra que algunos MP3 traen dentro (etiqueta ID3 USLT). Devuelve '' si no hay. */
function letra_de_mp3(string $ruta): string {
    $f = @fopen($ruta, 'rb'); if (!$f) return '';
    $n7 = fn(string $b): int => (ord($b[0]) & 127) << 21 | (ord($b[1]) & 127) << 14 | (ord($b[2]) & 127) << 7 | (ord($b[3]) & 127);
    $cab = (string) fread($f, 10); $t = '';
    if (strlen($cab) === 10 && str_starts_with($cab, 'ID3') && in_array($v = ord($cab[3]), [3, 4], true) && !(ord($cab[5]) & 0xC0)) {
        $fin = 10 + $n7(substr($cab, 6));
        while (ftell($f) + 10 < $fin && strlen($h = (string) fread($f, 10)) === 10 && $h[0] !== "\0") {
            $largo = $v === 4 ? $n7(substr($h, 4, 4)) : unpack('N', substr($h, 4, 4))[1];
            if ($largo < 1 || ftell($f) + $largo > $fin) break;
            if (!str_starts_with($h, 'USLT') || $largo > 500000 || $largo < 5) { fseek($f, $largo, SEEK_CUR); continue; }
            $d = (string) fread($f, $largo); $c = ord($d[0]); $d = substr($d, 4);
            if ($c === 1 || $c === 2) { // UTF-16: el texto va después de la descripción, que termina en dos ceros
                for ($i = 0; $i + 1 < strlen($d) && ($d[$i] !== "\0" || $d[$i + 1] !== "\0"); $i += 2);
                $d = substr($d, $i + 2); $be = $c === 2 || str_starts_with($d, "\xFE\xFF");
                $t = mb_convert_encoding((string) preg_replace('/^(\xFF\xFE|\xFE\xFF)/', '', $d), 'UTF-8', $be ? 'UTF-16BE' : 'UTF-16LE');
            } else {
                $d = (string) substr((string) strstr($d, "\0"), 1);
                $t = $c === 3 ? $d : mb_convert_encoding($d, 'UTF-8', 'ISO-8859-1');
            }
            break;
        }
    }
    fclose($f);
    $t = mb_scrub(str_replace("\0", '', $t), 'UTF-8');
    $conTiempo = (bool) preg_match('/^\s*\[\d+:\d/m', $t); $r = [];
    foreach (preg_split('/\R/u', trim($t)) ?: [] as $l) {
        // Quita avisos como [música], que no son letra
        $l = trim((string) preg_replace(['/\[(?!\d+:\d)[^\]]*\]/u', '/\s+/u'], ['', ' '], $l));
        if ($conTiempo ? !preg_match('/^\[\d+:\d[^\]]*\]\s*\S/', $l) : false) continue;
        $r[] = $l;
    }
    return mb_substr(trim(implode("\n", $r)), 0, 20000);
}

/** Entrega un archivo privado, completo o por partes, para que se pueda adelantar. */
function enviar_archivo(string $r, string $tipo, int $total, string $cache): never {
    $ini = 0; $fin = $total - 1;
    if (preg_match('/^bytes=(\d*)-(\d*)$/', $_SERVER['HTTP_RANGE'] ?? '', $m) && ($m[1] !== '' || $m[2] !== '')) {
        if ($m[1] === '') $ini = max(0, $total - (int) $m[2]);
        else { $ini = (int) $m[1]; if ($m[2] !== '') $fin = min($fin, (int) $m[2]); }
        if ($ini > $fin) { http_response_code(416); header("Content-Range: bytes */$total"); exit; }
        http_response_code(206);
        header("Content-Range: bytes $ini-$fin/$total");
    }
    header("Content-Type: $tipo");
    header('Accept-Ranges: bytes');
    header("Cache-Control: $cache");
    header('Content-Length: ' . ($fin - $ini + 1));
    if ($_SERVER['REQUEST_METHOD'] === 'HEAD') exit;
    while (ob_get_level()) ob_end_clean();
    $h = fopen($r, 'rb'); fseek($h, $ini);
    for ($n = $fin - $ini + 1; $n > 0 && !connection_aborted(); ) {
        $b = fread($h, min(65536, $n));
        if ($b === false || $b === '') break;
        echo $b; flush(); $n -= strlen($b);
    }
    exit;
}

/** Borra las historias que ya cumplieron su día. */
function limpiar_historias(): void {
    foreach (filas('SELECT id,archivo FROM historias WHERE creado<=?', [time() - DIA]) as $h) { q('DELETE FROM historias WHERE id=?', [$h['id']]); if ($h['archivo']) @unlink(datos() . '/historias/' . $h['archivo']); }
}
function hace(int $t): string { $m = max(0, intdiv(time() - $t, 60)); return $m < 1 ? 'Ahora' : ($m < 60 ? "Hace $m min" : ($m < 2880 ? 'Hace ' . intdiv($m, 60) . ' h' : 'Hace ' . intdiv($m, 1440) . ' días')); }

function iniciar_sesion(): void {
    $https = ($_SERVER['HTTPS'] ?? 'off') !== 'off' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    ini_set('session.use_strict_mode', '1');
    session_name('pedrixx');
    session_set_cookie_params(['httponly' => true, 'secure' => $https, 'samesite' => 'Strict', 'path' => '/']);
    session_start();
}
/** La huella de la contraseña cierra las demás sesiones cuando se cambia. */
function es_admin(): bool {
    $h = ajuste('clave');
    return $h !== '' && hash_equals(hash('sha256', $h), (string) ($_SESSION['admin'] ?? ''));
}
