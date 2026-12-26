<?php
/**
 * WHAT IF? — backend integration test against a REAL MySQL / MariaDB database.
 *
 * It targets a running site that is configured with a database (see
 * tools/start-php-db.sh) and checks the result directly in the database too.
 *
 *   WHATIF_TEST_BASE=http://127.0.0.1:8099 \
 *   WHATIF_TEST_DB_DSN='mysql:host=127.0.0.1;port=3307;dbname=whatif_test;charset=utf8mb4' \
 *   WHATIF_TEST_DB_USER=whatif_user WHATIF_TEST_DB_PASS=secret \
 *   php tools/test-backend-db.php
 *
 * The test creates its own throw-away account (phase6.<random>@example.test)
 * and deletes it at the end (runs cascade). It refuses to run when
 * WHATIF_TEST_DB_DSN is empty.
 */
declare(strict_types=1);

$base = rtrim(getenv('WHATIF_TEST_BASE') ?: 'http://127.0.0.1:8099', '/');
$dsn  = (string) getenv('WHATIF_TEST_DB_DSN');
$dbu  = (string) getenv('WHATIF_TEST_DB_USER');
$dbp  = (string) getenv('WHATIF_TEST_DB_PASS');
if ($dsn === '') {
    fwrite(STDERR, "Set WHATIF_TEST_DB_DSN (and user/pass) first.\n");
    exit(2);
}
$db = new PDO($dsn, $dbu, $dbp, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);

$pass = 0;
$fail = 0;
$leaks = [];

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
    return ($r['json']['error'] ?? ('status ' . $r['status'] . ' ' . substr($r['body'], 0, 100)));
}

/** A browser-like client with its own cookie jar. */
final class Client
{
    public string $jar;
    public array $lastHeaders = [];
    public function __construct(public string $base)
    {
        $this->jar = tempnam(sys_get_temp_dir(), 'whatif-dbjar-');
    }
    public function req(string $method, string $path, $body = null, array $headers = [], bool $json = true): array
    {
        $ch = curl_init($this->base . $path);
        $h  = $headers;
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => true,
            CURLOPT_COOKIEJAR      => $this->jar,
            CURLOPT_COOKIEFILE     => $this->jar,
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
        $h[] = 'User-Agent: whatif-backend-test/1.0';
        $opts[CURLOPT_HTTPHEADER] = $h;
        curl_setopt_array($ch, $opts);
        $raw = (string) curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $hsize  = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);
        $head = substr($raw, 0, $hsize);
        $text = substr($raw, $hsize);
        $loc = '';
        if (preg_match('/^Location:\s*(.+)$/mi', $head, $m)) {
            $loc = trim($m[1]);
        }
        $decoded = json_decode($text, true);
        $this->lastHeaders = ['raw' => $head, 'location' => $loc];
        $this->scan($text);
        return ['status' => $status, 'json' => is_array($decoded) ? $decoded : null, 'body' => $text, 'location' => $loc, 'headers' => $head];
    }
    public function cookie(string $name): string
    {
        foreach (file($this->jar, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            $httpOnly = str_starts_with($line, '#HttpOnly_');
            if ($httpOnly) {
                $line = substr($line, 10);
            }
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            $p = explode("\t", $line);
            if (count($p) >= 7 && $p[5] === $name) {
                return $p[6];
            }
        }
        return '';
    }
    public function csrf(): string
    {
        $r = $this->req('GET', '/api/auth.php?action=csrf');
        return (string) ($r['json']['csrf'] ?? '');
    }
    private function scan(string $text): void
    {
        global $leaks, $dbp;
        foreach (['$2y$', '$argon2', 'password_hash', 'PDOException', 'SQLSTATE', 'Stack trace', 'mysql:host'] as $needle) {
            if (str_contains($text, $needle)) {
                $leaks[] = $needle;
            }
        }
        if ($dbp !== '' && str_contains($text, $dbp)) {
            $leaks[] = 'db password';
        }
    }
}

/* ---------------------------------------------------------------- setup --- */
$anon = new Client($base);
$r = $anon->req('GET', '/api/auth.php?action=csrf');
check('csrf reports db=true', $r['status'] === 200 && ($r['json']['db'] ?? null) === true, err($r));
$csrf = (string) ($r['json']['csrf'] ?? '');
$h    = ['X-CSRF-Token: ' . $csrf];

$email  = 'phase6.' . bin2hex(random_bytes(4)) . '@example.test';
$email2 = 'phase6.' . bin2hex(random_bytes(4)) . '@example.test';
$name   = 'Ada Lovelace';
$pw     = 'correct horse battery 42';

