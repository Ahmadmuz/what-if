<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/accounts.php';

$db        = whatif_db();
$dbOn      = whatif_db_configured() && $db !== null;
$user      = $dbOn ? whatif_current_user() : null;
$csrf      = whatif_csrf_token();
$q         = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$q         = mb_substr($q, 0, 40);
$rows      = [];
$ownRank   = null;
$ownListed = $user !== null ? !$user['leaderboardOptOut'] : false;
$error     = '';

if ($dbOn) {
    try {
        /* The board order: endings reached, eras finished, leads answered, time played. */
        $stmt = $db->query(
            'SELECT id, username, endings_count, eras_finished, leads_answered, total_seconds
             FROM users
             WHERE status = \'active\' AND leaderboard_opt_out = 0
             ORDER BY endings_count DESC, eras_finished DESC, leads_answered DESC, total_seconds DESC, username ASC
             LIMIT 100'
        );
        $all = $stmt->fetchAll();
        $rank = 0;
        foreach ($all as $r) {
            $rank++;
            $r['rank'] = $rank;
            if ($user !== null && (int) $r['id'] === (int) $user['id']) {
                $ownRank = $rank;
            }
            if ($q === '' || stripos((string) $r['username'], $q) !== false) {
                $rows[] = $r;
            }
        }
        if ($user !== null && $ownRank === null && $ownListed) {
            $raw = whatif_find_user($db, (int) $user['id']);
            $stats = whatif_player_stats($db, $raw ?? $user);
            $ownRank = $stats['rank'];
        }
    } catch (Throwable $e) {
        error_log('WHAT IF? leaderboard failed: ' . $e->getMessage());
        $dbOn = false;
        $error = 'The leaderboard could not be loaded just now. Please try again later.';
    }
}

