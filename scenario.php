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
            <p class="page__lede">The thread you asked for does not exist yet. Chapter I — The Library That Never Burned — is ready to play.</p>
            <p class="page__back"><a class="btn btn--ink" href="scenario.php?slug=alexandria"><span>Play the chapter</span><?= icon('arrow') ?></a></p>
        </div>
    </main>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$pack      = whatif_timeline_pack();
$allEras   = $pack['eras'];
if (!empty($pack['finale'])) {
    $allEras[] = $pack['finale'];
}
$pageTitle = $scenario['title'] . ' — WHAT IF?';
$active    = 'scenarios';
$bodyClass = 'page-scenario';
$extraCss  = ['css/scenario.css', 'css/map.css', 'css/timeline.css', 'css/play.css'];
$extraJs   = ['js/core.js', 'js/narration.js', 'js/map.js', 'js/timeline.js', 'js/playtime.js', 'js/scenario.js'];
$inlineJs  = 'window.WHATIF_SCENARIO = ' . whatif_json($scenario) . ';'
           . 'window.WHATIF_API = ' . (whatif_is_static() ? 'null' : whatif_json('api/timeline.php?scenario=' . rawurlencode($slug))) . ';'
           . 'window.WHATIF_IMAGES = ' . whatif_json(whatif_images_public()) . ';'
           . 'window.WHATIF_TIMELINE = ' . whatif_json($pack) . ';';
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
    if ($start < 0 && $end < 0) return abs($start) . '–' . abs($end) . ' BC';
    if ($start < 0) return abs($start) . ' BC–' . $end . ' AD';
    return $start . '–' . $end;
}

require __DIR__ . '/includes/header.php';

