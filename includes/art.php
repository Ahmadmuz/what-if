<?php
/**
 * WHAT IF? — original SVG artwork (no AI images, no external image files).
 * All shapes are hand-written vectors. Animation is applied with CSS classes.
 */
declare(strict_types=1);

/** Small inline icon set (hand-drawn, no icon font or library). */
function icon(string $name, string $class = 'icon'): string
{
    $paths = [
        'arrow'  => '<path d="M4 12h15M13 6l6 6-6 6"/>',
        'back'   => '<path d="M20 12H5M11 6l-6 6 6 6"/>',
        'plus'   => '<path d="M12 5v14M5 12h14"/>',
        'minus'  => '<path d="M5 12h14"/>',
        'reset'  => '<path d="M4 12a8 8 0 1 0 3-6.2M4 4v5h5"/>',
        'replay' => '<path d="M4 12a8 8 0 1 0 3-6.2M4 4v5h5"/>',
        'scroll' => '<path d="M7 4h10a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H7a3 3 0 0 1-3-3V7a3 3 0 0 1 3-3z"/><path d="M8 9h8M8 13h8M8 17h5"/>',
        'branch' => '<path d="M6 21V9a4 4 0 0 1 4-4h4"/><path d="M12 3l3 2-3 2"/><circle cx="6" cy="5" r="1.6"/><circle cx="18" cy="12" r="1.6"/><path d="M6 13c0 3 4 3 6 5"/>',
        'star'   => '<path d="M12 3l2.4 6.1L21 9.6l-4.8 4.2L17.6 21 12 17.7 6.4 21l1.4-7.2L3 9.6l6.6-.5z"/>',
    ];
    $body = $paths[$name] ?? '';
    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $body . '</svg>';
}

