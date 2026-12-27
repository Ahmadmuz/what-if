<?php
/**
 * WHAT IF? — map projection helpers.
 * The base map (data/geo/mediterranean.php) comes from Natural Earth 1:10m data
 * (public domain), projected with Mercator. Cities, routes, zones and labels are
 * placed from real latitude/longitude through the same projection, so everything
 * lines up with the coastlines.
 */
declare(strict_types=1);

/** Load the generated base map (cached). */
function geo_base(): array
{
    static $base = null;
    if ($base === null) {
        $base = require WHATIF_ROOT . '/data/geo/mediterranean.php';
    }
    return $base;
}

/** Load the small world locator inset (cached). */
function geo_world(): array
{
    static $world = null;
    if ($world === null) {
        $world = require WHATIF_ROOT . '/data/geo/world.php';
    }
    return $world;
}

/** Project latitude/longitude to world inset units (matches tools/build-map-data.php). */
function geo_world_xy(float $lat, float $lon): array
{
    $w = geo_world();
    $lat = max((float) $w['bbox'][1], min((float) $w['bbox'][3], $lat));
    $lon = max((float) $w['bbox'][0], min((float) $w['bbox'][2], $lon));
    $merc = rad2deg(log(tan(M_PI / 4 + deg2rad($lat) / 2)));
    return [
        round(($lon - (float) $w['bbox'][0]) / ((float) $w['bbox'][2] - (float) $w['bbox'][0]) * (float) $w['w'], 1),
        round(((float) $w['mercTop'] - $merc) / ((float) $w['mercTop'] - (float) $w['mercBottom']) * (float) $w['h'], 1),
    ];
}

/** Project latitude/longitude (degrees) to map units (SVG user units). */
function geo_xy(float $lat, float $lon): array
{
    $b = geo_base();
    $merc = rad2deg(log(tan(M_PI / 4 + deg2rad($lat) / 2)));
    return [
        round(($lon - $b['bbox'][0]) * $b['scale'], 1),
        round(($b['mercTop'] - $merc) * $b['scale'], 1),
    ];
}

/** Smooth SVG path through a list of [lat, lon] waypoints (Catmull-Rom → Bezier). */
function geo_curve(array $via, float $tension = 1.0): string
{
    $pts = [];
    foreach ($via as $p) {
        $pts[] = geo_xy((float) $p[0], (float) $p[1]);
    }
    $n = count($pts);
    if ($n < 2) return '';
    $d = 'M' . $pts[0][0] . ',' . $pts[0][1];
    for ($i = 0; $i < $n - 1; $i++) {
        $p0 = $pts[max(0, $i - 1)];
        $p1 = $pts[$i];
        $p2 = $pts[$i + 1];
        $p3 = $pts[min($n - 1, $i + 2)];
        $c1x = $p1[0] + ($p2[0] - $p0[0]) / 6 * $tension;
        $c1y = $p1[1] + ($p2[1] - $p0[1]) / 6 * $tension;
        $c2x = $p2[0] - ($p3[0] - $p1[0]) / 6 * $tension;
        $c2y = $p2[1] - ($p3[1] - $p1[1]) / 6 * $tension;
        $d .= ' C' . round($c1x, 1) . ',' . round($c1y, 1) . ' '
            . round($c2x, 1) . ',' . round($c2y, 1) . ' '
            . $p2[0] . ',' . $p2[1];
    }
    return $d;
}

/** Closed SVG path for a soft elliptical zone around a real point (degrees). */
function geo_zone_path(float $lat, float $lon, float $rxDeg, float $ryDeg, float $rot = 0.0): string
{
    $d = '';
    $steps = 36;
    $cosR = cos(deg2rad($rot));
    $sinR = sin(deg2rad($rot));
    for ($i = 0; $i < $steps; $i++) {
        $a = $i / $steps * M_PI * 2;
        $dx = cos($a) * $rxDeg;
        $dy = sin($a) * $ryDeg;
        $x = $dx * $cosR - $dy * $sinR;
        $y = $dx * $sinR + $dy * $cosR;
        [$px, $py] = geo_xy($lat + $y, $lon + $x);
        $d .= ($i === 0 ? 'M' : 'L') . $px . ',' . $py;
    }
    return $d . 'Z';
}
