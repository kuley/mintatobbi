<?php
// Pure-PHP IMAP4rev1 klient — nem igényel PHP imap kiterjesztést
// stream_socket_client + openssl (ssl://) segítségével kommunikál

class ImapClient
{
    private $socket = null;
    private string $host;
    private int $port;
    private int $timeout;
    private int $tagCounter = 0;
    private string $selectedFolder = '';

    public function __construct(string $host, int $port = 993, int $timeout = 15)
    {
        $this->host = $host;
        $this->port = $port;
        $this->timeout = $timeout;
    }

    public function connect(): void
    {
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
        $this->socket = @stream_socket_client(
            "ssl://{$this->host}:{$this->port}",
            $errno, $errstr, $this->timeout,
            STREAM_CLIENT_CONNECT, $ctx
        );
        if (!$this->socket) {
            throw new RuntimeException("IMAP kapcsolódási hiba ({$errno}): {$errstr}");
        }
        stream_set_timeout($this->socket, $this->timeout);
        $this->readLine(); // szerver üdvözlés
    }

    public function login(string $user, string $pass): void
    {
        $tag = $this->sendCommand('LOGIN ' . $this->escape($user) . ' ' . $this->escape($pass));
        $this->readResponse($tag);
    }

    public function selectFolder(string $folder = 'INBOX'): array
    {
        $tag = $this->sendCommand('SELECT ' . $this->escape($folder));
        $raw = $this->readResponse($tag);
        $this->selectedFolder = $folder;

        $info = ['exists' => 0, 'recent' => 0, 'unseen' => 0, 'uidvalidity' => 0];
        if (preg_match('/\* (\d+) EXISTS/', $raw, $m)) $info['exists'] = (int)$m[1];
        if (preg_match('/\* (\d+) RECENT/', $raw, $m)) $info['recent'] = (int)$m[1];
        if (preg_match('/UNSEEN (\d+)/', $raw, $m)) $info['unseen'] = (int)$m[1];
        if (preg_match('/UIDVALIDITY (\d+)/', $raw, $m)) $info['uidvalidity'] = (int)$m[1];
        return $info;
    }

    public function search(string $criteria = 'ALL', bool $uid = true): array
    {
        $prefix = $uid ? 'UID SEARCH ' : 'SEARCH ';
        $tag = $this->sendCommand($prefix . $criteria);
        $raw = $this->readResponse($tag);

        if (!preg_match('/\* SEARCH\s+(.*)/i', $raw, $m)) return [];
        return array_values(array_filter(explode(' ', trim($m[1])), fn($v) => $v !== ''));
    }

    public function fetchHeaders(array $uids): array
    {
        if (empty($uids)) return [];
        $uidList = implode(',', $uids);
        $tag = $this->sendCommand("UID FETCH {$uidList} (BODY.PEEK[HEADER.FIELDS (FROM TO CC SUBJECT DATE)] FLAGS INTERNALDATE)");
        $raw = $this->readResponse($tag);

        $emails = [];
        $blocks = explode('* ', $raw);
        foreach ($blocks as $block) {
            if (empty(trim($block)) || !preg_match('/^(\d+)\s+FETCH/', $block, $m)) continue;

            $email = ['uid' => 0, 'from' => '', 'to' => '', 'cc' => '', 'subject' => '(nincs tárgy)', 'date' => '', 'flags' => [], 'unread' => true];

            if (preg_match('/UID (\d+)/', $block, $m)) $email['uid'] = (int)$m[1];
            if (preg_match('/FLAGS \(([^)]*)\)/', $block, $m)) {
                $email['flags'] = explode(' ', $m[1]);
                $email['unread'] = !in_array('\\Seen', $email['flags']);
            }

            // Header mezők kinyerése a literal blokkból
            if (preg_match('/\{(\d+)\}\r?\n/s', $block, $litMatch)) {
                $headerStart = strpos($block, "}\r\n") ?: strpos($block, "}\n");
                if ($headerStart !== false) {
                    $headerStr = substr($block, $headerStart + 3);
                    $headerStr = substr($headerStr, 0, (int)$litMatch[1]);
                } else {
                    $headerStr = '';
                }
            } else {
                // Nincs literal, közvetlen a zárójel után
                if (preg_match('/\)\r?\n(.*)/s', $block, $m)) {
                    $headerStr = $m[1];
                } else {
                    $headerStr = '';
                }
            }

            // Soronkénti header feldolgozás (többsoros értékek támogatása)
            $headerStr = $this->parseHeaderFields($headerStr);
            $email['from'] = $this->decodeMimeHeader($headerStr['from'] ?? '');
            $email['to'] = $this->decodeMimeHeader($headerStr['to'] ?? '');
            $email['cc'] = $this->decodeMimeHeader($headerStr['cc'] ?? '');
            $email['subject'] = $this->decodeMimeHeader($headerStr['subject'] ?? '') ?: '(nincs tárgy)';
            $email['date'] = $headerStr['date'] ?? '';

            if (preg_match('/INTERNALDATE "([^"]+)"/', $block, $m)) {
                $email['internaldate'] = $m[1];
            }

            if ($email['uid'] > 0) $emails[] = $email;
        }
        return $emails;
    }

