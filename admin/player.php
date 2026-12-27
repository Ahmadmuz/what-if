<?php
/** WHAT IF? — admin player detail and action forms (Phase 8). Admin only. */
declare(strict_types=1);
require_once __DIR__ . '/_guard.php';

$id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int) $_GET['id'] : 0;
$target = $id > 0 ? whatif_find_user($adminDb, $id) : null;
if ($target === null) {
    whatif_admin_html_head('Player not found', 'players');
    echo '<h1>Player not found</h1><p class="adm-lede">That account does not exist. <a href="players.php">Back to the players table</a>.</p>';
    whatif_admin_html_foot();
    exit;
}

$csrf = whatif_csrf_token();
$msg = isset($_GET['msg']) && is_string($_GET['msg']) ? $_GET['msg'] : '';
$msgText = [
    'disabled' => 'The account is disabled.',
    'enabled'  => 'The account is active again.',
    'role_on'  => 'The admin role is granted.',
    'role_off' => 'The admin role is removed.',
    'deleted'  => 'The account and its play data are deleted.',
    'self'     => 'You cannot disable, demote or delete your own admin account.',
    'missing'  => 'That account does not exist.',
    'confirm'  => 'Please tick the confirm box first.',
][$msg] ?? '';

$stats = whatif_player_stats($adminDb, $target);
$eras = [];
$endings = [];
$sessions = [];
$logRows = [];
try {
    $s = $adminDb->prepare('SELECT era_id, seconds, updated_at FROM play_era_time WHERE user_id = ? ORDER BY seconds DESC');
    $s->execute([$id]);
    $eras = $s->fetchAll();
    $s = $adminDb->prepare('SELECT ending_id, ending_type, ending_title, times_reached, first_reached_at, reached_at FROM endings_reached WHERE user_id = ? ORDER BY first_reached_at ASC');
    $s->execute([$id]);
    $endings = $s->fetchAll();
    $s = $adminDb->prepare('SELECT run_key, started_at, last_heartbeat_at, seconds, era_id, scenes_seen, leads_answered, endings_reached FROM play_sessions WHERE user_id = ? ORDER BY id DESC LIMIT 15');
    $s->execute([$id]);
    $sessions = $s->fetchAll();
    $s = $adminDb->prepare('SELECT admin_username, action, details, created_at FROM admin_log WHERE target_user_id = ? OR target_username = ? ORDER BY id DESC LIMIT 20');
    $s->execute([$id, (string) $target['username']]);
    $logRows = $s->fetchAll();
} catch (Throwable $e) {
    error_log('WHAT IF? admin player detail failed: ' . $e->getMessage());
}

$isSelf = $id === (int) $adminUser['id'];
$isAdminRow = (string) $target['role'] === 'admin' || whatif_is_admin($target);

whatif_admin_html_head('Player ' . $target['username'], 'players');
?>
<h1>Player: <?= e((string) $target['username']) ?></h1>
<p class="adm-lede">Private player record. This page is admin only. <a href="players.php">Back to the players table</a>.</p>
<?php if ($msgText !== ''): ?><p class="adm-msg" role="status"><?= e($msgText) ?></p><?php endif; ?>

