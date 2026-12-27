<?php
/**
 * WHAT IF? — admin guard and small admin layout (Phase 8).
 *
 * Admin pages live in /admin/ and need a database. Only a signed-in account
 * with the admin role passes: the role is set by WHATIF_ADMIN_EMAIL or by
 * tools/make-admin.php. There is no default password and no hard-coded login.
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/accounts.php';
require_once dirname(__DIR__) . '/includes/timeline.php';

function whatif_admin_html_head(string $title, string $active): void
{
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header_remove('X-Powered-By');
    ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> — WHAT IF? admin</title>
<link rel="icon" href="../assets/img/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="../assets/css/fonts.css">
<link rel="stylesheet" href="../assets/css/whatif.css">
<link rel="stylesheet" href="../assets/css/visual.css">
<style>
    body.admin { background: var(--paper); color: var(--ink); }
    .adm-head { border-bottom: 2px solid var(--ink); background: var(--paper-2); }
    .adm-head__in { max-width: 1180px; margin: 0 auto; padding: 14px 20px; display: flex; flex-wrap: wrap; gap: 12px 22px; align-items: center; }
    .adm-brand { font-family: var(--serif); font-size: 24px; font-weight: 500; text-decoration: none; color: var(--ink); }
    .adm-brand span { color: var(--ox); }
    .adm-nav { display: flex; flex-wrap: wrap; gap: 6px 16px; align-items: center; font-size: 14px; }
    .adm-nav a { color: var(--ink-2); text-decoration: none; padding-bottom: 2px; border-bottom: 2px solid transparent; }
    .adm-nav a[aria-current="page"], .adm-nav a:hover { color: var(--ink); border-bottom-color: var(--ox); }
    .adm-nav form { margin: 0; }
    .adm-nav button { background: none; border: 0; padding: 0; font: inherit; color: var(--ink-2); cursor: pointer; text-decoration: underline; }
    .adm-wrap { max-width: 1180px; margin: 0 auto; padding: 28px 20px 60px; }
    .adm-wrap h1 { font-family: var(--serif); font-weight: 500; font-size: clamp(28px, 3vw, 40px); line-height: 1.1; margin-bottom: 6px; }
    .adm-lede { font-size: 14px; line-height: 1.6; color: var(--ink-2); max-width: 80ch; }
    .adm-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 14px; margin-top: 22px; }
    .adm-card { border-top: 2px solid var(--ink); background: var(--paper-3); padding: 12px 14px 14px; }
    .adm-card b { display: block; font-family: var(--serif); font-weight: 500; font-size: 30px; line-height: 1.1; }
    .adm-card span { font-size: 10.5px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: var(--muted); }
    .adm-sec { margin-top: 34px; }
    .adm-sec h2 { font-family: var(--serif); font-weight: 500; font-size: 26px; margin-bottom: 8px; }
    .adm-table-wrap { overflow-x: auto; margin-top: 12px; }
    table.adm { width: 100%; border-collapse: collapse; font-size: 13.5px; }
    table.adm th, table.adm td { text-align: left; padding: 8px 9px; border-bottom: 1px solid var(--line); white-space: nowrap; }
    table.adm th { font-size: 10.5px; font-weight: 700; letter-spacing: .09em; text-transform: uppercase; color: var(--muted); border-bottom-color: var(--line-2); }
    table.adm th a { color: inherit; text-decoration: none; }
    table.adm td.num, table.adm th.num { text-align: right; font-variant-numeric: tabular-nums; }
    table.adm tr.is-admin td { background: var(--paper-3); }
    .adm-msg { margin-top: 14px; padding: 10px 12px; border-left: 2px solid var(--ox); background: var(--paper-3); font-size: 13.5px; color: var(--ink-2); }
    .adm-form { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; margin-top: 14px; }
    .adm-form label { display: flex; flex-direction: column; gap: 4px; font-size: 11px; font-weight: 600; letter-spacing: .1em; text-transform: uppercase; color: var(--ink-2); }
    .adm-form input[type="text"], .adm-form input[type="search"], .adm-form select { border: 1px solid var(--line-2); border-radius: 0; background: var(--paper-3); padding: 8px 10px; font: inherit; font-size: 14px; letter-spacing: 0; text-transform: none; color: var(--ink); }
    .adm-actions { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-top: 14px; }
    .adm-actions form { margin: 0; display: inline-flex; gap: 8px; align-items: center; }
    .adm-pill { display: inline-block; padding: 1px 7px; border: 1px solid var(--line-2); font-size: 11px; letter-spacing: .04em; }
    .adm-pill--off { border-color: var(--ox); color: var(--ox); }
    .adm-pill--admin { border-color: var(--ochre); }
    .adm-pager { display: flex; gap: 12px; align-items: center; margin-top: 14px; font-size: 13.5px; }
    .adm-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 24px 34px; margin-top: 20px; }
    .adm-kv { border-top: 1px solid var(--line-2); padding-top: 8px; font-size: 14px; line-height: 1.7; }
    .adm-kv dt { font-size: 10.5px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: var(--muted); }
    .adm-kv dd { margin: 0 0 8px; }
    @media (max-width: 640px) { .adm-head__in { padding: 12px 14px; } .adm-wrap { padding: 20px 14px 44px; } }
</style>
</head>
<body class="admin">
<header class="adm-head">
    <div class="adm-head__in">
        <a class="adm-brand" href="index.php">WHAT IF<span>?</span> admin</a>
        <nav class="adm-nav" aria-label="Admin">
            <a href="index.php"<?= $active === 'home' ? ' aria-current="page"' : '' ?>>Dashboard</a>
            <a href="players.php"<?= $active === 'players' ? ' aria-current="page"' : '' ?>>Players</a>
            <a href="export.php">Export CSV</a>
            <a href="../leaderboard.php">Leaderboard</a>
            <a href="../index.php">View site</a>
            <form method="post" action="../api/auth.php?action=logout">
                <input type="hidden" name="csrf" value="<?= e(whatif_csrf_token()) ?>">
                <button type="submit">Sign out</button>
            </form>
        </nav>
    </div>
</header>
<main class="adm-wrap">
<?php
}

function whatif_admin_html_foot(): void
{
    ?>
</main>
<script src="../assets/js/visual.js" defer></script>
</body>
</html>
<?php
}

/** Stop with a plain refusal page (403) or a setup notice (503). */
function whatif_admin_deny(string $heading, string $text, int $status = 403, string $actionHref = '', string $actionLabel = ''): never
{
    http_response_code($status);
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header_remove('X-Powered-By');
    ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($heading) ?> — WHAT IF? admin</title>
<link rel="stylesheet" href="../assets/css/fonts.css">
<link rel="stylesheet" href="../assets/css/whatif.css">
<link rel="stylesheet" href="../assets/css/visual.css">
</head>
<body class="admin">
<main style="max-width:720px;margin:10vh auto;padding:20px;">
    <h1 style="font-family:var(--serif);font-weight:500;font-size:38px;line-height:1.1;"><?= e($heading) ?></h1>
    <p style="margin-top:12px;font-size:15px;line-height:1.65;color:var(--ink-2);"><?= e($text) ?></p>
    <p style="margin-top:22px;display:flex;flex-wrap:wrap;gap:10px;"><?php if ($actionHref !== '' && $actionLabel !== ''): ?><a class="btn btn--ink" href="<?= e($actionHref) ?>"><span><?= e($actionLabel) ?></span></a><?php endif; ?><a class="btn btn--ghost" href="../index.php"><span>Back to the site</span></a></p>
</main>
</body>
</html>
<?php
    exit;
}

