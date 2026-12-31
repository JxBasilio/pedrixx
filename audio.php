<?php
require __DIR__ . '/inc/base.php';
$c = fila('SELECT c.*, COALESCE(d.visible,1) AS disco_visible FROM canciones c LEFT JOIN discos d ON d.id=c.disco_id WHERE c.id=?', [(int) ($_GET['id'] ?? 0)]);
$admin = false;
if (isset($_COOKIE['pedrixx'])) { iniciar_sesion(); $admin = es_admin(); session_write_close(); }
$r = $c && $c['audio'] ? datos() . '/audio/' . $c['audio'] : '';
if (!$r || !is_file($r) || (!$admin && (!$c['visible'] || !$c['disco_visible']))) { http_response_code(404); exit; }

$total = filesize($r);
$h = fopen($r, 'rb');
if ($c['modo'] === 'adelanto' && !($admin && isset($_GET['completa']))) {
    // El adelanto se corta en el servidor: el resto de la canción nunca se envía.
    $cab = fread($h, 10); $id3 = 0;
    if (strlen($cab) === 10 && str_starts_with($cab, 'ID3')) {
        $id3 = 10 + ((ord($cab[6]) & 127) << 21 | (ord($cab[7]) & 127) << 14 | (ord($cab[8]) & 127) << 7 | (ord($cab[9]) & 127));
    }
    $porSegundo = $c['segundos'] > 0 ? max(0, $total - $id3) / $c['segundos'] : 16000;
    $total = min($total, $id3 + (int) ($porSegundo * SEG_ADELANTO));
}
fclose($h);
enviar_archivo($r, 'audio/mpeg', $total, 'private, no-cache');
