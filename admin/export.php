<?php
/** WHAT IF? — admin CSV export of player stats (Phase 8). Admin only. */
declare(strict_types=1);
require_once __DIR__ . '/_guard.php';

try {
    $rows = $adminDb->query(
        'SELECT u.id, u.username, u.email, u.created_at, u.last_seen, u.total_seconds, u.eras_finished,
                u.endings_count, u.runs_count, u.status, u.role, u.leaderboard_opt_out,
                (SELECT COALESCE(SUM(h.seconds), 0) FROM play_time_hourly h
                  WHERE h.user_id = u.id AND h.hour_start >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR)) AS seconds_24h
         FROM users u ORDER BY u.id ASC'
    )->fetchAll();
} catch (Throwable $e) {
    error_log('WHAT IF? admin export failed: ' . $e->getMessage());
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    echo "The export failed. Check the database and the PHP error log.\n";
    exit;
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="whatif-players-' . gmdate('Ymd-His') . '.csv"');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
header_remove('X-Powered-By');

$out = fopen('php://output', 'w');
fputcsv($out, [
    'id', 'username', 'email', 'joined_utc', 'last_seen_utc', 'total_seconds', 'hours_24h',
    'eras_finished', 'endings_reached', 'runs', 'status', 'role', 'leaderboard_listed',
]);
foreach ($rows as $r) {
    fputcsv($out, [
        (int) $r['id'],
        (string) $r['username'],
        (string) $r['email'],
        (string) $r['created_at'],
        (string) ($r['last_seen'] ?? ''),
        (int) $r['total_seconds'],
        round(((int) $r['seconds_24h']) / 3600, 2),
        (int) $r['eras_finished'],
        (int) $r['endings_count'],
        (int) $r['runs_count'],
        (string) $r['status'],
        (string) $r['role'],
        ((int) $r['leaderboard_opt_out'] === 1) ? 'no' : 'yes',
    ]);
}
fclose($out);
exit;
