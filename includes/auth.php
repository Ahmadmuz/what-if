<?php
/**
 * WHAT IF? — shared backend helpers: JSON output, session, CSRF, validation.
 *
 * Used by api/auth.php, api/runs.php and account.php. Nothing here runs on
 * page load of the public site, and nothing here needs a database except
 * whatif_current_user() and the queries in the endpoints.
 */
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/db.php';

/** An error that maps directly to an HTTP status and a stable error code. */
final class WhatifHttpError extends RuntimeException
{
    public function __construct(public int $status, public string $error, public array $extra = [])
    {
        parent::__construct($error);
    }
}

/** Stop and send a JSON response. */
function whatif_json_out(int $status, array $payload): never
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Throw a JSON-mappable error. */
function whatif_fail(int $status, string $error, array $extra = []): never
{
    throw new WhatifHttpError($status, $error, $extra);
}

/** Start the session once, with a hardened cookie. */
function whatif_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    /* Refuse a session id the server did not issue (blocks session fixation). */
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => $https,
    ]);
    session_name('whatif_session');
    session_start();
}

/* ---------------------------------------------------------------- CSRF --- */

/** Return this session's CSRF token, creating it on first use. */
function whatif_csrf_token(): string
{
    whatif_session_start();
    if (empty($_SESSION['whatif_csrf']) || !is_string($_SESSION['whatif_csrf'])) {
        $_SESSION['whatif_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['whatif_csrf'];
}

/** Accept the token from the X-CSRF-Token header or a JSON/form field. */
function whatif_csrf_from_request(?array $body): string
{
    $header = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if ($header !== '') {
        return (string) $header;
    }
    if (is_array($body) && isset($body['csrf']) && is_string($body['csrf'])) {
        return $body['csrf'];
    }
    return '';
}

/** Verify the token or fail with 403. */
function whatif_csrf_verify(?array $body): void
{
    $sent = whatif_csrf_from_request($body);
    $have = whatif_csrf_token();
    if ($sent === '' || !hash_equals($have, $sent)) {
        whatif_fail(403, 'csrf_failed');
    }
}

/* --------------------------------------------------------------- input --- */

/**
 * Read a JSON request body (or urlencoded form when a form posts without JS).
 * Returns [] for an empty body. Fails with 413 / 400 on bad input.
 */
function whatif_request_body(int $maxBytes = 16384): array
{
    $type = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
    if (str_starts_with($type, 'application/x-www-form-urlencoded')) {
        if ($_POST === [] && strlen((string) file_get_contents('php://input')) > $maxBytes) {
            whatif_fail(413, 'payload_too_large');
        }
        return $_POST;
    }

    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }
    if (strlen($raw) > $maxBytes) {
        whatif_fail(413, 'payload_too_large');
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        whatif_fail(400, 'bad_json');
    }
    return $data;
}

/** True when the client posted a plain HTML form (no JavaScript). */
function whatif_is_form_post(): bool
{
    $type = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
    return str_starts_with($type, 'application/x-www-form-urlencoded');
}

/* ----------------------------------------------------------- validation --- */

function whatif_valid_email(mixed $email): bool
{
    return is_string($email)
        && strlen($email) <= 190
        && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/** Display name: 2–60 visible characters, no control characters or markup. */
function whatif_valid_name(mixed $name): bool
{
    if (!is_string($name)) {
        return false;
    }
    $name = trim($name);
    if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 60) {
        return false;
    }
    return preg_match('/^[\p{L}\p{N}][\p{L}\p{N} .\'’\-]*$/u', $name) === 1;
}

/** Password: at least 10 characters and at most 200 bytes. */
function whatif_valid_password(mixed $password): bool
{
    return is_string($password) && strlen($password) >= 10 && strlen($password) <= 200;
}

/* --------------------------------------------------------- simple throttle --- */

/**
 * Session-based throttle (no external service). Throws 429 when the key has
 * reached $max recorded failures inside $window seconds.
 */
function whatif_throttle_check(string $key, int $max = 5, int $window = 600): void
{
    whatif_session_start();
    $now  = time();
    $list = array_values(array_filter(
        (array) ($_SESSION['whatif_throttle'][$key] ?? []),
        static fn($t): bool => is_int($t) && $t > $now - $window
    ));
    $_SESSION['whatif_throttle'][$key] = $list;
    if (count($list) >= $max) {
        whatif_fail(429, 'too_many_attempts', ['retryAfter' => max(1, $window - ($now - $list[0]))]);
    }
}

function whatif_throttle_fail(string $key): void
{
    whatif_session_start();
    $_SESSION['whatif_throttle'][$key][] = time();
}

function whatif_throttle_reset(string $key): void
{
    whatif_session_start();
    unset($_SESSION['whatif_throttle'][$key]);
}

/* ------------------------------------------------ per-address throttle --- */

/*
 * The session throttle above is reset by dropping the cookie. To slow a bot
 * that does that, a second counter is kept per client address in a small file
 * in the system temp folder (no database table needed, works on cPanel).
 * If the file cannot be written the check fails open: it never blocks a
 * real visitor because of a temp-folder permission problem.
 */
function whatif_ip_throttle_file(string $bucket): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    return rtrim(sys_get_temp_dir(), '/\\') . '/whatif-thr-' . substr(hash('sha256', $bucket . '|' . $ip), 0, 24) . '.json';
}

