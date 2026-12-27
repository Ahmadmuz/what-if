<?php
/**
 * WHAT IF? — Phase 8 play time tracking (server side).
 *
 * The browser counts active, visible, non-idle time and sends a heartbeat
 * every 30 seconds with the current progress. The server never trusts a
 * single large jump: it credits at most 45 seconds per heartbeat and at most
 * the real time elapsed since this run's previous credited heartbeat. Time is
 * credited to the era the run was in. See docs/phase8-accounts.md.
 */
declare(strict_types=1);

require_once __DIR__ . '/accounts.php';
require_once __DIR__ . '/timeline.php';

const WHATIF_HEARTBEAT_MAX_CREDIT = 45;   /* seconds credited per heartbeat */
const WHATIF_HEARTBEAT_MIN_GAP    = 5;    /* no credit for a repeat inside 5 s */

/** Everything the tracking endpoint needs to check client progress. */
function whatif_track_pack(): array
{
    $pack = whatif_timeline_pack();
    $eras = [];
    foreach ($pack['eras'] ?? [] as $era) {
        $eras[] = (string) $era['id'];
    }
    $finaleId = (string) ($pack['finale']['id'] ?? 'finale');
    $eras[] = $finaleId;

    $endings = [];
    foreach ($pack['endings'] ?? [] as $e) {
        $endings[(string) $e['id']] = ['type' => 'chapter', 'title' => (string) ($e['title'] ?? '')];
    }
    foreach ($pack['finale']['routes'] ?? [] as $route) {
        $endings[(string) $route['id']] = ['type' => (string) $route['outcome'], 'title' => (string) ($route['title'] ?? '')];
    }
    return [
        'eras'      => array_values(array_unique($eras)),
        'finale_id' => $finaleId,
        'endings'   => $endings,
        'maxScenes' => max(1, count($pack['scenes'] ?? [])),
    ];
}

/**
 * Apply one heartbeat. Returns a small public result (no email, no private data).
 * Throws WhatifHttpError for bad input.
 */
