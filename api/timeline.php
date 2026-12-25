<?php
/**
 * WHAT IF? — optional timeline persistence (MySQL).
 *
 * GET  api/timeline.php?scenario=alexandria   -> returns the saved state for this session
 * POST api/timeline.php?scenario=alexandria   -> body: {"ids":["open","guard",...]}
 *
 * When MySQL is not configured (includes/config.php), the endpoint answers with
 * persisted=false and the browser keeps the timeline in localStorage instead.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function out(int $code, array $payload): void
{
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$slug     = (string) ($_GET['scenario'] ?? 'alexandria');
$scenario = whatif_scenario($slug);

if ($scenario === null || !isset($scenario['nodes'])) {
    out(404, ['ok' => false, 'error' => 'unknown_scenario']);
}

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
session_name('whatif_session');
session_start();

$sessionKey = hash('sha256', session_id() . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? ''));
$db         = whatif_db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($db === null) {
        out(200, ['ok' => true, 'persisted' => false, 'ids' => null]);
    }
    $stmt = $db->prepare('SELECT state_json FROM timeline_runs WHERE session_key = ? AND scenario_slug = ? LIMIT 1');
    $stmt->execute([$sessionKey, $slug]);
    $row = $stmt->fetch();
    $ids = null;

    if ($row !== false) {
        $decoded = json_decode((string) $row['state_json'], true);
        if (is_array($decoded) && isset($decoded['ids']) && is_array($decoded['ids'])) {
            $ids = array_values(array_filter($decoded['ids'], 'is_string'));
            $ids = array_slice($ids, 0, count($scenario['nodes']));
        }
    }

    out(200, ['ok' => true, 'persisted' => true, 'ids' => $ids]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw = file_get_contents('php://input');
    if ($raw === false || strlen($raw) > 8192) {
        out(413, ['ok' => false, 'error' => 'payload_too_large']);
    }

    $body = json_decode($raw, true);
    if (!is_array($body) || !isset($body['ids']) || !is_array($body['ids'])) {
        out(400, ['ok' => false, 'error' => 'bad_request']);
    }

    if ($db === null) {
        out(200, ['ok' => true, 'persisted' => false]);
    }

    // Keep only choice ids that exist in the scenario, in order.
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

    $json = json_encode(['ids' => $ids], JSON_UNESCAPED_SLASHES);
    $stmt = $db->prepare(
        'INSERT INTO timeline_runs (session_key, scenario_slug, state_json, updated_at)
         VALUES (?, ?, ?, NOW())
         ON DUPLICATE KEY UPDATE state_json = VALUES(state_json), updated_at = NOW()'
    );
    $stmt->execute([$sessionKey, $slug, $json]);

    out(200, ['ok' => true, 'persisted' => true]);
}

out(405, ['ok' => false, 'error' => 'method_not_allowed']);
