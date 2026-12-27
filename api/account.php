<?php
/**
 * WHAT IF? — player's own account controls (Phase 8).
 *
 *   GET  api/account.php            -> {ok, stats:{...}} for the signed-in player
 *   POST api/account.php            {action:'leaderboard_optout', listed:true|false, csrf, return?}
 *        -> {ok, listed}            one click: true = show on the public board
 *
 * No email is returned here. Every POST checks CSRF first.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/accounts.php';

$method = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');
$isForm = whatif_is_form_post();
$body   = [];

try {
    whatif_session_start();
    if ($method === 'POST') {
        $body = whatif_request_body();
        whatif_csrf_verify($body);
    }
    $db = whatif_db();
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
        $raw = whatif_find_user($db, (int) $user['id']);
        $stats = whatif_player_stats($db, $raw ?? $user);
        whatif_json_out(200, ['ok' => true, 'listed' => $stats['listed'], 'stats' => [
            'username'      => $user['username'],
            'endingsReached'=> $stats['endings_count'],
            'erasFinished'  => $stats['eras_finished'],
            'leadsAnswered' => $stats['leads_answered'],
            'totalSeconds'  => $stats['total_seconds'],
            'seconds24h'    => $stats['seconds_24h'],
            'runs'          => $stats['runs_count'],
            'rank'          => $stats['rank'],
        ]]);
    }

    if ($method !== 'POST') {
        whatif_fail(405, 'method_not_allowed');
    }
    if (!$isForm) {
        whatif_ip_throttle_check('account', 120, 600, true);
    }
    $action = is_string($body['action'] ?? null) ? $body['action'] : '';
    if ($action !== 'leaderboard_optout') {
        whatif_fail(404, 'unknown_action');
    }

    /* listed=true means join the public board (opt-out 0); false means leave it. */
    $listed = filter_var($body['listed'] ?? null, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    if ($listed === null) {
        $current = (int) ($user['leaderboardOptOut'] ?? 0) === 0;
        $listed = !$current;
    }
    try {
        $up = $db->prepare('UPDATE users SET leaderboard_opt_out = ? WHERE id = ?');
        $up->execute([$listed ? 0 : 1, (int) $user['id']]);
    } catch (Throwable $e) {
        error_log('WHAT IF? optout failed: ' . $e->getMessage());
        whatif_fail(503, 'db_unavailable');
    }
    if ($isForm) {
        $where = ($body['return'] ?? '') === 'leaderboard' ? '../leaderboard.php' : '../account.php';
        header('Location: ' . $where . '?optout=1', true, 303);
        exit;
    }
    whatif_json_out(200, ['ok' => true, 'listed' => $listed]);
} catch (WhatifHttpError $e) {
    if ($isForm && $method === 'POST') {
        header('Location: ../account.php?error=' . rawurlencode($e->error), true, 303);
        exit;
    }
    whatif_json_out($e->status, ['ok' => false, 'error' => $e->error] + $e->extra);
} catch (Throwable $e) {
    error_log('WHAT IF? account error: ' . $e->getMessage());
    whatif_json_out(500, ['ok' => false, 'error' => 'server_error']);
}
