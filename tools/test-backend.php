<?php
/**
 * WHAT IF? — backend smoke test (no database needed).
 *
 *   /tmp/tools/php tools/test-backend.php            (or: php tools/test-backend.php)
 *
 * Targets a running site (default http://127.0.0.1:8099, override with
 * WHATIF_TEST_BASE). It starts nothing. It covers the no-database mode:
 * validation, CSRF, method checks, the timeline contract and account.php.
 * MySQL-backed paths cannot be run without a MySQL server; see docs/backend.md.
 */
declare(strict_types=1);

$base = rtrim(getenv('WHATIF_TEST_BASE') ?: 'http://127.0.0.1:8099', '/');
$jar  = tempnam(sys_get_temp_dir(), 'whatif-cookie-');
$pass = 0;
$fail = 0;

/** One HTTP request. Returns ['status' => int, 'json' => ?array, 'body' => string, 'location' => string]. */
function req(string $method, string $path, $body = null, array $headers = [], bool $json = true): array
{
    global $base, $jar;
    $ch = curl_init($base . $path);
    $h  = $headers;
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER         => true,
        CURLOPT_COOKIEJAR      => $jar,
        CURLOPT_COOKIEFILE     => $jar,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_FOLLOWLOCATION => false,
    ];
    if ($body !== null) {
        if ($json) {
            $opts[CURLOPT_POSTFIELDS] = json_encode($body);
            $h[] = 'Content-Type: application/json';
        } else {
            $opts[CURLOPT_POSTFIELDS] = http_build_query($body);
            $h[] = 'Content-Type: application/x-www-form-urlencoded';
        }
    }
    $h[] = 'Accept: application/json';
    $opts[CURLOPT_HTTPHEADER] = $h;
    curl_setopt_array($ch, $opts);
    $raw = (string) curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $hsize  = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    $head = substr($raw, 0, $hsize);
    $text = substr($raw, $hsize);
    $loc  = '';
    if (preg_match('/^Location:\s*(.+)$/mi', $head, $m)) {
        $loc = trim($m[1]);
    }
    $decoded = json_decode($text, true);
    return ['status' => $status, 'json' => is_array($decoded) ? $decoded : null, 'body' => $text, 'location' => $loc];
}

function check(string $name, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    if ($ok) {
        $pass++;
        echo "PASS  $name\n";
    } else {
        $fail++;
        echo "FAIL  $name" . ($detail !== '' ? "  [$detail]" : '') . "\n";
    }
}

function err(array $r): string
{
    return ($r['json']['error'] ?? ('status ' . $r['status'] . ' ' . substr($r['body'], 0, 80)));
}

/* ---------- CSRF token ---------- */
$r = req('GET', '/api/auth.php?action=csrf');
$csrf = (string) ($r['json']['csrf'] ?? '');
check('auth csrf 200 with 64-hex token', $r['status'] === 200 && ($r['json']['ok'] ?? null) === true && preg_match('/^[0-9a-f]{64}$/', $csrf) === 1, err($r));
check('auth csrf reports db=false and user=null', ($r['json']['db'] ?? null) === false && array_key_exists('user', $r['json'] ?? []) && $r['json']['user'] === null, err($r));
$h = ['X-CSRF-Token: ' . $csrf];

