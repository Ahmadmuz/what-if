# WHAT IF? — Phase 8: players, leaderboard, play time and admin

Phase 8 adds player accounts (email and password, plus Google sign-in when
configured), email verification and password reset, play time tracking, a
public leaderboard, and a protected admin area with a CSV export.

Hard limits kept: PHP 8 and MySQL/MariaDB only, no Composer, no Python, no
paid API, no AI images. No scene text, choice, rule, ending or picture was
changed. The static GitHub Pages export still works: accounts, leaderboard
and admin links are hidden there and the footer says those pages need the
full site.

## 1. What was added

| Area | Files |
| --- | --- |
| Account rules, email screen, tokens, mail, Google | `includes/accounts.php` |
| Play time heartbeat rules (server) | `includes/tracking.php` |
| Auth API (new actions) | `api/auth.php` |
| Player opt-out and own stats | `api/account.php` |
| Play time heartbeat endpoint | `api/play.php` |
| Account page (sign-in, Google button, stats, opt-out, reset, verify) | `account.php` |
| Public leaderboard | `leaderboard.php` |
| Admin dashboard, players table, detail, actions, CSV | `admin/index.php`, `admin/players.php`, `admin/player.php`, `admin/actions.php`, `admin/export.php`, `admin/_guard.php` |
| Play time counter in the browser | `assets/js/playtime.js`, wired in `assets/js/scenario.js` |
| Data lists | `data/blocked-email-domains.php`, `data/common-passwords.php`, `data/blocked-usernames.php` |
| First admin CLI | `tools/make-admin.php` |
| Database | `sql/migrations/phase8-accounts.sql` and `sql/schema.sql` |
| Settings | `includes/config.php` (new keys) |
| Google owner guide | `docs/google-sign-in.md` |

## 2. Account rules

### Sign-up
- Email and password, or Google when configured.
- Email is lower-cased and stored with a **canonical key**: the part after
  `+` is dropped (`name+tag@example.com` becomes `name@example.com`). The key
  is unique, so a plus-alias cannot make a second account or count twice for
  rewards. A second sign-up on the same key gets `409 email_taken`.
- **Blocked temp and throwaway domains** live in
  `data/blocked-email-domains.php` (a few hundred domains: Mailinator and its
  inbox domains, 10minutemail, Guerrilla Mail/Sharklasers, temp-mail, Yopmail,
  Trashmail, Maildrop, Mailnesia, MailSac and others). The check also walks
  parent domains, so `any@sub.mailinator.com` is blocked.
  - Role addresses (`info@`, `admin@`, `postmaster@`, `sales@` and about 100
    more) are refused.
  - Obviously random long local parts are refused: 10+ characters with no
    vowel, very long local parts with many digits, or 8+ consonants in a row.
  - **Limit:** this stops the lazy cases only, never everything. A determined
    person can buy a domain. The sign-up throttle (20 attempts per hour per
    address, 5 per 10 minutes per session) stays on. Add new domains at the
    end of the list in the data file.
- **Password:** at least 10 characters and at most 200, no NUL byte, and not
  on the small common-password list in `data/common-passwords.php` (lower-case
  whole-password match). A password equal to the username or the email local
  part is refused. Stored only with `password_hash($password, PASSWORD_DEFAULT)`.
- **Username:** 3 to 20 letters, numbers and underscore, unique
  (case-insensitive). Refused: reserved names (`admin`, `whatif`, `buffy`,
  `root`, `moderator`, `support` and more in `data/blocked-usernames.php`),
  words from the small offensive list anywhere in the name, and anything with
  `@`, `.` or `/` (so no email addresses or URLs). A taken name answers
  `409 username_taken` and the page says "That username is already taken.
  Please choose another."
  Older API clients that send no username get one generated from the email
  local part (`player<id>` style), so existing tests and older pages still work.
- **Rate limits:** sign-up 5 per 10 minutes per session and 20 per hour per
  address; login 5 failures per 10 minutes per session and 30 per 10 minutes
  per address; forgot 5 per 10 minutes per session and 10 per hour per
  address; reset 10 per 10 minutes per session and 20 per hour per address;
  resend verification 5 per 10 minutes; play heartbeat 300 per 10 minutes per
  address (a real player sends about 2 per minute). All are plain PHP: a
  session list plus a `flock`-protected file per address in the system temp
  folder. `WHATIF_THROTTLE_OFF=1` disables the address layer for tests only.