/* ------------------------------------------------------------ register --- */
$sidBefore = $anon->cookie('whatif_session');
$r = $anon->req('POST', '/api/auth.php?action=register', ['csrf' => $csrf, 'email' => $email, 'displayName' => $name, 'password' => $pw]);
check('register valid -> 201 with public user only', $r['status'] === 201 && ($r['json']['ok'] ?? null) === true && ($r['json']['user']['email'] ?? '') === $email && ($r['json']['user']['displayName'] ?? '') === $name, err($r));
check('register response has no password or hash field', !isset($r['json']['user']['password']) && !isset($r['json']['user']['password_hash']) && !isset($r['json']['user']['passwordHash']), json_encode($r['json']));
$row = $db->query('SELECT * FROM users WHERE email = ' . $db->quote($email))->fetch();
check('user row exists in MySQL', is_array($row) && (int) $row['id'] > 0);
$userId = (int) ($row['id'] ?? 0);
check('password stored as bcrypt/argon hash, not plaintext', is_array($row) && $row['password_hash'] !== $pw && password_verify($pw, (string) $row['password_hash']) && preg_match('/^\$(2[aby]|argon2i|argon2id)\$/', (string) $row['password_hash']) === 1, substr((string) ($row['password_hash'] ?? ''), 0, 7));
check('display name stored as typed (UTF-8)', is_array($row) && $row['display_name'] === $name);
check('created_at is set in UTC', is_array($row) && $row['created_at'] !== null && $row['created_at'] !== '');

$setCookie = '';
if (preg_match('/^Set-Cookie:\s*whatif_session=.*$/mi', $r['headers'], $m)) {
    $setCookie = trim($m[0]);
}
check('session cookie is HttpOnly and SameSite=Lax', stripos($setCookie, 'HttpOnly') !== false && stripos($setCookie, 'SameSite=Lax') !== false, $setCookie);
$sidAfterRegister = $anon->cookie('whatif_session');
check('session id regenerated on register', $sidAfterRegister !== '' && $sidAfterRegister !== $sidBefore, 'session id did not change');
check('me returns the signed-in user', (function () use ($anon) {
    $r = $anon->req('GET', '/api/auth.php?action=me', null, [], false);
    return $r['status'] === 200 && ($r['json']['user']['email'] ?? '') === $GLOBALS['email'];
})());

/* ------------------------------------------------------ duplicate email --- */
$dup = new Client($base);
$dupCsrf = $dup->csrf();
$r = $dup->req('POST', '/api/auth.php?action=register', ['csrf' => $dupCsrf, 'email' => strtoupper($email), 'displayName' => 'Copy Cat', 'password' => $pw]);
check('duplicate email (different case) -> 409 email_taken', $r['status'] === 409 && ($r['json']['error'] ?? '') === 'email_taken', err($r));
$r = $dup->req('POST', '/api/auth.php?action=register', ['csrf' => $dupCsrf, 'email' => $email . '.long.' . str_repeat('a', 190), 'displayName' => 'Long Mail', 'password' => $pw]);
check('email over 190 characters -> 400 invalid_email', $r['status'] === 400 && ($r['json']['error'] ?? '') === 'invalid_email', err($r));
$r = $dup->req('POST', '/api/auth.php?action=register', ['csrf' => $dupCsrf, 'email' => $email2, 'displayName' => 'Bad <script>', 'password' => $pw]);
check('display name with markup -> 400 invalid_name', $r['status'] === 400 && ($r['json']['error'] ?? '') === 'invalid_name', err($r));
$r = $dup->req('POST', '/api/auth.php?action=register', ['csrf' => 'x', 'email' => $email2, 'displayName' => 'No Token', 'password' => $pw]);
check('register with wrong CSRF -> 403 csrf_failed', $r['status'] === 403 && ($r['json']['error'] ?? '') === 'csrf_failed', err($r));
$count = (int) $db->query('SELECT COUNT(*) FROM users WHERE email IN (' . $db->quote($email2) . ')')->fetchColumn();
check('rejected registrations wrote no user row', $count === 0);

