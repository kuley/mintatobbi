<?php
// Egyszeri: meglévő WebP képek újratömörítése ha > 100KB vagy > 1200px széles
// Csak localhost-ról érhető el
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'])) { http_response_code(404); exit; }

$imageDir = __DIR__ . '/../public/images/';
$maxW = 1200;
$quality = 82;
$log = [];
$total = 0;

foreach (glob($imageDir . '*.webp') as $path) {
    $img = @imagecreatefromwebp($path);
    if (!$img) { $log[] = 'SKIP (load fail): ' . basename($path); continue; }
    $origW = imagesx($img);
    $origH = imagesy($path);
    $origH = imagesy($img);
    $origSize = filesize($path);

    if ($origW <= $maxW && $origSize <= 100 * 1024) {
        imagedestroy($img);
        $log[] = 'OK (small): ' . basename($path) . ' ' . round($origSize/1024) . 'KB ' . $origW . 'x' . $origH;
        continue;
    }

    if ($origW > $maxW) {
        $newW = $maxW;
        $newH = (int)round($origH * $maxW / $origW);
        $resized = imagecreatetruecolor($newW, $newH);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagecopyresampled($resized, $img, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
        imagedestroy($img);
        $img = $resized;
    }

    $tmp = $path . '.tmp';
    if (!imagewebp($img, $tmp, $quality)) {
        imagedestroy($img);
        @unlink($tmp);
        $log[] = 'FAIL (convert): ' . basename($path);
        continue;
    }
    imagedestroy($img);
    $newSize = filesize($tmp);
    rename($tmp, $path);
    chmod($path, 0644);
    $log[] = 'COMPRESSED: ' . basename($path) . ' ' . round($origSize/1024) . 'KB → ' . round($newSize/1024) . 'KB (' . $origW . 'x' . $origH . ')';
    $total++;
}

header('Content-Type: text/plain; charset=utf-8');
echo implode("\n", $log) . "\n---\nFeldolgozott: $total\n";
echo "\nKész! Töröld ezt a fájlt: compress_migrate.php\n";
