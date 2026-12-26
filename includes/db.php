<?php
/**
 * WHAT IF? — optional PDO connection.
 * Returns null when MySQL is not configured (or cannot be reached), so the
 * site still works: every page renders and the chapter falls back to
 * localStorage. See docs/backend.md.
 */
declare(strict_types=1);

/** True when database name and user are filled in (does not connect). */
function whatif_db_configured(): bool
{
    $conf = require __DIR__ . '/config.php';
    return $conf['name'] !== '' && $conf['user'] !== '';
}

function whatif_db(): ?PDO
{
    static $pdo = false;

    if ($pdo !== false) {
        return $pdo;
    }

    $pdo = null;
    if (!whatif_db_configured()) {
        return null;
    }

    $conf = require __DIR__ . '/config.php';
    $port   = (string) ($conf['port'] ?? '');
    $socket = (string) ($conf['socket'] ?? '');
    $host   = (string) $conf['host'];
    if ($socket !== '') {
        $dsn = sprintf('mysql:unix_socket=%s;dbname=%s;charset=%s', $socket, $conf['name'], $conf['charset']);
    } elseif ($port !== '' && $host !== 'localhost') {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, (int) $port, $conf['name'], $conf['charset']);
    } else {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', $host, $conf['name'], $conf['charset']);
    }

    try {
        $pdo = new PDO($dsn, $conf['user'], $conf['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,   // real server-side prepared statements
            PDO::ATTR_STRINGIFY_FETCHES  => false,
            PDO::ATTR_TIMEOUT            => 3,
        ]);
    } catch (Throwable $e) {
        /* The log line keeps the driver message; the password is never part of it. */
        error_log('WHAT IF? DB connection failed: ' . $e->getMessage());
        $pdo = null;
    }

    return $pdo;
}