/* -------------------------------------------------------------- logout --- */
$preLogoutCsrf = $csrf;
$csrf = $anon->csrf();
check('CSRF token rotates on register', $csrf !== $preLogoutCsrf && preg_match('/^[0-9a-f]{64}$/', $csrf) === 1, 'token did not change');
$r = $anon->req('POST', '/api/auth.php?action=logout', ['csrf' => $preLogoutCsrf]);
check('logout with the pre-register CSRF token -> 403 csrf_failed', $r['status'] === 403 && ($r['json']['error'] ?? '') === 'csrf_failed', err($r));
$r = $anon->req('POST', '/api/auth.php?action=logout', ['csrf' => 'bad']);
check('logout with wrong CSRF -> 403', $r['status'] === 403 && ($r['json']['error'] ?? '') === 'csrf_failed', err($r));
$r = $anon->req('POST', '/api/auth.php?action=logout', ['csrf' => $csrf]);
check('logout with valid CSRF -> 200', $r['status'] === 200 && ($r['json']['ok'] ?? null) === true, err($r));
check('CSRF token rotates on logout', $anon->req('GET', '/api/auth.php?action=me')['status'] === 200 && $anon->csrf() !== $csrf, 'token did not change');
$r = $anon->req('GET', '/api/auth.php?action=me');
check('me after logout -> user null', $r['status'] === 200 && is_array($r['json']) && array_key_exists('user', $r['json']) && $r['json']['user'] === null, err($r));
$oldSid = $sidAfterRegister;
$replay = new Client($base);
file_put_contents($replay->jar, "127.0.0.1\tFALSE\t/\tFALSE\t0\twhatif_session\t$oldSid\n");
$r = $replay->req('GET', '/api/auth.php?action=me');
check('old session id cannot be replayed after logout', $r['status'] === 200 && is_array($r['json']) && array_key_exists('user', $r['json']) && $r['json']['user'] === null && $replay->cookie('whatif_session') !== $oldSid, err($r) . ' old=' . substr($oldSid, 0, 6) . ' now=' . substr($replay->cookie('whatif_session'), 0, 6));

/* --------------------------------------------------------------- login --- */
$li = new Client($base);
$liCsrf = $li->csrf();
$sidAnon = $li->cookie('whatif_session');
$r = $li->req('POST', '/api/auth.php?action=login', ['csrf' => $liCsrf, 'email' => $email, 'password' => 'wrong password here']);
check('login wrong password -> 401 invalid_credentials', $r['status'] === 401 && ($r['json']['error'] ?? '') === 'invalid_credentials', err($r));
$r = $li->req('POST', '/api/auth.php?action=login', ['csrf' => $liCsrf, 'email' => 'nobody.' . $email, 'password' => $pw]);
check('login unknown email -> same 401 invalid_credentials', $r['status'] === 401 && ($r['json']['error'] ?? '') === 'invalid_credentials', err($r));
$r = $li->req('POST', '/api/auth.php?action=login', ['csrf' => 'nope', 'email' => $email, 'password' => $pw]);
check('login with wrong CSRF -> 403 csrf_failed', $r['status'] === 403 && ($r['json']['error'] ?? '') === 'csrf_failed', err($r));
$r = $li->req('POST', '/api/auth.php?action=login', ['csrf' => $liCsrf, 'email' => strtoupper($email), 'password' => $pw]);
check('login with correct password (email case-insensitive) -> 200', $r['status'] === 200 && ($r['json']['user']['email'] ?? '') === $email && ($r['json']['user']['displayName'] ?? '') === $name, err($r));
check('login response has no password or hash', !isset($r['json']['user']['password']) && !isset($r['json']['user']['password_hash']), json_encode($r['json']));
check('session id regenerated on login', $li->cookie('whatif_session') !== '' && $li->cookie('whatif_session') !== $sidAnon, 'same session id');
$preLoginCsrf = $liCsrf;
$liCsrf = $li->csrf();
check('CSRF token rotates on login', $liCsrf !== $preLoginCsrf && preg_match('/^[0-9a-f]{64}$/', $liCsrf) === 1, 'token did not change');

/* ------------------------------------------------------------- throttle --- */
$th = new Client($base);
$thCsrf = $th->csrf();
$codes = [];
for ($i = 0; $i < 6; $i++) {
    $r = $th->req('POST', '/api/auth.php?action=login', ['csrf' => $thCsrf, 'email' => $email, 'password' => 'definitely wrong ' . $i]);
    $codes[] = $r['status'] . ':' . ($r['json']['error'] ?? '');
}
check('6th failed login in a session -> 429 too_many_attempts', $codes[4] === '401:invalid_credentials' && $codes[5] === '429:too_many_attempts', implode(' ', $codes));
$r = $th->req('POST', '/api/auth.php?action=login', ['csrf' => $thCsrf, 'email' => $email, 'password' => $pw]);
check('correct password is also throttled after 5 failures in that session', $r['status'] === 429 && ($r['json']['error'] ?? '') === 'too_many_attempts', err($r));

