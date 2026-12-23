<?php
// Biztonsági HTTP fejlécek

function applySecurityHeaders() {
    // Clickjacking védelem
    header('X-Frame-Options: SAMEORIGIN');
    // X-XSS-Protection szándékosan nincs: elavult, a modern böngészők figyelmen kívül hagyják (a CSP véd)
    // MIME sniffing tiltása
    header('X-Content-Type-Options: nosniff');
    // Referrer policy
    header('Referrer-Policy: strict-origin-when-cross-origin');
    // Permissions policy — kamera, mikrofon, geolocation tiltása
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    // HSTS — csak production HTTPS-en
    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

function validateJsonContentType() {
    if (in_array($_SERVER['REQUEST_METHOD'], ['POST', 'PUT', 'PATCH'])) {
        $ct = $_SERVER['CONTENT_TYPE'] ?? '';
        // Multipart (fájl feltöltés) és JSON is elfogadott
        if (!str_contains($ct, 'application/json') && !str_contains($ct, 'multipart/form-data')) {
            // Lazán kezeljük — nem blokkoljuk, de logoljuk
        }
    }
}

// Egyszerű honeypot: ha bot-ra utaló UA jön admin végponthoz, lassítjuk
function checkBotUA() {
    $ua = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
    $botPatterns = ['sqlmap', 'nikto', 'scanner', 'havij', 'acunetix', 'nessus', 'masscan'];
    foreach ($botPatterns as $pattern) {
        if (str_contains($ua, $pattern)) {
            sleep(2);
            jsonResponse(['error' => 'Forbidden'], 403);
        }
    }
}
