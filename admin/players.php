<?php
/** WHAT IF? — admin players table (Phase 8): search, sort, paging. Admin only. */
declare(strict_types=1);
require_once __DIR__ . '/_guard.php';

$q    = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$q    = mb_substr($q, 0, 60);
$sorts = [
    'username'  => 'u.username',
    'email'     => 'u.email',
    'joined'    => 'u.created_at',
    'last_seen' => 'u.last_seen',
    'total'     => 'u.total_seconds',
    'last24'    => 'seconds_24h',
    'eras'      => 'u.eras_finished',
    'endings'   => 'u.endings_count',
    'runs'      => 'u.runs_count',
    'status'    => 'u.status',
];
$sort = isset($_GET['sort']) && is_string($_GET['sort']) && isset($sorts[$_GET['sort']]) ? $_GET['sort'] : 'joined';
$dir  = isset($_GET['dir']) && is_string($_GET['dir']) && strtolower($_GET['dir']) === 'asc' ? 'asc' : 'desc';
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$perPage = 25;

$rows = [];
$total = 0;
$error = '';
$msg = isset($_GET['msg']) && is_string($_GET['msg']) ? $_GET['msg'] : '';
$msgText = [
    'disabled' => 'The account is disabled.',
    'enabled'  => 'The account is active again.',
    'role_on'  => 'The admin role is granted.',
    'role_off' => 'The admin role is removed.',
    'deleted'  => 'The account and its play data are deleted.',
    'self'     => 'You cannot disable, demote or delete your own admin account.',
    'missing'  => 'That account does not exist.',
][$msg] ?? '';

try {
    $where = '';
    $params = [];
    if ($q !== '') {
        $where = 'WHERE (u.username LIKE ? OR u.email LIKE ?)';
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
        $params = [$like, $like];
    }
    $cnt = $adminDb->prepare('SELECT COUNT(*) FROM users u ' . $where);
    $cnt->execute($params);
    $total = (int) $cnt->fetchColumn();
    $pages = max(1, (int) ceil($total / $perPage));
    if ($page > $pages) {
        $page = $pages;
    }
    $offset = ($page - 1) * $perPage;
    $sql = 'SELECT u.id, u.username, u.email, u.created_at, u.last_seen, u.total_seconds, u.eras_finished,
                   u.endings_count, u.runs_count, u.status, u.role, u.leaderboard_opt_out,
                   (SELECT COALESCE(SUM(h.seconds), 0) FROM play_time_hourly h
                     WHERE h.user_id = u.id AND h.hour_start >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR)) AS seconds_24h
            FROM users u ' . $where . ' ORDER BY ' . $sorts[$sort] . ' ' . strtoupper($dir) . ', u.id ASC
            LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset;
    $stmt = $adminDb->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('WHAT IF? admin players failed: ' . $e->getMessage());
    $error = 'The players table could not be read. Check that sql/migrations/phase8-accounts.sql has been run.';
}

function adm_sort_link(string $key, string $label, string $sort, string $dir, string $q): string
{
    $next = ($sort === $key && $dir === 'desc') ? 'asc' : 'desc';
    $url = 'players.php?sort=' . rawurlencode($key) . '&dir=' . $next . ($q !== '' ? '&q=' . rawurlencode($q) : '');
    $arrow = $sort === $key ? ($dir === 'asc' ? ' ▲' : ' ▼') : '';
    return '<a href="' . e($url) . '">' . e($label . $arrow) . '</a>';
}

whatif_admin_html_head('Players', 'players');
?>
<h1>Players</h1>
<p class="adm-lede">Search by username or email, sort any column, and open a player for details and actions. Emails are visible here only, never on the public pages.</p>
<?php if ($error !== ''): ?><p class="adm-msg" role="alert"><?= e($error) ?></p><?php endif; ?>
<?php if ($msgText !== ''): ?><p class="adm-msg" role="status"><?= e($msgText) ?></p><?php endif; ?>

