<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/art.php';
require_once __DIR__ . '/includes/timeline.php';

/**
 * Read the chapter — the full original text, notes and sources.
 * The play screen shows short scenes; this page keeps every original beat,
 * choice, note and source in one readable essay.
 */
function whatif_read_lines($beats): array
{
    $out = [];
    if (!is_array($beats)) {
        return $out;
    }
    foreach ($beats as $b) {
        if (is_string($b)) {
            $t = trim($b);
        } elseif (is_array($b)) {
            $t = trim((string) ($b['t'] ?? $b['text'] ?? ''));
        } else {
            $t = '';
        }
        if ($t !== '') {
            $out[] = $t;
        }
    }
    return $out;
}

function whatif_read_sources($sources): array
{
    $out = [];
    if (!is_array($sources)) {
        return $out;
    }
    foreach ($sources as $s) {
        if (is_array($s)) {
            $t = trim((string) ($s['t'] ?? $s['title'] ?? ''));
            $u = trim((string) ($s['u'] ?? $s['url'] ?? ''));
            if ($t !== '' || $u !== '') {
                $out[] = ['t' => $t !== '' ? $t : $u, 'u' => $u];
            }
        } elseif (is_string($s) && trim($s) !== '') {
            $out[] = ['t' => trim($s), 'u' => ''];
        }
    }
    return $out;
}

/** Resolve the full text for a pack scene, including the Chapter I legacy nodes. */
function whatif_read_scene(array $scene, array $scenario): array
{
    $isChapter = !empty($scene['chapter']);
    $node = [];
    if ($isChapter && isset($scenario['nodes'][(int) ($scene['node'] ?? -1)])) {
        $node = $scenario['nodes'][(int) $scene['node']];
    }

    $beats = whatif_read_lines($scene['archive_beats'] ?? null);
    if (!$beats) {
        $beats = $isChapter ? whatif_read_lines($node['beats'] ?? []) : whatif_read_lines($scene['beats'] ?? []);
    }
    if (!$beats) {
        $beats = whatif_read_lines($scene['beats'] ?? []);
    }

    $choices = [];
    if ($isChapter && !empty($node['choices'])) {
        foreach ($node['choices'] as $c) {
            $choices[] = [
                'label'   => (string) ($c['label'] ?? ''),
                'hint'    => (string) ($c['hint'] ?? ''),
                'outcome' => (string) ($c['outcome'] ?? ''),
            ];
        }
    } else {
        foreach (($scene['choices'] ?? []) as $c) {
            if (!is_array($c)) {
                continue;
            }
            $choices[] = [
                'label'   => (string) ($c['archive_label'] ?? $c['label'] ?? ''),
                'hint'    => (string) ($c['archive_hint'] ?? $c['hint'] ?? ''),
                'outcome' => (string) ($c['archive_outcome'] ?? $c['outcome'] ?? ''),
            ];
        }
    }

    $meta = $isChapter ? $node : $scene;
    $note = (string) ($meta['note'] ?? (is_string($scene['note'] ?? null) ? $scene['note'] : ''));
    $deeper = [];
    foreach (($meta['deeper'] ?? []) as $d) {
        $t = is_string($d) ? trim($d) : '';
        if ($t !== '') {
            $deeper[] = $t;
        }
    }
    $sources = whatif_read_sources($meta['sources'] ?? []);
    $reality = is_array($meta['reality'] ?? null) ? $meta['reality'] : [];

    return [
        'year'    => (string) ($scene['year'] ?? $meta['year'] ?? ''),
        'place'   => (string) ($scene['place'] ?? $meta['place'] ?? ''),
        'title'   => (string) ($scene['title'] ?? $meta['title'] ?? ''),
        'beats'   => $beats,
        'choices' => $choices,
        'note'    => $note,
        'deeper'  => $deeper,
        'sources' => $sources,
        'reality' => $reality,
        'ledger'  => ($scene['kind'] ?? '') === 'chapter-end',
    ];
}

