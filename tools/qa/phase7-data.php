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
ck('register has 19 custom diagrams', count(array_filter($reg['images'], static fn($i) => !empty($i['sketch']))) === 19, (string) count(array_filter($reg['images'], static fn($i) => !empty($i['sketch']))));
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
ck('declared facts fit the server fact cap of 360', count($pack['facts']) <= 360, (string) count($pack['facts']));
ck('era chain is complete', $pack['eras'][0]['next'] === 'era-2' && $pack['eras'][1]['next'] === 'era-3' && $pack['eras'][2]['next'] === 'era-4'
    && $pack['eras'][3]['next'] === 'era-5' && $pack['eras'][4]['next'] === 'era-6' && $pack['eras'][5]['next'] === null);
ck('era VI blurb names no real country', !preg_match('/\b(China|India|America|Russia|Egypt|Greece|Italy|Turkey|Iran|Europe)\b/', (string) $pack['eras'][5]['blurb']));
ck('era VI is the last era and leaves three leads open by design', $pack['eras'][5]['next'] === null && count(array_values(array_filter($pack['scenes'], static fn($s) => $s['eraId'] === 'era-6'))) >= 18);

/* ---------------- The finale (three saga endings) ---------------- */
$fin = $pack['finale'] ?? null;
ck('pack has a finale with three routes', is_array($fin) && count($fin['routes'] ?? []) === 3, (string) count($fin['routes'] ?? []));
ck('finale routes are the good, the middle and the bad outcome', is_array($fin) && array_column($fin['routes'], 'outcome') === ['good', 'bad', 'middle']);
ck('finale routes do not join the five Alexandria endings', count($pack['endings']) === 5);
$finScenes = array_values(array_filter($pack['scenes'], static fn($s) => $s['eraId'] === 'finale'));
ck('finale has 12 scenes, none of them a chapter', count($finScenes) === 12);
foreach ($finScenes as $fs) {
    ck("finale scene {$fs['id']} note starts Fiction:", str_starts_with((string) ($fs['note'] ?? ''), 'Fiction:'));
    ck("finale scene {$fs['id']} plate is registered", isset($fs['plate'], $reg['images'][$fs['plate']]), (string) ($fs['plate'] ?? ''));
    foreach ((array) ($fs['choices'] ?? []) as $c) {
        ck("finale choice {$c['id']} picture is registered", isset($c['image'], $reg['images'][$c['image']]), (string) ($c['image'] ?? ''));
        foreach (array_keys((array) ($c['effects']['facts'] ?? [])) as $f) {
            ck("finale fact $f is declared", array_key_exists($f, $pack['facts']), $f);
        }
    }
}
foreach ((array) ($fin['routes'] ?? []) as $r) {
    ck("finale route {$r['id']} has a title, tagline, summary, rule and fact", !empty($r['title']) && !empty($r['tagline']) && !empty($r['summary']) && !empty($r['when']) && !empty($r['facts']));
    foreach (array_keys((array) $r['facts']) as $f) {
        ck("finale route fact $f is declared", array_key_exists($f, $pack['facts']), $f);
    }
}
/* The server clean check accepts a saved finale thread and refuses unknown names. */
$finDoc = [
    'v' => 2, 'id' => 't-finale-test01', 'slug' => $pack['slug'], 'name' => 'Finale test',
    'eraId' => 'finale', 'sceneId' => 'fn-good-morning', 'status' => 'playing', 'endingId' => null,
    'decisions' => ['e6-keeper' => ['choiceId' => 'e6-keeper.open', 'at' => 1]],
    'facts' => ['e6.keeper_open' => true, 'fn.route_good' => true], 'vars' => [],
    'world' => ['institutions' => [], 'dynasties' => [], 'cities' => []],
    'ack' => [], 'milestones' => [], 'leads' => [], 'createdAt' => 1, 'updatedAt' => 1,
];
$finClean = whatif_thread_clean($finDoc);
ck('server accepts a saved finale thread', is_array($finClean) && $finClean['eraId'] === 'finale' && $finClean['sceneId'] === 'fn-good-morning');
$finDone = array_merge($finDoc, ['status' => 'ended', 'endingId' => 'finale-good', 'sceneId' => 'fn-good-end']);
$finDoneClean = whatif_thread_clean($finDone);
ck('server accepts a finished finale thread with its ending recorded', is_array($finDoneClean) && $finDoneClean['endingId'] === 'finale-good');
ck('server refuses an unknown finale ending', whatif_thread_clean(array_merge($finDone, ['endingId' => 'finale-nope'])) === null);
ck('server refuses an unknown finale scene', whatif_thread_clean(array_merge($finDoc, ['sceneId' => 'fn-nope'])) === null);
ck('server keeps the 64 KB save cap and the raised 360 fact cap', WHATIF_THREAD_MAX_BYTES === 65536 && count($pack['facts']) <= 360);

