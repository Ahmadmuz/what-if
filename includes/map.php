<?php
/**
 * WHAT IF? — interactive historical map.
 *
 * Base layer: Natural Earth 1:50m coastlines and rivers (public domain), built by
 * tools/build-map-data.php. Every city, route, zone and label below is placed from
 * real latitude/longitude, so it sits correctly on the coastlines.
 *
 * Layers, bottom to top:
 *   graticule, land, rivers, geographic names, reach zones (fictional overlay),
 *   realm labels (one group per scene year), real sea/land lanes, cities.
 *
 * Zoom and pan are applied by scenario.js to #mapViewport.
 */
declare(strict_types=1);

function art_map(array $scenario): string
{
    $base = geo_base();
    $W = (int) $base['w'];
    $H = (int) $base['h'];

    /* Graticule every 5° */
    $grid = '';
    for ($lon = 10; $lon <= 40; $lon += 5) {
        [$x] = geo_xy(30, $lon);
        $grid .= '<line x1="' . $x . '" y1="0" x2="' . $x . '" y2="' . $H . '"/>';
    }
    for ($lat = 25; $lat <= 45; $lat += 5) {
        [, $y] = geo_xy($lat, 25);
        $grid .= '<line x1="0" y1="' . $y . '" x2="' . $W . '" y2="' . $y . '"/>';
    }

    /* Natural Earth land and rivers */
    $land = '';
    foreach ($base['land'] as $d) {
        $land .= '<path d="' . $d . '"/>';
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
            . ' aria-label="' . e($r['label']) . ' — learn about this region" d="' . $d . '">'
            . '<title>' . e($r['label']) . ' — reach of the Library (fictional overlay)</title></path>';
    }

    /* Real lanes: smooth curves through verified waypoints */
    $routes = '';
    foreach ($scenario['routes'] ?? [] as $to => $route) {
        $routes .= '<path class="route" data-to="' . e($to) . '" data-city="' . e($route['city'] ?? '') . '" d="' . geo_curve($route['via']) . '"/>';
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
    foreach ($scenario['cities'] ?? [] as $c) {
        [$x, $y] = geo_xy((float) $c['lat'], (float) $c['lon']);
        $lvl = $c['level'] ?? 'minor';
        $r = $lvl === 'lead' ? 4.8 : ($lvl === 'major' ? 3.2 : 2.3);
        $halo = $lvl === 'lead' ? 13 : ($lvl === 'major' ? 8.5 : 6.5);
        $cities .= '<g class="city city--' . e($c['id']) . ' city--' . e($lvl) . '" data-city="' . e($c['id']) . '">'
            . '<circle class="city__halo" cx="' . $x . '" cy="' . $y . '" r="' . $halo . '"/>'
            . '<circle class="city__dot" cx="' . $x . '" cy="' . $y . '" r="' . $r . '"/>'
            . '<text x="' . round($x + (float) ($c['dx'] ?? 8), 1) . '" y="' . round($y + (float) ($c['dy'] ?? 4), 1) . '" text-anchor="' . e($c['anchor'] ?? 'start') . '">' . e($c['name']) . '</text>'
            . '</g>';
    }

    [$ax, $ay] = geo_xy(31.20, 29.92);
    $scale = 200 / (111.32 * cos(deg2rad(35))) * (float) $base['scale']; // 200 km at 35°N in map units

    ob_start(); ?>
    <svg id="mapSvg" class="map" viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-labelledby="mapTitle" aria-describedby="mapHint">
        <title id="mapTitle">Map of the Eastern Mediterranean, drawn from Natural Earth coastlines</title>
        <defs>
            <radialGradient id="m-sea" cx=".5" cy=".46" r=".72">
                <stop offset="0" stop-color="#16232c"/><stop offset=".68" stop-color="#0d161c"/><stop offset="1" stop-color="#070c10"/>
            </radialGradient>
            <linearGradient id="m-land" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#3a2f1f"/><stop offset="1" stop-color="#221a11"/>
            </linearGradient>
            <radialGradient id="m-reach" cx=".5" cy=".5" r=".5">
                <stop offset="0" stop-color="#f4c878" stop-opacity=".62"/>
                <stop offset=".55" stop-color="#d9a94e" stop-opacity=".26"/>
                <stop offset="1" stop-color="#d9a94e" stop-opacity="0"/>
            </radialGradient>
            <radialGradient id="m-vignette" cx=".5" cy=".5" r=".78">
                <stop offset=".58" stop-color="#000" stop-opacity="0"/><stop offset="1" stop-color="#000" stop-opacity=".55"/>
            </radialGradient>
        </defs>

        <rect width="<?= $W ?>" height="<?= $H ?>" fill="url(#m-sea)"/>

        <g id="mapViewport">
            <g class="map__grid" stroke="#c9a25c" stroke-width=".6" opacity=".08"><?= $grid ?></g>
            <g class="map__land"><?= $land ?></g>
            <g class="map__rivers"><?= $rivers ?></g>
            <g class="map__geo"><?= $geoLabels ?></g>
            <g class="map__regions"><?= $regions ?></g>
            <g class="map__realms"><?= $realms ?></g>
            <g class="map__routes"><?= $routes ?></g>
            <g class="map__ripple" id="mapRipple" aria-hidden="true">
                <circle class="map-pulse" cx="<?= $ax ?>" cy="<?= $ay ?>" r="14"/>
                <circle class="map-pulse map-pulse--b" cx="<?= $ax ?>" cy="<?= $ay ?>" r="14"/>
            </g>
            <g class="map__cities"><?= $cities ?></g>
        </g>

        <rect width="<?= $W ?>" height="<?= $H ?>" fill="url(#m-vignette)" pointer-events="none"/>

        <g class="map__compass" transform="translate(<?= $W - 62 ?> 68)" pointer-events="none">
            <circle r="24" fill="rgba(8,7,6,.5)" stroke="#d9a94e" stroke-width="1" opacity=".5"/>
            <circle r="17" fill="none" stroke="#d9a94e" stroke-width=".6" opacity=".3"/>
            <path d="M0,-24 L4.6,-4 L0,0 L-4.6,-4 Z" fill="#e0b25c"/>
            <path d="M0,24 L4.6,4 L0,0 L-4.6,4 Z" fill="#8a6a36"/>
            <path d="M-24,0 L-4,-4.6 L0,0 L-4,4.6 Z" fill="#8a6a36"/>
            <path d="M24,0 L4,-4.6 L0,0 L4,4.6 Z" fill="#8a6a36"/>
            <text y="-29" text-anchor="middle">N</text>
        </g>

        <g class="map__scale" transform="translate(24 <?= $H - 22 ?>)" pointer-events="none">
            <path d="M0,0 h<?= round($scale, 1) ?> M0,-4 v8 M<?= round($scale, 1) ?>,-4 v8"/>
            <text x="0" y="-9">200 km at 35°N</text>
        </g>
        <text class="map__credit" x="<?= $W - 20 ?>" y="<?= $H - 16 ?>" text-anchor="end" pointer-events="none">Coastlines and rivers: Natural Earth 1:50m (public domain)</text>
    </svg>
    <?php
    return (string) ob_get_clean();
}