/* ---------- Timeline (anonymous): GET open, POST needs the CSRF token ---------- */
$r = req('GET', '/api/timeline.php?scenario=alexandria');
check('timeline GET 200 ok', $r['status'] === 200 && ($r['json']['ok'] ?? null) === true, err($r));
check('timeline GET persisted=false without DB', ($r['json']['persisted'] ?? null) === false && array_key_exists('ids', $r['json'] ?? []), err($r));
check('timeline GET and its headers never carry the CSRF token', !str_contains($r['body'], $csrf) && !isset($r['json']['csrf']), '');
$r = req('POST', '/api/timeline.php?scenario=alexandria', ['ids' => ['open', 'guard']]);
check('timeline POST without CSRF -> 403 csrf_failed', $r['status'] === 403 && ($r['json']['error'] ?? '') === 'csrf_failed', err($r));
$r = req('POST', '/api/timeline.php?scenario=alexandria', ['ids' => ['open', 'guard']], ['X-CSRF-Token: ' . str_repeat('a', 64)]);
check('timeline POST with wrong CSRF -> 403 csrf_failed', $r['status'] === 403 && ($r['json']['error'] ?? '') === 'csrf_failed', err($r));
$r = req('POST', '/api/timeline.php?scenario=alexandria', ['ids' => ['open', 'guard']], ['X-CSRF-Token: ' . $csrf, 'Origin: https://evil.example']);
check('timeline POST with a valid token from another origin -> 403 cross_origin', $r['status'] === 403 && ($r['json']['error'] ?? '') === 'cross_origin', err($r));
$r = req('POST', '/api/timeline.php?scenario=alexandria', ['ids' => ['open', 'guard']], ['X-CSRF-Token: ' . $csrf, 'Sec-Fetch-Site: cross-site']);
check('timeline POST with a valid token but Sec-Fetch-Site cross-site -> 403 cross_origin', $r['status'] === 403 && ($r['json']['error'] ?? '') === 'cross_origin', err($r));
$r = req('POST', '/api/timeline.php?scenario=alexandria', ['ids' => ['open', 'guard']], $h);
check('timeline POST with CSRF header accepted -> 200, persisted=false (no DB)', $r['status'] === 200 && ($r['json']['ok'] ?? null) === true && ($r['json']['persisted'] ?? null) === false, err($r));
$r = req('POST', '/api/timeline.php?scenario=alexandria', ['ids' => ['open', 'guard'], 'csrf' => $csrf]);
check('timeline POST with csrf body field accepted -> 200, persisted=false (no DB)', $r['status'] === 200 && ($r['json']['ok'] ?? null) === true && ($r['json']['persisted'] ?? null) === false, err($r));
$r = req('POST', '/api/timeline.php?scenario=alexandria', ['ids' => ['open', 'guard'], 'pad' => str_repeat('x', 9000)], $h);
check('timeline POST over 8 KB with a valid token -> 413 payload_too_large', $r['status'] === 413, err($r));
$r = req('POST', '/api/timeline.php?scenario=alexandria', ['ids' => ['open', 'guard'], 'pad' => str_repeat('x', 9000)]);
check('timeline POST over 8 KB without a token -> 403 csrf_failed', $r['status'] === 403 && ($r['json']['error'] ?? '') === 'csrf_failed', err($r));
$r = req('GET', '/api/timeline.php?scenario=does-not-exist');
check('timeline unknown scenario 404', $r['status'] === 404 && ($r['json']['error'] ?? '') === 'unknown_scenario', err($r));
$r = req('PUT', '/api/timeline.php?scenario=alexandria', ['ids' => []]);
check('timeline PUT 405', $r['status'] === 405, err($r));

$r = req('GET', '/api/auth.php?action=me', null, $h);
check('auth me returns user=null when logged out', $r['status'] === 200 && array_key_exists('user', $r['json'] ?? []) && $r['json']['user'] === null, err($r));

/* ---------- CSRF enforcement ---------- */
$r = req('POST', '/api/auth.php?action=register', ['email' => 'a@example.com', 'displayName' => 'Ada', 'password' => 'longenough1']);
check('register without CSRF -> 403 csrf_failed', $r['status'] === 403 && ($r['json']['error'] ?? '') === 'csrf_failed', err($r));
$r = req('POST', '/api/auth.php?action=login', ['email' => 'a@example.com', 'password' => 'longenough1'], ['X-CSRF-Token: ' . str_repeat('0', 64)]);
check('login with wrong CSRF -> 403 csrf_failed', $r['status'] === 403 && ($r['json']['error'] ?? '') === 'csrf_failed', err($r));
$r = req('POST', '/api/auth.php?action=logout', ['csrf' => 'nope']);
check('logout with wrong CSRF -> 403 csrf_failed', $r['status'] === 403 && ($r['json']['error'] ?? '') === 'csrf_failed', err($r));

/* ---------- Validation (runs before the database check) ---------- */
$r = req('POST', '/api/auth.php?action=register', ['csrf' => $csrf, 'email' => 'not-an-email', 'displayName' => 'Ada', 'password' => 'longenough1']);
check('register bad email -> 400 invalid_email', $r['status'] === 400 && ($r['json']['error'] ?? '') === 'invalid_email', err($r));
$r = req('POST', '/api/auth.php?action=register', ['csrf' => $csrf, 'email' => 'ada@example.com', 'displayName' => 'A', 'password' => 'longenough1']);
check('register short name -> 400 invalid_name', $r['status'] === 400 && ($r['json']['error'] ?? '') === 'invalid_name', err($r));
$r = req('POST', '/api/auth.php?action=register', ['csrf' => $csrf, 'email' => 'ada@example.com', 'displayName' => '<b>Ada</b>', 'password' => 'longenough1']);
check('register markup name -> 400 invalid_name', $r['status'] === 400 && ($r['json']['error'] ?? '') === 'invalid_name', err($r));
$r = req('POST', '/api/auth.php?action=register', ['csrf' => $csrf, 'email' => 'ada@example.com', 'displayName' => 'Ada Lovelace', 'password' => 'short']);
check('register short password -> 400 weak_password', $r['status'] === 400 && ($r['json']['error'] ?? '') === 'weak_password', err($r));
$r = req('POST', '/api/auth.php?action=register', ['csrf' => $csrf, 'email' => 'ada@example.com', 'displayName' => 'Ada Lovelace', 'password' => "longenough1\0x"]);
check('register password with a NUL byte -> 400 weak_password', $r['status'] === 400 && ($r['json']['error'] ?? '') === 'weak_password', err($r));
$r = req('POST', '/api/auth.php?action=register', ['csrf' => $csrf, 'email' => 'ada@example.com', 'displayName' => 'Ada Lovelace', 'password' => 'correct horse battery']);
check('register valid payload without DB -> 503 db_not_configured', $r['status'] === 503 && ($r['json']['error'] ?? '') === 'db_not_configured', err($r));

