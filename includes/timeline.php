<?php
/**
 * WHAT IF? — The Living History Project: server-side helpers (Phase 7).
 *
 * - whatif_eras(), whatif_legacy_map(), whatif_image_register(): data loaders
 * - whatif_timeline_pack(): the content pack the browser engine reads
 * - whatif_images_public(): the image register subset the browser needs
 * - whatif_thread_clean(): shape and size check for a saved thread document
 *
 * The rules engine lives in assets/js/timeline.js. This file never re-runs the
 * rules; it checks that a saved thread only names known eras, scenes, choices,
 * facts and variables, and returns a clean copy. See docs/phase7-plan.md.
 */
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

const WHATIF_THREAD_MAX_BYTES  = 65536;
const WHATIF_THREAD_MAX_COUNT  = 12;
const WHATIF_THREAD_VERSION    = 2;
const WHATIF_THREAD_ID_REGEX   = '/^[a-z0-9][a-z0-9-]{7,39}$/';

/** Era registry and shared vocabulary (data/timeline/eras.php). */
function whatif_eras(): array
{
    static $data = null;
    if ($data === null) {
        $data = require WHATIF_ROOT . '/data/timeline/eras.php';
    }
    return $data;
}

/** Chapter I legacy bridge (data/timeline/alexandria/legacy.php). */
function whatif_legacy_map(): array
{
    static $data = null;
    if ($data === null) {
        $data = require WHATIF_ROOT . '/data/timeline/alexandria/legacy.php';
    }
    return $data;
}

/** Short play text (data/timeline/cuts*.php). Full beats stay in archive_beats. */
function whatif_cuts(): array
{
    static $cuts = null;
    if ($cuts === null) {
        $cuts = ['scenes' => []];
        foreach (['cuts.php', 'cuts-era2.php', 'cuts-era3.php', 'cuts-era5.php', 'cuts-era6.php', 'cuts-finale.php'] as $name) {
            $file = WHATIF_ROOT . '/data/timeline/' . $name;
            if (!is_file($file)) {
                continue;
            }
            $data = require $file;
            foreach ((array) ($data['scenes'] ?? []) as $id => $cut) {
                if (!is_array($cut)) {
                    continue;
                }
                if (!isset($cuts['scenes'][$id])) {
                    $cuts['scenes'][$id] = $cut;
                } else {
                    $prev = $cuts['scenes'][$id];
                    $cuts['scenes'][$id] = array_replace($prev, $cut);
                    if (!empty($prev['choices']) && !empty($cut['choices'])) {
                        $cuts['scenes'][$id]['choices'] = array_replace($prev['choices'], $cut['choices']);
                    }
                }
            }
        }
    }
    return $cuts;
}

/** Short era-opening card text (play screen) and skin label. */
function whatif_era_cards(): array
{
    return [
        'era-1' => ['theme' => 'Library', 'card' => 'Alexandria, 48 BC to 400 AD. A library, a harbour and a city that keeps what it can.'],
        'era-2' => ['theme' => 'Rome', 'card' => 'The sea between empires. Students, scribes and doctors carry books across old borders.'],
        'era-3' => ['theme' => 'Institutions', 'card' => 'Cairo, Baghdad and the sea roads. New schools, hospitals and instruments change who gets to know.'],
        'era-4' => ['theme' => 'Armada', 'card' => 'Print, oceans and gunpowder. Printing and navigation push ideas beyond the city walls.'],
        'era-5' => ['theme' => 'Knowledge', 'card' => 'Steam, wires and networks. A school becomes a system, and knowledge becomes public.'],
        'era-6' => ['theme' => 'Technology', 'card' => 'After 4026. A city of rings and keepers must decide who keeps the record.'],
        'finale' => ['theme' => 'Finale', 'card' => 'Beyond the six eras. The last questions decide which record survives.'],
    ];
}

/** Image source register (data/image-register.php). */
function whatif_image_register(): array
{
    static $data = null;
    if ($data === null) {
        $data = require WHATIF_ROOT . '/data/image-register.php';
    }
    return $data;
}