/* ---------------- Pictures: files, variants, licences, sources, use ---------------- */
$licenceOk = ['Public domain', 'CC0', 'CC BY 4.0', 'CC BY 3.0', 'CC BY 2.5', 'CC BY 2.0', 'CC BY-SA 4.0', 'CC BY-SA 3.0', 'CC BY-SA 2.0'];
$realIds = [];
foreach ($reg['images'] as $id => $img) {
    if (!empty($img['sketch'])) { continue; }
    $realIds[] = $id;
    ck("picture $id has a licence name from the allowed list", in_array($img['licence'] ?? '', $licenceOk, true), (string) ($img['licence'] ?? ''));
    ck("picture $id has a licence URL", (bool) preg_match('#^https://creativecommons\.org/#', (string) ($img['licence_url'] ?? '')), (string) ($img['licence_url'] ?? ''));
    ck("picture $id has a source page URL", (bool) preg_match('#^https://#', (string) ($img['source'] ?? '')) && !str_contains((string) $img['source'], 'assets/'), (string) ($img['source'] ?? ''));
    ck("picture $id has alt text that describes the picture", strlen(trim((string) ($img['alt'] ?? ''))) >= 20, (string) ($img['alt'] ?? ''));
    ck("picture $id has a credit line", trim((string) ($img['credit'] ?? '')) !== '');
    ck("picture $id has a note", trim((string) ($img['note'] ?? '')) !== '');
    ck("picture $id is rated G or PG", in_array($img['rating'] ?? '', ['G', 'PG'], true));
    ck("picture $id has a crop focus", (bool) preg_match('/^\d+% \d+%$/', (string) ($img['crop'] ?? '')), (string) ($img['crop'] ?? ''));
    // Both variants for every bitmap that is wide enough for them.
    $v = whatif_image_variants($img);
    if ((int) $img['w'] > 480) {
        ck("picture $id has its 480 variant file on disk", isset($v[480]) && is_file($root . '/' . $v[480]), $img['file']);
    }
    if ((int) $img['w'] > 960) {
        ck("picture $id has its 960 variant file on disk", isset($v[960]) && is_file($root . '/' . $v[960]), $img['file']);
        ck("picture $id has both variants below the size budget", isset($v[480], $v[960]) && filesize($root . '/' . $v[480]) <= 130 * 1024 && filesize($root . '/' . $v[960]) <= 300 * 1024, $img['file']);
    }
}
$newReal = ['fin-reading-room', 'fin-reading-tables', 'fin-ledger-page', 'fin-compact-shelving', 'fin-waterworks', 'fin-abandoned-hall', 'fin-empty-classroom',
    'e6-seed-vault', 'e6-radio-telescope', 'e6-server-hall', 'e6-fusion', 'e6-earth-orbit', 'e6-water-engine', 'e6-gene-lab', 'e6-solar-farm', 'e6-book-stacks',
    'e5-suez', 'e5-telegraph', 'e5-beam-engine', 'e5-classroom', 'e5-eniac', 'e5-card-catalogue', 'e5-newspaper-press', 'e5-turbine-generator',
    'e4-bulaq-book', 'e3-biruni-moon', 'e3-jazari-clock', 'e2-paper-quran'];
