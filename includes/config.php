<?php
/**
 * WHAT IF? — database settings (optional).
 *
 * Copy this file's values into your cPanel environment, or edit the defaults.
 * Leave WHATIF_DB_NAME empty to run without a database (timeline is then kept in
 * the visitor's browser only). Nothing in the site requires MySQL to render.
 */
return [
    'host'    => getenv('WHATIF_DB_HOST') ?: 'localhost',
    'name'    => getenv('WHATIF_DB_NAME') ?: '',
    'user'    => getenv('WHATIF_DB_USER') ?: '',
    'pass'    => getenv('WHATIF_DB_PASS') ?: '',
    'charset' => 'utf8mb4',
];
