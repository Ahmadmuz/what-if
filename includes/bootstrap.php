<?php
/**
 * WHAT IF? — shared bootstrap: data access and small helpers.
 */
declare(strict_types=1);

/* Never print PHP errors, warnings or paths to visitors; log them instead.
   Hosting panels can leave display_errors on, so the code sets it here too. */
@ini_set('display_errors', '0');
@ini_set('log_errors', '1');

if (!defined('WHATIF_ROOT')) {
    define('WHATIF_ROOT', dirname(__DIR__));
}

/** Load the whole scenario data file. */
function whatif_data(): array
{
    static $data = null;
    if ($data === null) {
        $data = require WHATIF_ROOT . '/data/scenarios.php';
    }
    return $data;
}

/** Safe string from request input: arrays, objects and null become ''. */
function whatif_str(mixed $value): string
{
    return is_string($value) ? $value : '';
}

/** One scenario by slug, or null. */
function whatif_scenario(string $slug): ?array
{
    $data = whatif_data();
    return $data[$slug] ?? null;
}

/** Escape text for HTML. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Public path to an asset with a cache-busting version stamp. */
function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = WHATIF_ROOT . '/assets/' . $path;
    $v    = is_file($file) ? (string) filemtime($file) : '1';
    return 'assets/' . $path . '?v=' . $v;
}

/** True when the current page matches the nav item. */
function nav_active(string $item, string $current): string
{
    return $item === $current ? ' aria-current="page"' : '';
}

/** True when rendering the static GitHub Pages export (no PHP on the host). */
function whatif_is_static(): bool
{
    return getenv('WHATIF_STATIC') === '1';
}

/**
 * Pick the ending for a finished choice path, using the same rule as
 * assets/js/scenario.js endingFor():
 *   1. endings with requires / excludes, in data order (min also applies)
 *   2. endings with only min, in data order
 *   3. the last ending as a safe fallback
 */
function whatif_ending_for(array $scenario, array $ids, int $knowledge): ?array
{
    $list = $scenario['endings'] ?? [];
    if (!is_array($list) || $list === []) {
        return null;
    }
    $list = array_values($list);
    foreach ($list as $e) {
        $hasReq = isset($e['requires']) || isset($e['excludes']);
        if (!$hasReq) {
            continue;
        }
        if (isset($e['min']) && is_numeric($e['min']) && $knowledge < (int) $e['min']) {
            continue;
        }
        $ok = true;
        foreach ((array) ($e['requires'] ?? []) as $need) {
            if (!in_array($need, $ids, true)) {
                $ok = false;
                break;
            }
        }
        if ($ok) {
            foreach ((array) ($e['excludes'] ?? []) as $ban) {
                if (in_array($ban, $ids, true)) {
                    $ok = false;
                    break;
                }
            }
        }
        if ($ok) {
            return $e;
        }
    }
    foreach ($list as $e) {
        if (isset($e['requires']) || isset($e['excludes'])) {
            continue;
        }
        if (!isset($e['min']) || !is_numeric($e['min']) || $knowledge >= (int) $e['min']) {
            return $e;
        }
    }
    return $list[count($list) - 1];
}

/** Encode a value for safe embedding in a <script> tag. */
function whatif_json(mixed $value): string
{
    return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}
