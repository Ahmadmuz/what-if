<?php
/**
 * WHAT IF? — Phase 8 integration checks: accounts, email screening, play time,
 * leaderboard, admin, CSV export.
 *
 * No database (expects 503/401/403 and the plain "needs the full site" pages):
 *   WHATIF_TEST_BASE=http://127.0.0.1:8105 php tools/test-phase8.php
 *
 * With database (real accounts, tokens, heartbeats, leaderboard, admin):
 *   WHATIF_TEST_BASE=http://127.0.0.1:8109 \
 *   WHATIF_TEST_DB_DSN='mysql:host=127.0.0.1;port=3307;dbname=whatif_test;charset=utf8mb4' \
 *   WHATIF_TEST_DB_USER=whatif_user WHATIF_TEST_DB_PASS=secret \
 *   WHATIF_TEST_MAIL_LOG=/tmp/whatif-mail.log \
 *   php tools/test-phase8.php
 *
 * The script starts nothing. It creates throw-away players (phase8.*@example.test)
 * and removes them and its admin-log rows at the end. Start the PHP server with
 * WHATIF_MAIL_LOG set to a writable file so the verification and reset links
 * can be read here; mail sending stays off.
 */
declare(strict_types=1);

$base = rtrim(getenv('WHATIF_TEST_BASE') ?: 'http://127.0.0.1:8109', '/');
$dsn  = (string) getenv('WHATIF_TEST_DB_DSN');
$dbu  = (string) getenv('WHATIF_TEST_DB_USER');
$dbp  = (string) getenv('WHATIF_TEST_DB_PASS');
$mailLog = (string) (getenv('WHATIF_TEST_MAIL_LOG') ?: '/tmp/whatif-mail.log');
$db = null;
if ($dsn !== '') {
    $db = new PDO($dsn, $dbu, $dbp, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
}

$pass = 0;
$fail = 0;
$leaks = [];

function check(string $name, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    if ($ok) { $pass++; echo "PASS  $name\n"; return; }
    $fail++;
    echo "FAIL  $name" . ($detail !== '' ? "  [$detail]" : '') . "\n";
}
function err(array $r): string
{
    return (string) ($r['json']['error'] ?? ('status ' . $r['status'] . ' ' . substr($r['body'], 0, 140)));
}

final class Client
{
    public string $jar;
    public array $lastHeaders = [];
    public function __construct(public string $base) { $this->jar = tempnam(sys_get_temp_dir(), 'whatif-p8jar-'); }
    public function req(string $method, string $path, $body = null, array $headers = [], bool $json = true): array
    {
        $ch = curl_init($this->base . $path);
        $h = $headers;
        $opts = [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEJAR => $this->jar,
            CURLOPT_COOKIEFILE => $this->jar, CURLOPT_TIMEOUT => 15, CURLOPT_CUSTOMREQUEST => $method,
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
        $h[] = 'User-Agent: whatif-phase8-test/1.0';
        $opts[CURLOPT_HTTPHEADER] = $h;
        curl_setopt_array($ch, $opts);
        $raw = (string) curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $hsize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);
        $head = substr($raw, 0, $hsize);
        $text = substr($raw, $hsize);
        $loc = '';
        if (preg_match('/^Location:\s*(.+)$/mi', $head, $m)) { $loc = trim($m[1]); }
        $decoded = json_decode($text, true);
        $this->lastHeaders = ['raw' => $head, 'location' => $loc];
        $this->scan($text);
        return ['status' => $status, 'json' => is_array($decoded) ? $decoded : null, 'body' => $text, 'location' => $loc, 'headers' => $head];
    }
    public function csrf(): string
    {
        $r = $this->req('GET', '/api/auth.php?action=csrf');
        return (string) ($r['json']['csrf'] ?? '');
    }
    public function register(string $email, string $username, string $name, string $pw): array
    {
        $c = $this->csrf();
        return $this->req('POST', '/api/auth.php?action=register', ['csrf' => $c, 'email' => $email, 'username' => $username, 'displayName' => $name, 'password' => $pw], ['X-CSRF-Token: ' . $c]);
    }
    public function login(string $email, string $pw): array
    {
        $c = $this->csrf();
        return $this->req('POST', '/api/auth.php?action=login', ['csrf' => $c, 'email' => $email, 'password' => $pw], ['X-CSRF-Token: ' . $c]);
    }
    public function post(string $path, array $body, bool $withToken = true): array
    {
        $c = $this->csrf();
        if ($withToken) { $body['csrf'] = $c; }
        return $this->req('POST', $path, $body, $withToken ? ['X-CSRF-Token: ' . $c] : []);
    }
    private function scan(string $text): void
    {
        global $leaks, $dbp;
        foreach (['$2y$', '$argon2', 'PDOException', 'SQLSTATE', 'Stack trace', 'mysql:host'] as $needle) {
            if (str_contains($text, $needle)) { $leaks[] = $needle; }
        }
        if ($dbp !== '' && str_contains($text, $dbp)) { $leaks[] = 'db password'; }
    }
}

function mailText(string $path): string { return is_file($path) ? (string) file_get_contents($path) : ''; }
function lastLink(string $path, string $kind): string
{
    $txt = mailText($path);
    if (preg_match_all('#account\.php\?' . $kind . '=([0-9a-f]{64})#', $txt, $m) && !empty($m[1])) {
        return (string) end($m[1]);
    }
    return '';
}

$stamp = bin2hex(random_bytes(3));
$pw    = 'Whatif test pass 2026!';

try {
    /* ======================= No database mode ======================= */
    if ($db === null) {
        $anon = new Client($base);
        $r = $anon->req('GET', '/accounts-check-not-a-page');
        check('no-DB: server is listening', $r['status'] !== 0, (string) $r['status']);
        $c = $anon->csrf();
        $r = $anon->req('POST', '/api/auth.php?action=register', ['csrf' => $c, 'email' => 'phase8.nodb@example.test', 'username' => 'p8_nodb', 'displayName' => 'No DB', 'password' => $pw]);
        check('no-DB: valid sign-up with username -> 503 db_not_configured', $r['status'] === 503 && ($r['json']['error'] ?? '') === 'db_not_configured', err($r));
        $r = $anon->req('POST', '/api/auth.php?action=register', ['csrf' => $c, 'email' => 'phase8.nodb@mailinator.com', 'username' => 'p8_nodb', 'displayName' => 'No DB', 'password' => $pw]);
        check('no-DB: blocked temporary domain -> 400 blocked_domain before DB check', $r['status'] === 400 && ($r['json']['error'] ?? '') === 'blocked_domain', err($r));
        $r = $anon->req('POST', '/api/auth.php?action=register', ['csrf' => $c, 'email' => 'phase8.nodb@example.test', 'username' => 'admin', 'displayName' => 'No DB', 'password' => $pw]);
        check('no-DB: reserved username -> 400 reserved_username', $r['status'] === 400 && ($r['json']['error'] ?? '') === 'reserved_username', err($r));
        $r = $anon->req('POST', '/api/auth.php?action=register', ['csrf' => $c, 'email' => 'phase8.nodb@example.test', 'username' => 'p8_nodb', 'displayName' => 'No DB', 'password' => 'password123']);
        check('no-DB: common password -> 400 weak_password', $r['status'] === 400 && ($r['json']['error'] ?? '') === 'weak_password', err($r));
        $r = $anon->req('POST', '/api/play.php', ['runKey' => 'r-nodb-00000001', 'deltaSeconds' => 30]);
        check('no-DB: play heartbeat without CSRF -> 403', $r['status'] === 403 && ($r['json']['error'] ?? '') === 'csrf_failed', err($r));
        $r = $anon->post('/api/play.php', ['runKey' => 'r-nodb-00000001', 'deltaSeconds' => 30]);
        check('no-DB: play heartbeat with CSRF but signed out -> 401', $r['status'] === 401 && ($r['json']['error'] ?? '') === 'not_logged_in', err($r));
        $r = $anon->post('/api/account.php', ['action' => 'leaderboard_optout', 'listed' => false]);
        check('no-DB: leaderboard opt-out signed out -> 401', $r['status'] === 401 && ($r['json']['error'] ?? '') === 'not_logged_in', err($r));
        $r = $anon->req('GET', '/api/auth.php?action=google_start');
        check('no-DB: Google off -> redirects to account.php?error=google_off', in_array($r['status'], [302, 303], true) && str_contains($r['location'], 'account.php?error=google_off'), $r['status'] . ' ' . $r['location']);
        $r = $anon->req('GET', '/account.php');
        check('no-DB: account.php shows the database notice and no warnings', $r['status'] === 200 && str_contains($r['body'], 'The database is not configured') && !preg_match('/Warning|Fatal|Notice:/i', $r['body']), (string) $r['status']);
        $r = $anon->req('GET', '/leaderboard.php');
        check('no-DB: leaderboard.php shows a plain needs-the-full-site line', $r['status'] === 200 && str_contains($r['body'], 'needs the full site'), (string) $r['status']);
        $r = $anon->req('GET', '/admin/');
        check('no-DB: admin refuses with 503 (database not configured), never 200', $r['status'] === 503 && !str_contains($r['body'], 'Dashboard'), (string) $r['status']);
        $r = $anon->req('GET', '/admin/export.php');
        check('no-DB: CSV export refuses with 503', $r['status'] === 503, (string) $r['status']);
        $r = $anon->req('GET', '/api/auth.php?action=csrf');
        check('no-DB: csrf reports db=false and google=false', ($r['json']['db'] ?? null) === false && ($r['json']['google'] ?? null) === false, json_encode($r['json']));
        echo "\nNo-database checks: $pass passed, $fail failed\n";
        exit($fail === 0 ? 0 : 1);
    }

    /* ======================= Database mode ======================= */
    $maxScenes = 0;
    try {
        $data = require __DIR__ . '/../data/scenarios.php';
        $reg  = require __DIR__ . '/../data/image-register.php';
        $maxScenes = 400; /* clamped by the server against the real pack; checked below by value */
    } catch (Throwable $e) { /* ignore */ }

    /* ---------- Sign-up, email screening, usernames, passwords ---------- */
    $a = new Client($base);
    $emailA = "phase8.a.$stamp@example.test";
    $r = $a->register($emailA, "p8_$stamp", 'Reader A', $pw);
    check('sign-up with username -> 201 and public user', $r['status'] === 201 && ($r['json']['ok'] ?? false) === true && ($r['json']['user']['username'] ?? '') === "p8_$stamp" && ($r['json']['user']['email'] ?? '') === $emailA, err($r));
    check('sign-up response has no password or hash', !isset($r['json']['user']['password']) && !isset($r['json']['user']['password_hash']) && !str_contains($r['body'], '$2y$'), $r['body']);
    $rowA = $db->query('SELECT * FROM users WHERE email = ' . $db->quote($emailA))->fetch();
    check('user row has username, hash, email_key, unverified, active, role user', is_array($rowA) && $rowA['username'] === "p8_$stamp" && password_verify($pw, (string) $rowA['password_hash']) && $rowA['email_key'] === $emailA && (int) $rowA['email_verified'] === 0 && $rowA['status'] === 'active' && $rowA['role'] === 'user');
    $verifyToken = lastLink($mailLog, 'verify');
    check('verification link for the new account is written to the mail log (mail off)', $verifyToken !== '', $mailLog);
    check('verification token is stored hashed, not raw', $verifyToken !== '' && (int) $db->query('SELECT COUNT(*) FROM email_tokens WHERE token_hash = ' . $db->quote(hash('sha256', $verifyToken)) . ' AND purpose = \'verify\'')->fetchColumn() === 1);

    $r = $a->req('GET', '/api/auth.php?action=me', null, [], false);
    check('me shows the signed-in account with emailVerified false', ($r['json']['user']['username'] ?? '') === "p8_$stamp" && ($r['json']['user']['emailVerified'] ?? null) === false, err($r));

    /* blocked temporary and throwaway domains, subdomains, role and random locals */
    $domains = ['mailinator.com', 'sub.mailinator.com', '10minutemail.com', 'guerrillamail.com', 'temp-mail.org', 'yopmail.com', 'trashmail.com', 'maildrop.cc'];
    foreach ($domains as $dom) {
        $r = $a->register("phase8.$stamp@$dom", "p8x_$stamp", 'Temp User', $pw);
        check("blocked domain $dom -> 400 blocked_domain", $r['status'] === 400 && ($r['json']['error'] ?? '') === 'blocked_domain', err($r));
    }
    $r = $a->register("info@example.test", "p8y_$stamp", 'Role User', $pw);
    check('role address info@ -> 400 role_address', $r['status'] === 400 && ($r['json']['error'] ?? '') === 'role_address', err($r));
    $r = $a->register('bcdfghjklmnpqrst@example.test', "p8z_$stamp", 'Random User', $pw);
    check('obviously random long local part -> 400 random_address', $r['status'] === 400 && ($r['json']['error'] ?? '') === 'random_address', err($r));

    /* plus alias cannot become a second account */
    $r = (new Client($base))->register('phase8.a.' . $stamp . '+promo@example.test', "p8alias_$stamp", 'Alias User', $pw);
    check('plus-alias of an existing address -> 409 email_taken', $r['status'] === 409 && ($r['json']['error'] ?? '') === 'email_taken', err($r));
    check('plus-alias wrote no second row', (int) $db->query('SELECT COUNT(*) FROM users WHERE email_key = ' . $db->quote($emailA))->fetchColumn() === 1);

    /* username rules and duplicates */
    $badList = [
        ['p8', 'too short'], ['bad name!', 'bad characters'], ['user@example.com', 'an email address'],
        ['http://x.yz', 'a URL'], ['admin', 'reserved admin'], ['whatif', 'reserved whatif'], ['buffy', 'reserved buffy'],
        ['fuckyou', 'offensive'], ['x'.str_repeat('a', 21), 'over 20 characters'],
    ];
    foreach ($badList as $bi => [$bad, $why]) {
        $r = (new Client($base))->register("p8u$bi.$stamp@example.test", $bad, 'Bad Name', $pw);
        check("username $why -> 400 invalid/reserved/offensive", $r['status'] === 400 && in_array($r['json']['error'] ?? '', ['invalid_username', 'reserved_username', 'offensive_username'], true), err($r));
    }
    $r = (new Client($base))->register("phase8.u2.$stamp@example.test", strtoupper("p8_$stamp"), 'Copy User', $pw);
    check('duplicate username (different case) -> 409 username_taken', $r['status'] === 409 && ($r['json']['error'] ?? '') === 'username_taken', err($r));
    $r = (new Client($base))->register("phase8.u3.$stamp@example.test", "p8ok_$stamp", 'Common Pass', 'password123');
    check('common password -> 400 weak_password', $r['status'] === 400 && ($r['json']['error'] ?? '') === 'weak_password', err($r));
    $r = (new Client($base))->register("phase8.u4.$stamp@example.test", "p8ok_$stamp", 'Short Pass', 'short');
    check('short password -> 400 weak_password', $r['status'] === 400 && ($r['json']['error'] ?? '') === 'weak_password', err($r));

    /* email verification: single use */
    $v = new Client($base);
    $r = $v->req('GET', '/account.php?verify=' . $verifyToken);
    check('verify link -> redirect to account.php?verified=1', in_array($r['status'], [302, 303], true) && str_contains($r['location'], 'account.php?verified=1'), $r['status'] . ' ' . $r['location']);
    check('email_verified is now 1 in the database', (int) $db->query('SELECT email_verified FROM users WHERE id = ' . (int) $rowA['id'])->fetchColumn() === 1);
    $r = (new Client($base))->req('GET', '/account.php?verify=' . $verifyToken);
    check('verify link is single use -> second visit error=invalid_token', in_array($r['status'], [302, 303], true) && str_contains($r['location'], 'error=invalid_token'), $r['location']);
    $r = $a->post('/api/auth.php?action=resend_verify', []);
    check('resend verification on a confirmed email -> 400 already_verified', $r['status'] === 400 && ($r['json']['error'] ?? '') === 'already_verified', err($r));

    /* ---------- Login rate limit ---------- */
    $th = new Client($base);
    $codes = [];
    for ($i = 0; $i < 6; $i++) {
        $r = $th->login($emailA, 'wrong password ' . $i);
        $codes[] = $r['status'] . ':' . ($r['json']['error'] ?? '');
    }
    check('login rate limit: 5 failures then 429 too_many_attempts', $codes[4] === '401:invalid_credentials' && $codes[5] === '429:too_many_attempts', implode(' ', $codes));
    $r = $th->login($emailA, $pw);
    check('login rate limit blocks the correct password in that session too', $r['status'] === 429 && ($r['json']['error'] ?? '') === 'too_many_attempts', err($r));

    /* ---------- Password reset: single use ---------- */
    $resetEmail = "phase8.reset.$stamp@example.test";
    $resetUser  = "p8rst_$stamp";
    $ru = new Client($base);
    $r = $ru->register($resetEmail, $resetUser, 'Reset User', $pw);
    check('reset test account created', $r['status'] === 201, err($r));
    $before = mailText($mailLog);
    $r = (new Client($base))->post('/api/auth.php?action=forgot', ['email' => $resetEmail]);
    check('forgot password -> 200 generic answer', $r['status'] === 200 && ($r['json']['ok'] ?? false) === true && str_contains((string) ($r['json']['message'] ?? ''), 'If that email'), err($r));
    $resetToken = lastLink($mailLog, 'reset');
    check('reset link is written to the mail log', $resetToken !== '' && $resetToken !== lastLink($mailLog, 'verify'), $mailLog);
    $after = mailText($mailLog);
    $unknown = (new Client($base))->post('/api/auth.php?action=forgot', ['email' => "phase8.nobody.$stamp@example.test"]);
    check('forgot for an unknown email -> same 200 answer and no new link', $unknown['status'] === 200 && ($unknown['json']['ok'] ?? false) === true && mailText($mailLog) === $after, err($unknown));
    $r = (new Client($base))->post('/api/auth.php?action=reset', ['token' => $resetToken, 'password' => 'short']);
    check('reset with a weak password -> 400 weak_password and token stays usable', $r['status'] === 400 && ($r['json']['error'] ?? '') === 'weak_password', err($r));
    $newPw = 'A brand new pass phrase 2026';
    $r = (new Client($base))->post('/api/auth.php?action=reset', ['token' => $resetToken, 'password' => $newPw]);
    check('reset with a valid token and new password -> 200', $r['status'] === 200 && ($r['json']['ok'] ?? false) === true, err($r));
    $r = (new Client($base))->post('/api/auth.php?action=reset', ['token' => $resetToken, 'password' => 'Another new pass phrase 2026']);
    check('reset token is single use -> second use 400 invalid_token', $r['status'] === 400 && ($r['json']['error'] ?? '') === 'invalid_token', err($r));
    $r = (new Client($base))->login($resetEmail, $pw);
    check('old password no longer works -> 401', $r['status'] === 401 && ($r['json']['error'] ?? '') === 'invalid_credentials', err($r));
    $r = (new Client($base))->login($resetEmail, $newPw);
    check('new password works -> 200', $r['status'] === 200 && ($r['json']['user']['email'] ?? '') === $resetEmail, err($r));

    /* ---------- Play time tracking ---------- */
    $pl = new Client($base);
    $playEmail = "phase8.play.$stamp@example.test";
    $playUser  = "p8play_$stamp";
    $r = $pl->register($playEmail, $playUser, 'Play Tester', $pw);
    check('play test account created', $r['status'] === 201, err($r));
    $playId = (int) $db->query('SELECT id FROM users WHERE email = ' . $db->quote($playEmail))->fetchColumn();
    $r = (new Client($base))->req('POST', '/api/play.php', ['runKey' => "r-$stamp-0001", 'deltaSeconds' => 30]);
    check('play heartbeat anonymous -> 403 CSRF first, 401 with a token', (function () use ($base, $stamp) {
        $c = new Client($base);
        $x = $c->req('POST', '/api/play.php', ['runKey' => "r-$stamp-0001", 'deltaSeconds' => 30]);
        $y = $c->post('/api/play.php', ['runKey' => "r-$stamp-0001", 'deltaSeconds' => 30]);
        return $x['status'] === 403 && $y['status'] === 401 && ($y['json']['error'] ?? '') === 'not_logged_in';
    })());
    $run1 = "r-$stamp-run1";
    $r = $pl->post('/api/play.php', ['runKey' => $run1, 'deltaSeconds' => 60, 'eraId' => 'era-2', 'scenesSeen' => 3, 'leadsAnswered' => 1, 'endingsReached' => 1, 'runTime' => 60, 'erasFinished' => ['era-1'], 'endingIds' => ['finale-good']]);
    check('first heartbeat credits at most 45 s even when the client sends 60', $r['status'] === 200 && ($r['json']['credited'] ?? -1) === 45 && ($r['json']['totalSeconds'] ?? -1) === 45, err($r) . ' ' . $r['body']);
    $r = $pl->post('/api/play.php', ['runKey' => $run1, 'deltaSeconds' => 30, 'eraId' => 'era-2', 'scenesSeen' => 3, 'leadsAnswered' => 1, 'endingsReached' => 1, 'runTime' => 90, 'erasFinished' => ['era-1'], 'endingIds' => ['finale-good']]);
    check('a repeat heartbeat in the same instant credits 0 (cannot be inflated by a loop)', ($r['json']['credited'] ?? -1) === 0 && ($r['json']['totalSeconds'] ?? -1) === 45, $r['body']);
    $db->prepare('UPDATE play_sessions SET last_heartbeat_at = DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 SECOND) WHERE user_id = ? AND run_key = ?')->execute([$playId, $run1]);
    $r = $pl->post('/api/play.php', ['runKey' => $run1, 'deltaSeconds' => 30, 'eraId' => 'era-2', 'scenesSeen' => 9999, 'leadsAnswered' => 999, 'endingsReached' => 1, 'runTime' => 120, 'erasFinished' => ['era-1', 'era-2', 'bogus-era'], 'endingIds' => ['finale-good', 'finale-bad', 'not-an-ending']]);
    check('heartbeat after 30 real seconds credits 30 and clamps progress', $r['status'] === 200 && ($r['json']['credited'] ?? -1) === 30 && ($r['json']['totalSeconds'] ?? -1) === 75, $r['body']);
    $sess = $db->query('SELECT * FROM play_sessions WHERE user_id = ' . $playId . ' AND run_key = ' . $db->quote($run1))->fetch();
    check('play session stores era, scenes (clamped), leads (clamped) and seconds', is_array($sess) && $sess['era_id'] === 'era-2' && (int) $sess['seconds'] === 75 && (int) $sess['scenes_seen'] > 0 && (int) $sess['scenes_seen'] <= 400 && (int) $sess['leads_answered'] <= 60, json_encode($sess));
    check('play time by era stored for era-2', (int) $db->query('SELECT seconds FROM play_era_time WHERE user_id = ' . $playId . ' AND era_id = \'era-2\'')->fetchColumn() === 75);
    check('unknown ending ids were ignored and known ones stored with type and title', (function () use ($db, $playId) {
        $rows = $db->query('SELECT ending_id, ending_type, ending_title FROM endings_reached WHERE user_id = ' . $playId . ' ORDER BY ending_id')->fetchAll();
        return count($rows) === 2 && $rows[0]['ending_id'] === 'finale-bad' && $rows[0]['ending_type'] === 'bad'
            && $rows[1]['ending_id'] === 'finale-good' && $rows[1]['ending_type'] === 'good' && $rows[1]['ending_title'] === 'The Open Thread';
    })());
    check('unknown era ignored and known eras finished stored', (function () use ($db, $playId) {
        return (int) $db->query('SELECT COUNT(*) FROM user_eras WHERE user_id = ' . $playId)->fetchColumn() === 2
            && (int) $db->query('SELECT COUNT(*) FROM user_eras WHERE user_id = ' . $playId . ' AND era_id = \'bogus-era\'')->fetchColumn() === 0;
    })());
    $rowP = $db->query('SELECT total_seconds, runs_count, endings_count, eras_finished, leads_answered, last_seen FROM users WHERE id = ' . $playId)->fetch();
    check('user totals stored: seconds, runs, endings, eras, leads, last_seen', (int) $rowP['total_seconds'] === 75 && (int) $rowP['runs_count'] === 1 && (int) $rowP['endings_count'] === 2 && (int) $rowP['eras_finished'] === 2 && (int) $rowP['leads_answered'] > 0 && $rowP['last_seen'] !== null, json_encode($rowP));
    check('last-24-hours bucket has the time', (int) $db->query('SELECT COALESCE(SUM(seconds),0) FROM play_time_hourly WHERE user_id = ' . $playId)->fetchColumn() === 75);
    /* same ending in a new run increments times_reached; same run does not */
    $db->prepare('UPDATE play_sessions SET last_heartbeat_at = DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 SECOND) WHERE user_id = ? AND run_key = ?')->execute([$playId, $run1]);
    $pl->post('/api/play.php', ['runKey' => $run1, 'deltaSeconds' => 30, 'eraId' => 'era-2', 'endingIds' => ['finale-good']]);
    check('same ending in the same run does not increment times_reached', (int) $db->query('SELECT times_reached FROM endings_reached WHERE user_id = ' . $playId . ' AND ending_id = \'finale-good\'')->fetchColumn() === 1);
    $run2 = "r-$stamp-run2";
    $pl->post('/api/play.php', ['runKey' => $run2, 'deltaSeconds' => 20, 'eraId' => 'era-3', 'endingIds' => ['finale-good']]);
    check('second run counts as a new run and increments times_reached once', (int) $db->query('SELECT runs_count FROM users WHERE id = ' . $playId)->fetchColumn() === 2 && (int) $db->query('SELECT times_reached FROM endings_reached WHERE user_id = ' . $playId . ' AND ending_id = \'finale-good\'')->fetchColumn() === 2);
    $r = $pl->post('/api/play.php', ['runKey' => 'bad key!', 'deltaSeconds' => 10]);
    check('bad run key -> 400 invalid_run', $r['status'] === 400 && ($r['json']['error'] ?? '') === 'invalid_run', err($r));
    check('play heartbeat response contains no email', !str_contains($r['body'], '@'));
    $r = $pl->post('/api/play.php', ['runKey' => "r-$stamp-longgap", 'deltaSeconds' => 120, 'eraId' => 'era-1']);
    check('big first delta 120 is capped at 45', ($r['json']['credited'] ?? -1) === 45, $r['body']);

    /* ---------- Leaderboard order, search, opt-out, no emails ---------- */
    $mk = function (string $label, string $u, array $vals) use ($base, $db, $pw, $stamp): array {
        $email = "reader.$label.$stamp@example.test";
        $c = new Client($base);
        $r = $c->register($email, $u, 'Player Board', $pw);
        check("leaderboard player $u created", $r['status'] === 201, err($r));
        $id = (int) $db->query('SELECT id FROM users WHERE username = ' . $db->quote($u))->fetchColumn();
        $db->prepare('UPDATE users SET endings_count = ?, eras_finished = ?, leads_answered = ?, total_seconds = ?, status = \'active\', leaderboard_opt_out = 0 WHERE id = ?')
            ->execute([$vals[0], $vals[1], $vals[2], $vals[3], $id]);
        return ['id' => $id, 'email' => $email, 'client' => $c];
    };
    $ua = "p8lb_a_$stamp"; $ub = "p8lb_b_$stamp"; $uc = "p8lb_c_$stamp";
    $A = $mk('a', $ua, [9, 6, 5, 100]);
    $B = $mk('b', $ub, [9, 6, 5, 200]);
    $C = $mk('c', $uc, [9, 6, 9, 50]);
    $lb = (new Client($base))->req('GET', '/leaderboard.php', null, [], false);
    $posC = strpos($lb['body'], $uc); $posB = strpos($lb['body'], $ub); $posA = strpos($lb['body'], $ua);
    check('leaderboard order: more leads, then more time, then username', $posC !== false && $posB !== false && $posA !== false && $posC < $posB && $posB < $posA, "$posC $posB $posA");
    check('leaderboard is public (200, signed out) and lists no email', $lb['status'] === 200 && !str_contains($lb['body'], '@example.test') && !str_contains($lb['body'], $A['email']));
    $srch = (new Client($base))->req('GET', '/leaderboard.php?q=' . rawurlencode($ub), null, [], false);
    check('leaderboard search by username shows that player only', str_contains($srch['body'], $ub) && !str_contains($srch['body'], $ua) && !str_contains($srch['body'], $uc));
    $signedA = (new Client($base));
    $signedA->login($A['email'], $pw);
    $mine = $signedA->req('GET', '/leaderboard.php', null, [], false);
    check('leaderboard highlights the signed-in player row', str_contains($mine['body'], 'class="is-me"') && str_contains($mine['body'], $ua));
    $r = $signedA->post('/api/account.php', ['action' => 'leaderboard_optout', 'listed' => false]);
    check('opt-out one click -> 200, listed false', $r['status'] === 200 && ($r['json']['listed'] ?? null) === false && ($r['json']['ok'] ?? false) === true, err($r));
    $afterOpt = (new Client($base))->req('GET', '/leaderboard.php', null, [], false);
    check('opted-out player disappears from the public board', !str_contains($afterOpt['body'], $ua) && str_contains($afterOpt['body'], $ub));
    $statsA = $signedA->req('GET', '/api/account.php');
    check('opted-out player stats show hidden and no email', ($statsA['json']['listed'] ?? null) === false && array_key_exists('rank', $statsA['json']['stats'] ?? []) && $statsA['json']['stats']['rank'] === null && !str_contains($statsA['body'], '@'), $statsA['body']);
    $r = $signedA->post('/api/account.php', ['action' => 'leaderboard_optout', 'listed' => true]);
    check('join again one click -> listed true', $r['status'] === 200 && ($r['json']['listed'] ?? null) === true, err($r));
    $again = (new Client($base))->req('GET', '/leaderboard.php', null, [], false);
    check('re-listed player appears again', str_contains($again['body'], $ua));
    check('account page shows rank and stats for a signed-in player, and no other email', (function () use ($signedA) {
        $p = $signedA->req('GET', '/account.php', null, [], false);
        return $p['status'] === 200 && str_contains($p['body'], 'Leaderboard rank') && str_contains($p['body'], 'Endings reached') && str_contains($p['body'], 'Guest progress stays in this browser');
    })());
    check('leaderboard page does not include any player email address', !str_contains($again['body'], '@example.test') && !str_contains($again['body'], 'mailto:'));

    /* ---------- Admin access, dashboard, players table, CSV ---------- */
    $admEmail = 'phase8.admin.' . $stamp . '@example.test';
    $admName  = "p8adm_$stamp";
    $adm = new Client($base);
    $r = $adm->register($admEmail, $admName, 'Site Admin', $pw);
    check('admin test account created', $r['status'] === 201, err($r));
    $admId = (int) $db->query('SELECT id FROM users WHERE email = ' . $db->quote($admEmail))->fetchColumn();
    $db->prepare("UPDATE users SET role = 'admin' WHERE id = ?")->execute([$admId]);
    $r = $signedA->req('GET', '/admin/');
    check('normal signed-in user is refused by /admin/ with 403', $r['status'] === 403 && str_contains($r['body'], 'Admins only'));
    $r = $signedA->req('GET', '/admin/players.php');
    check('normal user is refused by /admin/players.php with 403', $r['status'] === 403);
    $r = $signedA->req('GET', '/admin/export.php');
    check('normal user is refused the CSV export with 403', $r['status'] === 403);
    $r = (new Client($base))->req('GET', '/admin/');
    check('anonymous visitor is refused by /admin/ with 403', $r['status'] === 403);
    $r = $adm->req('GET', '/admin/');
    check('admin opens the dashboard (200) with the required numbers', $r['status'] === 200 && str_contains($r['body'], 'Total players') && str_contains($r['body'], 'New today') && str_contains($r['body'], 'Active last 24 hours') && str_contains($r['body'], 'Total hours played') && str_contains($r['body'], 'Average hours per player') && str_contains($r['body'], 'Median run time') && str_contains($r['body'], 'Total runs') && str_contains($r['body'], 'Endings reached by type') && str_contains($r['body'], 'Era completion funnel') && str_contains($r['body'], 'Finale'), (string) $r['status']);
    check('dashboard has no external script or chart library', !preg_match('/<script[^>]+src=/i', $r['body']) && stripos($r['body'], 'chart.js') === false && stripos($r['body'], 'cdn') === false);
    check('dashboard shows the three finale ending types with numbers', str_contains($r['body'], 'The Open Thread') && str_contains($r['body'], 'The Kept Thread') && str_contains($r['body'], 'The Closed Record'));
    $plist = $adm->req('GET', '/admin/players.php', null, [], false);
    check('admin players table (200) shows username and email for admin only', $plist['status'] === 200 && str_contains($plist['body'], $ua) && str_contains($plist['body'], $A['email']) && str_contains($plist['body'], 'Hours 24h'));
    $psearch = $adm->req('GET', '/admin/players.php?q=' . rawurlencode($ub) . '&sort=username&dir=asc', null, [], false);
    check('players table search finds one player and hides the others', str_contains($psearch['body'], $ub) && !str_contains($psearch['body'], $ua));
    $psort = $adm->req('GET', '/admin/players.php?sort=total&dir=desc&page=1', null, [], false);
    check('players table sorts by total hours and pages', $psort['status'] === 200 && str_contains($psort['body'], 'Page 1 of') && strpos($psort['body'], 'p8play_') !== false);
    $detail = $adm->req('GET', '/admin/player.php?id=' . $playId, null, [], false);
    check('player detail shows private record, time by era and endings', $detail['status'] === 200 && str_contains($detail['body'], $playEmail) && str_contains($detail['body'], 'Time by era') && str_contains($detail['body'], 'The Open Thread') && str_contains($detail['body'], 'Recent runs') && str_contains($detail['body'], 'Actions'));
    $csv = $adm->req('GET', '/admin/export.php', null, [], false);
    $csvLines = array_values(array_filter(explode("\n", trim($csv['body']))));
    check('CSV export returns text/csv attachment with header and player rows', $csv['status'] === 200 && stripos($csv['headers'], 'Content-Type: text/csv') !== false && stripos($csv['headers'], 'attachment; filename="whatif-players-') !== false && str_starts_with($csvLines[0] ?? '', 'id,username,email,') && str_contains($csv['body'], $ua) && str_contains($csv['body'], $A['email']), $csv['status'] . ' ' . substr($csv['body'], 0, 120));

    /* ---------- Admin actions, confirm, CSRF, log, cascade ---------- */
    $victimEmail = "phase8.victim.$stamp@example.test";
    $victimUser  = "p8vic_$stamp";
    $vic = new Client($base);
    $vic->register($victimEmail, $victimUser, 'Victim User', $pw);
    $vicId = (int) $db->query('SELECT id FROM users WHERE email = ' . $db->quote($victimEmail))->fetchColumn();
    $vic->post('/api/play.php', ['runKey' => "r-$stamp-vic", 'deltaSeconds' => 30, 'eraId' => 'era-1', 'endingIds' => ['finale-middle'], 'erasFinished' => ['era-1']]);
    check('victim has play data before admin actions', (int) $db->query('SELECT COUNT(*) FROM play_sessions WHERE user_id = ' . $vicId)->fetchColumn() === 1);

    $actUrl = '/admin/actions.php';
    $act = function (array $fields) use ($adm, $actUrl): array {
        $c = $adm->csrf();
        $fields['csrf'] = $c;
        return $adm->req('POST', $actUrl, $fields, [], false);
    };
    $r = $adm->req('POST', $actUrl, ['action' => 'disable', 'id' => $vicId, 'confirm' => '1'], [], false);
    check('admin action without CSRF -> 403', $r['status'] === 403, (string) $r['status']);
    $r = $act(['action' => 'disable', 'id' => $vicId, 'confirm' => '0']);
    check('admin action without the confirm step -> redirected msg=confirm, status unchanged', in_array($r['status'], [302, 303], true) && str_contains($r['location'], 'msg=confirm') && $db->query('SELECT status FROM users WHERE id = ' . $vicId)->fetchColumn() === 'active', $r['status'] . ' ' . $r['location']);
    $r = $act(['action' => 'disable', 'id' => $vicId, 'confirm' => '1']);
    check('disable account -> redirect, status disabled in DB', in_array($r['status'], [302, 303], true) && str_contains($r['location'], 'msg=disabled') && $db->query('SELECT status FROM users WHERE id = ' . $vicId)->fetchColumn() === 'disabled', $r['status'] . ' ' . $r['location']);
    $r = (new Client($base))->login($victimEmail, $pw);
    check('disabled account cannot sign in -> 403 account_disabled', $r['status'] === 403 && ($r['json']['error'] ?? '') === 'account_disabled', err($r));
    $r = $act(['action' => 'enable', 'id' => $vicId, 'confirm' => '1']);
    check('re-enable account -> active again', in_array($r['status'], [302, 303], true) && $db->query('SELECT status FROM users WHERE id = ' . $vicId)->fetchColumn() === 'active');
    $r = $act(['action' => 'role_on', 'id' => $vicId, 'confirm' => '1']);
    check('grant admin role -> role admin and /admin/ opens for that account', in_array($r['status'], [302, 303], true) && $db->query('SELECT role FROM users WHERE id = ' . $vicId)->fetchColumn() === 'admin' && $vic->req('GET', '/admin/')['status'] === 200);
    $r = $act(['action' => 'role_off', 'id' => $vicId, 'confirm' => '1']);
    check('remove admin role -> /admin/ refused again (403)', in_array($r['status'], [302, 303], true) && $db->query('SELECT role FROM users WHERE id = ' . $vicId)->fetchColumn() === 'user' && $vic->req('GET', '/admin/')['status'] === 403);
    $r = $act(['action' => 'disable', 'id' => $admId, 'confirm' => '1']);
    check('admin cannot disable their own account', in_array($r['status'], [302, 303], true) && str_contains($r['location'], 'msg=self') && $db->query('SELECT status FROM users WHERE id = ' . $admId)->fetchColumn() === 'active');
    $r = $act(['action' => 'delete', 'id' => $admId, 'confirm' => '1']);
    check('admin cannot delete their own account', $db->query('SELECT COUNT(*) FROM users WHERE id = ' . $admId)->fetchColumn() == 1 && str_contains($r['location'], 'msg=self'));

    $r = $act(['action' => 'delete', 'id' => $vicId, 'confirm' => '1']);
    check('delete account -> redirect to players, user row gone', in_array($r['status'], [302, 303], true) && str_contains($r['location'], 'players.php?msg=deleted') && (int) $db->query('SELECT COUNT(*) FROM users WHERE id = ' . $vicId)->fetchColumn() === 0);
    $cascade = [
        'play_sessions' => (int) $db->query('SELECT COUNT(*) FROM play_sessions WHERE user_id = ' . $vicId)->fetchColumn(),
        'play_era_time' => (int) $db->query('SELECT COUNT(*) FROM play_era_time WHERE user_id = ' . $vicId)->fetchColumn(),
        'endings_reached' => (int) $db->query('SELECT COUNT(*) FROM endings_reached WHERE user_id = ' . $vicId)->fetchColumn(),
        'user_eras' => (int) $db->query('SELECT COUNT(*) FROM user_eras WHERE user_id = ' . $vicId)->fetchColumn(),
        'user_sessions' => (int) $db->query('SELECT COUNT(*) FROM user_sessions WHERE user_id = ' . $vicId)->fetchColumn(),
    ];
    check('delete account removes all play data (cascade)', array_sum($cascade) === 0, json_encode($cascade));
    $logRows = $db->query('SELECT * FROM admin_log WHERE admin_username = ' . $db->quote($admName) . ' ORDER BY id ASC')->fetchAll();
    $actionsLogged = array_column($logRows, 'action');
    check('every admin action is written to the admin log with who and when', count($logRows) >= 5 && array_diff(['disable', 'enable', 'role_on', 'role_off', 'delete'], $actionsLogged) === [] && !empty($logRows[0]['created_at']) && $logRows[0]['admin_id'] !== null, json_encode($actionsLogged));
    $delLog = null;
    foreach ($logRows as $lr) { if ($lr['action'] === 'delete' && $lr['target_username'] === $victimUser) { $delLog = $lr; } }
    check('delete log keeps the deleted username as a snapshot', $delLog !== null && $delLog['details'] !== null && str_contains((string) $delLog['details'], $victimUser) && $delLog['admin_username'] === $admName);
    $adminPage = $adm->req('GET', '/admin/', null, [], false);
    check('dashboard recent log shows the actions', str_contains($adminPage['body'], $admName) && str_contains($adminPage['body'], 'delete'));
    $playerLog = $adm->req('GET', '/admin/player.php?id=' . $playId, null, [], false);
    check('player detail page is admin only and shows private stats', $playerLog['status'] === 200 && str_contains($playerLog['body'], $playEmail) && $signedA->req('GET', '/admin/player.php?id=' . $playId)['status'] === 403);
    $r = $adm->req('GET', '/admin/player.php?id=99999999', null, [], false);
    check('admin detail for a missing player shows not found (200 with message)', $r['status'] === 200 && str_contains($r['body'], 'Player not found'));

    /* ---------- Google off, mail notice, static-safe pages ---------- */
    $acc = (new Client($base))->req('GET', '/account.php', null, [], false);
    check('account page says Google sign-in is off when no client id is set and hides the button', str_contains($acc['body'], 'Google sign-in is off') && !str_contains($acc['body'], 'action=google_start'));
    check('account page says plainly when mail is off', str_contains($acc['body'], 'Email sending is off'));
    $gs = (new Client($base))->req('GET', '/api/auth.php?action=google_start');
    check('google_start without config redirects to error=google_off', in_array($gs['status'], [302, 303], true) && str_contains($gs['location'], 'error=google_off'), $gs['status'] . ' ' . $gs['location']);
    $gc = (new Client($base))->req('GET', '/api/auth.php?action=google_callback&code=x&state=y');
    check('google_callback without a valid state redirects to error=google_failed', in_array($gc['status'], [302, 303], true) && str_contains($gc['location'], 'error=google_failed'), $gc['location']);

    check('no response leaked a password hash, SQL error, stack trace or the database password', count($leaks) === 0, implode(',', array_unique($leaks)));
} catch (Throwable $e) {
    check('test script ran without an exception', false, get_class($e) . ': ' . $e->getMessage());
} finally {
    /* Clean up every test player and its admin-log rows. */
    if ($db !== null) {
        try {
            $ids = $db->query("SELECT id FROM users WHERE email LIKE 'phase8.%@example.test'")->fetchAll(PDO::FETCH_COLUMN);
            if ($ids) {
                $in = implode(',', array_map('intval', $ids));
                $db->exec('UPDATE admin_log SET admin_id = NULL WHERE admin_id IN (' . $in . ')');
                $db->exec('DELETE FROM users WHERE id IN (' . $in . ')');
            }
            $db->exec("DELETE FROM admin_log WHERE admin_username LIKE 'p8adm_%'");
        } catch (Throwable $e) { /* cleanup is best effort */ }
    }
}

echo "\nDatabase checks: $pass passed, $fail failed\n";
exit($fail === 0 ? 0 : 1);
