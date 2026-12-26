<?php
/**
 * WHAT IF? — database settings (optional).
 *
 * Copy this file's values into your cPanel environment, or edit the defaults.
 * Leave WHATIF_DB_NAME empty to run without a database (timeline is then kept in
 * the visitor's browser only). Nothing in the site requires MySQL to render.
 *
 * Most cPanel hosts use host "localhost" with no port. WHATIF_DB_PORT and
 * WHATIF_DB_SOCKET are optional and only needed for a remote database server
 * or a non-default socket path.
 */
return [
    'host'    => getenv('WHATIF_DB_HOST') ?: 'localhost',
    'port'    => getenv('WHATIF_DB_PORT') ?: '',
    'socket'  => getenv('WHATIF_DB_SOCKET') ?: '',
    'name'    => getenv('WHATIF_DB_NAME') ?: '',
    'user'    => getenv('WHATIF_DB_USER') ?: '',
    'pass'    => getenv('WHATIF_DB_PASS') ?: '',
    'charset' => 'utf8mb4',
];
