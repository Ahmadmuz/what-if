<?php
/**
 * WHAT IF? — make the display-size copies of every registered historical image.
 *
 *   php tools/image-variants.php
 *
 * Reads data/image-register.php. For each JPEG it writes
 *   assets/img/history/v/<name>-480.jpg  (max width 480)
 *   assets/img/history/v/<name>-960.jpg  (max width 960, skipped when the original is narrower)
 * at JPEG quality 82. SVG diagrams are skipped (they scale by themselves).
 * Needs the GD extension. Run it locally and commit the files; the site never
 * runs this script. No Python, no external service.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}
if (!function_exists('imagecreatefromjpeg')) {
    fwrite(STDERR, "GD with JPEG support is required.\n");
    exit(1);
}

$root = dirname(__DIR__);
$reg  = require $root . '/data/image-register.php';
$out  = $root . '/assets/img/history/v';
if (!is_dir($out) && !mkdir($out, 0775, true)) {
    fwrite(STDERR, "Cannot create $out\n");
    exit(1);
}

$widths = [480, 960];
$made   = 0;
$skipped = 0;

foreach ($reg['images'] as $id => $img) {
    if (!empty($img['sketch'])) {
        $skipped++;
        continue;
    }
    $src = $root . '/' . $img['file'];
    if (!is_file($src)) {
        fwrite(STDERR, "Missing file for $id: {$img['file']}\n");
        exit(1);
    }
    $info = getimagesize($src);
    if ($info === false || $info[2] !== IMAGETYPE_JPEG) {
        fwrite(STDERR, "Not a JPEG for $id: {$img['file']}\n");
        exit(1);
    }
    [$w, $h] = $info;
    $im = imagecreatefromjpeg($src);
    if ($im === false) {
        fwrite(STDERR, "Cannot read $src\n");
        exit(1);
    }
    $base = pathinfo($img['file'], PATHINFO_FILENAME);
    foreach ($widths as $tw) {
        if ($w <= $tw) {
            continue;
        }
        $th = (int) max(1, round($h * $tw / $w));
        $dst = imagecreatetruecolor($tw, $th);
        imagecopyresampled($dst, $im, 0, 0, 0, 0, $tw, $th, $w, $h);
        $file = $out . '/' . $base . '-' . $tw . '.jpg';
        imagejpeg($dst, $file, $tw <= 480 ? 78 : 70);
        imagedestroy($dst);
        $made++;
        echo str_pad($id, 26) . ' ' . $tw . 'x' . $th . '  ' . number_format((int) filesize($file) / 1024, 0) . " KB\n";
    }
    imagedestroy($im);
}

echo "Wrote $made files, skipped $skipped SVG diagrams.\n";
