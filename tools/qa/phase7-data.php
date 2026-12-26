<?php
/**
 * WHAT IF? — Phase 7 data checks (CLI, no server, no database).
 *
 *   php tools/qa/phase7-data.php
 *
 * Checks the image register (source, licence, verified date, rating, sizes,
 * files), the content data contract (every choice image exists, every fact and
 * variable name is declared) and the legacy bridge (all 16 old paths and all 5
 * endings map into the thread model).
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}
$root = dirname(__DIR__, 2);
require_once $root . '/includes/bootstrap.php';
require_once $root . '/includes/timeline.php';

$pass = 0;
$fail = 0;
function ck(string $name, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    if ($ok) { $pass++; return; }
    $fail++;
    echo "FAIL $name" . ($detail !== '' ? " :: $detail" : '') . "\n";
}

/* ---------------- Image register ---------------- */
$reg = whatif_image_register();
ck('register has images', count($reg['images']) >= 13, (string) count($reg['images']));
ck('register has 16 custom diagrams', count(array_filter($reg['images'], static fn($i) => !empty($i['sketch']))) === 16, (string) count(array_filter($reg['images'], static fn($i) => !empty($i['sketch']))));
foreach ($reg['images'] as $id => $img) {
    foreach (['file', 'w', 'h', 'alt', 'kind', 'title', 'maker', 'date', 'licence', 'source', 'credit', 'verified', 'rating'] as $k) {
        ck("register $id has $k", isset($img[$k]) && $img[$k] !== '', $k);
    }
    ck("register $id rating", in_array($img['rating'] ?? '', ['G', 'PG'], true), (string) ($img['rating'] ?? ''));
    ck("register $id verified date", (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $img['verified']));
    $isSketch = !empty($img['sketch']);
    if (!$isSketch) {
        ck("register $id source is a URL", (bool) preg_match('#^https://#', (string) $img['source']), (string) $img['source']);
    } else {
        ck("register $id diagram is labelled as diagram or drawing", (bool) preg_match('/Diagram|Drawing/', (string) $img['kind']));
    }
    $path = $root . '/' . $img['file'];
    ck("register $id file exists", is_file($path), $img['file']);
    if (!is_file($path)) {
        continue;
    }
    if ($isSketch) {
        $svg = (string) file_get_contents($path);
        ck("register $id svg has viewBox, title and desc", str_contains($svg, 'viewBox="0 0 ' . $img['w'] . ' ' . $img['h'] . '"') && str_contains($svg, '<title') && str_contains($svg, '<desc'));
        continue;
    }
    $size = getimagesize($path);
    ck("register $id size matches file", $size !== false && (int) $size[0] === (int) $img['w'] && (int) $size[1] === (int) $img['h'], $size ? $size[0] . 'x' . $size[1] : 'unreadable');
    $variants = whatif_image_variants($img);
    if ((int) $img['w'] > 480) {
        ck("register $id has 480 variant", isset($variants[480]), $img['file']);
        if (isset($variants[480])) {
            ck("register $id 480 variant under 130 KB", filesize($root . '/' . $variants[480]) <= 130 * 1024, (string) filesize($root . '/' . $variants[480]));
        }
    }
    if ((int) $img['w'] > 960) {
        ck("register $id has 960 variant", isset($variants[960]), $img['file']);
        if (isset($variants[960])) {
            ck("register $id 960 variant under 300 KB", filesize($root . '/' . $variants[960]) <= 300 * 1024, (string) filesize($root . '/' . $variants[960]));
        }
    }
}

/* ---------------- Scenario images ---------------- */
$scenario = whatif_scenario('alexandria');
$regFiles = array_flip(array_column($reg['images'], 'file'));
$totalChoices = 0;
foreach ($scenario['nodes'] as $n => $node) {
    ck("node $n plate is registered", isset($node['plate']['src'], $regFiles[$node['plate']['src']]), (string) ($node['plate']['src'] ?? ''));
    ck("node $n has 2 or 3 choices", count($node['choices']) >= 2 && count($node['choices']) <= 3);
    foreach ($node['choices'] as $c) {
        $totalChoices++;
        ck("choice {$c['id']} has a registered picture", isset($c['image'], $reg['images'][$c['image']]), (string) ($c['image'] ?? 'missing'));
    }
}
ck('all 8 chapter choices have pictures', $totalChoices === 8, (string) $totalChoices);
foreach ($scenario['endings'] as $e) {
    ck("ending {$e['id']} plate is registered", isset($e['plate']['src'], $regFiles[$e['plate']['src']]));
}

/* ---------------- Era registry and facts ---------------- */
$meta = whatif_eras();
$pack = whatif_timeline_pack();
ck('6 eras', count($pack['eras']) === 6);
ck('all six eras are live, none outlined',
    $pack['eras'][0]['status'] === 'live' && $pack['eras'][1]['status'] === 'live' && $pack['eras'][2]['status'] === 'live' && $pack['eras'][3]['status'] === 'live' && $pack['eras'][4]['status'] === 'live' && $pack['eras'][5]['status'] === 'live'
    && empty($pack['eras'][2]['outline']) && empty($pack['eras'][3]['outline']) && empty($pack['eras'][4]['outline']) && empty($pack['eras'][5]['outline']));
