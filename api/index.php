<?php
// Fő router — minden API kérés ide fut be
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/middleware/auth.php';
require_once __DIR__ . '/middleware/csrf.php';
require_once __DIR__ . '/middleware/rate_limit.php';
require_once __DIR__ . '/middleware/security.php';
require_once __DIR__ . '/models/Page.php';
require_once __DIR__ . '/models/Section.php';
require_once __DIR__ . '/models/News.php';
require_once __DIR__ . '/models/Settings.php';
require_once __DIR__ . '/models/NavItem.php';
require_once __DIR__ . '/models/Contact.php';
require_once __DIR__ . '/models/Program.php';
require_once __DIR__ . '/models/Report.php';
require_once __DIR__ . '/models/Diary.php';
require_once __DIR__ . '/helpers/mailer.php';
require_once __DIR__ . '/helpers/ImapClient.php';
require_once __DIR__ . '/helpers/SmtpClient.php';
require_once __DIR__ . '/helpers/image_files.php';
require_once __DIR__ . '/helpers/stored_files.php';

// Biztonsági fejlécek minden kérésre
applySecurityHeaders();
checkBotUA();

// CORS — csak engedélyezett originnek
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$allowedOrigins = array_filter([
    'https://www.mintatobbiember.hu',
    APP_ENV === 'development' ? (($_scheme ?? 'http') . '://localhost') : null,
    APP_ENV === 'development' ? 'http://localhost:3000' : null,
    APP_ENV === 'development' ? 'http://localhost/mintatobbilay' : null,
]);
if (in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');
    header('Access-Control-Allow-Credentials: true');
    header('Vary: Origin');
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Globális default rate limit minden kérésre
checkRateLimit('default');

// URL elemzés — base path automatikus felderítése
$requestUri = $_SERVER['REQUEST_URI'];
$scriptDir = dirname($_SERVER['SCRIPT_NAME']); // pl. /api vagy /mintatobbilay/api
$path = parse_url($requestUri, PHP_URL_PATH);
$path = substr($path, strlen(rtrim($scriptDir, '/')));
$path = rtrim($path, '/') ?: '/';
$method = $_SERVER['REQUEST_METHOD'];

// Adatbázis + modellek inicializálás
$db = getDB();

// Lazy migrációk — csendes futtatás, ha az oszlop/tábla még nem létezik.
// Egyszer fut le (jelzőfájl), nem minden kérésnél, így az adatbázis-felhasználónak sem kell folyamatosan DDL-jog.
$_migFlag = sys_get_temp_dir() . '/mte_migrations_v1.flag';
if (!file_exists($_migFlag)) foreach ([
    "CREATE TABLE IF NOT EXISTS newsletter_subscribers (
        id INT PRIMARY KEY AUTO_INCREMENT,
        email VARCHAR(200) NOT NULL UNIQUE,
        name VARCHAR(200) DEFAULT '',
        is_active TINYINT(1) DEFAULT 1,
        unsubscribed_at DATETIME DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS audit_log (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT DEFAULT NULL,
        username VARCHAR(100) DEFAULT NULL,
        action VARCHAR(100) NOT NULL,
        entity_type VARCHAR(50) DEFAULT NULL,
        entity_id INT DEFAULT NULL,
        detail TEXT DEFAULT NULL,
        ip VARCHAR(45) DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS gallery_albums (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(200) NOT NULL,
        slug VARCHAR(200) NOT NULL UNIQUE,
        description TEXT,
        cover_image_url VARCHAR(500) DEFAULT NULL,
        album_order INT NOT NULL DEFAULT 0,
        is_published TINYINT(1) DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS album_images (
        id INT PRIMARY KEY AUTO_INCREMENT,
        album_id INT NOT NULL,
        url VARCHAR(500) NOT NULL,
        caption VARCHAR(300) DEFAULT '',
        img_order INT NOT NULL DEFAULT 0,
        FOREIGN KEY (album_id) REFERENCES gallery_albums(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "ALTER TABLE news ADD COLUMN publish_at DATETIME DEFAULT NULL",
    "ALTER TABLE programs ADD COLUMN publish_at DATETIME DEFAULT NULL",
    "ALTER TABLE admin_users ADD COLUMN totp_secret VARCHAR(64) DEFAULT NULL",
    "ALTER TABLE admin_users ADD COLUMN totp_enabled TINYINT(1) DEFAULT 0",
] as $_migSql) {
    try { $db->exec($_migSql); } catch (PDOException $_e) { /* már létezik */ }
}
if (!file_exists($_migFlag)) @file_put_contents($_migFlag, date('c'));
unset($_migSql, $_e, $_migFlag);

$pageModel = new Page($db);
$sectionModel = new Section($db);
$newsModel = new News($db);
$settingsModel = new Settings($db);
$navModel = new NavItem($db);
$contactModel = new Contact($db);
$programModel = new Program($db);
$reportModel = new Report($db);
$diaryModel = new Diary($db);

// =============================================
// ÚTVONALAK
// =============================================

try {
    // --- NYILVÁNOS VÉGPONTOK ---

    // GET /health — állapotjelző
    if ($method === 'GET' && $path === '/health') {
        try {
            $db->query('SELECT 1');
            $dbOk = true;
        } catch (Exception $e) {
            $dbOk = false;
        }
        $status = $dbOk ? 'ok' : 'degraded';
        http_response_code($dbOk ? 200 : 503);
        jsonResponse(['status' => $status, 'db' => $dbOk, 'ts' => time()]);
    }

    // GET /pages — összes publikált oldal
    if ($method === 'GET' && $path === '/pages') {
        jsonResponse($pageModel->getAll(true));
    }

    // GET /pages/{slug} — egy oldal szekciókkal + blokkokkal
    if ($method === 'GET' && preg_match('#^/pages/([\w-]+)$#', $path, $m)) {
        $page = $pageModel->getBySlug($m[1]);
        if (!$page) jsonResponse(['error' => 'Oldal nem található'], 404);
        jsonResponse($page);
    }

    // GET /news — hírek
    if ($method === 'GET' && $path === '/news') {
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : null;
        jsonResponse($newsModel->getAll(true, $limit));
    }

    // GET /news/{slug} — egy hír
    if ($method === 'GET' && preg_match('#^/news/([\w-]+)$#', $path, $m)) {
        $news = $newsModel->getBySlug($m[1]);
        if (!$news) jsonResponse(['error' => 'Hír nem található'], 404);
        jsonResponse($news);
    }

    // GET /gallery — publikus galéria képek
    if ($method === 'GET' && $path === '/gallery') {
        $stmt = $db->query(
            "SELECT sb.id, sb.content, sb.block_order
             FROM section_blocks sb
             JOIN sections s ON sb.section_id = s.id
             JOIN pages p ON s.page_id = p.id
             WHERE p.slug = 'galeria' AND sb.block_type = 'gallery-image'
             ORDER BY sb.block_order ASC, sb.id ASC"
        );
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $images = array_map(function($r) {
            $c = json_decode($r['content'], true) ?: [];
            return ['id' => (int)$r['id'], 'url' => absoluteUrl($c['url'] ?? null), 'caption' => $c['caption'] ?? ''];
        }, $rows);
        jsonResponse($images);
    }

    // GET /settings — beállítások
    if ($method === 'GET' && $path === '/settings') {
        jsonResponse($settingsModel->getAll());
    }

    // GET /nav — navigáció
    if ($method === 'GET' && $path === '/nav') {
        jsonResponse($navModel->getAll());
    }

    // GET /search?q=... — keresés hírek + programok között
    if ($method === 'GET' && $path === '/search') {
        $q = trim($_GET['q'] ?? '');
        if (strlen($q) < 2) jsonResponse(['news' => [], 'programs' => []]);
        $like = '%' . $q . '%';
        $newsRows = $db->prepare(
            'SELECT id, title, slug, excerpt, date_published FROM news WHERE is_published=1 AND (title LIKE ? OR excerpt LIKE ?) ORDER BY date_published DESC LIMIT 10'
        );
        $newsRows->execute([$like, $like]);
        $progRows = $db->prepare(
            'SELECT id, title, slug, description, date_start FROM programs WHERE is_published=1 AND (title LIKE ? OR description LIKE ?) ORDER BY date_start DESC LIMIT 10'
        );
        $progRows->execute([$like, $like]);
        jsonResponse([
            'news'     => $newsRows->fetchAll(PDO::FETCH_ASSOC),
            'programs' => $progRows->fetchAll(PDO::FETCH_ASSOC),
        ]);
    }

    // GET /reports — publikus beszámolók
    if ($method === 'GET' && $path === '/reports') {
        jsonResponse($reportModel->getAll(true));
    }

    // GET /diary — publikus naplóbejegyzések
    if ($method === 'GET' && $path === '/diary') {
        jsonResponse($diaryModel->getAll(true));
    }

    // GET /programs — publikus programok
    if ($method === 'GET' && $path === '/programs') {
        jsonResponse($programModel->getAll(true));
    }

    // GET /programs/{slug}
    if ($method === 'GET' && preg_match('#^/programs/([\w-]+)$#', $path, $m)) {
        $prog = $programModel->getBySlug($m[1]);
        if (!$prog) jsonResponse(['error' => 'Nem található'], 404);
        jsonResponse($prog);
    }

    // POST /programs/{id}/register — jelentkezés
    if ($method === 'POST' && preg_match('#^/programs/(\d+)/register$#', $path, $m)) {
        checkRateLimit('register');
        $input = getJsonInput();
        if (!verifyRecaptcha($input['recaptcha_token'] ?? null)) jsonResponse(['error' => 'reCAPTCHA ellenőrzés sikertelen'], 400);
        if (empty($input['name']) || empty($input['email'])) jsonResponse(['error' => 'Név és e-mail kötelező'], 400);
        if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) jsonResponse(['error' => 'Érvénytelen e-mail'], 400);
        $result = $programModel->register($m[1], $input);
        if ($result === false) jsonResponse(['error' => 'A program nem fogad jelentkezést'], 400);
        if ($result === 'full') jsonResponse(['error' => 'A program megtelt'], 400);
        $prog = $programModel->getById($m[1]);
        notifyNewRegistration($input, $prog['title'] ?? '');
        auditLog($db, 'program_register', 'program_registrations', $result, ($prog['title'] ?? 'Program ' . $m[1]) . ': ' . $input['name']);
        jsonResponse(['success' => true, 'id' => $result], 201);
    }

    // POST /newsletter — hírlevélfeliratkozás
    if ($method === 'POST' && $path === '/newsletter') {
        checkRateLimit('contact');
        $input = getJsonInput();
        if (!verifyRecaptcha($input['recaptcha_token'] ?? null)) jsonResponse(['error' => 'reCAPTCHA ellenőrzés sikertelen'], 400);
        $email = trim($input['email'] ?? '');
        $name = trim($input['name'] ?? '');
        if (empty($email)) jsonResponse(['error' => 'E-mail cím megadása kötelező'], 400);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonResponse(['error' => 'Érvénytelen e-mail cím'], 400);
        $stmt = $db->prepare('SELECT id, is_active FROM newsletter_subscribers WHERE email = ?');
        $stmt->execute([$email]);
        $existing = $stmt->fetch();
        if ($existing) {
            if ($existing['is_active']) jsonResponse(['success' => true, 'message' => 'Már feliratkoztál!']);
            $db->prepare('UPDATE newsletter_subscribers SET is_active = 1, name = ?, unsubscribed_at = NULL WHERE id = ?')->execute([$name, $existing['id']]);
            jsonResponse(['success' => true, 'message' => 'Sikeresen újra feliratkoztál!']);
        }
        $stmt = $db->prepare('INSERT INTO newsletter_subscribers (email, name) VALUES (?, ?)');
        $stmt->execute([$email, $name]);
        $notifyEmail = getNotifyEmail();
        if ($notifyEmail) {
            $safeName = htmlspecialchars($name, ENT_QUOTES);
            $safeEmail = htmlspecialchars($email, ENT_QUOTES);
            $html = <<<HTML
<!DOCTYPE html><html><body style="font-family:sans-serif;color:#222;max-width:600px;margin:0 auto;">
<h2 style="color:#3061c7;">Új hírlevél feliratkozó</h2>
<table style="width:100%;border-collapse:collapse;">
  <tr><td style="padding:6px 0;font-weight:700;width:100px;">Név:</td><td>$safeName</td></tr>
  <tr><td style="padding:6px 0;font-weight:700;">E-mail:</td><td><a href="mailto:$safeEmail">$safeEmail</a></td></tr>
</table>
<hr style="margin:24px 0;border:none;border-top:1px solid #e5e7eb;">
<p style="font-size:12px;color:#9ca3af;">Ez az e-mail automatikusan lett küldve a weboldal hírlevélfeliratkozásából.</p>
</body></html>
HTML;
            sendMail($notifyEmail, 'Új hírlevél feliratkozó: ' . $email, $html);
        }
        auditLog($db, 'newsletter_subscribe', 'newsletter_subscribers', null, $email);
        jsonResponse(['success' => true, 'message' => 'Sikeresen feliratkoztál a hírlevelünkre!'], 201);
    }

    // POST /newsletter/unsubscribe — leiratkozás
    if ($method === 'POST' && $path === '/newsletter/unsubscribe') {
        checkRateLimit('register');
        $input = getJsonInput();
        if (!verifyRecaptcha($input['recaptcha_token'] ?? null)) jsonResponse(['error' => 'reCAPTCHA ellenőrzés sikertelen'], 400);
        $email = trim($input['email'] ?? '');
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) jsonResponse(['error' => 'Érvénytelen e-mail cím'], 400);
        $stmt = $db->prepare('UPDATE newsletter_subscribers SET is_active = 0, unsubscribed_at = NOW() WHERE email = ? AND is_active = 1');
        $stmt->execute([$email]);
        jsonResponse(['success' => true, 'message' => 'Sikeresen leiratkoztál.']);
    }

    // POST /contact — kapcsolat űrlap
    if ($method === 'POST' && $path === '/contact') {
        checkRateLimit('contact');
        $input = getJsonInput();
        if (!verifyRecaptcha($input['recaptcha_token'] ?? null)) jsonResponse(['error' => 'reCAPTCHA ellenőrzés sikertelen'], 400);
        if (empty($input['name']) || empty($input['email']) || empty($input['message'])) {
            jsonResponse(['error' => 'Név, e-mail és üzenet kötelező'], 400);
        }
        if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
            jsonResponse(['error' => 'Érvénytelen e-mail cím'], 400);
        }
        $id = $contactModel->submit($input);
        notifyNewContact($input);
        auditLog($db, 'contact_submit', 'contact_submissions', $id, $input['email']);
        jsonResponse(['success' => true, 'id' => $id], 201);
    }


    // --- ADMIN VÉGPONTOK (auth szükséges) ---

    // POST /admin/login — bejelentkezés (auth NEM szükséges)
    if ($method === 'POST' && $path === '/admin/login') {
        checkRateLimit('login');
        $input = getJsonInput();
        if (empty($input['username']) || empty($input['password'])) {
            jsonResponse(['error' => 'Felhasználónév és jelszó kötelező'], 400);
        }
        $stmt = $db->prepare('SELECT * FROM admin_users WHERE username = ? LIMIT 1');
        $stmt->execute([$input['username']]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($input['password'], $user['password_hash'])) {
            auditLog($db, 'login_failed', 'admin_users', null, $input['username']);
            jsonResponse(['error' => 'Hibás felhasználónév vagy jelszó'], 401);
        }
        // Session fixation ellen: új session ID a hitelesítés után
        session_regenerate_id(true);
        // Ha 2FA engedélyezve van, ne hozzunk létre teljes sessiont
        if (!empty($user['totp_enabled']) && !empty($user['totp_secret'])) {
            $_SESSION['pending_2fa_user_id']      = $user['id'];
            $_SESSION['pending_2fa_username']     = $user['username'];
            $_SESSION['pending_2fa_display_name'] = $user['display_name'];
            $_SESSION['pending_2fa_role']         = $user['role'] ?? 'editor';
            jsonResponse(['success' => true, 'requires_2fa' => true]);
        }
        $_SESSION['admin_user_id'] = $user['id'];
        $_SESSION['admin_username'] = $user['username'];
        $_SESSION['admin_display_name'] = $user['display_name'];
        $_SESSION['admin_role'] = $user['role'] ?? 'editor';
        $_SESSION['last_activity'] = time();
        auditLog($db, 'login', 'admin_users', $user['id']);
        $csrfToken = generateCsrfToken();
        jsonResponse(['success' => true, 'csrf_token' => $csrfToken, 'user' => ['id' => $user['id'], 'username' => $user['username'], 'display_name' => $user['display_name'], 'role' => $user['role'] ?? 'editor']]);
    }

    // POST /admin/logout — kijelentkezés
    if ($method === 'POST' && $path === '/admin/logout') {
        auditLog($db, 'logout', 'admin_users', $_SESSION['admin_user_id'] ?? null);
        session_destroy();
        jsonResponse(['success' => true]);
    }

    // GET /admin/me — aktuális session ellenőrzés
    if ($method === 'GET' && $path === '/admin/me') {
        if (isset($_SESSION['admin_user_id'])) {
            $csrfToken = generateCsrfToken();
            jsonResponse(['authenticated' => true, 'csrf_token' => $csrfToken, 'username' => $_SESSION['admin_username'], 'display_name' => $_SESSION['admin_display_name'] ?? '', 'role' => $_SESSION['admin_role'] ?? 'editor']);
        }
        jsonResponse(['authenticated' => false]);
    }

    // POST /admin/login/verify-2fa — 2FA ellenőrzés (session-alapú, auth előtt)
    if ($method === 'POST' && $path === '/admin/login/verify-2fa') {
        if (empty($_SESSION['pending_2fa_user_id'])) jsonResponse(['error' => 'Nincs függő 2FA hitelesítés'], 400);
        checkRateLimit('login');
        $input = getJsonInput();
        $code = preg_replace('/\s/', '', $input['code'] ?? '');
        $stmt = $db->prepare('SELECT totp_secret FROM admin_users WHERE id = ? LIMIT 1');
        $stmt->execute([$_SESSION['pending_2fa_user_id']]);
        $row = $stmt->fetch();
        if (!$row || !totpVerify($row['totp_secret'], $code)) {
            auditLog($db, '2fa_failed', 'admin_users', $_SESSION['pending_2fa_user_id']);
            // 5 hibás kód után a függő bejelentkezés megszűnik, újra kell kezdeni jelszóval
            $_SESSION['pending_2fa_fails'] = ($_SESSION['pending_2fa_fails'] ?? 0) + 1;
            if ($_SESSION['pending_2fa_fails'] >= 5) {
                unset($_SESSION['pending_2fa_user_id'], $_SESSION['pending_2fa_username'], $_SESSION['pending_2fa_display_name'], $_SESSION['pending_2fa_role'], $_SESSION['pending_2fa_fails']);
                jsonResponse(['error' => 'Túl sok hibás kód. Jelentkezz be újra.'], 429);
            }
            jsonResponse(['error' => 'Érvénytelen kód'], 401);
        }
        session_regenerate_id(true);
        $_SESSION['admin_user_id']      = $_SESSION['pending_2fa_user_id'];
        $_SESSION['admin_username']     = $_SESSION['pending_2fa_username'];
        $_SESSION['admin_display_name'] = $_SESSION['pending_2fa_display_name'];
        $_SESSION['admin_role']         = $_SESSION['pending_2fa_role'];
        $_SESSION['last_activity']      = time();
        unset($_SESSION['pending_2fa_user_id'], $_SESSION['pending_2fa_username'], $_SESSION['pending_2fa_display_name'], $_SESSION['pending_2fa_role'], $_SESSION['pending_2fa_fails']);
        auditLog($db, 'login', 'admin_users', $_SESSION['admin_user_id']);
        $csrfToken = generateCsrfToken();
        jsonResponse(['success' => true, 'csrf_token' => $csrfToken]);
    }

    // Innentől auth + CSRF kötelező (mutáló metódusokhoz)
    if (strpos($path, '/admin/') === 0) {
        requireAuth();
        if (in_array($method, ['POST', 'PUT', 'DELETE'])) {
            verifyCsrfToken();
        }
    }

    // --- ADMIN: OLDALAK (csak admin) ---
    if ($method === 'GET' && $path === '/admin/pages') {
        requireAdmin();
        $pages = $pageModel->getAll(false);
        foreach ($pages as &$p) {
            $stmt = $db->prepare('SELECT COUNT(*) as cnt FROM sections WHERE page_id = ?');
            $stmt->execute([$p['id']]);
            $p['section_count'] = (int)$stmt->fetch()['cnt'];
        }
        unset($p);
        jsonResponse($pages);
    }

    if ($method === 'GET' && preg_match('#^/admin/pages/(\d+)$#', $path, $m)) {
        requireAdmin();
        $page = $pageModel->getById($m[1]);
        if (!$page) jsonResponse(['error' => 'Oldal nem található'], 404);
        jsonResponse($page);
    }

    if ($method === 'POST' && $path === '/admin/pages') {
        requireAdmin();
        $input = getJsonInput();
        if (empty($input['slug']) || empty($input['title'])) {
            jsonResponse(['error' => 'Slug és cím kötelező'], 400);
        }
        $id = $pageModel->create($input);
        auditLog($db, 'create', 'pages', $id, $input['title']);
        jsonResponse(['success' => true, 'id' => $id], 201);
    }

    if ($method === 'PUT' && preg_match('#^/admin/pages/(\d+)$#', $path, $m)) {
        requireAdmin();
        $input = getJsonInput();
        $pageModel->update($m[1], $input);
        auditLog($db, 'update', 'pages', (int)$m[1], $input['title'] ?? null);
        jsonResponse(['success' => true]);
    }

    if ($method === 'DELETE' && preg_match('#^/admin/pages/(\d+)$#', $path, $m)) {
        requireAdmin();
        $pageModel->delete($m[1]);
        auditLog($db, 'delete', 'pages', (int)$m[1]);
        jsonResponse(['success' => true]);
    }

    // --- ADMIN: SZEKCIÓK ---
    if ($method === 'POST' && $path === '/admin/sections') {
        $input = getJsonInput();
        if (empty($input['page_id']) || empty($input['section_type'])) {
            jsonResponse(['error' => 'page_id és section_type kötelező'], 400);
        }
        $id = $sectionModel->create($input);
        auditLog($db, 'create', 'sections', $id, $input['section_type'] ?? null);
        jsonResponse(['success' => true, 'id' => $id], 201);
    }

    if ($method === 'PUT' && preg_match('#^/admin/sections/(\d+)$#', $path, $m)) {
        $input = getJsonInput();
        $sectionModel->update($m[1], $input);
        auditLog($db, 'update', 'sections', (int)$m[1]);
        jsonResponse(['success' => true]);
    }

    if ($method === 'DELETE' && preg_match('#^/admin/sections/(\d+)$#', $path, $m)) {
        $sectionModel->delete($m[1]);
        auditLog($db, 'delete', 'sections', (int)$m[1]);
        jsonResponse(['success' => true]);
    }

    // --- ADMIN: BLOKKOK ---
    if ($method === 'POST' && $path === '/admin/blocks') {
        $input = getJsonInput();
        if (empty($input['section_id'])) {
            jsonResponse(['error' => 'section_id kötelező'], 400);
        }
        $id = $sectionModel->createBlock($input);
        auditLog($db, 'create', 'section_blocks', $id);
        jsonResponse(['success' => true, 'id' => $id], 201);
    }

    if ($method === 'PUT' && preg_match('#^/admin/blocks/(\d+)$#', $path, $m)) {
        $input = getJsonInput();
        $sectionModel->updateBlock($m[1], $input);
        auditLog($db, 'update', 'section_blocks', (int)$m[1]);
        jsonResponse(['success' => true]);
    }

    if ($method === 'DELETE' && preg_match('#^/admin/blocks/(\d+)$#', $path, $m)) {
        $sectionModel->deleteBlock($m[1]);
        auditLog($db, 'delete', 'section_blocks', (int)$m[1]);
        jsonResponse(['success' => true]);
    }

    // --- ADMIN: SORREND ---
    if ($method === 'PUT' && $path === '/admin/reorder') {
        $input = getJsonInput();
        if (isset($input['sections'])) {
            $sectionModel->reorder($input['sections']);
        }
        if (isset($input['blocks'])) {
            $sectionModel->reorderBlocks($input['blocks']);
        }
        if (isset($input['nav'])) {
            $navModel->reorder($input['nav']);
        }
        $reordered = [];
        if (isset($input['sections'])) $reordered[] = 'sections';
        if (isset($input['blocks'])) $reordered[] = 'blocks';
        if (isset($input['nav'])) $reordered[] = 'nav';
        auditLog($db, 'reorder', null, null, implode(', ', $reordered));
        jsonResponse(['success' => true]);
    }

    // --- ADMIN: HÍREK ---
    if ($method === 'GET' && $path === '/admin/news') {
        jsonResponse($newsModel->getAll(false));
    }

    if ($method === 'GET' && preg_match('#^/admin/news/(\d+)$#', $path, $m)) {
        $news = $newsModel->getById($m[1]);
        if (!$news) jsonResponse(['error' => 'Hír nem található'], 404);
        jsonResponse($news);
    }

    if ($method === 'POST' && $path === '/admin/news') {
        $input = getJsonInput();
        if (empty($input['title'])) jsonResponse(['error' => 'Cím kötelező'], 400);
        if (empty($input['slug'])) $input['slug'] = slugify($input['title']);
        $id = $newsModel->create($input);
        auditLog($db, 'create', 'news', $id, $input['title']);
        jsonResponse(['success' => true, 'id' => $id], 201);
    }

    if ($method === 'PUT' && preg_match('#^/admin/news/(\d+)$#', $path, $m)) {
        $input = getJsonInput();
        $newsModel->update($m[1], $input);
        auditLog($db, 'update', 'news', (int)$m[1], $input['title'] ?? null);
        jsonResponse(['success' => true]);
    }

    if ($method === 'DELETE' && preg_match('#^/admin/news/(\d+)$#', $path, $m)) {
        $newsModel->delete($m[1]);
        auditLog($db, 'delete', 'news', (int)$m[1]);
        jsonResponse(['success' => true]);
    }

    // POST /admin/news/{id}/clone — hír másolása
    if ($method === 'POST' && preg_match('#^/admin/news/(\d+)/clone$#', $path, $m)) {
        $original = $newsModel->getById($m[1]);
        if (!$original) jsonResponse(['error' => 'Hír nem található'], 404);
        $baseSlug = $original['slug'] . '-masolas';
        $slug = $baseSlug;
        $i = 1;
        $slugCheckStmt = $db->prepare('SELECT id FROM news WHERE slug = ?');
        while (true) {
            $slugCheckStmt->execute([$slug]);
            if (!$slugCheckStmt->fetch()) break;
            $slug = $baseSlug . '-' . $i++;
        }
        $id = $newsModel->create([
            'title'         => $original['title'] . ' (másolat)',
            'slug'          => $slug,
            'excerpt'       => $original['excerpt'] ?? '',
            'body'          => $original['body'] ?? '',
            'date_published'=> $original['date_published'] ?? date('Y-m-d'),
            'category'      => $original['category'],
            'color_variant' => $original['color_variant'],
            'image_url'     => $original['image_url'] ?? null,
            'is_published'  => 0,
        ]);
        auditLog($db, 'clone', 'news', $id, 'Másolat: ' . $original['title']);
        jsonResponse(['success' => true, 'id' => $id], 201);
    }

    // GET /admin/news/{id}/images
    if ($method === 'GET' && preg_match('#^/admin/news/(\d+)/images$#', $path, $m)) {
        jsonResponse($newsModel->getImages($m[1]));
    }

    // POST /admin/news/{id}/images
    if ($method === 'POST' && preg_match('#^/admin/news/(\d+)/images$#', $path, $m)) {
        $input = getJsonInput();
        if (empty($input['url'])) jsonResponse(['error' => 'url kötelező'], 400);
        $id = $newsModel->addImage($m[1], $input['url'], $input['caption'] ?? '');
        auditLog($db, 'add_image', 'news_images', $id, 'News ID: ' . $m[1]);
        jsonResponse(['success' => true, 'id' => $id], 201);
    }

    // PUT /admin/news-images/{id}
    if ($method === 'PUT' && preg_match('#^/admin/news-images/(\d+)$#', $path, $m)) {
        $input = getJsonInput();
        $newsModel->updateImage($m[1], $input['caption'] ?? '');
        auditLog($db, 'update', 'news_images', (int)$m[1]);
        jsonResponse(['success' => true]);
    }

    // DELETE /admin/news-images/{id}
    if ($method === 'DELETE' && preg_match('#^/admin/news-images/(\d+)$#', $path, $m)) {
        $newsModel->deleteImage($m[1]);
        auditLog($db, 'delete', 'news_images', (int)$m[1]);
        jsonResponse(['success' => true]);
    }

    // PUT /admin/news/{id}/images/reorder
    if ($method === 'PUT' && preg_match('#^/admin/news/(\d+)/images/reorder$#', $path, $m)) {
        $input = getJsonInput();
        if (!isset($input['ids']) || !is_array($input['ids'])) jsonResponse(['error' => 'ids szükséges'], 400);
        $newsModel->reorderImages($input['ids']);
        auditLog($db, 'reorder', 'news_images', null, 'News ID: ' . $m[1]);
        jsonResponse(['success' => true]);
    }

    // --- ADMIN: BEÁLLÍTÁSOK ---
    if ($method === 'GET' && $path === '/admin/settings') {
        requireAdmin();
        jsonResponse($settingsModel->getAll());
    }

    if ($method === 'PUT' && $path === '/admin/settings') {
        requireAdmin();
        $input = getJsonInput();
        $settingsModel->batchUpdate($input);
        auditLog($db, 'update', 'settings', null, 'Beállítások mentése');
        jsonResponse(['success' => true]);
    }

    // --- ADMIN: NAVIGÁCIÓ ---
    if ($method === 'GET' && $path === '/admin/nav') {
        requireAdmin();
        jsonResponse($navModel->getAllAdmin());
    }

    if ($method === 'POST' && $path === '/admin/nav') {
        requireAdmin();
        $input = getJsonInput();
        if (empty($input['label']) || empty($input['url'])) {
            jsonResponse(['error' => 'label és url kötelező'], 400);
        }
        $id = $navModel->create($input);
        auditLog($db, 'create', 'nav_items', $id, $input['label']);
        jsonResponse(['success' => true, 'id' => $id], 201);
    }

    if ($method === 'PUT' && preg_match('#^/admin/nav/(\d+)$#', $path, $m)) {
        requireAdmin();
        $input = getJsonInput();
        $navModel->update($m[1], $input);
        auditLog($db, 'update', 'nav_items', (int)$m[1], $input['label'] ?? null);
        jsonResponse(['success' => true]);
    }

    if ($method === 'DELETE' && preg_match('#^/admin/nav/(\d+)$#', $path, $m)) {
        requireAdmin();
        $navModel->delete($m[1]);
        auditLog($db, 'delete', 'nav_items', (int)$m[1]);
        jsonResponse(['success' => true]);
    }

    if ($method === 'PUT' && $path === '/admin/nav/reorder') {
        requireAdmin();
        $input = getJsonInput();
        if (empty($input['ids']) || !is_array($input['ids'])) jsonResponse(['error' => 'ids kötelező'], 400);
        $stmt = $db->prepare('UPDATE nav_items SET menu_order = ? WHERE id = ?');
        foreach ($input['ids'] as $order => $id) {
            $stmt->execute([$order, $id]);
        }
        auditLog($db, 'reorder', 'nav_items');
        jsonResponse(['success' => true]);
    }

    // --- ADMIN: KAPCSOLAT ÜZENETEK ---
    if ($method === 'GET' && $path === '/admin/contact') {
        jsonResponse($contactModel->getAll());
    }

    if ($method === 'PUT' && preg_match('#^/admin/contact/(\d+)/read$#', $path, $m)) {
        $contactModel->markRead($m[1]);
        auditLog($db, 'mark_read', 'contact_submissions', (int)$m[1]);
        jsonResponse(['success' => true]);
    }

    if ($method === 'DELETE' && preg_match('#^/admin/contact/(\d+)$#', $path, $m)) {
        $contactModel->delete($m[1]);
        auditLog($db, 'delete', 'contact_submissions', (int)$m[1]);
        jsonResponse(['success' => true]);
    }

    // --- ADMIN: HÍRLEVÉL FELIRATKOZÓK ---
    if ($method === 'GET' && $path === '/admin/newsletter') {
        requireAdmin();
        $search = trim($_GET['search'] ?? '');
        if ($search) {
            $like = '%' . $search . '%';
            $stmt = $db->prepare('SELECT * FROM newsletter_subscribers WHERE email LIKE ? OR name LIKE ? ORDER BY created_at DESC');
            $stmt->execute([$like, $like]);
        } else {
            $stmt = $db->query('SELECT * FROM newsletter_subscribers ORDER BY created_at DESC');
        }
        $subscribers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $active = count(array_filter($subscribers, fn($s) => $s['is_active']));
        jsonResponse(['subscribers' => $subscribers, 'total' => count($subscribers), 'active' => $active]);
    }

    if ($method === 'DELETE' && preg_match('#^/admin/newsletter/(\d+)$#', $path, $m)) {
        $db->prepare('DELETE FROM newsletter_subscribers WHERE id = ?')->execute([$m[1]]);
        auditLog($db, 'delete', 'newsletter_subscribers', (int)$m[1]);
        jsonResponse(['success' => true]);
    }

    if ($method === 'GET' && $path === '/admin/newsletter/export') {
        requireAdmin();
        $stmt = $db->query('SELECT email, name, is_active, created_at FROM newsletter_subscribers ORDER BY created_at DESC');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="feliratkozok.csv"');
        header('Cache-Control: no-cache, no-store');
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        fputcsv($out, ['E-mail', 'Név', 'Aktív', 'Feliratkozás dátuma'], ';');
        foreach ($rows as $r) {
            fputcsv($out, array_map('csvSafe', [$r['email'], $r['name'], $r['is_active'] ? 'Igen' : 'Nem', $r['created_at']]), ';');
        }
        fclose($out);
        exit;
    }

    // --- ADMIN: POSTAFIÓK (IMAP) ---
    // GET /admin/mailbox — emailek listázása
    if ($method === 'GET' && $path === '/admin/mailbox') {
        requireAdmin();
        $folder = preg_replace('/[\x00-\x1f\x7f]+/', '', (string)($_GET['folder'] ?? 'INBOX')) ?: 'INBOX';
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = min(50, max(10, (int)($_GET['perPage'] ?? 20)));
        $search = trim(preg_replace('/[\x00-\x1f\x7f]+/', ' ', (string)($_GET['search'] ?? '')));
        $unseen = isset($_GET['unseen']) && $_GET['unseen'] === '1';

        if (!env('IMAP_HOST')) jsonResponse(['error' => 'IMAP nincs konfigurálva'], 500);

        $imap = new ImapClient(env('IMAP_HOST'), (int)env('IMAP_PORT', '993'));
        try {
            $imap->connect();
            $imap->login(env('IMAP_USER'), env('IMAP_PASS'));
            $folderInfo = $imap->selectFolder($folder);

            $criteria = 'ALL';
            if ($unseen) $criteria = 'UNSEEN';
            if ($search) {
                $safeSearch = addcslashes($search, '"\\');
                $criteria = 'OR FROM "' . $safeSearch . '" SUBJECT "' . $safeSearch . '"';
                if ($unseen) $criteria = 'UNSEEN ' . $criteria;
            }

            $uids = $imap->search($criteria);
            $total = count($uids);
            $uids = array_reverse($uids);
            $pagedUids = array_slice($uids, ($page - 1) * $perPage, $perPage);

            $emails = [];
            if (!empty($pagedUids)) {
                $emails = $imap->fetchHeaders($pagedUids);
            }

            $imap->logout();

            jsonResponse([
                'emails' => $emails,
                'total' => $total,
                'page' => $page,
                'perPage' => $perPage,
                'folder' => $folderInfo,
            ]);
        } catch (Exception $e) {
            @$imap->logout();
            jsonResponse(['error' => 'IMAP hiba: ' . $e->getMessage()], 500);
        }
    }

    // GET /admin/mailbox/{uid} — egy email olvasása
    if ($method === 'GET' && preg_match('#^/admin/mailbox/(\d+)$#', $path, $m)) {
        requireAdmin();
        $uid = (int)$m[1];

        if (!env('IMAP_HOST')) jsonResponse(['error' => 'IMAP nincs konfigurálva'], 500);

        $imap = new ImapClient(env('IMAP_HOST'), (int)env('IMAP_PORT', '993'));
        try {
            $imap->connect();
            $imap->login(env('IMAP_USER'), env('IMAP_PASS'));
            $imap->selectFolder('INBOX');

            $email = $imap->fetchBody($uid);
            $imap->logout();

            if (!$email) jsonResponse(['error' => 'E-mail nem található'], 404);
            jsonResponse($email);
        } catch (Exception $e) {
            @$imap->logout();
            jsonResponse(['error' => 'IMAP hiba: ' . $e->getMessage()], 500);
        }
    }

    // POST /admin/mailbox/{uid}/reply — válasz küldése
    if ($method === 'POST' && preg_match('#^/admin/mailbox/(\d+)/reply$#', $path, $m)) {
        requireAdmin();
        $input = getJsonInput();

        if (empty($input['body'])) jsonResponse(['error' => 'Üzenet szövege kötelező'], 400);
        if (empty($input['to'])) jsonResponse(['error' => 'Címzett kötelező'], 400);
        if (!filter_var($input['to'], FILTER_VALIDATE_EMAIL)) jsonResponse(['error' => 'Érvénytelen e-mail cím'], 400);

        if (!env('SMTP_HOST')) jsonResponse(['error' => 'SMTP nincs konfigurálva'], 500);

        $smtp = new SmtpClient(env('SMTP_HOST'), (int)env('SMTP_PORT', '465'));
        try {
            $smtp->connect();
            $smtp->sendWithAuth(
                env('SMTP_USER'),
                env('SMTP_PASS'),
                env('SMTP_USER'),
                $input['to'],
                'Re: ' . ($input['subject'] ?? ''),
                $input['body'],
                env('MAIL_FROM_NAME', 'Mint a többi ember Alapítvány'),
                $input['in_reply_to'] ?? ''
            );
            $smtp->quit();

            auditLog($db, 'email_reply', 'mailbox', null, 'Reply to: ' . $input['to']);
            jsonResponse(['success' => true]);
        } catch (Exception $e) {
            @$smtp->quit();
            jsonResponse(['error' => 'SMTP hiba: ' . $e->getMessage()], 500);
        }
    }

    // PUT /admin/mailbox/{uid}/read — olvasottnak jelölés
    if ($method === 'PUT' && preg_match('#^/admin/mailbox/(\d+)/read$#', $path, $m)) {
        requireAdmin();
        $uid = (int)$m[1];

        if (!env('IMAP_HOST')) jsonResponse(['error' => 'IMAP nincs konfigurálva'], 500);

        $imap = new ImapClient(env('IMAP_HOST'), (int)env('IMAP_PORT', '993'));
        try {
            $imap->connect();
            $imap->login(env('IMAP_USER'), env('IMAP_PASS'));
            $imap->selectFolder('INBOX');
            $imap->setFlags($uid, '\\Seen');
            $imap->logout();
            jsonResponse(['success' => true]);
        } catch (Exception $e) {
            @$imap->logout();
            jsonResponse(['error' => 'IMAP hiba: ' . $e->getMessage()], 500);
        }
    }

    // DELETE /admin/mailbox/{uid} — email törlése
    if ($method === 'DELETE' && preg_match('#^/admin/mailbox/(\d+)$#', $path, $m)) {
        requireAdmin();
        $uid = (int)$m[1];

        if (!env('IMAP_HOST')) jsonResponse(['error' => 'IMAP nincs konfigurálva'], 500);

        $imap = new ImapClient(env('IMAP_HOST'), (int)env('IMAP_PORT', '993'));
        try {
            $imap->connect();
            $imap->login(env('IMAP_USER'), env('IMAP_PASS'));
            $imap->selectFolder('INBOX');
            $imap->delete($uid);
            $imap->logout();

            auditLog($db, 'email_delete', 'mailbox', $uid);
            jsonResponse(['success' => true]);
        } catch (Exception $e) {
            @$imap->logout();
            jsonResponse(['error' => 'IMAP hiba: ' . $e->getMessage()], 500);
        }
    }


    // --- PUBLIKUS: ALBUM VÉGPONTOK ---

    // GET /gallery/albums — publikus albumlista (csak publikált)
    if ($method === 'GET' && $path === '/gallery/albums') {
        ensureAlbumTables($db);
        try {
            $stmt = $db->query(
                "SELECT id, name, slug, description, cover_image_url, album_order,
                        (SELECT COUNT(*) FROM album_images WHERE album_id = gallery_albums.id) AS image_count
                 FROM gallery_albums WHERE is_published = 1
                 ORDER BY album_order ASC, id ASC"
            );
            $albums = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            jsonResponse([]);
        }
        foreach ($albums as &$a) {
            $a['id'] = (int)$a['id'];
            $a['album_order'] = (int)$a['album_order'];
            $a['image_count'] = (int)$a['image_count'];
            if ($a['cover_image_url']) $a['cover_image_url'] = absoluteUrl($a['cover_image_url']);
        }
        unset($a);
        jsonResponse($albums);
    }

    // GET /gallery/albums/{slug} — egy album képeivel
    if ($method === 'GET' && preg_match('#^/gallery/albums/([\w-]+)$#', $path, $m)) {
        ensureAlbumTables($db);
        try {
            $stmt = $db->prepare("SELECT * FROM gallery_albums WHERE slug = ? AND is_published = 1 LIMIT 1");
            $stmt->execute([$m[1]]);
            $album = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            jsonResponse(['error' => 'Album nem található'], 404);
        }
        if (!$album) jsonResponse(['error' => 'Album nem található'], 404);
        $album['id'] = (int)$album['id'];
        if ($album['cover_image_url']) $album['cover_image_url'] = absoluteUrl($album['cover_image_url']);
        $imgStmt = $db->prepare(
            "SELECT id, url, caption, img_order FROM album_images WHERE album_id = ? ORDER BY img_order ASC, id ASC"
        );
        $imgStmt->execute([$album['id']]);
        $images = $imgStmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($images as &$img) {
            $img['id'] = (int)$img['id'];
            $img['img_order'] = (int)$img['img_order'];
            $img['url'] = absoluteUrl($img['url']);
        }
        unset($img);
        $album['images'] = $images;
        jsonResponse($album);
    }

    // --- ADMIN: GALÉRIA ---

    // GET /admin/gallery — összes galéria kép
    if ($method === 'GET' && $path === '/admin/gallery') {
        $sectionId = getGallerySectionId($db, $pageModel, $sectionModel);
        $stmt = $db->prepare(
            "SELECT id, content, block_order FROM section_blocks WHERE section_id = ? AND block_type = 'gallery-image' ORDER BY block_order ASC, id ASC"
        );
        $stmt->execute([$sectionId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $images = array_map(function($r) {
            $c = json_decode($r['content'], true) ?: [];
            return ['id' => (int)$r['id'], 'url' => $c['url'] ?? '', 'caption' => $c['caption'] ?? '', 'order' => (int)$r['block_order']];
        }, $rows);
        jsonResponse($images);
    }

    // POST /admin/gallery — új kép hozzáadása (feltöltés után)
    if ($method === 'POST' && $path === '/admin/gallery') {
        $input = getJsonInput();
        if (empty($input['url'])) jsonResponse(['error' => 'url kötelező'], 400);
        $sectionId = getGallerySectionId($db, $pageModel, $sectionModel);
        $stmt = $db->prepare("SELECT COUNT(*) FROM section_blocks WHERE section_id = ?");
        $stmt->execute([$sectionId]);
        $count = (int)$stmt->fetchColumn();
        $id = $sectionModel->createBlock([
            'section_id' => $sectionId,
            'block_type' => 'gallery-image',
            'block_order' => $count,
            'content' => ['url' => $input['url'], 'caption' => $input['caption'] ?? ''],
        ]);
        auditLog($db, 'create', 'gallery', $id);
        jsonResponse(['success' => true, 'id' => $id], 201);
    }

    // PUT /admin/gallery/{id} — felirat szerkesztése
    if ($method === 'PUT' && preg_match('#^/admin/gallery/(\d+)$#', $path, $m)) {
        $input = getJsonInput();
        $stmt = $db->prepare("SELECT content FROM section_blocks WHERE id = ?");
        $stmt->execute([$m[1]]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) jsonResponse(['error' => 'Nem található'], 404);
        $content = json_decode($row['content'], true) ?: [];
        if (isset($input['caption'])) $content['caption'] = $input['caption'];
        $sectionModel->updateBlock($m[1], ['content' => $content]);
        auditLog($db, 'update', 'gallery', (int)$m[1]);
        jsonResponse(['success' => true]);
    }

    // DELETE /admin/gallery/{id} — kép törlése
    if ($method === 'DELETE' && preg_match('#^/admin/gallery/(\d+)$#', $path, $m)) {
        $sectionModel->deleteBlock($m[1]);
        auditLog($db, 'delete', 'gallery', (int)$m[1]);
        jsonResponse(['success' => true]);
    }

    // PUT /admin/gallery/reorder — sorrend mentése
    if ($method === 'PUT' && $path === '/admin/gallery/reorder') {
        $input = getJsonInput();
        if (!isset($input['ids']) || !is_array($input['ids'])) jsonResponse(['error' => 'ids tömb szükséges'], 400);
        $sectionModel->reorderBlocks($input['ids']);
        auditLog($db, 'reorder', 'gallery');
        jsonResponse(['success' => true]);
    }

    // --- ADMIN: GALÉRIA ALBUMOK ---

    // GET /admin/gallery/albums — összes album
    if ($method === 'GET' && $path === '/admin/gallery/albums') {
        ensureAlbumTables($db);
        $stmt = $db->query(
            "SELECT ga.id, ga.name, ga.slug, ga.description, ga.cover_image_url, ga.album_order, ga.is_published, ga.created_at,
                    (SELECT COUNT(*) FROM album_images ai WHERE ai.album_id = ga.id) AS image_count
             FROM gallery_albums ga ORDER BY ga.album_order ASC, ga.id ASC"
        );
        $albums = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($albums as &$a) {
            $a['id'] = (int)$a['id'];
            $a['album_order'] = (int)$a['album_order'];
            $a['image_count'] = (int)$a['image_count'];
            $a['is_published'] = (bool)$a['is_published'];
            if ($a['cover_image_url']) $a['cover_image_url'] = absoluteUrl($a['cover_image_url']);
        }
        unset($a);
        jsonResponse($albums);
    }

    // POST /admin/gallery/albums — új album
    if ($method === 'POST' && $path === '/admin/gallery/albums') {
        ensureAlbumTables($db);
        $input = getJsonInput();
        if (empty($input['name'])) jsonResponse(['error' => 'Név kötelező'], 400);
        $slug = !empty($input['slug']) ? $input['slug'] : slugify($input['name']);
        // Egyedi slug biztosítása
        $baseSlug = $slug;
        $i = 2;
        while (true) {
            $chk = $db->prepare('SELECT id FROM gallery_albums WHERE slug = ?');
            $chk->execute([$slug]);
            if (!$chk->fetch()) break;
            $slug = $baseSlug . '-' . $i++;
        }
        $stmt = $db->prepare(
            "INSERT INTO gallery_albums (name, slug, description, cover_image_url, album_order, is_published)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $input['name'],
            $slug,
            $input['description'] ?? '',
            $input['cover_image_url'] ?? null,
            $input['album_order'] ?? 0,
            isset($input['is_published']) ? (int)(bool)$input['is_published'] : 1,
        ]);
        $id = (int)$db->lastInsertId();
        auditLog($db, 'create', 'gallery_albums', $id, $input['name']);
        jsonResponse(['success' => true, 'id' => $id, 'slug' => $slug], 201);
    }

    // GET /admin/gallery/albums/{id} — egy album részletei + képei
    if ($method === 'GET' && preg_match('#^/admin/gallery/albums/(\d+)$#', $path, $m)) {
        ensureAlbumTables($db);
        $stmt = $db->prepare("SELECT * FROM gallery_albums WHERE id = ? LIMIT 1");
        $stmt->execute([$m[1]]);
        $album = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$album) jsonResponse(['error' => 'Album nem található'], 404);
        $album['id'] = (int)$album['id'];
        $album['is_published'] = (bool)$album['is_published'];
        if ($album['cover_image_url']) $album['cover_image_url'] = absoluteUrl($album['cover_image_url']);
        $imgStmt = $db->prepare(
            "SELECT id, url, caption, img_order FROM album_images WHERE album_id = ? ORDER BY img_order ASC, id ASC"
        );
        $imgStmt->execute([$album['id']]);
        $images = $imgStmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($images as &$img) {
            $img['id'] = (int)$img['id'];
            $img['url'] = absoluteUrl($img['url']);
        }
        unset($img);
        $album['images'] = $images;
        jsonResponse($album);
    }

    // PUT /admin/gallery/albums/{id} — album szerkesztése
    if ($method === 'PUT' && preg_match('#^/admin/gallery/albums/(\d+)$#', $path, $m)) {
        ensureAlbumTables($db);
        $input = getJsonInput();
        $fields = []; $params = [];
        if (isset($input['name']))            { $fields[] = 'name = ?';             $params[] = $input['name']; }
        if (isset($input['description']))     { $fields[] = 'description = ?';      $params[] = $input['description']; }
        if (isset($input['cover_image_url'])) { $fields[] = 'cover_image_url = ?';  $params[] = $input['cover_image_url'] ?: null; }
        if (isset($input['is_published']))    { $fields[] = 'is_published = ?';     $params[] = (int)(bool)$input['is_published']; }
        if (isset($input['album_order']))     { $fields[] = 'album_order = ?';      $params[] = (int)$input['album_order']; }
        if (empty($fields)) jsonResponse(['error' => 'Nincs módosítandó adat'], 400);
        $params[] = $m[1];
        $db->prepare('UPDATE gallery_albums SET ' . implode(', ', $fields) . ' WHERE id = ?')->execute($params);
        auditLog($db, 'update', 'gallery_albums', (int)$m[1], $input['name'] ?? null);
        jsonResponse(['success' => true]);
    }

    // DELETE /admin/gallery/albums/{id} — album törlése (képekkel együtt, CASCADE)
    if ($method === 'DELETE' && preg_match('#^/admin/gallery/albums/(\d+)$#', $path, $m)) {
        ensureAlbumTables($db);
        // Az album képeinek URL-jei (borítóval együtt) a törlés előtt, hogy a fájlokat utána eltávolíthassuk
        $urlStmt = $db->prepare('SELECT url FROM album_images WHERE album_id = ?');
        $urlStmt->execute([$m[1]]);
        $fileUrls = $urlStmt->fetchAll(PDO::FETCH_COLUMN);
        $coverStmt = $db->prepare('SELECT cover_image_url FROM gallery_albums WHERE id = ? LIMIT 1');
        $coverStmt->execute([$m[1]]);
        if ($coverUrl = $coverStmt->fetchColumn()) $fileUrls[] = $coverUrl;
        $db->prepare('DELETE FROM album_images WHERE album_id = ?')->execute([$m[1]]);
        $db->prepare('DELETE FROM gallery_albums WHERE id = ?')->execute([$m[1]]);
        $filesDeleted = 0;
        foreach (array_unique($fileUrls) as $fu) {
            if (deleteImageFileIfUnused($db, $fu)) $filesDeleted++;
        }
        auditLog($db, 'delete', 'gallery_albums', (int)$m[1], "törölt fájlok: $filesDeleted");
        jsonResponse(['success' => true, 'files_deleted' => $filesDeleted]);
    }

    // PUT /admin/gallery/albums/reorder — albumok sorrendje
    if ($method === 'PUT' && $path === '/admin/gallery/albums/reorder') {
        ensureAlbumTables($db);
        $input = getJsonInput();
        if (!isset($input['ids']) || !is_array($input['ids'])) jsonResponse(['error' => 'ids tömb szükséges'], 400);
        $stmt = $db->prepare('UPDATE gallery_albums SET album_order = ? WHERE id = ?');
        foreach ($input['ids'] as $order => $id) {
            $stmt->execute([$order, (int)$id]);
        }
        auditLog($db, 'reorder', 'gallery_albums');
        jsonResponse(['success' => true]);
    }

    // POST /admin/gallery/albums/{id}/images — kép hozzáadása albumhoz
    if ($method === 'POST' && preg_match('#^/admin/gallery/albums/(\d+)/images$#', $path, $m)) {
        ensureAlbumTables($db);
        $input = getJsonInput();
        if (empty($input['url'])) jsonResponse(['error' => 'url kötelező'], 400);
        $stmt = $db->prepare('SELECT id FROM gallery_albums WHERE id = ? LIMIT 1');
        $stmt->execute([$m[1]]);
        if (!$stmt->fetch()) jsonResponse(['error' => 'Album nem található'], 404);
        $cntStmt = $db->prepare('SELECT COUNT(*) FROM album_images WHERE album_id = ?');
        $cntStmt->execute([$m[1]]);
        $order = (int)$cntStmt->fetchColumn();
        $ins = $db->prepare('INSERT INTO album_images (album_id, url, caption, img_order) VALUES (?, ?, ?, ?)');
        $ins->execute([$m[1], $input['url'], $input['caption'] ?? '', $order]);
        $id = (int)$db->lastInsertId();
        // Borítókép beállítása ha még nincs
        $db->prepare(
            "UPDATE gallery_albums SET cover_image_url = ? WHERE id = ? AND (cover_image_url IS NULL OR cover_image_url = '')"
        )->execute([$input['url'], $m[1]]);
        auditLog($db, 'create', 'album_images', $id, 'Album ID: ' . $m[1]);
        jsonResponse(['success' => true, 'id' => $id], 201);
    }

    // PUT /admin/gallery/album-images/{id} — kép feliratának szerkesztése
    if ($method === 'PUT' && preg_match('#^/admin/gallery/album-images/(\d+)$#', $path, $m)) {
        ensureAlbumTables($db);
        $input = getJsonInput();
        $stmt = $db->prepare('SELECT id FROM album_images WHERE id = ? LIMIT 1');
        $stmt->execute([$m[1]]);
        if (!$stmt->fetch()) jsonResponse(['error' => 'Kép nem található'], 404);
        $db->prepare('UPDATE album_images SET caption = ? WHERE id = ?')->execute([$input['caption'] ?? '', $m[1]]);
        auditLog($db, 'update', 'album_images', (int)$m[1]);
        jsonResponse(['success' => true]);
    }

    // DELETE /admin/gallery/album-images/{id} — kép törlése albumból
    if ($method === 'DELETE' && preg_match('#^/admin/gallery/album-images/(\d+)$#', $path, $m)) {
        ensureAlbumTables($db);
        $imgStmt = $db->prepare('SELECT album_id, url FROM album_images WHERE id = ? LIMIT 1');
        $imgStmt->execute([$m[1]]);
        $img = $imgStmt->fetch();
        $db->prepare('DELETE FROM album_images WHERE id = ?')->execute([$m[1]]);
        $result = ['success' => true];
        if ($img) {
            // Ha a törölt kép volt a borító, a következő kép (vagy NULL) lesz az új borító
            $covStmt = $db->prepare('SELECT cover_image_url FROM gallery_albums WHERE id = ? LIMIT 1');
            $covStmt->execute([$img['album_id']]);
            $cover = $covStmt->fetchColumn();
            // relatív és abszolút URL is ugyanarra a képre mutathat -> összehasonlítás előtt normalizáljuk
            if ($cover && absoluteUrl($cover) === absoluteUrl($img['url'])) {
                $nextStmt = $db->prepare('SELECT url FROM album_images WHERE album_id = ? ORDER BY img_order ASC, id ASC LIMIT 1');
                $nextStmt->execute([$img['album_id']]);
                $next = $nextStmt->fetchColumn() ?: null;
                $db->prepare('UPDATE gallery_albums SET cover_image_url = ? WHERE id = ?')->execute([$next, $img['album_id']]);
                $result['cover_image_url'] = $next ? absoluteUrl($next) : null;
            }
        }
        // Képfájl törlése a lemezről, ha máshol nem használják
        $result['file_deleted'] = $img ? deleteImageFileIfUnused($db, $img['url']) : false;
        auditLog($db, 'delete', 'album_images', (int)$m[1]);
        jsonResponse($result);
    }

    // PUT /admin/gallery/albums/{id}/images/reorder — képek sorrendje albumban
    if ($method === 'PUT' && preg_match('#^/admin/gallery/albums/(\d+)/images/reorder$#', $path, $m)) {
        ensureAlbumTables($db);
        $input = getJsonInput();
        if (!isset($input['ids']) || !is_array($input['ids'])) jsonResponse(['error' => 'ids tömb szükséges'], 400);
        $stmt = $db->prepare('UPDATE album_images SET img_order = ? WHERE id = ? AND album_id = ?');
        foreach ($input['ids'] as $order => $id) {
            $stmt->execute([$order, (int)$id, (int)$m[1]]);
        }
        auditLog($db, 'reorder', 'album_images', null, 'Album ID: ' . $m[1]);
        jsonResponse(['success' => true]);
    }

    // --- ADMIN: PROGRAMOK ---
    if ($method === 'GET' && $path === '/admin/programs') {
        jsonResponse($programModel->getAll(false));
    }

    if ($method === 'GET' && preg_match('#^/admin/programs/(\d+)$#', $path, $m)) {
        $prog = $programModel->getById($m[1]);
        if (!$prog) jsonResponse(['error' => 'Nem található'], 404);
        jsonResponse($prog);
    }

    if ($method === 'POST' && $path === '/admin/programs') {
        $input = getJsonInput();
        if (empty($input['title'])) jsonResponse(['error' => 'Cím kötelező'], 400);
        $id = $programModel->create($input);
        auditLog($db, 'create', 'programs', $id, $input['title']);
        jsonResponse(['success' => true, 'id' => $id], 201);
    }

    if ($method === 'PUT' && preg_match('#^/admin/programs/(\d+)$#', $path, $m)) {
        $input = getJsonInput();
        $programModel->update($m[1], $input);
        auditLog($db, 'update', 'programs', (int)$m[1], $input['title'] ?? null);
        jsonResponse(['success' => true]);
    }

    if ($method === 'DELETE' && preg_match('#^/admin/programs/(\d+)$#', $path, $m)) {
        $programModel->delete($m[1]);
        auditLog($db, 'delete', 'programs', (int)$m[1]);
        jsonResponse(['success' => true]);
    }

    // GET /admin/programs/{id}/registrations
    if ($method === 'GET' && preg_match('#^/admin/programs/(\d+)/registrations$#', $path, $m)) {
        jsonResponse($programModel->getRegistrations($m[1]));
    }

    // GET /admin/registrations — összes jelentkezés
    if ($method === 'GET' && $path === '/admin/registrations') {
        jsonResponse($programModel->getRegistrations());
    }

    if ($method === 'PUT' && preg_match('#^/admin/registrations/(\d+)/read$#', $path, $m)) {
        $programModel->markRead($m[1]);
        auditLog($db, 'mark_read', 'program_registrations', (int)$m[1]);
        jsonResponse(['success' => true]);
    }

    if ($method === 'DELETE' && preg_match('#^/admin/registrations/(\d+)$#', $path, $m)) {
        $programModel->deleteRegistration($m[1]);
        auditLog($db, 'delete', 'program_registrations', (int)$m[1]);
        jsonResponse(['success' => true]);
    }

    // GET /admin/registrations/export — CSV letöltés
    if ($method === 'GET' && $path === '/admin/registrations/export') {
        requireAdmin();
        $programId = isset($_GET['program_id']) ? (int)$_GET['program_id'] : null;
        $regs = $programModel->getRegistrations($programId ?: null);
        $filename = $programId ? 'jelentkezesek_program_' . $programId . '.csv' : 'jelentkezesek_osszes.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-cache, no-store');
        echo "\xEF\xBB\xBF"; // UTF-8 BOM for Excel
        $out = fopen('php://output', 'w');
        fputcsv($out, ['ID', 'Név', 'E-mail', 'Telefon', 'Program', 'Üzenet', 'Dátum', 'Olvasott'], ';');
        foreach ($regs as $r) {
            fputcsv($out, array_map('csvSafe', [
                $r['id'],
                $r['name'],
                $r['email'],
                $r['phone'] ?? '',
                $r['program_title'],
                $r['message'] ?? '',
                $r['created_at'] ?? '',
                $r['is_read'] ? 'Igen' : 'Nem',
            ]), ';');
        }
        fclose($out);
        exit;
    }

    // --- ADMIN: BESZÁMOLÓK ---
    if ($method === 'GET' && $path === '/admin/reports') {
        jsonResponse($reportModel->getAll());
    }

    if ($method === 'POST' && $path === '/admin/reports') {
        $input = getJsonInput();
        if (empty($input['title']) || empty($input['year']) || empty($input['file_url'])) {
            jsonResponse(['error' => 'Cím, év és fájl kötelező'], 400);
        }
        $fileName = storedDocName($input['file_url'], 'reports', ['pdf']);
        if (!$fileName) jsonResponse(['error' => 'Érvénytelen fájl (csak a feltöltött PDF használható)'], 400);
        $input['file_url'] = '/reports/' . $fileName;
        $id = $reportModel->create($input);
        auditLog($db, 'create', 'reports', $id, $input['title']);
        jsonResponse(['success' => true, 'id' => $id], 201);
    }

    if ($method === 'PUT' && preg_match('#^/admin/reports/(\d+)$#', $path, $m)) {
        $input = getJsonInput();
        if (array_key_exists('file_url', $input)) {
            $fileName = storedDocName($input['file_url'], 'reports', ['pdf']);
            if (!$fileName) jsonResponse(['error' => 'Érvénytelen fájl (csak a feltöltött PDF használható)'], 400);
            $input['file_url'] = '/reports/' . $fileName;
        }
        $reportModel->update($m[1], $input);
        auditLog($db, 'update', 'reports', (int)$m[1], $input['title'] ?? null);
        jsonResponse(['success' => true]);
    }

    if ($method === 'DELETE' && preg_match('#^/admin/reports/(\d+)$#', $path, $m)) {
        $r = $reportModel->getById($m[1]);
        $reportModel->delete($m[1]);
        // A PDF a lemezről is törlődik, ha más beszámoló már nem hivatkozik rá
        if ($r) deleteStoredDoc($db, $r['file_url'], 'reports', ['pdf'], 'reports');
        auditLog($db, 'delete', 'reports', (int)$m[1]);
        jsonResponse(['success' => true]);
    }

    // PDF feltöltés
    if ($method === 'POST' && $path === '/admin/upload-pdf') {
        if (empty($_FILES['pdf']) || !is_uploaded_file($_FILES['pdf']['tmp_name'])) jsonResponse(['error' => 'Nincs fájl'], 400);
        $file = $_FILES['pdf'];
        if ($file['error'] !== UPLOAD_ERR_OK) jsonResponse(['error' => 'Feltöltési hiba'], 400);
        if ($file['size'] > 20 * 1024 * 1024) jsonResponse(['error' => 'Max 20MB'], 400);
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        if ($mime !== 'application/pdf') jsonResponse(['error' => 'Csak PDF fájl engedélyezett'], 400);
        $filename = 'report_' . bin2hex(random_bytes(8)) . '.pdf';
        $uploadDir = __DIR__ . '/../public/reports/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        if (!move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) jsonResponse(['error' => 'Mentési hiba'], 500);
        chmod($uploadDir . $filename, 0644);
        auditLog($db, 'upload', 'reports', null, $filename);
        jsonResponse(['success' => true, 'url' => absoluteUrl('/reports/' . $filename), 'size' => $file['size']], 201);
    }

    // --- ADMIN: NAPLÓ ---
    if ($method === 'GET' && $path === '/admin/diary') {
        jsonResponse($diaryModel->getAll());
    }

    if ($method === 'POST' && $path === '/admin/diary') {
        $input = getJsonInput();
        if (empty($input['title']) || empty($input['year']) || empty($input['file_url'])) {
            jsonResponse(['error' => 'Cím, év és fájl kötelező'], 400);
        }
        $fileName = storedDocName($input['file_url'], 'diary', ['docx', 'doc']);
        if (!$fileName) jsonResponse(['error' => 'Érvénytelen fájl (csak a feltöltött DOC/DOCX használható)'], 400);
        $input['file_url'] = '/diary/' . $fileName;
        $id = $diaryModel->create($input);
        auditLog($db, 'create', 'diary_entries', $id, $input['title']);
        jsonResponse(['success' => true, 'id' => $id], 201);
    }

    if ($method === 'PUT' && preg_match('#^/admin/diary/(\d+)$#', $path, $m)) {
        $input = getJsonInput();
        if (array_key_exists('file_url', $input)) {
            $fileName = storedDocName($input['file_url'], 'diary', ['docx', 'doc']);
            if (!$fileName) jsonResponse(['error' => 'Érvénytelen fájl (csak a feltöltött DOC/DOCX használható)'], 400);
            $input['file_url'] = '/diary/' . $fileName;
        }
        $diaryModel->update($m[1], $input);
        auditLog($db, 'update', 'diary_entries', (int)$m[1], $input['title'] ?? null);
        jsonResponse(['success' => true]);
    }

    if ($method === 'DELETE' && preg_match('#^/admin/diary/(\d+)$#', $path, $m)) {
        $r = $diaryModel->getById($m[1]);
        $diaryModel->delete($m[1]);
        if ($r) deleteStoredDoc($db, $r['file_url'], 'diary', ['docx', 'doc'], 'diary_entries');
        auditLog($db, 'delete', 'diary_entries', (int)$m[1]);
        jsonResponse(['success' => true]);
    }

    // GET /diary-file?id= — publikus DOCX fájl kiszolgálása (CORS proxy)
    if ($method === 'GET' && $path === '/diary-file') {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if ($id <= 0) jsonResponse(['error' => 'Hiányzó ID'], 400);
        $entry = $diaryModel->getById($id);
        if (!$entry || !$entry['is_published']) jsonResponse(['error' => 'Nem található'], 404);
        // Csak a public/diary/ mappán belüli, érvényes nevű fájl szolgálható ki (path traversal ellen)
        $docName  = storedDocName($entry['file_url'], 'diary', ['docx', 'doc']);
        $filePath = $docName ? storedDocPath($docName, 'diary') : null;
        if (!$filePath) jsonResponse(['error' => 'Fájl nem található'], 404);
        $mime = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
        if (str_ends_with(strtolower($filePath), '.doc')) $mime = 'application/msword';
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($filePath));
        header('Cache-Control: public, max-age=3600');
        header('Access-Control-Allow-Origin: *');
        readfile($filePath);
        exit;
    }

    // DOCX feltöltés
    if ($method === 'POST' && $path === '/admin/upload-docx') {
        if (empty($_FILES['docx']) || !is_uploaded_file($_FILES['docx']['tmp_name'])) jsonResponse(['error' => 'Nincs fájl'], 400);
        $file = $_FILES['docx'];
        if ($file['error'] !== UPLOAD_ERR_OK) jsonResponse(['error' => 'Feltöltési hiba'], 400);
        if ($file['size'] > 20 * 1024 * 1024) jsonResponse(['error' => 'Max 20MB'], 400);
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['docx', 'doc'], true)) jsonResponse(['error' => 'Csak DOC és DOCX fájl engedélyezett'], 400);
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        $allowedMimes = [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/msword',
            'application/zip',
        ];
        if (!in_array($mime, $allowedMimes, true)) jsonResponse(['error' => 'Érvénytelen fájlformátum'], 400);
        $filename = 'diary_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $uploadDir = __DIR__ . '/../public/diary/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        if (!move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) jsonResponse(['error' => 'Mentési hiba'], 500);
        chmod($uploadDir . $filename, 0644);
        auditLog($db, 'upload', 'diary_entries', null, $filename);
        jsonResponse(['success' => true, 'url' => absoluteUrl('/diary/' . $filename), 'size' => $file['size']], 201);
    }

    // --- ADMIN: 2FA ---
    // GET /admin/2fa/setup — új TOTP secret generálása (saját felhasználóhoz)
    if ($method === 'GET' && $path === '/admin/2fa/setup') {
        $secret = totpGenerateSecret();
        $_SESSION['pending_totp_secret'] = $secret;
        $qrUrl = totpQrUrl($secret, $_SESSION['admin_username'] ?? 'admin');
        jsonResponse(['secret' => $secret, 'qr_url' => $qrUrl]);
    }

    // POST /admin/2fa/enable — 2FA bekapcsolása a generált secrettel + kód ellenőrzés
    if ($method === 'POST' && $path === '/admin/2fa/enable') {
        $input = getJsonInput();
        $secret = $_SESSION['pending_totp_secret'] ?? '';
        $code   = preg_replace('/\s/', '', $input['code'] ?? '');
        if (!$secret) jsonResponse(['error' => 'Nincs generált secret. Töltsd újra a beállítást.'], 400);
        if (!totpVerify($secret, $code)) jsonResponse(['error' => 'Érvénytelen kód. Ellenőrizd az alkalmazást'], 400);
        $userId = $_SESSION['admin_user_id'];
        $db->prepare('UPDATE admin_users SET totp_secret = ?, totp_enabled = 1 WHERE id = ?')->execute([$secret, $userId]);
        unset($_SESSION['pending_totp_secret']);
        auditLog($db, '2fa_enabled', 'admin_users', $userId);
        jsonResponse(['success' => true]);
    }

    // POST /admin/2fa/disable — 2FA kikapcsolása jelszóval megerősítve
    if ($method === 'POST' && $path === '/admin/2fa/disable') {
        $input = getJsonInput();
        $userId = $_SESSION['admin_user_id'];
        $stmt = $db->prepare('SELECT password_hash FROM admin_users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        if (!$row || !password_verify($input['password'] ?? '', $row['password_hash'])) {
            jsonResponse(['error' => 'Hibás jelszó'], 401);
        }
        $db->prepare('UPDATE admin_users SET totp_secret = NULL, totp_enabled = 0 WHERE id = ?')->execute([$userId]);
        auditLog($db, '2fa_disabled', 'admin_users', $userId);
        jsonResponse(['success' => true]);
    }

    // GET /admin/2fa/status — saját 2FA állapot
    if ($method === 'GET' && $path === '/admin/2fa/status') {
        $stmt = $db->prepare('SELECT totp_enabled FROM admin_users WHERE id = ? LIMIT 1');
        $stmt->execute([$_SESSION['admin_user_id']]);
        $row = $stmt->fetch();
        jsonResponse(['enabled' => !empty($row['totp_enabled'])]);
    }

    // GET /admin/profile — saját profil lekérdezése
    if ($method === 'GET' && $path === '/admin/profile') {
        $stmt = $db->prepare('SELECT id, username, display_name, email, role, created_at FROM admin_users WHERE id = ? LIMIT 1');
        $stmt->execute([$_SESSION['admin_user_id']]);
        $user = $stmt->fetch();
        if (!$user) jsonResponse(['error' => 'Felhasználó nem található'], 404);
        jsonResponse($user);
    }

    // PUT /admin/profile — saját profil módosítása
    if ($method === 'PUT' && $path === '/admin/profile') {
        $input = getJsonInput();
        $userId = $_SESSION['admin_user_id'];

        $updates = [];
        $params = [];

        if (isset($input['display_name'])) {
            $updates[] = 'display_name = ?';
            $params[] = trim($input['display_name']) ?: $_SESSION['admin_username'];
        }
        if (isset($input['email'])) {
            $updates[] = 'email = ?';
            $params[] = trim($input['email']);
        }
        if (!empty($input['new_password'])) {
            if (empty($input['current_password'])) {
                jsonResponse(['error' => 'A jelenlegi jelszó megadása kötelező'], 400);
            }
            $stmt = $db->prepare('SELECT password_hash FROM admin_users WHERE id = ?');
            $stmt->execute([$userId]);
            $row = $stmt->fetch();
            if (!$row || !password_verify($input['current_password'], $row['password_hash'])) {
                jsonResponse(['error' => 'Hibás jelenlegi jelszó'], 400);
            }
            if (strlen($input['new_password']) < 8) {
                jsonResponse(['error' => 'Az új jelszónak legalább 8 karakter hosszúnak kell lennie'], 400);
            }
            $updates[] = 'password_hash = ?';
            $params[] = password_hash($input['new_password'], PASSWORD_DEFAULT);
        }

        if (empty($updates)) jsonResponse(['error' => 'Nincs módosítandó adat'], 400);

        $params[] = $userId;
        $db->prepare('UPDATE admin_users SET ' . implode(', ', $updates) . ' WHERE id = ?')->execute($params);

        // Session frissítés
        if (isset($input['display_name'])) $_SESSION['admin_display_name'] = trim($input['display_name']) ?: $_SESSION['admin_username'];

        auditLog($db, 'update', 'admin_users', $userId, 'Profil módosítás');
        jsonResponse(['success' => true]);
    }

    // --- ADMIN: FELHASZNÁLÓK (csak admin) ---
    if ($method === 'GET' && $path === '/admin/users') {
        requireAdmin();
        $users = $db->query('SELECT id, username, display_name, role, created_at FROM admin_users ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
        jsonResponse($users);
    }

    if ($method === 'POST' && $path === '/admin/users') {
        requireAdmin();
        $input = getJsonInput();
        if (empty($input['username']) || empty($input['password'])) jsonResponse(['error' => 'Felhasználónév és jelszó kötelező'], 400);
        if (strlen($input['password']) < 8) jsonResponse(['error' => 'A jelszónak legalább 8 karakter hosszúnak kell lennie'], 400);
        $exists = $db->prepare('SELECT id FROM admin_users WHERE username = ?');
        $exists->execute([$input['username']]);
        if ($exists->fetch()) jsonResponse(['error' => 'Ez a felhasználónév már foglalt'], 409);
        $hash = password_hash($input['password'], PASSWORD_DEFAULT);
        $stmt = $db->prepare('INSERT INTO admin_users (username, password_hash, display_name, role) VALUES (?, ?, ?, ?)');
        $stmt->execute([
            $input['username'],
            $hash,
            $input['display_name'] ?? $input['username'],
            in_array($input['role'] ?? '', ['admin', 'editor']) ? $input['role'] : 'editor',
        ]);
        $newId = $db->lastInsertId();
        auditLog($db, 'create', 'admin_users', $newId, $input['username']);
        jsonResponse(['success' => true, 'id' => $newId], 201);
    }

    if ($method === 'PUT' && preg_match('#^/admin/users/(\d+)$#', $path, $m)) {
        requireAdmin();
        $input = getJsonInput();
        $fields = []; $values = [];
        if (!empty($input['display_name'])) { $fields[] = 'display_name = ?'; $values[] = $input['display_name']; }
        if (!empty($input['role']) && in_array($input['role'], ['admin', 'editor'])) { $fields[] = 'role = ?'; $values[] = $input['role']; }
        if (!empty($input['password'])) {
            if (strlen($input['password']) < 8) jsonResponse(['error' => 'A jelszónak legalább 8 karakter hosszúnak kell lennie'], 400);
            $fields[] = 'password_hash = ?'; $values[] = password_hash($input['password'], PASSWORD_DEFAULT);
        }
        if (empty($fields)) jsonResponse(['error' => 'Nincs módosítandó adat'], 400);
        $values[] = $m[1];
        $db->prepare('UPDATE admin_users SET ' . implode(', ', $fields) . ' WHERE id = ?')->execute($values);
        auditLog($db, 'update', 'admin_users', (int)$m[1], implode(', ', $fields));
        jsonResponse(['success' => true]);
    }

    if ($method === 'DELETE' && preg_match('#^/admin/users/(\d+)$#', $path, $m)) {
        requireAdmin();
        if ((int)$m[1] === getCurrentUserId()) jsonResponse(['error' => 'Saját magadat nem törölheted'], 400);
        $db->prepare('DELETE FROM admin_users WHERE id = ?')->execute([$m[1]]);
        auditLog($db, 'delete', 'admin_users', (int)$m[1]);
        jsonResponse(['success' => true]);
    }

    // POST /admin/migrate — adatbázis migráció futtatása (csak admin)
    if ($method === 'POST' && $path === '/admin/migrate') {
        requireAdmin();
        $results = [];
        $queries = [
            'gallery_albums' => "CREATE TABLE IF NOT EXISTS gallery_albums (
                id INT PRIMARY KEY AUTO_INCREMENT,
                name VARCHAR(200) NOT NULL,
                slug VARCHAR(200) NOT NULL UNIQUE,
                description TEXT,
                cover_image_url VARCHAR(500) DEFAULT NULL,
                album_order INT NOT NULL DEFAULT 0,
                is_published TINYINT(1) DEFAULT 1,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            'album_images' => "CREATE TABLE IF NOT EXISTS album_images (
                id INT PRIMARY KEY AUTO_INCREMENT,
                album_id INT NOT NULL,
                url VARCHAR(500) NOT NULL,
                caption VARCHAR(500) DEFAULT '',
                img_order INT NOT NULL DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (album_id) REFERENCES gallery_albums(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        ];
        foreach ($queries as $name => $sql) {
            try {
                $db->exec($sql);
                $results[$name] = 'ok';
            } catch (Exception $e) {
                $results[$name] = 'error: ' . $e->getMessage();
            }
        }
        auditLog($db, 'migrate', 'database', null, implode(', ', array_keys($queries)));
        jsonResponse(['success' => true, 'results' => $results]);
    }

    // --- ADMIN: AUDIT LOG ---
    if ($method === 'GET' && $path === '/admin/audit-log') {
        requireAdmin();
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
            $limit  = min((int)($_GET['limit'] ?? 100), 500);
            $offset = (int)($_GET['offset'] ?? 0);
            $rows = $db->prepare('SELECT * FROM audit_log ORDER BY created_at DESC LIMIT ? OFFSET ?');
            $rows->execute([$limit, $offset]);
            $total = $db->query('SELECT COUNT(*) FROM audit_log')->fetchColumn();
            jsonResponse(['rows' => $rows->fetchAll(PDO::FETCH_ASSOC), 'total' => (int)$total]);
        } catch (Exception $e) {
            error_log('[audit-log] ' . $e->getMessage());
            jsonResponse(['error' => APP_ENV === 'development' ? $e->getMessage() : 'Szerver hiba'], 500);
        }
    }

    if ($method === 'DELETE' && $path === '/admin/audit-log') {
        requireAdmin();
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
        $db->exec('DELETE FROM audit_log WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)');
        auditLog($db, 'purge', 'audit_log', null, '90 napnál régebbi bejegyzések törölve');
        jsonResponse(['success' => true]);
    }

    // --- ADMIN: KÉP FELTÖLTÉS ---
    if ($method === 'POST' && $path === '/admin/upload') {
        checkRateLimit('upload');
        if (empty($_FILES['image']) || !is_uploaded_file($_FILES['image']['tmp_name'])) {
            jsonResponse(['error' => 'Nincs fájl'], 400);
        }
        $file = $_FILES['image'];
        if ($file['error'] !== UPLOAD_ERR_OK) jsonResponse(['error' => 'Feltöltési hiba'], 400);
        if ($file['size'] > MAX_UPLOAD_SIZE) {
            jsonResponse(['error' => 'Túl nagy fájl (max 5MB)'], 400);
        }
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $allowedExts  = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (!in_array($mime, $allowedMimes, true)) {
            jsonResponse(['error' => 'Csak JPG, PNG, GIF, WebP engedélyezett'], 400);
        }
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExts, true)) {
            jsonResponse(['error' => 'Érvénytelen fájlkiterjesztés'], 400);
        }
        $uploadDir = __DIR__ . '/../public/images/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        // Fájlnév generálás: slug-alapú vagy eredeti név tisztítva
        $slugParam = $_POST['slug'] ?? '';
        if ($slugParam) {
            $basename = sanitizeFilename($slugParam);
        } else {
            $origName = pathinfo($file['name'], PATHINFO_FILENAME);
            $basename = sanitizeFilename($origName);
        }
        if ($basename === '') $basename = 'kep';

        $targetExt = ($mime === 'image/gif') ? 'gif' : 'webp';
        $filename = $basename . '.' . $targetExt;
        // Ha már létezik, számot fűzünk hozzá
        $counter = 2;
        while (file_exists($uploadDir . $filename)) {
            $filename = $basename . '-' . $counter . '.' . $targetExt;
            $counter++;
        }

        // GIF marad GIF (animáció), minden más → WebP
        if ($mime === 'image/gif') {
            if (!move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) jsonResponse(['error' => 'Mentési hiba'], 500);
        } else {
            $destPath = $uploadDir . $filename;
            $img = match($mime) {
                'image/jpeg' => imagecreatefromjpeg($file['tmp_name']),
                'image/png'  => imagecreatefrompng($file['tmp_name']),
                'image/webp' => imagecreatefromwebp($file['tmp_name']),
                default      => null,
            };
            if (!$img) jsonResponse(['error' => 'Képfeldolgozási hiba'], 500);
            $origW = imagesx($img);
            $origH = imagesy($img);
            $maxW = 1200;
            if ($origW > $maxW) {
                $newW = $maxW;
                $newH = (int)round($origH * $maxW / $origW);
                $resized = imagecreatetruecolor($newW, $newH);
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
                imagecopyresampled($resized, $img, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
                imagedestroy($img);
                $img = $resized;
            } elseif ($mime === 'image/png') {
                imagepalettetotruecolor($img);
                imagealphablending($img, true);
                imagesavealpha($img, true);
            }
            if (!imagewebp($img, $destPath, 82)) {
                imagedestroy($img);
                jsonResponse(['error' => 'WebP konverzió sikertelen'], 500);
            }
            imagedestroy($img);
        }
        chmod($uploadDir . $filename, 0644);
        auditLog($db, 'upload', 'images', null, $filename);
        jsonResponse(['success' => true, 'url' => absoluteUrl('/images/' . $filename)], 201);
    }

    // --- ADOMÁNY / SIMPLEPAY ---

    // POST /donate/start — fizetés indítása
    if ($method === 'POST' && $path === '/donate/start') {
        checkRateLimit('contact');
        require_once __DIR__ . '/helpers/SimplePay.php';

        $input = getJsonInput();

        $amount = (int)($input['amount'] ?? 0);
        $name   = trim($input['name'] ?? '');
        $email  = trim($input['email'] ?? '');
        $type   = $input['type'] ?? 'one-time'; // 'one-time' | 'recurring'

        if ($amount < 100)                              jsonResponse(['error' => 'Minimum összeg 100 Ft'], 400);
        if (empty($name))                              jsonResponse(['error' => 'Név megadása kötelező'], 400);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonResponse(['error' => 'Érvénytelen e-mail cím'], 400);

        $sp = new SimplePay(
            env('SIMPLEPAY_MERCHANT_ID'),
            env('SIMPLEPAY_SECRET_KEY'),
            env('SIMPLEPAY_SANDBOX', '1') === '1'
        );

        $orderRef = 'MTE-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(5)));

        try {
            $resp = $sp->startPayment([
                'amount'    => $amount,
                'name'      => $name,
                'email'     => $email,
                'order_ref' => $orderRef,
                'recurring' => $type === 'recurring',
                'city'      => $input['city'] ?? 'Budapest',
                'zip'       => $input['zip'] ?? '1000',
                'address'   => $input['address'] ?? '-',
            ]);
        } catch (Exception $e) {
            error_log('[SimplePay] ' . $e->getMessage());
            jsonResponse(['error' => 'Fizetési rendszer elérhetetlen, kérjük próbálja újra'], 500);
        }

        if (empty($resp['paymentUrl'])) {
            error_log('[SimplePay] Nincs paymentUrl: ' . json_encode($resp));
            jsonResponse(['error' => 'Fizetés indítása sikertelen'], 500);
        }

        // Tranzakció mentése
        try {
            $db->exec("CREATE TABLE IF NOT EXISTS donations (
                id INT PRIMARY KEY AUTO_INCREMENT,
                order_ref VARCHAR(50) NOT NULL UNIQUE,
                simplepay_id VARCHAR(50) DEFAULT NULL,
                amount INT NOT NULL,
                donor_name VARCHAR(200) NOT NULL,
                donor_email VARCHAR(200) NOT NULL,
                type VARCHAR(20) NOT NULL DEFAULT 'one-time',
                status VARCHAR(20) NOT NULL DEFAULT 'pending',
                ip VARCHAR(45) DEFAULT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $db->prepare('INSERT INTO donations (order_ref, amount, donor_name, donor_email, type, ip) VALUES (?,?,?,?,?,?)')
               ->execute([
                   $orderRef,
                   $amount,
                   $name,
                   $email,
                   $type,
                   getClientIp(),
               ]);
        } catch (Exception $e) {
            error_log('[Donations DB] ' . $e->getMessage());
        }

        jsonResponse(['paymentUrl' => $resp['paymentUrl'], 'orderRef' => $orderRef]);
    }

    // GET /donate/confirm — visszairányítás után státusz ellenőrzés
    if ($method === 'GET' && $path === '/donate/confirm') {
        require_once __DIR__ . '/helpers/SimplePay.php';

        $sp = new SimplePay(
            env('SIMPLEPAY_MERCHANT_ID'),
            env('SIMPLEPAY_SECRET_KEY'),
            env('SIMPLEPAY_SANDBOX', '1') === '1'
        );

        $data  = $sp->verifyReturn($_GET);
        $event = $data['e'] ?? '';

        // Státusz frissítése
        $status = match($event) {
            'SUCCESS' => 'success',
            'FAIL'    => 'failed',
            'CANCEL'  => 'cancelled',
            'TIMEOUT' => 'timeout',
            default   => 'unknown',
        };

        // Aláírás nélküli (hamisított) visszatérési adat nem írhatja át az adomány státuszát
        $validSig = !empty($data['_valid_signature']);
        if (!$validSig) $status = 'unknown';
        if ($validSig && !empty($data['o'])) {
            try {
                $db->prepare('UPDATE donations SET status = ?, simplepay_id = ? WHERE order_ref = ?')
                   ->execute([$status, $data['t'] ?? null, $data['o']]);
            } catch (Exception $e) { /* silent */ }
        }

        jsonResponse([
            'status'    => $status,
            'valid'     => $validSig,
            'orderRef'  => $validSig ? ($data['o'] ?? null) : null,
            'amount'    => $validSig ? ($data['m'] ?? null) : null,
        ]);
    }

    // POST /donate/ipn — SimplePay IPN webhook
    if ($method === 'POST' && $path === '/donate/ipn') {
        require_once __DIR__ . '/helpers/SimplePay.php';

        $body = file_get_contents('php://input');
        $sig  = $_SERVER['HTTP_SIGNATURE'] ?? '';

        $sp = new SimplePay(
            env('SIMPLEPAY_MERCHANT_ID'),
            env('SIMPLEPAY_SECRET_KEY'),
            env('SIMPLEPAY_SANDBOX', '1') === '1'
        );

        if (!$sp->verifyIpn($body, $sig)) {
            http_response_code(400);
            echo json_encode(['receiveDate' => date('c')]);
            exit;
        }

        $data     = json_decode($body, true) ?? [];
        $orderRef = $data['orderRef'] ?? '';
        $event    = $data['e'] ?? $data['type'] ?? '';

        $status = match($event) {
            'PAYMENT_CONFIRMED', 'SUCCESS' => 'success',
            'PAYMENT_FAILED', 'FAIL'       => 'failed',
            default                         => 'unknown',
        };

        if ($orderRef) {
            try {
                $db->prepare('UPDATE donations SET status = ?, simplepay_id = ? WHERE order_ref = ?')
                   ->execute([$status, $data['transactionId'] ?? null, $orderRef]);
            } catch (Exception $e) { /* silent */ }
        }

        http_response_code(200);
        echo json_encode(['receiveDate' => date('c')]);
        exit;
    }

    // GET /admin/donations — adományok listája
    if ($method === 'GET' && $path === '/admin/donations') {
        requireAdmin();
        try {
            $db->exec("CREATE TABLE IF NOT EXISTS donations (
                id INT PRIMARY KEY AUTO_INCREMENT,
                order_ref VARCHAR(50) NOT NULL UNIQUE,
                simplepay_id VARCHAR(50) DEFAULT NULL,
                amount INT NOT NULL,
                donor_name VARCHAR(200) NOT NULL,
                donor_email VARCHAR(200) NOT NULL,
                type VARCHAR(20) NOT NULL DEFAULT 'one-time',
                status VARCHAR(20) NOT NULL DEFAULT 'pending',
                ip VARCHAR(45) DEFAULT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $rows = $db->query('SELECT * FROM donations ORDER BY created_at DESC LIMIT 200')->fetchAll(PDO::FETCH_ASSOC);
            jsonResponse($rows);
        } catch (Exception $e) {
            jsonResponse(['error' => $e->getMessage()], 500);
        }
    }

    // Nem található végpont
    jsonResponse(['error' => 'Végpont nem található: ' . $path], 404);

} catch (Throwable $e) {
    error_log('[API Error] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    $msg = APP_ENV === 'development' ? $e->getMessage() : 'Szerver hiba';
    jsonResponse(['error' => $msg], 500);
}

// Segédfüggvény: szövegből slug
function slugify($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    return strtolower($text);
}

// Helper: galéria oldal + szekció ID lekérése/létrehozása
function getGallerySectionId($db, $pageModel, $sectionModel) {
    $page = $pageModel->getBySlug('galeria');
    if (!$page) {
        $pageId = $pageModel->create(['slug' => 'galeria', 'title' => 'Galéria', 'meta_description' => 'Képgaléria', 'is_published' => 1]);
        $sectionId = $sectionModel->create(['page_id' => $pageId, 'section_type' => 'gallery', 'section_order' => 0, 'settings' => ['title' => 'Galéria', 'tag' => 'Képek']]);
    } else {
        $stmt = $db->prepare("SELECT id FROM sections WHERE page_id = ? AND section_type = 'gallery' LIMIT 1");
        $stmt->execute([$page['id']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $sectionId = $row['id'];
        } else {
            $sectionId = $sectionModel->create(['page_id' => $page['id'], 'section_type' => 'gallery', 'section_order' => 0, 'settings' => ['title' => 'Galéria', 'tag' => 'Képek']]);
        }
    }
    return $sectionId;
}

// Helper: album táblák létrehozása ha nem léteznek
function ensureAlbumTables($db) {
    try {
        $db->exec("CREATE TABLE IF NOT EXISTS gallery_albums (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(200) NOT NULL,
            slug VARCHAR(200) NOT NULL UNIQUE,
            description TEXT,
            cover_image_url VARCHAR(500) DEFAULT NULL,
            album_order INT NOT NULL DEFAULT 0,
            is_published TINYINT(1) DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->exec("CREATE TABLE IF NOT EXISTS album_images (
            id INT PRIMARY KEY AUTO_INCREMENT,
            album_id INT NOT NULL,
            url VARCHAR(500) NOT NULL,
            caption VARCHAR(500) DEFAULT '',
            img_order INT NOT NULL DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (album_id) REFERENCES gallery_albums(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Exception $e) {
        // Tábla létrehozás sikertelen (pl. nincs CREATE jog) — a SELECT-ek majd jelzik ha hiányzik
    }
}