<div class="adm-grid">
    <section aria-labelledby="pDetailsH">
        <h2 id="pDetailsH" style="font-family:var(--serif);font-weight:500;font-size:24px;">Account</h2>
        <dl class="adm-kv">
            <dt>Username</dt><dd><?= e((string) $target['username']) ?> <?php if ($isAdminRow): ?><span class="adm-pill adm-pill--admin">admin</span><?php endif; ?></dd>
            <dt>Email</dt><dd><?= e((string) $target['email']) ?> <?= (int) $target['email_verified'] === 1 ? '(confirmed)' : '(not confirmed)' ?></dd>
            <dt>Display name</dt><dd><?= e((string) $target['display_name']) ?></dd>
            <dt>Joined (UTC)</dt><dd><?= e((string) $target['created_at']) ?></dd>
            <dt>Last seen (UTC)</dt><dd><?= e((string) ($target['last_seen'] ?? '—')) ?></dd>
            <dt>Status</dt><dd><?= e((string) $target['status']) ?><?php if ((string) $target['status'] !== 'active'): ?> <span class="adm-pill adm-pill--off">disabled</span><?php endif; ?></dd>
            <dt>Public board</dt><dd><?= ((int) $target['leaderboard_opt_out'] === 1) ? 'Hidden (opted out)' : 'Listed' ?></dd>
            <dt>Google linked</dt><dd><?= !empty($target['google_sub']) ? 'Yes' : 'No' ?></dd>
        </dl>
    </section>

    <section aria-labelledby="pStatsH">
        <h2 id="pStatsH" style="font-family:var(--serif);font-weight:500;font-size:24px;">Play stats</h2>
        <dl class="adm-kv">
            <dt>Total time played</dt><dd><?= e(whatif_fmt_time($stats['total_seconds'])) ?> (<?= e(number_format($stats['total_seconds'] / 3600, 2)) ?> hours)</dd>
            <dt>Last 24 hours</dt><dd><?= e(whatif_fmt_time($stats['seconds_24h'])) ?></dd>
            <dt>Runs</dt><dd><?= (int) $stats['runs_count'] ?></dd>
            <dt>Eras finished</dt><dd><?= (int) $stats['eras_finished'] ?></dd>
            <dt>Endings reached</dt><dd><?= (int) $stats['endings_count'] ?></dd>
            <dt>Leads answered (best run)</dt><dd><?= (int) $stats['leads_answered'] ?></dd>
            <dt>Leaderboard rank (if listed)</dt><dd><?= $stats['rank'] !== null ? (int) $stats['rank'] : '—' ?></dd>
        </dl>
    </section>
</div>

<section class="adm-sec" aria-labelledby="pActionsH">
    <h2 id="pActionsH">Actions</h2>
    <p class="adm-lede">Every action needs the confirm box and is written to the admin log with your username and the UTC time.</p>
    <?php if ($isSelf): ?><p class="adm-msg">This is your own account. You cannot disable, demote or delete it.</p><?php endif; ?>
    <div class="adm-actions">
        <?php if ((string) $target['status'] === 'active'): ?>
            <form method="post" action="actions.php" onsubmit="return confirm('Disable this account? The player cannot sign in.');">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="disable">
                <input type="hidden" name="id" value="<?= (int) $target['id'] ?>">
                <label style="font-size:12px;"><input type="checkbox" name="confirm" value="1" required> Confirm disable</label>
                <button type="submit" class="btn btn--ghost btn--sm"<?= $isSelf ? ' disabled' : '' ?>><span>Disable account</span></button>
            </form>
        <?php else: ?>
            <form method="post" action="actions.php" onsubmit="return confirm('Re-enable this account?');">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="enable">
                <input type="hidden" name="id" value="<?= (int) $target['id'] ?>">
                <label style="font-size:12px;"><input type="checkbox" name="confirm" value="1" required> Confirm enable</label>
                <button type="submit" class="btn btn--ink btn--sm"><span>Re-enable account</span></button>
            </form>
        <?php endif; ?>

        <?php if (!$isAdminRow): ?>
            <form method="post" action="actions.php" onsubmit="return confirm('Grant the admin role to this account?');">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="role_on">
                <input type="hidden" name="id" value="<?= (int) $target['id'] ?>">
                <label style="font-size:12px;"><input type="checkbox" name="confirm" value="1" required> Confirm admin role</label>
                <button type="submit" class="btn btn--ghost btn--sm"><span>Make admin</span></button>
            </form>
        <?php else: ?>
            <form method="post" action="actions.php" onsubmit="return confirm('Remove the admin role from this account?');">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="role_off">
                <input type="hidden" name="id" value="<?= (int) $target['id'] ?>">
                <label style="font-size:12px;"><input type="checkbox" name="confirm" value="1" required> Confirm remove admin</label>
                <button type="submit" class="btn btn--ghost btn--sm"<?= $isSelf ? ' disabled' : '' ?>><span>Remove admin role</span></button>
            </form>
        <?php endif; ?>

        <form method="post" action="actions.php" onsubmit="return confirm('Delete this account and all of its play data? This cannot be undone.');">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int) $target['id'] ?>">
            <label style="font-size:12px;"><input type="checkbox" name="confirm" value="1" required> Confirm delete</label>
            <button type="submit" class="btn btn--ghost btn--sm"<?= $isSelf ? ' disabled' : '' ?>><span>Delete account and data</span></button>
        </form>
    </div>