$pageTitle = 'Leaderboard — WHAT IF?';
$active    = 'leaderboard';
$bodyClass = 'page-leaderboard';
$extraJs   = [];
require __DIR__ . '/includes/header.php';
?>
<main id="main" class="page">
    <div class="wrap page__wrap">
        <h1 class="page__title">The readers’ board. <br><em>Threads counted.</em></h1>
        <p class="page__lede">Players are ranked by endings reached, then eras finished, then leads answered, then time played. Only usernames and these numbers are shown. Guests are never listed, and emails are never shown.</p>

        <style>
            .lb-box { border-top: 2px solid var(--ink); padding-top: 16px; margin-top: clamp(28px, 4vw, 44px); }
            .lb-search { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; margin-top: 14px; }
            .lb-search label { display: flex; flex-direction: column; gap: 5px; font-size: 11px; font-weight: 600; letter-spacing: .11em; text-transform: uppercase; color: var(--ink-2); }
            .lb-search input { border: 1px solid var(--line-2); border-radius: 0; background: var(--paper-3); padding: 9px 11px; font: inherit; font-size: 15px; letter-spacing: 0; text-transform: none; color: var(--ink); min-width: 220px; }
            .lb-table-wrap { overflow-x: auto; margin-top: 18px; }
            .lb-table { width: 100%; border-collapse: collapse; font-size: 14px; }
            .lb-table th, .lb-table td { text-align: left; padding: 10px 10px; border-bottom: 1px solid var(--line); white-space: nowrap; }
            .lb-table th { font-size: 10.5px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: var(--muted); border-bottom-color: var(--line-2); }
            .lb-table td.num, .lb-table th.num { text-align: right; font-variant-numeric: tabular-nums; }
            .lb-table tr.is-me td { background: var(--paper-3); font-weight: 600; }
            .lb-table .lb-user { font-family: var(--serif); font-size: 20px; font-weight: 500; }
            .lb-me { margin-top: 16px; padding: 12px 14px; border-left: 2px solid var(--ochre); background: var(--paper-3); font-size: 13.5px; line-height: 1.6; color: var(--ink-2); }
            .lb-msg { margin-top: 14px; padding: 10px 12px; border-left: 2px solid var(--ox); background: var(--paper-3); font-size: 13.5px; color: var(--ink-2); }
            .lb-actions { margin-top: 14px; display: flex; flex-wrap: wrap; gap: 12px; align-items: center; }
            .lb-empty { margin-top: 18px; font-size: 14px; color: var(--ink-2); }
        </style>

        <?php if (!$dbOn): ?>
            <section class="lb-box">
                <h2 style="font-size:26px;">The leaderboard needs the full site</h2>
                <?php if ($error !== ''): ?><p class="lb-msg"><?= e($error) ?></p><?php endif; ?>
                <p class="lb-empty">This copy has no database connection, so there is no board to show. The chapter still works and keeps your thread in this browser. The owner can switch the database on as described in <a href="docs/cpanel-deployment.md">docs/cpanel-deployment.md</a>.</p>
            </section>
        <?php else: ?>
            <?php if (isset($_GET['optout'])): ?>
                <p class="lb-msg" role="status">Your leaderboard setting is saved.</p>
            <?php endif; ?>

            <section class="lb-box" aria-labelledby="lbBoardTitle">
                <h2 id="lbBoardTitle" style="font-size:clamp(24px,2.4vw,30px);">Top 100 players</h2>
                <form class="lb-search" method="get" action="leaderboard.php" role="search">
                    <label>Search by username
                        <input type="search" name="q" maxlength="40" value="<?= e($q) ?>" placeholder="For example: reader_1">
                    </label>
                    <button type="submit" class="btn btn--ink btn--sm"><span>Search</span></button>
                    <?php if ($q !== ''): ?><a class="btn btn--ghost btn--sm" href="leaderboard.php"><span>Clear</span></a><?php endif; ?>
                </form>

                <?php if (!$rows): ?>
                    <p class="lb-empty"><?= $q !== '' ? 'No listed player matches that username.' : 'No player is on the board yet. Sign in and play to take the first place.' ?></p>
                <?php else: ?>
                    <div class="lb-table-wrap">
                        <table class="lb-table">
                            <thead>
                                <tr>
                                    <th class="num" scope="col">Rank</th>
                                    <th scope="col">Player</th>
                                    <th class="num" scope="col">Endings reached</th>
                                    <th class="num" scope="col">Eras finished</th>
                                    <th class="num" scope="col">Leads answered</th>
                                    <th class="num" scope="col">Time played</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($rows as $r): $me = $user !== null && (int) $r['id'] === (int) $user['id']; ?>
                                <tr<?= $me ? ' class="is-me" aria-current="true"' : '' ?>>
                                    <td class="num"><?= (int) $r['rank'] ?></td>
                                    <td><span class="lb-user"><?= e((string) $r['username']) ?></span><?= $me ? ' (you)' : '' ?></td>
                                    <td class="num"><?= (int) $r['endings_count'] ?></td>
                                    <td class="num"><?= (int) $r['eras_finished'] ?></td>
                                    <td class="num"><?= (int) $r['leads_answered'] ?></td>
                                    <td class="num"><?= e(whatif_fmt_time((int) $r['total_seconds'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <?php if ($user !== null): ?>
                    <div class="lb-me">
                        <?php if ($ownListed): ?>
                            You are on the public board<?= $ownRank !== null ? ' at rank ' . (int) $ownRank : '' ?>. Your full stats are on your <a href="account.php">account page</a>.
                        <?php else: ?>
                            You are hidden from the public board. Your stats still count; join again to be listed.
                        <?php endif; ?>
                    </div>
                    <div class="lb-actions">
                        <form method="post" action="api/account.php">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <input type="hidden" name="action" value="leaderboard_optout">
                            <input type="hidden" name="listed" value="<?= $ownListed ? 'false' : 'true' ?>">
                            <input type="hidden" name="return" value="leaderboard">
                            <button type="submit" class="btn btn--ghost btn--sm"><span><?= $ownListed ? 'Leave the public leaderboard' : 'Join the public leaderboard' ?></span></button>
                        </form>
                        <a class="btn btn--ghost btn--sm" href="account.php"><span>Your account</span></a>
                    </div>
                <?php else: ?>
                    <div class="lb-actions">
                        <a class="btn btn--ghost btn--sm" href="account.php"><span>Sign in to join the board</span></a>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <p class="page__back"><a class="btn btn--ghost" href="index.php"><?= icon('back') ?><span>Back to the homepage</span></a></p>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
