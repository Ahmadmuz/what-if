<?php
/** WHAT IF? — admin dashboard (Phase 8). Admin role only. */
declare(strict_types=1);
require_once __DIR__ . '/_guard.php';

$m = [
    'total_players' => 0, 'new_today' => 0, 'new_7d' => 0, 'new_30d' => 0, 'active_24h' => 0,
    'total_seconds' => 0, 'total_runs' => 0, 'median_run' => 0,
];
$endingTypes = ['good' => 0, 'middle' => 0, 'bad' => 0];
$funnel = [];
$log = [];
$error = '';

try {
    $m['total_players'] = (int) $adminDb->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $m['new_today']     = (int) $adminDb->query('SELECT COUNT(*) FROM users WHERE created_at >= UTC_DATE()')->fetchColumn();
    $m['new_7d']        = (int) $adminDb->query('SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 7 DAY)')->fetchColumn();
    $m['new_30d']       = (int) $adminDb->query('SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 DAY)')->fetchColumn();
    $m['active_24h']    = (int) $adminDb->query('SELECT COUNT(*) FROM users WHERE last_seen >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR)')->fetchColumn();
    $m['total_seconds'] = (int) $adminDb->query('SELECT COALESCE(SUM(total_seconds), 0) FROM users')->fetchColumn();
    $m['total_runs']    = (int) $adminDb->query('SELECT COUNT(*) FROM play_sessions')->fetchColumn();

    $secs = $adminDb->query('SELECT seconds FROM play_sessions WHERE seconds > 0 ORDER BY seconds ASC')->fetchAll(PDO::FETCH_COLUMN);
    $n = count($secs);
    if ($n > 0) {
        $m['median_run'] = $n % 2 === 1 ? (int) $secs[intdiv($n, 2)] : (int) round(((int) $secs[$n / 2 - 1] + (int) $secs[$n / 2]) / 2);
    }

    foreach ($adminDb->query("SELECT ending_type, COALESCE(SUM(times_reached), 0) AS n FROM endings_reached WHERE ending_type IN ('good','middle','bad') GROUP BY ending_type")->fetchAll() as $row) {
        $endingTypes[(string) $row['ending_type']] = (int) $row['n'];
    }

    $funnel = [];
    foreach ($adminDb->query('SELECT era_id, COUNT(*) AS n FROM user_eras GROUP BY era_id')->fetchAll() as $row) {
        $funnel[(string) $row['era_id']] = (int) $row['n'];
    }

    $log = $adminDb->query(
        'SELECT admin_username, action, target_username, details, created_at
         FROM admin_log ORDER BY id DESC LIMIT 15'
    )->fetchAll();
} catch (Throwable $e) {
    error_log('WHAT IF? admin dashboard failed: ' . $e->getMessage());
    $error = 'Some dashboard numbers could not be read. Check that sql/migrations/phase8-accounts.sql has been run.';
}

$avgSeconds = $m['total_players'] > 0 ? (int) round($m['total_seconds'] / $m['total_players']) : 0;
$pack = whatif_timeline_pack();
$eraRows = [];
foreach ($pack['eras'] as $era) {
    $eraRows[] = ['id' => (string) $era['id'], 'label' => 'Era ' . $era['numeral'] . ' · ' . $era['title']];
}
if (!empty($pack['finale']['id'])) {
    $eraRows[] = ['id' => (string) $pack['finale']['id'], 'label' => 'Finale · ' . (string) ($pack['finale']['title'] ?? 'The Last Choice')];
}

whatif_admin_html_head('Dashboard', 'home');
?>
<h1>Dashboard</h1>
<p class="adm-lede">Live numbers from the player database. No chart library and no external scripts: plain PHP and a table.</p>
<?php if ($error !== ''): ?><p class="adm-msg" role="alert"><?= e($error) ?></p><?php endif; ?>

<div class="adm-cards">
    <div class="adm-card"><b><?= (int) $m['total_players'] ?></b><span>Total players</span></div>
    <div class="adm-card"><b><?= (int) $m['new_today'] ?></b><span>New today (UTC)</span></div>
    <div class="adm-card"><b><?= (int) $m['new_7d'] ?></b><span>New in 7 days</span></div>
    <div class="adm-card"><b><?= (int) $m['new_30d'] ?></b><span>New in 30 days</span></div>
    <div class="adm-card"><b><?= (int) $m['active_24h'] ?></b><span>Active last 24 hours</span></div>
    <div class="adm-card"><b><?= e(number_format($m['total_seconds'] / 3600, 1)) ?></b><span>Total hours played</span></div>
    <div class="adm-card"><b><?= e(number_format($avgSeconds / 3600, 2)) ?></b><span>Average hours per player</span></div>
    <div class="adm-card"><b><?= e(whatif_fmt_time((int) $m['median_run'])) ?></b><span>Median run time</span></div>
    <div class="adm-card"><b><?= (int) $m['total_runs'] ?></b><span>Total runs</span></div>
</div>

<div class="adm-grid">
    <section class="adm-sec" aria-labelledby="endingsH">
        <h2 id="endingsH">Endings reached by type</h2>
        <p class="adm-lede">The three finale endings, counted each time a player reaches one.</p>
        <div class="adm-table-wrap">
            <table class="adm">
                <thead><tr><th scope="col">Type</th><th scope="col">Ending</th><th class="num" scope="col">Times reached</th></tr></thead>
                <tbody>
                    <tr><td>Good</td><td>The Open Thread</td><td class="num"><?= (int) $endingTypes['good'] ?></td></tr>
                    <tr><td>Middle</td><td>The Kept Thread</td><td class="num"><?= (int) $endingTypes['middle'] ?></td></tr>
                    <tr><td>Bad</td><td>The Closed Record</td><td class="num"><?= (int) $endingTypes['bad'] ?></td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="adm-sec" aria-labelledby="funnelH">
        <h2 id="funnelH">Era completion funnel</h2>
        <p class="adm-lede">Players who reached the end of each era, and the finale.</p>
        <div class="adm-table-wrap">
            <table class="adm">
                <thead><tr><th scope="col">Stage</th><th class="num" scope="col">Players finished</th></tr></thead>
                <tbody>
                    <?php foreach ($eraRows as $er): ?>
                        <tr><td><?= e($er['label']) ?></td><td class="num"><?= (int) ($funnel[$er['id']] ?? 0) ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<section class="adm-sec" aria-labelledby="logH">
    <h2 id="logH">Recent admin actions</h2>
    <?php if (!$log): ?>
        <p class="adm-lede">No admin action has been recorded yet.</p>
    <?php else: ?>
        <div class="adm-table-wrap">
            <table class="adm">
                <thead><tr><th scope="col">When (UTC)</th><th scope="col">Admin</th><th scope="col">Action</th><th scope="col">Player</th><th scope="col">Details</th></tr></thead>
                <tbody>
                    <?php foreach ($log as $l): ?>
                        <tr>
                            <td><?= e((string) $l['created_at']) ?></td>
                            <td><?= e((string) $l['admin_username']) ?></td>
                            <td><?= e((string) $l['action']) ?></td>
                            <td><?= e((string) ($l['target_username'] ?? '—')) ?></td>
                            <td><?= e((string) ($l['details'] ?? '')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="adm-actions"><a class="btn btn--ghost btn--sm" href="players.php"><span>Open the players table</span></a></p>
    <?php endif; ?>
</section>
<?php whatif_admin_html_foot(); ?>
