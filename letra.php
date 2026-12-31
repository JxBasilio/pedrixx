<?php
require __DIR__ . '/inc/base.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache');
$c = fila('SELECT c.letra FROM canciones c LEFT JOIN discos d ON d.id=c.disco_id WHERE c.id=? AND c.visible=1 AND COALESCE(d.visible,1)=1', [(int) ($_GET['id'] ?? 0)]);
if (!$c || $c['letra'] === '') { http_response_code(404); echo '[]'; exit; }
echo json_encode(lineas_letra($c['letra']), JSON_UNESCAPED_UNICODE);