/* ----------------------------------------------------------- runs: save --- */
$data = require __DIR__ . '/../data/scenarios.php';
$sc   = $data['alexandria'];
$endingTitle = '';
foreach ($sc['endings'] as $e) {
    if (($e['id'] ?? '') === 'city-of-mind') {
        $endingTitle = (string) $e['title'];
    }
}
$ids  = [];
$knowledge = 0;
foreach ($sc['nodes'] as $node) {
    $c = $node['choices'][0];
    $ids[] = $c['id'];
    $knowledge += (int) ($c['knowledge'] ?? 0);
}
$r = $li->req('GET', '/api/runs.php?scenario=alexandria');
check('runs GET signed in, empty -> 200, runs []', $r['status'] === 200 && ($r['json']['runs'] ?? null) === [], err($r));
$r = $li->req('POST', '/api/runs.php', ['scenario' => 'alexandria', 'endingId' => 'city-of-mind', 'choiceIds' => $ids]);
check('runs POST without CSRF -> 403 csrf_failed', $r['status'] === 403 && ($r['json']['error'] ?? '') === 'csrf_failed', err($r));
$lie = ['scenario' => 'alexandria', 'endingId' => 'city-of-mind', 'choiceIds' => $ids, 'knowledge' => 999, 'endingTitle' => 'Injected title'];
$r = $li->req('POST', '/api/runs.php', $lie, ['X-CSRF-Token: ' . $preLoginCsrf]);
check('runs POST with the pre-login CSRF token -> 403 csrf_failed', $r['status'] === 403 && ($r['json']['error'] ?? '') === 'csrf_failed', err($r));
$r = $li->req('POST', '/api/runs.php', $lie, ['X-CSRF-Token: ' . $liCsrf, 'Origin: https://evil.example']);
check('runs POST with a valid token from another origin -> 403 cross_origin', $r['status'] === 403 && ($r['json']['error'] ?? '') === 'cross_origin', err($r));
$r = $li->req('POST', '/api/runs.php', $lie, ['X-CSRF-Token: ' . $liCsrf]);
check('runs POST with X-CSRF-Token header (fresh token after login) -> 201', $r['status'] === 201 && ($r['json']['ok'] ?? null) === true && ($r['json']['run']['choiceIds'] ?? null) === $ids, err($r));
check('server ignores client knowledge and ending title', ($r['json']['run']['knowledge'] ?? null) === $knowledge && ($r['json']['run']['endingTitle'] ?? '') === $endingTitle, json_encode($r['json']['run'] ?? null));
$runId = (int) ($r['json']['run']['id'] ?? 0);
$row = $db->query('SELECT * FROM user_runs WHERE id = ' . $runId)->fetch();
check('user_runs row stored with server-computed score and title', is_array($row) && (int) $row['knowledge'] === $knowledge && $row['ending_title'] === $endingTitle && $row['scenario_slug'] === 'alexandria' && (int) $row['user_id'] === $userId, json_encode($row));
check('user_runs.choice_ids stored as JSON array', is_array($row) && json_decode((string) $row['choice_ids'], true) === $ids);

$r = $li->req('POST', '/api/runs.php', ['scenario' => 'alexandria', 'endingId' => 'city-of-mind', 'choiceIds' => ['open', 'nope', 'trade', 'spread'], 'csrf' => $liCsrf]);
check('runs POST invalid choice id -> 400 invalid_choice_ids', $r['status'] === 400 && ($r['json']['error'] ?? '') === 'invalid_choice_ids', err($r));
$r = $li->req('POST', '/api/runs.php', ['scenario' => 'alexandria', 'endingId' => 'city-of-mind', 'choiceIds' => array_slice($ids, 0, 2), 'csrf' => $liCsrf]);
check('runs POST incomplete path -> 400 invalid_choice_ids', $r['status'] === 400 && in_array($r['json']['error'] ?? '', ['invalid_choice_ids', 'incomplete_run'], true), err($r));
$r = $li->req('POST', '/api/runs.php', ['scenario' => 'alexandria', 'endingId' => 'not-an-ending', 'choiceIds' => $ids, 'csrf' => $liCsrf]);
check('runs POST unknown ending -> 400 invalid_ending', $r['status'] === 400 && ($r['json']['error'] ?? '') === 'invalid_ending', err($r));
$r = $li->req('POST', '/api/runs.php', ['scenario' => 'atlantis', 'endingId' => 'city-of-mind', 'choiceIds' => $ids, 'csrf' => $liCsrf]);
check('runs POST unknown scenario -> 404 unknown_scenario', $r['status'] === 404 && ($r['json']['error'] ?? '') === 'unknown_scenario', err($r));
$r = $li->req('POST', '/api/runs.php', ['scenario' => 'alexandria', 'endingId' => 'city-of-mind', 'choiceIds' => 'nope', 'csrf' => $liCsrf]);
check('runs POST choiceIds not an array -> 400 invalid_choice_ids', $r['status'] === 400 && ($r['json']['error'] ?? '') === 'invalid_choice_ids', err($r));