- Every state-changing POST checks CSRF first (same `X-CSRF-Token` / `csrf`
  field and same-origin check as Phase 6). No open redirects: form redirects
  go to fixed pages, and only allowlisted query error codes are ever shown.

### Email verification
- On sign-up a single-use token (32 random bytes, stored as SHA-256, valid 24
  hours) is made and the link `account.php?verify=<token>` is sent.
- `account.php?verify=` marks `email_verified = 1` and redirects to
  `account.php?verified=1`. The same link again answers `error=invalid_token`.
- Mail uses PHP `mail()` and the settings `WHATIF_MAIL_ENABLED=1`,
  `WHATIF_MAIL_FROM`, `WHATIF_MAIL_FROM_NAME` (optional `WHATIF_MAIL_HOST`
  for the envelope). **When mail is off or fails**, the account page says
  plainly "Email sending is off on this copy..." and the full link is written
  to the server error log. Set `WHATIF_MAIL_LOG=/path/to/file` to also append
  it to a file (useful for the owner's test and for the test suite).
- The player can ask for a new link from the account page while unconfirmed.

### Password reset
- `POST api/auth.php?action=forgot` with an email always answers the same
  generic message (whether or not the email exists).
- If the account exists and is active, a reset token is made (1 hour life) and
  the link `account.php?reset=<token>` is sent/logged.
- The reset form posts the token and a new password to
  `POST api/auth.php?action=reset`. The token is consumed in one atomic
  `UPDATE ... WHERE used_at IS NULL` step: a second use answers
  `400 invalid_token`. All other reset tokens for that account are marked used,
  the login-session rows are deleted, and the old password stops working.
- Expired tokens are refused by the `expires_at > UTC_TIMESTAMP()` check.

### Google sign-in
Full OAuth 2.0 authorisation code flow in `api/auth.php` actions
`google_start` and `google_callback`. Client id and secret come from
`WHATIF_GOOGLE_CLIENT_ID` and `WHATIF_GOOGLE_CLIENT_SECRET`; redirect URI from
`WHATIF_GOOGLE_REDIRECT_URI` or `WHATIF_SITE_URL` + `/api/auth.php?action=google_callback`.
When they are missing, the button is hidden and the page says
"Google sign-in is off on this site." The state value is random, kept in the
visitor's session, single use and valid 10 minutes. The email must come back
with `email_verified: true`. Owner steps are in `docs/google-sign-in.md`.

### Guest progress
A guest plays exactly as before; everything stays in the browser. One line on
the account page says so: *"Guest progress stays in this browser. If you
create an account or sign in, you can save a finished thread to your account
and it counts toward your player stats."* The existing "Save: <chapter>"
buttons copy a finished guest thread into the account when the player chooses.
Guests are never tracked and never appear on the leaderboard.

## 3. Data model (new tables)

Migration: `sql/migrations/phase8-accounts.sql` (run once on an existing
database; a new install imports `sql/schema.sql`, which contains everything).
All tables use `utf8mb4`, InnoDB and foreign keys with `ON DELETE CASCADE`.

| Table | Purpose | Key columns |
| --- | --- | --- |
| `users` (altered) | Player row and cached totals | `email`, `email_key` (unique), `username` (unique), `role` (`user`/`admin`), `status` (`active`/`disabled`), `email_verified`, `leaderboard_opt_out`, `google_sub` (unique), `total_seconds`, `runs_count`, `endings_count`, `eras_finished`, `leads_answered`, `last_seen`. Indexes on `username`, `email_key`, `last_seen`, `created_at` and the leaderboard order. |
| `user_sessions` | One row per signed-in PHP session | `session_hash` (SHA-256 of the session id, unique), `created_at`, `last_seen_at` |
| `email_tokens` | Verify and reset tokens | `purpose` (`verify`/`reset`), `token_hash` (unique), `expires_at`, `used_at` |
| `play_sessions` | One row per play run key | `run_key` (unique per user), `started_at`, `last_heartbeat_at`, `seconds`, `era_id`, `scenes_seen`, `leads_answered`, `endings_reached`, `run_time` |
| `play_era_time` | Seconds per player per era (and the finale) | `PRIMARY KEY (user_id, era_id)`, `seconds` |
| `play_time_hourly` | Seconds per player per UTC hour (for "last 24 hours") | `PRIMARY KEY (user_id, hour_start)`, `seconds` |
| `endings_reached` | One row per distinct ending per player | `ending_id`, `ending_type` (`chapter`/`good`/`middle`/`bad`), `ending_title`, `times_reached`, `last_run_key`, `first_reached_at`, `reached_at` |
| `user_eras` | Eras each player finished (and `finale`) | `PRIMARY KEY (user_id, era_id)` |
| `admin_log` | Who, when and what for every admin action | `admin_id` (NULL if admin deleted), `admin_username`, `action`, `target_user_id`, `target_username`, `details`, `created_at` |

Old accounts get `username = player<id>` and a backfilled `email_key` in the
migration. Passwords, `user_runs` and `threads` are untouched.

## 4. How play time is counted

Two sides work together. Neither side can inflate the number alone.

**Browser (`assets/js/playtime.js`, pure logic, tested in Node):**
- Counting starts when the scene starts (`pt.start`). The player's actions
  (a choice, acknowledge, skip, resume, new thread) update `lastAction`.
- Time counts only from the scene start to **last action + 2 minutes**. After
  2 minutes without an action the counter pauses; the next action resumes it.
  The idle gap itself is never counted.
- Time with the tab hidden is **never** counted (`visibilitychange` calls
  `setHidden`); returning to a visible tab is not an action, so the idle cap
  still applies until the next action.
- A heartbeat is sent every 30 seconds with the active seconds since the last
  one (also after an action when 5+ seconds are pending, and on `pagehide`).
- Each heartbeat also carries the current progress: current era, scenes seen
  this run, leads answered, endings reached, run time, the eras finished and
  the ending ids reached.

**Server (`api/play.php` → `whatif_play_heartbeat`):**
- Signed-in players only. Guests get `401 not_logged_in`; CSRF is checked
  first, so an anonymous POST with no token gets `403`.
- Each heartbeat is capped at **45 seconds**, and at **the real time elapsed
  since that run's previous credited heartbeat** (read from the database
  clock). A second heartbeat in the same second credits 0; a loop of requests
  credits nothing; a tab closed for an hour and reopened credits at most 45.
  Only a credited heartbeat moves `last_heartbeat_at`.
