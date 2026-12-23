<?php
// Feltöltött dokumentumok (beszámoló PDF, napló DOCX) biztonságos útvonalkezelése.
// A file_url értékét az admin adja meg, ezért soha nem használhatjuk nyersen fájlútvonalként.

// Az URL-ből kinyeri a fájlnevet, ha az a megadott public/<subdir>/ mappára mutat. Egyébként null.
function storedDocName(?string $url, string $subdir, array $exts): ?string {
    $url = trim((string)$url);
    if ($url === '') return null;
    $parts = parse_url($url);
    if ($parts === false) return null;
    if (!empty($parts['host'])) { // külső host nem fogadható el
        $norm = fn($h) => preg_replace('/^www\./i', '', strtolower((string)$h));
        $own = parse_url(defined('SITE_URL') ? SITE_URL : '', PHP_URL_HOST);
        if ($norm($parts['host']) !== $norm($own)) return null;
    }
    $path = $parts['path'] ?? '';
    if ($path === '' || str_contains($path, '..') || str_contains($path, '//')) return null;
    $extPattern = implode('|', array_map('preg_quote', $exts));
    $pattern = '#^(?:/[A-Za-z0-9_-]+)*?/(?:public/)?' . preg_quote($subdir, '#') . '/([A-Za-z0-9][A-Za-z0-9._-]*\.(?:' . $extPattern . '))$#i';
    if (!preg_match($pattern, $path, $m)) return null;
    return $m[1];
}

// A fájl valódi útvonala, ha az tényleg a public/<subdir>/ mappán belül van; különben null.
function storedDocPath(string $name, string $subdir): ?string {
    $dir = realpath(__DIR__ . '/../../public/' . $subdir);
    if ($dir === false) return null;
    $file = realpath($dir . DIRECTORY_SEPARATOR . $name);
    if ($file === false || strpos($file, $dir . DIRECTORY_SEPARATOR) !== 0 || !is_file($file)) return null;
    return $file;
}

// Törli a dokumentumfájlt, ha a megadott táblában más sor már nem hivatkozik rá. $table fix, kódból érkező érték.
function deleteStoredDoc(PDO $db, ?string $url, string $subdir, array $exts, string $table): bool {
    $name = storedDocName($url, $subdir, $exts);
    if ($name === null) return false;
    try {
        $st = $db->prepare('SELECT COUNT(*) FROM `' . str_replace('`', '', $table) . '` WHERE file_url LIKE ?');
        $st->execute(['%' . addcslashes($name, '%_\\') . '%']);
        if ((int)$st->fetchColumn() > 0) return false;
    } catch (Throwable $e) {
        return false;
    }
    $file = storedDocPath($name, $subdir);
    return $file !== null && @unlink($file);
}