<form class="adm-form" method="get" action="players.php" role="search">
    <input type="hidden" name="sort" value="<?= e($sort) ?>">
    <input type="hidden" name="dir" value="<?= e($dir) ?>">
    <label>Search username or email
        <input type="search" name="q" maxlength="60" value="<?= e($q) ?>" placeholder="username or email">
    </label>
    <button type="submit" class="btn btn--ink btn--sm"><span>Search</span></button>
    <?php if ($q !== ''): ?><a class="btn btn--ghost btn--sm" href="players.php"><span>Clear</span></a><?php endif; ?>
    <a class="btn btn--ghost btn--sm" href="export.php"><span>Export CSV</span></a>
</form>

<div class="adm-table-wrap">
    <table class="adm">
        <thead>
            <tr>
                <th scope="col"><?= adm_sort_link('username', 'Username', $sort, $dir, $q) ?></th>
                <th scope="col"><?= adm_sort_link('email', 'Email', $sort, $dir, $q) ?></th>
                <th scope="col"><?= adm_sort_link('joined', 'Joined (UTC)', $sort, $dir, $q) ?></th>
                <th scope="col"><?= adm_sort_link('last_seen', 'Last seen (UTC)', $sort, $dir, $q) ?></th>
                <th class="num" scope="col"><?= adm_sort_link('total', 'Total hours', $sort, $dir, $q) ?></th>
                <th class="num" scope="col"><?= adm_sort_link('last24', 'Hours 24h', $sort, $dir, $q) ?></th>
                <th class="num" scope="col"><?= adm_sort_link('eras', 'Eras', $sort, $dir, $q) ?></th>
                <th class="num" scope="col"><?= adm_sort_link('endings', 'Endings', $sort, $dir, $q) ?></th>
                <th class="num" scope="col"><?= adm_sort_link('runs', 'Runs', $sort, $dir, $q) ?></th>
                <th scope="col"><?= adm_sort_link('status', 'Status', $sort, $dir, $q) ?></th>
                <th scope="col">Open</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="11">No player matches that search.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr<?= (int) $r['id'] === (int) $adminUser['id'] ? ' class="is-admin"' : '' ?>>
                    <td><?= e((string) $r['username']) ?><?php if ((string) $r['role'] === 'admin'): ?> <span class="adm-pill adm-pill--admin">admin</span><?php endif; ?></td>
                    <td><?= e((string) $r['email']) ?></td>
                    <td><?= e((string) $r['created_at']) ?></td>
                    <td><?= e((string) ($r['last_seen'] ?? '—')) ?></td>
                    <td class="num"><?= e(number_format(((int) $r['total_seconds']) / 3600, 1)) ?></td>
                    <td class="num"><?= e(number_format(((int) $r['seconds_24h']) / 3600, 2)) ?></td>
                    <td class="num"><?= (int) $r['eras_finished'] ?></td>
                    <td class="num"><?= (int) $r['endings_count'] ?></td>
                    <td class="num"><?= (int) $r['runs_count'] ?></td>
                    <td><?php if ((string) $r['status'] === 'active'): ?><?= e((string) $r['status']) ?><?php else: ?><span class="adm-pill adm-pill--off"><?= e((string) $r['status']) ?></span><?php endif; ?></td>
                    <td><a href="player.php?id=<?= (int) $r['id'] ?>">Details</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="adm-pager">
    <?php
    $qsBase = 'sort=' . rawurlencode($sort) . '&dir=' . rawurlencode($dir) . ($q !== '' ? '&q=' . rawurlencode($q) : '');
    $pages = max(1, (int) ceil($total / 25));
    ?>
    <span>Page <?= (int) $page ?> of <?= (int) $pages ?> · <?= (int) $total ?> player<?= $total === 1 ? '' : 's' ?></span>
    <?php if ($page > 1): ?><a class="btn btn--ghost btn--sm" href="players.php?<?= e($qsBase) ?>&page=<?= $page - 1 ?>"><span>Previous</span></a><?php endif; ?>
    <?php if ($page < $pages): ?><a class="btn btn--ghost btn--sm" href="players.php?<?= e($qsBase) ?>&page=<?= $page + 1 ?>"><span>Next</span></a><?php endif; ?>
</div>
<?php whatif_admin_html_foot(); ?>