ck('28 new real pictures are registered', count(array_intersect($newReal, $realIds)) === 28 && count($newReal) === 28, (string) count(array_intersect($newReal, $realIds)));
ck('register now holds 41 real pictures and 19 project diagrams', count($realIds) === 41 && count($reg['images']) === 60, count($realIds) . ' + ' . (count($reg['images']) - count($realIds)));
$usedIds = [];
foreach ($pack['scenes'] as $sc) {
    if (array_key_exists('plate', $sc) && $sc['plate'] !== '') {
        if (!empty($sc['plate'])) { $usedIds[$sc['plate']] = true; }
        ck("scene {$sc['id']} plate is in the register", isset($reg['images'][$sc['plate']]), (string) ($sc['plate'] ?? ''));
    }
    foreach ((array) ($sc['choices'] ?? []) as $c) {
        if (array_key_exists('image', $c) && $c['image'] !== '') {
            $usedIds[$c['image']] = true;
            ck("choice {$c['id']} picture is in the register", isset($reg['images'][$c['image']]), (string) ($c['image'] ?? ''));
        }
    }
}
foreach ($newReal as $id) {
    ck("new picture $id is used by a scene or a choice", isset($usedIds[$id]), $id);
}
/* Source pages: every real picture must point at a page that answers. */
$mh = curl_multi_init();
$handles = [];
foreach ($reg['images'] as $id => $img) {
    if (!empty($img['sketch'])) { continue; }
    $ch = curl_init((string) $img['source']);
    curl_setopt_array($ch, [CURLOPT_NOBODY => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 12, CURLOPT_USERAGENT => 'WhatIfProject/1.0 (link check)', CURLOPT_RETURNTRANSFER => true]);
    curl_multi_add_handle($mh, $ch);
    $handles[$id] = $ch;
}
do { $status = curl_multi_exec($mh, $running); if ($running) { curl_multi_select($mh, 1.0); } } while ($running && $status === CURLM_OK);
foreach ($handles as $id => $ch) {
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    ck("source page for $id answers", $code === 200, (string) $code . ' ' . $reg['images'][$id]['source']);
    curl_multi_remove_handle($mh, $ch);
    curl_close($ch);
}
curl_multi_close($mh);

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

/* ---------------- History pass: Eras II, III and IV ---------------- */
/* Every authored scene note in these eras starts with the prefix the fiction
   rule requires, every scene lists its sources, and every source URL answers. */
$histEras = ['era-2', 'era-3', 'era-4'];
$histNotes = 0;
$histUrls = [];
foreach ($pack['scenes'] as $sc) {
    if (!in_array($sc['eraId'], $histEras, true)) { continue; }
    if (empty($sc['note'])) { continue; }
    $histNotes++;
    $okPrefix = str_starts_with($sc['note'], 'Documented history: ') || str_starts_with($sc['note'], 'Fiction on a documented setting: ');
    ck("era note {$sc['id']} starts with the required prefix", $okPrefix, substr($sc['note'], 0, 40));
    $srcs = $sc['sources'] ?? [];
    ck("era note {$sc['id']} lists at least one source", count($srcs) >= 1, (string) count($srcs));
    foreach ($srcs as $src) {
        $u = (string) ($src['u'] ?? '');
        ck("era note {$sc['id']} source has a title and an http(s) URL", ($src['t'] ?? '') !== '' && (str_starts_with($u, 'https://') || str_starts_with($u, 'http://')));
        if ($u !== '') { $histUrls[$u] = ($histUrls[$u] ?? 0) + 1; }
    }
}
ck('history pass covers 54 authored notes in Eras II, III and IV', $histNotes === 54, (string) $histNotes);
$hm = curl_multi_init();
$hh = [];
foreach (array_keys($histUrls) as $u) {
    $ch = curl_init($u);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 5,
        CURLOPT_CONNECTTIMEOUT => 15, CURLOPT_TIMEOUT => 30, CURLOPT_USERAGENT => 'WHATIF-history-check/1.0 (link check)',
    ]);
    curl_multi_add_handle($hm, $ch);
    $hh[$u] = $ch;
}
do { $status = curl_multi_exec($hm, $running); if ($running) { curl_multi_select($hm, 1.0); } } while ($running && $status === CURLM_OK);
foreach ($hh as $u => $ch) {
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    ck("era source URL answers 2xx: $u", $code >= 200 && $code < 300, (string) $code);
    curl_multi_remove_handle($hm, $ch);
}
curl_multi_close($hm);
ck('Era II to IV source URLs are all answered in this run', count($histUrls) >= 45, (string) count($histUrls));

