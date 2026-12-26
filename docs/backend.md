# WHAT IF? — backend: accounts, saved threads and the timeline mirror (Phase 5, verified in Phase 6)

The backend is **optional**. The site is a PHP 8 application that renders every page from `data/scenarios.php`; nothing on the homepage, the chapter or the credits page needs MySQL. On GitHub Pages the site is a static export and there is no PHP at all.

| Mode | How it runs | What works |
| --- | --- | --- |
| Static (GitHub Pages) | `scenario.html`, `index.html`, `credits.html` in `_site/` | Homepage, chapter, all 16 branches, map, narration, sound, credits. `window.WHATIF_API` is `null`; no backend calls. `account.php` is not part of the export. |
| PHP, no database (default) | Upload the PHP source, leave `WHATIF_DB_NAME` empty | Everything above, plus the chapter's timeline is mirrored to `api/timeline.php` which answers `persisted:false`. `account.php` shows "The database is not configured". API endpoints answer `503 db_not_configured` after CSRF and input checks. |
| PHP + MySQL (cPanel) | Import `sql/schema.sql`, set the database settings | The above, plus accounts (`api/auth.php`), saved finished threads (`api/runs.php`), and the server-side timeline mirror (`api/timeline.php`). |

The front end in `assets/js/scenario.js` still calls `api/timeline.php` with `{ids:[...]}` and works in every mode.

**Phase 6 status:** every database path in this document was run against a real MariaDB 10.11.7 server on 26 December 2026 (73 checks, all passing). The full record, including the outage and recovery run and the security fixes, is in `docs/qa-phase6.md`. What still needs the cPanel host is listed in section 6.

## 1. Files

| File | Role |
| --- | --- |
| `includes/db.php` | `whatif_db_configured()` and `whatif_db()` (PDO MySQL, real prepared statements, 3 s timeout, returns `null` on any failure). Honours `WHATIF_DB_PORT` and `WHATIF_DB_SOCKET`. |
| `includes/auth.php` | Session start with a hardened cookie, CSRF token issue and verify, JSON body reader (size cap), validation, per-session and per-address throttle, current user, login/logout helpers, `WhatifHttpError`. |
| `includes/bootstrap.php` | Error display off, logging on, `whatif_str()` string guard, `whatif_ending_for()` server copy of the ending rule. |
| `api/auth.php` | `csrf`, `me`, `register`, `login`, `logout`. |
| `api/runs.php` | List and save finished threads for the signed-in user. Ending computed on the server. |
| `api/timeline.php` | Anonymous per-session timeline mirror (hardened in Phase 6: never fatal, never prints errors, `persisted:false` if the database fails). |
| `account.php` | Plain PHP page: no-database notice, sign-in and register forms, signed-in view with saved threads and a "save the thread in this browser" button. Error messages come from an allowlist. |
| `sql/schema.sql` | `timeline_runs`, `users`, `user_runs`. |
| `.htaccess` | Apache only: 404 for `/tools`, `/sql`, `/.git`, `/.github`; no directory listing; security headers; removes `X-Powered-By`. |
| `tools/test-backend.php` | CLI smoke test against a running local server (no database needed), 29 checks. |
| `tools/test-backend-db.php` | CLI integration test against a real MySQL/MariaDB server, 73 checks. |
| `tools/qa/phase6-audio.mjs`, `tools/qa/phase6-a11y.mjs` | Playwright checks for sound, narration, keyboard, contrast, reduced motion, touch and layout. |
| `docs/qa-phase6.md` | Phase 6 test record, fixes, audit findings and limits. |
| `includes/config.php` | Reads `WHATIF_DB_HOST`, `WHATIF_DB_PORT`, `WHATIF_DB_SOCKET`, `WHATIF_DB_NAME`, `WHATIF_DB_USER`, `WHATIF_DB_PASS`. |

## 2. Endpoint reference

All responses are JSON (`Content-Type: application/json; charset=utf-8`, `Cache-Control: no-store`, `X-Content-Type-Options: nosniff`; `X-Powered-By` is removed). Errors are `{"ok":false,"error":"<code>"}`.

**CSRF (every POST on every endpoint):** the session's token goes in the header `X-CSRF-Token`, or in the field `csrf` of the JSON body or of a url-encoded form. The token is 32 random bytes (64 hex), stored in the session and compared with `hash_equals` (constant time). It is created by `GET api/auth.php?action=csrf`, rotated on register, login and logout, and embedded in the chapter page (`window.WHATIF_CSRF`) and in the account forms. A state-changing request is rejected with:

