<?php
/**
 * WHAT IF? — build the base map from Natural Earth (public domain).
 *
 * Usage:
 *   php tools/build-map-data.php /tmp/ne/ne_10m_land.geojson /tmp/ne/ne_10m_rivers_lake_centerlines.geojson /tmp/ne/ne_10m_lakes.geojson /tmp/ne/ne_110m_land.geojson
 *
 * Downloads (run once, not needed on the server):
 *   https://raw.githubusercontent.com/nvkelso/natural-earth-vector/master/geojson/ne_10m_land.geojson
 *   https://raw.githubusercontent.com/nvkelso/natural-earth-vector/master/geojson/ne_10m_rivers_lake_centerlines.geojson
 *   https://raw.githubusercontent.com/nvkelso/natural-earth-vector/master/geojson/ne_10m_lakes.geojson
 *   https://raw.githubusercontent.com/nvkelso/natural-earth-vector/master/geojson/ne_110m_land.geojson
 *
 * Output: data/geo/mediterranean.php — projected land, lake and river shapes
 * clipped to the Eastern Mediterranean; and data/geo/world.php — a small
 * world locator inset built from the 1:110m land layer. Natural Earth is in the public domain
 * (https://www.naturalearthdata.com/about/terms-of-use/).
 *
 * Clipping notes: every ring is clipped as a whole. Points outside the map
 * box are never dropped before clipping, because a dropped point turns a
 * curved coast into a long straight chord across the sea.
 */
declare(strict_types=1);

@ini_set('memory_limit', '512M');

if ($argc < 3) {
    fwrite(STDERR, "Usage: php tools/build-map-data.php <land.geojson> <rivers.geojson> [lakes.geojson] [world_land.geojson]\n");
    exit(1);
}

/* Extent of the map (degrees). */
const LON_MIN = 8.0;
const LON_MAX = 44.0;
const LAT_MIN = 22.0;
const LAT_MAX = 46.5;
const MAP_W   = 900.0;

/* Douglas–Peucker tolerances in degrees (about 0.6–1 km at this latitude). */
const TOL_LAND  = 0.010;
const TOL_LAKE  = 0.010;
const TOL_RIVER = 0.012;
/* Drop islets and ponds smaller than this across (about 2–3 km). */
const MIN_SPAN_LAND = 0.030;
const MIN_SPAN_LAKE = 0.045;

/* Rendered height follows from the Mercator projection. */
function merc_deg(float $lat): float
{
    return rad2deg(log(tan(M_PI / 4 + deg2rad($lat) / 2)));
}

$scale = MAP_W / (LON_MAX - LON_MIN);
$mercTop = merc_deg(LAT_MAX);
$mercBottom = merc_deg(LAT_MIN);
$mapH = (int) ceil(($mercTop - $mercBottom) * $scale);

function project(float $lat, float $lon): array
{
    global $scale, $mercTop;
    return [
        round(($lon - LON_MIN) * $scale, 1),
        round(($mercTop - merc_deg($lat)) * $scale, 1),
    ];
}

/** True when a lon/lat bounding box does not touch the map box. */
function bbox_misses(float $minLon, float $minLat, float $maxLon, float $maxLat): bool
{
    return $maxLon < LON_MIN || $minLon > LON_MAX || $maxLat < LAT_MIN || $minLat > LAT_MAX;
}

