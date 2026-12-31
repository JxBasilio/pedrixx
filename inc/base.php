<?php
declare(strict_types=1);
const RAIZ = __DIR__ . '/..';
const SITIO = 'https://pedrixx.ibasilio.com/';
const SEG_ADELANTO = 30;
const SOCIALES = ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'tiktok' => 'TikTok', 'youtube' => 'YouTube'];
const MUSICA = ['spotify' => 'Spotify', 'apple' => 'Apple Music', 'deezer' => 'Deezer', 'amazon' => 'Amazon Music'];
const REDES = SOCIALES + MUSICA;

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
            foreach (['audio', 'img'] as $s) if (!is_dir("$d/$s")) mkdir("$d/$s", 0700);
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
    if ((int) $db->query('PRAGMA user_version')->fetchColumn() < 5) {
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
        $db->exec('PRAGMA user_version=5');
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
