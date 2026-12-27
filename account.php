<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/accounts.php';

$dbConfigured = whatif_db_configured();
$db           = whatif_db();

/* ---- Email confirmation link: account.php?verify=<token> (single use) ---- */
if ($db !== null && isset($_GET['verify']) && is_string($_GET['verify'])) {
    $uid = whatif_token_consume($db, 'verify', trim($_GET['verify']));
    if ($uid !== null) {
        try {
            $up = $db->prepare('UPDATE users SET email_verified = 1, email_verified_at = UTC_TIMESTAMP() WHERE id = ?');
            $up->execute([$uid]);
        } catch (Throwable $e) {
            error_log('WHAT IF? verify update failed: ' . $e->getMessage());
            header('Location: account.php?error=server_error', true, 303);
            exit;
        }
        header('Location: account.php?verified=1', true, 303);
        exit;
    }
    header('Location: account.php?error=invalid_token', true, 303);
    exit;
}

$user = $db !== null ? whatif_current_user() : null;

$pageTitle = 'Your account — WHAT IF?';
$active    = 'account';
$bodyClass = 'page-account';
$extraJs   = ['js/core.js'];

/* Saved threads for the signed-in visitor (server-side list). */
$runs = [];
if ($user !== null && $db !== null) {
    try {
        $stmt = $db->prepare(
            'SELECT scenario_slug, ending_id, ending_title, knowledge, choice_ids, created_at
             FROM user_runs WHERE user_id = ? ORDER BY id DESC LIMIT 50'
        );
        $stmt->execute([$user['id']]);
        $runs = $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('WHAT IF? account runs failed: ' . $e->getMessage());
        $runsError = true;
    }
}

$playerStats = null;
$isAdmin     = false;
if ($user !== null && $db !== null) {
    $rawRow = whatif_find_user($db, (int) $user['id']);
    $playerStats = whatif_player_stats($db, $rawRow ?? $user);
    $isAdmin = whatif_is_admin($rawRow ?? $user);
}

/* Scenarios whose completed browser thread can be saved (read from localStorage). */
$saveScenarios = [];
foreach (whatif_data()['cards'] ?? [] as $card) {
    $sc = whatif_scenario($card['slug']);
    if ($sc !== null && isset($sc['nodes'])) {
        $saveScenarios[] = ['slug' => $card['slug'], 'title' => $card['title'], 'nodes' => count($sc['nodes'])];
    }
}

$csrf  = whatif_csrf_token();
/* Only known error codes are shown; anything else in the query string is
   replaced by a generic message so the page never reflects free text. */
$hasError  = isset($_GET['error']);
$errorCode = whatif_str($_GET['error'] ?? '');
$errorText = [
    'csrf_failed'         => 'The security token had expired. Please try again.',
    'session_expired'     => 'Your session had ended. Please try again.',
    'email_taken'         => 'That email address already has an account. Try signing in instead.',
    'username_taken'      => 'That username is already taken. Please choose another.',
    'invalid_username'    => 'Please use 3 to 20 letters, numbers or underscore for the username.',
    'reserved_username'   => 'That username is kept for the site. Please choose another.',
    'offensive_username'  => 'Please choose a different username.',
    'blocked_domain'      => 'Please use a different email address. That domain is a temporary inbox.',
    'role_address'        => 'Please use your own email address, not a role address such as info@ or admin@.',
    'random_address'      => 'Please use a real email address. That one looks made up.',
    'invalid_credentials' => 'That email and password do not match an account. If you are new here, create an account first.',
    'weak_password'       => 'Please use a password with at least 10 characters that is not a common password.',
    'invalid_email'       => 'Please enter a valid email address.',
    'invalid_name'        => 'Please use 2 to 60 letters, digits, spaces or . \' - for the display name.',
    'missing_credentials' => 'Please enter your email and password.',
    'too_many_attempts'   => 'Too many attempts. Please wait a few minutes and try again.',
    'db_not_configured'   => 'The database is not configured yet.',
    'db_unavailable'      => 'The database could not be reached just now. Please try again later.',
    'server_error'        => 'Something went wrong on the server. Please try again.',
    'google_off'          => 'Google sign-in is off on this site.',
    'google_failed'       => 'Google sign-in did not finish. Please try again.',
    'google_cancelled'    => 'Google sign-in was cancelled. Please try again.',
    'cross_origin'        => 'Your browser blocked the security check. Reload the page and try again.',
    'bad_json'            => 'The form could not be read. Please try again.',
    'payload_too_large'   => 'That request was too large. Please try again.',
    'method_not_allowed'  => 'That action is not allowed. Please try again.',
    'unknown_action'      => 'That action is not known. Reload the page and try again.',
    'invalid_token'       => 'That link is no longer valid. It may have been used already or expired.',
    'account_disabled'    => 'This account is disabled. Please contact the site owner.',
    'not_logged_in'       => 'Please sign in first.',
    'already_verified'    => 'Your email is already confirmed.',
];
$notice = '';
$noticeOk = true;
if (isset($_GET['registered'])) {
    $notice = 'Your account is ready. You are signed in.';
} elseif (isset($_GET['signed_in'])) {
    $notice = 'Welcome back. You are signed in.';
} elseif (isset($_GET['signed_out'])) {
    $notice = 'You are signed out.';
} elseif (isset($_GET['verified'])) {
    $notice = 'Your email address is confirmed.';
} elseif (isset($_GET['reset_done'])) {
    $notice = 'Your password is changed. Please sign in with the new password.';
} elseif (isset($_GET['reset_sent'])) {
    $notice = 'If that email has an account, a reset link has been sent.';
} elseif (isset($_GET['verification_sent'])) {
    $notice = 'A new confirmation link has been sent.';
} elseif (isset($_GET['optout'])) {
    $notice = 'Your leaderboard setting is saved.';
} elseif ($hasError) {
    $notice = $errorText[$errorCode] ?? 'Something went wrong, please try again.';
    $noticeOk = false;
}

