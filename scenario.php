<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/art.php';

$slug     = (string) ($_GET['slug'] ?? 'alexandria');
$scenario = whatif_scenario($slug);
$isPlay   = $scenario !== null && isset($scenario['nodes']);

if (!$isPlay) {
    http_response_code(404);
    $pageTitle = 'Scenario not found — WHAT IF?';
    $active    = 'scenarios';
    $bodyClass = 'page-404';
    require __DIR__ . '/includes/header.php';
    ?>
    <main id="main" class="page">
        <div class="wrap page__wrap page__wrap--center">
            <p class="kicker">Not yet written</p>
            <h1 class="page__title">This chapter is still<br><em>in the scriptorium.</em></h1>
            <p class="page__lede">The thread you asked for does not exist yet. Chapter I — The Library That Never Burned — is ready to play.</p>
            <p class="page__back"><a class="btn btn--gold" href="scenario.php?slug=alexandria"><span>Enter Chapter I</span><?= icon('arrow') ?></a></p>
        </div>
    </main>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = $scenario['title'] . ' — WHAT IF?';
$active    = 'scenarios';
$bodyClass = 'page-scenario';
$extraCss  = 'css/scenario.css';
$extraJs   = ['js/narration.js', 'js/scenario.js'];
$inlineJs  = 'window.WHATIF_SCENARIO = ' . whatif_json($scenario) . ';'
           . 'window.WHATIF_API = ' . whatif_json('api/timeline.php?scenario=' . rawurlencode($slug)) . ';';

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
?>
<main id="main" class="exp">

    <!-- ============ TIMELINE RAIL ============ -->
    <div class="exp__rail" aria-label="Historical timeline">
        <div class="exp__rail-inner">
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

    <div class="exp__stage">
        <!-- ============ STORY ============ -->
        <section class="story" aria-labelledby="storyTitle">
            <header class="story__head" id="storyHead">
                <p class="story__eyebrow">
                    <span class="story__year" id="storyYear">48 BC</span>
                    <span class="story__dot" aria-hidden="true"></span>
                    <span class="story__place" id="storyPlace">Alexandria, Egypt</span>
                    <span class="story__chapter" id="storyChapter">Decision 1 of 4</span>
                </p>
                <h1 class="story__title" id="storyTitle" tabindex="-1">Fire in the Harbour</h1>
                <p class="story__realm" id="storyRealm"><span class="story__realm-ic" aria-hidden="true"><?= icon('crown') ?></span><span id="storyRealmText"></span></p>
            </header>

            <!-- ============ NARRATION ============ -->
            <section class="narr" id="narr" aria-label="Voice narration">
                <div class="narr__top">
                    <span class="narr__brand"><?= icon('sound-on') ?><span>Narration</span></span>
                    <label class="narr__switch" for="narrOn">
                        <input type="checkbox" id="narrOn">
                        <span class="narr__track" aria-hidden="true"><span class="narr__thumb"></span></span>
                        <span class="narr__state" id="narrState">Off</span>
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
                <p class="narr__note" id="narrNote">Spoken by your device’s built-in voice — not a human recording. The line being read is highlighted below.</p>
            </section>

            <div class="story__body" id="storyBody" aria-live="polite"></div>

            <div class="story__meter" id="storyMeter" role="group" aria-label="Knowledge kept">
                <span class="meter__label">Knowledge kept</span>
                <span class="meter__bar" id="meterBar" aria-hidden="true"></span>
                <span class="meter__val" id="meterVal">0</span>
            </div>

            <div class="choices" id="choices" aria-label="Your decision"></div>

            <div class="story__facts" id="storyFacts"></div>
            <div class="story__note" id="storyNote"></div>
        </section>

        <!-- ============ MAP ============ -->
        <aside class="map-panel" aria-label="Historical map">
            <div class="map-panel__frame">
                <div class="map-panel__head">
                    <div>
                        <p class="map-panel__kicker">The Eastern Mediterranean</p>
                        <p class="map-panel__year" id="mapYear">48 BC</p>
                    </div>
                    <div class="map-panel__controls" role="group" aria-label="Map controls">
                        <button type="button" class="map-btn" id="zoomIn" aria-label="Zoom in"><?= icon('plus') ?></button>
                        <button type="button" class="map-btn" id="zoomOut" aria-label="Zoom out"><?= icon('minus') ?></button>
                        <button type="button" class="map-btn" id="zoomReset" aria-label="Reset map view"><?= icon('reset') ?></button>
                    </div>
                </div>
                <div class="map-panel__view" id="mapView" data-map="alexandria"><?= art_map($scenario) ?></div>
                <div class="map-panel__foot">
                    <p class="map-panel__legend"><span class="legend__swatch" aria-hidden="true"></span>Reach of the Library in your thread (fictional)</p>
                    <p class="map-panel__hint" id="mapHint">Drag to move · Scroll or pinch to zoom</p>
                </div>
                <p class="map-panel__source">Coastlines and rivers: Natural Earth 1:50m (public domain). Cities and lanes are placed from real coordinates.</p>
            </div>
        </aside>
    </div>

    <!-- ============ WHO HELD ALEXANDRIA ============ -->
    <section class="realm-strip" aria-labelledby="realmStripTitle">
        <div class="realm-strip__head">
            <p class="kicker" id="realmStripTitle">Alexandria through time</p>
            <p class="realm-strip__sub">Who ruled the city, from the Ptolemies to the Ottomans. The lit period is where this scene stands. Choose any period to read what changed.</p>
        </div>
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

    <!-- ============ BRANCHING TREE ============ -->
    <section class="tree-panel" id="treePanel" aria-labelledby="treeTitle">
        <div class="tree-panel__head">
            <div>
                <p class="tree-panel__kicker">Your timeline</p>
                <h2 class="tree-panel__title" id="treeTitle">Every choice drew a line</h2>
                <p class="tree-panel__sub">Click a decision you made to take it again. The other path stays visible, faded.</p>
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

    <p class="exp__footnote">Reality check: the events, names and dates on this page follow the historical record. The story text, the choices, the endings and the shaded “reach” on the map are fiction. Open “Go deeper” under each scene for the history and its sources.</p>
</main>

<!-- ============ CINEMATIC TRANSITION ============ -->
<div class="cine" id="cine" aria-hidden="true">
    <div class="cine__veil"></div>
    <div class="cine__rings" aria-hidden="true"><span></span><span></span><span></span></div>
    <div class="cine__content">
        <p class="cine__eyebrow" id="cineEyebrow">The thread shifts</p>
        <p class="cine__year" id="cineYear">415 AD</p>
        <p class="cine__rule" aria-hidden="true"></p>
        <p class="cine__caption" id="cineCaption">The pen writes a different line</p>
    </div>
</div>
<?= icon_sprite() ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
