<?php
/**
 * WHAT IF? — historical map drawn as an editorial chart.
 *
 * Base layer: Natural Earth 1:10m land, lakes, rivers and coastlines (public
 * domain), built by tools/build-map-data.php. Every city, route, zone and label below is placed from
 * real latitude/longitude, so it sits correctly on the coastlines. No political
 * borders are drawn: they are disputed for these periods.
 *
 * Layers, bottom to top:
 *   graticule, land, lakes, rivers, geographic names, reach zones (fictional overlay),
 *   realm labels (one group per scene year), real sea/land lanes, focus ring,
 *   cities, attested places (Alexandria area; shown when zoomed in).
 *
 * Optional scenario keys used here:
 *   places       => [ ['id','label','lat','lon','kind' => harbour|quarter|site|island,
 *                      'note','side' => left|right|above|below,'dx','dy','major' => bool] ]
 *   placesTitle  => string (small italic caption inside the map, e.g. "Alexandria: attested places")
 *
 * Zoom, pan and the region notes are handled by assets/js/map.js (window.WhatifMap).
 * The visuals live in assets/css/map.css.
 */
declare(strict_types=1);

function art_map(array $scenario): string
{
    $base = geo_base();
    $W = (int) $base['w'];
    $H = (int) $base['h'];

    /* Graticule every 5° with degree labels, like a printed atlas */
    $grid = '';
    $gridLabels = '';
    for ($lon = 10; $lon <= 40; $lon += 5) {
        [$x] = geo_xy(30, $lon);
        $grid .= '<line x1="' . $x . '" y1="0" x2="' . $x . '" y2="' . $H . '"/>';
        $gridLabels .= '<text class="map__grid-label" x="' . ($x + 5) . '" y="17">' . $lon . '°E</text>';
    }
    for ($lat = 25; $lat <= 45; $lat += 5) {
        [, $y] = geo_xy($lat, 25);
        $grid .= '<line x1="0" y1="' . $y . '" x2="' . $W . '" y2="' . $y . '"/>';
        $gridLabels .= '<text class="map__grid-label" x="7" y="' . round($y - 5, 1) . '">' . $lat . '°N</text>';
    }

    /* Natural Earth land, lakes and rivers */
    $land = '';
    foreach ($base['land'] as $d) {
        $land .= '<path d="' . $d . '"/>';
    }
    $lakes = '';
    foreach ($base['lakes'] ?? [] as $d) {
        $lakes .= '<path d="' . $d . '"/>';
    }
    $rivers = '';
    foreach ($base['rivers'] as $d) {
        $rivers .= '<path d="' . $d . '"/>';
    }

    /* Sea, island and river names */
    $geoLabels = '';
    foreach ($scenario['seas'] ?? [] as $s) {
        [$x, $y] = geo_xy((float) $s['lat'], (float) $s['lon']);
        $rot = isset($s['rot']) ? ' transform="rotate(' . (float) $s['rot'] . ' ' . $x . ' ' . $y . ')"' : '';
        $geoLabels .= '<text class="map__sea-name map__sea-name--' . e($s['size'] ?? 'sm') . '" x="' . $x . '" y="' . $y . '" text-anchor="middle"' . $rot . '>' . e($s['t']) . '</text>';
    }
    foreach ($scenario['islands'] ?? [] as $s) {
        [$x, $y] = geo_xy((float) $s['lat'], (float) $s['lon']);
        $geoLabels .= '<text class="map__island-name" x="' . $x . '" y="' . $y . '" text-anchor="middle">' . e($s['t']) . '</text>';
    }
    if (!empty($scenario['riversLabel'])) {
        $r = $scenario['riversLabel'];
        [$x, $y] = geo_xy((float) $r['lat'], (float) $r['lon']);
        $geoLabels .= '<text class="map__river-name" x="' . $x . '" y="' . $y . '" text-anchor="middle" transform="rotate(68 ' . $x . ' ' . $y . ')">' . e($r['t']) . '</text>';
    }

    /* Fictional "reach of the Library" zones, drawn around real regions */
    $regions = '';
    foreach ($scenario['regions'] ?? [] as $key => $r) {
        $d = geo_zone_path((float) $r['lat'], (float) $r['lon'], (float) $r['rx'], (float) $r['ry'], (float) ($r['rot'] ?? 0));
        $regions .= '<path class="region" data-region="' . e($key) . '" data-label="' . e($r['label']) . '"'
            . ' data-note="' . e($r['note']) . '" data-rule="' . (int) $r['rule'] . '" tabindex="0" role="button"'
            . ' aria-pressed="false" aria-label="' . e($r['label']) . '. Fictional reach zone in this alternate history. Learn about this region." d="' . $d . '">'
            . '<title>' . e($r['label']) . ' — reach of the Library (fictional overlay)</title></path>';
    }

    /* Real lanes: smooth curves through checked waypoints. Each lane carries a
       small travelling spark (animated in the browser; hidden for reduced motion). */
    $routes = '';
    $routeIndex = 0;
    foreach ($scenario['routes'] ?? [] as $to => $route) {
        $routeIndex++;
        $rid = 'route-' . preg_replace('/[^a-z0-9_-]+/i', '-', (string) $to) . '-' . $routeIndex;
        $routes .= '<path id="' . e($rid) . '" class="route" data-to="' . e($to) . '" data-city="' . e($route['city'] ?? '') . '" d="' . geo_curve($route['via']) . '"/>'
            . '<circle class="route__spark" r="2.4" aria-hidden="true"><animateMotion dur="' . (5 + ($routeIndex % 4)) . 's" repeatCount="indefinite" rotate="auto"><mpath href="#' . e($rid) . '"/></animateMotion></circle>';
    }

    /* Realm labels: one group per scene year. Verified historical names. */
    $groups = [];
    foreach (array_merge($scenario['nodes'] ?? [], $scenario['endings'] ?? []) as $d) {
        $key = $d['year'];
        if (isset($groups[$key])) continue;
        $g = '';
        foreach ($d['mapRealm'] ?? [] as $l) {
            [$x, $y] = geo_xy((float) $l['lat'], (float) $l['lon']);
            $g .= '<text class="realm-label realm-label--' . e($l['size'] ?? 'sm') . '" x="' . $x . '" y="' . $y . '" text-anchor="middle">' . e($l['t']) . '</text>';
        }
        $groups[$key] = '<g class="map__realm" data-realm="' . e($key) . '">' . $g . '</g>';
    }
    $realms = implode('', $groups);

    /* Cities at their real coordinates */
    $cities = '';
    $ax = 0.0;
    $ay = 0.0;
    foreach ($scenario['cities'] ?? [] as $c) {
        [$x, $y] = geo_xy((float) $c['lat'], (float) $c['lon']);
        $lvl = $c['level'] ?? 'minor';
        if ($lvl === 'lead') { $ax = (float) $x; $ay = (float) $y; }
        $r = $lvl === 'lead' ? 4.8 : ($lvl === 'major' ? 3.2 : 2.3);
        $halo = $lvl === 'lead' ? 13 : ($lvl === 'major' ? 8.5 : 6.5);
        $cities .= '<g class="city city--' . e($c['id']) . ' city--' . e($lvl) . '" data-city="' . e($c['id']) . '">'
            . '<circle class="city__halo" cx="' . $x . '" cy="' . $y . '" r="' . $halo . '"/>'
            . '<circle class="city__dot" cx="' . $x . '" cy="' . $y . '" r="' . $r . '"/>'
            . '<text x="' . round($x + (float) ($c['dx'] ?? 8), 1) . '" y="' . round($y + (float) ($c['dy'] ?? 4), 1) . '" text-anchor="' . e($c['anchor'] ?? 'start') . '">' . e($c['name']) . '</text>'
            . '</g>';
    }
    if ($ax === 0.0 && $ay === 0.0) {
        /* Fallback if no lead city is defined: Alexandria. */
        [$ax, $ay] = geo_xy(31.20, 29.92);
    }

    /* Attested places around Alexandria (harbours, quarters, monuments).
       Coordinates come from the scenario data; nothing is placed by guesswork.
       Hidden until the map is zoomed in (see map.css / map.js). */
    $places = '';
    foreach ($scenario['places'] ?? [] as $p) {
        if (!isset($p['lat'], $p['lon'])) continue;
        [$x, $y] = geo_xy((float) $p['lat'], (float) $p['lon']);
        $kind = (string) ($p['kind'] ?? 'site');
        $side = (string) ($p['side'] ?? 'right');
        $dx = (float) ($p['dx'] ?? 0);
        $dy = (float) ($p['dy'] ?? 0);
        if ($side === 'left')       { $tx = $x - 10 + $dx; $ty = $y + 5 + $dy;  $anchor = 'end'; }
        elseif ($side === 'above')  { $tx = $x + $dx;      $ty = $y - 10 + $dy; $anchor = 'middle'; }
        elseif ($side === 'below')  { $tx = $x + $dx;      $ty = $y + 19 + $dy; $anchor = 'middle'; }
        else                        { $tx = $x + 10 + $dx; $ty = $y + 5 + $dy;  $anchor = 'start'; }
        $label = (string) ($p['label'] ?? '');
        if ($label === '') continue;
        $tip = $label . (!empty($p['note']) ? ' — ' . $p['note'] : '');
        $places .= '<g class="place place--' . e($kind) . (!empty($p['major']) ? ' place--major' : '') . '" data-place="' . e($p['id'] ?? '') . '">'
            . '<title>' . e($tip) . '</title>'
            . '<rect class="place__mark" x="' . round($x - 2.6, 1) . '" y="' . round($y - 2.6, 1) . '" width="5.2" height="5.2"/>'
            . '<text x="' . round($tx, 1) . '" y="' . round($ty, 1) . '" text-anchor="' . $anchor . '">' . e($label) . '</text>'
            . '</g>';
    }
    $placesTitle = '';
    if (!empty($scenario['placesTitle'])) {
        $placesTitle = '<text class="map__places-title" x="22" y="34">' . e((string) $scenario['placesTitle']) . '</text>';
    }
    /* The dashed focus ring is drawn only when attested places are present:
       at this map extent (36° wide) sub-city sites sit within a few pixels of
       each other, so they need a much deeper zoom to be readable. */
    $focusRing = $places !== ''
        ? '<circle class="map__place-ring" cx="' . round($ax, 1) . '" cy="' . round($ay, 1) . '" r="17"/>'
        : '';

    $scale = 200 / (111.32 * cos(deg2rad(35))) * (float) $base['scale']; // 200 km at 35°N in map units

    /* Small world locator inset: real Natural Earth world outline with a box
       around the Eastern Mediterranean and a dot at Alexandria. */
    $world = geo_world();
    $worldLand = '';
    foreach ($world['land'] ?? [] as $d) {
        $worldLand .= '<path d="' . $d . '"/>';
    }
    [$wx1, $wy1] = geo_world_xy(46.5, 8.0);
    [$wx2, $wy2] = geo_world_xy(22.0, 44.0);
    [$wax, $way] = geo_world_xy(31.2, 29.92);
    $insetW = (int) $world['w'];
    $insetH = (int) $world['h'];
    $insetX = 22;
    $insetY = $H - $insetH - 46;

    ob_start(); ?>
    <svg id="mapSvg" class="map" viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-labelledby="mapTitle" aria-describedby="mapHint"
         data-bbox="<?= e(implode(',', array_map(static fn($v) => (string) $v, $base['bbox']))) ?>" data-merc-top="<?= e((string) $base['mercTop']) ?>">
        <title id="mapTitle">Map of the Eastern Mediterranean, drawn from Natural Earth coastlines</title>
        <defs>
            <radialGradient id="m-reach" cx=".5" cy=".5" r=".5">
                <stop offset="0" stop-color="#8e2f1d" stop-opacity=".42"/>
                <stop offset=".55" stop-color="#8e2f1d" stop-opacity=".2"/>
                <stop offset="1" stop-color="#8e2f1d" stop-opacity="0"/>
            </radialGradient>
        </defs>

        <rect class="map__sea" width="<?= $W ?>" height="<?= $H ?>" fill="#cfdad5"/>

        <g id="mapViewport">
            <g class="map__grid" stroke="#1f1a15" stroke-width=".6" opacity=".13"><?= $grid ?></g>
            <g class="map__grid-labels"><?= $gridLabels ?></g>
            <g class="map__land"><?= $land ?></g>
            <g class="map__lakes"><?= $lakes ?></g>
            <g class="map__rivers"><?= $rivers ?></g>
            <g class="map__geo"><?= $geoLabels ?></g>
            <g class="map__regions"><?= $regions ?></g>
            <g class="map__realms"><?= $realms ?></g>
            <g class="map__routes"><?= $routes ?></g>
            <?= $focusRing ?>
            <g class="map__ripple" id="mapRipple" aria-hidden="true">
                <circle class="map-pulse" cx="<?= round($ax, 1) ?>" cy="<?= round($ay, 1) ?>" r="14"/>
                <circle class="map-pulse map-pulse--b" cx="<?= round($ax, 1) ?>" cy="<?= round($ay, 1) ?>" r="14"/>
            </g>
            <g class="map__cities"><?= $cities ?></g>
            <g class="map__places"><?= $places ?></g>
        </g>

        <?= $placesTitle ?>

        <g class="map__inset" transform="translate(<?= $insetX ?> <?= $insetY ?>)" pointer-events="none" aria-hidden="true">
            <title>World locator: the Eastern Mediterranean</title>
            <rect class="map__inset-frame" x="-4" y="-4" width="<?= $insetW + 8 ?>" height="<?= $insetH + 8 ?>"/>
            <rect class="map__inset-sea" width="<?= $insetW ?>" height="<?= $insetH ?>"/>
            <g class="map__inset-land"><?= $worldLand ?></g>
            <rect class="map__inset-box" x="<?= $wx1 ?>" y="<?= $wy1 ?>" width="<?= round($wx2 - $wx1, 1) ?>" height="<?= round($wy2 - $wy1, 1) ?>"/>
            <circle class="map__inset-dot" cx="<?= $wax ?>" cy="<?= $way ?>" r="3"/>
        </g>

        <g class="map__compass" transform="translate(<?= $W - 56 ?> 62)" pointer-events="none" aria-hidden="true">
            <circle r="22" fill="none" stroke="#1f1a15" stroke-width=".8" opacity=".55"/>
            <circle r="15" fill="none" stroke="#1f1a15" stroke-width=".5" opacity=".3"/>
            <path d="M0,-22 L4.2,-4 L0,0 L-4.2,-4 Z" fill="#1f1a15"/>
            <path d="M0,22 L4.2,4 L0,0 L-4.2,4 Z" fill="none" stroke="#1f1a15" stroke-width=".7"/>
            <path d="M-22,0 L-4,-4.2 L0,0 L-4,4.2 Z M22,0 L4,-4.2 L0,0 L4,4.2 Z" fill="none" stroke="#1f1a15" stroke-width=".7"/>
            <text y="-27" text-anchor="middle">N</text>
        </g>

        <g class="map__scale" transform="translate(24 <?= $H - 22 ?>)" pointer-events="none" aria-hidden="true">
            <path d="M0,0 h<?= round($scale, 1) ?> M0,-4 v8 M<?= round($scale, 1) ?>,-4 v8"/>
            <text x="0" y="-9">200 km at 35°N</text>
        </g>
        <text class="map__credit" x="<?= $W - 20 ?>" y="<?= $H - 16 ?>" text-anchor="end" pointer-events="none">Coastlines: Natural Earth 1:10m (public domain)</text>
    </svg>
    <?php
    return (string) ob_get_clean();
}
