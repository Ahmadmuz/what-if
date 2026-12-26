<?php
/**
 * WHAT IF? — shared bootstrap: data access and small helpers.
 */
declare(strict_types=1);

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

/** Encode a value for safe embedding in a <script> tag. */
function whatif_json(mixed $value): string
{
    return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}
