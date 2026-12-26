<?php
/**
 * WHAT IF? — optional timeline persistence (MySQL).
 *
 * GET  api/timeline.php?scenario=alexandria   -> returns the saved state for this session
 * POST api/timeline.php?scenario=alexandria   -> body: {"ids":["open","guard",...]}
 *      Requires the session's CSRF token: header X-CSRF-Token, or a "csrf"
 *      field in the JSON body. Missing, wrong or other-session tokens get 403.
 *
 * When MySQL is not configured (includes/config.php), the endpoint still checks
 * the CSRF token, then answers with persisted=false and the browser keeps the
 * timeline in localStorage instead.
 * The same fallback is used when the database is reachable but a query fails
 * (missing table, restart, disk full): the error is logged and never shown.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header_remove('X-Powered-By');

function out(int $code, array $payload): void
{
    if (!headers_sent()) {
        http_response_code($code);
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$method = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');

try {
    $rawSlug = $_GET['scenario'] ?? 'alexandria';
    if (!is_string($rawSlug)) {
        out(404, ['ok' => false, 'error' => 'unknown_scenario']);
    }
    $slug = $rawSlug === '' ? 'alexandria' : $rawSlug;
    $scenario = whatif_scenario($slug);

    if ($scenario === null || !isset($scenario['nodes']) || !is_array($scenario['nodes'])) {
        out(404, ['ok' => false, 'error' => 'unknown_scenario']);
    }

    whatif_session_start();

    $sessionKey = hash('sha256', session_id() . '|' . whatif_str($_SERVER['HTTP_USER_AGENT'] ?? ''));
    $db         = whatif_db();

    if ($method === 'GET') {
        if ($db === null) {
            out(200, ['ok' => true, 'persisted' => false, 'ids' => null]);
        }
        $ids = null;
        try {
            $stmt = $db->prepare('SELECT state_json FROM timeline_runs WHERE session_key = ? AND scenario_slug = ? LIMIT 1');
            $stmt->execute([$sessionKey, $slug]);
            $row = $stmt->fetch();
            if ($row !== false) {
                $decoded = json_decode((string) $row['state_json'], true);
                if (is_array($decoded) && isset($decoded['ids']) && is_array($decoded['ids'])) {
                    $ids = array_values(array_filter($decoded['ids'], 'is_string'));
                    $ids = array_slice($ids, 0, count($scenario['nodes']));
                }
            }
        } catch (Throwable $e) {
            error_log('WHAT IF? timeline read failed: ' . $e->getMessage());
            out(200, ['ok' => true, 'persisted' => false, 'ids' => null]);
        }
        out(200, ['ok' => true, 'persisted' => true, 'ids' => $ids]);
    }

    if ($method === 'POST') {
        /* Read the body once. The token may come in the header or in the JSON
           body, so parse first (under the 8 KB cap), then verify CSRF before
           any database work or throttle count. */
        $raw    = file_get_contents('php://input');
        $tooBig = $raw === false || strlen((string) $raw) > 8192;
        $body   = null;
        if (!$tooBig) {
            $decoded = json_decode((string) $raw, true);
            $body    = is_array($decoded) ? $decoded : null;
        }
        whatif_csrf_verify($body);
        if ($tooBig) {
            out(413, ['ok' => false, 'error' => 'payload_too_large']);
        }
        if (!is_array($body) || !isset($body['ids']) || !is_array($body['ids'])) {
            out(400, ['ok' => false, 'error' => 'bad_request']);
        }

        /* One write per decision; a generous per-address cap stops scripts
           from filling the table from a single machine. */
        whatif_ip_throttle_check('timeline', 600, 600, true);

        if ($db === null) {
            out(200, ['ok' => true, 'persisted' => false]);
        }

        /* Keep only choice ids that exist in the scenario, in order. */
        $known = [];
        foreach ($scenario['nodes'] as $node) {
            $known[] = array_column($node['choices'], 'id');
        }
        $ids = [];
        foreach (array_values($body['ids']) as $i => $id) {
            if (!is_string($id) || !isset($known[$i]) || !in_array($id, $known[$i], true)) {
                break;
            }
            $ids[] = $id;
        }

        try {
            $json = json_encode(['ids' => $ids], JSON_UNESCAPED_SLASHES);
            $stmt = $db->prepare(
                'INSERT INTO timeline_runs (session_key, scenario_slug, state_json, updated_at)
                 VALUES (?, ?, ?, NOW())
                 ON DUPLICATE KEY UPDATE state_json = VALUES(state_json), updated_at = NOW()'
            );
            $stmt->execute([$sessionKey, $slug, $json]);
        } catch (Throwable $e) {
            error_log('WHAT IF? timeline write failed: ' . $e->getMessage());
            out(200, ['ok' => true, 'persisted' => false]);
        }

        out(200, ['ok' => true, 'persisted' => true]);
    }

    out(405, ['ok' => false, 'error' => 'method_not_allowed']);
} catch (WhatifHttpError $e) {
    out($e->status, ['ok' => false, 'error' => $e->error] + $e->extra);
} catch (Throwable $e) {
    error_log('WHAT IF? timeline error: ' . $e->getMessage());
    out(200, ['ok' => true, 'persisted' => false]);
}
