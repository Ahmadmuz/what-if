<?php
/**
 * WHAT IF? — saved threads for signed-in players (Phase 7; optional, needs MySQL).
 *
 *   GET  api/threads.php?scenario=alexandria
 *        -> {ok, threads:[{id, name, eraId, sceneId, updatedAt, doc}]}
 *   POST api/threads.php  {action:'save', csrf, thread:{...}}
 *        -> {ok, saved:true, id, updatedAt}
 *   POST api/threads.php  {action:'delete', csrf, id}
 *        -> {ok, deleted:true}
 *
 * CSRF is checked first on every POST. The thread document is checked and
 * cleaned by whatif_thread_clean() (includes/timeline.php): known era, scene,
 * choice, fact and variable names only, at most 64 KB, at most 12 threads per
 * player. The server never runs the rules; the engine in the browser does.
 * With no database the endpoint answers with a generic error, as the other
 * endpoints do, and the browser keeps its threads in localStorage.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/timeline.php';

$method = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');
$body   = [];

try {
    whatif_session_start();

    /* CSRF comes first on every POST: read the body under the size cap, then
       check the token before any database work, login check or throttle. */
    if ($method === 'POST') {
        $raw    = file_get_contents('php://input');
        $tooBig = $raw === false || strlen((string) $raw) > WHATIF_THREAD_MAX_BYTES + 4096;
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
        $slug = whatif_str($_GET['scenario'] ?? '');
        $pack = whatif_timeline_pack();
        if ($slug !== '' && $slug !== $pack['slug']) {
            whatif_fail(400, 'unknown_scenario');
        }
        $stmt = $db->prepare(
            'SELECT thread_key, doc_json, updated_at FROM threads WHERE user_id = ? AND scenario_slug = ? ORDER BY updated_at DESC LIMIT ' . WHATIF_THREAD_MAX_COUNT
        );
        $stmt->execute([$user['id'], $pack['slug']]);
        $threads = [];
        foreach ($stmt->fetchAll() as $row) {
            $doc = json_decode((string) $row['doc_json'], true);
            if (!is_array($doc)) {
                continue;
            }
            $threads[] = [
                'id'        => (string) $row['thread_key'],
                'name'      => (string) ($doc['name'] ?? 'Thread'),
                'eraId'     => (string) ($doc['eraId'] ?? ''),
                'sceneId'   => (string) ($doc['sceneId'] ?? ''),
                'updatedAt' => (int) ($doc['updatedAt'] ?? 0),
                'doc'       => $doc,
            ];
        }
        whatif_json_out(200, ['ok' => true, 'threads' => $threads]);
    }

    if ($method !== 'POST') {
        whatif_fail(405, 'method_not_allowed');
    }

    whatif_ip_throttle_check('threads', 600, 600, true);
    $action = is_string($body['action'] ?? null) ? $body['action'] : '';

    if ($action === 'delete') {
        $id = $body['id'] ?? null;
        if (!is_string($id) || !preg_match(WHATIF_THREAD_ID_REGEX, $id)) {
            whatif_fail(400, 'bad_request');
        }
        try {
            $stmt = $db->prepare('DELETE FROM threads WHERE user_id = ? AND thread_key = ?');
            $stmt->execute([$user['id'], $id]);
        } catch (Throwable $e) {
            error_log('WHAT IF? thread delete failed: ' . $e->getMessage());
            whatif_fail(503, 'db_unavailable');
        }
        whatif_json_out(200, ['ok' => true, 'deleted' => true]);
    }

    if ($action !== 'save') {
        whatif_fail(400, 'bad_request');
    }

    $thread = whatif_thread_clean($body['thread'] ?? null);
    if ($thread === null) {
        whatif_fail(400, 'invalid_thread');
    }
    $thread['updatedAt'] = time() * 1000;

    try {
        $own = $db->prepare('SELECT 1 FROM threads WHERE user_id = ? AND thread_key = ? LIMIT 1');
        $own->execute([$user['id'], $thread['id']]);
        $exists = $own->fetch() !== false;
        if (!$exists) {
            $cnt = $db->prepare('SELECT COUNT(*) FROM threads WHERE user_id = ? AND scenario_slug = ?');
            $cnt->execute([$user['id'], $thread['slug']]);
            if ((int) $cnt->fetchColumn() >= WHATIF_THREAD_MAX_COUNT) {
                whatif_fail(409, 'too_many_threads');
            }
            $ins = $db->prepare(
                'INSERT INTO threads (user_id, thread_key, scenario_slug, name, era_id, scene_id, doc_json)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([
                $user['id'], $thread['id'], $thread['slug'], $thread['name'],
                $thread['eraId'], $thread['sceneId'],
                json_encode($thread, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
        } else {
            $up = $db->prepare(
                'UPDATE threads SET name = ?, era_id = ?, scene_id = ?, doc_json = ?, updated_at = NOW()
                 WHERE user_id = ? AND thread_key = ?'
            );
            $up->execute([
                $thread['name'], $thread['eraId'], $thread['sceneId'],
                json_encode($thread, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                $user['id'], $thread['id'],
            ]);
        }
    } catch (WhatifHttpError $e) {
        throw $e;   /* 409 too_many_threads and other clean refusals pass through */
    } catch (Throwable $e) {
        error_log('WHAT IF? thread save failed: ' . $e->getMessage());
        whatif_fail(503, 'db_unavailable');
    }

    whatif_json_out(200, ['ok' => true, 'saved' => true, 'id' => $thread['id'], 'updatedAt' => $thread['updatedAt']]);
} catch (WhatifHttpError $e) {
    whatif_json_out($e->status, ['ok' => false, 'error' => $e->error] + $e->extra);
} catch (Throwable $e) {
    error_log('WHAT IF? threads error: ' . $e->getMessage());
    whatif_json_out(500, ['ok' => false, 'error' => 'server_error']);
}
