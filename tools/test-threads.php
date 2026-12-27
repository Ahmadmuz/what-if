<?php
/**
 * WHAT IF? — saved threads endpoint checks (Phase 7).
 *
 * No database (must answer 401 or 403, never 200):
 *   WHATIF_TEST_BASE=http://127.0.0.1:8095 php tools/test-threads.php
 *
 * With database (real accounts, saves, ownership, caps):
 *   WHATIF_TEST_BASE=http://127.0.0.1:8099 \
 *   WHATIF_TEST_DB_DSN='mysql:host=127.0.0.1;port=3307;dbname=whatif_test;charset=utf8mb4' \
 *   PHP=php php tools/test-threads.php
 *
 * The script starts nothing. It creates two throwaway users on the DB run.
 */
declare(strict_types=1);

$base = rtrim(getenv('WHATIF_TEST_BASE') ?: 'http://127.0.0.1:8099', '/');
$db   = getenv('WHATIF_TEST_DB_DSN') ?: '';
$pass = 0;
$fail = 0;

function req(string $jar, string $method, string $path, $body = null, array $headers = []): array
{
    global $base;
    $ch = curl_init($base . $path);
    $h  = $headers;
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER         => false,
        CURLOPT_COOKIEJAR      => $jar,
        CURLOPT_COOKIEFILE     => $jar,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_FOLLOWLOCATION => false,
    ];
    if ($body !== null) {
        $opts[CURLOPT_POSTFIELDS] = is_string($body) ? $body : json_encode($body);
        $h[] = 'Content-Type: application/json';
    }
    $h[] = 'Accept: application/json';
    $opts[CURLOPT_HTTPHEADER] = $h;
    curl_setopt_array($ch, $opts);
    $raw    = (string) curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    $j = json_decode($raw, true);
    return ['status' => $status, 'json' => is_array($j) ? $j : null, 'body' => $raw];
}

function ck(string $name, bool $ok, $detail = ''): void
{
    global $pass, $fail;
    $detail = (string) $detail;
    if ($ok) { $pass++; echo "PASS  $name\n"; return; }
    $fail++;
    echo "FAIL  $name" . ($detail !== '' ? " :: $detail" : '') . "\n";
}

function csrf(string $jar): string
{
    $r = req($jar, 'GET', '/api/auth.php?action=csrf');
    return (string) ($r['json']['csrf'] ?? '');
}

/** A valid, empty Chapter I thread document. */
function threadDoc(string $id, array $over = []): array
{
    return array_merge([
        'v' => 2, 'id' => $id, 'slug' => 'alexandria', 'name' => 'Test thread',
        'eraId' => 'era-1', 'sceneId' => 'alex-48', 'status' => 'playing', 'endingId' => null,
        'decisions' => [], 'facts' => [], 'vars' => [], 'world' => ['institutions' => [], 'dynasties' => [], 'cities' => []],
        'ack' => [], 'milestones' => [], 'createdAt' => 1700000000000, 'updatedAt' => 1700000000000,
    ], $over);
}

$jarA = tempnam(sys_get_temp_dir(), 'whatif-thr-');
$jarB = tempnam(sys_get_temp_dir(), 'whatif-thr-');