/* After a failed sign-in, keep the submitted email (and username) so the
   visitor only has to retype the password. Only valid values are echoed. */
$loginEmail = '';
$registerUsername = '';
if ($hasError && isset($_GET['email']) && is_string($_GET['email'])) {
    $candidate = strtolower(trim($_GET['email']));
    if (whatif_valid_email($candidate)) {
        $loginEmail = $candidate;
    }
}
if ($hasError && isset($_GET['username']) && is_string($_GET['username'])) {
    $cand = trim($_GET['username']);
    if (whatif_username_error($cand) === null) {
        $registerUsername = $cand;
    }
}

$googleOn   = whatif_google_configured();
$mailOn     = whatif_mail_configured();
$resetToken = ($db !== null && isset($_GET['reset']) && is_string($_GET['reset']) && preg_match('/^[0-9a-f]{64}$/', $_GET['reset']))
    ? $_GET['reset'] : '';
if ($resetToken !== '') {
    $notice = 'Choose a new password for your account.';
    $noticeOk = true;
}

require __DIR__ . '/includes/header.php';
?>
<main id="main" class="page">
    <div class="wrap page__wrap">
        <h1 class="page__title">Your threads, <br><em>kept on the shelf.</em></h1>
        <p class="page__lede">An account is optional. The chapter always works without one and keeps your thread in this browser. With the site’s own MySQL database switched on, an account keeps your finished threads across devices and counts your play time on the leaderboard.</p>

        <style>
            .acc-box { border-top: 2px solid var(--ink); padding-top: 16px; margin-top: clamp(32px, 4vw, 48px); }
            .acc-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 28px 40px; margin-top: 18px; }
            .acc-form { display: flex; flex-direction: column; gap: 12px; }
            .acc-form label { display: flex; flex-direction: column; gap: 5px; font-size: 11px; font-weight: 600; letter-spacing: .11em; text-transform: uppercase; color: var(--ink-2); }
            .acc-form input { border: 1px solid var(--line-2); border-radius: 0; background: var(--paper-3); padding: 11px 12px; font: inherit; font-size: 15px; letter-spacing: 0; text-transform: none; color: var(--ink); }
            .acc-form input:focus-visible { outline: 2px solid var(--ox); outline-offset: 1px; }
            .acc-form small { font-size: 12px; line-height: 1.5; letter-spacing: 0; text-transform: none; color: var(--muted); font-weight: 400; }
            .acc-msg { margin-top: 14px; padding: 10px 12px; border-left: 2px solid var(--ox); background: var(--paper-3); font-size: 13.5px; line-height: 1.5; color: var(--ink-2); }
            .acc-msg--ok { border-left-color: var(--ochre); }
            .acc-msg[hidden] { display: none; }
            .acc-list { margin-top: 14px; border-top: 1px solid var(--line-2); }
            .acc-run { display: flex; flex-wrap: wrap; gap: 4px 14px; align-items: baseline; padding: 11px 0; border-bottom: 1px solid var(--line); font-size: 13px; }
            .acc-run b { font-family: var(--serif); font-weight: 500; font-size: 20px; line-height: 1.1; }
            .acc-run span { color: var(--muted); font-size: 12px; letter-spacing: .04em; }
            .acc-actions { margin-top: 18px; display: flex; flex-wrap: wrap; gap: 12px; align-items: center; }
            .acc-notice { margin-top: clamp(28px, 4vw, 40px); border: 1px solid var(--line-2); background: var(--paper-3); padding: 18px 18px 16px; }
            .acc-notice h2 { font-size: 26px; margin-bottom: 8px; }
            .acc-notice p, .acc-notice li { font-size: 14px; line-height: 1.65; color: var(--ink-2); }
            .acc-notice ul { margin: 10px 0 0 16px; list-style: disc; }
            .acc-notice code { white-space: nowrap; }
            .acc-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px 22px; margin-top: 18px; }
            .acc-stat { border-top: 1px solid var(--line-2); padding-top: 8px; }
            .acc-stat b { display: block; font-family: var(--serif); font-weight: 500; font-size: 28px; line-height: 1.1; }
            .acc-stat span { font-size: 11px; font-weight: 600; letter-spacing: .1em; text-transform: uppercase; color: var(--muted); }
            .acc-google { margin-top: 16px; }
            .acc-off { margin-top: 12px; font-size: 13px; color: var(--muted); }
            .acc-line { margin-top: 16px; font-size: 13.5px; line-height: 1.6; color: var(--ink-2); max-width: 72ch; }
            .acc-details { margin-top: 18px; }
            .acc-details summary { cursor: pointer; font-size: 14px; font-weight: 600; }
            @media (max-width: 640px) { .acc-grid { grid-template-columns: 1fr; } .acc-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        </style>

        <?php if (!$dbConfigured): ?>
            <section class="acc-notice" aria-labelledby="accNoDb">
                <h2 id="accNoDb">The database is not configured</h2>
                <p>This copy of WHAT IF? runs in static demo mode. Accounts, the leaderboard and saved-thread history are switched off, and nothing is broken: every chapter, map, narration track and ending still works, and your thread stays in this browser.</p>
                <ul>
                    <li>Create a MySQL database and user in cPanel, then import <code>sql/schema.sql</code> in phpMyAdmin (or <code>sql/migrations/phase8-accounts.sql</code> on an older install).</li>
                    <li>Set the <code>WHATIF_DB_HOST</code>, <code>WHATIF_DB_NAME</code>, <code>WHATIF_DB_USER</code> and <code>WHATIF_DB_PASS</code> environment variables (or edit <code>includes/config.php</code>).</li>
                    <li>Full steps, endpoint reference and the migration for older installs are in <a href="docs/cpanel-deployment.md">docs/cpanel-deployment.md</a> and <a href="docs/backend.md">docs/backend.md</a>.</li>
                </ul>
            </section>
        <?php elseif ($db === null): ?>
            <section class="acc-notice" role="alert">
                <h2>The database could not be reached</h2>
                <p>The database settings are filled in, but the connection failed. Check the host, name, user and password in <code>includes/config.php</code> and the error log. The chapter still works and keeps your thread in this browser. See <a href="docs/backend.md">docs/backend.md</a>.</p>
            </section>
        <?php elseif ($resetToken !== ''): ?>
            <section class="acc-box" aria-labelledby="accReset">
                <h2 id="accReset" style="font-size:clamp(26px,2.6vw,34px);">Choose a new password</h2>
                <?php if ($notice !== ''): ?><p class="acc-msg acc-msg--ok" role="status"><?= e($notice) ?></p><?php endif; ?>
                <form class="acc-form" method="post" action="api/auth.php?action=reset" style="max-width:440px;margin-top:18px;">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    <input type="hidden" name="token" value="<?= e($resetToken) ?>">
                    <label>New password <input type="password" name="password" autocomplete="new-password" required minlength="10" maxlength="200"><small>At least 10 characters, not a common password. The link works once and expires in 1 hour.</small></label>
                    <div class="acc-actions"><button type="submit" class="btn btn--ink btn--sm"><span>Save the new password</span></button></div>
                </form>
            </section>
        <?php elseif ($user === null): ?>
            <section class="acc-box" aria-labelledby="accSignIn">
                <h2 id="accSignIn" style="font-size:clamp(26px,2.6vw,34px);">Sign in or create an account</h2>
                <?php if ($notice !== ''): ?><p class="acc-msg<?= $noticeOk ? ' acc-msg--ok' : '' ?>" role="status"><?= e($notice) ?></p><?php endif; ?>
                <p class="acc-msg" id="accJsMsg" role="status" hidden></p>
                <div class="acc-grid">
                    <form class="acc-form" id="accLogin" method="post" action="api/auth.php?action=login" aria-labelledby="accLoginH">
                        <h3 id="accLoginH" style="font-size:22px;">Sign in</h3>
                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                        <label>Email <input type="email" name="email" autocomplete="email" required maxlength="190" value="<?= e($loginEmail) ?>"></label>
                        <label>Password <input type="password" name="password" autocomplete="current-password" required minlength="10" maxlength="200"<?= $loginEmail !== '' ? ' autofocus' : '' ?>></label>
                        <div class="acc-actions"><button type="submit" class="btn btn--ink btn--sm"><span>Sign in</span></button></div>
                    </form>
                    <form class="acc-form" id="accRegister" method="post" action="api/auth.php?action=register" aria-labelledby="accRegisterH">
                        <h3 id="accRegisterH" style="font-size:22px;">Create an account</h3>
                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                        <label>Username <input type="text" name="username" autocomplete="username" required minlength="3" maxlength="20" pattern="[A-Za-z0-9_]{3,20}" value="<?= e($registerUsername) ?>"><small>3 to 20 letters, numbers or underscore. Shown on the leaderboard.</small></label>
                        <label>Display name <input type="text" name="displayName" autocomplete="nickname" required minlength="2" maxlength="60"></label>
                        <label>Email <input type="email" name="email" autocomplete="email" required maxlength="190"><small>We send one confirmation link. Temporary inboxes are refused.</small></label>
                        <label>Password <input type="password" name="password" autocomplete="new-password" required minlength="10" maxlength="200"><small>At least 10 characters. Not a common password. Stored only as a one-way hash.</small></label>
                        <div class="acc-actions"><button type="submit" class="btn btn--ink btn--sm"><span>Create account</span></button></div>
                    </form>
                </div>

                <div class="acc-google">
                    <?php if ($googleOn): ?>
                        <a class="btn btn--ghost btn--sm" href="api/auth.php?action=google_start"><span>Sign in with Google</span></a>
                    <?php else: ?>
                        <p class="acc-off">Google sign-in is off on this site. Use the email and password forms above.</p>
                    <?php endif; ?>
                </div>

                <p class="acc-line">Guest progress stays in this browser. If you create an account or sign in, you can save a finished thread to your account and it counts toward your player stats.</p>
                <?php if (!$mailOn): ?>
                    <p class="acc-off">Email sending is off on this copy. Confirmation and reset links are written to the server log so the owner can test them.</p>
                <?php endif; ?>

                <details class="acc-details">
                    <summary>Forgot your password?</summary>
                    <form class="acc-form" method="post" action="api/auth.php?action=forgot" style="max-width:440px;margin-top:14px;">
                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                        <label>Email <input type="email" name="email" autocomplete="email" required maxlength="190"></label>
                        <div class="acc-actions"><button type="submit" class="btn btn--ghost btn--sm"><span>Send a reset link</span></button></div>
                    </form>
                </details>
            </section>
        <?php else: ?>
            <section class="acc-box" aria-labelledby="accHello">
                <h2 id="accHello" style="font-size:clamp(26px,2.6vw,34px);">Signed in as <?= e($user['displayName'] !== '' ? $user['displayName'] : $user['username']) ?></h2>
                <p style="margin-top:8px;font-size:14px;color:var(--ink-2);">@<?= e($user['username']) ?> · <?= e($user['email']) ?><?= $user['emailVerified'] ? ' · Email confirmed' : ' · Email not confirmed yet' ?><?= $user['googleLinked'] ? ' · Google linked' : '' ?></p>
                <?php if ($notice !== ''): ?><p class="acc-msg<?= $noticeOk ? ' acc-msg--ok' : '' ?>" role="status"><?= e($notice) ?></p><?php endif; ?>
                <p class="acc-msg" id="accJsMsg" role="status" hidden></p>

                <?php if (!$user['emailVerified']): ?>
                    <p class="acc-msg">Your email is not confirmed yet. Open the link we sent you, or ask for a new one.</p>
                    <?php if (!$mailOn): ?><p class="acc-off">Email sending is off on this copy. The confirmation link is written to the server log (and <code>WHATIF_MAIL_LOG</code> when set) so the owner can test it.</p><?php endif; ?>
                    <div class="acc-actions">
                        <form method="post" action="api/auth.php?action=resend_verify">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <button type="submit" class="btn btn--ghost btn--sm"><span>Send a new confirmation link</span></button>
                        </form>
                    </div>
                <?php endif; ?>

                <div class="acc-stats" aria-label="Your play stats">
                    <div class="acc-stat"><b><?= $playerStats && $playerStats['rank'] !== null ? (int) $playerStats['rank'] : '—' ?></b><span>Leaderboard rank</span></div>
                    <div class="acc-stat"><b><?= (int) ($playerStats['endings_count'] ?? 0) ?></b><span>Endings reached</span></div>
                    <div class="acc-stat"><b><?= (int) ($playerStats['eras_finished'] ?? 0) ?></b><span>Eras finished</span></div>
                    <div class="acc-stat"><b><?= (int) ($playerStats['leads_answered'] ?? 0) ?></b><span>Leads answered</span></div>
                    <div class="acc-stat"><b><?= e(whatif_fmt_time((int) ($playerStats['total_seconds'] ?? 0))) ?></b><span>Time played</span></div>
                    <div class="acc-stat"><b><?= e(whatif_fmt_time((int) ($playerStats['seconds_24h'] ?? 0))) ?></b><span>Last 24 hours</span></div>
                    <div class="acc-stat"><b><?= (int) ($playerStats['runs_count'] ?? 0) ?></b><span>Runs</span></div>
                    <div class="acc-stat"><b><?= $playerStats && $playerStats['listed'] ? 'Listed' : 'Hidden' ?></b><span>Public board</span></div>
                </div>
                <?php if ($playerStats && !$playerStats['listed']): ?>
                    <p class="acc-line">You are hidden from the public leaderboard. Your stats above still count. <a href="leaderboard.php">Open the leaderboard</a>.</p>
                <?php elseif ($playerStats): ?>
                    <p class="acc-line">Your row is listed on the <a href="leaderboard.php">public leaderboard</a>. Only your username and the numbers above are shown, never your email.</p>
                <?php endif; ?>

                <div class="acc-actions">
                    <form method="post" action="api/account.php">
                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                        <input type="hidden" name="action" value="leaderboard_optout">
                        <input type="hidden" name="listed" value="<?= $playerStats && $playerStats['listed'] ? 'false' : 'true' ?>">
                        <input type="hidden" name="return" value="account">
                        <button type="submit" class="btn btn--ghost btn--sm"><span><?= $playerStats && $playerStats['listed'] ? 'Leave the public leaderboard' : 'Join the public leaderboard' ?></span></button>
                    </form>
                    <?php if ($isAdmin): ?>
                        <a class="btn btn--ghost btn--sm" href="admin/"><span>Admin</span></a>
                    <?php endif; ?>
                    <form method="post" action="api/auth.php?action=logout">
                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                        <button type="submit" class="btn btn--ghost btn--sm"><span>Sign out</span></button>
                    </form>
                </div>
            </section>

            <section class="acc-box" aria-labelledby="accSave">
                <h2 id="accSave" style="font-size:clamp(26px,2.6vw,34px);">Save the thread in this browser</h2>
                <p style="margin-top:8px;font-size:14px;line-height:1.6;color:var(--ink-2);max-width:68ch;">When you finish a chapter, the thread was kept only in this browser. Use the button below to copy one finished thread to your account. The choice path, score and ending are checked on the server against the chapter data.</p>
                <p class="acc-line">Guest progress stays in this browser until you save it. Choose “Save” below to merge a finished guest thread into your account; your account thread list then keeps it across devices.</p>
                <div class="acc-actions" id="accSaveList">
                    <?php foreach ($saveScenarios as $sc): ?>
                        <button type="button" class="btn btn--ghost btn--sm acc-save" data-slug="<?= e($sc['slug']) ?>" data-nodes="<?= (int) $sc['nodes'] ?>"><span>Save: <?= e($sc['title']) ?></span></button>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="acc-box" aria-labelledby="accRuns">
                <h2 id="accRuns" style="font-size:clamp(26px,2.6vw,34px);">Saved threads</h2>
                <?php if (!empty($runsError)): ?>
                    <p class="acc-msg">Saved threads could not be loaded just now. Please try again later.</p>
                <?php elseif (!$runs): ?>
                    <p style="margin-top:8px;font-size:14px;color:var(--ink-2);">No finished thread is saved to this account yet.</p>
                <?php else: ?>
                    <ol class="acc-list">
                        <?php foreach ($runs as $r):
                            $ids = json_decode((string) $r['choice_ids'], true);
                            $ids = is_array($ids) ? $ids : [];
                        ?>
                            <li class="acc-run">
                                <b><?= e((string) $r['ending_title']) ?></b>
                                <span><?= e((string) $r['scenario_slug']) ?> · score <?= (int) $r['knowledge'] >= 0 ? '+' : '' ?><?= (int) $r['knowledge'] ?> · <?= count($ids) ?> choices · <?= e((string) $r['created_at']) ?> UTC</span>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </section>

            <script>
            (function () {
                'use strict';
                var csrf = <?= whatif_json($csrf) ?>;
                var runsUrl = 'api/runs.php';
                var msg = document.getElementById('accJsMsg');
                function say(text, bad) {
                    if (!msg) return;
                    msg.hidden = false;
                    msg.style.borderLeftColor = bad ? 'var(--ox)' : 'var(--ochre)';
                    msg.textContent = text;
                }
                Array.prototype.forEach.call(document.querySelectorAll('.acc-save'), function (btn) {
                    btn.addEventListener('click', function () {
                        var slug = btn.getAttribute('data-slug');
                        var nodes = parseInt(btn.getAttribute('data-nodes'), 10) || 0;
                        var ids = [];
                        try {
                            var raw = window.localStorage.getItem('whatif.timeline.' + slug + '.v1');
                            var data = raw ? JSON.parse(raw) : null;
                            if (data && Array.isArray(data.ids)) ids = data.ids.filter(function (x) { return typeof x === 'string'; });
                        } catch (err) { ids = []; }
                        if (!nodes || ids.length !== nodes) {
                            say('This browser holds no finished thread for that chapter yet. Play to an ending first, then come back.', true);
                            return;
                        }
                        var endingId = '';
                        try {
                            var hist = JSON.parse(window.localStorage.getItem('whatif.history.' + slug + '.v1') || 'null');
                            if (hist && Array.isArray(hist.runs) && hist.runs.length) endingId = hist.runs[0].endingId || '';
                        } catch (err) { endingId = ''; }
                        btn.disabled = true;
                        function postRun(token, retried) {
                            return fetch(runsUrl, {
                                method: 'POST',
                                credentials: 'same-origin',
                                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': token, 'Accept': 'application/json' },
                                body: JSON.stringify({ scenario: slug, endingId: endingId, choiceIds: ids })
                            }).then(function (r) { return r.json().then(function (d) { return { status: r.status, d: d }; }); })
                              .then(function (res) {
                                  if (res.d && res.d.ok) { say('Saved. Your thread is now on your account.', false); window.location.reload(); return null; }
                                  if (res.status === 403 && !retried) {
                                      return fetch('api/auth.php?action=csrf', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                                          .then(function (r) { return r.ok ? r.json() : null; })
                                          .then(function (d) {
                                              if (d && d.csrf) { csrf = d.csrf; return postRun(d.csrf, true); }
                                              btn.disabled = false; say('Not saved: the session had ended. Reload the page and sign in again.', true);
                                              return null;
                                          });
                                  }
                                  if (res.status === 403 || res.status === 401) {
                                      say('Your session had ended. Reloading to the sign-in form.', true);
                                      window.setTimeout(function () { window.location.reload(); }, 1200);
                                      return null;
                                  }
                                  btn.disabled = false;
                                  say('Not saved: ' + ((res.d && res.d.error) || 'unknown error') + '.', true);
                                  return null;
                              });
                        }
                        postRun(csrf, false)
                          .catch(function () { btn.disabled = false; say('Not saved: the server could not be reached.', true); });
                    });
                });
            })();
            </script>
        <?php endif; ?>

        <p class="page__back"><a class="btn btn--ghost" href="index.php"><?= icon('back') ?><span>Back to the homepage</span></a></p>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
