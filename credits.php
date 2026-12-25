<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/art.php';

$pageTitle = 'Credits and licences — WHAT IF?';
$active    = 'credits';
$bodyClass = 'page-credits';
require __DIR__ . '/includes/header.php';
?>
<main id="main" class="page">
    <div class="wrap page__wrap">
        <p class="kicker">Credits and licences</p>
        <h1 class="page__title">What this site is<br><em>made of.</em></h1>
        <p class="page__lede">Everything visual in this prototype is either hand-written vector art or openly licensed. Nothing was generated with AI. Nothing is paid. Any third-party asset keeps its credit here.</p>

        <div class="credit-grid">
            <section class="credit" data-reveal>
                <h2>Typography</h2>
                <ul>
                    <li><strong>Cormorant Garamond</strong> by Christian Thalmann (Catharsis Fonts). SIL Open Font License 1.1. Files are stored locally in <code>assets/fonts/</code>.</li>
                    <li><strong>Inter</strong> by Rasmus Andersson. SIL Open Font License 1.1. Stored locally in <code>assets/fonts/</code>.</li>
                </ul>
            </section>

            <section class="credit" data-reveal>
                <h2>Artwork</h2>
                <ul>
                    <li><strong>Hero scene, card illustrations, map, icons and favicon</strong>: original SVG drawn for this project. No licence needed. Animation is pure CSS.</li>
                    <li><strong>Grain texture</strong>: SVG noise filter drawn for this project.</li>
                </ul>
            </section>

            <section class="credit" data-reveal>
                <h2>Code</h2>
                <ul>
                    <li><strong>No animation library and no icon library</strong> is loaded. The prototype uses plain JavaScript, CSS and SVG.</li>
                    <li>PHP 8, HTML5 and MySQL (optional, for saving timelines).</li>
                </ul>
            </section>

            <section class="credit credit--wide" data-reveal>
                <h2>Free historical assets for the next chapters</h2>
                <p>When you expand the scenarios, these sources give you art you can use legally. Always open the file page, read its licence, and copy the credit line into this page.</p>
                <ul>
                    <li><strong>Wikimedia Commons</strong> — public-domain engravings, paintings and old maps. Each file page states its licence and author. Public-domain files need no attribution, but a credit is recommended. <a href="https://commons.wikimedia.org/wiki/Commons:Reusing_content_outside_Wikimedia" target="_blank" rel="noopener">Reuse guide</a>.</li>
                    <li><strong>The Met Museum, Open Access</strong> — CC0 images of historical objects and paintings. <a href="https://www.metmuseum.org/about-the-met/policies-and-documents/open-access" target="_blank" rel="noopener">Open Access policy</a>.</li>
                    <li><strong>Smithsonian Open Access</strong> — CC0 images and records. <a href="https://www.si.edu/openaccess" target="_blank" rel="noopener">Open Access</a>.</li>
                    <li><strong>Library of Congress</strong> — free-to-use historical maps and prints; check the rights note on each item. <a href="https://www.loc.gov/free-to-use/" target="_blank" rel="noopener">Free to Use sets</a>.</li>
                    <li><strong>Old Book Illustrations</strong> — public-domain book engravings. <a href="https://www.oldbookillustrations.com/" target="_blank" rel="noopener">oldbookillustrations.com</a>.</li>
                    <li><strong>Open-source icon sets</strong>: Lucide (ISC), Tabler Icons (MIT), Phosphor (MIT). The prototype uses its own inline icons.</li>
                </ul>
                <p class="credit__note">For maps: a public-domain historical map makes a beautiful background layer. Use a simplified SVG for the interactive territory layer, or a public-domain map from Wikimedia Commons as a texture under the SVG highlights.</p>
            </section>
        </div>

        <p class="page__back"><a class="btn btn--ghost" href="index.php"><?= icon('back') ?><span>Back to the homepage</span></a></p>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