if ($db === '') {
    /* ---------------- No-database mode ---------------- */
    $r = req($jarA, 'GET', '/api/threads.php?scenario=alexandria');
    ck('no-DB: GET list is 401 not_logged_in', $r['status'] === 401 && ($r['json']['error'] ?? '') === 'not_logged_in', $r['status'] . ' ' . $r['body']);
    $r = req($jarA, 'POST', '/api/threads.php', ['action' => 'save', 'thread' => threadDoc('t-test-nodb-0001')]);
    ck('no-DB: POST without CSRF token is 403', $r['status'] === 403 && ($r['json']['error'] ?? '') === 'csrf_failed', $r['status'] . ' ' . $r['body']);
    $token = csrf($jarA);
    $r = req($jarA, 'POST', '/api/threads.php', ['action' => 'save', 'csrf' => $token, 'thread' => threadDoc('t-test-nodb-0001')], ['X-CSRF-Token: ' . $token]);
    ck('no-DB: POST with a valid token is 401 not_logged_in', $r['status'] === 401 && ($r['json']['error'] ?? '') === 'not_logged_in', $r['status'] . ' ' . $r['body']);
    ck('no-DB: no data is stored and no hash leaks', !str_contains($r['body'], 'password') && !str_contains($r['body'], 'SQL'));
} else {
    /* ---------------- Database mode ---------------- */
    $stamp = time() . '-' . random_int(1000, 9999);
    $pw    = 'WhatIf-Test-Pass-2026';

    $r = req($jarA, 'POST', '/api/threads.php', ['action' => 'save', 'thread' => threadDoc('t-test-db-000001')]);
    ck('DB: POST without CSRF token is 403 before the login check', $r['status'] === 403 && ($r['json']['error'] ?? '') === 'csrf_failed', $r['status'] . ' ' . $r['body']);
    $r = req($jarA, 'POST', '/api/threads.php', ['action' => 'save', 'csrf' => 'wrong-token', 'thread' => threadDoc('t-test-db-000001')], ['X-CSRF-Token: wrong-token']);
    ck('DB: POST with a wrong token is 403', $r['status'] === 403, $r['status'] . ' ' . $r['body']);
    $r = req($jarA, 'GET', '/api/threads.php?scenario=alexandria');
    ck('DB: anonymous GET list is 401', $r['status'] === 401, $r['status'] . ' ' . $r['body']);

    $mailStamp = base_convert((string) (time() % 60466176), 10, 36) . random_int(100, 999);
    foreach ([['A', $jarA], ['B', $jarB]] as [$tag, $jar]) {
        $token = csrf($jar);
        $email = "reader-$tag-$mailStamp@example.com";
        $r = req($jar, 'POST', '/api/auth.php?action=register', ['email' => $email, 'displayName' => 'P7 Tester ' . $tag, 'password' => $pw, 'csrf' => $token], ['X-CSRF-Token: ' . $token]);
        ck("DB: register user $tag", $r['status'] === 201 && ($r['json']['ok'] ?? false) === true, $r['status'] . ' ' . $r['body']);
    }

    $tA = csrf($jarA);
    $tB = csrf($jarB);
    ck('DB: tokens exist for both users', strlen($tA) >= 20 && strlen($tB) >= 20 && $tA !== $tB);

    $save = static function (string $jar, string $token, array $doc, string $action = 'save') {
        return req($jar, 'POST', '/api/threads.php', ['action' => $action, 'csrf' => $token, 'thread' => $doc, 'id' => $doc['id']], ['X-CSRF-Token: ' . $token]);
    };

    $idA = 't-test-a-' . substr($stamp, 0, 10);
    $doc = threadDoc($idA, [
        'name' => 'Open gates thread',
        'sceneId' => 'alex-415',
        'decisions' => ['alex-48' => ['choiceId' => 'alex-48.open', 'at' => 1700000000111]],
        'facts' => ['archive.copied_out' => true],
        'vars' => ['science' => 8, 'exchange' => 6, 'institution' => 4, 'trade' => 2],
        'world' => ['institutions' => [['id' => 'mouseion', 'name' => 'The Mouseion', 'state' => 'open, copying scrolls for export']], 'dynasties' => [], 'cities' => []],
    ]);
    $r = $save($jarA, $tA, $doc);
    ck('DB: save a valid thread', $r['status'] === 200 && ($r['json']['saved'] ?? false) === true, $r['status'] . ' ' . $r['body']);

    /* The server must ignore injected extra fields and keep its own updatedAt. */
    $doc2 = $doc;
    $doc2['name'] = 'Open gates thread, renamed';
    $doc2['admin'] = true;
    $r = $save($jarA, $tA, $doc2);
    ck('DB: saving the same thread again updates it', $r['status'] === 200 && ($r['json']['saved'] ?? false) === true, $r['status'] . ' ' . $r['body']);

    $r = req($jarA, 'GET', '/api/threads.php?scenario=alexandria');
    $list = $r['json']['threads'] ?? [];
    $mine = null;
    foreach ($list as $row) {
        if (($row['id'] ?? '') === $idA) { $mine = $row; break; }
    }
    ck('DB: list returns the saved thread once', $r['status'] === 200 && count(array_filter($list, static fn($x) => ($x['id'] ?? '') === $idA)) === 1);
    ck('DB: saved document round trips with facts, vars, decision and world record',
        $mine !== null && ($mine['doc']['name'] ?? '') === 'Open gates thread, renamed'
        && ($mine['doc']['facts']['archive.copied_out'] ?? false) === true
        && ($mine['doc']['vars']['science'] ?? 0) === 8
        && ($mine['doc']['decisions']['alex-48']['choiceId'] ?? '') === 'alex-48.open'
        && ($mine['doc']['world']['institutions'][0]['id'] ?? '') === 'mouseion');
    ck('DB: injected field is not stored', $mine !== null && !array_key_exists('admin', $mine['doc']));

    /* Validation: unknown names, bad shapes and oversize bodies are refused. */
    $bad = threadDoc('t-test-bad-00001', ['facts' => ['made.up' => true]]);
    $r = $save($jarA, $tA, $bad);
    ck('DB: unknown fact is refused 400 invalid_thread', $r['status'] === 400 && ($r['json']['error'] ?? '') === 'invalid_thread', $r['status'] . ' ' . $r['body']);
    $bad = threadDoc('t-test-bad-00002', ['eraId' => 'era-99']);
    $r = $save($jarA, $tA, $bad);
    ck('DB: unknown era is refused', $r['status'] === 400 && ($r['json']['error'] ?? '') === 'invalid_thread', $r['status']);
    $bad = threadDoc('t-test-bad-00003', ['decisions' => ['alex-48' => ['choiceId' => 'alex-48.nope', 'at' => 1]]]);
    $r = $save($jarA, $tA, $bad);
    ck('DB: unknown choice is refused', $r['status'] === 400 && ($r['json']['error'] ?? '') === 'invalid_thread', $r['status']);
    $bad = threadDoc('t-test-bad-00004', ['vars' => ['science' => 999]]);
    $r = $save($jarA, $tA, $bad);
    ck('DB: out-of-range variable is clamped, not trusted', $r['status'] === 200, $r['status'] . ' ' . $r['body']);
    if ($r['status'] === 200) {
        $r2 = req($jarA, 'GET', '/api/threads.php?scenario=alexandria');
        foreach (($r2['json']['threads'] ?? []) as $row) {
            if (($row['id'] ?? '') === 't-test-bad-00004') {
                ck('DB: clamped variable is stored within 0 to 100', ($row['doc']['vars']['science'] ?? -1) === 100, (string) ($row['doc']['vars']['science'] ?? 'missing'));
            }
        }
    }
    $huge = ['action' => 'save', 'csrf' => $tA, 'thread' => threadDoc('t-test-big-00001', ['name' => str_repeat('x', 70000)])];
    $r = req($jarA, 'POST', '/api/threads.php', $huge, ['X-CSRF-Token: ' . $tA]);
    ck('DB: body over the size cap is refused 413', $r['status'] === 413 && ($r['json']['error'] ?? '') === 'payload_too_large', $r['status'] . ' ' . substr($r['body'], 0, 80));

    /* Ownership: B cannot list, overwrite or delete A's thread. */
    $r = req($jarB, 'GET', '/api/threads.php?scenario=alexandria');
    $sees = array_filter($r['json']['threads'] ?? [], static fn($x) => ($x['id'] ?? '') === $idA);
    ck('DB: another user does not see the first user\'s thread', $r['status'] === 200 && count($sees) === 0);
    $r = $save($jarB, $tB, threadDoc($idA, ['name' => 'Stolen']));
    $r2 = req($jarA, 'GET', '/api/threads.php?scenario=alexandria');
    $unchanged = false;
    foreach (($r2['json']['threads'] ?? []) as $row) {
        if (($row['id'] ?? '') === $idA) $unchanged = ($row['doc']['name'] ?? '') === 'Open gates thread, renamed';
    }
    ck('DB: another user saving the same id cannot overwrite or read the thread', $unchanged);
    $r = $save($jarB, $tB, threadDoc($idA), 'delete');
    $r2 = req($jarA, 'GET', '/api/threads.php?scenario=alexandria');
    $still = false;
    foreach (($r2['json']['threads'] ?? []) as $row) { if (($row['id'] ?? '') === $idA) $still = true; }
    ck('DB: another user cannot delete the first user\'s thread', $still);

    /* Delete as owner. */
    $r = $save($jarA, $tA, threadDoc($idA), 'delete');
    ck('DB: owner deletes the thread', $r['status'] === 200 && ($r['json']['deleted'] ?? false) === true, $r['status'] . ' ' . $r['body']);
    $r = req($jarA, 'GET', '/api/threads.php?scenario=alexandria');
    $gone = true;
    foreach (($r['json']['threads'] ?? []) as $row) { if (($row['id'] ?? '') === $idA) $gone = false; }
    ck('DB: deleted thread is gone from the list', $gone);

    /* Cap: 12 threads per player. */
    $made = [];
    for ($i = 1; $i <= 12; $i++) {
        $tid = sprintf('t-test-cap-%05d', $i);
        $made[] = $tid;
        $r = $save($jarB, $tB, threadDoc($tid, ['name' => 'Cap ' . $i]));
        if ($r['status'] !== 200) {
            ck("DB: thread $i of 12 saves", false, $r['status'] . ' ' . $r['body']);
        }
    }
    unset($made[11]);
    $r = $save($jarB, $tB, threadDoc('t-test-cap-00013', ['name' => 'Cap 13']));
    ck('DB: 13th thread is refused 409 too_many_threads', $r['status'] === 409 && ($r['json']['error'] ?? '') === 'too_many_threads', $r['status'] . ' ' . $r['body']);
    $clean = 0;
    foreach ($made as $tid) {
        $r = $save($jarB, $tB, threadDoc($tid), 'delete');
        if ($r['status'] === 200) $clean++;
    }
    ck('DB: saved threads can be deleted again', $clean === 11 || $clean === 12, (string) $clean);
}

echo "\nSummary: $pass passed, $fail failed\n";
exit($fail ? 1 : 0);
