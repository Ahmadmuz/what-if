<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/art.php';
require_once __DIR__ . '/includes/timeline.php';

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
            <p class="page__back"><a class="btn btn--ink" href="scenario.php?slug=alexandria"><span>Enter Chapter I</span><?= icon('arrow') ?></a></p>
        </div>
    </main>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = $scenario['title'] . ' — WHAT IF?';
$active    = 'scenarios';
$bodyClass = 'page-scenario';
$extraCss  = ['css/scenario.css', 'css/map.css', 'css/cine.css', 'css/timeline.css'];
$extraJs   = ['js/core.js', 'js/narration.js', 'js/map.js', 'js/cine.js', 'js/timeline.js', 'js/playtime.js', 'js/scenario.js'];
$inlineJs  = 'window.WHATIF_SCENARIO = ' . whatif_json($scenario) . ';'
           . 'window.WHATIF_API = ' . (whatif_is_static() ? 'null' : whatif_json('api/timeline.php?scenario=' . rawurlencode($slug))) . ';'
           . 'window.WHATIF_IMAGES = ' . whatif_json(whatif_images_public()) . ';'
           . 'window.WHATIF_TIMELINE = ' . whatif_json(whatif_timeline_pack()) . ';';
/* CSRF token for the timeline sync (never emitted in the static export). */
if (!whatif_is_static()) {
    require_once __DIR__ . '/includes/auth.php';
    $inlineJs .= 'window.WHATIF_CSRF = ' . whatif_json(whatif_csrf_token()) . ';';
    $inlineJs .= 'window.WHATIF_API_THREADS = ' . whatif_json('api/threads.php') . ';';
    $inlineJs .= 'window.WHATIF_SIGNED_IN = ' . (whatif_current_user() !== null ? 'true' : 'false') . ';';
    $inlineJs .= 'window.WHATIF_API_PLAY = ' . whatif_json('api/play.php') . ';';
} else {
    $inlineJs .= 'window.WHATIF_API_THREADS = null; window.WHATIF_SIGNED_IN = false; window.WHATIF_API_PLAY = null;';
}

/** Format a period range for the "who held Alexandria" strip. */
function whatif_years(int $start, int $end): string
{
    $fmt = static fn(int $y): string => $y < 0 ? abs($y) . ' BC' : $y . ' AD';
    if ($start < 0 && $end < 0) return abs($start) . '–' . abs($end) . ' BC';
    if ($start < 0) return abs($start) . ' BC–' . $end . ' AD';
    return $start . '–' . $end;
}

require __DIR__ . '/includes/header.php';

$railYears = array_map(static fn(array $n): string => $n['yearShort'], $scenario['nodes']);
$railYears[] = 'Today';

