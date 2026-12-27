<?php
/**
 * WHAT IF? — Phase 8 account helpers: email screening, usernames, passwords,
 * mail, tokens, Google OAuth and admin checks. Plain PHP only.
 *
 * See docs/phase8-accounts.md for the rules and data model.
 */
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

/* ------------------------------------------------------------- config --- */

/** Site settings from includes/config.php (loaded once). */
function whatif_config(): array
{
    static $conf = null;
    if ($conf === null) {
        $conf = require __DIR__ . '/config.php';
        $conf = is_array($conf) ? $conf : [];
    }
    return $conf;
}

function whatif_config_str(string $key): string
{
    $conf = whatif_config();
    $v = $conf[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

/* ------------------------------------------------------- email screen --- */

function whatif_blocked_email_data(): array
{
    static $data = null;
    if ($data === null) {
        $data = require WHATIF_ROOT . '/data/blocked-email-domains.php';
    }
    return $data;
}

/**
 * Lower-case canonical key for an address: the +tag is dropped, so a
 * plus-alias can never count as a second account or a second reward.
 */
function whatif_email_key(string $email): string
{
    $email = strtolower(trim($email));
    $at = strrpos($email, '@');
    if ($at === false) {
        return $email;
    }
    $local  = substr($email, 0, $at);
    $domain = substr($email, $at + 1);
    $plus   = strpos($local, '+');
    if ($plus !== false) {
        $local = substr($local, 0, $plus);
    }
    return $local . '@' . $domain;
}

/**
 * Why an address is refused at sign-up, or null when it passes.
 * Returns: blocked_domain | role_address | random_address
 */
function whatif_email_block_reason(string $email): ?string
{
    $email = strtolower(trim($email));
    $at = strrpos($email, '@');
    if ($at === false) {
        return null;
    }
    $local  = substr($email, 0, $at);
    $domain = substr($email, $at + 1);
    $data   = whatif_blocked_email_data();
    $blocked = array_flip(array_map('strtolower', $data['domains'] ?? []));

    /* The domain itself and every parent subdomain (a.b.example.com -> example.com). */
    $parts = explode('.', $domain);
    for ($i = 0; $i < count($parts) - 1; $i++) {
        $suffix = implode('.', array_slice($parts, $i));
        if (isset($blocked[$suffix])) {
            return 'blocked_domain';
        }
    }

    $baseLocal = whatif_email_key($email);
    $baseLocal = substr($baseLocal, 0, (int) strpos($baseLocal, '@'));
    $roles = array_flip(array_map('strtolower', $data['role_local_parts'] ?? []));
    if (isset($roles[$baseLocal]) || isset($roles[$local])) {
        return 'role_address';
    }

    /* Obvious random local parts: long and vowel-free, long with many digits,
       or eight or more consonants in a row. */
    $plain = strtolower(preg_replace('/[^a-z0-9]/i', '', $baseLocal) ?? '');
    $len   = strlen($plain);
    if ($len >= 10 && !preg_match('/[aeiouy]/', $plain)) {
        return 'random_address';
    }
    if (($len >= 20 && preg_match_all('/\d/', $plain) >= 8) || ($len >= 14 && preg_match_all('/\d/', $plain) >= 10)) {
        return 'random_address';
    }
    if (preg_match('/[bcdfghjklmnpqrstvwxz]{8,}/', $plain)) {
        return 'random_address';
    }
    return null;
}

/* --------------------------------------------------------- usernames --- */

function whatif_username_data(): array
{
    static $data = null;
    if ($data === null) {
        $data = require WHATIF_ROOT . '/data/blocked-usernames.php';
    }
    return $data;
}

/**
 * Username rules: 3 to 20 letters, numbers and underscore; no email or URL
 * (the character set already excludes '@', '.' and '/'); not reserved; no
 * word from the small offensive blocklist.
 * Returns null when valid, else invalid_username | reserved_username | offensive_username.
 */
function whatif_username_error(mixed $username): ?string
{
    if (!is_string($username)) {
        return 'invalid_username';
    }
    $name = trim($username);
    if (strlen($name) < 3 || strlen($name) > 20 || preg_match('/^[A-Za-z0-9_]+$/', $name) !== 1) {
        return 'invalid_username';
    }
    $low = strtolower($name);
    $data = whatif_username_data();
    $reserved = array_map('strtolower', $data['reserved'] ?? []);
    if (in_array($low, $reserved, true)) {
        return 'reserved_username';
    }
    $squashed = preg_replace('/_+/', '', $low) ?? $low;
    foreach ((array) ($data['offensive'] ?? []) as $word) {
        $w = strtolower((string) $word);
        if ($w === '') {
            continue;
        }
        if (strlen($w) >= 4) {
            if (str_contains($low, $w) || str_contains($squashed, $w)) {
                return 'offensive_username';
            }
        } elseif ($low === $w || $squashed === $w) {
            return 'offensive_username';
        }
    }
    return null;
}

/** A free username made from a hint (display name or email local part). */
function whatif_generate_username(PDO $db, string $hint): string
{
    $base = strtolower(preg_replace('/[^A-Za-z0-9]+/', '', $hint) ?? '');
    if (strlen($base) < 3) {
        $base = 'player' . $base;
    }
    $base = substr($base, 0, 16);
    if (whatif_username_error($base) !== null) {
        $base = 'player' . substr($base, 0, 10);
    }
    $candidate = $base;
    for ($i = 0; $i < 50; $i++) {
        if ($i > 0) {
            $candidate = substr($base, 0, 20 - strlen((string) $i)) . $i;
        }
        if (whatif_username_error($candidate) !== null) {
            continue;
        }
        $stmt = $db->prepare('SELECT 1 FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$candidate]);
        if ($stmt->fetch() === false) {
            return $candidate;
        }
    }
    return 'player' . random_int(10000, 99999);
}

/* --------------------------------------------------------- passwords --- */

function whatif_common_passwords(): array
{
    static $list = null;
    if ($list === null) {
        $raw  = require WHATIF_ROOT . '/data/common-passwords.php';
        $list = array_flip(array_map(static fn($p): string => strtolower((string) $p), (array) $raw));
    }
    return $list;
}

/** True when the password passes the length rule and is not on the common list. */
function whatif_password_allowed(mixed $password): bool
{
    if (!whatif_valid_password($password)) {
        return false;
    }
    $low = strtolower((string) $password);
    if (isset(whatif_common_passwords()[$low])) {
        return false;
    }
    /* The sign-up and reset also refuse a password equal to the username or
       the email local part (checked in the endpoint where those are known). */
    return true;
}

/* -------------------------------------------------------------- mail --- */

/** True when the owner has switched mail on with a valid From address. */
function whatif_mail_configured(): bool
{
    $conf = whatif_config();
    return !empty($conf['mail_enabled']) && whatif_valid_email(whatif_config_str('mail_from'));
}

/** Public base URL of this install, without a trailing slash. */
function whatif_abs_base(): string
{
    $site = whatif_config_str('site_url');
    if ($site !== '') {
        return rtrim($site, '/');
    }
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $scheme = whatif_is_https() ? 'https' : 'http';
    $path = rtrim(whatif_cookie_path(), '/');
    return $scheme . '://' . $host . $path;
}

function whatif_abs_url(string $path): string
{
    return whatif_abs_base() . '/' . ltrim($path, '/');
}

/**
 * Send one plain-text message. With mail off (or mail() failing) the message
 * is written to the server error log, and also to WHATIF_MAIL_LOG when set,
 * so the owner can test the link. Returns true when mail() accepted it.
 */
function whatif_send_mail(string $to, string $subject, string $body): bool
{
    $sent = false;
    /* No address or header may carry a line break (blocks header injection). */
    $to      = str_replace(["\r", "\n", "\0"], '', trim($to));
    $subject = str_replace(["\r", "\n", "\0"], '', $subject);
    $from    = str_replace(["\r", "\n", "\0"], '', whatif_config_str('mail_from'));
    $plainFrom = preg_match('/^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$/', $from) === 1;
    if (whatif_mail_configured() && $plainFrom && whatif_valid_email($to)) {
        $name = trim((string) preg_replace('/[\r\n\0<>"]+/', '', whatif_config_str('mail_from_name')));
        $headers = [
            'From: ' . ($name !== '' ? $name . ' <' . $from . '>' : $from),
            'Reply-To: ' . $from,
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
            'X-Mailer: WHAT IF?',
        ];
        /* -f sets the envelope sender so bounces return to our own mailbox. */
        $params = '-f' . $from;
        $mailHost = (string) preg_replace('/[^A-Za-z0-9.-]/', '', whatif_config_str('mail_host'));
        if ($mailHost !== '') {
            $params .= ' -h' . $mailHost;
        }
        $sent = @mail($to, $subject, $body, implode("\r\n", $headers), $params);
    }
    if (!$sent) {
        $line = 'WHAT IF? mail not sent (mail ' . (whatif_mail_configured() ? 'failed' : 'is off') . '). To: ' . $to . ' | ' . $subject . "\n" . $body . "\n";
        error_log(str_replace("\n", ' | ', $line));
        $log = whatif_config_str('mail_log');
        if ($log !== '') {
            @file_put_contents($log, $line, FILE_APPEND | LOCK_EX);
        }
    }
    return $sent;
}

/* ------------------------------------------------------------ tokens --- */

function whatif_token_raw(): string
{
    return bin2hex(random_bytes(32));
}

function whatif_token_hash(string $raw): string
{
    return hash('sha256', $raw);
}

/** Create a single-use token row and return the raw token. */
function whatif_token_create(PDO $db, int $userId, string $purpose, int $ttlSeconds): string
{
    $raw = whatif_token_raw();
    $stmt = $db->prepare(
        'INSERT INTO email_tokens (user_id, purpose, token_hash, created_at, expires_at)
         VALUES (?, ?, ?, UTC_TIMESTAMP(), DATE_ADD(UTC_TIMESTAMP(), INTERVAL ? SECOND))'
    );
    $stmt->execute([$userId, $purpose, whatif_token_hash($raw), $ttlSeconds]);
    return $raw;
}

/**
 * Consume a single-use token: mark it used and return the user id, or null
 * when unknown, used, wrong purpose or expired. Safe under two racing calls
 * because the UPDATE only matches a row where used_at IS NULL.
 */
function whatif_token_consume(PDO $db, string $purpose, string $raw): ?int
{
    if (!preg_match('/^[0-9a-f]{64}$/', $raw)) {
        return null;
    }
    $hash = whatif_token_hash($raw);
    try {
        $sel = $db->prepare(
            'SELECT id, user_id FROM email_tokens
             WHERE token_hash = ? AND purpose = ? AND used_at IS NULL AND expires_at > UTC_TIMESTAMP() LIMIT 1'
        );
        $sel->execute([$hash, $purpose]);
        $row = $sel->fetch();
        if ($row === false) {
            return null;
        }
        $up = $db->prepare('UPDATE email_tokens SET used_at = UTC_TIMESTAMP() WHERE id = ? AND used_at IS NULL');
        $up->execute([(int) $row['id']]);
        if ($up->rowCount() !== 1) {
            return null;
        }
        return (int) $row['user_id'];
    } catch (Throwable $e) {
        error_log('WHAT IF? token consume failed: ' . $e->getMessage());
        return null;
    }
}

/* --------------------------------------------------------- verification --- */

function whatif_send_verification(PDO $db, array $user): bool
{
    try {
        $raw = whatif_token_create($db, (int) $user['id'], 'verify', 86400);
    } catch (Throwable $e) {
        error_log('WHAT IF? verification token failed: ' . $e->getMessage());
        return false;
    }
    $link = whatif_abs_url('account.php?verify=' . $raw);
    $name = (string) ($user['username'] ?? $user['displayName'] ?? 'player');
    $site = whatif_abs_base();
    $body = "Hello " . $name . ",\n\n"
        . "Please confirm your email address for WHAT IF? by opening this link:\n\n"
        . $link . "\n\n"
        . "The link works once and expires in 24 hours.\n"
        . "If you did not create an account, you can ignore this message.\n\n"
        . $site . "\n";
    return whatif_send_mail((string) $user['email'], 'Confirm your email for WHAT IF?', $body);
}

function whatif_send_reset(PDO $db, array $user): bool
{
    try {
        $raw = whatif_token_create($db, (int) $user['id'], 'reset', 3600);
    } catch (Throwable $e) {
        error_log('WHAT IF? reset token failed: ' . $e->getMessage());
        return false;
    }
    $link = whatif_abs_url('account.php?reset=' . $raw);
    $name = (string) ($user['username'] ?? $user['displayName'] ?? 'player');
    $body = "Hello " . $name . ",\n\n"
        . "Someone asked to reset the password for your WHAT IF? account.\n"
        . "Open this link to choose a new password:\n\n"
        . $link . "\n\n"
        . "The link works once and expires in 1 hour.\n"
        . "If this was not you, ignore this message; your password is unchanged.\n\n"
        . whatif_abs_base() . "\n";
    return whatif_send_mail((string) $user['email'], 'Reset your WHAT IF? password', $body);
}

/* ------------------------------------------------------------- Google --- */

function whatif_google_configured(): bool
{
    $conf = whatif_config();
    return whatif_config_str('google_client_id') !== '' && whatif_config_str('google_client_secret') !== '';
}

function whatif_google_redirect_uri(): string
{
    $set = whatif_config_str('google_redirect_uri');
    if ($set !== '') {
        return $set;
    }
    return whatif_abs_url('api/auth.php?action=google_callback');
}

/**
 * PKCE pair (RFC 7636) for the code flow: [verifier, S256 challenge].
 * The verifier stays in this visitor's session; only its hash goes to Google.
 * A stolen authorisation code cannot be exchanged without the verifier.
 */
function whatif_google_pkce(): array
{
    $verifier  = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
    $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
    return [$verifier, $challenge];
}

/** The Google authorisation URL for the code flow. */
function whatif_google_auth_url(string $state, string $challenge = ''): string
{
    $params = [
        'client_id'     => whatif_config_str('google_client_id'),
        'redirect_uri'  => whatif_google_redirect_uri(),
        'response_type' => 'code',
        'scope'         => 'openid email profile',
        'state'         => $state,
        'access_type'   => 'online',
        'prompt'        => 'select_account',
    ];
    if ($challenge !== '') {
        $params['code_challenge'] = $challenge;
        $params['code_challenge_method'] = 'S256';
    }
    return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
}

/** Small HTTPS POST/GET helper for the token exchange (curl, plain PHP). */
function whatif_http(string $method, string $url, array $fields = [], array $headers = []): ?array
{
    if (!function_exists('curl_init')) {
        return null;
    }
    $ch = curl_init($url);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ];
    if (strtoupper($method) === 'POST') {
        $opts[CURLOPT_POST] = true;
        $opts[CURLOPT_POSTFIELDS] = http_build_query($fields);
    } elseif ($fields !== []) {
        $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($fields);
        curl_setopt($ch, CURLOPT_URL, $url);
    }
    if ($headers !== []) {
        $opts[CURLOPT_HTTPHEADER] = $headers;
    }
    curl_setopt_array($ch, $opts);
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if (!is_string($raw) || $code < 200 || $code >= 300) {
        return null;
    }
    $json = json_decode($raw, true);
    return is_array($json) ? $json : null;
}

/* -------------------------------------------------------------- users --- */

/** One user row by id, or null. */
function whatif_find_user(PDO $db, int $id): ?array
{
    $stmt = $db->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return is_array($row) ? $row : null;
}

function whatif_find_user_by_email(PDO $db, string $email): ?array
{
    $stmt = $db->prepare('SELECT * FROM users WHERE email_key = ? LIMIT 1');
    $stmt->execute([whatif_email_key($email)]);
    $row = $stmt->fetch();
    return is_array($row) ? $row : null;
}

/** True when this user holds the admin role (database role or config email). */
function whatif_is_admin(?array $user): bool
{
    if ($user === null) {
        return false;
    }
    if ((string) ($user['role'] ?? '') === 'admin') {
        return true;
    }
    $adminEmail = strtolower(whatif_config_str('admin_email'));
    if ($adminEmail !== '' && whatif_valid_email($adminEmail)) {
        return hash_equals($adminEmail, strtolower((string) ($user['email'] ?? '')));
    }
    return false;
}

/** Record the login session row and refresh last_seen (best effort). */
function whatif_note_login(PDO $db, int $userId): void
{
    try {
        $hash = hash('sha256', session_id());
        $stmt = $db->prepare(
            'INSERT INTO user_sessions (user_id, session_hash, created_at, last_seen_at)
             VALUES (?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), last_seen_at = UTC_TIMESTAMP()'
        );
        $stmt->execute([$userId, $hash]);
        $up = $db->prepare('UPDATE users SET last_seen = UTC_TIMESTAMP() WHERE id = ?');
        $up->execute([$userId]);
    } catch (Throwable $e) {
        error_log('WHAT IF? session note failed: ' . $e->getMessage());
    }
}

/** Remove the current login session row (best effort). */
function whatif_note_logout(PDO $db): void
{
    try {
        $stmt = $db->prepare('DELETE FROM user_sessions WHERE session_hash = ?');
        $stmt->execute([hash('sha256', (string) session_id())]);
    } catch (Throwable $e) {
        /* the table may not exist on an older database: never block logout */
    }
}

/** The player's own stats and public-board rank (for account.php). */
function whatif_player_stats(PDO $db, array $user): array
{
    $stats = [
        'total_seconds' => (int) ($user['total_seconds'] ?? 0),
        'seconds_24h'   => 0,
        'eras_finished' => (int) ($user['eras_finished'] ?? 0),
        'endings_count' => (int) ($user['endings_count'] ?? 0),
        'runs_count'    => (int) ($user['runs_count'] ?? 0),
        'leads_answered'=> (int) ($user['leads_answered'] ?? 0),
        'rank'          => null,
        'listed'        => !((int) ($user['leaderboard_opt_out'] ?? 0) === 1),
    ];
    try {
        $s = $db->prepare(
            'SELECT COALESCE(SUM(seconds), 0) FROM play_time_hourly
             WHERE user_id = ? AND hour_start >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR)'
        );
        $s->execute([(int) $user['id']]);
        $stats['seconds_24h'] = (int) $s->fetchColumn();

        /* Rank among listed players with the same ordering as leaderboard.php. */
        $u = $db->prepare(
            'SELECT COUNT(*) + 1 FROM users
             WHERE status = \'active\' AND leaderboard_opt_out = 0 AND id <> ?
               AND (endings_count > ? OR (endings_count = ? AND eras_finished > ?)
                 OR (endings_count = ? AND eras_finished = ? AND leads_answered > ?)
                 OR (endings_count = ? AND eras_finished = ? AND leads_answered = ? AND total_seconds > ?)
                 OR (endings_count = ? AND eras_finished = ? AND leads_answered = ? AND total_seconds = ? AND username < ?))'
        );
        $u->execute([
            (int) $user['id'],
            $stats['endings_count'], $stats['endings_count'], $stats['eras_finished'],
            $stats['endings_count'], $stats['eras_finished'], $stats['leads_answered'],
            $stats['endings_count'], $stats['eras_finished'], $stats['leads_answered'], $stats['total_seconds'],
            $stats['endings_count'], $stats['eras_finished'], $stats['leads_answered'], $stats['total_seconds'], (string) $user['username'],
        ]);
        $stats['rank'] = (int) $u->fetchColumn();
        if (!$stats['listed']) {
            $stats['rank'] = null;
        }
    } catch (Throwable $e) {
        error_log('WHAT IF? player stats failed: ' . $e->getMessage());
    }
    return $stats;
}

/** Human-friendly hours and minutes for a number of seconds. */
function whatif_fmt_time(int $seconds): string
{
    $seconds = max(0, $seconds);
    $h = intdiv($seconds, 3600);
    $m = intdiv($seconds % 3600, 60);
    if ($h > 0) {
        return $h . 'h ' . $m . 'm';
    }
    if ($m > 0) {
        return $m . 'm';
    }
    return $seconds . 's';
}
