<?php
/**
 * WHAT IF? — build the base map from Natural Earth (public domain).
 *
 * Usage:
 *   php tools/build-map-data.php /tmp/ne/land.geojson /tmp/ne/rivers.geojson
 *
 * Downloads (run once, not needed on the server):
 *   https://raw.githubusercontent.com/nvkelso/natural-earth-vector/master/geojson/ne_50m_land.geojson
 *   https://raw.githubusercontent.com/nvkelso/natural-earth-vector/master/geojson/ne_50m_rivers_lake_centerlines.geojson
 *
 * Output: data/geo/mediterranean.php — projected land polygons and river lines
 * clipped to the Eastern Mediterranean. Natural Earth is in the public domain
 * (https://www.naturalearthdata.com/about/terms-of-use/).
 */
declare(strict_types=1);

if ($argc < 3) {
    fwrite(STDERR, "Usage: php tools/build-map-data.php <land.geojson> <rivers.geojson>\n");
    exit(1);
}

/* Extent of the map (degrees). */
const LON_MIN = 8.0;
const LON_MAX = 44.0;
const LAT_MIN = 22.0;
const LAT_MAX = 46.5;
const MAP_W   = 900.0;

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

/** Clip a ring against the bounding box (Sutherland–Hodgman, lon/lat space). */
function clip_ring(array $pts): array
{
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
                $t = ($bound - $av) / ($bv - $av);
                $out[] = [$a[0] + ($b[0] - $a[0]) * $t, $a[1] + ($b[1] - $a[1]) * $t];
            }
        }
        $pts = $out;
    }
    return $pts;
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

function ring_path(array $pts): string
{
    $d = '';
    foreach ($pts as $i => $p) {
        [$x, $y] = project($p[1], $p[0]);
        $d .= ($i === 0 ? 'M' : 'L') . $x . ',' . $y;
    }
    return $d . 'Z';
}

/** Polygons from a GeoJSON geometry, flattened. */
function polygons_from(array $geom): array
{
    if ($geom['type'] === 'Polygon') return [$geom['coordinates']];
    if ($geom['type'] === 'MultiPolygon') return $geom['coordinates'];
    return [];
}

$land = json_decode((string) file_get_contents($argv[1]), true, 512, JSON_THROW_ON_ERROR);
$rivers = json_decode((string) file_get_contents($argv[2]), true, 512, JSON_THROW_ON_ERROR);

$landPaths = [];
$points = 0;
foreach ($land['features'] as $f) {
    foreach (polygons_from($f['geometry']) as $poly) {
        foreach ($poly as $ringIndex => $ring) {
            /* Only the outer ring is needed at this scale; holes are lakes/seas. */
            if ($ringIndex > 0) continue;
            $pts = [];
            foreach ($ring as $c) {
                /* Skip points far outside the box to keep clipping fast. */
                if ($c[0] < LON_MIN - 12 || $c[0] > LON_MAX + 12 || $c[1] < LAT_MIN - 8 || $c[1] > LAT_MAX + 8) continue;
                $pts[] = [(float) $c[0], (float) $c[1]];
            }
            if (count($pts) < 3) continue;
            $clipped = clip_ring($pts);
            if (count($clipped) < 3) continue;

            /* Skip specks (tiny islets) below roughly 3 km across. */
            $minx = 999; $maxx = -999; $miny = 999; $maxy = -999;
            foreach ($clipped as $p) {
                $minx = min($minx, $p[0]); $maxx = max($maxx, $p[0]);
                $miny = min($miny, $p[1]); $maxy = max($maxy, $p[1]);
            }
            if (($maxx - $minx) < 0.05 && ($maxy - $miny) < 0.05) continue;

            $simp = simplify($clipped, 0.022);
            if (count($simp) < 3) continue;
            $points += count($simp);
            $landPaths[] = ring_path($simp);
        }
    }
}

/* Rivers: keep the well-known ones in the window (Nile, Orontes, Euphrates, Tigris, Danube, Jordan). */
$keepRivers = ['Nile', 'Orontes', 'Euphrates', 'Tigris', 'Danube', 'Jordan', 'Nahr'];
$riverPaths = [];
foreach ($rivers['features'] as $f) {
    $name = (string) ($f['properties']['name'] ?? '');
    $hit = false;
    foreach ($keepRivers as $k) if (stripos($name, $k) !== false) { $hit = true; break; }
    if (!$hit) continue;
    $geom = $f['geometry'];
    $lines = $geom['type'] === 'LineString' ? [$geom['coordinates']] : ($geom['type'] === 'MultiLineString' ? $geom['coordinates'] : []);
    foreach ($lines as $line) {
        $seg = [];
        $d = '';
        foreach ($line as $c) {
            $lon = (float) $c[0]; $lat = (float) $c[1];
            if ($lon >= LON_MIN && $lon <= LON_MAX && $lat >= LAT_MIN && $lat <= LAT_MAX) {
                [$x, $y] = project($lat, $lon);
                $d .= ($d === '' ? 'M' : 'L') . $x . ',' . $y;
                $seg[] = 1;
            } else {
                if (count($seg) > 2) $riverPaths[] = $d;
                $seg = [];
                $d = '';
            }
        }
        if (count($seg) > 2) $riverPaths[] = $d;
    }
}

$out = "<?php\n"
    . "/**\n"
    . " * Generated by tools/build-map-data.php from Natural Earth 1:50m data (public domain).\n"
    . " * Land polygons and major rivers, clipped to lon " . LON_MIN . "–" . LON_MAX . ", lat " . LAT_MIN . "–" . LAT_MAX . ".\n"
    . " * Mercator projection. Do not edit by hand.\n"
    . " */\n"
    . "return [\n"
    . "    'source' => 'Natural Earth 1:50m land + rivers (public domain, naturalearthdata.com)',\n"
    . "    'w' => " . (int) MAP_W . ",\n"
    . "    'h' => " . $mapH . ",\n"
    . "    'bbox' => [" . LON_MIN . ", " . LAT_MIN . ", " . LON_MAX . ", " . LAT_MAX . "],\n"
    . "    'scale' => " . $scale . ",\n"
    . "    'mercTop' => " . round($mercTop, 6) . ",\n"
    . "    'land' => [\n";
foreach ($landPaths as $p) $out .= "        '" . $p . "',\n";
$out .= "    ],\n    'rivers' => [\n";
foreach ($riverPaths as $p) $out .= "        '" . $p . "',\n";
$out .= "    ],\n];\n";

$target = dirname(__DIR__) . '/data/geo/mediterranean.php';
@mkdir(dirname($target), 0755, true);
file_put_contents($target, $out);

printf("land rings: %d (%d points), rivers: %d, map %dx%d, output %.1f KB\n",
    count($landPaths), $points, count($riverPaths), (int) MAP_W, $mapH, strlen($out) / 1024);