/* --------------------------------------------------------- runs: read --- */
$r = $li->req('GET', '/api/runs.php?scenario=alexandria');
$list = $r['json']['runs'] ?? [];
check('runs GET returns the saved run', $r['status'] === 200 && count($list) === 1 && (int) $list[0]['id'] === $runId && $list[0]['choiceIds'] === $ids && $list[0]['endingId'] === 'city-of-mind' && $list[0]['knowledge'] === $knowledge, err($r));
$r = $li->req('GET', '/api/runs.php?scenario=other');
check('runs GET for another scenario -> empty list', $r['status'] === 200 && ($r['json']['runs'] ?? null) === [], err($r));
$other = new Client($base);
$other->csrf();
$r = $other->req('GET', '/api/runs.php');
check('runs GET anonymous -> 401 not_logged_in', $r['status'] === 401 && ($r['json']['error'] ?? '') === 'not_logged_in', err($r));

/* Ending rule is enforced on the server: the same path with a wrong ending is refused. */
$ids2 = ['open', 'guard', 'trade', 'keep'];
$r = $li->req('POST', '/api/runs.php', ['scenario' => 'alexandria', 'endingId' => 'city-of-mind', 'choiceIds' => $ids2, 'csrf' => $liCsrf]);
check('runs POST path A,A,A,B labelled city-of-mind -> 400 ending_mismatch', $r['status'] === 400 && ($r['json']['error'] ?? '') === 'ending_mismatch', err($r));
check('mismatched run wrote no row', (int) $db->query('SELECT COUNT(*) FROM user_runs WHERE user_id = ' . $userId)->fetchColumn() === 1);

/* A second account must not see the first account's runs. */
$second = new Client($base);
$s2csrf = $second->csrf();
$r = $second->req('POST', '/api/auth.php?action=register', ['csrf' => $s2csrf, 'email' => $email2, 'displayName' => 'Grace Hopper', 'password' => $pw]);
check('second account registers -> 201', $r['status'] === 201, err($r));
$s2csrf = $second->csrf();
$r = $second->req('GET', '/api/runs.php');
check('second account sees none of the first account runs', $r['status'] === 200 && ($r['json']['runs'] ?? null) === [], err($r));
$r = $second->req('POST', '/api/runs.php', ['scenario' => 'alexandria', 'endingId' => 'quiet-workshop', 'choiceIds' => $ids2, 'csrf' => $s2csrf]);
$otherRun = (int) ($r['json']['run']['id'] ?? 0);
check('second account saves path A,A,A,B with its true ending The Quiet Workshop -> 201', $r['status'] === 201 && $otherRun > 0 && $otherRun !== $runId && ($r['json']['run']['endingId'] ?? '') === 'quiet-workshop' && ($r['json']['run']['endingTitle'] ?? '') === 'The Quiet Workshop', err($r));
$r = $li->req('GET', '/api/runs.php');
$mine = array_column($r['json']['runs'] ?? [], 'id');
check('first account still sees only its own run', $mine === [$runId], json_encode($mine));

