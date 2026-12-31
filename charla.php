<?php
declare(strict_types=1);
// Lo que ve el fan de su conversación. La llave viaja en el cuerpo, nunca en la dirección.
require __DIR__ . '/inc/charlas.php';
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ./', true, 303); exit; }
header('Content-Type: application/json; charset=utf-8');
$ch = charla(); $que = $_POST['que'] ?? '';
if (!$ch) responder(404, ['error' => 'Esta conversación ya no existe.']);
if ($que === 'nuevas') responder(200, ['nuevas' => (int) q('SELECT COUNT(*) FROM mensajes WHERE charla_id=? AND mio=1 AND id>?', [$ch['id'], $ch['visto']])->fetchColumn()]);
if ($que === 'borrar') {
    q('DELETE FROM mensajes WHERE charla_id=?', [$ch['id']]); q('DELETE FROM charlas WHERE id=?', [$ch['id']]);
    responder(200, ['ok' => 'Conversación borrada']);
}
$texto = '';
if ($que === 'enviar') { $ch = recibir($ch, ''); $texto = limpio('texto', 500); }
$ms = array_reverse(filas('SELECT id,mio,texto,historia,creado FROM mensajes WHERE charla_id=? ORDER BY id DESC LIMIT 200', [$ch['id']]));
q('UPDATE charlas SET visto=?,avisado=0 WHERE id=?', [$ms ? end($ms)['id'] : 0, $ch['id']]);
echo json_encode(['mensajes' => array_map(fn($m) => ['id' => $m['id'], 'mio' => (bool) $m['mio'], 'texto' => $m['texto'], 'historia' => $m['historia'], 'hace' => hace($m['creado'])], $ms),
    'avisa' => (bool) filter_var($ch['contacto'], FILTER_VALIDATE_EMAIL), 'cerrada' => $ch['bloqueada'] || ajuste('sin_respuestas') !== ''], JSON_UNESCAPED_UNICODE);
if ($texto !== '') avisar_pedrixx($ch, $texto);
