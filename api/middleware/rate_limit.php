<?php
// Rate limiting és IP tiltás — fájl-alapú, adatbázis nélkül

define('RATE_LIMIT_DIR', sys_get_temp_dir() . '/mte_ratelimit/');
define('BLOCKED_IPS_FILE', sys_get_temp_dir() . '/mte_blocked_ips.json');

// Rate limit konfiguráció
$RATE_LIMITS = [
    'login'   => ['requests' => 5,   'window' => 300],  // 5 kísérlet / 5 perc
    'upload'  => ['requests' => 20,  'window' => 60],   // 20 feltöltés / perc
    'contact' => ['requests' => 3,   'window' => 3600], // 3 üzenet / óra
    'default' => ['requests' => 120, 'window' => 60],   // 120 kérés / perc
];

function getClientIp() {
    $headers = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
    foreach ($headers as $h) {
        if (!empty($_SERVER[$h])) {
            $ip = trim(explode(',', $_SERVER[$h])[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return $ip;
            }
        }
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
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
