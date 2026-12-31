<?php
require __DIR__ . '/inc/base.php';
$h = fila('SELECT * FROM historias WHERE id=? AND creado>?', [(int) ($_GET['id'] ?? 0), time() - DIA]);
if (!$h) { http_response_code(404); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') { q('UPDATE historias SET vistas=vistas+1 WHERE id=?', [$h['id']]); http_response_code(204); exit; }
$r = datos() . '/historias/' . $h['archivo'];
if ($h['archivo'] === '' || !is_file($r)) { http_response_code(404); exit; }
enviar_archivo($r, ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'mp4' => 'video/mp4', 'webm' => 'video/webm'][pathinfo($r, PATHINFO_EXTENSION)], filesize($r), 'private, max-age=86400');