</section>

<div class="adm-grid">
    <section class="adm-sec" aria-labelledby="pEraH">
        <h2 id="pEraH">Time by era</h2>
        <?php if (!$eras): ?><p class="adm-lede">No play time recorded yet.</p><?php else: ?>
            <div class="adm-table-wrap"><table class="adm">
                <thead><tr><th scope="col">Era</th><th class="num" scope="col">Time</th><th scope="col">Updated (UTC)</th></tr></thead>
                <tbody><?php foreach ($eras as $er): ?>
                    <tr><td><?= e((string) $er['era_id']) ?></td><td class="num"><?= e(whatif_fmt_time((int) $er['seconds'])) ?></td><td><?= e((string) $er['updated_at']) ?></td></tr>
                <?php endforeach; ?></tbody>
            </table></div>
        <?php endif; ?>
    </section>

    <section class="adm-sec" aria-labelledby="pEndH">
        <h2 id="pEndH">Endings reached</h2>
        <?php if (!$endings): ?><p class="adm-lede">No ending recorded yet.</p><?php else: ?>
            <div class="adm-table-wrap"><table class="adm">
                <thead><tr><th scope="col">Ending</th><th scope="col">Type</th><th class="num" scope="col">Times</th><th scope="col">First (UTC)</th></tr></thead>
                <tbody><?php foreach ($endings as $en): ?>
                    <tr><td><?= e((string) $en['ending_title']) ?></td><td><?= e((string) $en['ending_type']) ?></td><td class="num"><?= (int) $en['times_reached'] ?></td><td><?= e((string) $en['first_reached_at']) ?></td></tr>
                <?php endforeach; ?></tbody>
            </table></div>
        <?php endif; ?>
    </section>
</div>

<section class="adm-sec" aria-labelledby="pRunsH">
    <h2 id="pRunsH">Recent runs</h2>
    <?php if (!$sessions): ?><p class="adm-lede">No run recorded yet.</p><?php else: ?>
        <div class="adm-table-wrap"><table class="adm">
            <thead><tr><th scope="col">Run key</th><th scope="col">Started (UTC)</th><th class="num" scope="col">Seconds</th><th scope="col">Era</th><th class="num" scope="col">Scenes</th><th class="num" scope="col">Leads</th><th class="num" scope="col">Endings</th></tr></thead>
            <tbody><?php foreach ($sessions as $sn): ?>
                <tr><td><?= e((string) $sn['run_key']) ?></td><td><?= e((string) $sn['started_at']) ?></td><td class="num"><?= (int) $sn['seconds'] ?></td><td><?= e((string) ($sn['era_id'] ?? '—')) ?></td><td class="num"><?= (int) $sn['scenes_seen'] ?></td><td class="num"><?= (int) $sn['leads_answered'] ?></td><td class="num"><?= (int) $sn['endings_reached'] ?></td></tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</section>

<section class="adm-sec" aria-labelledby="pLogH">
    <h2 id="pLogH">Admin log for this player</h2>
    <?php if (!$logRows): ?><p class="adm-lede">No admin action on this account yet.</p><?php else: ?>
        <div class="adm-table-wrap"><table class="adm">
            <thead><tr><th scope="col">When (UTC)</th><th scope="col">Admin</th><th scope="col">Action</th><th scope="col">Details</th></tr></thead>
            <tbody><?php foreach ($logRows as $l): ?>
                <tr><td><?= e((string) $l['created_at']) ?></td><td><?= e((string) $l['admin_username']) ?></td><td><?= e((string) $l['action']) ?></td><td><?= e((string) ($l['details'] ?? '')) ?></td></tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</section>
<?php whatif_admin_html_foot(); ?>