$pStart = null;
$pEnd   = null;
foreach ($scenario['periods'] as $p) {
    $pStart = $pStart === null ? (int) $p['start'] : min($pStart, (int) $p['start']);
    $pEnd   = $pEnd === null ? (int) $p['end'] : max($pEnd, (int) $p['end']);
}
$pSpan = max(1, (int) $pEnd - (int) $pStart);
?>
<main id="main" class="exp play" data-era="era-1">

    <section class="play__stage wrap" id="playStage" aria-label="Play the chapter">
        <!-- ============ ERA STRIP ============ -->
        <div class="play__top">
            <ol class="erastrip" id="eraStripList" aria-label="Six eras and the finale">
                <?php foreach ($allEras as $era): ?>
                    <li class="erastrip__item" data-era-id="<?= e($era['id']) ?>">
                        <span class="erastrip__num" aria-hidden="true"><?= e($era['numeral']) ?></span>
                        <span class="erastrip__title"><?= e($era['theme'] ?? $era['title']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>

        <!-- ============ ERA CARD ============ -->
        <section class="era-card" id="eraCard" aria-labelledby="eraCardTitle" hidden>
            <p class="era-card__k" id="eraCardKicker">Era I</p>
            <h2 class="era-card__title" id="eraCardTitle"></h2>
            <p class="era-card__span" id="eraCardSpan"></p>
            <p class="era-card__text" id="eraCardText"></p>
            <button type="button" class="btn btn--ink" id="eraCardGo"><span>Begin the era</span><?= icon('arrow') ?></button>
        </section>

        <!-- ============ PLAY GRID ============ -->
        <div class="play__grid" id="playGrid">

            <!-- Four-meter game panel (display only) -->
            <aside class="play__meters" id="metersPanel" aria-label="Your four meters">
                <p class="meters__k">Your thread <span>· Display only</span></p>
                <ol class="meters" id="metersList"></ol>
                <p class="meters__danger" id="meterDanger" role="status" hidden></p>
            </aside>

            <!-- One picture or motion panel -->
            <figure class="scene-pic" id="scenePic" hidden>
                <div class="scene-pic__frame" id="scenePicFrame">
                    <img class="scene-pic__img" id="scenePicImg" alt="" decoding="async">
                </div>
                <figcaption class="scene-pic__meta">
                    <span class="scene-pic__caption" id="scenePicCaption"></span>
                    <button type="button" class="scene-pic__pause" id="picPause" aria-pressed="false" aria-label="Pause image motion">Pause</button>
                    <details class="scene-pic__info" id="picInfo">
                        <summary>Credit</summary>
                        <div class="scene-pic__credit" id="scenePicCredit"></div>
                    </details>
                </figcaption>
            </figure>

            <!-- Story, choices, consequence, History button, thread line -->
            <article class="play__story" aria-labelledby="storyTitle">
                <header class="play__head" id="storyHead">
                    <p class="play__eyebrow">
                        <span class="play__year" id="storyYear"></span>
                        <span class="play__sep" aria-hidden="true">·</span>
                        <span class="play__place" id="storyPlace"></span>
                        <span class="play__chapter" id="storyChapter"></span>
                    </p>
                    <h1 class="play__title" id="storyTitle" tabindex="-1"></h1>
                </header>

                <div class="play__story-text" id="storyBody" aria-live="polite"></div>

                <div class="choices pchoices" id="choices" aria-label="Your decision"></div>
                <div class="consequence" id="consequence" role="status" aria-live="polite" tabindex="-1" hidden></div>

                <div class="play__actions">
                    <button type="button" class="btn btn--ghost btn--sm play__historybtn" id="historyOpen" aria-haspopup="dialog" aria-controls="historySheet"><span>History</span></button>
                </div>
                <p class="play__thread" id="threadLine"></p>
                <?php require __DIR__ . '/includes/sound-dock.php'; ?>
            </article>
        </div>
    </section>

<!-- ============ HISTORY SHEET / DRAWER ============ -->
<dialog class="history" id="historySheet" aria-labelledby="historyTitle">
    <div class="history__inner">
        <header class="history__head">
            <div>
                <p class="kicker" id="historyKicker">Chapter I · Alexandria</p>
                <h2 class="history__title" id="historyTitle">History</h2>
            </div>
            <button type="button" class="btn btn--ghost btn--sm" id="historyClose"><span>Close</span></button>
        </header>

        <div class="history__body">
            <section class="history__sec" aria-labelledby="hArchive">
                <h3 id="hArchive">This scene — full text</h3>
                <div id="historyArchive" class="history__archive"></div>
                <p class="history__links">
                    <a class="btn btn--ink btn--sm" href="read.php?slug=alexandria"><span>Read the chapter</span><?= icon('arrow') ?></a>
                </p>
            </section>

            <section class="history__sec" aria-labelledby="hNotes">
                <h3 id="hNotes">Notes and sources</h3>
                <div class="story__note" id="storyNote"></div>
                <div id="storyFacts" hidden></div>
            </section>

            <section class="history__sec" aria-labelledby="hLedger">
                <h3 id="hLedger">Ledger</h3>
                <div id="historyLedger"></div>
            </section>

            <section class="history__sec" aria-labelledby="hListen">
                <h3 id="hListen">Listen to this scene</h3>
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
                    <p class="narr__note" id="narrNote">Spoken by the voice built into your device — not a human recording. The line being read is marked in the scene text.</p>
                </section>
            </section>

            <section class="history__sec" aria-labelledby="hMap">
                <h3 id="hMap">Map</h3>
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
            </section>

            <section class="history__sec" aria-labelledby="hEras">
                <h3 id="hEras">The living timeline</h3>
                <section class="era-panel" id="eraPanel" aria-labelledby="eraTitle">
                    <div class="era-panel__head">
                        <div>
                            <p class="kicker" id="eraTitle">The living timeline</p>
                            <p class="era-panel__sub">One thread crosses six eras, from 48 BC to the distant future, then enters the finale and reaches one of three endings.</p>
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
            </section>

            <section class="history__sec" aria-labelledby="hRealm">
                <h3 id="hRealm">Alexandria through time</h3>
                <section class="realm-strip realm-strip--history" aria-labelledby="realmStripTitle">
                    <div class="realm-strip__head">
                        <p class="kicker" id="realmStripTitle">Alexandria through time</p>
                        <p class="realm-strip__sub">Who ruled the city, from the Ptolemies to today. Select any period to read what changed.</p>
                    </div>
                    <div class="realm-scale" id="realmScale" aria-hidden="true">
                        <?php foreach ($scenario['periods'] as $p): $yrs = max(1, (int) $p['end'] - (int) $p['start']); ?>
                            <i class="realm-scale__seg" data-start="<?= (int) $p['start'] ?>" data-end="<?= (int) $p['end'] ?>" style="flex: <?= $yrs ?> 1 0"></i>
                        <?php endforeach; ?>
                    </div>
                    <p class="realm-scale__cap" aria-hidden="true"><?= number_format($pSpan) ?> years, shown to scale</p>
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
            </section>

            <section class="history__sec" aria-labelledby="hTree">
                <h3 id="hTree">Every choice drew a line</h3>
                <section class="tree-panel" id="treePanel" aria-labelledby="treeTitle">
                    <div class="tree-panel__head">
                        <div>
                            <h4 class="tree-panel__title" id="treeTitle">Every choice drew a line</h4>
                            <p class="tree-panel__sub">Select a Chapter I decision to take it again. The other path stays visible, faded.</p>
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
            </section>
        </div>
    </div>
</dialog>
</main>

<?= icon_sprite() ?>
<?php $hideSoundDock = true; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
