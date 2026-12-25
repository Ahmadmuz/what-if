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
$extraJs   = ['js/scenario.js'];
$inlineJs  = 'window.WHATIF_SCENARIO = ' . whatif_json($scenario) . ';'
           . 'window.WHATIF_API = ' . whatif_json('api/timeline.php?scenario=' . rawurlencode($slug)) . ';';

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
            </header>

            <div class="story__body" id="storyBody" aria-live="polite"></div>
            <div class="story__note" id="storyNote"></div>

            <div class="story__meter" id="storyMeter" role="group" aria-label="Knowledge kept">
                <span class="meter__label">Knowledge kept</span>
                <span class="meter__bar" id="meterBar" aria-hidden="true"></span>
                <span class="meter__val" id="meterVal">0</span>
            </div>

            <div class="choices" id="choices" aria-label="Your decision"></div>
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
                    <p class="map-panel__legend"><span class="legend__swatch" aria-hidden="true"></span>Bright land shows the reach of the Library</p>
                    <p class="map-panel__hint" id="mapHint">Drag to move · Scroll or pinch to zoom</p>
                </div>
            </div>
        </aside>
    </div>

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

    <p class="exp__footnote">Reality check: the events and dates on this page are real. The story text, the choices and the endings are fiction. Open “What really happened” under each scene for the history.</p>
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
<?php require __DIR__ . '/includes/footer.php'; ?>