/** Clip a closed ring against the bounding box in lon/lat space. */
function clip_ring(array $pts): array
{
    if (count($pts) > 1) {
        $first = $pts[0];
        $last  = $pts[count($pts) - 1];
        if (abs($first[0] - $last[0]) < 1e-9 && abs($first[1] - $last[1]) < 1e-9) {
            array_pop($pts);
        }
    }
    if (count($pts) < 3) return [];

    $edges = [
        ['lon', LON_MIN, 1], ['lon', LON_MAX, -1],
        ['lat', LAT_MIN, 1], ['lat', LAT_MAX, -1],
    ];
    foreach ($edges as [$axis, $bound, $dir]) {
        if (count($pts) < 3) return [];
        $out = [];
        $n = count($pts);
        for ($i = 0; $i < $n; $i++) {
            $a = $pts[$i];
            $b = $pts[($i + 1) % $n];
            $av = $axis === 'lon' ? $a[0] : $a[1];
            $bv = $axis === 'lon' ? $b[0] : $b[1];
            $inA = $dir > 0 ? $av >= $bound : $av <= $bound;
            $inB = $dir > 0 ? $bv >= $bound : $bv <= $bound;
            if ($inA) $out[] = $a;
            if ($inA !== $inB) {
                $den = $bv - $av;
                $t = abs($den) < 1e-12 ? 0.0 : ($bound - $av) / $den;
                $out[] = [$a[0] + ($b[0] - $a[0]) * $t, $a[1] + ($b[1] - $a[1]) * $t];
            }
        }
        $pts = $out;
    }
    /* Remove repeated points created along the clip edges. */
    $clean = [];
    foreach ($pts as $p) {
        if ($clean) {
            $q = $clean[count($clean) - 1];
            if (abs($p[0] - $q[0]) < 1e-9 && abs($p[1] - $q[1]) < 1e-9) continue;
        }
        $clean[] = $p;
    }
    if (count($clean) > 2) {
        $a = $clean[0];
        $b = $clean[count($clean) - 1];
        if (abs($a[0] - $b[0]) < 1e-9 && abs($a[1] - $b[1]) < 1e-9) array_pop($clean);
    }
    return $clean;
}

/** Douglas–Peucker simplification in lon/lat space. */
function simplify(array $pts, float $tol): array
{
    $n = count($pts);
    if ($n < 3) return $pts;
    $keep = array_fill(0, $n, false);
    $keep[0] = true;
    $keep[$n - 1] = true;
    $stack = [[0, $n - 1]];
    while ($stack) {
        [$s, $e] = array_pop($stack);
        $maxD = 0.0;
        $idx = -1;
        $ax = $pts[$s][0]; $ay = $pts[$s][1];
        $bx = $pts[$e][0]; $by = $pts[$e][1];
        $dx = $bx - $ax; $dy = $by - $ay;
        $len2 = $dx * $dx + $dy * $dy;
        for ($i = $s + 1; $i < $e; $i++) {
            $px = $pts[$i][0]; $py = $pts[$i][1];
            if ($len2 == 0.0) {
                $d = hypot($px - $ax, $py - $ay);
            } else {
                $t = max(0.0, min(1.0, (($px - $ax) * $dx + ($py - $ay) * $dy) / $len2));
                $d = hypot($px - ($ax + $t * $dx), $py - ($ay + $t * $dy));
            }
            if ($d > $maxD) { $maxD = $d; $idx = $i; }
        }
        if ($maxD > $tol && $idx > 0) {
            $keep[$idx] = true;
            $stack[] = [$s, $idx];
            $stack[] = [$idx, $e];
        }
    }
    $out = [];
    for ($i = 0; $i < $n; $i++) if ($keep[$i]) $out[] = $pts[$i];
    return $out;
}

function bbox_of(array $pts): array
{
    $minLon = 999.0; $maxLon = -999.0; $minLat = 999.0; $maxLat = -999.0;
    foreach ($pts as $p) {
        $minLon = min($minLon, $p[0]); $maxLon = max($maxLon, $p[0]);
        $minLat = min($minLat, $p[1]); $maxLat = max($maxLat, $p[1]);
    }
    return [$minLon, $minLat, $maxLon, $maxLat];
}

function ring_path(array $pts): string
{
    $d = '';
    foreach ($pts as $i => $p) {
        [$x, $y] = project($p[1], $p[0]);
        $d .= ($i === 0 ? 'M' : 'L') . $x . ',' . $y;
    }
    return $d . 'Z';
}

function line_path(array $pts): string
{
    $d = '';
    foreach ($pts as $i => $p) {
        [$x, $y] = project($p[1], $p[0]);
        $d .= ($i === 0 ? 'M' : 'L') . $x . ',' . $y;
    }
    return $d;
}

/** Polygons from a GeoJSON geometry, flattened. */
function polygons_from(array $geom): array
{
    if ($geom['type'] === 'Polygon') return [$geom['coordinates']];
    if ($geom['type'] === 'MultiPolygon') return $geom['coordinates'];
    return [];
}