/** Display-size copies that exist for one registered image. */
function whatif_image_variants(array $img): array
{
    $out = [];
    if (!empty($img['sketch'])) {
        return $out;
    }
    $base = pathinfo((string) $img['file'], PATHINFO_FILENAME);
    foreach ([480, 960] as $w) {
        $rel = 'assets/img/history/v/' . $base . '-' . $w . '.jpg';
        if (is_file(WHATIF_ROOT . '/' . $rel)) {
            $out[$w] = $rel;
        }
    }
    return $out;
}

/** Image records for the browser: only what the UI needs. */
function whatif_images_public(): array
{
    $out = [];
    foreach (whatif_image_register()['images'] as $id => $img) {
        $variants = whatif_image_variants($img);
        $srcset = [];
        foreach ($variants as $w => $rel) {
            $srcset[] = $rel . ' ' . $w . 'w';
        }
        $src = $variants[960] ?? $variants[480] ?? $img['file'];
        $srcset[] = $img['file'] . ' ' . (int) $img['w'] . 'w';
        $out[$id] = [
            'src'    => $src,
            'file'   => (string) $img['file'],
            'by'     => (string) $img['maker'],
            'srcset' => implode(', ', $srcset),
            'w'      => (int) $img['w'],
            'h'      => (int) $img['h'],
            'alt'    => (string) $img['alt'],
            'crop'   => (string) ($img['crop'] ?? '50% 50%'),
            'sketch' => !empty($img['sketch']),
            'kind'   => (string) $img['kind'],
            'title'  => (string) $img['title'],
            'note'   => (string) ($img['note'] ?? ''),
            'credit' => (string) $img['credit'],
        ];
    }
    return $out;
}

/**
 * The content pack for the timeline engine. Everything the engine needs is
 * here, so new eras are data: add a row in eras.php and a scene file in
 * data/timeline/<slug>/<eraId>.php that returns ['scenes' => [...], 'rules' => [...]].
 */
