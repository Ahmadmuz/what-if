<?php
/**
 * WHAT IF? — original SVG artwork (no AI images, no external image files).
 * All shapes are hand-written vectors. Animation is applied with CSS classes.
 */
declare(strict_types=1);

require_once __DIR__ . '/geo.php';
require_once __DIR__ . '/map.php';

/** One inline icon (hand-drawn, no icon font or library). */
function icon(string $name, string $class = 'icon'): string
{
    $body = icon_paths()[$name] ?? '';
    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $body . '</svg>';
}

/** Icon path data. The same set feeds icon() and the page sprite. */
function icon_paths(): array
{
    return [
        'arrow'  => '<path d="M4 12h15M13 6l6 6-6 6"/>',
        'back'   => '<path d="M20 12H5M11 6l-6 6 6 6"/>',
        'plus'   => '<path d="M12 5v14M5 12h14"/>',
        'minus'  => '<path d="M5 12h14"/>',
        'reset'  => '<path d="M4 12a8 8 0 1 0 3-6.2M4 4v5h5"/>',
        'replay' => '<path d="M4 12a8 8 0 1 0 3-6.2M4 4v5h5"/>',
        'scroll' => '<path d="M7 4h10a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H7a3 3 0 0 1-3-3V7a3 3 0 0 1 3-3z"/><path d="M8 9h8M8 13h8M8 17h5"/>',
        'branch' => '<path d="M6 21V9a4 4 0 0 1 4-4h4"/><path d="M12 3l3 2-3 2"/><circle cx="6" cy="5" r="1.6"/><circle cx="18" cy="12" r="1.6"/><path d="M6 13c0 3 4 3 6 5"/>',
        'star'    => '<path d="M12 3l2.4 6.1L21 9.6l-4.8 4.2L17.6 21 12 17.7 6.4 21l1.4-7.2L3 9.6l6.6-.5z"/>',
        'flame'   => '<path d="M12 3c.8 3.8 4.6 5 4.6 9a4.6 4.6 0 0 1-9.2 0c0-1.8.8-2.9 1.8-3.8.3 1.4.9 2 1.8 2 0-2.8 1-5 1-7.2z"/>',
        'wind'    => '<path d="M3 8h10.2a2.6 2.6 0 1 0-2.6-2.6M3 12h15a2.6 2.6 0 1 1-2.6 2.6M3 16h8"/>',
        'clock'   => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.2V12l3.2 2"/>',
        'teacher' => '<path d="M3 8.4 12 4l9 4.4-9 4.2z"/><path d="M6.8 10.6v4.2c0 1.5 2.3 2.6 5.2 2.6s5.2-1.1 5.2-2.6v-4.2"/>',
        'book'    => '<path d="M4 5.8C6.4 4.2 9.4 4.2 12 5.6c2.6-1.4 5.6-1.4 8 0V19c-2.4-1.4-5.4-1.4-8 0-2.6-1.4-5.6-1.4-8 0z"/><path d="M12 5.6V19"/>',
        'crowd'   => '<circle cx="9" cy="8" r="3"/><circle cx="17" cy="8.6" r="2.4"/><path d="M3 20c0-3 2.7-5 6-5s6 2 6 5M15 15.4c3 .2 5 2 5 4.6"/>',
        'key'     => '<circle cx="15.5" cy="8.5" r="3.8"/><path d="M12.8 11.2 4 20v.6h3.2v-2h2v-1.8l1.9-1.9"/>',
        'ship'    => '<path d="M3 15.2h18l-2 5H5z"/><path d="M5.5 15.2 8 10.5h8l2.5 4.7"/><path d="M12 3.5v12M12 4.2 8.6 7.6H12zM12 4.2l3.4 3.4H12z"/>',
        'wave'    => '<path d="M2 12.2c2.4 0 2.4-2 4.8-2s2.4 2 4.8 2 2.4-2 4.8-2 2.4 2 4.8 2M2 17c2.4 0 2.4-2 4.8-2s2.4 2 4.8 2 2.4-2 4.8-2 2.4 2 4.8 2"/>',
        'gear'    => '<circle cx="12" cy="12" r="3.1"/><path d="M12 2.6v2.6M12 18.8v2.6M2.6 12h2.6M18.8 12h2.6M5.4 5.4l1.8 1.8M16.8 16.8l1.8 1.8M18.6 5.4l-1.8 1.8M7.2 16.8l-1.8 1.8"/>',
        'press'   => '<path d="M4 6h16M8 6v4M16 6v4M6 10h12v3H6zM8 13v3h8v-3M4 20h16M12 2.8v3.2"/>',
        'lock'    => '<rect x="5.5" y="10.8" width="13" height="9.4" rx="1"/><path d="M8.4 10.8V8a3.6 3.6 0 0 1 7.2 0v2.8"/>',
        'gate'    => '<path d="M4 21V9L12 3l8 6v12M8.2 21v-7.2a3.8 3.8 0 0 1 7.6 0V21M3 21h18"/>',
        'shield'  => '<path d="M12 3 19.5 5.8v5.8c0 4.7-3.1 7.8-7.5 8.9-4.4-1.1-7.5-4.2-7.5-8.9V5.8z"/>',
        'scales'  => '<path d="M12 4v16M7.4 20h9.2M5 8h14M5 8l-2.8 5.6a3 3 0 0 0 5.6 0zM19 8l-2.8 5.6a3 3 0 0 0 5.6 0z"/>',
        'arch'    => '<path d="M5 21V10.4a7 7 0 0 1 14 0V21M9.2 21v-8a2.8 2.8 0 0 1 5.6 0v8M3 21h18"/>',
        'crown'   => '<path d="M4.5 18h15M4.5 18 3 8.8l4.8 4L12 6l4.2 6.8 4.8-4L19.5 18"/>',
        'eye'     => '<path d="M2.2 12S6 6 12 6s9.8 6 9.8 6-3.8 6-9.8 6-9.8-6-9.8-6z"/><circle cx="12" cy="12" r="2.6"/>',
        'play'    => '<path d="M8 5.2 19 12 8 18.8z"/>',
        'pause'   => '<path d="M8.5 5.5v13M15.5 5.5v13"/>',
        'sound-on'  => '<path d="M4 9.5h3.4L12 5.5v13l-4.6-4H4z"/><path d="M15.4 9a4.2 4.2 0 0 1 0 6M18 6.6a7.6 7.6 0 0 1 0 10.8"/>',
        'sound-off' => '<path d="M4 9.5h3.4L12 5.5v13l-4.6-4H4z"/><path d="M16 9.5l4.6 5M20.6 9.5l-4.6 5"/>',
        'mix'     => '<path d="M4 7h10M18 7h2M4 12h3M11 12h9M4 17h11M19 17h1"/><circle cx="16" cy="7" r="2"/><circle cx="9" cy="12" r="2"/><circle cx="17" cy="17" r="2"/>',
        'info'    => '<circle cx="12" cy="12" r="8.5"/><path d="M12 11v5.4M12 7.8v.2"/>',
    ];
}

/** Hidden sprite so scripts can render the same icons with <use href="#ic-name">. */
function icon_sprite(): string
{
    $out = '<svg class="sprite" width="0" height="0" aria-hidden="true" focusable="false" style="position:absolute;width:0;height:0;overflow:hidden"><defs>';
    foreach (icon_paths() as $name => $body) {
        $out .= '<symbol id="ic-' . e($name) . '" viewBox="0 0 24 24">' . $body . '</symbol>';
    }
    return $out . '</defs></svg>';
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