$adminDbConfigured = whatif_db_configured();
$adminDb = whatif_db();
if (!$adminDbConfigured) {
    whatif_admin_deny('Admin needs the database', 'The database is not configured yet. Set the WHATIF_DB_* values first. See docs/cpanel-deployment.md.', 503);
}
if ($adminDb === null) {
    whatif_admin_deny('The database could not be reached', 'Check the database settings and the PHP error log, then try again.', 503);
}
$adminUser = whatif_current_user();
if ($adminUser === null) {
    whatif_admin_deny('Admins only', 'Sign in with the admin account to open this page. Normal accounts are refused.', 403, '../account.php', 'Sign in or create an account');
}
$adminRaw = whatif_find_user($adminDb, (int) $adminUser['id']);
if (!whatif_is_admin($adminRaw ?? $adminUser)) {
    whatif_admin_deny('Admins only', 'Your account does not have the admin role, so this page is closed to you.', 403, '../account.php', 'Switch account');
}
$adminUser['username'] = (string) ($adminRaw['username'] ?? $adminUser['username'] ?? '');

/** Write one admin log row. */
function whatif_admin_log(PDO $db, array $admin, string $action, ?int $targetId, string $targetUsername, string $details): void
{
    $stmt = $db->prepare(
        'INSERT INTO admin_log (admin_id, admin_username, action, target_user_id, target_username, details, created_at)
         VALUES (?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())'
    );
    $stmt->execute([
        (int) $admin['id'], mb_substr((string) ($admin['username'] ?? ('admin#' . $admin['id'])), 0, 40),
        $action, $targetId, mb_substr($targetUsername, 0, 40), mb_substr($details, 0, 255),
    ]);
}
