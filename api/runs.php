<?php
/**
 * WHAT IF? — finished-thread history for signed-in visitors (optional; MySQL).
 *
 *   GET  api/runs.php?scenario=alexandria  -> {ok, runs:[{id, scenario, endingId,
 *                                             endingTitle, knowledge, choiceIds, at}]}
 *   POST api/runs.php  {scenario, endingId, choiceIds:[...], csrf}
 *
 * Only signed-in users can read or write. The choice path, knowledge score and
 * ending title are checked against data/scenarios.php; client-side numbers are
 * ignored. `created_at` is stored in UTC.
 * See docs/backend.md.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$method = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');
$body   = [];

try {
    whatif_session_start();
    $db  = whatif_db();
    $uid = $_SESSION['whatif_user_id'] ?? null;

    /* A visitor who is not signed in gets 401. A signed-in visitor whose
       database is down gets 503 (db_unavailable / db_not_configured). */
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
        $limit = 50;
        if ($slug !== '') {
            $stmt = $db->prepare(
                'SELECT id, scenario_slug, ending_id, ending_title, knowledge, choice_ids, created_at
                 FROM user_runs WHERE user_id = ? AND scenario_slug = ? ORDER BY id DESC LIMIT ' . $limit
            );
            $stmt->execute([$user['id'], $slug]);
        } else {
            $stmt = $db->prepare(
                'SELECT id, scenario_slug, ending_id, ending_title, knowledge, choice_ids, created_at
                 FROM user_runs WHERE user_id = ? ORDER BY id DESC LIMIT ' . $limit
            );
            $stmt->execute([$user['id']]);
        }

        $runs = [];
        foreach ($stmt->fetchAll() as $row) {
            $ids = json_decode((string) $row['choice_ids'], true);
            $runs[] = [
                'id'           => (int) $row['id'],
                'scenario'     => (string) $row['scenario_slug'],
                'endingId'     => (string) $row['ending_id'],
                'endingTitle'  => (string) $row['ending_title'],
                'knowledge'    => (int) $row['knowledge'],
                'choiceIds'    => is_array($ids) ? array_values(array_filter($ids, 'is_string')) : [],
                'at'           => (string) $row['created_at'],
            ];
        }
        whatif_json_out(200, ['ok' => true, 'runs' => $runs]);
    }

    if ($method !== 'POST') {
        whatif_fail(405, 'method_not_allowed');
    }

    $body = whatif_request_body();
    whatif_csrf_verify($body);

    $slug = is_string($body['scenario'] ?? null) ? $body['scenario'] : 'alexandria';
    $scenario = whatif_scenario($slug);
    if ($scenario === null || !isset($scenario['nodes']) || !is_array($scenario['nodes'])) {
        whatif_fail(404, 'unknown_scenario');
    }

    $given = $body['choiceIds'] ?? null;
    if (!is_array($given)) {
        whatif_fail(400, 'invalid_choice_ids');
    }

    /* The path must be one valid choice per node, in order, from the data file. */
    $ids = [];
    $knowledge = 0;
    foreach ($scenario['nodes'] as $i => $node) {
        $want = is_string($given[$i] ?? null) ? $given[$i] : '';
        $match = null;
        foreach ($node['choices'] as $choice) {
            if ($choice['id'] === $want) {
                $match = $choice;
                break;
            }
        }
        if ($match === null) {
            whatif_fail(400, 'invalid_choice_ids');
        }
        $ids[] = $want;
        $knowledge += (int) ($match['knowledge'] ?? 0);
    }
    if (count($given) !== count($scenario['nodes'])) {
        whatif_fail(400, 'incomplete_run');
    }

    /* The ending is computed on the server from the choice path with the same
       rule the chapter uses; the client's endingId must agree with it. */
    $givenEnding = is_string($body['endingId'] ?? null) ? $body['endingId'] : '';
    $known = false;
    foreach ($scenario['endings'] ?? [] as $e) {
        if (($e['id'] ?? '') === $givenEnding) {
            $known = true;
            break;
        }
    }
    if (!$known) {
        whatif_fail(400, 'invalid_ending');
    }
    $ending = whatif_ending_for($scenario, $ids, $knowledge);
    if ($ending === null) {
        whatif_fail(400, 'invalid_ending');
    }
    $endingId = (string) ($ending['id'] ?? '');
    if ($givenEnding !== $endingId) {
        whatif_fail(400, 'ending_mismatch');
    }

    $stmt = $db->prepare(
        'INSERT INTO user_runs (user_id, scenario_slug, ending_id, ending_title, knowledge, choice_ids, created_at)
         VALUES (?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())'
    );
    $stmt->execute([
        $user['id'],
        $slug,
        $endingId,
        (string) ($ending['title'] ?? ''),
        $knowledge,
        json_encode($ids, JSON_UNESCAPED_SLASHES),
    ]);

    whatif_json_out(201, [
        'ok'    => true,
        'run'   => [
            'id'          => (int) $db->lastInsertId(),
            'scenario'    => $slug,
            'endingId'    => $endingId,
            'endingTitle' => (string) ($ending['title'] ?? ''),
            'knowledge'   => $knowledge,
            'choiceIds'   => $ids,
        ],
    ]);
} catch (WhatifHttpError $e) {
    whatif_json_out($e->status, ['ok' => false, 'error' => $e->error] + $e->extra);
} catch (Throwable $e) {
    error_log('WHAT IF? runs error: ' . $e->getMessage());
    whatif_json_out(500, ['ok' => false, 'error' => 'server_error']);
}
