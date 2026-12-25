<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/art.php';

$cards = whatif_data()['cards'];
$ticker = [
    'What if Rome never fell?',
    'What if the Library of Alexandria never burned?',
    'What if the Armada had landed?',
    'What if the printing press came a century early?',
    'What if the Silk Road had stayed open?',
    'What if the Mongols had kept their fleet?',
];

$title = 'WHAT IF?';
$titleChars = str_split($title);

$pageTitle = 'WHAT IF? — Alternate History Engine';
$active    = 'home';
$bodyClass = 'page-home';
$extraJs   = ['js/core.js'];
require __DIR__ . '/includes/header.php';
?>
<main id="main">

    <!-- ============ HERO ============ -->
    <section class="hero" id="top" aria-labelledby="heroTitle">
        <div class="hero__backdrop" aria-hidden="true"></div>
        <div class="hero__art" id="heroArt" aria-hidden="true"><?= art_hero() ?></div>
        <canvas class="hero__particles" id="particles" aria-hidden="true"></canvas>

        <div class="hero__content" id="heroContent">
            <p class="hero__eyebrow"><span class="rule" aria-hidden="true"></span>An alternate history engine</p>
            <h1 class="hero__title" id="heroTitle" aria-label="WHAT IF?">
                <?php foreach ($titleChars as $i => $ch): ?>
                    <?php if ($ch === ' '): ?><span class="ch ch--space" aria-hidden="true"> </span><?php else: ?><span class="ch" style="--i:<?= $i ?>" aria-hidden="true"><?= e($ch) ?></span><?php endif; ?>
                <?php endforeach; ?>
            </h1>
            <p class="hero__lede">History is not a single line. It is a hundred unfinished ones. Step into a turning point, make your choice, and watch the centuries bend around it.</p>
            <div class="hero__actions">
                <a class="btn btn--gold" href="scenario.php?slug=alexandria">
                    <span>Enter the first scenario</span><?= icon('arrow') ?>
                </a>
                <a class="btn btn--ghost" href="#scenarios">See all scenarios</a>
            </div>
        </div>

        <div class="hero__meta" aria-hidden="true">
            <div class="hero__meta-item"><span class="k">Chapter I</span><span class="v">48 BC — today</span></div>
            <div class="hero__meta-item"><span class="k">Decisions</span><span class="v">Four turning points</span></div>
            <div class="hero__meta-item"><span class="k">Endings</span><span class="v">Three timelines</span></div>
        </div>

        <a class="hero__cue" href="#scenarios" aria-label="Scroll to the scenarios"><span class="hero__cue-line" aria-hidden="true"></span><span>Scroll</span></a>
    </section>

    <!-- ============ TICKER ============ -->
    <div class="ticker" aria-hidden="true">
        <div class="ticker__track">
            <?php for ($pass = 0; $pass < 2; $pass++): ?>
                <div class="ticker__set">
                    <?php foreach ($ticker as $t): ?>
                        <span class="ticker__item"><?= e($t) ?><span class="ticker__star">✦</span></span>
                    <?php endforeach; ?>
                </div>
            <?php endfor; ?>
        </div>
    </div>

    <!-- ============ SCENARIOS ============ -->
    <section class="section scenarios" id="scenarios" aria-labelledby="scenariosTitle">
        <div class="wrap">
            <header class="section__head" data-reveal>
                <p class="kicker">The scriptorium</p>
                <h2 class="section__title" id="scenariosTitle">Choose a thread<br><em>and pull.</em></h2>
                <p class="section__lede">Each scenario is a real historical turning point. You get the pen at the moments where one decision changed everything.</p>
            </header>

            <div class="cards">
                <?php foreach ($cards as $i => $card): $playable = $card['status'] === 'playable'; ?>
                    <article class="card<?= $playable ? ' card--playable' : ' card--soon' ?><?= $i === 0 ? ' card--lead' : '' ?>" style="--accent:<?= e($card['accent']) ?>;--rd:<?= $i * 110 ?>ms" data-reveal>
                        <div class="card__art">
                            <?= art_card($card['art']) ?>
                            <span class="card__era"><?= e($card['era']) ?></span>
                            <span class="card__chapter">Chapter <?= ['I', 'II', 'III'][$i] ?? '' ?></span>
                        </div>
                        <div class="card__body">
                            <h3 class="card__title"><?= e($card['title']) ?></h3>
                            <p class="card__q"><?= e($card['question']) ?></p>
                            <p class="card__teaser"><?= e($card['teaser']) ?></p>
                            <div class="card__foot">
                                <?php if ($playable): ?>
                                    <a class="card__cta" href="scenario.php?slug=<?= e($card['slug']) ?>">
                                        <span>Enter scenario</span><?= icon('arrow') ?>
                                    </a>
                                    <span class="card__pill">Playable now</span>
                                <?php else: ?>
                                    <span class="card__soon-label"><?= icon('scroll') ?> In the scriptorium</span>
                                    <span class="card__pill card__pill--muted">Coming soon</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ============ HOW ============ -->
    <section class="section how" id="how" aria-labelledby="howTitle">
        <div class="wrap">
            <header class="section__head section__head--center" data-reveal>
                <p class="kicker">How it works</p>
                <h2 class="section__title" id="howTitle">Three steps into<br><em>another history.</em></h2>
            </header>

            <ol class="steps">
                <li class="step" data-reveal style="--rd:0ms">
                    <span class="step__num">I</span>
                    <span class="step__line" aria-hidden="true"></span>
                    <h3 class="step__title">Enter a turning point</h3>
                    <p class="step__text">A real moment in history, drawn on a map and told in scenes. The facts are marked. The “what if” is yours.</p>
                </li>
                <li class="step" data-reveal style="--rd:120ms">
                    <span class="step__num">II</span>
                    <span class="step__line" aria-hidden="true"></span>
                    <h3 class="step__title">Make a decision</h3>
                    <p class="step__text">Two choices. No take-backs — unless you walk back down your own timeline and pull a different thread.</p>
                </li>
                <li class="step" data-reveal style="--rd:240ms">
                    <span class="step__num">III</span>
                    <span class="step__line" aria-hidden="true"></span>
                    <h3 class="step__title">Watch the line branch</h3>
                    <p class="step__text">Your decisions grow into a tree. Each path leads to a different present, and each present has its own cost.</p>
                </li>
            </ol>
        </div>
    </section>

    <!-- ============ CTA BAND ============ -->
    <section class="band" data-reveal>
        <div class="band__glow" aria-hidden="true"></div>
        <div class="wrap band__inner">
            <p class="band__kicker">Chapter I is open</p>
            <h2 class="band__title">The Library of Alexandria<br><em>is on fire.</em></h2>
            <p class="band__text">48 BC. The scrolls are one street away from the flames. You have twenty minutes and a ship at the quay.</p>
            <a class="btn btn--gold" href="scenario.php?slug=alexandria"><span>Pull the first thread</span><?= icon('arrow') ?></a>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
