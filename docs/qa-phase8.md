# WHAT IF? — Phase 8 QA record (players, leaderboard, play time, admin)

Date: 27 December 2026. Phase 7 is accepted and unchanged in content: no scene
text, choice, rule, ending or picture was edited. The static GitHub Pages
export still exports only the game pages.

Environment: PHP 8.3.6, Node 24.22.1, MariaDB 10.11.14 on port 3307. PHP
server 8109 with the Phase 8 test database, PHP server 8105 without a database
(`WHATIF_THROTTLE_OFF=1` for the auth test), `_site` static export on 8110.

## Results

| Suite | Result |
| --- | --- |
| `php -l` every changed PHP file, `node --check` every changed JS/MJS file | clean |
| `tools/qa/phase7-content.mjs` | 5420 / 5420 |
| `tools/qa/phase7-data.php` | 2802 / 2802 |
| `tools/qa/phase7-timeline.mjs` | 77 / 77 |
| `tools/test-threads.php` no database | 4 / 4 |
| `tools/test-threads.php` with MariaDB | 24 / 24 |
| `tools/qa/phase7-browser.mjs` PHP | 121 / 121 |
| `tools/qa/phase7-browser.mjs` static | 125 / 125 |
| `tools/qa/phase7-browser.mjs` static, live GitHub Pages | 125 / 125 |
| `tools/test-backend.php` (no DB) | 38 / 38 |
| `tools/test-backend-db.php` | 97 / 97 |
| `tools/qa/phase6-1-csrf.mjs` PHP + MariaDB | 37 / 37 |
| `tools/qa/phase6-1-csrf.mjs` static | 7 / 7 |
| `tools/qa/phase5-browser.mjs` PHP (no DB) | 49 / 49 |
| `tools/qa/phase5-browser.mjs` static | 48 / 48 |
| `tools/qa/phase6-a11y.mjs` | 27 / 27 |
| `tools/qa/phase6-audio.mjs` | 37 / 37 |
| **Phase 8 new:** `tools/test-phase8.php` with MariaDB | 110 / 110 |
| **Phase 8 new:** `tools/test-phase8.php` no database | 14 / 14 |
| **Phase 8 new:** `tools/qa/phase8-playtime.mjs` | 18 / 18 |
| **Phase 8 new:** `tools/qa/phase8-static.php` | 19 / 19 |

Total local run: **9074 checks, 0 failed** (Phase 7 total 8913 + 161 new).
The live GitHub Pages run (125) is the same suite as the static browser run
and is not counted again. On the live site: the home page has the plain
footer line, `scenario.html` has `WHATIF_API = null` and
`WHATIF_API_PLAY = null`, `assets/js/playtime.js` and `docs/qa-phase8.md`
return 200, and `/admin/` returns 404.

Migration test: a database made from the Phase 7 `sql/schema.sql` with one
existing user row (`Old.User+tag@Example.com`) imported
`sql/migrations/phase8-accounts.sql` cleanly: 12 tables after the run, the
old row got `username = player1`, `email_key = old.user@example.com`,
`role = user`, `status = active`, `email_verified = 0`.

## What the new tests cover

**`tools/test-phase8.php` (HTTP against the running site; 110 DB checks + 14 no-DB):**
- Sign-up with email, password and username; weak/short/common/NUL passwords
  refused; password stored as a hash (never plain); auto-username for old
  clients; sign-in, sign-out.
- Blocked email domains (Mailinator, 10minutemail, Guerrilla Mail, temp-mail,
  subdomains), role addresses (`info@`, `admin@`, `postmaster@`), obviously
  random local parts, and a `+tag` alias refused as a second account.
- Username too short/long, bad characters, email address, URL, reserved
  names (`admin`, `whatif`, `buffy`), offensive word, duplicate (case
  insensitive) with a clear error.
- Email verification link works once; second use refused.
- Login rate limit: repeated wrong passwords give `429`, and a correct
  password is refused while the bucket is full.
- Password reset: forgot always gives the same answer; reset link works once;
  second use `invalid_token`; old password stops working.