/* ---------------- Final sweep: no stale "unfinished" page text ---------------- */
$pack = whatif_timeline_pack();
$packStrings = [];
$walk = static function ($v, string $path) use (&$walk, &$packStrings): void {
    if (is_array($v)) {
        foreach ($v as $k => $x) {
            $walk($x, $path . '.' . $k);
        }
    } elseif (is_scalar($v)) {
        $packStrings[$path] = (string) $v;
    }
};
$walk($pack, 'pack');
ck('timeline pack carries page text to check', count($packStrings) > 1000, (string) count($packStrings));

/* 1. No page text may say a later era, the finale or an ending is not playable. */
$badUnfinished = [];
foreach ($packStrings as $path => $s) {
    if (preg_match('/(?:not\s+(?:yet\s+)?(?:playable|built|available)|not\s+written\s+yet|coming\s+(?:later|soon)|\boutline[sd]?\b|in\s+preparation|work\s+in\s+progress|\bbeta\b|later\s+(?:stage|phase)|future\s+(?:stage|phase)|will\s+(?:be|come)\s+later)/i', $s, $m)) {
        $badUnfinished[] = $path . ' [' . $m[0] . ']';
    }
}
ck('no era, finale or ending text says a later part is not playable or not built', $badUnfinished === [], implode(' | ', array_slice($badUnfinished, 0, 6)));

/* 2. The exact stale phrases found in this sweep never come back in the site, data, JS or README. */
$stalePhrases = [
    'not playable yet',
    'not built yet',
    'outline for a later stage',
    'outlines for a later stage',
    'outlined for a later phase',
    'is an outline',
    'are outlines',
    'in preparation. these open leads',
    'in preparation. this thread is saved',
    'visual animation prototype',
    'working prototype',
    'what is in the prototype',
    'used in this prototype',
    'checked for this prototype',
    'ii and iii planned',
    'iv to vi outlines',
    'later chapters will reuse',
];
$siteFiles = array_merge(
    glob($root . '/*.php') ?: [],
    glob($root . '/includes/*.php') ?: [],
    glob($root . '/assets/js/*.js') ?: [],
    glob($root . '/data/*.php') ?: [],
    glob($root . '/data/timeline/*.php') ?: [],
    glob($root . '/data/timeline/alexandria/*.php') ?: [],
    [$root . '/README.md']
);
$staleHits = [];
foreach ($siteFiles as $file) {
    $text = strtolower((string) file_get_contents($file));
    foreach ($stalePhrases as $phrase) {
        if (str_contains($text, $phrase)) {
            $staleHits[] = str_replace($root . '/', '', $file) . ': ' . $phrase;
        }
    }
}
ck('no site page, data file, script or README carries a stale phrase from this sweep', $staleHits === [], implode(' | ', array_slice($staleHits, 0, 8)));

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