/**
 * Throws 429 too_many_attempts when this address has $max recorded events in
 * $window seconds. With $record = true the current hit is counted right away
 * (for actions like registration that should be capped in total).
 */
function whatif_ip_throttle_check(string $bucket, int $max, int $window, bool $record = false): void
{
    if (getenv('WHATIF_THROTTLE_OFF') === '1') {
        return;
    }
    $fh = @fopen(whatif_ip_throttle_file($bucket), 'c+');
    if ($fh === false) {
        return;
    }
    if (@flock($fh, LOCK_EX)) {
        $now  = time();
        $list = json_decode((string) stream_get_contents($fh), true);
        $list = is_array($list) ? array_values(array_filter($list, static fn($t): bool => is_int($t) && $t > $now - $window)) : [];
        if (count($list) >= $max) {
            $retry = max(1, $window - ($now - $list[0]));
            @flock($fh, LOCK_UN);
            fclose($fh);
            whatif_fail(429, 'too_many_attempts', ['retryAfter' => $retry]);
        }
        if ($record) {
            $list[] = $now;
        }
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, json_encode($list));
        @flock($fh, LOCK_UN);
    }
    fclose($fh);
}

/** Add one event to the per-address counter (used after a failed sign-in). */
function whatif_ip_throttle_record(string $bucket, int $window): void
{
    if (getenv('WHATIF_THROTTLE_OFF') === '1') {
        return;
    }
    $fh = @fopen(whatif_ip_throttle_file($bucket), 'c+');
    if ($fh === false) {
        return;
    }
    if (@flock($fh, LOCK_EX)) {
        $now  = time();
        $list = json_decode((string) stream_get_contents($fh), true);
        $list = is_array($list) ? array_values(array_filter($list, static fn($t): bool => is_int($t) && $t > $now - $window)) : [];
        $list[] = $now;
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, json_encode($list));
        @flock($fh, LOCK_UN);
    }
    fclose($fh);
}

/* ---------------------------------------------------------------- users --- */

/** The signed-in user as ['id','email','displayName'], or null. */
function whatif_current_user(): ?array
{
    whatif_session_start();
    $id = $_SESSION['whatif_user_id'] ?? null;
    if (!is_int($id) || $id <= 0) {
        return null;
    }
    $db = whatif_db();
    if ($db === null) {
        return null;
    }
    try {
        $stmt = $db->prepare('SELECT id, email, display_name FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
    } catch (Throwable $e) {
        error_log('WHAT IF? user lookup failed: ' . $e->getMessage());
        return null;
    }
    if ($row === false) {
        unset($_SESSION['whatif_user_id']);
        return null;
    }
    return ['id' => (int) $row['id'], 'email' => (string) $row['email'], 'displayName' => (string) $row['display_name']];
}

/** Sign a user in: new session id, keep the CSRF token, remember the user. */
function whatif_login_user(int $userId): void
{
    whatif_session_start();
    $csrf = whatif_csrf_token();
    session_regenerate_id(true);
    $_SESSION['whatif_csrf']    = $csrf;
    $_SESSION['whatif_user_id'] = $userId;
}

/** Sign out and drop the session data. */
function whatif_logout_user(): void
{
    whatif_session_start();
    $csrf = whatif_csrf_token();
    session_regenerate_id(true);
    $_SESSION = ['whatif_csrf' => $csrf];
}

/** Public shape of a user row for JSON responses. */
function whatif_user_public(array $u): array
{
    return ['id' => (int) $u['id'], 'email' => (string) $u['email'], 'displayName' => (string) ($u['display_name'] ?? $u['displayName'] ?? '')];
}
