<?php
/**
 * Shared page header. Set before including:
 *   $pageTitle (string), $active (string), $bodyClass (string)
 */
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/art.php';

$pageTitle = $pageTitle ?? 'WHAT IF? — Alternate History Engine';
$active    = $active ?? '';
$bodyClass = $bodyClass ?? '';
$metaDesc  = $metaDesc ?? 'WHAT IF? is an interactive alternate-history engine. Explore historical scenarios, make decisions and watch your timeline branch.';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($metaDesc) ?>">
    <meta name="theme-color" content="#080706">
    <link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
    <link rel="preload" href="assets/fonts/cormorantgaramond-normal-500.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="assets/fonts/inter-normal-400.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e(asset('css/fonts.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/whatif.css')) ?>">
    <?php if (!empty($extraCss)): ?><link rel="stylesheet" href="<?= e(asset($extraCss)) ?>"><?php endif; ?>
    <script>document.documentElement.classList.add('js');</script>
</head>
<body class="<?= e($bodyClass) ?>">
<a class="skip" href="#main">Skip to content</a>
<div class="grain" aria-hidden="true"></div>

<header class="site-head" id="siteHead">
    <div class="site-head__inner">
        <a class="brand" href="index.php" aria-label="WHAT IF? home">
            <span class="brand__mark" aria-hidden="true">
                <svg viewBox="0 0 40 40" fill="none">
                    <circle cx="20" cy="20" r="18.5" stroke="currentColor" stroke-width="1" opacity=".35"/>
                    <circle cx="20" cy="20" r="13" stroke="currentColor" stroke-width=".7" opacity=".22"/>
                    <path d="M20 5.5 L22.6 17.4 L34.5 20 L22.6 22.6 L20 34.5 L17.4 22.6 L5.5 20 L17.4 17.4 Z" fill="currentColor"/>
                    <circle cx="20" cy="20" r="2.4" fill="#080706"/>
                </svg>
            </span>
            <span class="brand__word">WHAT IF<span class="brand__q">?</span></span>
        </a>
        <nav class="site-nav" aria-label="Main">
            <a href="index.php#scenarios"<?= nav_active('scenarios', $active) ?>>Scenarios</a>
            <a href="index.php#how"<?= nav_active('how', $active) ?>>How it works</a>
            <a href="credits.php"<?= nav_active('credits', $active) ?>>Credits</a>
        </nav>
        <a class="site-head__cta" href="scenario.php?slug=alexandria">Enter a scenario</a>
    </div>
</header>
