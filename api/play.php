<?php
/**
 * WHAT IF? — play time heartbeat (Phase 8; optional, needs MySQL).
 *
 *   POST api/play.php  {runKey, deltaSeconds, eraId, scenesSeen, leadsAnswered,
 *                       endingsReached, runTime, erasFinished:[], endingIds:[], csrf}
 *   -> {ok, credited, totalSeconds}
 *
 * Signed-in players only. Guests are never tracked or listed. CSRF is checked
 * first (as in api/threads.php). The server credits at most 45 seconds per
 * heartbeat and never more than the real time since the previous heartbeat,
 * so a script cannot inflate play time. Unknown era and ending ids are ignored
 * or clamped; no email is ever returned. See docs/phase8-accounts.md.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/tracking.php';

$method = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');
$body   = [];

try {
    whatif_session_start();

    if ($method === 'POST') {
        $raw    = file_get_contents('php://input');
        $tooBig = $raw === false || strlen((string) $raw) > 8192;
        if (!$tooBig) {
            $decoded = json_decode((string) $raw, true);
            $body    = is_array($decoded) ? $decoded : null;
        }
        whatif_csrf_verify($body);
        if ($tooBig) {
            whatif_fail(413, 'payload_too_large');
        }
        if (!is_array($body)) {
            whatif_fail(400, 'bad_request');
        }
    }

    $db  = whatif_db();
    $uid = $_SESSION['whatif_user_id'] ?? null;
    if ($db === null) {
        if (is_int($uid) && $uid > 0) {
            whatif_fail(503, whatif_db_configured() ? 'db_unavailable' : 'db_not_configured');
        }
        whatif_fail(401, 'not_logged_in');
    }
    $user = whatif_current_user();
    if ($user === null) {
        whatif_fail(401, 'not_logged_in');
    }

    if ($method === 'GET') {
        whatif_fail(405, 'method_not_allowed');
    }
    if ($method !== 'POST') {
        whatif_fail(405, 'method_not_allowed');
    }

    /* Generous per-address cap: a real heartbeat is 2 per minute; this stops a script. */
    whatif_ip_throttle_check('play', 300, 600, true);

    $result = whatif_play_heartbeat($db, $user, $body);
    whatif_json_out(200, ['ok' => true] + $result);
} catch (WhatifHttpError $e) {
    whatif_json_out($e->status, ['ok' => false, 'error' => $e->error] + $e->extra);
} catch (Throwable $e) {
    error_log('WHAT IF? play error: ' . $e->getMessage());
    whatif_json_out(500, ['ok' => false, 'error' => 'server_error']);
}