| Failure | Meaning |
| --- | --- |
| `403 cross_origin` | The request names another site (`Origin` or `Referer` host differs from this host, or `Sec-Fetch-Site` is `cross-site` or `same-site`). Checked first, even with a valid token. |
| `403 csrf_failed` | No token, or a token that is not this session's. |
| `403 session_expired` | A token was sent, but this session holds none (the session ended, or the token comes from another session). The client fetches a fresh token with `GET api/auth.php?action=csrf` and retries once. |

### `GET api/auth.php?action=csrf`

`200 {"ok":true,"csrf":"<64 hex>","db":true|false,"user":{"id","email","displayName"}|null}`

Starts a session if needed and returns the CSRF token for it.

### `GET api/auth.php?action=me`

`200 {"ok":true,"user":{...}|null}`. Other methods: `405 method_not_allowed`.

### `POST api/auth.php?action=register`

Body: `email`, `displayName`, `password`, `csrf` (header or field).

| Check | Failure |
| --- | --- |
| CSRF token (and same-origin request) | `403 csrf_failed`, `403 session_expired`, `403 cross_origin` |
| Valid email, at most 190 characters | `400 invalid_email` |
| Display name 2–60 letters, digits, spaces, `. ' -` | `400 invalid_name` |
| Password 10–200 bytes, no NUL byte | `400 weak_password` |
| More than 5 attempts in 10 minutes for this session, or 20 registrations per hour from one address | `429 too_many_attempts` |
| Database configured | `503 db_not_configured` |
| Database reachable | `503 db_unavailable` |
| Email not already used | `409 email_taken` |

Success: `201 {"ok":true,"user":{...}}`. The password is stored with `password_hash($password, PASSWORD_DEFAULT)`; the session id is regenerated, the CSRF token is rotated and the visitor is signed in. A url-encoded form post gets `303` to `../account.php?registered=1` (or `?error=<code>`).

### `POST api/auth.php?action=login`

Body: `email`, `password`, `csrf`.

`400 missing_credentials`, `403 csrf_failed`, `429 too_many_attempts` (5 failures per 10 minutes per session, and 30 failures per 10 minutes from one address), `503 db_not_configured`, `503 db_unavailable`, `401 invalid_credentials` (the same answer for an unknown email and a wrong password; a dummy `password_verify` runs for unknown emails), `200 {"ok":true,"user":{...}}`. A successful login regenerates the session id, rotates the CSRF token and rehashes the password when PHP's default cost has changed. A client that keeps sending the pre-login token gets `403 csrf_failed`; it should call `GET api/auth.php?action=csrf` again.

### `POST api/auth.php?action=logout`

Body: `csrf`. `200 {"ok":true}`. Clears the session data, regenerates the session id and rotates the CSRF token.

### Unknown action / wrong method

`404 unknown_action`, `405 method_not_allowed`.

### `GET api/runs.php[?scenario=<slug>]`

Signed-in users only. `401 not_logged_in` (checked first), `503 db_not_configured`, `503 db_unavailable`.

`200 {"ok":true,"runs":[{"id","scenario","endingId","endingTitle","knowledge","choiceIds":[...],"at":"YYYY-MM-DD HH:MM:SS"}]}` newest first, at most 50 rows. Timestamps are UTC.

### `POST api/runs.php`

Body: `scenario`, `endingId`, `choiceIds`, `csrf`.

| Check (in this order) | Failure |
| --- | --- |
| Signed in | `401 not_logged_in` |
| Database configured and reachable | `503 db_not_configured` or `503 db_unavailable` |
| CSRF token (and same-origin request) | `403 csrf_failed`, `403 session_expired`, `403 cross_origin` |
| Scenario exists and has `nodes` | `404 unknown_scenario` |
| `choiceIds` is one valid id per node, in order, from `data/scenarios.php` (and is an array of strings) | `400 invalid_choice_ids` |
| The path has all decisions | `400 incomplete_run` |
| `endingId` exists in the scenario | `400 invalid_ending` |
| `endingId` matches the ending the server computes for that path | `400 ending_mismatch` |