    public function fetchBody(int $uid): ?array
    {
        $tag = $this->sendCommand("UID FETCH {$uid} (BODY.PEEK[] BODYSTRUCTURE)");
        $raw = $this->readResponse($tag);

        if (!preg_match('/\* \d+ FETCH/', $raw)) return null;

        $email = ['uid' => $uid, 'from' => '', 'to' => '', 'cc' => '', 'subject' => '', 'date' => '', 'textBody' => '', 'htmlBody' => '', 'attachments' => [], 'messageId' => ''];

        // Raw email kinyerése a literal blokkból
        $rawMessage = '';
        if (preg_match('/BODY\[\]\s+\{(\d+)\}\r?\n/s', $raw, $litMatch)) {
            $litLen = (int)$litMatch[1];
            $start = strpos($raw, "}\r\n", strpos($raw, 'BODY[]'));
            if ($start === false) $start = strpos($raw, "}\n", strpos($raw, 'BODY[]'));
            if ($start !== false) {
                $rawMessage = substr($raw, $start + 3, $litLen);
            }
        }

        if (empty($rawMessage)) return $email;

        // Header + body szétválasztása
        $parts = preg_split("/\r?\n\r?\n/", $rawMessage, 2);
        $headerSection = $parts[0] ?? '';
        $bodySection = $parts[1] ?? '';

        // Header feldolgozás
        $headers = $this->parseHeaderFields($headerSection);
        $email['from'] = $this->decodeMimeHeader($headers['from'] ?? '');
        $email['to'] = $this->decodeMimeHeader($headers['to'] ?? '');
        $email['cc'] = $this->decodeMimeHeader($headers['cc'] ?? '');
        $email['subject'] = $this->decodeMimeHeader($headers['subject'] ?? '') ?: '(nincs tárgy)';
        $email['date'] = $headers['date'] ?? '';
        $email['messageId'] = $headers['message-id'] ?? '';

        // MIME tartalom feldolgozás
        $contentType = $headers['content-type'] ?? 'text/plain';
        $contentTransferEncoding = strtolower($headers['content-transfer-encoding'] ?? '7bit');

        if (stripos($contentType, 'multipart/') === 0) {
            // Többrészes üzenet
            if (preg_match('/boundary="?([^";\s]+)"?/i', $contentType, $bm)) {
                $boundary = $bm[1];
                $this->parseMimeParts($bodySection, $boundary, $email);
            }
        } else {
            // Egyszerű üzenet
            $decoded = $this->decodeBody($bodySection, $contentTransferEncoding);
            if (stripos($contentType, 'text/html') !== false) {
                $email['htmlBody'] = $decoded;
            } else {
                $email['textBody'] = $decoded;
            }
        }

        return $email;
    }

    public function setFlags(int $uid, string $flags): void
    {
        $tag = $this->sendCommand("UID STORE {$uid} +FLAGS ({$flags})");
        $this->readResponse($tag);
    }

    public function delete(int $uid): void
    {
        $tag = $this->sendCommand("UID STORE {$uid} +FLAGS (\\Deleted)");
        $this->readResponse($tag);
        $tag = $this->sendCommand('EXPUNGE');
        $this->readResponse($tag);
    }

    public function logout(): void
    {
        if ($this->socket) {
            try {
                $tag = $this->sendCommand('LOGOUT');
                $this->readResponse($tag);
            } catch (Throwable) {}
            @fclose($this->socket);
            $this->socket = null;
        }
    }

    public function isConnected(): bool
    {
        return $this->socket !== null && is_resource($this->socket);
    }

    // ─── Belső segédek ────────────────────────────────────

    private function sendCommand(string $command): string
    {
        $tag = 'A' . str_pad(++$this->tagCounter, 3, '0', STR_PAD_LEFT);
        $line = $tag . ' ' . $command . "\r\n";
        fwrite($this->socket, $line);
        return $tag;
    }

    private function readResponse(string $tag): string
    {
        $buffer = '';
        $tagged = $tag . ' ';
        while (true) {
            $line = $this->readLine();
            if ($line === false) break;
            $buffer .= $line . "\n";

            // Literal string kezelése: ha a sor {N}-re végződik, olvassunk N byte-ot
            if (preg_match('/\{(\d+)\}$/', trim($line), $m)) {
                $literalLen = (int)$m[1];
                $literal = '';
                while (strlen($literal) < $literalLen) {
                    $chunk = fread($this->socket, $literalLen - strlen($literal));
                    if ($chunk === false) break;
                    $literal .= $chunk;
                }
                $buffer .= $literal . "\n";
            }

            // Tag-elt válasz — kész
            if (str_starts_with($line, $tagged) || str_starts_with($line, $tag . ' ')) {
                if (preg_match('/^' . preg_quote($tag, '/') . '\s+(NO|BAD)/i', $line, $m)) {
                    throw new RuntimeException('IMAP hiba: ' . trim($line));
                }
                break;
            }
        }
        return $buffer;
    }

