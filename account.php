<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';

$dbConfigured = whatif_db_configured();
$db           = whatif_db();
$user         = $db !== null ? whatif_current_user() : null;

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
    'invalid_credentials' => 'That email and password do not match an account.',
    'weak_password'       => 'Please use a password with at least 10 characters.',
    'invalid_email'       => 'Please enter a valid email address.',
    'invalid_name'        => 'Please use 2 to 60 letters, digits, spaces or . \' - for the display name.',
    'missing_credentials' => 'Please enter your email and password.',
    'too_many_attempts'   => 'Too many attempts. Please wait a few minutes and try again.',
    'db_not_configured'   => 'The database is not configured yet.',
    'db_unavailable'      => 'The database could not be reached just now. Please try again later.',
    'server_error'        => 'Something went wrong on the server. Please try again.',
];
$notice = '';
if (isset($_GET['registered'])) {
    $notice = 'Your account is ready. You are signed in.';
} elseif (isset($_GET['signed_in'])) {
    $notice = 'Welcome back. You are signed in.';
} elseif (isset($_GET['signed_out'])) {
    $notice = 'You are signed out.';
} elseif ($hasError) {
    $notice = $errorText[$errorCode] ?? 'Something went wrong, please try again.';
}

/* After a failed sign-in, keep the submitted email so the visitor only has to
   retype the password. Only a valid email address is echoed, escaped. */
$loginEmail = '';
if ($hasError && isset($_GET['email']) && is_string($_GET['email'])) {
    $candidate = strtolower(trim($_GET['email']));
    if (whatif_valid_email($candidate)) {
        $loginEmail = $candidate;
    }
}

require __DIR__ . '/includes/header.php';
?>
<main id="main" class="page">
    <div class="wrap page__wrap">
        <h1 class="page__title">Your threads, <br><em>kept on the shelf.</em></h1>
        <p class="page__lede">An account is optional. The chapter always works without one and keeps your thread in this browser. With the site’s own MySQL database switched on, an account can keep your finished threads across devices.</p>

        <style>
            .acc-box { border-top: 2px solid var(--ink); padding-top: 16px; margin-top: clamp(32px, 4vw, 48px); }
            .acc-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 28px 40px; margin-top: 18px; }
            .acc-form { display: flex; flex-direction: column; gap: 12px; }
            .acc-form label { display: flex; flex-direction: column; gap: 5px; font-size: 11px; font-weight: 600; letter-spacing: .11em; text-transform: uppercase; color: var(--ink-2); }
            .acc-form input { border: 1px solid var(--line-2); border-radius: 0; background: var(--paper-3); padding: 11px 12px; font: inherit; font-size: 15px; letter-spacing: 0; text-transform: none; color: var(--ink); }
            .acc-form input:focus-visible { outline: 2px solid var(--ox); outline-offset: 1px; }
            .acc-form small { font-size: 12px; line-height: 1.5; letter-spacing: 0; text-transform: none; color: var(--muted); font-weight: 400; }
            .acc-msg { margin-top: 14px; padding: 10px 12px; border-left: 2px solid var(--ox); background: var(--paper-3); font-size: 13.5px; line-height: 1.5; color: var(--ink-2); }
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
            @media (max-width: 640px) { .acc-grid { grid-template-columns: 1fr; } }
        </style>

        <?php if (!$dbConfigured): ?>
            <section class="acc-notice" aria-labelledby="accNoDb">
                <h2 id="accNoDb">The database is not configured</h2>
                <p>This copy of WHAT IF? runs in static demo mode. Accounts and saved-thread history are switched off, and nothing is broken: every chapter, map, narration track and ending still works, and your thread stays in this browser.</p>
                <ul>
                    <li>Create a MySQL database and user in cPanel, then import <code>sql/schema.sql</code> in phpMyAdmin.</li>
                    <li>Set the <code>WHATIF_DB_HOST</code>, <code>WHATIF_DB_NAME</code>, <code>WHATIF_DB_USER</code> and <code>WHATIF_DB_PASS</code> environment variables (or edit <code>includes/config.php</code>).</li>
                    <li>Full steps, endpoint reference and the migration for older installs are in <a href="docs/backend.md">docs/backend.md</a>.</li>
                </ul>
            </section>
        <?php elseif ($db === null): ?>
            <section class="acc-notice" role="alert">
                <h2>The database could not be reached</h2>
                <p>The database settings are filled in, but the connection failed. Check the host, name, user and password in <code>includes/config.php</code> and the error log. The chapter still works and keeps your thread in this browser. See <a href="docs/backend.md">docs/backend.md</a>.</p>
            </section>
        <?php elseif ($user === null): ?>
            <section class="acc-box" aria-labelledby="accSignIn">
                <h2 id="accSignIn" style="font-size:clamp(26px,2.6vw,34px);">Sign in or create an account</h2>
                <?php if ($notice !== ''): ?><p class="acc-msg" role="status"><?= e($notice) ?></p><?php endif; ?>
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
                        <label>Display name <input type="text" name="displayName" autocomplete="nickname" required minlength="2" maxlength="60"></label>
                        <label>Email <input type="email" name="email" autocomplete="email" required maxlength="190"></label>
                        <label>Password <input type="password" name="password" autocomplete="new-password" required minlength="10" maxlength="200"><small>At least 10 characters. Stored only as a one-way hash.</small></label>
                        <div class="acc-actions"><button type="submit" class="btn btn--ink btn--sm"><span>Create account</span></button></div>
                    </form>
                </div>
            </section>
        <?php else: ?>
            <section class="acc-box" aria-labelledby="accHello">
                <h2 id="accHello" style="font-size:clamp(26px,2.6vw,34px);">Signed in as <?= e($user['displayName']) ?></h2>
                <p style="margin-top:8px;font-size:14px;color:var(--ink-2);"><?= e($user['email']) ?></p>
                <?php if ($notice !== ''): ?><p class="acc-msg" role="status"><?= e($notice) ?></p><?php endif; ?>
                <p class="acc-msg" id="accJsMsg" role="status" hidden></p>
                <div class="acc-actions">
                    <form method="post" action="api/auth.php?action=logout">
                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                        <button type="submit" class="btn btn--ghost btn--sm"><span>Sign out</span></button>
                    </form>
                </div>
            </section>

            <section class="acc-box" aria-labelledby="accSave">
                <h2 id="accSave" style="font-size:clamp(26px,2.6vw,34px);">Save the thread in this browser</h2>
                <p style="margin-top:8px;font-size:14px;line-height:1.6;color:var(--ink-2);max-width:68ch;">When you finish a chapter, the thread was kept only in this browser. Use the button below to copy one finished thread to your account. The choice path, score and ending are checked on the server against the chapter data.</p>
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
                        /* The ending is looked up through the read-only game hook when the chapter has been opened here;
                           otherwise the server rejects an unknown ending. We send the ending id of the stored run if present. */
                        var endingId = '';
                        try {
                            var hist = JSON.parse(window.localStorage.getItem('whatif.history.' + slug + '.v1') || 'null');
                            if (hist && Array.isArray(hist.runs) && hist.runs.length) endingId = hist.runs[0].endingId || '';
                        } catch (err) { endingId = ''; }
                        btn.disabled = true;
                        /* If the session ended (or was refreshed in another tab) the
                           first try answers 403. Get a fresh token and try once more;
                           if that also fails, the session is gone, so reload to the
                           sign-in form. */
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