The score (`knowledge`) and the ending title are computed on the server from the scenario data; values sent by the client are ignored. Success: `201 {"ok":true,"run":{...}}`.

### `GET|POST api/timeline.php?scenario=<slug>`

- `GET` -> `200 {"ok":true,"persisted":false,"ids":null}` without a database or when the database cannot be reached, or `{"ok":true,"persisted":true,"ids":[...]|null}` with one. Never needs a token and never returns one.
- `POST {"ids":[...]}` -> needs the session's CSRF token (header `X-CSRF-Token` or body field `csrf`). `200 {"ok":true,"persisted":true|false}`. Ids are checked against the scenario choices in order. A database read or write failure is logged and answered `persisted:false`; the chapter keeps working on localStorage.
- CSRF checks run before the body validation, the throttle and any database work: `403 cross_origin`, `403 csrf_failed` (missing or wrong token), `403 session_expired` (a token was sent but the session has none). A rejected request writes nothing.
- Without a database configured the token is still checked, then the answer is `200 {"ok":true,"persisted":false}` (added in Phase 6.1; the browser sends the token whenever `WHATIF_API` is set).
- `404 unknown_scenario` (also for a non-string `scenario` parameter), `405 method_not_allowed`, `400 bad_request`, `413 payload_too_large` on a body over 8 KB. Every handler is wrapped, so no PHP warning, fatal error or path is ever printed.
- Per-address limit: 600 requests per 10 minutes (`429 too_many_attempts`).

**Frontend:** `scenario.php` embeds the token as `window.WHATIF_CSRF` (never in the static export, where `window.WHATIF_API` is `null`). `assets/js/scenario.js` sends `X-CSRF-Token` on every save. If the server answers `403` with `csrf_failed` or `session_expired`, it clears the token, fetches a new one from `api/auth.php?action=csrf` and retries once; if the session had ended, the save lands in the new session. Failures stay silent and the thread remains in localStorage.

## 3. Security notes

- **Passwords:** `password_hash()` with `PASSWORD_DEFAULT` (bcrypt on PHP 8.4; argon2id becomes the default if a host configures it). Never returned by any endpoint. `password_verify()` on login, `password_needs_rehash()` upgrade.
- **Sessions:** cookie `whatif_session`, `httponly`, `samesite=Lax`, `secure` when HTTPS is detected (including behind a proxy that sets `X-Forwarded-Proto: https`), strict mode, cookies only, transparent SID off, new id and a new CSRF token on register, login and logout (`session_regenerate_id(true)`). The cookie path is the folder the site is installed in (for example `/whatif/` under `public_html/whatif`), or `/` at a domain root, so a session cookie is never sent to another site in the same hosting account.
- **Headers:** pages and JSON responses send `X-Content-Type-Options: nosniff`; pages send `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy`, `Content-Security-Policy: frame-ancestors 'self'`; `X-Powered-By` is removed. `.htaccess` (inside the WHAT IF? folder only) repeats the headers for static files and blocks `tools/`, `sql/`, `includes/`, `data/` and dotfiles on Apache.
- **Error display:** `display_errors` is forced off and `log_errors` on in `includes/bootstrap.php`; every endpoint catches its exceptions. Tests confirm no response carries a hash, SQL error, stack trace, file path or the database password.
- **CSRF:** 32 random bytes (64 hex) per session, compared with `hash_equals`. Required for every state-changing call (auth register/login/logout, runs save, timeline save). A same-origin check (`Origin`/`Referer` host, `Sec-Fetch-Site`) runs first and rejects other sites even with a valid token. No `SameSite=None`, no cross-site form can pass.
- **SQL:** every query is a prepared statement with bound values; PDO emulated prepares are off. Table and column names are fixed strings, never user input. `LIMIT 50` is a constant.
- **Input:** JSON body capped at 16 KB for auth/runs and 8 KB for timeline (`413 payload_too_large`), email lower-cased and length-capped, display name matched against a Unicode letter/digit/space/punctuation pattern, password 10–200 bytes and no NUL byte, scenario slugs and choice ids checked against `data/scenarios.php`. bcrypt uses only the first 72 bytes of a password; longer passwords are accepted but not stronger past that point.
- **Enumeration:** login answers `401 invalid_credentials` for both unknown emails and wrong passwords. Registration does reveal `409 email_taken`, which is the normal behaviour of a sign-up form.
- **Throttle:** two layers. A per-session list of failure timestamps in the session file, and a per-address file counter (`flock` protected, under the system temp folder): register 20 per hour, login 30 failures per 10 minutes, timeline 600 per 10 minutes. `WHATIF_THROTTLE_OFF=1` in the server environment disables the address layer for load tests only. If the temp folder is not writable the address layer silently does nothing; for a public deployment also add a host-level rule (cPanel ModSecurity or a firewall rule) for `/api/auth.php`.
- **Static mode:** when the database is not configured, the endpoints still check CSRF and validation first (so the behaviour is testable), then answer `503 db_not_configured`. No user data is stored.
- **Errors:** PDO exceptions are logged with `error_log()` and never sent to the client; clients get `500 server_error` (`503 db_unavailable` when the database is down).
- **account.php notices:** `?error=` is mapped through an allowlist of known codes; unknown text is never reflected.
- **No trackers, no third-party services, no email sending.** No password reset by email; a forgotten password has no recovery flow in this version.

