<?php
/**
 * WHAT IF? — optional PDO connection.
 * Returns null when MySQL is not configured, so the site still works.
 */
declare(strict_types=1);

function whatif_db(): ?PDO
{
    static $pdo = false;

    if ($pdo !== false) {
        return $pdo;
    }

    $pdo  = null;
    $conf = require __DIR__ . '/config.php';

    if ($conf['name'] === '' || $conf['user'] === '') {
        return null;
    }

    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', $conf['host'], $conf['name'], $conf['charset']);

    try {
        $pdo = new PDO($dsn, $conf['user'], $conf['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT            => 3,
        ]);
    } catch (Throwable $e) {
        error_log('WHAT IF? DB connection failed: ' . $e->getMessage());
        $pdo = null;
    }

    return $pdo;
}