/** Homepage hero: Alexandria by night. Class hooks are animated in CSS. */
function art_hero(): string
{
    $stars = '';
    for ($i = 0; $i < 52; $i++) {
        $x = ($i * 211 + 37) % 1440;
        $y = ($i * 67 + 13) % 250;
        $r = 0.6 + (($i * 13) % 10) / 10;
        $o = 0.20 + (($i * 7) % 10) / 18;
        $d = (($i * 5) % 45) / 10;
        $stars .= sprintf('<circle class="star" cx="%d" cy="%d" r="%.1f" opacity="%.2f" style="--tw:%ss"/>', $x, $y, $r, $o, $d);
    }

    // Distant city silhouette: stepped rooftops and towers along the shore.
    $skyline = '';
    $x = 500;
    $i = 0;
    while ($x < 1270) {
        $w = 18 + (($i * 17) % 30);
        $h = 12 + (($i * 29) % 46);
        if (abs($x - 660) < 34 || abs($x - 1140) < 30 || abs($x - 840) < 150) {
            $x += $w; // leave space for the landmarks drawn separately
            $i++;
            continue;
        }
        $skyline .= sprintf('<rect x="%d" y="%d" width="%d" height="%d"/>', $x, 486 - $h, $w, $h);
        if ($i % 3 === 0) {
            $skyline .= sprintf('<rect x="%d" y="%d" width="%d" height="%d"/>', $x + 4, 486 - $h - 9, 5, 9);
        }
        $x += $w + 4;
        $i++;
    }

    ob_start(); ?>
    <svg class="hero-art" viewBox="0 0 1440 620" preserveAspectRatio="xMidYMax slice" aria-hidden="true" focusable="false">
        <defs>
            <linearGradient id="ha-sky" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#0b0a09"/><stop offset=".55" stop-color="#14100b"/><stop offset="1" stop-color="#2a1c0e"/>
            </linearGradient>
            <radialGradient id="ha-horizon" cx=".5" cy="1" r=".62">
                <stop offset="0" stop-color="#c98a35" stop-opacity=".42"/><stop offset=".45" stop-color="#8a561f" stop-opacity=".16"/><stop offset="1" stop-color="#000" stop-opacity="0"/>
            </radialGradient>
            <radialGradient id="ha-moon" cx=".5" cy=".5" r=".5">
                <stop offset="0" stop-color="#f6e7c4" stop-opacity=".55"/><stop offset="1" stop-color="#f6e7c4" stop-opacity="0"/>
            </radialGradient>
            <linearGradient id="ha-sea" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#2a1d10"/><stop offset="1" stop-color="#070605"/>
            </linearGradient>
            <linearGradient id="ha-beam" x1="0" y1="0" x2="1" y2="0">
                <stop offset="0" stop-color="#ffe2a1" stop-opacity=".5"/><stop offset="1" stop-color="#ffe2a1" stop-opacity="0"/>
            </linearGradient>
            <radialGradient id="ha-flame" cx=".5" cy=".5" r=".5">
                <stop offset="0" stop-color="#ffd98a" stop-opacity=".95"/><stop offset=".4" stop-color="#f0a93e" stop-opacity=".5"/><stop offset="1" stop-color="#f0a93e" stop-opacity="0"/>
            </radialGradient>
        </defs>

        <rect width="1440" height="620" fill="url(#ha-sky)"/>
        <g class="hero-art__stars"><?= $stars ?></g>
        <circle cx="1090" cy="104" r="92" fill="url(#ha-moon)"/>
        <circle cx="1090" cy="104" r="38" fill="#f3e3bd" opacity=".92"/>
        <circle cx="1077" cy="92" r="6" fill="#e2cfa2" opacity=".5"/>
        <circle cx="1102" cy="116" r="9" fill="#e2cfa2" opacity=".4"/>

        <rect x="0" y="250" width="1440" height="300" fill="url(#ha-horizon)"/>

        <g class="hero-art__far">
            <path d="M0,486 C120,468 220,478 320,464 C460,446 560,474 700,470 C840,466 980,446 1120,466 C1260,486 1350,470 1440,460 L1440,496 L0,496 Z" fill="#15110c"/>
            <g fill="#0b0907"><?= $skyline ?></g>

            <!-- Pharos lighthouse -->
            <g fill="#0a0806">
                <path d="M276,486 L283,408 L353,408 L360,486 Z"/>
                <path d="M288,408 L297,346 L339,346 L348,408 Z"/>
                <path d="M300,346 L305,296 L331,296 L336,346 Z"/>
                <rect x="297" y="278" width="40" height="20"/>
                <path d="M297,278 L310,266 L324,266 L337,278 Z"/>
            </g>
            <g class="pharos-beam">
                <polygon points="317,276 1080,140 1080,400" fill="url(#ha-beam)"/>
            </g>
            <circle class="pharos-glow" cx="317" cy="272" r="34" fill="url(#ha-flame)"/>
            <ellipse class="pharos-flame" cx="317" cy="272" rx="6" ry="11" fill="#ffe3a3"/>

            <!-- Great Library: dome, colonnade, obelisk -->
            <g fill="#090705">
                <path d="M640,486 L640,442 C640,404 700,404 700,442 L700,486 Z"/>
                <rect x="667" y="392" width="4" height="16"/>
                <rect x="746" y="424" width="168" height="7"/>
                <path d="M740,424 L830,396 L920,424 Z"/>
                <rect x="754" y="431" width="152" height="55"/>
                <?php for ($c = 0; $c < 7; $c++): $cx = 762 + $c * 21; ?>
                    <rect x="<?= $cx ?>" y="436" width="10" height="50" fill="#1a140d"/>
                <?php endfor; ?>
                <path d="M994,486 L1002,384 L1010,486 Z"/>
                <path d="M1120,486 L1120,450 C1120,420 1164,420 1164,450 L1164,486 Z"/>
                <rect x="1139" y="412" width="3" height="12"/>
                <rect x="1210" y="440" width="44" height="46"/>
                <path d="M1206,440 L1232,420 L1258,440 Z"/>
            </g>
            <g fill="#e0a94a" opacity=".55">
                <circle cx="660" cy="462" r="1.6"/><circle cx="680" cy="462" r="1.6"/>
                <circle cx="790" cy="452" r="1.5"/><circle cx="826" cy="452" r="1.5"/><circle cx="862" cy="452" r="1.5"/>
                <circle cx="1142" cy="466" r="1.5"/><circle cx="1226" cy="464" r="1.5"/><circle cx="1240" cy="464" r="1.5"/>
            </g>
        </g>

        <rect x="0" y="486" width="1440" height="134" fill="url(#ha-sea)"/>
        <g class="hero-art__waves" stroke="#d6a557" stroke-linecap="round" fill="none">
            <?php for ($w = 0; $w < 9; $w++): $wy = 498 + $w * 13; $wx = (($w * 313) % 700); $ww = 90 + (($w * 53) % 150); ?>
                <line class="wave" x1="<?= $wx ?>" y1="<?= $wy ?>" x2="<?= $wx + $ww ?>" y2="<?= $wy ?>" stroke-width="<?= 0.8 + ($w % 3) * 0.3 ?>" opacity="<?= 0.10 + ($w % 3) * 0.05 ?>" style="--wd:<?= $w * 1.7 ?>s"/>
                <line class="wave" x1="<?= 700 + $wx ?>" y1="<?= $wy ?>" x2="<?= 700 + $wx + $ww ?>" y2="<?= $wy ?>" stroke-width="1" opacity=".12" style="--wd:<?= $w * 1.3 + 1 ?>s"/>
            <?php endfor; ?>
        </g>

        <!-- Foreground: broken columns and rocks -->
        <g fill="#050403">
            <path d="M0,620 L0,566 C90,552 170,572 250,562 L330,620 Z"/>
            <rect x="1268" y="492" width="22" height="128"/>
            <rect x="1262" y="484" width="34" height="10"/>
            <rect x="1320" y="520" width="26" height="100"/>
            <rect x="1312" y="508" width="42" height="14"/>
            <path d="M1180,620 C1210,588 1260,580 1310,590 L1440,588 L1440,620 Z"/>
            <rect x="1392" y="512" width="20" height="108"/>
        </g>
    </svg>
    <?php
    return (string) ob_get_clean();
}