## 4. cPanel setup

1. **MySQL® Databases:** create a database and a user with a strong password; add the user to the database with ALL PRIVILEGES. On cPanel the names look like `account_whatif_db` and `account_user`.
2. **phpMyAdmin:** select the database, open **Import**, import `sql/schema.sql`. On a new install it creates `timeline_runs`, `users` and `user_runs`.
3. **Settings:** either edit `includes/config.php` defaults (`host`, `name`, `user`, `pass`) or set the environment variables `WHATIF_DB_HOST`, `WHATIF_DB_NAME`, `WHATIF_DB_USER`, `WHATIF_DB_PASS` in the hosting panel. `WHATIF_DB_PORT` and `WHATIF_DB_SOCKET` are optional and only needed when the host does not use the default socket or port 3306. Do not commit real credentials.
4. **Files:** upload `.htaccess` with the rest of the project into the WHAT IF? folder (it blocks `tools/`, `sql/`, `includes/`, `data/` and dotfiles inside that folder, turns off directory listing and adds security headers; it does not touch anything outside the folder). On a host that ignores `.htaccess` the site still works; the test scripts in `tools/` would then be reachable and should be deleted or protected. The step-by-step shared-hosting checklist is in `docs/cpanel-deployment.md`.
5. **Check:** open `https://your-domain/account.php` (the setup notice must be gone), then `https://your-domain/api/auth.php?action=csrf` (it must show `"db":true`). If the connection fails, the site still renders and the notice "The database could not be reached" appears; the PHP error log has the reason.
6. **Links:** `account.php` is linked from the footer on every page ("Account and saved threads").

### Migration for an install that already has the Phase 4 tables

`CREATE TABLE IF NOT EXISTS` does not change an existing table. `users` and `user_runs` are created by the import above. To add the optional `user_id` column to an old `timeline_runs` table, run once in phpMyAdmin (SQL tab):

```sql
ALTER TABLE timeline_runs
  ADD COLUMN user_id BIGINT UNSIGNED NULL AFTER id,
  ADD KEY idx_timeline_user (user_id);
```

Current code does not read or write `timeline_runs.user_id`; the column only reserves the link for later. Existing rows stay valid.

### Subfolder installs

All paths are relative (`../account.php`, `api/auth.php`), so a subfolder such as `public_html/whatif/` works. The session cookie path is derived from where the app sits inside the document root, so under `public_html/whatif/` the cookie is set with `path=/whatif/` and is not sent to the rest of the account.

## 5. account.php

- **No database configured:** heading "The database is not configured", three setup steps and a link to this file. HTTP 200.
- **Database configured, signed out:** sign-in and create-account forms. They post to `api/auth.php?action=login|register` with a hidden CSRF field. JavaScript is not required: a url-encoded form post gets a `303` redirect back to `account.php` with a status or error code in the query string.
- **Signed in:** display name and email, a sign-out button, a "save the thread in this browser" button per playable chapter, and the list of saved threads (ending title, scenario, score, number of choices, UTC timestamp).
- **"Save the thread in this browser":** reads `whatif.timeline.<slug>.v1` from `localStorage`, takes the latest ending id from `whatif.history.<slug>.v1`, and posts to `api/runs.php` with the CSRF header. It only works when the browser holds a finished thread for that chapter. If the history entry is missing, the server answers `invalid_ending` and the page says so. If the session has ended, the button fetches a fresh token and retries once; if the visitor is no longer signed in (`401`) or the retry still fails (`403`), the page says so and reloads to the sign-in form.
- Minimal page-specific styles are inline in `account.php`; no shared CSS file was edited.

