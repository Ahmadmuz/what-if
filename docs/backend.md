# WHAT IF? — backend: accounts, saved threads and the timeline mirror (Phase 5)

The backend is **optional**. The site is a PHP 8 application that renders every page from `data/scenarios.php`; nothing on the homepage, the chapter or the credits page needs MySQL. On GitHub Pages the site is a static export and there is no PHP at all.

| Mode | How it runs | What works |
| --- | --- | --- |
| Static (GitHub Pages) | `scenario.html`, `index.html`, `credits.html` in `_site/` | Homepage, chapter, all 16 branches, map, narration, sound, credits. `window.WHATIF_API` is `null`; no backend calls. `account.php` is not part of the export. |
| PHP, no database (default) | Upload the PHP source, leave `WHATIF_DB_NAME` empty | Everything above, plus the chapter's timeline is mirrored to `api/timeline.php` which answers `persisted:false`. `account.php` shows "The database is not configured". API endpoints answer `503 db_not_configured` after CSRF and input checks. |
| PHP + MySQL (cPanel) | Import `sql/schema.sql`, set the database settings | The above, plus accounts (`api/auth.php`), saved finished threads (`api/runs.php`), and the server-side timeline mirror (`api/timeline.php`). |

The front end in `assets/js/scenario.js` was not changed for Phase 5. It still calls `api/timeline.php` with `{ids:[...]}` and works in every mode.

## 1. Files

| File | Role |
| --- | --- |
| `includes/db.php` | `whatif_db_configured()` and `whatif_db()` (PDO MySQL, real prepared statements, 3 s timeout, returns `null` on any failure). |
| `includes/auth.php` | Session start with a hardened cookie, CSRF token issue and verify, JSON body reader (size cap), validation, session throttle, current user, login/logout helpers, `WhatifHttpError`. |
| `api/auth.php` | `csrf`, `me`, `register`, `login`, `logout`. |
| `api/runs.php` | List and save finished threads for the signed-in user. |
| `api/timeline.php` | Unchanged Phase 4 endpoint: anonymous per-session timeline mirror. |
| `account.php` | Plain PHP page: no-database notice, sign-in and register forms, signed-in view with saved threads and a "save the thread in this browser" button. |
| `sql/schema.sql` | `timeline_runs`, `users`, `user_runs`. |
| `tools/test-backend.php` | CLI smoke test against a running local server (no database needed). |
| `includes/config.php` | Unchanged: reads `WHATIF_DB_HOST`, `WHATIF_DB_NAME`, `WHATIF_DB_USER`, `WHATIF_DB_PASS`. |

## 2. Endpoint reference

All responses are JSON (`Content-Type: application/json; charset=utf-8`, `Cache-Control: no-store`, `X-Content-Type-Options: nosniff`). Errors are `{"ok":false,"error":"<code>"}`. CSRF token: header `X-CSRF-Token`, or field `csrf` in the JSON body or in a url-encoded form.

### `GET api/auth.php?action=csrf`

`200 {"ok":true,"csrf":"<64 hex>","db":true|false,"user":{"id","email","displayName"}|null}`

Starts a session if needed and returns the CSRF token for it.

### `GET api/auth.php?action=me`

`200 {"ok":true,"user":{...}|null}`. Other methods: `405 method_not_allowed`.

### `POST api/auth.php?action=register`

Body: `email`, `displayName`, `password`, `csrf` (header or field).

| Check | Failure |
| --- | --- |
| CSRF token | `403 csrf_failed` |
| Valid email, at most 190 characters | `400 invalid_email` |
| Display name 2–60 letters, digits, spaces, `. ' -` | `400 invalid_name` |
| Password 10–200 bytes | `400 weak_password` |
| More than 5 attempts in 10 minutes for this session | `429 too_many_attempts` |
| Database configured | `503 db_not_configured` |
| Email not already used | `409 email_taken` |

Success: `201 {"ok":true,"user":{...}}`. The password is stored with `password_hash($password, PASSWORD_DEFAULT)`; the session id is regenerated and the visitor is signed in. A url-encoded form post gets `303` to `../account.php?registered=1` (or `?error=<code>`).

### `POST api/auth.php?action=login`

Body: `email`, `password`, `csrf`.

`400 missing_credentials`, `403 csrf_failed`, `429 too_many_attempts` (5 failures per 10 minutes per session), `503 db_not_configured`, `401 invalid_credentials` (the same answer for an unknown email and a wrong password), `200 {"ok":true,"user":{...}}`. A successful login regenerates the session id, keeps the CSRF token and rehashes the password when PHP's default cost has changed.