function whatif_timeline_pack(): array
{
    $meta    = whatif_eras();
    $slug    = (string) $meta['slug'];
    $legacy  = whatif_legacy_map();
    $chapter = whatif_scenario($slug);

    $cuts = whatif_cuts()['scenes'];
    $cards = whatif_era_cards();
    $imgByFile = [];
    $imgByBase = [];
    foreach (whatif_image_register()['images'] as $imgId => $imgRow) {
        $file = str_replace('\\', '/', (string) ($imgRow['file'] ?? ''));
        $imgByFile[$file] = $imgId;
        $imgByBase[basename($file)] = $imgId;
    }

    $eras = [];
    foreach ($meta['eras'] as $era) {
        $eras[] = [
            'id'      => (string) $era['id'],
            'numeral' => (string) $era['numeral'],
            'title'   => (string) $era['title'],
            'span'    => (string) $era['span'],
            'blurb'   => (string) $era['blurb'],
            'status'  => (string) $era['status'],
            'outline' => (string) ($era['outline'] ?? ''),
            'next'    => $era['next'] ?? null,
            'theme'   => (string) ($cards[$era['id']]['theme'] ?? ''),
            'card'    => (string) ($cards[$era['id']]['card'] ?? ''),
        ];
    }

    $scenes = [];
    $rules  = [];

    /* Scenes in era order. Era I starts with Chapter I (the four existing
       decisions, mapped through legacy.php); an authored era file follows. */
    $chapterScenes = [];
    if (is_array($chapter) && isset($chapter['nodes'])) {
        foreach ($legacy['scenes'] as $ls) {
            $node = $chapter['nodes'][(int) $ls['node']] ?? null;
            if ($node === null) {
                continue;
            }
            $cut = $cuts[$ls['id']] ?? [];
            $origBeats = $node['beats'] ?? [];
            $plateId = null;
            if (!empty($node['plate']['src'])) {
                $src = str_replace('\\', '/', (string) $node['plate']['src']);
                $plateId = $imgByFile[$src] ?? $imgByBase[basename($src)] ?? null;
            }
            $choices = [];
            foreach ($node['choices'] as $choice) {
                $mapped = $ls['choices'][$choice['id']] ?? null;
                if ($mapped === null) {
                    continue;
                }
                $cid = (string) $mapped['id'];
                $cCut = $cut['choices'][$cid] ?? [];
                $choices[] = [
                    'id'             => $cid,
                    'oldId'          => (string) $choice['id'],
                    'label'          => (string) ($cCut['label'] ?? $choice['label']),
                    'archive_label'  => (string) $choice['label'],
                    'hint'           => (string) ($choice['hint'] ?? ''),
                    'archive_hint'   => (string) ($choice['hint'] ?? ''),
                    'tag'            => (string) ($choice['tag'] ?? ''),
                    'image'          => $choice['image'] ?? null,
                    'outcome'        => (string) ($choice['outcome'] ?? ''),
                    'archive_outcome'=> (string) ($choice['outcome'] ?? ''),
                    'echo'           => (string) ($choice['echo'] ?? $choice['outcome'] ?? ''),
                    'result'         => (string) ($cCut['result'] ?? $choice['echo'] ?? $choice['outcome'] ?? ''),
                    'knowledge'      => (int) ($choice['knowledge'] ?? 0),
                    'effects'        => $mapped['effects'],
                ];
            }
            $chapterScenes[] = [
                'id'            => (string) $ls['id'],
                'eraId'         => (string) $ls['eraId'],
                'kind'          => (string) $ls['kind'],
                'chapter'       => true,
                'node'          => (int) $ls['node'],
                'year'          => (string) $node['year'],
                'yearShort'     => (string) $node['yearShort'],
                'yearNum'       => (int) ($node['yearNum'] ?? 0),
                'title'         => (string) $node['title'],
                'place'         => (string) ($node['place'] ?? ''),
                'realm'         => (string) ($node['realm'] ?? ''),
                'mood'          => (string) ($node['mood'] ?? 'node'),
                'plate'         => $plateId,
                'caption'       => (string) ($cut['caption'] ?? ''),
                'beats'         => !empty($cut['beats']) ? $cut['beats'] : $origBeats,
                'archive_beats' => $origBeats,
                'note'          => (string) ($node['note'] ?? ''),
                'deeper'        => (array) ($node['deeper'] ?? []),
                'sources'       => (array) ($node['sources'] ?? []),
                'reality'       => $node['reality'] ?? null,
                'choices'       => $choices,
            ];
        }
    }
    foreach ($meta['eras'] as $era) {
        if ($era['id'] === 'era-1') {
            foreach ($chapterScenes as $cs) {
                $scenes[] = $cs;
            }
        }
        $file = WHATIF_ROOT . '/data/timeline/' . $slug . '/' . $era['id'] . '.php';
        if (!is_file($file)) {
            continue;
        }
        $content = require $file;
        foreach ((array) ($content['rules'] ?? []) as $rule) {
            $rules[] = $rule;
        }
        foreach ((array) ($content['scenes'] ?? []) as $scene) {
            if (!is_array($scene) || empty($scene['id'])) {
                continue;
            }
            $cut = $cuts[$scene['id']] ?? [];
            $scene['archive_beats'] = $scene['beats'] ?? [];
            if (!empty($cut['beats'])) {
                $scene['beats'] = $cut['beats'];
            }
            if (!empty($cut['caption'])) {
                $scene['caption'] = (string) $cut['caption'];
            }
            if (!empty($scene['choices']) && is_array($scene['choices'])) {
                foreach ($scene['choices'] as $ci => $choice) {
                    $cid = (string) ($choice['id'] ?? '');
                    $cCut = $cut['choices'][$cid] ?? [];
                    $scene['choices'][$ci]['archive_label'] = (string) ($choice['label'] ?? '');
                    $scene['choices'][$ci]['archive_hint'] = (string) ($choice['hint'] ?? '');
                    $scene['choices'][$ci]['archive_outcome'] = (string) ($choice['outcome'] ?? '');
                    if (!empty($cCut['label'])) {
                        $scene['choices'][$ci]['label'] = (string) $cCut['label'];
                    }
                    $scene['choices'][$ci]['result'] = (string) ($cCut['result'] ?? $choice['echo'] ?? $choice['outcome'] ?? '');
                }
            }
            $scenes[] = $scene;
        }
    }

    /* The finale (the three saga endings): three routes chosen by a rule at
       the last card of Era VI, and their scenes, played after Era VI. The
       finale is not one of the six eras: it has its own id, 'finale'. */
    $finale = null;
    $finaleFile = WHATIF_ROOT . '/data/timeline/' . $slug . '/finale.php';
    if (is_file($finaleFile)) {
        $content = require $finaleFile;
        foreach ((array) ($content['rules'] ?? []) as $rule) {
            $rules[] = $rule;
        }
        foreach ((array) ($content['scenes'] ?? []) as $scene) {
            if (!is_array($scene) || empty($scene['id'])) {
                continue;
            }
            $cut = $cuts[$scene['id']] ?? [];
            $scene['archive_beats'] = $scene['beats'] ?? [];
            if (!empty($cut['beats'])) {
                $scene['beats'] = $cut['beats'];
            }
            if (!empty($cut['caption'])) {
                $scene['caption'] = (string) $cut['caption'];
            }
            if (!empty($scene['choices']) && is_array($scene['choices'])) {
                foreach ($scene['choices'] as $ci => $choice) {
                    $cid = (string) ($choice['id'] ?? '');
                    $cCut = $cut['choices'][$cid] ?? [];
                    $scene['choices'][$ci]['archive_label'] = (string) ($choice['label'] ?? '');
                    $scene['choices'][$ci]['archive_hint'] = (string) ($choice['hint'] ?? '');
                    $scene['choices'][$ci]['archive_outcome'] = (string) ($choice['outcome'] ?? '');
                    if (!empty($cCut['label'])) {
                        $scene['choices'][$ci]['label'] = (string) $cCut['label'];
                    }
                    $scene['choices'][$ci]['result'] = (string) ($cCut['result'] ?? $choice['echo'] ?? $choice['outcome'] ?? '');
                }
            }
            $scenes[] = $scene;
        }
        $routes = [];
        foreach ((array) ($content['routes'] ?? []) as $route) {
            $routes[] = [
                'id'      => (string) $route['id'],
                'outcome' => (string) $route['outcome'],
                'label'   => (string) $route['label'],
                'title'   => (string) $route['title'],
                'tagline' => (string) ($route['tagline'] ?? ''),
                'summary' => (string) ($route['summary'] ?? ''),
                'when'    => $route['when'] ?? [],
                'facts'   => $route['facts'] ?? [],
            ];
        }
        $finale = [
            'id'       => (string) ($content['id'] ?? 'finale'),
            'numeral'  => (string) ($content['numeral'] ?? 'Finale'),
            'title'    => (string) ($content['title'] ?? 'The Last Choice'),
            'span'     => (string) ($content['span'] ?? ''),
            'blurb'    => (string) ($content['blurb'] ?? ''),
            'tieBreak' => (array) ($content['tieBreak'] ?? []),
            'routes'   => $routes,
            'next'     => null,
            'theme'    => (string) ($cards['finale']['theme'] ?? 'Finale'),
            'card'     => (string) ($cards['finale']['card'] ?? ''),
        ];
    }

    /* The five Chapter I endings: old rule keys plus the Era II seed. */
    $endings = [];
    if (is_array($chapter) && isset($chapter['endings'])) {
        foreach ($chapter['endings'] as $e) {
            $seed = $legacy['endingSeeds'][$e['id']] ?? ['facts' => [], 'vars' => [], 'world' => []];
            $endings[] = [
                'id'       => (string) $e['id'],
                'title'    => (string) $e['title'],
                'min'      => $e['min'] ?? null,
                'requires' => $e['requires'] ?? null,
                'excludes' => $e['excludes'] ?? null,
                'facts'    => $seed['facts'],
                'vars'     => $seed['vars'],
                'world'    => $seed['world'] ?? [],
            ];
        }
    }

    return [
        'v'        => 1,
        'slug'     => $slug,
        'version'  => WHATIF_THREAD_VERSION,
        'limits'   => ['maxThreads' => WHATIF_THREAD_MAX_COUNT, 'maxBytes' => WHATIF_THREAD_MAX_BYTES],
        'vars'     => array_keys($meta['vars']),
        'varNotes' => $meta['vars'],
        'facts'    => $meta['facts'],
        'eras'     => $eras,
        'scenes'   => $scenes,
        'rules'    => $rules,
        'endings'  => $endings,
        'finale'   => $finale,
    ];
}