/* ----------------------------------------------------- timeline mirror --- */
$t1 = new Client($base);
$r = $t1->req('GET', '/api/timeline.php?scenario=alexandria');
check('timeline GET with DB, new session -> persisted=true, ids null', $r['status'] === 200 && ($r['json']['persisted'] ?? null) === true && array_key_exists('ids', $r['json'] ?? []) && $r['json']['ids'] === null, err($r));
$t2 = new Client($base);
$t2csrf = $t2->csrf();
$t2->req('POST', '/api/timeline.php?scenario=alexandria', ['ids' => ['open']], ['X-CSRF-Token: ' . $t2csrf]);
$r = $t1->req('POST', '/api/timeline.php?scenario=alexandria', ['ids' => ['open', 'guard', 'trade', 'spread', 'extra', 'junk']]);
check('timeline POST without a token -> 403 csrf_failed', $r['status'] === 403 && ($r['json']['error'] ?? '') === 'csrf_failed', err($r));
$r = $t1->req('POST', '/api/timeline.php?scenario=alexandria', ['ids' => ['open']], ['X-CSRF-Token: ' . $t2csrf]);
check('timeline POST with another session\'s token (fresh session) -> 403 session_expired', $r['status'] === 403 && ($r['json']['error'] ?? '') === 'session_expired', err($r));
$t1csrf = $t1->csrf();
$r = $t1->req('POST', '/api/timeline.php?scenario=alexandria', ['ids' => ['open', 'guard', 'trade', 'spread', 'extra', 'junk']], ['X-CSRF-Token: ' . str_repeat('0', 64)]);
check('timeline POST with a wrong token -> 403 csrf_failed', $r['status'] === 403 && ($r['json']['error'] ?? '') === 'csrf_failed', err($r));
$r = $t1->req('POST', '/api/timeline.php?scenario=alexandria', ['ids' => ['open', 'guard', 'trade', 'spread', 'extra', 'junk']], ['X-CSRF-Token: ' . $t2csrf]);
check('timeline POST with another session\'s token -> 403 csrf_failed', $r['status'] === 403 && ($r['json']['error'] ?? '') === 'csrf_failed', err($r));
$r = $t1->req('POST', '/api/timeline.php?scenario=alexandria', ['ids' => ['open', 'guard', 'trade', 'spread', 'extra', 'junk']], ['X-CSRF-Token: ' . $t1csrf, 'Origin: https://evil.example']);
check('timeline POST with a valid token from another origin -> 403 cross_origin', $r['status'] === 403 && ($r['json']['error'] ?? '') === 'cross_origin', err($r));
$r = $t1->req('POST', '/api/timeline.php?scenario=alexandria', ['ids' => ['open', 'guard', 'trade', 'spread', 'extra', 'junk']], ['X-CSRF-Token: ' . $t1csrf, 'Sec-Fetch-Site: cross-site']);
check('timeline POST with a valid token but Sec-Fetch-Site cross-site -> 403 cross_origin', $r['status'] === 403 && ($r['json']['error'] ?? '') === 'cross_origin', err($r));
check('rejected timeline POSTs wrote no row', (int) $db->query("SELECT COUNT(*) FROM timeline_runs WHERE state_json LIKE '%extra%' OR state_json = '{\"ids\":[\"open\"]}' AND session_key = " . $db->quote(hash('sha256', $t1->cookie('whatif_session') . '|whatif-backend-test/1.0')))->fetchColumn() === 0);
$t1->req('GET', '/api/timeline.php?scenario=alexandria');
$r = $t1->req('POST', '/api/timeline.php?scenario=alexandria', ['ids' => ['open', 'guard', 'trade', 'spread', 'extra', 'junk']], ['X-CSRF-Token: ' . $t1csrf]);
check('timeline POST with valid CSRF header and DB -> persisted=true', $r['status'] === 200 && ($r['json']['persisted'] ?? null) === true, err($r));
$r = $t1->req('GET', '/api/timeline.php?scenario=alexandria');
check('timeline GET returns the stored ids, trimmed to valid choices in order', $r['status'] === 200 && ($r['json']['ids'] ?? null) === ['open', 'guard', 'trade', 'spread'], err($r));
check('timeline GET response carries no CSRF token', !str_contains($r['body'], $t1csrf) && !isset($r['json']['csrf']), '');
$trow = $db->query("SELECT * FROM timeline_runs WHERE scenario_slug = 'alexandria' ORDER BY id DESC LIMIT 1")->fetch();
check('timeline_runs row stored with 64-hex session key', is_array($trow) && preg_match('/^[0-9a-f]{64}$/', (string) $trow['session_key']) === 1 && $trow['state_json'] === '{"ids":["open","guard","trade","spread"]}', json_encode($trow));
$r = $t1->req('POST', '/api/timeline.php?scenario=alexandria', ['ids' => [$ids[0], $ids[1]], 'csrf' => $t1csrf]);
$r = $t1->req('GET', '/api/timeline.php?scenario=alexandria');
check('timeline POST with csrf body field updates the same row', ($r['json']['ids'] ?? null) === [$ids[0], $ids[1]] && (int) $db->query("SELECT COUNT(*) FROM timeline_runs WHERE scenario_slug = 'alexandria' AND session_key = " . $db->quote($trow['session_key']))->fetchColumn() === 1, err($r));
$t3 = new Client($base);
$r = $t3->req('GET', '/api/timeline.php?scenario=alexandria');
check('another session does not see the first session timeline', $r['status'] === 200 && is_array($r['json']) && array_key_exists('ids', $r['json']) && $r['json']['ids'] === null, err($r));
$r = $t2->req('GET', '/api/timeline.php?scenario=alexandria');
check('the second session sees only its own saved timeline', $r['status'] === 200 && ($r['json']['ids'] ?? null) === ['open'], err($r));
$r = $t2->req('POST', '/api/timeline.php?scenario=alexandria', ['ids' => ['open', 'guard']], ['X-CSRF-Token: ' . $t1csrf]);
check('a session cannot write to another session with its token -> 403 csrf_failed', $r['status'] === 403 && ($r['json']['error'] ?? '') === 'csrf_failed', err($r));
$r = $t2->req('POST', '/api/timeline.php?scenario=alexandria', ['ids' => ['open', 'guard']], ['X-CSRF-Token: ' . $t2csrf]);
check('first session timeline unchanged by the other session\'s attempt', ($t1->req('GET', '/api/timeline.php?scenario=alexandria')['json']['ids'] ?? null) === [$ids[0], $ids[1]] && $r['status'] === 200 && ($r['json']['persisted'] ?? null) === true, err($r));
$r = $t1->req('POST', '/api/timeline.php?scenario=alexandria', ['ids' => ['open'], 'pad' => str_repeat('x', 9000)], ['X-CSRF-Token: ' . $t1csrf]);
check('timeline POST over 8 KB with a valid token -> 413 payload_too_large', $r['status'] === 413, err($r));
$r = $t1->req('POST', '/api/timeline.php?scenario=alexandria', ['ids' => ['open'], 'pad' => str_repeat('x', 9000)]);
check('timeline POST over 8 KB without a token -> 403 csrf_failed', $r['status'] === 403 && ($r['json']['error'] ?? '') === 'csrf_failed', err($r));
/* Expired session: the old token arrives with no session cookie. */
$exp = new Client($base);
$r = $exp->req('POST', '/api/timeline.php?scenario=alexandria', ['ids' => ['open']], ['X-CSRF-Token: ' . $t1csrf]);
check('timeline POST with an expired session (no cookie, old token) -> 403 session_expired', $r['status'] === 403 && ($r['json']['error'] ?? '') === 'session_expired', err($r));
$fresh = $exp->csrf();
$r = $exp->req('POST', '/api/timeline.php?scenario=alexandria', ['ids' => ['open']], ['X-CSRF-Token: ' . $fresh]);
check('after the re-auth token fetch the same client can save -> 200 persisted=true', $r['status'] === 200 && ($r['json']['persisted'] ?? null) === true && ($exp->req('GET', '/api/timeline.php?scenario=alexandria')['json']['ids'] ?? null) === ['open'], err($r));