- Progress values are clamped (scenes to the real scene count, leads to 60,
  endings to 20, run time to 48 hours). Only ending ids and era ids that
  exist in the content pack are accepted; ending titles and types come from
  the data file, never from the request. `times_reached` rises once per run.
- Unknown fields and any email address are ignored. Nothing private is
  returned: `{ok, credited, totalSeconds, runSeconds}`.
- The server stores which era the credited seconds belong to
  (`play_era_time`), the UTC hour bucket (`play_time_hourly`), and refreshes
  the cached totals on `users` (total seconds, runs, endings, eras, leads,
  last seen).

**What is stored per player:** total seconds played, seconds in the last 24
hours (sum of hourly buckets), last seen, seconds per era, number of runs,
endings reached (distinct, with count), eras finished and leads answered (best
run).

## 5. Leaderboard

- `leaderboard.php` is public and linked from the header, footer and the
  account page on the full site (hidden on the static export).
- Order: **endings reached**, then **eras finished** (the six eras), then
  **leads answered**, then **time played** (total seconds), then username as
  the last tie-break. Top 100. Search by username (`?q=`) filters the top 100.
- Only `username` and the four numbers (plus rank) are shown. **Never an
  email**, never play history. Guests have no row, so they are never listed.
- The signed-in player's own row is highlighted. The account page shows the
  player's own rank and stats.
- Opt-out is one click on the account page or the leaderboard page:
  `POST api/account.php {action:'leaderboard_optout', listed:false}` (form
  post with CSRF works without JavaScript). A hidden player keeps their stats
  and can join again in one click.

## 6. Admin area

- `/admin/` (dashboard), `/admin/players.php` (table), `/admin/player.php`
  (detail), `/admin/actions.php` (POST), `/admin/export.php` (CSV).
- **Access:** only an account with `role = 'admin'`, or the email in
  `WHATIF_ADMIN_EMAIL`. A normal signed-in account and an anonymous visitor
  both get HTTP 403 "Admins only". No database gives 503. There is no default
  password and no hard-coded login.
  First admin: either set `WHATIF_ADMIN_EMAIL` to the email you sign up with,
  or run `php tools/make-admin.php you@example.com` (promotes an existing
  account; add `--username=... --password='...'` to create a new one, or
  `--remove` to take the role away).
