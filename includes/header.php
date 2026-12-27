<?php
/**
 * Shared page header. Set before including:
 *   $pageTitle (string), $active (string), $bodyClass (string)
 */
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/art.php';
require_once __DIR__ . '/db.php';

/* Admin link is shown only to a signed-in admin on the full (PHP) site.
   The static GitHub Pages export never starts a session or shows live links. */
$whatifHeaderUser = null;
if (!whatif_is_static() && whatif_db_configured()) {
    require_once __DIR__ . '/accounts.php';
    $whatifHeaderUser = whatif_current_user();
}

/* Baseline security headers for every HTML page. */
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header("Content-Security-Policy: frame-ancestors 'self'");
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()');
    header_remove('X-Powered-By');
}

$pageTitle = $pageTitle ?? 'WHAT IF? — An interactive history journal';
$active    = $active ?? '';
$bodyClass = $bodyClass ?? '';
$metaDesc  = $metaDesc ?? 'WHAT IF? is an interactive history journal. Step into a real turning point, make a decision and watch the centuries bend around it.';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($metaDesc) ?>">
    <meta name="theme-color" content="#f2ead9">
    <link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
    <link rel="preload" href="assets/fonts/cormorantgaramond-normal-500.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="assets/fonts/inter-normal-400.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e(asset('css/fonts.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/whatif.css')) ?>">
    <?php if (!empty($extraCss)): foreach ((array) $extraCss as $cssFile): ?><link rel="stylesheet" href="<?= e(asset($cssFile)) ?>"><?php endforeach; endif; ?>
    <link rel="stylesheet" href="<?= e(asset('css/visual.css')) ?>">
    <script>document.documentElement.classList.add('js');</script>
</head>
<body class="<?= e($bodyClass) ?>">

<!-- ============ LOADING SCREEN (decorative, never blocks clicks) ============ -->
<div class="page-loader" id="pageLoader" role="status">
    <span class="sr-only">Loading the page</span>
    <div class="page-loader__inner" aria-hidden="true">
        <p class="page-loader__kicker">Issue 01 · An interactive history journal</p>
        <p class="page-loader__word"><span style="--i:0">W</span><span style="--i:1">H</span><span style="--i:2">A</span><span style="--i:3">T</span><span class="gap"></span><span style="--i:4">I</span><span style="--i:5">F</span><em style="--i:6">?</em></p>
        <span class="page-loader__rule"><i></i></span>
        <p class="page-loader__line">History is not a single line.</p>
    </div>
</div>
<script>window.setTimeout(function(){var l=document.getElementById('pageLoader');if(l){l.classList.add('is-done');}},3800);</script>
<div class="scroll-progress" id="scrollProgress" aria-hidden="true"></div>
<div class="ambient" aria-hidden="true"><span class="ambient__wash"></span><span class="ambient__ring ambient__ring--a"></span><span class="ambient__ring ambient__ring--b"></span><span class="ambient__grain"></span></div>

<a class="skip" href="#main">Skip to content</a>

<header class="site-head" id="siteHead">
    <div class="site-head__inner">
        <a class="brand" href="index.php" aria-label="WHAT IF? home">
            <span class="brand__word">WHAT IF<span class="brand__q">?</span></span>
            <span class="brand__sub">An interactive history journal</span>
        </a>
        <button type="button" class="site-head__menu" id="navToggle" aria-expanded="false" aria-controls="siteNav" aria-label="Open menu"><span class="site-head__menu-txt">Menu</span></button>
        <nav class="site-nav" id="siteNav" aria-label="Main">
            <a href="index.php#chapters"<?= nav_active('scenarios', $active) ?>>Chapters</a>
            <a href="index.php#method"<?= nav_active('how', $active) ?>>Method</a>
            <?php if (!whatif_is_static()): ?><a href="leaderboard.php"<?= nav_active('leaderboard', $active) ?>>Leaderboard</a><?php endif; ?>
            <a href="credits.php"<?= nav_active('credits', $active) ?>>Sources &amp; credits</a>
            <?php if (!whatif_is_static()): ?><a href="account.php"<?= nav_active('account', $active) ?>>Account</a><?php endif; ?>
            <?php if (!whatif_is_static() && $whatifHeaderUser !== null && whatif_is_admin($whatifHeaderUser)): ?><a href="admin/"<?= $active === 'admin' ? ' aria-current="page"' : '' ?>>Admin</a><?php endif; ?>
        </nav>
        <a class="site-head__cta" href="scenario.php?slug=alexandria">Play the chapter</a>
    </div>
</header>