### `POST api/auth.php?action=logout`

Body: `csrf`. `200 {"ok":true}`. Clears the session data and regenerates the session id.

### Unknown action / wrong method

`404 unknown_action`, `405 method_not_allowed`.

### `GET api/runs.php[?scenario=<slug>]`

Signed-in users only. `401 not_logged_in`, `503 db_not_configured`.

`200 {"ok":true,"runs":[{"id","scenario","endingId","endingTitle","knowledge","choiceIds":[...],"at":"YYYY-MM-DD HH:MM:SS"}]}` newest first, at most 50 rows. Timestamps are UTC.

### `POST api/runs.php`

Body: `scenario`, `endingId`, `choiceIds`, `csrf`.

| Check (in this order) | Failure |
| --- | --- |
| Signed in | `401 not_logged_in` |
| CSRF token | `403 csrf_failed` |
| Scenario exists and has `nodes` | `404 unknown_scenario` |
| `choiceIds` is one valid id per node, in order, from `data/scenarios.php` | `400 invalid_choice_ids` |
| The path has all decisions | `400 incomplete_run` |
| `endingId` exists in the scenario | `400 invalid_ending` |

The score (`knowledge`) and the ending title are computed on the server from the scenario data; values sent by the client are ignored. Success: `201 {"ok":true,"run":{...}}`.

### `GET|POST api/timeline.php?scenario=<slug>`

Unchanged from Phase 4:

- `GET` -> `200 {"ok":true,"persisted":false,"ids":null}` without a database, or `{"ok":true,"persisted":true,"ids":[...]|null}` with one.
- `POST {"ids":[...]}` -> `200 {"ok":true,"persisted":true|false}`. Ids are checked against the scenario choices in order.
- `404 unknown_scenario`, `405 method_not_allowed`, `400 bad_request`, `413 payload_too_large` on an oversized body.

`api/timeline.php` was deliberately **not** hardened with CSRF: the chapter JavaScript sends no token, and the contract must not break. It writes only the visitor's own session-scoped row and only values that are valid choice ids. That is recorded here as a known, accepted limit (audit item D10).

## 3. Security notes

- **Passwords:** `password_hash()` with `PASSWORD_DEFAULT` (bcrypt on PHP 8.4; argon2id becomes the default if a host configures it). Never returned by any endpoint. `password_verify()` on login, `password_needs_rehash()` upgrade.
- **Sessions:** cookie `whatif_session`, `httponly`, `samesite=Lax`, `secure` when HTTPS is detected, new id on login, register and logout (`session_regenerate_id(true)`), CSRF token kept across regeneration.
- **CSRF:** 32 random bytes (64 hex) per session, compared with `hash_equals`. Required for every state-changing auth and runs call. No `SameSite=None`, no cross-site form can pass.
- **SQL:** every query is a prepared statement with bound values; PDO emulated prepares are off. Table and column names are fixed strings, never user input. `LIMIT 50` is a constant.
- **Input:** JSON body capped at 16 KB (`413 payload_too_large`), email lower-cased and length-capped, display name matched against a Unicode letter/digit/space/punctuation pattern, password length 10–200 bytes, scenario slugs and choice ids checked against `data/scenarios.php`.
- **Enumeration:** login answers `401 invalid_credentials` for both unknown emails and wrong passwords. Registration does reveal `409 email_taken`, which is the normal behaviour of a sign-up form.
- **Throttle:** per-session list of failure timestamps in the session file. This slows a single browser session; it does not stop a bot that drops cookies. For a public deployment with real traffic, add a host-level rule (cPanel ModSecurity or a firewall) for `/api/auth.php`.
- **Static mode:** when the database is not configured, the endpoints still check CSRF and validation first (so the behaviour is testable), then answer `503 db_not_configured`. No user data is stored.
- **Errors:** PDO exceptions are logged with `error_log()` and never sent to the client; clients get `500 server_error`.
- **No trackers, no third-party services, no email sending.** No password reset by email; a forgotten password has no recovery flow in this version.

## 4. cPanel setup

