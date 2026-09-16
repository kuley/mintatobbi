<?php
// Egyszeri futtatás: DB URL-ek frissítése .webp-re
// Csak localhost-ról érhető el
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'])) { http_response_code(404); exit; }

require_once __DIR__ . '/config/database.php';
$db = getDB();

$skip = ['6a021e842e2a9', '6a02b6f9a51df'];
$total = 0;
$log = [];

// news.image_url, gallery.url, programs.image_url
$tables = [['news','image_url'], ['gallery','url'], ['programs','image_url']];
foreach ($tables as [$table, $col]) {
    $rows = $db->query("SELECT id, $col FROM $table WHERE $col REGEXP '\\.(jpg|jpeg|png)$'")->fetchAll();
    foreach ($rows as $row) {
        $base = pathinfo(basename($row[$col]), PATHINFO_FILENAME);
        if (in_array($base, $skip)) { $log[] = "SKIP: {$row[$col]}"; continue; }
        $new = preg_replace('/\.(jpg|jpeg|png)$/i', '.webp', $row[$col]);
        $db->prepare("UPDATE $table SET $col = ? WHERE id = ?")->execute([$new, $row['id']]);
        $log[] = "$table.$col [{$row['id']}]: {$row[$col]} → $new";
        $total++;
    }
}

// sections JSON settings
$rows = $db->query("SELECT id, settings FROM sections WHERE settings LIKE '%images/%'")->fetchAll();
foreach ($rows as $row) {
    $new = preg_replace_callback('/images\/([a-f0-9]+)\.(jpg|jpeg|png)/i', function($m) use ($skip) {
        return in_array($m[1], $skip) ? $m[0] : 'images/' . $m[1] . '.webp';
    }, $row['settings']);
    if ($new !== $row['settings']) {
        $db->prepare('UPDATE sections SET settings = ? WHERE id = ?')->execute([$new, $row['id']]);
        $log[] = "sections.settings [{$row['id']}]: frissítve";
        $total++;
    }
}

// settings tábla logo_url
$rows = $db->query("SELECT id, `key`, value FROM settings WHERE value REGEXP '\\.(jpg|jpeg|png)$'")->fetchAll();
foreach ($rows as $row) {
    $base = pathinfo(basename($row['value']), PATHINFO_FILENAME);
    if (in_array($base, $skip)) { $log[] = "SKIP: {$row['value']}"; continue; }
    $new = preg_replace('/\.(jpg|jpeg|png)$/i', '.webp', $row['value']);
    $db->prepare('UPDATE settings SET value = ? WHERE id = ?')->execute([$new, $row['id']]);
    $log[] = "settings.{$row['key']}: {$row['value']} → $new";
    $total++;
}

header('Content-Type: text/plain; charset=utf-8');
echo implode("\n", $log) . "\n---\nFrissített rekordok: $total\n";
echo "\nKész! Töröld ezt a fájlt: webp_migrate.php\n";
