<?php
declare(strict_types=1);
class FalloCorreo extends Exception {}

/** Envío por SMTP con conexión cifrada, usando el correo que se configura en el panel. */
class Correo {
    private $s;
    private string $de;
    function __construct(?array $cfg = null) {
        $cfg ??= cuenta_correo();
        if (!$cfg) throw new FalloCorreo('Falta configurar el correo.');
        $this->de = $cfg['de']; $puerto = (int) $cfg['puerto'];
        $this->s = @stream_socket_client(($puerto === 587 ? 'tcp' : 'ssl') . "://{$cfg['servidor']}:$puerto", $n, $m, 12);
        if (!$this->s) throw new FalloCorreo("No se pudo conectar con {$cfg['servidor']}.");
        stream_set_timeout($this->s, 20);
        $this->leer(220); $this->di('EHLO pedrixx.ibasilio.com', 250);
        if ($puerto === 587) {
            $this->di('STARTTLS', 220);
            if (!@stream_socket_enable_crypto($this->s, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new FalloCorreo('El servidor no aceptó la conexión segura.');
            $this->di('EHLO pedrixx.ibasilio.com', 250);
        }
        $this->di('AUTH LOGIN', 334); $this->di(base64_encode($this->de), 334);
        fwrite($this->s, base64_encode($cfg['clave']) . "\r\n");
        if ($this->codigo()[0] !== 235) throw new FalloCorreo('El correo o su contraseña no son correctos.');
    }
    function __destruct() { if ($this->s) { @fwrite($this->s, "QUIT\r\n"); @fclose($this->s); } }
    private function codigo(): array {
        $t = '';
        do { $l = fgets($this->s, 1000); if ($l === false) throw new FalloCorreo('El servidor de correo dejó de responder.'); $t .= $l; } while (isset($l[3]) && $l[3] === '-');
        return [(int) $l, trim($t)];
    }
    private function leer(int $ok): void { [$c, $t] = $this->codigo(); if ($c !== $ok) throw new FalloCorreo('El servidor de correo respondió: ' . mb_substr(mb_scrub($t), 0, 200)); }
    private function di(string $x, int $ok): void { fwrite($this->s, "$x\r\n"); $this->leer($ok); }

    /** Devuelve false si el servidor rechazó esa dirección; lanza FalloCorreo si no se puede seguir enviando. */
    function enviar(string $para, string $asunto, string $html, string $texto, string $baja = ''): bool {
        if (!filter_var($para, FILTER_VALIDATE_EMAIL)) return false;
        $this->di("MAIL FROM:<{$this->de}>", 250);
        fwrite($this->s, "RCPT TO:<$para>\r\n"); [$c, $t] = $this->codigo();
        if ($c >= 550 && $c <= 553) { $this->di('RSET', 250); return false; }
        if ($c !== 250 && $c !== 251) throw new FalloCorreo('El servidor de correo respondió: ' . mb_substr(mb_scrub($t), 0, 200));
        $l = 'b' . bin2hex(random_bytes(12));
        $parte = fn(string $tipo, string $x): string => "--$l\r\nContent-Type: text/$tipo; charset=utf-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($x));
        $cab = ['Date: ' . date('r'), "From: Pedrixx <{$this->de}>", "To: <$para>", 'Subject: ' . mb_encode_mimeheader((string) preg_replace('/\s+/u', ' ', $asunto), 'UTF-8', 'B', "\r\n", 9),
            'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . substr((string) strrchr($this->de, '@'), 1) . '>', 'MIME-Version: 1.0', "Content-Type: multipart/alternative; boundary=\"$l\""];
        if ($baja) array_push($cab, "List-Unsubscribe: <$baja>", 'List-Unsubscribe-Post: List-Unsubscribe=One-Click');
        $this->di('DATA', 354);
        fwrite($this->s, implode("\r\n", $cab) . "\r\n\r\n" . $parte('plain', $texto) . $parte('html', $html) . "--$l--\r\n");
        $this->di('.', 250);
        return true;
    }
}

function cuenta_correo(): ?array {
    $de = ajuste('envio_de'); $clave = ajuste('envio_clave');
    return $de && $clave ? ['de' => $de, 'clave' => $clave, 'servidor' => ajuste('envio_servidor') ?: 'smtp.hostinger.com', 'puerto' => (int) (ajuste('envio_puerto') ?: 465)] : null;
}
function plantilla(string $titulo, string $cuerpo, string $pie): string {
    return '<!doctype html><html lang="es"><body style="margin:0;background:#2b0605"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#2b0605"><tr><td align="center" style="padding:28px 14px">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#1a0403;color:#ffe9de;font:17px/1.5 Arial,sans-serif"><tr><td style="background:#7d130e;padding:16px 24px;font-size:24px;font-weight:bold;color:#ffe9de">Pedrixx</td></tr>'
        . '<tr><td style="padding:26px 24px"><h1 style="margin:0 0 14px;font-size:27px;line-height:1.2;color:#ffe9de">' . e($titulo) . "</h1>$cuerpo</td></tr>"
        . "<tr><td style=\"padding:16px 24px 24px;border-top:1px solid #6b3a34;font-size:14px;color:#e8c5b8\">$pie</td></tr></table></td></tr></table></body></html>";
}
function boton_correo(string $u, string $t): string { return '<a href="' . e($u) . '" style="display:inline-block;padding:12px 22px;background:#ffe9de;color:#4d0a07;font-weight:bold;text-decoration:none;border-radius:4px">' . e($t) . '</a>'; }

function mandar_confirmacion(array $fan): void {
    $u = SITIO . 'fans.php?confirmar=' . $fan['token']; $hola = $fan['nombre'] ? "Hola, {$fan['nombre']}." : 'Hola.';
    $pie = 'Si tú no pediste esto, ignora este correo y no te volveremos a escribir.';
    if (!(new Correo())->enviar($fan['correo'], 'Confirma tu registro de fan', plantilla('Falta un paso', '<p style="margin:0 0 20px">' . e($hola) . ' Confirma tu correo para enterarte cuando Pedrixx publique música nueva.</p>' . boton_correo($u, 'Confirmar mi correo'), e($pie)),
        "$hola Confirma tu correo para enterarte cuando Pedrixx publique música nueva:\n$u\n\n$pie")) throw new FalloCorreo('Dirección rechazada.');
}
/** [asunto, html, texto, enlace de baja] del aviso de canciones nuevas. */
function aviso_canciones(array $ids, string $mensaje, string $token): array {
    $m = implode(',', array_fill(0, count($ids), '?'));
    $cs = filas("SELECT c.id,c.titulo,c.portada,d.titulo AS disco,d.portada AS tapa FROM canciones c LEFT JOIN discos d ON d.id=c.disco_id WHERE c.id IN ($m) AND " . CANCION_PUBLICA . ' ORDER BY d.orden,c.orden,c.id', $ids);
    if (!$cs) throw new FalloCorreo('Esas canciones ya no están publicadas.');
    $n = count($cs); $baja = SITIO . 'fans.php?baja=' . $token;
    $asunto = $n === 1 ? "Nueva canción de Pedrixx: {$cs[0]['titulo']}" : "$n canciones nuevas de Pedrixx";
    $h = $mensaje ? '<p style="margin:0 0 20px">' . nl2br(e($mensaje)) . '</p>' : ''; $t = $mensaje ? "$mensaje\n\n" : '';
    foreach (array_slice($cs, 0, 20) as $c) {
        $u = SITIO . '?c=' . $c['id']; $img = imagen($c['portada'] ?: $c['tapa']);
        $h .= '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 16px"><tr>' . ($img ? '<td width="84"><img src="' . e(SITIO . $img) . '" width="72" height="72" alt="" style="display:block"></td>' : '')
            . '<td style="color:#ffe9de;font:17px/1.4 Arial,sans-serif"><a href="' . e($u) . '" style="color:#ffe9de;font-weight:bold">' . e($c['titulo']) . '</a>' . ($c['disco'] ? '<br>' . e($c['disco']) : '') . '</td></tr></table>';
        $t .= $c['titulo'] . ($c['disco'] ? " ({$c['disco']})" : '') . "\n$u\n\n";
    }
    $h .= boton_correo($n === 1 ? SITIO . '?c=' . $cs[0]['id'] : SITIO, $n === 1 ? 'Escuchar ahora' : 'Escuchar en su sitio');
    $pie = 'Recibes este correo porque te registraste como fan en el sitio de Pedrixx.';
    return [$asunto, plantilla($n === 1 ? 'Hay canción nueva' : 'Hay música nueva', $h, "$pie <a href=\"" . e($baja) . '" style="color:#ffe9de">Dejar de recibir avisos</a>'), "$t$pie\nDejar de recibir avisos: $baja\n", $baja];
}