- **Dashboard:** total players; new today (UTC), 7 days, 30 days; active in
  the last 24 hours (`last_seen`); total hours played; average hours per
  player; median run time; total runs; finale endings reached by type (good,
  middle, bad); era completion funnel (players who finished each of the six
  eras and the finale); recent admin log. Plain HTML tables, inline CSS, no
  chart library and no external script.
- **Players table:** search by username or email; sort any column; 25 per
  page. Columns: username, email (admin only), joined, last seen, total
  hours, hours in the last 24 hours, eras finished, endings reached, run
  count, status. Detail view per player: account fields, stats, hours 24h,
  time by era, endings reached, recent runs and that player's admin log.
- **Actions** (each has CSRF, a confirm checkbox checked server side, and a
  JS confirm dialog):
  - disable / re-enable an account (a disabled player cannot sign in and an
    existing session stops working);
  - set / clear the admin role for another account;
  - delete an account and all of its play data (foreign keys cascade to play
    sessions, era time, hourly time, endings, eras, sessions, tokens, runs
    and threads);
  - an admin cannot disable, demote or delete their own account.
  - Every action writes one `admin_log` row: admin id and username, action,
    target id and username snapshot, details and UTC time.
- **CSV export:** `admin/export.php` (admin only) sends
  `whatif-players-YYYYMMDD-HHMMSS.csv` with one row per player: id, username,
  email, joined, last seen, total seconds, hours 24h, eras finished, endings
  reached, runs, status, role, leaderboard listed.

## 7. Privacy and security

- Emails appear only on the account page for the player themself and on the
  admin pages. They never appear in the leaderboard HTML, in `api/play.php`,
  in `api/account.php`, or in another player's data. (The signed-in player's
  own auth responses keep their own email, as in Phase 5.)
- All SQL uses prepared statements with bound values; PDO emulated prepares
  are off. Sort columns are chosen from a fixed allowlist; LIMIT/OFFSET are
  integers.
- All output is escaped with `e()` / `htmlspecialchars`.
- CSRF on every state change (auth, account opt-out, play heartbeat, admin
  actions, CSV is a read). Admin forms carry the hidden token.
- The session cookie keeps `HttpOnly`, `SameSite=Lax`, `Secure` on HTTPS,
  strict mode, and the folder-scoped path. Sign-in rotates the session id and
  CSRF token.
- No secret is in the repository: `includes/config.php` reads environment
  values and holds only empty defaults.
- Player data is private: leaderboard output is a public projection; the
  admin pages are admin only and send `X-Robots-Tag: noindex, nofollow` and
  `Cache-Control: no-store`.

## 8. Settings to set on the host

Full steps are in `docs/cpanel-deployment.md`. Short list of new keys in
`includes/config.php`:

| Key (env) | What it does |
| --- | --- |
| `WHATIF_DB_HOST`, `WHATIF_DB_PORT`, `WHATIF_DB_SOCKET`, `WHATIF_DB_NAME`, `WHATIF_DB_USER`, `WHATIF_DB_PASS` | existing database settings |
| `WHATIF_ADMIN_EMAIL` | email that is admin even before the role is set in the database |
| `WHATIF_MAIL_ENABLED` | `1` to send mail with PHP `mail()`; off by default |
| `WHATIF_MAIL_FROM`, `WHATIF_MAIL_FROM_NAME` | From address and name for account mail |
| `WHATIF_MAIL_HOST` | optional mail host name for the envelope (`-h`) |
| `WHATIF_MAIL_LOG` | optional file where the server logs mail when mail is off (owner testing) |
| `WHATIF_SITE_URL` | public base URL, e.g. `https://your-domain/whatif` (mail links, Google redirect) |
| `WHATIF_GOOGLE_CLIENT_ID`, `WHATIF_GOOGLE_CLIENT_SECRET` | Google OAuth client (both needed; else sign-in stays off) |
| `WHATIF_GOOGLE_REDIRECT_URI` | optional override of the redirect URL |

Also upload the new `admin/` folder and `leaderboard.php`, and run the
migration.

## 9. Tests

New tests added in Phase 8:

- `tools/test-phase8.php` — integration test against a running PHP server.
  No database (8105): **14 checks**. With MySQL/MariaDB (8109): **110 checks**.
- `tools/qa/phase8-playtime.mjs` — Node test of the pure counter: **18 checks**.
- `tools/qa/phase8-static.php` — static export checks (see the QA record).

Full-suite totals and what remains open are in `docs/qa-phase8.md`.