ck('declared facts fit the server fact cap of 320', count($pack['facts']) <= 320, (string) count($pack['facts']));
ck('era chain is complete', $pack['eras'][0]['next'] === 'era-2' && $pack['eras'][1]['next'] === 'era-3' && $pack['eras'][2]['next'] === 'era-4'
    && $pack['eras'][3]['next'] === 'era-5' && $pack['eras'][4]['next'] === 'era-6' && $pack['eras'][5]['next'] === null);
ck('era VI blurb names no real country', !preg_match('/\b(China|India|America|Russia|Egypt|Greece|Italy|Turkey|Iran|Europe)\b/', (string) $pack['eras'][5]['blurb']));
ck('era VI is the last era and leaves three leads open by design', $pack['eras'][5]['next'] === null && count(array_values(array_filter($pack['scenes'], static fn($s) => $s['eraId'] === 'era-6'))) >= 18);

$facts = array_keys($meta['facts']);
$vars = array_keys($meta['vars']);
ck('7 variables declared', count($vars) === 7, (string) count($vars));

$legacy = whatif_legacy_map();
$chapter = array_values(array_filter($pack['scenes'], static fn($s) => !empty($s['chapter'])));
ck('legacy bridge covers 4 scenes', count($chapter) === 4);
foreach ($chapter as $ls) {
    ck("scene {$ls['id']} is turning", $ls['kind'] === 'turning');
    foreach ($ls['choices'] as $c) {
        $eff = $c['effects'] ?? [];
        foreach (array_keys((array) ($eff['facts'] ?? [])) as $f) {
            ck("fact $f is declared", in_array($f, $facts, true), $f);
        }
        foreach (array_keys((array) ($eff['vars'] ?? [])) as $v) {
            ck("var $v is declared", in_array($v, $vars, true), $v);
        }
    }
}
foreach ($scenario['endings'] as $e) {
    $seed = $legacy['endingSeeds'][$e['id']] ?? null;
    ck("ending {$e['id']} has an era II seed", is_array($seed) && isset($seed['facts'], $seed['vars']));
    foreach (array_keys((array) ($seed['facts'] ?? [])) as $f) {
        ck("seed fact $f is declared", in_array($f, $facts, true), $f);
    }
}

/* Authored era files, when Stage 5 adds them, must use declared names too. */
foreach ($meta['eras'] as $era) {
    $file = $root . '/data/timeline/alexandria/' . $era['id'] . '.php';
    if (!is_file($file)) {
        continue;
    }
    $content = require $file;
    foreach ((array) ($content['rules'] ?? []) as $rule) {
        foreach ([(array) ($rule['then']['facts'] ?? []), (array) ($rule['then']['vars'] ?? [])] as $set) {
            foreach (array_keys($set) as $k) {
                ck("rule {$rule['id']} uses a declared name $k", in_array($k, $facts, true) || in_array($k, $vars, true), $k);
            }
        }
    }
}

/* ---------------- 16 old paths and 5 endings ---------------- */
$opts = [];
foreach ($scenario['nodes'] as $node) {
    $opts[] = array_column($node['choices'], 'id');
}
$paths = [[]];
foreach ($opts as $list) {
    $next = [];
    foreach ($paths as $p) {
        foreach ($list as $id) {
            $next[] = array_merge($p, [$id]);
        }
    }
    $paths = $next;
}
ck('16 legacy paths', count($paths) === 16, (string) count($paths));
$score = [];
foreach ($scenario['nodes'] as $node) {
    foreach ($node['choices'] as $c) {
        $score[$c['id']] = (int) ($c['knowledge'] ?? 0);
    }
}
$endings = [];
$endingIds = array_column($scenario['endings'], 'id');
foreach ($paths as $p) {
    $k = 0;
    foreach ($p as $id) { $k += $score[$id] ?? 0; }
    $e = whatif_ending_for($scenario, $p, $k);
    ck('path ' . implode(',', $p) . ' picks a known ending', $e !== null && in_array($e['id'], $endingIds, true));
    if ($e !== null) { $endings[$e['id']] = ($endings[$e['id']] ?? 0) + 1; }
}
ck('all 5 endings are reached', count($endings) === 5, implode(', ', array_keys($endings)));
ck('ending counts add to 16', array_sum($endings) === 16, (string) array_sum($endings));

/* Each chapter choice maps to a unique scene-scoped new id. */
$newIds = [];
foreach ($legacy['scenes'] as $ls) {
    foreach ($ls['choices'] as $old => $m) {
        $newIds[] = $m['id'];
        ck("new id {$m['id']} repeats scene id", str_starts_with($m['id'], $ls['id'] . '.'));
    }
}
ck('8 unique scene-scoped choice ids', count(array_unique($newIds)) === 8, (string) count(array_unique($newIds)));

/* ---------------- Docs ---------------- */
$doc = $root . '/docs/image-register.md';
ck('docs/image-register.md exists', is_file($doc));
if (is_file($doc)) {
    $md = (string) file_get_contents($doc);
    foreach (array_keys($reg['images']) as $id) {
        ck("register doc lists $id", str_contains($md, '`' . $id . '`'));
    }
}

echo "Phase 7 data checks: $pass passed, $fail failed.\n";
exit($fail ? 1 : 0);