/** Render one scene as an article with full text, choices, notes and sources. */
function whatif_read_scene_html(array $scene, array $scenario): string
{
    $d = whatif_read_scene($scene, $scenario);
    $id = preg_replace('/[^A-Za-z0-9_-]/', '-', (string) ($scene['id'] ?? 'scene'));
    $h = '<article class="read__scene' . ($d['ledger'] ? ' read__scene--ledger' : '') . '" id="scene-' . e($id) . '">';
    $h .= '<header class="read__scene-head"><p class="read__scene-meta">';
    $metaBits = [];
    if ($d['year'] !== '') {
        $metaBits[] = '<span class="read__scene-year">' . e($d['year']) . '</span>';
    }
    if ($d['place'] !== '') {
        $metaBits[] = '<span>' . e($d['place']) . '</span>';
    }
    if ($d['ledger']) {
        $metaBits[] = '<span class="read__scene-kind">Era ledger</span>';
    }
    $h .= implode('<span class="read__dot" aria-hidden="true">·</span>', $metaBits);
    $h .= '</p><h3 class="read__scene-title">' . e($d['title']) . '</h3></header>';

    if ($d['beats']) {
        $h .= '<div class="read__beats">';
        foreach ($d['beats'] as $beat) {
            $h .= '<p>' . e($beat) . '</p>';
        }
        $h .= '</div>';
    }

    if ($d['choices']) {
        $h .= '<div class="read__choices"><p class="read__choices-k">Choices at this moment</p><ol class="read__choices-list">';
        foreach ($d['choices'] as $c) {
            $h .= '<li><span class="read__choice-label">' . e($c['label']) . '</span>';
            if ($c['hint'] !== '' || $c['outcome'] !== '') {
                $h .= '<details class="read__choice-detail"><summary>Original choice note</summary>';
                if ($c['hint'] !== '') {
                    $h .= '<p>' . e($c['hint']) . '</p>';
                }
                if ($c['outcome'] !== '') {
                    $h .= '<p class="read__choice-outcome">' . e($c['outcome']) . '</p>';
                }
                $h .= '</details>';
            }
            $h .= '</li>';
        }
        $h .= '</ol></div>';
    }

    $hasReality = trim((string) ($d['reality']['documented'] ?? '')) !== '' || trim((string) ($d['reality']['imagined'] ?? '')) !== '';
    if ($d['note'] !== '' || $d['deeper'] || $d['sources'] || $hasReality) {
        $h .= '<section class="read__notes" aria-label="Notes and sources"><p class="read__notes-k">Notes and sources</p>';
        if ($hasReality) {
            $h .= '<div class="read__reality">';
            if (trim((string) ($d['reality']['documented'] ?? '')) !== '') {
                $h .= '<p><b>Documented</b> ' . e((string) $d['reality']['documented']) . '</p>';
            }
            if (trim((string) ($d['reality']['imagined'] ?? '')) !== '') {
                $h .= '<p><b>Imagined here</b> ' . e((string) $d['reality']['imagined']) . '</p>';
            }
            $h .= '</div>';
        }
        if ($d['note'] !== '') {
            $h .= '<p class="read__note">' . e($d['note']) . '</p>';
        }
        if ($d['deeper']) {
            $h .= '<ul class="read__deeper">';
            foreach ($d['deeper'] as $item) {
                $h .= '<li>' . e($item) . '</li>';
            }
            $h .= '</ul>';
        }
        if ($d['sources']) {
            $h .= '<p class="read__src"><span>Sources</span>';
            foreach ($d['sources'] as $s) {
                if ($s['u'] !== '' && preg_match('~^https?://~i', $s['u'])) {
                    $h .= '<a href="' . e($s['u']) . '" target="_blank" rel="noopener">' . e($s['t']) . '</a>';
                } else {
                    $h .= '<span class="read__src-text">' . e($s['t']) . '</span>';
                }
            }
            $h .= '</p>';
        }
        $h .= '</section>';
    }

    return $h . '</article>';
}

$slug     = (string) ($_GET['slug'] ?? 'alexandria');
$scenario = whatif_scenario($slug);
$isPlay   = $scenario !== null && isset($scenario['nodes']);