/** Clip, simplify and keep outer rings from a Polygon/MultiPolygon layer. */
function collect_polygons(array $features, float $tol, float $minSpan, int &$pointCount): array
{
    $paths = [];
    foreach ($features as $f) {
        foreach (polygons_from($f['geometry']) as $poly) {
            foreach ($poly as $ringIndex => $ring) {
                /* Only the outer ring is filled; lakes are drawn on top from
                   their own layer, and inner holes at this scale are lakes. */
                if ($ringIndex > 0) continue;
                if (count($ring) < 3) continue;
                $minLon = 999.0; $maxLon = -999.0; $minLat = 999.0; $maxLat = -999.0;
                $pts = [];
                foreach ($ring as $c) {
                    $lon = (float) $c[0]; $lat = (float) $c[1];
                    $pts[] = [$lon, $lat];
                    $minLon = min($minLon, $lon); $maxLon = max($maxLon, $lon);
                    $minLat = min($minLat, $lat); $maxLat = max($maxLat, $lat);
                }
                if (bbox_misses($minLon, $minLat, $maxLon, $maxLat)) continue;
                $clipped = clip_ring($pts);
                if (count($clipped) < 3) continue;
                [$a, $b, $c2, $d2] = bbox_of($clipped);
                if (($c2 - $a) < $minSpan && ($d2 - $b) < $minSpan) continue;
                $simp = simplify($clipped, $tol);
                if (count($simp) < 3) continue;
                $pointCount += count($simp);
                $paths[] = ring_path($simp);
            }
        }
    }
    return $paths;
}

$land = json_decode((string) file_get_contents($argv[1]), true, 512, JSON_THROW_ON_ERROR);
$rivers = json_decode((string) file_get_contents($argv[2]), true, 512, JSON_THROW_ON_ERROR);
$lakeGeo = $argc >= 4 ? json_decode((string) file_get_contents($argv[3]), true, 512, JSON_THROW_ON_ERROR) : null;

$landPoints = 0;
$landPaths = collect_polygons($land['features'] ?? [], TOL_LAND, MIN_SPAN_LAND, $landPoints);

$lakePoints = 0;
$lakePaths = [];
if (is_array($lakeGeo)) {
    $lakePaths = collect_polygons($lakeGeo['features'] ?? [], TOL_LAKE, MIN_SPAN_LAKE, $lakePoints);
}

/* Rivers: keep the well-known ones in the window (Nile, Orontes, Euphrates,
   Tigris, Danube, Jordan). Each line is split at the map edge. */
$keepRivers = ['Nile', 'Orontes', 'Euphrates', 'Tigris', 'Danube', 'Jordan', 'Nahr'];
$riverPaths = [];
$riverPoints = 0;
foreach ($rivers['features'] ?? [] as $f) {
    $name = (string) ($f['properties']['name'] ?? '');
    $hit = false;
    foreach ($keepRivers as $k) if (stripos($name, $k) !== false) { $hit = true; break; }
    if (!$hit) continue;
    $geom = $f['geometry'];
    $lines = $geom['type'] === 'LineString' ? [$geom['coordinates']] : ($geom['type'] === 'MultiLineString' ? $geom['coordinates'] : []);
    foreach ($lines as $line) {
        $seg = [];
        $flush = static function () use (&$seg, &$riverPaths, &$riverPoints): void {
            if (count($seg) < 2) { $seg = []; return; }
            $simp = simplify($seg, TOL_RIVER);
            if (count($simp) >= 2) {
                $riverPaths[] = line_path($simp);
                $riverPoints += count($simp);
            }
            $seg = [];
        };
        foreach ($line as $c) {
            $lon = (float) $c[0]; $lat = (float) $c[1];
            if ($lon >= LON_MIN && $lon <= LON_MAX && $lat >= LAT_MIN && $lat <= LAT_MAX) {
                $seg[] = [$lon, $lat];
            } else {
                $flush();
            }
        }
        $flush();
    }
}

$out = "<?php\n"
    . "/**\n"
    . " * Generated by tools/build-map-data.php from Natural Earth 1:10m data (public domain).\n"
    . " * Land polygons, lakes and major rivers, clipped to lon " . LON_MIN . "–" . LON_MAX . ", lat " . LAT_MIN . "–" . LAT_MAX . ".\n"
    . " * Mercator projection. Do not edit by hand.\n"
    . " */\n"
    . "return [\n"
    . "    'source' => 'Natural Earth 1:10m land + lakes + rivers (public domain, naturalearthdata.com)',\n"
    . "    'w' => " . (int) MAP_W . ",\n"
    . "    'h' => " . $mapH . ",\n"
    . "    'bbox' => [" . LON_MIN . ", " . LAT_MIN . ", " . LON_MAX . ", " . LAT_MAX . "],\n"
    . "    'scale' => " . $scale . ",\n"
    . "    'mercTop' => " . round($mercTop, 6) . ",\n"
    . "    'land' => [\n";