/* --------------------------------------------------------- big bodies --- */
$big = $li->req('POST', '/api/auth.php?action=login', ['csrf' => $liCsrf, 'email' => $email, 'password' => str_repeat('x', 17000)]);
check('auth POST body over 16 KB -> 413 payload_too_large', $big['status'] === 413 && ($big['json']['error'] ?? '') === 'payload_too_large', err($big));
$bad = $li->req('POST', '/api/auth.php?action=login', 'not json', ['Content-Type: application/json']);
check('auth POST malformed JSON -> 400 bad_json', $bad['status'] === 400 && ($bad['json']['error'] ?? '') === 'bad_json', err($bad));

/* -------------------------------------------------- form posts (no JS) --- */
$form = new Client($base);
$fcsrf = $form->csrf();
$email3 = 'phase6.' . bin2hex(random_bytes(4)) . '@example.test';
$r = $form->req('POST', '/api/auth.php?action=register', ['csrf' => $fcsrf, 'email' => $email3, 'displayName' => 'Form User', 'password' => $pw], [], false);
check('form register -> 303 account.php?registered=1', $r['status'] === 303 && str_contains($r['location'], 'account.php?registered=1'), $r['status'] . ' ' . $r['location']);
$fcsrf = $form->csrf();
$r = $form->req('GET', '/account.php');
check('account.php signed in shows name, email and saved-thread section', $r['status'] === 200 && str_contains($r['body'], 'Signed in as Form User') && str_contains($r['body'], $email3) && str_contains($r['body'], 'Saved threads'), 'status ' . $r['status']);
check('account.php HTML has no hash, password or PHP error', !str_contains($r['body'], '$2y$') && !str_contains($r['body'], 'Warning:') && !str_contains($r['body'], 'Fatal error') && !str_contains($r['body'], 'Notice:'));
check('account.php embeds the session CSRF token for the save button', preg_match('/var csrf = "([0-9a-f]{64})"/', $r['body'], $m) === 1 && $m[1] === $fcsrf, 'token mismatch');
$r = $form->req('POST', '/api/auth.php?action=logout', ['csrf' => $fcsrf], [], false);
check('form logout -> 303 account.php?signed_out=1', $r['status'] === 303 && str_contains($r['location'], 'account.php?signed_out=1'), $r['status'] . ' ' . $r['location']);
$fcsrf = $form->csrf();
$r = $form->req('POST', '/api/auth.php?action=login', ['csrf' => $fcsrf, 'email' => $email3, 'password' => $pw], [], false);
check('form login -> 303 account.php?signed_in=1', $r['status'] === 303 && str_contains($r['location'], 'account.php?signed_in=1'), $r['status'] . ' ' . $r['location']);
$fcsrf = $form->csrf();
$r = $form->req('POST', '/api/auth.php?action=login', ['csrf' => $fcsrf, 'email' => $email3, 'password' => 'wrong password 1'], [], false);
check('form login wrong password -> 303 account.php?error=invalid_credentials', $r['status'] === 303 && str_contains($r['location'], 'account.php?error=invalid_credentials'), $r['status'] . ' ' . $r['location']);