function whatif_play_heartbeat(PDO $db, array $user, array $body): array
{
    $runKey = is_string($body['runKey'] ?? null) ? $body['runKey'] : '';
    if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{7,47}$/', $runKey)) {
        whatif_fail(400, 'invalid_run');
    }
    $pack = whatif_track_pack();
    $delta = is_numeric($body['deltaSeconds'] ?? null) ? (int) $body['deltaSeconds'] : 0;
    $delta = max(0, min(120, $delta));

    $eraId = is_string($body['eraId'] ?? null) ? $body['eraId'] : '';
    if (!in_array($eraId, $pack['eras'], true)) {
        $eraId = '';
    }
    $scenesSeen = is_numeric($body['scenesSeen'] ?? null) ? (int) $body['scenesSeen'] : 0;
    $scenesSeen = max(0, min($pack['maxScenes'], $scenesSeen));
    $leadsAnswered = is_numeric($body['leadsAnswered'] ?? null) ? (int) $body['leadsAnswered'] : 0;
    $leadsAnswered = max(0, min(60, $leadsAnswered));
    $endingsReached = is_numeric($body['endingsReached'] ?? null) ? (int) $body['endingsReached'] : 0;
    $endingsReached = max(0, min(20, $endingsReached));
    $runTime = is_numeric($body['runTime'] ?? null) ? (int) $body['runTime'] : 0;
    $runTime = max(0, min(172800, $runTime));

    $userId = (int) $user['id'];

    try {
        /* ---- session row and honest time credit ---- */
        $sel = $db->prepare(
            'SELECT id, seconds, last_heartbeat_at,
                    TIMESTAMPDIFF(SECOND, last_heartbeat_at, UTC_TIMESTAMP()) AS elapsed
             FROM play_sessions WHERE user_id = ? AND run_key = ? LIMIT 1'
        );
        $sel->execute([$userId, $runKey]);
        $row = $sel->fetch();

        $credited = 0;
        if ($row === false) {
            $credited = min($delta, WHATIF_HEARTBEAT_MAX_CREDIT);
            $ins = $db->prepare(
                'INSERT INTO play_sessions
                   (user_id, run_key, started_at, last_heartbeat_at, seconds, era_id, scenes_seen, leads_answered, endings_reached, run_time)
                 VALUES (?, ?, DATE_SUB(UTC_TIMESTAMP(), INTERVAL ? SECOND), UTC_TIMESTAMP(), ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([$userId, $runKey, $credited, $credited, $eraId !== '' ? $eraId : null, $scenesSeen, $leadsAnswered, $endingsReached, $runTime]);
            $sessionId = (int) $db->lastInsertId();
        } else {
            $sessionId = (int) $row['id'];
            $elapsed = max(0, (int) $row['elapsed']);
            if ($elapsed >= WHATIF_HEARTBEAT_MIN_GAP) {
                $credited = max(0, min($delta, $elapsed, WHATIF_HEARTBEAT_MAX_CREDIT));
            }
            $sets = 'era_id = COALESCE(?, era_id), scenes_seen = GREATEST(scenes_seen, ?),
                     leads_answered = GREATEST(leads_answered, ?), endings_reached = GREATEST(endings_reached, ?),
                     run_time = GREATEST(run_time, ?), seconds = seconds + ?';
            $args = [$eraId !== '' ? $eraId : null, $scenesSeen, $leadsAnswered, $endingsReached, $runTime, $credited];
            if ($credited > 0) {
                $sets .= ', last_heartbeat_at = UTC_TIMESTAMP()';
            }
            $up = $db->prepare('UPDATE play_sessions SET ' . $sets . ' WHERE id = ?');
            $up->execute(array_merge($args, [$sessionId]));
        }

        /* ---- per-era seconds and the hourly bucket for the last 24 hours ---- */
        if ($credited > 0 && $eraId !== '') {
            $era = $db->prepare(
                'INSERT INTO play_era_time (user_id, era_id, seconds, updated_at)
                 VALUES (?, ?, ?, UTC_TIMESTAMP())
                 ON DUPLICATE KEY UPDATE seconds = seconds + VALUES(seconds), updated_at = UTC_TIMESTAMP()'
            );
            $era->execute([$userId, $eraId, $credited]);

            $hour = gmdate('Y-m-d H:00:00');
            $hourly = $db->prepare(
                'INSERT INTO play_time_hourly (user_id, hour_start, seconds)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE seconds = seconds + VALUES(seconds)'
            );
            $hourly->execute([$userId, $hour, $credited]);
        }

        /* ---- endings reached (known ids only; client titles are ignored) ---- */
        $endingIds = is_array($body['endingIds'] ?? null) ? array_values($body['endingIds']) : [];
        $endingIds = array_slice($endingIds, 0, 16);
        foreach ($endingIds as $eid) {
            if (!is_string($eid) || !isset($pack['endings'][$eid])) {
                continue;
            }
            $meta = $pack['endings'][$eid];
            $check = $db->prepare('SELECT id, last_run_key FROM endings_reached WHERE user_id = ? AND ending_id = ? LIMIT 1');
            $check->execute([$userId, $eid]);
            $er = $check->fetch();
            if ($er === false) {
                $insE = $db->prepare(
                    'INSERT INTO endings_reached
                       (user_id, ending_id, ending_type, ending_title, times_reached, last_run_key, first_reached_at, reached_at)
                     VALUES (?, ?, ?, ?, 1, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
                );
                $insE->execute([$userId, $eid, $meta['type'], $meta['title'], $runKey]);
            } elseif ((string) $er['last_run_key'] !== $runKey) {
                $upE = $db->prepare(
                    'UPDATE endings_reached SET times_reached = times_reached + 1, last_run_key = ?, reached_at = UTC_TIMESTAMP()
                     WHERE id = ?'
                );
                $upE->execute([$runKey, (int) $er['id']]);
            }
        }

        /* ---- eras finished (known era ids only; the finale has its own row) ---- */
        $erasDone = is_array($body['erasFinished'] ?? null) ? array_values($body['erasFinished']) : [];
        $erasDone = array_slice($erasDone, 0, 10);
        foreach ($erasDone as $doneId) {
            if (!is_string($doneId) || !in_array($doneId, $pack['eras'], true)) {
                continue;
            }
            $insU = $db->prepare(
                'INSERT IGNORE INTO user_eras (user_id, era_id, finished_at) VALUES (?, ?, UTC_TIMESTAMP())'
            );
            $insU->execute([$userId, $doneId]);
        }

        /* ---- refresh the cached totals on the user row ---- */
        $total = $db->prepare('SELECT COALESCE(SUM(seconds), 0) FROM play_era_time WHERE user_id = ?');
        $total->execute([$userId]);
        $totalSeconds = (int) $total->fetchColumn();

        $cnt = $db->prepare(
            'SELECT (SELECT COUNT(*) FROM play_sessions WHERE user_id = ?) AS runs_count,
                    (SELECT COUNT(*) FROM endings_reached WHERE user_id = ?) AS endings_count,
                    (SELECT COUNT(*) FROM user_eras WHERE user_id = ? AND era_id <> ?) AS eras_finished,
                    (SELECT COALESCE(MAX(leads_answered), 0) FROM play_sessions WHERE user_id = ?) AS leads_answered'
        );
        $cnt->execute([$userId, $userId, $userId, $pack['finale_id'], $userId]);
        $c = $cnt->fetch() ?: [];

        $upU = $db->prepare(
            'UPDATE users SET total_seconds = ?, runs_count = ?, endings_count = ?, eras_finished = ?,
                    leads_answered = ?, last_seen = UTC_TIMESTAMP() WHERE id = ?'
        );
        $upU->execute([
            $totalSeconds,
            (int) ($c['runs_count'] ?? 0),
            (int) ($c['endings_count'] ?? 0),
            (int) ($c['eras_finished'] ?? 0),
            (int) ($c['leads_answered'] ?? 0),
            $userId,
        ]);

        return [
            'credited'     => $credited,
            'totalSeconds' => $totalSeconds,
            'runSeconds'   => (int) ($row === false ? $credited : 0),
        ];
    } catch (Throwable $e) {
        error_log('WHAT IF? play heartbeat failed: ' . $e->getMessage());
        whatif_fail(503, 'db_unavailable');
    }
}