foreach ($landPaths as $p) $out .= "        '" . $p . "',\n";
$out .= "    ],\n    'lakes' => [\n";
foreach ($lakePaths as $p) $out .= "        '" . $p . "',\n";
$out .= "    ],\n    'rivers' => [\n";
foreach ($riverPaths as $p) $out .= "        '" . $p . "',\n";
$out .= "    ],\n];\n";

$target = dirname(__DIR__) . '/data/geo/mediterranean.php';
@mkdir(dirname($target), 0755, true);
file_put_contents($target, $out);

printf("land rings: %d (%d points), lakes: %d (%d points), rivers: %d (%d points), map %dx%d, output %.1f KB\n",
    count($landPaths), $landPoints, count($lakePaths), $lakePoints, count($riverPaths), $riverPoints, (int) MAP_W, $mapH, strlen($out) / 1024);

/* Optional world locator inset: the same Natural Earth land at 1:110m, in a
   Mercator world frame (latitude -58 to 84; Antarctica is left out). */
if ($argc >= 5) {
    $worldGeo = json_decode((string) file_get_contents($argv[4]), true, 512, JSON_THROW_ON_ERROR);
    $W_W = 156.0;
    $W_H = 88.0;
    $W_LON_MIN = -180.0;
    $W_LON_MAX = 180.0;
    $W_LAT_MIN = -58.0;
    $W_LAT_MAX = 84.0;
    $wTop = merc_deg($W_LAT_MAX);
    $wBottom = merc_deg($W_LAT_MIN);
    $worldPaths = [];
    $worldPoints = 0;
    foreach ($worldGeo['features'] ?? [] as $f) {
        foreach (polygons_from($f['geometry']) as $poly) {
            foreach ($poly as $ringIndex => $ring) {
                if ($ringIndex > 0 || count($ring) < 3) continue;
                $pts = [];
                foreach ($ring as $c) $pts[] = [(float) $c[0], (float) $c[1]];
                [$a, $b, $c2, $d2] = bbox_of($pts);
                if (($c2 - $a) < 1.2 && ($d2 - $b) < 1.2) continue;
                $simp = simplify($pts, 1.1);
                if (count($simp) < 3) continue;
                $d = '';
                foreach ($simp as $i => $p) {
                    $lon = max($W_LON_MIN, min($W_LON_MAX, $p[0]));
                    $lat = max($W_LAT_MIN, min($W_LAT_MAX, $p[1]));
                    $x = round(($lon - $W_LON_MIN) / ($W_LON_MAX - $W_LON_MIN) * $W_W, 1);
                    $y = round(($wTop - merc_deg($lat)) / ($wTop - $wBottom) * $W_H, 1);
                    $d .= ($i === 0 ? 'M' : 'L') . $x . ',' . $y;
                }
                $worldPaths[] = $d . 'Z';
                $worldPoints += count($simp);
            }
        }
    }
    $wOut = "<?php\n"
        . "/**\n"
        . " * Generated by tools/build-map-data.php from Natural Earth 1:110m land data (public domain).\n"
        . " * Small world locator inset, Mercator, lon -180..180, lat -58..84. Do not edit by hand.\n"
        . " */\n"
        . "return [\n"
        . "    'source' => 'Natural Earth 1:110m land (public domain, naturalearthdata.com)',\n"
        . "    'w' => " . (int) $W_W . ",\n"
        . "    'h' => " . (int) $W_H . ",\n"
        . "    'bbox' => [" . $W_LON_MIN . ', ' . $W_LAT_MIN . ', ' . $W_LON_MAX . ', ' . $W_LAT_MAX . "],\n"
        . "    'mercTop' => " . round($wTop, 6) . ",\n"
        . "    'mercBottom' => " . round($wBottom, 6) . ",\n"
        . "    'land' => [\n";
    foreach ($worldPaths as $p) $wOut .= "        '" . $p . "',\n";
    $wOut .= "    ],\n];\n";
    $wTarget = dirname(__DIR__) . '/data/geo/world.php';
    file_put_contents($wTarget, $wOut);
    printf("world inset rings: %d (%d points), output %.1f KB\n", count($worldPaths), $worldPoints, strlen($wOut) / 1024);
}
