<?php
/**
 * WHAT IF? — write docs/image-register.md from data/image-register.php.
 *
 *   php tools/build-image-docs.php
 *
 * The PHP file is the single source; this page is the human-readable copy.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$root = dirname(__DIR__);
$reg  = require $root . '/data/image-register.php';

$md  = "# WHAT IF? — image source register\n\n";
$md .= "Generated from `data/image-register.php` by `tools/build-image-docs.php`. Do not edit by hand.\n\n";
$md .= "Every picture on the site has one record here: where it came from, who made it, when, the licence, the date we checked it, the age rating and the display sizes. ";
$md .= "Bitmap pictures also have 480 px and 960 px copies in `assets/img/history/v/`. SVG diagrams are original project work and are labelled as diagrams.\n\n";
$md .= "Licence check: each bitmap entry below was confirmed on the date in the last column against its source page. For Wikimedia Commons files this means the file page itself and its record (API `extmetadata`: `LicenseShortName`, `LicenseUrl`, `Artist`, `Credit`); the page text was also fetched and checked for the same licence name. Files from a museum or library open-access collection name that collection in the credit line (Rijksmuseum CC0, Metropolitan Museum of Art CC0, British Library CC0, Library of Congress and NASA public domain, Digital Public Library of America public domain). No entry uses a licence that could not be confirmed. CC BY and CC BY-SA entries record the author, the licence name, the licence URL and the source page, and note that the copy is scaled. ";
$md .= "No AI-generated image is used. No modern photograph is captioned as an ancient scene.\n\n";
$md .= "Age ratings follow `docs/content-policy.md`: **G** for a general audience, **PG** where war, death or religious conflict is mentioned without graphic content.\n\n";
$md .= "| Id | File | Size | Kind | Maker | Date | Licence | Licence URL | Rating | Verified | Source |\n";
$md .= "| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |\n";

foreach ($reg['images'] as $id => $img) {
    $file = $img['file'];
    $v = '';
    if (empty($img['sketch'])) {
        $base = pathinfo($file, PATHINFO_FILENAME);
        $v = ' (display copies: `v/' . $base . '-480.jpg`, `v/' . $base . '-960.jpg`)';
    }
    $lurl = !empty($img['sketch']) ? '—' : ('[' . $img['licence_url'] . '](' . $img['licence_url'] . ')');
    $md .= '| `' . $id . '` | `' . $file . '`' . $v . ' | ' . (int) $img['w'] . '×' . (int) $img['h'] . ' | ' . $img['kind'] . ' | ' . $img['maker'] . ' | ' . $img['date'] . ' | ' . $img['licence'] . ' | ' . $lurl . ' | ' . $img['rating'] . ' | ' . $img['verified'] . ' | ' . (!empty($img['sketch']) ? 'Project file' : $img['source']) . " |\n";
}

$md .= "\n## Credit lines shown with each picture\n\n";
foreach ($reg['images'] as $id => $img) {
    if (!empty($img['sketch'])) { continue; }
    $md .= '- `' . $id . '`: ' . $img['credit'] . "\n";
}

$md .= "\n## Notes shown beside each picture\n\n";
foreach ($reg['images'] as $id => $img) {
    $md .= '- **' . $img['title'] . '** (`' . $id . '`): ' . $img['note'] . "\n";
}

$target = $root . '/docs/image-register.md';
file_put_contents($target, $md);
echo "Wrote $target (" . count($reg['images']) . " images).\n";
