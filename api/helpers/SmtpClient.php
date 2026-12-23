<?php
// Pure-PHP SMTP AUTH kliens SSL-en keresztül (465-ös port)
// Nem igényel külső könyvtárat

class SmtpClient
{
    private $socket = null;
    private string $host;
    private int $port;
    private int $timeout;

    public function __construct(string $host, int $port = 465, int $timeout = 15)
    {
        $this->host = $host;
        $this->port = $port;
        $this->timeout = $timeout;
    }

    public function connect(): void
    {
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);

        if ($this->port === 587) {
            // STARTTLS: először sima kapcsolat, majd TLS upgrade
            $this->socket = @stream_socket_client(
                "tcp://{$this->host}:{$this->port}",
                $errno, $errstr, $this->timeout,
                STREAM_CLIENT_CONNECT, $ctx
            );
            if (!$this->socket) {
                throw new RuntimeException("SMTP kapcsolódási hiba ({$errno}): {$errstr}");
            }
            stream_set_timeout($this->socket, $this->timeout);
            $this->read(); // Üdvözlés
            $this->write('EHLO localhost');
            $this->expect(220, 250);

            // STARTTLS indítása
            $this->write('STARTTLS');
            $this->expect(220);
            if (!@stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('SMTP STARTTLS sikertelen');
            }
        } else {
            // Implicit TLS (465-ös port)
            $this->socket = @stream_socket_client(
                "ssl://{$this->host}:{$this->port}",
                $errno, $errstr, $this->timeout,
                STREAM_CLIENT_CONNECT, $ctx
            );
            if (!$this->socket) {
                throw new RuntimeException("SMTP kapcsolódási hiba ({$errno}): {$errstr}");
            }
            stream_set_timeout($this->socket, $this->timeout);
            $this->read(); // Üdvözlés
        }

        $this->write('EHLO localhost');
        $this->expect(250);
    }

    public function send(string $from, string $to, string $subject, string $htmlBody, string $inReplyTo = ''): bool
    {
        $this->write('AUTH LOGIN');
        $this->expect(334);
        $this->write(base64_encode($from));
        $this->expect(334);
        $this->write(base64_encode($this->pass));
        $this->expect(235);

        $this->write('MAIL FROM:<' . $from . '>');
        $this->expect(250);
        $this->write('RCPT TO:<' . $to . '>');
        $this->expect(250);
        $this->write('DATA');
        $this->expect(354);

        $message = $this->buildMessage($from, $to, $subject, $htmlBody, $inReplyTo);
        $this->write($message . "\r\n.");
        $this->expect(250);

        return true;
    }

    public function sendWithAuth(string $user, string $pass, string $from, string $to, string $subject, string $htmlBody, string $fromName = '', string $inReplyTo = ''): bool
    {
        $this->pass = $pass;

        $this->write('AUTH LOGIN');
        $this->expect(334);
        $this->write(base64_encode($user));
        $this->expect(334);
        $this->write(base64_encode($pass));
        $this->expect(235);

        $this->write('MAIL FROM:<' . $from . '>');
        $this->expect(250);
        $this->write('RCPT TO:<' . $to . '>');
        $this->expect(250);
        $this->write('DATA');
        $this->expect(354);

        $message = $this->buildMessage($from, $to, $subject, $htmlBody, $inReplyTo, $fromName);
        $this->write($message . "\r\n.");
        $this->expect(250);

        return true;
    }

    public function quit(): void
    {
        if ($this->socket) {
            try {
                $this->write('QUIT');
                $this->read();
            } catch (Throwable) {}
            @fclose($this->socket);
            $this->socket = null;
        }
    }

    // ─── Belső segédek ────────────────────────────────────

    private string $pass = '';

    private function write(string $line): void
    {
        fwrite($this->socket, $line . "\r\n");
    }

    private function read(): string
    {
        $response = '';
        while (($line = @fgets($this->socket, 512)) !== false) {
            $response .= $line;
            // Többsoros válasz: a sor 4. karaktere szóköz (vége) vagy kötőjel (folytatás)
            if (strlen($line) >= 4 && $line[3] === ' ') break;
        }
        return $response;
    }

    private function expect(int ...$codes): void
    {
        $response = $this->read();
        $code = (int)substr($response, 0, 3);
        if (!in_array($code, $codes, true)) {
            throw new RuntimeException('SMTP hiba: ' . trim($response));
        }
    }

    private function buildMessage(string $from, string $to, string $subject, string $htmlBody, string $inReplyTo = '', string $fromName = ''): string
    {
        // Fejlécinjektálás ellen: sortörés és vezérlőkarakter nem kerülhet a fejlécekbe
        $strip = fn(string $v): string => trim(preg_replace('/[\x00-\x1f\x7f]+/', ' ', $v));
        $from = $strip($from);
        $to = $strip($to);
        $inReplyTo = $strip($inReplyTo);
        $fromName = $strip($fromName);
        $lines = [];

        $fromHeader = $fromName
            ? 'From: =?UTF-8?B?' . base64_encode($fromName) . '?= <' . $from . '>'
            : 'From: <' . $from . '>';
        $lines[] = $fromHeader;
        $lines[] = 'To: <' . $to . '>';
        $lines[] = 'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=';
        $lines[] = 'MIME-Version: 1.0';
        $lines[] = 'Content-Type: text/html; charset=UTF-8';
        $lines[] = 'Content-Transfer-Encoding: quoted-printable';

        if ($inReplyTo) {
            $lines[] = 'In-Reply-To: ' . $inReplyTo;
            $lines[] = 'References: ' . $inReplyTo;
        }

        $lines[] = 'Date: ' . date('r');
        $lines[] = '';
        $lines[] = quoted_printable_encode($htmlBody);

        return implode("\r\n", $lines);
    }
}