/* Span of the "who held Alexandria" chronology, for the to-scale period bar. */
$pStart = null;
$pEnd   = null;
foreach ($scenario['periods'] as $p) {
    $pStart = $pStart === null ? (int) $p['start'] : min($pStart, (int) $p['start']);
    $pEnd   = $pEnd === null ? (int) $p['end'] : max($pEnd, (int) $p['end']);
}
$pSpan = max(1, (int) $pEnd - (int) $pStart);
?>
<main id="main" class="exp">

    <!-- ============ CHAPTER RAIL ============ -->
    <div class="exp__rail" aria-label="Chapter timeline">
        <div class="exp__rail-inner wrap">
            <span class="exp__rail-label" aria-hidden="true">Chapter I · The Library That Never Burned</span>
            <div class="exp__rail-track" aria-hidden="true"><span class="exp__rail-fill" id="railFill"></span></div>
            <ol class="exp__rail-steps" id="railSteps">
                <?php foreach ($railYears as $i => $year): ?>
                    <li><button type="button" class="rail-step" data-step="<?= $i ?>"<?= $i === 0 ? ' aria-current="step"' : '' ?>>
                        <span class="rail-step__dot" aria-hidden="true"></span>
                        <span class="rail-step__year"><?= e($year) ?></span>
                    </button></li>
                <?php endforeach; ?>
            </ol>
        </div>
    </div>

    <div class="exp__stage wrap">
        <!-- ============ STORY ============ -->
        <article class="story" aria-labelledby="storyTitle">
            <header class="story__head" id="storyHead">
                <p class="story__eyebrow">
                    <span class="story__year" id="storyYear">48 BC</span>
                    <span class="story__sep" aria-hidden="true">/</span>
                    <span class="story__place" id="storyPlace">Alexandria, Egypt</span>
                    <span class="story__chapter" id="storyChapter">Decision 1 of 4</span>
                    <span class="story__turning" id="storyTurning" hidden>Turning point</span>
                </p>
                <h1 class="story__title" id="storyTitle" tabindex="-1">Fire in the Harbour</h1>
                <p class="story__realm" id="storyRealm"><span class="story__realm-ic" aria-hidden="true"><?= icon('crown') ?></span><span id="storyRealmText"></span></p>
            </header>

            <!-- ============ NARRATION ============ -->
            <section class="narr" id="narr" aria-label="Voice narration">
                <div class="narr__top">
                    <span class="narr__brand"><?= icon('sound-on') ?><span>Listen to this scene</span></span>
                    <label class="narr__switch" for="narrOn">
                        <span class="narr__state" id="narrState">Off</span>
                        <input type="checkbox" id="narrOn">
                        <span class="narr__track" aria-hidden="true"><span class="narr__thumb"></span></span>
                    </label>
                </div>
                <div class="narr__controls" id="narrControls" hidden>
                    <button type="button" class="narr__play" id="narrPlay" aria-label="Play narration">
                        <svg class="narr__ic narr__ic--play" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><use href="#ic-play"/></svg>
                        <svg class="narr__ic narr__ic--pause" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><use href="#ic-pause"/></svg>
                        <span id="narrPlayLabel">Listen</span>
                    </button>
                    <button type="button" class="narr__btn" id="narrReplay" aria-label="Replay narration from the start" title="Replay">
                        <svg class="narr__ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><use href="#ic-replay"/></svg>
                    </button>
                    <label class="narr__field"><span>Voice</span><select id="narrVoice" aria-label="Narrator voice"></select></label>
                    <label class="narr__field narr__field--rate"><span>Speed</span>
                        <select id="narrRate" aria-label="Narration speed">
                            <option value="0.8">0.8×</option>
                            <option value="0.95">0.95×</option>
                            <option value="1" selected>1×</option>
                            <option value="1.15">1.15×</option>
                            <option value="1.3">1.3×</option>
                        </select>
                    </label>
                </div>
                <p class="narr__note" id="narrNote">Spoken by the voice built into your device — not a human recording. The line being read is marked in the text below.</p>
            </section>

            <div class="story__body" id="storyBody" aria-live="polite"></div>

            <div class="story__meter" id="storyMeter" role="group" aria-label="Knowledge kept">
                <span class="meter__label">Knowledge kept</span>
                <span class="meter__bar" id="meterBar" aria-hidden="true"></span>
                <span class="meter__val" id="meterVal">0</span>
            </div>

            <p class="turning-note" id="turningNote" hidden><span class="turning-note__k">Turning point</span> This decision moves your thread forward. Make a choice to continue.</p>

            <div class="choices" id="choices" aria-label="Your decision"></div>

            <div class="story__facts" id="storyFacts"></div>
            <div class="story__note" id="storyNote"></div>
        </article>

        <!-- ============ MAP ============ -->
        <aside class="map-panel" aria-label="Historical map">
            <figure class="map-figure">
                <div class="map-panel__head">
                    <div>
                        <p class="map-panel__kicker">Figure 1 · The Eastern Mediterranean</p>
                        <p class="map-panel__year" id="mapYear">48 BC</p>
                    </div>
                    <div class="map-panel__controls" role="group" aria-label="Map controls">
                        <button type="button" class="map-btn map-btn--text" id="mapFocus" aria-label="Focus the map on Alexandria" title="Focus on Alexandria">Alexandria</button>
                        <button type="button" class="map-btn" id="zoomIn" aria-label="Zoom in"><?= icon('plus') ?></button>
                        <button type="button" class="map-btn" id="zoomOut" aria-label="Zoom out"><?= icon('minus') ?></button>
                        <button type="button" class="map-btn" id="zoomReset" aria-label="Reset map view"><?= icon('reset') ?></button>
                    </div>
                </div>
                <div class="map-panel__view" id="mapView" data-map="alexandria"><?= art_map($scenario) ?></div>
                <figcaption class="map-panel__foot">
                    <p class="map-panel__legend"><span class="legend__swatch" aria-hidden="true"></span>Reach of the Library in your thread — fictional overlay</p>
                    <p class="map-panel__hint" id="mapHint">Drag to move · Scroll or pinch to zoom · Select a zone to read about it</p>
                    <p class="map-panel__places"><strong>Attested places near the city:</strong> Pharos, the Great Harbour, Eunostos, the Heptastadion, Brucheion, Rhakotis and the Serapeum. The site of the Library building itself has not been identified.</p>
                    <p class="map-panel__source">Coastlines, lakes and rivers: Natural Earth 1:10m (public domain). No political borders are drawn. Cities sit at real coordinates and places are approximate; sea lanes are schematic reconstructions. Realm names follow the history given on each scene.</p>
                </figcaption>
            </figure>
        </aside>
    </div>

    <!-- ============ WHO HELD ALEXANDRIA ============ -->
    <section class="realm-strip wrap" aria-labelledby="realmStripTitle">
        <div class="realm-strip__head">
            <p class="kicker" id="realmStripTitle">Alexandria through time</p>
            <p class="realm-strip__sub">Who ruled the city, from the Ptolemies to today. The marked period is where this scene stands. Select any period to read what changed.</p>
        </div>
        <div class="realm-scale" id="realmScale" aria-hidden="true">
            <?php foreach ($scenario['periods'] as $p): $yrs = max(1, (int) $p['end'] - (int) $p['start']); ?>
                <i class="realm-scale__seg" data-start="<?= (int) $p['start'] ?>" data-end="<?= (int) $p['end'] ?>" style="flex: <?= $yrs ?> 1 0"></i>
            <?php endforeach; ?>
        </div>
        <p class="realm-scale__cap" aria-hidden="true"><?= number_format($pSpan) ?> years, shown to scale · the marked span is the period of this scene</p>
        <ol class="realm-strip__list" id="realmStrip">
            <?php foreach ($scenario['periods'] as $p): ?>
                <li>
                    <button type="button" class="period" data-start="<?= (int) $p['start'] ?>" data-end="<?= (int) $p['end'] ?>" data-note="<?= e($p['note']) ?>" data-name="<?= e($p['name']) ?>">
                        <span class="period__years"><?= e(whatif_years((int) $p['start'], (int) $p['end'])) ?></span>
                        <span class="period__name"><?= e($p['short'] ?? $p['name']) ?></span>
                        <span class="period__mark" aria-hidden="true"></span>
                    </button>
                </li>
            <?php endforeach; ?>
        </ol>
        <p class="realm-strip__info" id="realmInfo" aria-live="polite">Standard chronology: Britannica; UCL Digital Egypt; The Met. After 642 the capital moved to Fustat, then Cairo — Alexandria stayed a port.</p>
    </section>

    <!-- ============ THE LIVING TIMELINE: ERAS AND SAVED THREADS ============ -->
    <section class="era-panel wrap" id="eraPanel" aria-labelledby="eraTitle">
        <div class="era-panel__head">
            <div>
                <p class="kicker" id="eraTitle">The living timeline</p>
                <p class="era-panel__sub">One thread can cross six eras, from 48 BC to the distant future, then enter the finale and reach one of three endings. Your choices set the facts that later eras read.</p>
            </div>
        </div>
        <ol class="era-ruler" id="eraRuler" aria-label="Historical eras and the finale"></ol>
        <div class="threads" id="threadsPanel" hidden>
            <p class="threads__label">Your threads</p>
            <ul class="threads__list" id="threadsList"></ul>
            <div class="threads__actions">
                <button type="button" class="btn btn--ghost btn--sm" id="threadNew"><span>Begin a new thread</span></button>
                <button type="button" class="btn btn--ink btn--sm" id="threadContinue" hidden><span>Continue into the next era</span><?= icon('arrow') ?></button>
            </div>
            <p class="threads__note" id="threadsNote"></p>
        </div>
    </section>

    <!-- ============ BRANCHING TREE ============ -->
    <section class="tree-panel wrap" id="treePanel" aria-labelledby="treeTitle">
        <div class="tree-panel__head">
            <div>
                <h2 class="tree-panel__title" id="treeTitle">Every choice drew a line</h2>
                <p class="tree-panel__sub">Select a decision you made to take it again. The other path stays visible, faded.</p>
            </div>
            <button type="button" class="btn btn--ghost btn--sm" id="treeToggle" aria-expanded="true" aria-controls="treeBody">
                <span class="tree-toggle__label">Hide</span>
            </button>
        </div>
        <div class="tree-panel__body" id="treeBody">
            <div class="tree-scroll" id="treeScroll">
                <svg class="tree" id="treeSvg" role="img" aria-label="Branching tree of your decisions"></svg>
            </div>
            <div class="tree-legend" aria-hidden="true">
                <span><i class="tl tl--chosen"></i>Your thread</span>
                <span><i class="tl tl--ghost"></i>The path not taken</span>
                <span><i class="tl tl--node"></i>Decision</span>
            </div>
        </div>
    </section>

    <p class="exp__footnote wrap"><strong>Reality check.</strong> The events, names and dates in this chapter follow the historical record. Each scene marks what is <em>documented</em> and what is <em>imagined here</em>. Your choices, the endings and the shaded “reach” on the map are fiction. Open “Go deeper” under each scene for the history and its sources.</p>
</main>

<!-- ============ SCENE TRANSITION ============ -->
<div class="cine" id="cine" aria-hidden="true">
    <div class="cine__veil"></div>
    <div class="cine__content">
        <p class="cine__eyebrow" id="cineEyebrow">The thread shifts</p>
        <p class="cine__year" id="cineYear">415 AD</p>
        <p class="cine__rule" aria-hidden="true"></p>
        <p class="cine__caption" id="cineCaption">The pen writes a different line</p>
    </div>
</div>
<?= icon_sprite() ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