## 6. Tests

Two CLI tests and one browser test, run with a local PHP server up:

```
php tools/test-backend.php          # no database needed, 38 checks
php tools/test-backend-db.php       # needs a real MySQL/MariaDB database, 97 checks
node tools/qa/phase6-1-csrf.mjs     # Playwright: CSRF flow end to end (37 checks, PHP + database)
```

`test-backend.php` targets `http://127.0.0.1:8099` by default. `test-backend-db.php` reads `WHATIF_TEST_BASE`, `WHATIF_TEST_DB_DSN`, `WHATIF_TEST_DB_USER` and `WHATIF_TEST_DB_PASS`; the PHP server under test must point at the same database (`WHATIF_DB_*`). Both print PASS/FAIL per check and exit non-zero on failure. The database test creates its own accounts with random e-mail addresses, inspects rows through PDO and deletes the accounts (the cascade removes their runs).

### Tested on 26 December 2026 against a real MariaDB 10.11.7 server (PHP 8.4.23)

Results below are from Phase 6.1 (the CSRF fix and the audit fixes). The Phase 6 record is in `docs/qa-phase6.md`; the Phase 6.1 record, with new checks listed by name, is in `docs/qa-phase6-1.md`.

- **`test-backend.php`: 38 passed, 0 failed (Phase 6.1).** Timeline GET/404/405 contract; CSRF token shape; timeline POST rejected without, with a wrong token, and from another origin (`cross_origin`), accepted with the header or the body field (persisted false without DB), 8 KB cap; `me`; register and login rejected without or with a wrong CSRF token; invalid email, short name, markup in name, short password, password with a NUL byte; valid register and login reaching `503 db_not_configured`; url-encoded form register redirect; wrong methods; unknown action; logout; runs anonymous `401`; `account.php` 200 with the no-database notice and no PHP warnings.
- **`test-backend-db.php`: 97 passed, 0 failed (Phase 6.1).** Register (201, public user only, no hash in any response), row in `users`, hash not plaintext, display name UTF-8, UTC timestamp, cookie flags, session id regenerated, CSRF rotation on register/login/logout, `me`, duplicate e-mail (different case) `409`, invalid inputs `400` (including a NUL byte in the password), wrong CSRF `403`, rejected registrations write nothing, logout and old session id replay fails, wrong password and unknown e-mail both `401 invalid_credentials`, correct login (case-insensitive e-mail), pre-login token rejected after login, 6th failure in a session `429`, runs GET/POST with CSRF header, cross-origin runs POST `403 cross_origin`, client knowledge/title ignored, row in `user_runs` with JSON choice ids, invalid choice id / incomplete path / unknown ending / unknown scenario / non-array ids, second account isolation, `ending_mismatch`, timeline GET, timeline POST matrix (missing token, wrong token, other session's token, fresh session without a token -> `session_expired`, cross-origin, `Sec-Fetch-Site: cross-site`, body field, header, valid DB row, update of the same row, rejected POSTs write nothing, another session cannot write with this session's token, 8 KB cap, expired session -> `session_expired`, then a fresh token saves), 16 KB body cap `413`, malformed JSON `400`, form register/login/logout redirects with a fresh token at each step, `account.php` signed-in view, token embed and list, array parameters produce no PHP warning, `account.php` never reflects `?error=` text, headers (`no-store`, `nosniff`, frame options, frame-ancestors, no `X-Powered-By` on JSON), delete cascades to runs, and a final scan that no response leaked a hash, SQL error, stack trace or the database password.
- **`tools/qa/phase6-1-csrf.mjs`: 37 passed, 0 failed (Phase 6.1, Playwright + Chromium against PHP and MariaDB).** Covers the whole browser flow: embedded token, fetch token, register, rotate on register, logout, login, frontend decision saved through `api/timeline.php`, direct save with a valid token, missing token, wrong token, token from another browser session in both directions, cross-origin request with a valid cookie and token, rejected writes change nothing, expired session (cookies cleared) where the page fetches a fresh token and the save lands in the new session, the old token rejected afterwards, the account forms without JavaScript, and the account Save button on an expired session returning to the sign-in form. On the static export it checks that no PHP endpoint is called and the thread stays in localStorage.
- **Outage and recovery:** with MariaDB stopped, pages still return 200, `account.php` shows "The database could not be reached", auth answers `503 db_unavailable`, runs answers `401`/`503`, timeline answers `persisted:false`, the log holds "DB connection failed" lines and never a password; after restart everything works without restarting PHP.
- **Schema:** `sql/schema.sql` re-import is a no-op; the legacy `timeline_runs` `ALTER TABLE` applies on a scratch database and old rows stay valid.
- All 73 checks are listed by name with results in `docs/qa-phase6.md`.