if (!$isPlay) {
    http_response_code(404);
    $pageTitle = 'Chapter not found — WHAT IF?';
    $active    = 'scenarios';
    $bodyClass = 'page-404';
    require __DIR__ . '/includes/header.php';
    ?>
    <main id="main" class="page">
        <div class="wrap page__wrap page__wrap--center">
            <h1 class="page__title">This chapter is still <br><em>in the scriptorium.</em></h1>
            <p class="page__lede">The thread you asked for does not exist yet. Chapter I — The Library That Never Burned — is ready to read.</p>
            <p class="page__back"><a class="btn btn--ink" href="scenario.php?slug=alexandria"><span>Play the chapter</span><?= icon('arrow') ?></a></p>
        </div>
    </main>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$pack    = whatif_timeline_pack();
$eras    = $pack['eras'] ?? [];
$finale  = $pack['finale'] ?? null;
$finId   = (string) ($finale['id'] ?? 'finale');
$groups  = [];
foreach ($eras as $era) {
    $groups[(string) $era['id']] = ['era' => $era, 'chapter' => [], 'scenes' => []];
}
$finScenes = [];
foreach (($pack['scenes'] ?? []) as $scene) {
    $eraId = (string) ($scene['eraId'] ?? '');
    if (!empty($scene['chapter']) && isset($groups['era-1'])) {
        $groups['era-1']['chapter'][] = $scene;
    } elseif ($eraId === 'finale' || $eraId === $finId) {
        $finScenes[] = $scene;
    } elseif (isset($groups[$eraId])) {
        $groups[$eraId]['scenes'][] = $scene;
    }
}

$sceneCount = 0;
foreach ($groups as $g) {
    $sceneCount += count($g['chapter']) + count($g['scenes']);
}
$sceneCount += count($finScenes);

$pageTitle = 'Read the chapter — ' . (string) ($scenario['title'] ?? 'The Library That Never Burned') . ' — WHAT IF?';
$metaDesc  = 'The full original text of The Library That Never Burned: every scene, choice, history note and source across six eras and the finale.';
$active    = 'scenarios';
$bodyClass = 'page-read';
$extraCss  = ['css/read.css'];

require __DIR__ . '/includes/header.php';
?>
<main id="main" class="read">
    <header class="read__hero wrap">
        <p class="kicker">Read the chapter · Full text</p>
        <h1 class="read__title">The Library That <em>Never Burned</em></h1>
        <p class="read__lede">The play screen gives you short scenes and fast choices. This page is the full original chapter: every scene, choice, history note and source, across six eras and the finale.</p>
        <div class="read__actions">
            <a class="btn btn--ink" href="scenario.php?slug=alexandria"><span>Play the chapter</span><?= icon('arrow') ?></a>
            <span class="read__meta"><?= (int) $sceneCount ?> scenes · <?= count($eras) ?> eras · <?= $finale ? 'finale and three endings' : 'one thread' ?></span>
        </div>
    </header>

    <nav class="read__toc wrap" aria-label="Chapter contents">
        <p class="read__toc-h">Contents</p>
        <ol class="read__toc-list">
            <?php foreach ($eras as $era): ?>
                <li><a href="#era-<?= e((string) $era['id']) ?>"><span>Era <?= e((string) $era['numeral']) ?></span> <?= e((string) $era['title']) ?></a></li>
            <?php endforeach; ?>
            <?php if ($finale): ?>
                <li><a href="#era-finale"><span><?= e((string) ($finale['numeral'] ?? 'Finale')) ?></span> <?= e((string) ($finale['title'] ?? 'The Last Choice')) ?></a></li>
            <?php endif; ?>
        </ol>
    </nav>

    <div class="read__body wrap">
        <?php foreach ($groups as $eraId => $group): $era = $group['era']; ?>
            <section class="read__era" id="era-<?= e($eraId) ?>" aria-labelledby="era-h-<?= e($eraId) ?>">
                <header class="read__era-head">
                    <p class="kicker">Era <?= e((string) $era['numeral']) ?> · <?= e((string) $era['span']) ?></p>
                    <h2 class="read__era-title" id="era-h-<?= e($eraId) ?>"><?= e((string) $era['title']) ?></h2>
                    <?php if (!empty($era['blurb'])): ?><p class="read__era-blurb"><?= e((string) $era['blurb']) ?></p><?php endif; ?>
                </header>

                <?php if (!empty($group['chapter'])): ?>
                    <div class="read__part">
                        <p class="read__part-k">Chapter I · The four opening decisions</p>
                        <p class="read__part-title">The Library That Never Burned</p>
                    </div>
                    <?php foreach ($group['chapter'] as $scene) { echo whatif_read_scene_html($scene, $scenario); } ?>
                <?php endif; ?>

                <?php if (!empty($group['scenes'])): ?>
                    <?php if (!empty($group['chapter'])): ?>
                        <div class="read__part read__part--era">
                            <p class="read__part-k">The authored era continues</p>
                            <p class="read__part-title">Era <?= e((string) $era['numeral']) ?> · <?= e((string) $era['title']) ?></p>
                        </div>
                    <?php endif; ?>
                    <?php foreach ($group['scenes'] as $scene) { echo whatif_read_scene_html($scene, $scenario); } ?>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>

        <?php if (!empty($finScenes)): ?>
            <section class="read__era read__era--finale" id="era-finale" aria-labelledby="era-h-finale">
                <header class="read__era-head">
                    <p class="kicker"><?= e((string) ($finale['numeral'] ?? 'Finale')) ?><?php if (!empty($finale['span'])): ?> · <?= e((string) $finale['span']) ?><?php endif; ?></p>
                    <h2 class="read__era-title" id="era-h-finale"><?= e((string) ($finale['title'] ?? 'The Last Choice')) ?></h2>
                    <?php if (!empty($finale['blurb'])): ?><p class="read__era-blurb"><?= e((string) $finale['blurb']) ?></p><?php endif; ?>
                </header>
                <?php foreach ($finScenes as $scene) { echo whatif_read_scene_html($scene, $scenario); } ?>
            </section>
        <?php endif; ?>
    </div>

    <footer class="read__foot wrap">
        <p class="read__foot-line">History is not a single line. It is a hundred unfinished ones.</p>
        <div class="read__actions">
            <a class="btn btn--ink" href="scenario.php?slug=alexandria"><span>Play the chapter</span><?= icon('arrow') ?></a>
            <a class="btn btn--ghost" href="#main"><span>Back to the top</span></a>
        </div>
    </footer>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
