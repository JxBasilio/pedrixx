<?php
declare(strict_types=1);
// Mensajes que la gente escribe desde una historia. Llegan a Mensajes en el panel.
require __DIR__ . '/inc/charlas.php';
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ./', true, 303); exit; }
header('Content-Type: application/json; charset=utf-8');
if (limpio('web', 50) !== '') responder(200, ['ok' => 'Mensaje enviado']); // campo trampa para robots
$h = fila('SELECT * FROM historias WHERE id=? AND creado>?', [(int) ($_POST['id'] ?? 0), time() - DIA]);
if (!$h) responder(404, ['error' => 'Esta historia ya terminó.']);
// La historia se borra en 24 horas, así que se anota cuál era
$cual = ['foto' => 'Foto', 'video' => 'Video'][$h['tipo']] ?? 'Texto';
if ($h['texto'] !== '') $cual .= ': ' . mb_strimwidth((string) preg_replace('/\s+/u', ' ', $h['texto']), 0, 90, '…');
$ch = recibir(charla(), $cual);
echo json_encode(['ok' => 'Mensaje enviado', 'charla' => $ch['token']], JSON_UNESCAPED_UNICODE);
avisar_pedrixx($ch, limpio('texto', 500));
