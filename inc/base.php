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
    if ((int) $db->query('PRAGMA user_version')->fetchColumn() < 4) {
        $db->exec('BEGIN IMMEDIATE');
        $v = (int) $db->query('PRAGMA user_version')->fetchColumn();
        require_once __DIR__ . '/inicial.php';
        if ($v < 1) crear_inicial($db);
        if ($v < 2) agregar_redes($db);
        if ($v < 4) $db->exec("UPDATE ajustes SET valor='https://www.facebook.com/Pedrixx2001' WHERE clave='facebook' AND valor IN ('https://www.facebook.com/PedrixxOfficial','https://www.facebook.com/pedrixxbv')");
        $db->exec('PRAGMA user_version=4');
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
