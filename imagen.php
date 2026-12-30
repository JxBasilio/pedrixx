<?php
require __DIR__ . '/inc/base.php';
$f = (string) ($_GET['f'] ?? '');
$tipos = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $f, $m) || !is_file($r = datos() . "/img/$f")) { http_response_code(404); exit; }
header('Content-Type: ' . $tipos[$m[1]]);
header('Content-Length: ' . filesize($r));
header('Cache-Control: public, max-age=31536000, immutable');
readfile($r);