/** Scenario card artwork. Each returns a complete decorative SVG. */
function art_card(string $type): string
{
    ob_start();

    if ($type === 'library'):
        $stars = '';
        for ($i = 0; $i < 26; $i++) {
            $stars .= sprintf('<circle cx="%d" cy="%d" r="%.1f" opacity="%.2f"/>', ($i * 97 + 11) % 600, ($i * 31 + 7) % 180, 0.6 + (($i * 7) % 8) / 8, 0.2 + (($i * 3) % 8) / 16);
        }
    ?>
    <svg class="art art--library" viewBox="0 0 600 400" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
        <defs>
            <linearGradient id="cl-sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#120e0a"/><stop offset=".7" stop-color="#22160c"/><stop offset="1" stop-color="#3a2410"/></linearGradient>
            <radialGradient id="cl-glow" cx=".28" cy=".82" r=".5"><stop offset="0" stop-color="#e0762a" stop-opacity=".55"/><stop offset="1" stop-color="#e0762a" stop-opacity="0"/></radialGradient>
            <linearGradient id="cl-beam" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#ffdf9a" stop-opacity=".6"/><stop offset="1" stop-color="#ffdf9a" stop-opacity="0"/></linearGradient>
        </defs>
        <rect width="600" height="400" fill="url(#cl-sky)"/>
        <g fill="#f3e3bd"><?= $stars ?></g>
        <rect width="600" height="400" fill="url(#cl-glow)"/>
        <g class="art__beam"><polygon points="438,124 600,80 600,210" fill="url(#cl-beam)"/></g>
        <g fill="#0b0806">
            <path d="M414,330 L420,230 L452,230 L458,330 Z"/><path d="M424,230 L429,166 L443,166 L448,230 Z"/><rect x="424" y="150" width="24" height="18"/>
            <path d="M0,330 L0,296 C60,286 110,298 160,290 L160,330 Z"/>
            <rect x="186" y="252" width="120" height="8"/><path d="M180,252 L246,226 L312,252 Z"/>
            <?php for ($c = 0; $c < 6; $c++): ?><rect x="<?= 192 + $c * 19 ?>" y="260" width="10" height="70"/> <?php endfor; ?>
            <rect x="330" y="270" width="58" height="60"/><path d="M326,270 L359,246 L392,270 Z"/>
            <rect x="480" y="286" width="80" height="44"/><path d="M476,286 L520,262 L564,286 Z"/>
        </g>
        <circle class="art__flame" cx="436" cy="146" r="22" fill="#ffc56b" opacity=".7"/>
        <g fill="#0a0706">
            <rect x="0" y="330" width="600" height="70"/>
            <rect x="520" y="300" width="16" height="100"/><rect x="512" y="294" width="32" height="8"/>
            <rect x="566" y="322" width="14" height="78"/>
        </g>
        <g stroke="#e0a94a" stroke-width="1" opacity=".35"><line x1="0" y1="340" x2="600" y2="340"/></g>
    </svg>
    <?php elseif ($type === 'armada'): ?>
    <svg class="art art--armada" viewBox="0 0 600 400" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
        <defs>
            <linearGradient id="ca-sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#100c10"/><stop offset=".65" stop-color="#2a1414"/><stop offset="1" stop-color="#3d1d16"/></linearGradient>
            <radialGradient id="ca-moon" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#f2dcc0" stop-opacity=".5"/><stop offset="1" stop-color="#f2dcc0" stop-opacity="0"/></radialGradient>
        </defs>
        <rect width="600" height="400" fill="url(#ca-sky)"/>
        <circle cx="466" cy="96" r="86" fill="url(#ca-moon)"/>
        <circle cx="466" cy="96" r="34" fill="#f0d9b8" opacity=".9"/>
        <g class="art__cloud"><ellipse cx="150" cy="130" rx="120" ry="16" fill="#3a2420" opacity=".55"/><ellipse cx="400" cy="70" rx="90" ry="10" fill="#3a2420" opacity=".4"/></g>
        <g fill="#0c0909">
            <!-- ship 1 -->
            <path d="M130,300 L280,300 L262,326 L150,326 Z"/><rect x="200" y="190" width="4" height="112"/>
            <path d="M206,196 L206,284 L266,284 Z"/><path d="M198,210 L198,270 L158,270 Z"/>
            <!-- ship 2 -->
            <path d="M318,318 L448,318 L432,342 L334,342 Z"/><rect x="378" y="216" width="4" height="104"/>
            <path d="M384,222 L384,300 L434,300 Z"/><path d="M376,236 L376,290 L342,290 Z"/>
            <!-- ship 3 (far) -->
            <path d="M40,330 L128,330 L118,346 L50,346 Z"/><rect x="80" y="272" width="3" height="60"/><path d="M85,276 L85,320 L116,320 Z"/>
        </g>
        <g fill="#c0563f" opacity=".8"><circle cx="205" cy="120" r="2"/><circle cx="215" cy="128" r="1.4"/><circle cx="70" cy="150" r="1.6"/></g>
        <rect x="0" y="326" width="600" height="74" fill="#0a0808"/>
        <g stroke="#c0563f" stroke-width="1.2" fill="none" opacity=".4" stroke-linecap="round">
            <path class="art__wave" d="M0,344 Q20,336 40,344 T80,344 T120,344 T160,344 T200,344"/>
            <path class="art__wave" d="M300,356 Q320,348 340,356 T380,356 T420,356 T460,356 T500,356 T540,356 T580,356"/>
            <path class="art__wave" d="M60,376 Q80,368 100,376 T140,376 T180,376 T220,376 T260,376"/>
        </g>
        <g stroke="#c0563f" stroke-width="1" opacity=".25"><line x1="0" y1="326" x2="600" y2="326"/></g>
    </svg>
    <?php else: ?>
    <svg class="art art--rome" viewBox="0 0 600 400" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
        <defs>
            <linearGradient id="cr-sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0d0b14"/><stop offset=".65" stop-color="#1e1830"/><stop offset="1" stop-color="#2e2246"/></linearGradient>
            <radialGradient id="cr-sun" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#f0c878" stop-opacity=".6"/><stop offset="1" stop-color="#f0c878" stop-opacity="0"/></radialGradient>
        </defs>
        <rect width="600" height="400" fill="url(#cr-sky)"/>
        <circle cx="452" cy="112" r="110" fill="url(#cr-sun)"/>
        <circle cx="452" cy="112" r="42" fill="#eed9a8" opacity=".88"/>
        <g fill="#15111f">
            <path d="M0,340 L0,286 L150,286 L150,340 Z"/>
            <rect x="40" y="262" width="8" height="24"/><rect x="86" y="262" width="8" height="24"/><rect x="132" y="262" width="8" height="24"/>
            <rect x="34" y="256" width="112" height="8"/>
            <!-- colosseum -->
            <path d="M196,340 L196,250 Q196,196 300,190 Q404,196 404,250 L404,340 Z"/>
        </g>
        <g fill="#1a1530">
            <?php for ($r = 0; $r < 2; $r++): ?>
                <?php for ($a = 0; $a < 7; $a++): $ax = 212 + $a * 27; $ay = $r === 0 ? 270 : 306; ?>
                    <path d="M<?= $ax ?>,<?= $ay + 26 ?> L<?= $ax ?>,<?= $ay + 12 ?> A8,8 0 0 1 <?= $ax + 16 ?>,<?= $ay + 12 ?> L<?= $ax + 16 ?>,<?= $ay + 26 ?> Z"/>
                <?php endfor; ?>
            <?php endfor; ?>
        </g>
        <path d="M196,250 Q196,196 300,190 Q404,196 404,250" fill="none" stroke="#9d8bd0" stroke-width="1.2" opacity=".5"/>
        <g fill="#0c0a12">
            <rect x="0" y="340" width="600" height="60"/>
            <rect x="430" y="300" width="20" height="100"/><rect x="420" y="292" width="40" height="10"/>
            <rect x="500" y="322" width="16" height="78"/>
            <path d="M530,340 L548,282 L566,340 Z"/>
        </g>
        <g fill="#c9b47a" opacity=".5"><circle cx="262" cy="120" r="1.5"/><circle cx="330" cy="86" r="1.2"/><circle cx="380" cy="140" r="1.4"/><circle cx="180" cy="100" r="1.2"/></g>
    </svg>
    <?php
    endif;

    return (string) ob_get_clean();
}