/**
 * Check and clean one thread document from a browser or from storage.
 * Returns the clean document, or null when anything is unknown or out of range.
 */
function whatif_thread_clean(mixed $raw): ?array
{
    if (!is_array($raw)) {
        return null;
    }
    if ((int) ($raw['v'] ?? 0) !== WHATIF_THREAD_VERSION) {
        return null;
    }
    $id = $raw['id'] ?? null;
    if (!is_string($id) || !preg_match(WHATIF_THREAD_ID_REGEX, $id)) {
        return null;
    }
    $pack  = whatif_timeline_pack();
    $meta  = whatif_eras();
    if (!isset($raw['slug']) || !is_string($raw['slug']) || $raw['slug'] !== $pack['slug']) {
        return null;
    }
    $slug = $raw['slug'];
    $name = $raw['name'] ?? 'Thread';
    if (!is_string($name)) {
        return null;
    }
    $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
    if ($name === '') {
        $name = 'Thread';
    }
    if (mb_strlen($name) > 60) {
        $name = mb_substr($name, 0, 60);
    }

    $eraIds = array_column($pack['eras'], 'id');
    if (!empty($pack['finale']['id'])) {
        $eraIds[] = (string) $pack['finale']['id'];
    }
    $eraId  = $raw['eraId'] ?? null;
    if (!is_string($eraId) || !in_array($eraId, $eraIds, true)) {
        return null;
    }

    $sceneIndex = [];
    foreach ($pack['scenes'] as $scene) {
        $sceneIndex[$scene['id']] = $scene;
    }
    $sceneId = $raw['sceneId'] ?? null;
    if (!is_string($sceneId) || !isset($sceneIndex[$sceneId])) {
        return null;
    }

    $status = $raw['status'] ?? 'playing';
    if (!in_array($status, ['playing', 'ended'], true)) {
        return null;
    }

    $decisions = [];
    $rawDec = $raw['decisions'] ?? [];
    if (!is_array($rawDec) || count($rawDec) > count($pack['scenes'])) {
        return null;
    }
    foreach ($rawDec as $sid => $dec) {
        if (!is_string($sid) || !isset($sceneIndex[$sid]) || !is_array($dec)) {
            return null;
        }
        $known = array_column($sceneIndex[$sid]['choices'] ?? [], 'id');
        $cid   = $dec['choiceId'] ?? null;
        if (!is_string($cid) || !in_array($cid, $known, true)) {
            return null;
        }
        $decisions[$sid] = ['choiceId' => $cid, 'at' => max(0, (int) ($dec['at'] ?? 0))];
    }

    $facts = [];
    $rawFacts = $raw['facts'] ?? [];
    /* Fact cap: 360 for six eras and the finale (measured: 346 declared facts). */
    if (!is_array($rawFacts) || count($rawFacts) > 360) {
        return null;
    }
    foreach ($rawFacts as $k => $v) {
        if (!is_string($k) || !isset($pack['facts'][$k]) || !is_bool($v)) {
            return null;
        }
        $facts[$k] = $v;
    }

    $vars = [];
    $rawVars = $raw['vars'] ?? [];
    if (!is_array($rawVars)) {
        return null;
    }
    foreach ($pack['vars'] as $v) {
        $n = $rawVars[$v] ?? 0;
        if (!is_int($n) && !is_float($n)) {
            return null;
        }
        $vars[$v] = (int) max(0, min(100, (int) round((float) $n)));
    }

    $world = ['institutions' => [], 'dynasties' => [], 'cities' => []];
    $rawWorld = $raw['world'] ?? [];
    if (is_array($rawWorld)) {
        foreach (['institutions', 'dynasties', 'cities'] as $group) {
            $list = $rawWorld[$group] ?? [];
            if (!is_array($list) || count($list) > 20) {
                return null;
            }
            foreach ($list as $item) {
                if (!is_array($item)) {
                    return null;
                }
                $iid = $item['id'] ?? null;
                if (!is_string($iid) || !preg_match('/^[a-z0-9][a-z0-9-]{1,39}$/', $iid)) {
                    return null;
                }
                $world[$group][] = [
                    'id'    => $iid,
                    'name'  => mb_substr((string) ($item['name'] ?? ''), 0, 80),
                    'state' => mb_substr((string) ($item['state'] ?? ''), 0, 160),
                ];
            }
        }
    }

    $ack = [];
    $rawAck = $raw['ack'] ?? [];
    if (is_array($rawAck)) {
        foreach ($rawAck as $sid => $v) {
            if (!is_string($sid) || !isset($sceneIndex[$sid]) || $v !== true) {
                return null;
            }
            $ack[$sid] = true;
        }
    }

    $endingId = $raw['endingId'] ?? null;
    $endingIds = array_column($pack['endings'], 'id');
    foreach ((array) ($pack['finale']['routes'] ?? []) as $route) {
        $endingIds[] = (string) $route['id'];
    }
    if ($endingId !== null && (!is_string($endingId) || !in_array($endingId, $endingIds, true))) {
        return null;
    }

    $milestones = [];
    $rawMs = $raw['milestones'] ?? [];
    if (!is_array($rawMs) || count($rawMs) > 12) {
        return null;
    }
    foreach ($rawMs as $m) {
        if (!is_array($m)) {
            return null;
        }
        $me = $m['eraId'] ?? null;
        $mi = $m['endingId'] ?? '';
        if (!is_string($me) || !in_array($me, $eraIds, true) || !is_string($mi)) {
            return null;
        }
        $milestones[] = [
            'eraId'    => $me,
            'endingId' => mb_substr($mi, 0, 64),
            'at'       => max(0, (int) ($m['at'] ?? 0)),
        ];
    }

    $leads = [];
    $rawLeads = $raw['leads'] ?? [];
    if ($rawLeads !== [] && (!is_array($rawLeads) || count($rawLeads) > 60)) {
        return null;
    }
    foreach ($rawLeads as $lid => $lead) {
        if (!is_string($lid) || !preg_match('/^[a-z0-9][a-z0-9-]{2,39}$/', $lid) || !is_array($lead)) {
            return null;
        }
        $lq = $lead['question'] ?? null;
        $ls = $lead['status'] ?? null;
        $lo = $lead['openedIn'] ?? null;
        $le = $lead['openedEra'] ?? null;
        if (!is_string($lq) || mb_strlen($lq) > 160 || !in_array($ls, ['open', 'resolved'], true)) {
            return null;
        }
        if (!is_string($lo) || !isset($sceneIndex[$lo]) || !is_string($le) || !in_array($le, $eraIds, true)) {
            return null;
        }
        $ri = null;
        $re = null;
        if ($ls === 'resolved') {
            $ri = $lead['resolvedIn'] ?? null;
            $re = $lead['resolvedEra'] ?? null;
            if (!is_string($ri) || !isset($sceneIndex[$ri]) || !is_string($re) || !in_array($re, $eraIds, true)) {
                return null;
            }
        }
        $leads[$lid] = [
            'id'          => $lid,
            'question'    => $lq,
            'openedIn'    => $lo,
            'openedEra'   => $le,
            'status'      => $ls,
            'resolvedIn'  => $ri,
            'resolvedEra' => $re,
            'outcome'     => mb_substr((string) ($lead['outcome'] ?? ''), 0, 160),
        ];
    }

    $clean = [
        'v'          => WHATIF_THREAD_VERSION,
        'id'         => $id,
        'slug'       => $slug,
        'name'       => $name,
        'eraId'      => $eraId,
        'sceneId'    => $sceneId,
        'status'     => $status,
        'endingId'   => $endingId,
        'decisions'  => $decisions,
        'facts'      => $facts,
        'vars'       => $vars,
        'world'      => $world,
        'ack'        => $ack,
        'milestones' => $milestones,
        'leads'      => $leads,
        'createdAt'  => max(0, (int) ($raw['createdAt'] ?? 0)),
        'updatedAt'  => max(0, (int) ($raw['updatedAt'] ?? 0)),
    ];

    $encoded = json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($encoded === false || strlen($encoded) > WHATIF_THREAD_MAX_BYTES) {
        return null;
    }
    return $clean;
}
