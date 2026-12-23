<?php
// Feltöltött képfájlok biztonságos törlése (public/images/).
// Csak akkor töröl, ha az URL a saját /images/ mappánkra mutat ÉS az adatbázisban
// sehol máshol nem hivatkoznak a fájlra (hír, program, másik album, szövegtörzs stb.).

// Az URL-ből kinyeri a fájlnevet, ha az a helyi /images/ mappára mutat; különben null.
function imageFileNameFromUrl(?string $url): ?string {
    $url = trim((string)$url);
    if ($url === '') return null;
    $parts = parse_url($url);
    if ($parts === false) return null;
    if (!empty($parts['host'])) { // külső URL-hez nem nyúlunk
        $norm = fn($h) => preg_replace('/^www\./i', '', strtolower((string)$h));
        $own = parse_url(defined('SITE_URL') ? SITE_URL : '', PHP_URL_HOST);
        if ($norm($parts['host']) !== $norm($own)) return null;
    }
    $path = $parts['path'] ?? '';
    if (!preg_match('#^(?:/public)?/images/([A-Za-z0-9][A-Za-z0-9._-]*\.(?:webp|jpe?g|png|gif))$#i', $path, $m)) return null;
    if (str_contains($m[1], '..')) return null;
    return $m[1];
}

// Igaz, ha a fájlnévre bármelyik szöveges oszlopban hivatkozás van (hiba esetén biztonságból igaz).
// $cols: [['t'=>tábla,'c'=>oszlop],...] — csak teszteléshez megadható, éles hívásnál az information_schema-ból jön.
function imageFileIsReferenced(PDO $db, string $filename, ?array $cols = null): bool {
    try {
        $cols ??= $db->query(
            "SELECT TABLE_NAME AS t, COLUMN_NAME AS c FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND DATA_TYPE IN ('varchar','char','tinytext','text','mediumtext','longtext','json')
               AND TABLE_NAME <> 'audit_log'"
        )->fetchAll(PDO::FETCH_ASSOC);
        $like = '%' . addcslashes($filename, '%_\\') . '%';
        foreach ($cols as $col) {
            $sql = 'SELECT 1 FROM `' . str_replace('`', '', $col['t']) . '` WHERE `' . str_replace('`', '', $col['c']) . '` LIKE ? LIMIT 1';
            $st = $db->prepare($sql);
            $st->execute([$like]);
            if ($st->fetchColumn() !== false) return true;
        }
        return false;
    } catch (Throwable $e) {
        return true;
    }
}

// Törli a képfájlt a lemezről, ha biztonságos. Igaz, ha a fájl tényleg törlődött.
function deleteImageFileIfUnused(PDO $db, ?string $url, ?array $cols = null): bool {
    $name = imageFileNameFromUrl($url);
    if ($name === null) return false;
    if (imageFileIsReferenced($db, $name, $cols)) return false;
    $dir = realpath(__DIR__ . '/../../public/images');
    if ($dir === false) return false;
    $file = realpath($dir . DIRECTORY_SEPARATOR . $name);
    if ($file === false || strpos($file, $dir . DIRECTORY_SEPARATOR) !== 0 || !is_file($file)) return false;
    return @unlink($file);
}
