<?php
/**
 * WHAT IF? — Phase 8 static export checks (CLI, reads _site/).
 *
 *   php tools/qa/phase8-static.php
 *
 * Run after `tools/build-static.sh`. Confirms the GitHub Pages export still
 * has its pages, hides the account / leaderboard / admin links, makes no PHP
 * endpoint calls and does not export the server-only pages.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}
$root = dirname(__DIR__, 2);
$site = $root . '/_site';
$pass = 0;
$fail = 0;
function ck(string $name, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    if ($ok) { $pass++; return; }
    $fail++;
    echo "FAIL $name" . ($detail !== '' ? " :: $detail" : '') . "\n";
}

foreach (['index.html', 'scenario.html', 'credits.html', '404.html', '.nojekyll'] as $f) {
    ck("static export has $f", is_file($site . '/' . $f));
}
$index   = is_file($site . '/index.html') ? (string) file_get_contents($site . '/index.html') : '';
$scenario = is_file($site . '/scenario.html') ? (string) file_get_contents($site . '/scenario.html') : '';
$credits = is_file($site . '/credits.html') ? (string) file_get_contents($site . '/credits.html') : '';

foreach (['index' => $index, 'scenario' => $scenario, 'credits' => $credits] as $name => $html) {
    ck("$name.html has no account or leaderboard links", !preg_match('#href="(?:[^"]*/)?(?:account|leaderboard)\.php#', $html) && !str_contains($html, 'href="admin/"'));
    ck("$name.html has no PHP page links left", !preg_match('#href="[^"]*\.php#', $html), '');
}
ck('static footer says accounts, leaderboard and admin need the full site', str_contains($index, 'Accounts, the leaderboard and the admin pages need the full site'));
ck('scenario.html has no backend API urls', str_contains($scenario, 'WHATIF_API = null;') && str_contains($scenario, 'WHATIF_API_THREADS = null;') && str_contains($scenario, 'WHATIF_API_PLAY = null;') && str_contains($scenario, 'WHATIF_SIGNED_IN = false;'));
ck('scenario.html loads the play time module script', str_contains($scenario, 'assets/js/playtime.js'));
ck('static export carries the play time module file', is_file($site . '/assets/js/playtime.js'));
ck('server-only pages are not exported (account, leaderboard, admin, api)', !is_file($site . '/account.html') && !is_file($site . '/leaderboard.html') && !is_dir($site . '/admin') && !is_dir($site . '/api'));
ck('static export has no PHP files at all', glob($site . '/*.php') === [] && glob($site . '/*/*.php') === []);
ck('static export has the new docs', is_file($site . '/docs/phase8-accounts.md') && is_file($site . '/docs/google-sign-in.md') && is_file($site . '/docs/qa-phase8.md'));
ck('static export still has all 41 history pictures', count(glob($site . '/assets/img/history/*.jpg')) === 41, (string) count(glob($site . '/assets/img/history/*.jpg')));

echo "Static export checks: $pass passed, $fail failed\n";
exit($fail === 0 ? 0 : 1);