$r = req('POST', '/api/auth.php?action=login', ['csrf' => $csrf]);
check('login missing credentials -> 400 missing_credentials', $r['status'] === 400 && ($r['json']['error'] ?? '') === 'missing_credentials', err($r));
$r = req('POST', '/api/auth.php?action=login', ['email' => 'ada@example.com', 'password' => 'correct horse battery'], $h);
check('login valid payload without DB -> 503 db_not_configured', $r['status'] === 503 && ($r['json']['error'] ?? '') === 'db_not_configured', err($r));
$r = req('POST', '/api/auth.php?action=register', ['email' => 'x@example.com', 'displayName' => 'Form User', 'password' => 'correct horse battery', 'csrf' => $csrf], [], false);
check('form-encoded register without DB redirects to account.php?error=', $r['status'] === 303 && str_contains($r['location'], 'account.php?error=db_not_configured'), $r['status'] . ' ' . $r['location']);

/* ---------- Method and action checks ---------- */
$r = req('GET', '/api/auth.php?action=login');
check('auth GET login -> 405 method_not_allowed', $r['status'] === 405 && ($r['json']['error'] ?? '') === 'method_not_allowed', err($r));
$r = req('POST', '/api/auth.php?action=csrf', ['csrf' => $csrf], $h);
check('auth POST csrf -> 405 method_not_allowed', $r['status'] === 405 && ($r['json']['error'] ?? '') === 'method_not_allowed', err($r));
$r = req('GET', '/api/auth.php?action=delete-everything');
check('auth unknown action -> 404 unknown_action', $r['status'] === 404 && ($r['json']['error'] ?? '') === 'unknown_action', err($r));
$r = req('POST', '/api/auth.php?action=logout', ['csrf' => $csrf]);
check('logout with valid CSRF succeeds without DB', $r['status'] === 200 && ($r['json']['ok'] ?? null) === true, err($r));

/* ---------- Runs (login required first) ---------- */
$r = req('GET', '/api/runs.php?scenario=alexandria');
check('runs GET anonymous -> 401 not_logged_in', $r['status'] === 401 && ($r['json']['error'] ?? '') === 'not_logged_in', err($r));
$r = req('POST', '/api/runs.php', ['scenario' => 'alexandria', 'endingId' => 'city-of-mind', 'choiceIds' => ['open', 'guard', 'trade', 'spread']]);
check('runs POST anonymous without CSRF -> 401 not_logged_in', $r['status'] === 401 && ($r['json']['error'] ?? '') === 'not_logged_in', err($r));
$r = req('POST', '/api/runs.php', ['scenario' => 'alexandria', 'endingId' => 'city-of-mind', 'choiceIds' => ['open', 'guard', 'trade', 'spread'], 'csrf' => $csrf]);
check('runs POST anonymous with CSRF -> 401 not_logged_in', $r['status'] === 401 && ($r['json']['error'] ?? '') === 'not_logged_in', err($r));
$r = req('PUT', '/api/runs.php', []);
check('runs PUT anonymous -> 401 not_logged_in', $r['status'] === 401 && ($r['json']['error'] ?? '') === 'not_logged_in', err($r));

/* ---------- account.php ---------- */
$r = req('GET', '/account.php', null, [], false);
check('account.php returns 200', $r['status'] === 200, 'status ' . $r['status']);
check('account.php shows the no-database notice', str_contains($r['body'], 'The database is not configured') && str_contains($r['body'], 'docs/backend.md'), substr($r['body'], 0, 0));

@unlink($jar);
echo "\nSummary: $pass passed, $fail failed\n";
exit($fail === 0 ? 0 : 1);