- Play time: first heartbeat credited; immediate repeat credits 0 (no
  inflation); opposite-order progress test; per-era seconds, hourly 24 h,
  runs, endings, eras finished, users totals and last seen. Signed-in state
  and ending type come from the data pack; unknown ending ids and email
  fields ignored.
- Leaderboard: order by endings, eras, leads, time, username; top 100;
  username search; own row highlighted; opt-out one click hides the player
  and stats rank becomes null; join again one click; no email or `@` in the
  leaderboard HTML or account API.
- Admin: normal user gets 403 on `/admin/`, `/admin/players.php`,
  `/admin/player.php`, `/admin/export.php`; anonymous gets 403; no DB gets
  503. Admin dashboard numbers, funnel, recent log; players table search,
  sort and paging; detail view; CSV export headers and rows.
- Admin actions: missing CSRF 403; missing confirm step refused with no
  change; disable blocks sign-in (`403 account_disabled`) and stops an
  existing session; enable works; grant/remove admin role changes `/admin/`
  access; self disable/delete refused; delete removes the user row and all
  play data by cascade; the admin log has one row per action with admin,
  target snapshot and time.
- Google and mail off: `google:false`, `mailConfigured:false`, button text
  and plain messages; the no-DB mode covers sign-up, login, reset and
  leaderboard notices without a database.

**`tools/qa/phase8-playtime.mjs` (pure browser module in Node):**
30-second heartbeat; 2-minute idle cap; no counting across a long tick gap;
first heartbeat capped at 45 seconds; hidden tab counts nothing, returning
from hidden is not an action, counting resumes on the next action; no
heartbeat sent while hidden; flush sends pending seconds without double
counting; action flush after 5+ seconds; constants match the server.

**`tools/qa/phase8-static.php` (reads `_site/`):**
The four game pages and `.nojekyll` exist; no account/leaderboard/admin link
in index, scenario or credits; no `.php` links; the plain footer line is
present; `WHATIF_API`, `WHATIF_API_THREADS` and `WHATIF_API_PLAY` are `null`
and `WHATIF_SIGNED_IN` is `false`; `playtime.js` is shipped and loaded; no
`account.html`, `leaderboard.html`, `admin/` or `api/` in the export; no PHP
files at all in `_site`; the new docs are copied; all 41 history pictures
are present.

## Old tests adjusted (only where the product changed)

- `tools/qa/phase6-1-csrf.mjs`: the register form now has a required
  username field, so the test fills it.
- `tools/qa/phase5-browser.mjs`: the full-site menu now has 5 links
  (Leaderboard and Account added) and the credits link is found by its href;
  the static menu still has 3 links. This suite's PHP mode runs against the
  no-database server (its old account-page check expects the no-database text).
- `tools/test-threads.php`: test email local part shortened so it is not
  caught by the new random-local-part rule; no product code changed for it.
- `data/common-passwords.php`: "correct horse battery", a passphrase used by
  an old test, is not listed as a common single password.

## Not checked / still open

- **Google sign-in with a real Google account** was not run here: no client
  id or secret exists in this environment. The flow's off state, config
  reading, state check and URL building are tested; the live Google consent
  round trip needs the owner's Google Cloud values (`docs/google-sign-in.md`).
- **Real email delivery** through `mail()` was not tested on the cPanel host.
  Mail-off mode and the logged link are tested. The owner should send one
  test sign-up after setting `WHATIF_MAIL_*`.
- **Live GitHub Pages**: checked after the push (see above), 125 / 125 browser
  checks plus the live URL checks. Re-run with
  `STATIC=1 BASE=https://ahmadmuz.github.io/what-if node tools/qa/phase7-browser.mjs`
  after a future export change.
- **Throwaway email blocking** is a best-effort filter of known domains and
  simple local-part rules, not a guarantee. A determined person can still
  register with a bought or self-hosted domain.
- **Google publishing**: while the Google app is in testing only listed test
  users can sign in; the owner chooses when to publish it.
- Admin pages have no browser-driven test for the JavaScript confirm dialog;
  the server-side confirm step, CSRF and all actions are covered over HTTP.
  The admin pages were checked by hand in this session (dashboard, players
  table, detail, CSV, actions, 403 for a normal player).