/**
 * Interactive map of the Eastern Mediterranean (stylised, not survey grade).
 * Region paths are highlighted by scenario.js. Zoom/pan transforms #mapViewport.
 */
function art_map(array $scenario): string
{
    $regions = [
        'africa'     => 'M270,404 L392,372 L440,392 L420,430 L392,470 L360,520 L300,540 L268,520 L276,462 Z',
        'italia'     => 'M150,70 L205,86 L225,130 L236,170 L258,205 L284,246 L300,270 L276,276 L254,248 L238,282 L228,320 L212,352 L196,356 L188,312 L170,268 L158,214 L146,150 Z',
        'graecia'    => 'M300,70 L420,64 L452,96 L448,132 L430,150 L436,186 L414,222 L396,252 L372,286 L350,254 L338,222 L352,196 L326,178 L306,146 L292,110 Z',
        'asia'       => 'M446,150 L560,138 L660,146 L730,168 L722,206 L660,232 L580,246 L500,238 L456,214 L440,180 Z',
        'levant'     => 'M722,206 L760,214 L786,250 L784,320 L762,372 L736,398 L716,378 L708,330 L700,290 L706,250 Z',
        'aegyptvs'   => 'M640,392 L700,372 L742,380 L760,398 L744,426 L716,436 L684,446 L660,478 L628,540 L572,540 L596,470 L604,430 L620,408 Z',
        'cyrenaica'  => 'M470,386 L540,368 L600,378 L636,396 L620,420 L568,436 L492,468 L420,486 L392,470 L440,428 Z',
        'arabia'     => 'M760,400 L820,392 L900,412 L900,560 L740,560 L780,480 L764,440 Z',
    ];

    $labels = [
        'africa'    => [318, 468, 0],
        'italia'    => [196, 200, 0],
        'graecia'   => [366, 168, 0],
        'asia'      => [578, 194, 0],
        'levant'    => [746, 300, 82],
        'aegyptvs'  => [648, 474, 0],
        'cyrenaica' => [498, 424, 0],
    ];

    $cities = [
        'alexandria'     => [668, 404, 'Alexandria', 'start', 12, 5],
        'athens'         => [402, 242, 'Athens', 'start', 9, 3],
        'rome'           => [214, 216, 'Rome', 'start', 9, 3],
        'venice'         => [226, 146, 'Venice', 'start', 9, 3],
        'constantinople' => [458, 160, 'Constantinople', 'start', 9, 3],
    ];

    $grid = '';
    for ($gx = 150; $gx < 900; $gx += 150) {
        $grid .= '<line x1="' . $gx . '" y1="0" x2="' . $gx . '" y2="560"/>';
    }
    for ($gy = 140; $gy < 560; $gy += 140) {
        $grid .= '<line x1="0" y1="' . $gy . '" x2="900" y2="' . $gy . '"/>';
    }

    ob_start(); ?>
    <svg id="mapSvg" class="map" viewBox="0 0 900 560" role="img" aria-labelledby="mapTitle" aria-describedby="mapHint">
        <title id="mapTitle">Map of the Eastern Mediterranean</title>
        <defs>
            <radialGradient id="m-sea" cx=".5" cy=".46" r=".68">
                <stop offset="0" stop-color="#17242d"/><stop offset=".7" stop-color="#0d151b"/><stop offset="1" stop-color="#080d11"/>
            </radialGradient>
            <linearGradient id="m-land" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#3d3120"/><stop offset="1" stop-color="#231b11"/>
            </linearGradient>
            <radialGradient id="m-vignette" cx=".5" cy=".5" r=".75">
                <stop offset=".55" stop-color="#000" stop-opacity="0"/><stop offset="1" stop-color="#000" stop-opacity=".55"/>
            </radialGradient>
        </defs>

        <rect width="900" height="560" fill="url(#m-sea)"/>
        <g class="map__grid" stroke="#c9a25c" stroke-width=".6" opacity=".10"><?= $grid ?></g>
        <text class="map__sea-name" x="420" y="352" text-anchor="middle">MARE NOSTRVM</text>

        <g id="mapViewport">
            <g class="map__regions">
                <?php foreach ($regions as $key => $d): ?>
                    <path class="region" id="region-<?= e($key) ?>" data-region="<?= e($key) ?>" d="<?= $d ?>"/>
                <?php endforeach; ?>
                <ellipse class="region region--island" data-region="crete" cx="470" cy="312" rx="32" ry="10" transform="rotate(8 470 312)"/>
                <ellipse class="region region--island" data-region="cyprus" cx="712" cy="284" rx="20" ry="8" transform="rotate(-14 712 284)"/>
            </g>

            <g class="map__region-labels">
                <?php foreach ($labels as $key => $l): ?>
                    <text x="<?= $l[0] ?>" y="<?= $l[1] ?>" text-anchor="middle"<?= $l[2] ? ' transform="rotate(' . $l[2] . ' ' . $l[0] . ' ' . $l[1] . ')"' : '' ?>><?= strtoupper(e($key === 'aegyptvs' ? 'Aegyptvs' : $key)) ?></text>
                <?php endforeach; ?>
            </g>

            <g class="map__routes">
                <?php foreach ($scenario['routes'] as $to => $route): ?>
                    <path class="route" data-to="<?= e($to) ?>" d="<?= e($route['path']) ?>"/>
                <?php endforeach; ?>
            </g>

            <g class="map__ripple" id="mapRipple" aria-hidden="true">
                <circle class="map-pulse" cx="668" cy="404" r="14"/>
                <circle class="map-pulse map-pulse--b" cx="668" cy="404" r="14"/>
            </g>

            <g class="map__cities">
                <?php foreach ($cities as $id => $c): ?>
                    <g class="city city--<?= e($id) ?>" data-city="<?= e($id) ?>">
                        <circle class="city__dot" cx="<?= $c[0] ?>" cy="<?= $c[1] ?>" r="<?= $id === 'alexandria' ? 5 : 3.2 ?>"/>
                        <circle class="city__halo" cx="<?= $c[0] ?>" cy="<?= $c[1] ?>" r="<?= $id === 'alexandria' ? 12 : 8 ?>"/>
                        <text x="<?= $c[0] + $c[4] ?>" y="<?= $c[1] + $c[5] ?>" text-anchor="<?= $c[3] ?>"><?= e($c[2]) ?></text>
                    </g>
                <?php endforeach; ?>
            </g>
        </g>

        <rect width="900" height="560" fill="url(#m-vignette)" pointer-events="none"/>

        <g class="map__compass" transform="translate(836 78)" pointer-events="none">
            <circle r="26" fill="none" stroke="#d9a94e" stroke-width="1" opacity=".45"/>
            <circle r="18" fill="none" stroke="#d9a94e" stroke-width=".6" opacity=".3"/>
            <path d="M0,-26 L5,-4 L0,0 L-5,-4 Z" fill="#e0b25c"/>
            <path d="M0,26 L5,4 L0,0 L-5,4 Z" fill="#8a6a36"/>
            <path d="M-26,0 L-4,-5 L0,0 L-4,5 Z" fill="#8a6a36"/>
            <path d="M26,0 L4,-5 L0,0 L4,5 Z" fill="#8a6a36"/>
            <text y="-32" text-anchor="middle">N</text>
        </g>
    </svg>
    <?php
    return (string) ob_get_clean();
}
