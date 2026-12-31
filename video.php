<?php
require __DIR__ . '/inc/base.php';
$v = fila('SELECT archivo,visible FROM videos WHERE id=?', [(int) ($_GET['id'] ?? 0)]);
if ($v && !$v['visible']) { iniciar_sesion(); if (!es_admin()) $v = null; session_write_close(); }
$r = $v && $v['archivo'] !== '' ? datos() . '/videos/' . $v['archivo'] : '';
if ($r === '' || !is_file($r)) { http_response_code(404); exit; }
enviar_archivo($r, ['mp4' => 'video/mp4', 'webm' => 'video/webm'][pathinfo($r, PATHINFO_EXTENSION)], filesize($r), 'private, max-age=86400');