### What was not tested (and must be checked on the cPanel host)

- The host itself: PHP version and extensions (`pdo_mysql`), session file permissions and `session.save_path`, real HTTPS cookie delivery, and whether `.htaccess` is honoured (and ModSecurity or a proxy sits in front of `/api/`).
- MySQL 8.0 specifically: the test server is MariaDB 10.11; the SQL is plain MySQL 5.7+/8.0 syntax (no MariaDB-only statements).
- The signed-in view and the "save the thread in this browser" button were checked by the API test and by rendering `account.php` HTML, not by clicking the button in a browser with a database.
- Concurrent load on the per-address throttle.

First checks on the host: import `sql/schema.sql`, load `account.php`, register a test account, sign out, sign in, open a chapter, finish it, save the thread from `account.php`, confirm the row in `user_runs`, then delete the test account. The full host checklist is in `docs/qa-phase6.md` section 8.

---

## Phase 7: saved threads (`api/threads.php`)

A signed-in player can keep up to **12 threads** of up to **64 KB** each. Chapter I, the anonymous mirror (`api/timeline.php`) and finished runs (`api/runs.php`) are unchanged.

### Endpoint

- `GET api/threads.php?scenario=alexandria` returns `{ok, threads:[{id, name, eraId, sceneId, updatedAt, doc}]}` for the signed-in user. Anonymous visitors get 401 `not_logged_in`. With no database configured, signed-out visitors get 401 and signed-in visitors get 503 `db_not_configured` or `db_unavailable`.
- `POST api/threads.php` with JSON `{action:'save', csrf, thread}` or `{action:'delete', csrf, id}`. The CSRF token may also travel in the `X-CSRF-Token` header. **CSRF is checked first**, before the login check, any database work or the throttle. Request bodies over 64 KB + 4 KB are refused with 413 `payload_too_large`.
- `save` validates and cleans the thread with `whatif_thread_clean()` in `includes/timeline.php`: version 2, valid thread id, known slug, era, scene, choice ids, fact names and variable names only; variables are clamped to 0 to 100; unknown extra fields are dropped. Refusals: 400 `invalid_thread`, 409 `too_many_threads`. The server sets `updatedAt` itself and never runs the rules.
- `delete` removes one thread owned by the user and answers `{ok, deleted:true}`. Deleting an unknown or another user's id changes nothing.
- Ownership is always enforced by `user_id` in the SQL `WHERE` clause. A second user cannot list, overwrite or delete another user's thread.
- The throttle allows 600 writes per 10 minutes per address. Errors use the allowance list in `includes/auth.php` only.

### Table

Run `sql/migrations/phase7-threads.sql` once on an existing database (or import `sql/schema.sql` on a new one). It creates `threads`:

```
id, user_id, thread_key, scenario_slug, name, era_id, scene_id, doc_json, created_at, updated_at
UNIQUE (user_id, thread_key)
FOREIGN KEY user_id -> users(id) ON DELETE CASCADE
```

The browser keeps the same threads in `localStorage` (`whatif.threads.v1` and `whatif.thread.<id>`) and syncs them only when the page was rendered by PHP with a signed-in user (`WHATIF_SIGNED_IN`). In the static export `WHATIF_API_THREADS` is null and no request is made. If the database is missing, the browser copy still works.

### Tested

`tools/test-threads.php`: 4 checks against the no-database server, 24 checks against PHP + MariaDB 10.11.7 (register two users, save, update, list, round trip, injected field dropped, unknown fact/era/choice refused, out-of-range variable clamped, oversize body, cross-user read/overwrite/delete refused, owner delete, 12-thread cap). A cPanel MySQL server has not been tested here.