1. **MySQL® Databases:** create a database and a user with a strong password; add the user to the database with ALL PRIVILEGES. On cPanel the names look like `account_whatif_db` and `account_user`.
2. **phpMyAdmin:** select the database, open **Import**, import `sql/schema.sql`. On a new install it creates `timeline_runs`, `users` and `user_runs`.
3. **Settings:** either edit `includes/config.php` defaults (`host`, `name`, `user`, `pass`) or set the environment variables `WHATIF_DB_HOST`, `WHATIF_DB_NAME`, `WHATIF_DB_USER`, `WHATIF_DB_PASS` in the hosting panel. Do not commit real credentials.
4. **Check:** open `https://your-domain/account.php` (the setup notice must be gone), then `https://your-domain/api/auth.php?action=csrf` (it must show `"db":true`). If the connection fails, the site still renders and the notice "The database could not be reached" appears; the PHP error log has the reason.
5. **Links:** the shared header and footer do not yet link to `account.php`; add a link if you want visitors to find it. (The navigation files were outside this workstream's file ownership.)

### Migration for an install that already has the Phase 4 tables

`CREATE TABLE IF NOT EXISTS` does not change an existing table. `users` and `user_runs` are created by the import above. To add the optional `user_id` column to an old `timeline_runs` table, run once in phpMyAdmin (SQL tab):

```sql
ALTER TABLE timeline_runs
  ADD COLUMN user_id BIGINT UNSIGNED NULL AFTER id,
  ADD KEY idx_timeline_user (user_id);
```

Current code does not read or write `timeline_runs.user_id`; the column only reserves the link for later. Existing rows stay valid.

### Subfolder installs

All paths are relative (`../account.php`, `api/auth.php`), so a subfolder such as `public_html/whatif/` works. The session cookie path is `/`, which is valid for a subfolder too.

## 5. account.php

- **No database configured:** heading "The database is not configured", three setup steps and a link to this file. HTTP 200.
- **Database configured, signed out:** sign-in and create-account forms. They post to `api/auth.php?action=login|register` with a hidden CSRF field. JavaScript is not required: a url-encoded form post gets a `303` redirect back to `account.php` with a status or error code in the query string.
- **Signed in:** display name and email, a sign-out button, a "save the thread in this browser" button per playable chapter, and the list of saved threads (ending title, scenario, score, number of choices, UTC timestamp).
- **"Save the thread in this browser":** reads `whatif.timeline.<slug>.v1` from `localStorage`, takes the latest ending id from `whatif.history.<slug>.v1`, and posts to `api/runs.php` with the CSRF header. It only works when the browser holds a finished thread for that chapter. If the history entry is missing, the server answers `invalid_ending` and the page says so.
- Minimal page-specific styles are inline in `account.php`; no shared CSS file was edited.

## 6. Tests

`tools/test-backend.php` (run with the local PHP server up):

```
php tools/test-backend.php
```

It targets `http://127.0.0.1:8099` (override with `WHATIF_TEST_BASE`) and prints PASS/FAIL per check, exiting non-zero on failure. It starts nothing and needs no database.

### What was tested (PHP 8.4.23 CLI runtime, local built-in server, no database)

- `php -l` on every PHP file touched: no syntax errors.
- 29 checks, all passing: timeline GET/POST/404/405 contract; CSRF token shape and `db:false,user:null`; `me`; register and login rejected without or with a wrong CSRF token; invalid email, short name, markup in name, short password; valid register and login reaching `503 db_not_configured`; url-encoded form register redirecting to `account.php?error=db_not_configured`; wrong methods `405`; unknown action `404`; logout with valid CSRF; runs GET/POST/PUT anonymous `401 not_logged_in`; `account.php` HTTP 200 and the no-database notice.
- `account.php` HTML contains no PHP warnings or notices.

### What was not tested (and must be checked on the cPanel host)

- Any SQL against a live MySQL server: table creation, `INSERT ... SELECT` queries in `api/auth.php`, `api/runs.php` and `api/timeline.php`, the `23000` duplicate-email path, `password_hash`/`password_verify` round trip, and the `ALTER TABLE` migration. No MySQL server exists in this environment. The SQL was written for MySQL 5.7+/8.0/MariaDB 10.2+ and reviewed by hand only.
- The signed-in views of `account.php` and the "save the thread in this browser" button in a real browser with a database.
- Real session cookie behaviour over HTTPS on cPanel, session file permissions and `session.save_path`.
- An actual failed-login `429` after five attempts (the throttle code path is not covered by the smoke test because it needs a database to reach the failure counter).

First checks on the host: import `sql/schema.sql`, load `account.php`, register a test account, sign out, sign in, open a chapter, finish it, save the thread from `account.php`, confirm the row in `user_runs`, then delete the test account.
