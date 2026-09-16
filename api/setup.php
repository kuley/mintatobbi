<?php
// Telepítő script — csak lokálisan futtatható!
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'])) {
    http_response_code(404);
    exit('Not found');
}

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';

header('Content-Type: text/html; charset=utf-8');

echo '<pre style="font-family:monospace;font-size:14px;line-height:1.8;">';

// 1) Adatbázis létrehozás
try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';charset=' . DB_CHARSET, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET ' . DB_CHARSET . ' COLLATE ' . DB_CHARSET . '_hungarian_ci');
    $pdo->exec('USE `' . DB_NAME . '`');
    echo "✓ Adatbázis '" . DB_NAME . "' kész\n";
} catch (PDOException $e) {
    die("✗ DB hiba: " . $e->getMessage() . "\n");
}

// 2) Táblák létrehozása — egyesével, hibák kihagyásával
$tables = [
    'settings' => 'CREATE TABLE IF NOT EXISTS settings (
        id INT PRIMARY KEY AUTO_INCREMENT,
        setting_key VARCHAR(100) NOT NULL UNIQUE,
        setting_value TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

    'admin_users' => 'CREATE TABLE IF NOT EXISTS admin_users (
        id INT PRIMARY KEY AUTO_INCREMENT,
        username VARCHAR(100) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        display_name VARCHAR(100),
        role ENUM(\'admin\',\'editor\') NOT NULL DEFAULT \'editor\',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

    'pages' => 'CREATE TABLE IF NOT EXISTS pages (
        id INT PRIMARY KEY AUTO_INCREMENT,
        slug VARCHAR(100) NOT NULL UNIQUE,
        title VARCHAR(200) NOT NULL,
        meta_description TEXT,
        is_home TINYINT(1) DEFAULT 0,
        is_published TINYINT(1) DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

    'sections' => 'CREATE TABLE IF NOT EXISTS sections (
        id INT PRIMARY KEY AUTO_INCREMENT,
        page_id INT NOT NULL,
        section_type VARCHAR(50) NOT NULL,
        section_variant VARCHAR(50) DEFAULT NULL,
        section_order INT NOT NULL DEFAULT 0,
        is_visible TINYINT(1) DEFAULT 1,
        css_class VARCHAR(200) DEFAULT NULL,
        settings JSON DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

    'section_blocks' => 'CREATE TABLE IF NOT EXISTS section_blocks (
        id INT PRIMARY KEY AUTO_INCREMENT,
        section_id INT NOT NULL,
        block_type VARCHAR(50) DEFAULT \'card\',
        block_order INT NOT NULL DEFAULT 0,
        content JSON NOT NULL,
        FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

    'news' => 'CREATE TABLE IF NOT EXISTS news (
        id INT PRIMARY KEY AUTO_INCREMENT,
        title VARCHAR(300) NOT NULL,
        slug VARCHAR(300) NOT NULL UNIQUE,
        excerpt TEXT,
        body LONGTEXT,
        date_published DATE,
        category VARCHAR(100) DEFAULT \'Alapítvány\',
        color_variant VARCHAR(20) DEFAULT \'green\',
        image_url VARCHAR(500) DEFAULT NULL,
        is_published TINYINT(1) DEFAULT 1,
        publish_at DATETIME DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

    'nav_items' => 'CREATE TABLE IF NOT EXISTS nav_items (
        id INT PRIMARY KEY AUTO_INCREMENT,
        label VARCHAR(100) NOT NULL,
        url VARCHAR(300) NOT NULL,
        css_class VARCHAR(200) DEFAULT \'\',
        is_button TINYINT(1) DEFAULT 0,
        menu_order INT NOT NULL DEFAULT 0,
        is_visible TINYINT(1) DEFAULT 1
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

    'contact_submissions' => 'CREATE TABLE IF NOT EXISTS contact_submissions (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(200) NOT NULL,
        email VARCHAR(200) NOT NULL,
        subject VARCHAR(300) DEFAULT \'\',
        message TEXT NOT NULL,
        is_read TINYINT(1) DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

    'news_images' => 'CREATE TABLE IF NOT EXISTS news_images (
        id INT PRIMARY KEY AUTO_INCREMENT,
        news_id INT NOT NULL,
        url VARCHAR(500) NOT NULL,
        caption VARCHAR(300) DEFAULT \'\',
        image_order INT NOT NULL DEFAULT 0,
        FOREIGN KEY (news_id) REFERENCES news(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

    'programs' => 'CREATE TABLE IF NOT EXISTS programs (
        id INT PRIMARY KEY AUTO_INCREMENT,
        title VARCHAR(300) NOT NULL,
        slug VARCHAR(300) NOT NULL UNIQUE,
        description TEXT,
        details LONGTEXT,
        date_start DATE,
        date_end DATE,
        location VARCHAR(300),
        price VARCHAR(100) DEFAULT \'Ingyenes\',
        max_participants INT DEFAULT NULL,
        color VARCHAR(20) DEFAULT \'blue\',
        image_url VARCHAR(500) DEFAULT NULL,
        is_published TINYINT(1) DEFAULT 1,
        registration_open TINYINT(1) DEFAULT 0,
        publish_at DATETIME DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

    'program_registrations' => 'CREATE TABLE IF NOT EXISTS program_registrations (
        id INT PRIMARY KEY AUTO_INCREMENT,
        program_id INT NOT NULL,
        name VARCHAR(200) NOT NULL,
        email VARCHAR(200) NOT NULL,
        phone VARCHAR(50) DEFAULT \'\',
        message TEXT DEFAULT \'\',
        is_read TINYINT(1) DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

    'reports' => 'CREATE TABLE IF NOT EXISTS reports (
        id INT PRIMARY KEY AUTO_INCREMENT,
        title VARCHAR(300) NOT NULL,
        year INT NOT NULL,
        description TEXT,
        file_url VARCHAR(500) NOT NULL,
        file_size INT DEFAULT 0,
        is_published TINYINT(1) DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

    'audit_log' => 'CREATE TABLE IF NOT EXISTS audit_log (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT DEFAULT NULL,
        username VARCHAR(100) DEFAULT NULL,
        action VARCHAR(100) NOT NULL,
        entity_type VARCHAR(50) DEFAULT NULL,
        entity_id INT DEFAULT NULL,
        detail TEXT DEFAULT NULL,
        ip VARCHAR(45) DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

    'diary_entries' => 'CREATE TABLE IF NOT EXISTS diary_entries (
        id INT PRIMARY KEY AUTO_INCREMENT,
        title VARCHAR(300) NOT NULL,
        year INT NOT NULL,
        description TEXT,
        file_url VARCHAR(500) NOT NULL,
        file_size INT DEFAULT 0,
        is_published TINYINT(1) DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

    'newsletter_subscribers' => 'CREATE TABLE IF NOT EXISTS newsletter_subscribers (
        id INT PRIMARY KEY AUTO_INCREMENT,
        email VARCHAR(200) NOT NULL UNIQUE,
        name VARCHAR(200) DEFAULT \'\',
        is_active TINYINT(1) DEFAULT 1,
        unsubscribed_at DATETIME DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

    'gallery_albums' => 'CREATE TABLE IF NOT EXISTS gallery_albums (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(200) NOT NULL,
        slug VARCHAR(200) NOT NULL UNIQUE,
        description TEXT,
        cover_image_url VARCHAR(500) DEFAULT NULL,
        album_order INT NOT NULL DEFAULT 0,
        is_published TINYINT(1) DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
];

foreach ($tables as $name => $sql) {
    try {
        $pdo->exec($sql);
        echo "✓ Tábla: {$name}\n";
    } catch (PDOException $e) {
        echo "✗ Tábla {$name}: " . $e->getMessage() . "\n";
    }
}

// 2b) Migráció: publish_at oszlopok hozzáadása, ha még nem léteznek
$migrations = [
    "ALTER TABLE news ADD COLUMN publish_at DATETIME DEFAULT NULL",
    "ALTER TABLE programs ADD COLUMN publish_at DATETIME DEFAULT NULL",
    "ALTER TABLE admin_users ADD COLUMN totp_secret VARCHAR(64) DEFAULT NULL",
    "ALTER TABLE admin_users ADD COLUMN totp_enabled TINYINT(1) DEFAULT 0",
    "CREATE TABLE IF NOT EXISTS audit_log (id INT PRIMARY KEY AUTO_INCREMENT, user_id INT DEFAULT NULL, username VARCHAR(100) DEFAULT NULL, action VARCHAR(100) NOT NULL, entity_type VARCHAR(50) DEFAULT NULL, entity_id INT DEFAULT NULL, detail TEXT DEFAULT NULL, ip VARCHAR(45) DEFAULT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
];
foreach ($migrations as $sql) {
    try { $pdo->exec($sql); echo "✓ Migráció OK\n"; }
    catch (PDOException $e) {
        if ($e->getCode() == '42S21') { echo "⚠ Migráció: oszlop már létezik, kihagyva\n"; }
        else { echo "✗ Migráció: " . $e->getMessage() . "\n"; }
    }
}

// 3) Admin felhasználó — INSERT IGNORE elkerüli a duplikációt
$hash = password_hash('admin123', PASSWORD_DEFAULT);
try {
    $stmt = $pdo->prepare('INSERT IGNORE INTO admin_users (username, password_hash, display_name, role) VALUES (?, ?, ?, ?)');
    $stmt->execute(['admin', $hash, 'Adminisztrátor', 'admin']);
    // Ha már létezett, frissítjük a jelszót és a role-t
    $pdo->prepare('UPDATE admin_users SET password_hash = ?, role = ? WHERE username = ?')->execute([$hash, 'admin', 'admin']);
    echo "✓ Admin felhasználó létrehozva/frissítve\n";
} catch (PDOException $e) {
    echo "✗ Admin: " . $e->getMessage() . "\n";
}

// 4) Seed adatok — force=1 paraméterrel kényszeríthető
$forceSeed = isset($_GET['force']) && $_GET['force'] == '1';
if (!$forceSeed) {
    try {
        $count = $pdo->query('SELECT COUNT(*) FROM settings')->fetchColumn();
        if ($count > 0) {
            echo "⚠ Seed: adatok már léteznek, kihagyva\n";
            echo "   (újratöltéshez: <a href='?force=1'>?force=1</a>)\n";
        } else {
            runSeedFile($pdo);
        }
    } catch (PDOException $e) {
        runSeedFile($pdo);
    }
} else {
    // Töröljük a meglévő adatokat (admin felhasználót megtartjuk)
    try {
        $pdo->exec('DELETE FROM section_blocks');
        $pdo->exec('DELETE FROM sections');
        $pdo->exec('DELETE FROM pages');
        $pdo->exec('DELETE FROM news');
        $pdo->exec('DELETE FROM nav_items');
        $pdo->exec('DELETE FROM settings');
        echo "✓ Régi adatok törölve\n";
    } catch (PDOException $e) {
        echo "⚠ Törlés: " . $e->getMessage() . "\n";
    }
    runSeedFile($pdo);
}

function runSeedFile($pdo) {
    $seedFile = __DIR__ . '/seed.sql';
    if (!file_exists($seedFile)) {
        echo "⚠ Seed fájl nem található\n";
        return;
    }

    $seedSql = file_get_contents($seedFile);
    $seedSql = str_replace("\r\n", "\n", $seedSql);

    // USE sorok eltávolítása
    $seedSql = preg_replace('/^USE\s+\w+;\s*$/im', '', $seedSql);

    // A seed-ben MySQL user változók (@fooldal_id, stb.) vannak,
    // amik session-scopeúak — mysqli_multi_query kell, nem PDO exec.
    // Ezért mysqli-vel futtatjuk a seed-et.
    try {
        $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($mysqli->connect_errno) {
            throw new Exception($mysqli->connect_error);
        }
        $mysqli->set_charset(DB_CHARSET);
        $mysqli->multi_query($seedSql);
        $ok = 0;
        $fail = 0;
        do {
            if ($result = $mysqli->store_result()) {
                $result->free();
            }
            if ($mysqli->errno) {
                $fail++;
                if ($fail <= 5) {
                    echo "  ✗ Seed: " . mb_substr($mysqli->error, 0, 120) . "\n";
                }
            } else {
                $ok++;
            }
        } while ($mysqli->next_result());
        $mysqli->close();
        echo "✓ Seed: lefutott ({$ok} OK" . ($fail > 0 ? ", {$fail} hiba" : '') . ")\n";
    } catch (Exception $e) {
        echo "✗ Seed: " . $e->getMessage() . "\n";
    }
}

// 5) Migrációk — biztonságos, futtatható többször (INSERT IGNORE / ALTER IGNORE)
$migrations = [
    'paypal_url setting' => "INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('paypal_url', '')",
];

echo "\nMigrációk:\n";
foreach ($migrations as $name => $sql) {
    try {
        $pdo->exec($sql);
        echo "✓ {$name}\n";
    } catch (PDOException $e) {
        echo "⚠ {$name}: " . $e->getMessage() . "\n";
    }
}

echo "\n<strong style='color:green;'>Kész!</strong>";
echo " → <a href='../admin/'>Admin felület</a>";
echo "\n<span style='color:red;'>Töröld a setup.php fájlt!</span>";
echo '</pre>';