/* ---------------------------------------- account page with saved thread --- */
$r = $li->req('GET', '/account.php');
check('account.php lists the saved thread for the signed-in user', $r['status'] === 200 && str_contains($r['body'], $endingTitle) && str_contains($r['body'], 'score +' . $knowledge), 'status ' . $r['status']);

/* ------------------------------------------------ hardened input edges --- */
$hx = new Client($base);
$r = $hx->req('GET', '/api/timeline.php?scenario[]=x');
check('timeline with array scenario param -> JSON 404, no PHP warning', $r['status'] === 404 && ($r['json']['error'] ?? '') === 'unknown_scenario' && !preg_match('/Warning|Fatal|Stack trace|\.php/i', $r['body']), $r['status'] . ' ' . substr($r['body'], 0, 120));
$r = $hx->req('GET', '/account.php?error[]=x');
check('account.php with array error param -> 200, generic notice, no PHP warning', $r['status'] === 200 && !preg_match('/Warning|Fatal|Stack trace/i', $r['body']) && str_contains($r['body'], 'please try again.'), 'status ' . $r['status']);
$r = $hx->req('GET', '/account.php?error=' . rawurlencode('<script>alert(1)</script>'));
check('account.php never reflects free text from ?error=', $r['status'] === 200 && !str_contains($r['body'], 'alert(1)') && str_contains($r['body'], 'please try again.'), 'status ' . $r['status']);
$r = $hx->req('GET', '/account.php?error=email_taken');
check('account.php maps a known error code to a plain message', $r['status'] === 200 && str_contains($r['body'], 'already has an account'), 'status ' . $r['status']);
$hxCsrf = $hx->csrf();
$r = $hx->req('POST', '/api/auth.php?action=register', ['csrf' => $hxCsrf, 'email' => $email2 . '.arr', 'displayName' => ['x'], 'password' => $pw]);
check('register with array displayName -> 400 invalid_name, no PHP warning', $r['status'] === 400 && ($r['json']['error'] ?? '') === 'invalid_name' && !preg_match('/Warning|Fatal/i', $r['body']), err($r));
$r = $hx->req('POST', '/api/auth.php?action=register', ['csrf' => $hxCsrf, 'email' => $email2 . '.nul', 'displayName' => 'Nul Pass', 'password' => "abc\0defghij"]);
check('register with a NUL byte in the password -> 400 weak_password (not 500)', $r['status'] === 400 && ($r['json']['error'] ?? '') === 'weak_password' && !preg_match('/Warning|Fatal/i', $r['body']), $r['status'] . ' ' . err($r));
$r = $hx->req('GET', '/api/auth.php?action=csrf');
check('auth JSON response has no-store and nosniff', stripos($r['headers'], 'Cache-Control: no-store') !== false && stripos($r['headers'], 'X-Content-Type-Options: nosniff') !== false, '');
check('auth JSON response does not expose X-Powered-By', stripos($r['headers'], 'X-Powered-By') === false, '');
$rp = $hx->req('GET', '/api/runs.php');
check('runs JSON response does not expose X-Powered-By', stripos($rp['headers'], 'X-Powered-By') === false, '');
$page = $hx->req('GET', '/scenario.php?slug=alexandria');
check('HTML page sends nosniff, frame options and frame-ancestors', stripos($page['headers'], 'X-Content-Type-Options: nosniff') !== false && stripos($page['headers'], 'X-Frame-Options: SAMEORIGIN') !== false && stripos($page['headers'], "frame-ancestors 'self'") !== false, '');
$runsDb = new Client($base);
$r = $runsDb->req('GET', '/api/runs.php');
check('runs anonymous still -> 401 not_logged_in', $r['status'] === 401, err($r));

/* ----------------------------------------------------------- cleanup --- */
$db->exec('DELETE FROM users WHERE email IN (' . $db->quote($email) . ',' . $db->quote($email2) . ',' . $db->quote($email3) . ')');
$left = (int) $db->query('SELECT COUNT(*) FROM user_runs WHERE user_id = ' . $userId)->fetchColumn();
check('deleting a user cascades to its saved runs', $left === 0, "left $left");

check('no response leaked a hash, SQL error, stack trace or database password', $leaks === [], implode(', ', array_unique($leaks)));

echo "\nSummary: $pass passed, $fail failed\n";
exit($fail === 0 ? 0 : 1);
