<?php
require_once __DIR__ . '/env.php';
// Alkalmazás beállítások

define('APP_ENV', env('APP_ENV', 'production')); // 'production' vagy 'development'
define('SESSION_LIFETIME', 7200); // 2 óra
define('UPLOAD_DIR', __DIR__ . '/../../public/images/');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5 MB

// Domain automatikus felderítése — nincs szükség kézi beállításra
$_scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$_host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
define('SITE_URL',    $_scheme . '://' . $_host);
define('PUBLIC_URL',  SITE_URL . '/public');

// Fájlnév tisztítás: ékezetek, szóközök, speciális karakterek
function sanitizeFilename(string $name): string {
    $translit = [
        'á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ö'=>'o','ő'=>'o','ú'=>'u','ü'=>'u','ű'=>'u',
        'Á'=>'a','É'=>'e','Í'=>'i','Ó'=>'o','Ö'=>'o','Ő'=>'o','Ú'=>'u','Ü'=>'u','Ű'=>'u',
        'ß'=>'ss','æ'=>'ae','ø'=>'o','å'=>'a','ñ'=>'n','ç'=>'c',
    ];
    $name = strtr($name, $translit);
    $name = strtolower($name);
    $name = preg_replace('/[^a-z0-9]+/', '-', $name);
    $name = trim($name, '-');
    return $name;
}

// Relatív fájl URL-t teljes URL-lé alakít
function absoluteUrl(?string $url): ?string {
    if (!$url) return null;
    if (str_starts_with($url, 'http')) return $url;
    return PUBLIC_URL . '/' . ltrim($url, '/');
}

// Nincs beépített alapértelmezett titok: ha használva lesz, az .env-ben kötelező megadni
define('APP_SECRET', env('APP_SECRET', ''));

// TOTP (RFC 6238) — Google Authenticator kompatibilis 2FA
function totpGenerateSecret(int $length = 16): string {
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $secret = '';
    $bytes = random_bytes($length);
    for ($i = 0; $i < $length; $i++) {
        $secret .= $chars[ord($bytes[$i]) & 31];
    }
    return $secret;
}

function totpBase32Decode(string $secret): string {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $secret = strtoupper(str_replace(' ', '', $secret));
    $binary = '';
    foreach (str_split($secret) as $c) {
        $val = strpos($alphabet, $c);
        if ($val === false) continue;
        $binary .= str_pad(decbin($val), 5, '0', STR_PAD_LEFT);
    }
    $output = '';
    for ($i = 0; $i + 8 <= strlen($binary); $i += 8) {
        $output .= chr(bindec(substr($binary, $i, 8)));
    }
    return $output;
}

function totpCode(string $secret, int $timeSlot): string {
    $key  = totpBase32Decode($secret);
    $time = pack('N*', 0) . pack('N*', $timeSlot);
    $hash = hash_hmac('sha1', $time, $key, true);
    $offset = ord($hash[19]) & 0x0f;
    $otp = (
        ((ord($hash[$offset])   & 0x7f) << 24) |
        ((ord($hash[$offset+1]) & 0xff) << 16) |
        ((ord($hash[$offset+2]) & 0xff) << 8)  |
         (ord($hash[$offset+3]) & 0xff)
    ) % 1000000;
    return str_pad((string)$otp, 6, '0', STR_PAD_LEFT);
}

function totpVerify(string $secret, string $code, int $window = 1): bool {
    $slot = (int)floor(time() / 30);
    for ($i = -$window; $i <= $window; $i++) {
        if (hash_equals(totpCode($secret, $slot + $i), $code)) return true;
    }
    return false;
}

function totpQrUrl(string $secret, string $username, string $issuer = 'MTE Admin'): string {
    $otpauth = 'otpauth://totp/' . rawurlencode($issuer . ':' . $username)
        . '?secret=' . $secret . '&issuer=' . rawurlencode($issuer);
    return 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' . rawurlencode($otpauth);
}

// Audit log bejegyzés írása
function auditLog($db, string $action, string $entityType = null, int $entityId = null, string $detail = null): void {
    try {
        $db->exec("CREATE TABLE IF NOT EXISTS audit_log (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT DEFAULT NULL,
            username VARCHAR(100) DEFAULT NULL,
            action VARCHAR(100) NOT NULL,
            entity_type VARCHAR(50) DEFAULT NULL,
            entity_id INT DEFAULT NULL,
            detail TEXT DEFAULT NULL,
            ip VARCHAR(45) DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $userId   = $_SESSION['admin_id'] ?? null;
        $username = $_SESSION['admin_username'] ?? null;
        $ip       = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? null;
        $db->prepare('INSERT INTO audit_log (user_id, username, action, entity_type, entity_id, detail, ip) VALUES (?,?,?,?,?,?,?)')
           ->execute([$userId, $username, $action, $entityType, $entityId, $detail, $ip]);
    } catch (Exception $e) { /* silent */ }
}

// reCAPTCHA v2
define('RECAPTCHA_SECRET', env('RECAPTCHA_SECRET', ''));

function verifyRecaptcha(?string $token): bool {
    if (empty(RECAPTCHA_SECRET)) {
        error_log('[WARNING] RECAPTCHA_SECRET nincs beállítva — reCAPTCHA ellenőrzés kikapcsolva!');
        return true;
    }
    if (empty($token)) return false;
    $resp = @file_get_contents('https://www.google.com/recaptcha/api/siteverify?secret=' . urlencode(RECAPTCHA_SECRET) . '&response=' . urlencode($token));
    if (!$resp) return false;
    $data = json_decode($resp, true);
    return !empty($data['success']);
}

// Hibajelzés
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    $logDir = __DIR__ . '/../../logs';
    if (!is_dir($logDir)) @mkdir($logDir, 0755, true);
    ini_set('error_log', $logDir . '/php_errors.log');
}

// Session biztonság
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_samesite', 'Strict');
    ini_set('session.use_strict_mode', 1);
    ini_set('session.use_only_cookies', 1);
    // Productionben mindig secure (proxy mögött a HTTPS-jelzés hiányozhat)
    ini_set('session.cookie_secure', ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') || APP_ENV === 'production') ? 1 : 0);
    ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
    session_start();
}

// JSON válasz küldése
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Bemenet sanitizálás
function sanitize($value) {
    return htmlspecialchars(trim((string)$value), ENT_QUOTES, 'UTF-8');
}

// CSV formula injection megelőzése (Excel/Sheets =, +, -, @, tab, CR indítású mezők)
function csvSafe($value): string {
    $v = (string)($value ?? '');
    if ($v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        $v = "'" . $v;
    }
    return $v;
}

// JSON bemenet olvasása + méret limit
function getJsonInput() {
    $raw = file_get_contents('php://input', false, null, 0, 1048576); // max 1MB
    if ($raw === false) return [];
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}