    private function readLine(): string|false
    {
        $line = @fgets($this->socket, 8192);
        return $line !== false ? rtrim($line, "\r\n") : false;
    }

    private function escape(string $str): string
    {
        // CR/LF/vezérlőkarakter nem kerülhet az IMAP parancssorba (parancsinjektálás ellen)
        $str = preg_replace('/[\x00-\x1f\x7f]+/', ' ', $str);
        if ($str === '') return '""';
        // Ha tartalmaz speciális karaktereket, idézőjelezzük
        if (preg_match('/[^\x20-\x7e]/', $str) || str_contains($str, '"') || str_contains($str, '\\')) {
            return '"' . addcslashes($str, '"\\') . '"';
        }
        return '"' . $str . '"';
    }

    private function parseHeaderFields(string $raw): array
    {
        $fields = [];
        $currentKey = '';
        $currentVal = '';

        foreach (explode("\n", $raw) as $line) {
            $line = rtrim($line, "\r");
            if ($line === '') continue;

            // Folytatás (whitespace az elején)
            if (preg_match('/^\s+/', $line)) {
                $currentVal .= ' ' . trim($line);
                continue;
            }

            // Előző kulcs mentése
            if ($currentKey !== '') {
                $fields[strtolower($currentKey)] = trim($currentVal);
            }

            // Új kulcs-érték pár
            $colonPos = strpos($line, ':');
            if ($colonPos !== false) {
                $currentKey = strtolower(trim(substr($line, 0, $colonPos)));
                $currentVal = trim(substr($line, $colonPos + 1));
            }
        }
        // Utolsó mentése
        if ($currentKey !== '') {
            $fields[$currentKey] = trim($currentVal);
        }
        return $fields;
    }

    private function decodeMimeHeader(string $header): string
    {
        // =?UTF-8?B?...?= és =?UTF-8?Q?...?= dekódolás
        $decoded = @mb_decode_mimeheader($header);
        if ($decoded === $header && preg_match('/=\?[^?]+\?[BQ]\?[^?]+\?=/i', $header)) {
            // Manuális fallback
            $decoded = preg_replace_callback('/=\?([^?]+)\?([BQ])\?([^?]+)\?=/i', function ($m) {
                if (strtoupper($m[2]) === 'B') return base64_decode($m[3]);
                return quoted_printable_decode(str_replace('_', ' ', $m[3]));
            }, $header);
        }
        return trim($decoded);
    }

    private function decodeBody(string $body, string $encoding): string
    {
        return match ($encoding) {
            'base64' => base64_decode($body),
            'quoted-printable' => quoted_printable_decode($body),
            default => $body,
        };
    }

    private function parseMimeParts(string $body, string $boundary, array &$email): void
    {
        $parts = explode('--' . $boundary, $body);
        // Első és utolsó elem üres / záró delimiter
        for ($i = 1; $i < count($parts); $i++) {
            $part = $parts[$i];
            if (str_starts_with(trim($part), '--')) break;

            $subParts = preg_split("/\r?\n\r?\n/", ltrim($part), 2);
            $partHeader = $subParts[0] ?? '';
            $partBody = $subParts[1] ?? '';

            $headers = $this->parseHeaderFields($partHeader);
            $contentType = $headers['content-type'] ?? 'text/plain';
            $contentEncoding = strtolower($headers['content-transfer-encoding'] ?? '7bit');
            $contentDisposition = $headers['content-disposition'] ?? '';

            $decoded = $this->decodeBody($partBody, $contentEncoding);

            // Többrészes rekurzió (multipart/alternative stb.)
            if (stripos($contentType, 'multipart/') === 0) {
                if (preg_match('/boundary="?([^";\s]+)"?/i', $contentType, $bm)) {
                    $this->parseMimeParts($decoded ?: $partBody, $bm[1], $email);
                }
                continue;
            }

            // Melléklet?
            if (stripos($contentDisposition, 'attachment') !== false || stripos($contentDisposition, 'inline') !== false) {
                $filename = 'melléklet';
                if (preg_match('/filename[^;=\n]*=(([^;"]*;)*\s*"([^"]*)")?/i', $contentDisposition . ';' . ($headers['content-type'] ?? ''), $fm)) {
                    $filename = $fm[3] ?? $fm[1] ?? 'melléklet';
                    $filename = trim($filename, '" ');
                }
                $email['attachments'][] = [
                    'filename' => $this->decodeMimeHeader($filename),
                    'size' => strlen($decoded),
                    'contentType' => strtok($contentType, ';'),
                ];
                continue;
            }

            // Szöveges tartalom
            if (stripos($contentType, 'text/html') !== false) {
                $email['htmlBody'] = $decoded;
            } elseif (stripos($contentType, 'text/plain') !== false) {
                $email['textBody'] = $decoded;
            }
        }
    }
}
