<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/art.php';
require_once __DIR__ . '/includes/timeline.php';

$cards    = whatif_data()['cards'];
$chapter  = null;
foreach ($cards as $card) {
    if (($card['slug'] ?? '') === 'alexandria') { $chapter = $card; break; }
}
if ($chapter === null) { $chapter = $cards[0] ?? []; }
$eras     = whatif_eras()['eras'] ?? [];

$pageTitle = 'WHAT IF? — An interactive history journal';
$active    = 'home';
$bodyClass = 'page-home';
$extraJs   = ['js/core.js'];
require __DIR__ . '/includes/header.php';
?>
<main id="main">

    <!-- ============ MASTHEAD ============ -->
    <section class="masthead" id="top" aria-labelledby="heroTitle">
        <svg class="masthead__threads" viewBox="0 0 1440 900" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
            <path class="th-main" pathLength="1" style="--d:.15s" d="M-40 690 C 220 610 380 800 650 650 S 1100 420 1480 520"/>
            <path class="th-a" pathLength="1" style="--d:.35s" d="M600 668 C 730 560 840 580 950 455 S 1160 250 1460 235"/>
            <path class="th-gold" pathLength="1" style="--d:.55s" d="M840 590 C 920 690 1070 740 1200 660 S 1370 500 1490 540"/>
            <path class="th-a" pathLength="1" style="--d:.75s" d="M330 720 C 420 560 560 480 720 350 S 900 160 1080 40"/>
            <path class="th-gold" pathLength="1" style="--d:.95s" d="M950 455 C 1040 360 1170 370 1280 300 S 1390 160 1450 120"/>
            <path class="th-a" pathLength="1" style="--d:1.1s" d="M-30 820 C 240 790 520 900 760 830 S 1140 780 1470 830"/>
            <circle cx="650" cy="650" r="5" style="--d:1.5s"/>
            <circle cx="950" cy="455" r="4" style="--d:1.75s"/>
            <circle cx="1280" cy="300" r="4" style="--d:2s"/>
            <circle cx="720" cy="350" r="3.5" style="--d:2.1s"/>
        </svg>
        <div class="wrap masthead__issue" data-reveal>
            <span>Issue 01</span>
            <span>The ancient and early modern world</span>
            <span>An interactive history journal</span>
        </div>

        <div class="wrap masthead__grid">
            <div class="masthead__copy" data-reveal>
                <h1 class="masthead__title" id="heroTitle">History is not <br><em>a single line.</em></h1>
                <p class="masthead__lede">It is a hundred unfinished ones. Step into a real turning point, choose with the facts in front of you, and watch the centuries bend around that choice.</p>
                <div class="masthead__actions">
                    <a class="btn btn--ink" href="scenario.php?slug=alexandria">
                        <span>Play the chapter</span><?= icon('arrow') ?>
                    </a>
                    <a class="link-arrow" href="read.php?slug=alexandria"><span>Read the chapter</span></a>
                </div>
            </div>

            <figure class="masthead__plate" data-reveal style="--rd:120ms">
                <div class="frame">
                    <img src="assets/img/history/library-alexandria-corven.jpg" srcset="assets/img/history/v/library-alexandria-corven-480.jpg 480w, assets/img/history/v/library-alexandria-corven-960.jpg 960w, assets/img/history/library-alexandria-corven.jpg 1278w" sizes="(max-width: 900px) 92vw, 440px" width="1278" height="1300" alt="Engraving of a columned reading room in the ancient Library of Alexandria, with scholars and scrolls.">
                </div>
                <figcaption>
                    <span class="cap-kind">Reconstruction · 19th century</span>
                    <span class="cap-title">O. von Corven, <em>The Great Library of Alexandria</em></span>
                    <span class="cap-note">An engraving made more than a thousand years later, from old descriptions. No picture of the Library was made in its own time.</span>
                </figcaption>
            </figure>
        </div>

        <div class="wrap masthead__meta">
            <dl class="facts">
                <div><dt>Thread</dt><dd>One Alexandria thread</dd></div>
                <div><dt>Eras</dt><dd>Six · 48 BC — distant future</dd></div>
                <div><dt>Endings</dt><dd>Five timelines · three in the finale</dd></div>
                <div><dt>Chapter I</dt><dd>The Library That Never Burned</dd></div>
            </dl>
        </div>
    </section>

    <!-- ============ CONTENTS ============ -->
    <section class="chapters" id="chapters" aria-labelledby="chaptersTitle">
        <div class="wrap">
            <header class="sec-head" data-reveal>
                <h2 class="sec-head__title" id="chaptersTitle">One thread. <br><em>Six eras.</em></h2>
                <p class="sec-head__lede">One playable chapter: <em>The Library That Never Burned</em>. Follow a single Alexandria thread from 48 BC across six eras to the distant future, then enter the finale for one of three saga endings. Every scene is short, with pictures, maps and sources. You decide what happens next.</p>
            </header>

            <ol class="toc">
                <li class="toc__row toc__row--open toc__row--lead" data-reveal>
                    <span class="toc__num" aria-hidden="true">01</span>
                    <figure class="toc__plate">
                        <img src="<?= e($chapter['image'] ?? '') ?>" alt="<?= e($chapter['imageAlt'] ?? '') ?>" loading="lazy" decoding="async" width="640" height="400">
                        <figcaption><?= $chapter['kind'] ?? '' ?></figcaption>
                    </figure>
                    <div class="toc__body">
                        <p class="toc__era"><span class="toc__open-tag">Playable now</span> Chapter I · <?= e($chapter['era'] ?? '48 BC — the distant future') ?></p>
                        <h3 class="toc__title">
                            <a href="scenario.php?slug=<?= e($chapter['slug'] ?? 'alexandria') ?>"><?= e($chapter['title'] ?? 'The Library That Never Burned') ?></a>
                        </h3>
                        <p class="toc__q"><?= e($chapter['question'] ?? '') ?></p>
                        <p class="toc__teaser"><?= e($chapter['teaser'] ?? '') ?></p>
                        <p class="toc__cap"><span><?= $chapter['imageCap'] ?? '' ?></span></p>
                    </div>
                    <div class="toc__foot" style="display:flex;flex-wrap:wrap;align-items:center;gap:12px 24px;white-space:normal;">
                        <a class="toc__cta" href="scenario.php?slug=<?= e($chapter['slug'] ?? 'alexandria') ?>">
                            <span>Play the chapter</span><?= icon('arrow') ?>
                        </a>
                        <a class="link-arrow" href="read.php?slug=alexandria"><span>Read the chapter</span></a>
                    </div>
                </li>
            </ol>

            <div style="margin-top:30px;">
                <h3 style="margin:0 0 10px;font-family:var(--sans, Inter, sans-serif);font-size:11px;font-weight:600;letter-spacing:.14em;text-transform:uppercase;color:var(--ink);">Inside this thread · six eras</h3>
                <ol style="list-style:none;margin:0;padding:0;border-top:1px solid var(--line-2);">
                    <?php foreach ($eras as $era): ?>
                        <li style="display:flex;gap:14px;padding:14px 0;border-bottom:1px solid var(--line);">
                            <span aria-hidden="true" style="flex:none;width:28px;font-family:var(--serif);font-style:italic;font-size:21px;line-height:1.1;color:var(--ox);"><?= e((string) ($era['numeral'] ?? '')) ?></span>
                            <div style="min-width:0;">
                                <p style="margin:0;font-family:var(--serif);font-size:20px;line-height:1.2;color:var(--ink);"><?= e((string) ($era['title'] ?? '')) ?>
                                    <span style="font-family:var(--sans, Inter, sans-serif);font-size:11px;font-weight:600;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);white-space:nowrap;"> · <?= e((string) ($era['span'] ?? '')) ?></span>
                                </p>
                                <p style="margin:4px 0 0;font-size:14px;line-height:1.55;color:var(--muted);max-width:72ch;"><?= e((string) ($era['blurb'] ?? '')) ?></p>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
                <p style="margin:14px 0 0;font-size:13px;line-height:1.55;color:var(--muted);">After Era VI the thread enters the finale for one of three saga endings. Your choices set the facts later eras read.</p>
            </div>
        </div>
    </section>

    <!-- ============ STATEMENT ============ -->
    <section class="statement" aria-label="The idea behind WHAT IF?">
        <div class="wrap statement__inner" data-reveal>
            <span class="statement__mark" aria-hidden="true">“</span>
            <blockquote class="statement__quote">
                <p>History gave you one line. <br><em>Here you can pull another.</em></p>
            </blockquote>
            <p class="statement__by">The idea behind WHAT IF?</p>
        </div>
    </section>

    <!-- ============ METHOD ============ -->
    <section class="method" id="method" aria-labelledby="methodTitle">
        <div class="wrap method__grid">
            <header class="method__intro" data-reveal>
                <h2 class="method__title" id="methodTitle">Facts first. <br><em>Then the fiction.</em></h2>
                <p class="method__lede">A chapter is built like a small exhibition. The history is checked and sourced; the choice you make is yours alone. Where the two meet, the page says so.</p>
            </header>

            <ol class="method__list">
                <li class="method__item" data-reveal style="--rd:0ms">
                    <span class="method__num" aria-hidden="true">I</span>
                    <div class="method__body">
                        <h3>Enter a real moment</h3>
                        <p>Every scene stands on the historical record: names, dates, places and figures, each with its source. A map and a picture plate show where and when you are.</p>
                    </div>
                </li>
                <li class="method__item" data-reveal style="--rd:100ms">
                    <span class="method__num" aria-hidden="true">II</span>
                    <div class="method__body">
                        <h3>Hear it, then decide</h3>
                        <p>Short narrated lines set the scene. Then history hands you the pen. A few short choices stand before you; none is safe.</p>
                    </div>
                </li>
                <li class="method__item" data-reveal style="--rd:200ms">
                    <span class="method__num" aria-hidden="true">III</span>
                    <div class="method__body">
                        <h3>Compare with what happened</h3>
                        <p>Your thread grows into a tree of decisions. At the end you see the present you made beside the one we actually have, with the difference marked as fiction.</p>
                    </div>
                </li>
            </ol>
        </div>
    </section>

    <!-- ============ CTA BAND ============ -->
    <section class="band" aria-labelledby="bandTitle">
        <div class="wrap band__grid">
            <div class="band__copy" data-reveal>
                <p class="band__kicker">Chapter I is playable now</p>
                <h2 class="band__title" id="bandTitle">The Library of Alexandria <br><em>is on fire.</em></h2>
                <p class="band__text">48 BC. The scrolls are one street away from the flames. You have twenty minutes and a ship at the quay. One thread will carry your answer through six eras.</p>
                <div style="display:flex;flex-wrap:wrap;align-items:center;gap:14px 24px;">
                    <a class="btn btn--paper" href="scenario.php?slug=alexandria"><span>Pull the first thread</span><?= icon('arrow') ?></a>
                    <a class="link-arrow" href="read.php?slug=alexandria" style="color:var(--paper-3);"><span>Read the chapter</span></a>
                </div>
            </div>

            <figure class="band__plate" data-reveal style="--rd:140ms">
                <div class="band__frame">
                    <img src="assets/img/history/galle-pharos-1572.jpg" srcset="assets/img/history/v/galle-pharos-1572-480.jpg 480w, assets/img/history/v/galle-pharos-1572-960.jpg 960w, assets/img/history/galle-pharos-1572.jpg 1300w" sizes="(max-width: 900px) 92vw, 520px" width="1300" height="1079" loading="lazy" decoding="async" alt="Engraving of the Lighthouse of Alexandria: a tall tiered tower on a small island, with ships on the water in front.">
                </div>
                <figcaption>
                    <span class="cap-kind">Reconstruction · 1572</span>
                    <span class="cap-title">Philip Galle, <em>The Lighthouse of Alexandria</em></span>
                    <span class="cap-note">An engraving made more than a thousand years after the Pharos was built. A later artist’s reconstruction of a lost building.</span>
                </figcaption>
            </figure>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
