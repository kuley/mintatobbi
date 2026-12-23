<?php
// Rate limiting és IP tiltás — fájl-alapú, adatbázis nélkül

define('RATE_LIMIT_DIR', sys_get_temp_dir() . '/mte_ratelimit/');
define('BLOCKED_IPS_FILE', sys_get_temp_dir() . '/mte_blocked_ips.json');

// Rate limit konfiguráció
$RATE_LIMITS = [
    'login'   => ['requests' => 5,   'window' => 300],  // 5 kísérlet / 5 perc
    'upload'  => ['requests' => 20,  'window' => 60],   // 20 feltöltés / perc
    'contact' => ['requests' => 3,   'window' => 3600], // 3 üzenet / óra
    'register' => ['requests' => 10, 'window' => 3600], // 10 jelentkezés / leiratkozás / óra
    'default' => ['requests' => 120, 'window' => 60],   // 120 kérés / perc
];

// Igaz, ha az IP benne van a megadott IP/CIDR listában (IPv4 és IPv6).
function ipInList(string $ip, array $list): bool {
    $addr = @inet_pton($ip);
    if ($addr === false) return false;
    foreach ($list as $entry) {
        $entry = trim($entry);
        if ($entry === '') continue;
        [$net, $bits] = array_pad(explode('/', $entry, 2), 2, null);
        $netBin = @inet_pton($net);
        if ($netBin === false || strlen($netBin) !== strlen($addr)) continue;
        $bits = $bits === null ? strlen($addr) * 8 : max(0, min((int)$bits, strlen($addr) * 8));
        $bytes = intdiv($bits, 8);
        if ($bytes && substr($addr, 0, $bytes) !== substr($netBin, 0, $bytes)) continue;
        $rem = $bits % 8;
        if ($rem) {
            $mask = (0xFF << (8 - $rem)) & 0xFF;
            if ((ord($addr[$bytes]) & $mask) !== (ord($netBin[$bytes]) & $mask)) continue;
        }
        return true;
    }
    return false;
}

// A kliens IP-je. A proxy-fejlécek (X-Forwarded-For stb.) hamisíthatók, ezért csak akkor vesszük
// figyelembe, ha a kérés közvetlenül egy megbízható proxytól jön (.env: TRUSTED_PROXIES=ip/cidr,...).
function getClientIp() {
    $remote = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $trusted = array_filter(array_map('trim', explode(',', env('TRUSTED_PROXIES', ''))));
    if ($trusted && ipInList($remote, $trusted)) {
        if (!empty($_SERVER['HTTP_CF_CONNECTING_IP']) && filter_var(trim($_SERVER['HTTP_CF_CONNECTING_IP']), FILTER_VALIDATE_IP)) {
            return trim($_SERVER['HTTP_CF_CONNECTING_IP']);
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            // Jobbról balra haladva az első nem megbízható cím a valódi kliens
            $chain = array_reverse(array_map('trim', explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])));
            foreach ($chain as $ip) {
                if (filter_var($ip, FILTER_VALIDATE_IP) && !ipInList($ip, $trusted)) return $ip;
            }
        }
    }
    return $remote;
}

function isIpBlocked($ip) {
    if (!file_exists(BLOCKED_IPS_FILE)) return false;
    $data = json_decode(file_get_contents(BLOCKED_IPS_FILE), true) ?: [];
    if (!isset($data[$ip])) return false;
    if ($data[$ip]['until'] < time()) {
        unset($data[$ip]);
        file_put_contents(BLOCKED_IPS_FILE, json_encode($data), LOCK_EX);
        return false;
    }
    return true;
}

function blockIp($ip, $seconds = 3600) {
    $data = [];
    if (file_exists(BLOCKED_IPS_FILE)) {
        $data = json_decode(file_get_contents(BLOCKED_IPS_FILE), true) ?: [];
    }
    $data[$ip] = ['until' => time() + $seconds, 'blocked_at' => date('Y-m-d H:i:s')];
    if (!is_dir(dirname(BLOCKED_IPS_FILE))) mkdir(dirname(BLOCKED_IPS_FILE), 0755, true);
    file_put_contents(BLOCKED_IPS_FILE, json_encode($data), LOCK_EX);
}

function checkRateLimit($type = 'default') {
    global $RATE_LIMITS;
    $ip = getClientIp();

    if (isIpBlocked($ip)) {
        http_response_code(429);
        header('Retry-After: 3600');
        jsonResponse(['error' => 'IP tiltva, túl sok hibás kérés. Próbálja újra 1 óra múlva.'], 429);
    }

    $limit = $RATE_LIMITS[$type] ?? $RATE_LIMITS['default'];
    $dir = RATE_LIMIT_DIR;
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    $safeIp = preg_replace('/[^a-zA-Z0-9_\-.]/', '_', $ip);
    $file = $dir . $safeIp . '_' . $type . '.json';
    $now = time();
    $window = $limit['window'];
    $max = $limit['requests'];

    $data = file_exists($file) ? (json_decode(file_get_contents($file), true) ?: []) : [];

    // Régi kérések törlése az ablakból
    $data = array_filter($data, fn($ts) => $ts > $now - $window);

    if (count($data) >= $max) {
        // Login brute-force: 10 feletti kísérlet → IP tiltás 1 órára
        if ($type === 'login' && count($data) >= 10) {
            blockIp($ip, 3600);
        }
        $retryAfter = min($data) + $window - $now;
        http_response_code(429);
        header('Retry-After: ' . $retryAfter);
        jsonResponse(['error' => 'Túl sok kérés. Kérjük várjon egy kicsit.'], 429);
    }

    $data[] = $now;
    file_put_contents($file, json_encode(array_values($data)), LOCK_EX);
}
