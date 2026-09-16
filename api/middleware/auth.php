<?php
// Admin session ellenőrzés

function requireAuth() {
    if (!isset($_SESSION['admin_user_id'])) {
        jsonResponse(['error' => 'Nem jogosult. Kérjük jelentkezzen be'], 401);
    }
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_LIFETIME) {
        session_destroy();
        jsonResponse(['error' => 'Lejárt munkamenet. Kérjük jelentkezzen be újra'], 401);
    }
    $_SESSION['last_activity'] = time();
}

function requireAdmin() {
    requireAuth();
    if (($_SESSION['admin_role'] ?? '') !== 'admin') {
        jsonResponse(['error' => 'Ehhez admin jogosultság szükséges'], 403);
    }
}

function getCurrentUserId() {
    return $_SESSION['admin_user_id'] ?? null;
}

function getCurrentRole() {
    return $_SESSION['admin_role'] ?? 'editor';
}
