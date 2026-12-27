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
    <script>document.documentElement.classList.add('js');</script>
</head>
<body class="<?= e($bodyClass) ?>">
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
        <a class="site-head__cta" href="scenario.php?slug=alexandria">Enter Chapter I</a>
    </div>
</header>
