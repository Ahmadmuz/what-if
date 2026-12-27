# WHAT IF? — cPanel deployment checklist (shared hosting, one folder only)

This checklist puts WHAT IF? in its own folder on a shared cPanel account that already hosts another website (your uncle's). It keeps everything inside that folder. It does not touch DNS, domains, the account root `.htaccess`, PHP settings for the whole domain, or any file that belongs to the other site.

Nothing in this file has been run on a real cPanel host: no cPanel login was available. The PHP code, schema and `.htaccess` rules were tested on a local PHP 8.4 server with a real MariaDB 10.11.7 server. Read the "What is untested on the host" section before you start.

## Golden rules

1. Work only inside `public_html/whatif/` (or another dedicated folder name you choose). Never upload WHAT IF? files to `public_html/` itself.
2. Never edit `public_html/.htaccess`. Whatever is there belongs to the existing site.
3. Do not change DNS records, domains, nameservers or SSL settings without the account owner's clear agreement. You do not need any of those changes for the steps below.
4. Do not change the PHP version of the whole domain: that would change your uncle's site too. Check the current version first (step 5).
5. Make a backup before you touch anything: cPanel **File Manager** → select the `whatif` folder → **Compress** → download the zip. Keep it outside the account.
6. Never write real database passwords into a file you commit, email or paste into chat.

## Step 1 — Upload (about 5 minutes)

1. In **File Manager**, open `public_html/` and create a new folder, for example `whatif`. Stay in that folder for every upload below.
2. Upload the project contents, flat into `whatif/` (so `whatif/index.php` exists), with these rules:
   - Upload: `index.php`, `scenario.php`, `credits.php`, `account.php`, `leaderboard.php`, `.htaccess`, `admin/`, `api/`, `assets/`, `data/`, `docs/`, `includes/`, `sql/`.
   - Do not upload: `_site/`, `tools/`, `.git/`, `.github/`, `.gitignore`, or any local test output. `tools/` is only for tests and is blocked by `.htaccess` anyway; keeping it off the server is cleaner.
3. File permissions: files `644`, folders `755`. Do not change permissions on `public_html/` or anything outside `whatif/`.
4. Check: open `https://your-domain/whatif/` in a browser. The home page must load.

## Step 2 — Database (about 10 minutes)

1. cPanel → **MySQL® Databases**.
2. Create a database, for example `whatif_db`. cPanel prefixes it with the account name: `account_whatif_db`.
3. Create a user with a long random password, for example `whatif_user` (`account_whatif_user`).
4. Add that user to that database with **ALL PRIVILEGES**. Do not give it access to any other database.
5. cPanel → **phpMyAdmin** → select the new database → **Import** → choose `sql/schema.sql` from your local copy → **Go**.
6. Check: phpMyAdmin lists the tables: `timeline_runs`, `user_runs`, `users`, `threads`, `user_sessions`, `email_tokens`, `play_sessions`, `play_era_time`, `play_time_hourly`, `endings_reached`, `user_eras`, `admin_log`.
7. **Existing Phase 7 database (upgrade):** back up the database first, then in phpMyAdmin select the database → **Import** → choose `sql/migrations/phase8-accounts.sql` → **Go**. Run it once. It adds the Phase 8 columns to `users` and creates the new tables; existing accounts get `username = player<id>` and a filled `email_key`. Existing passwords, runs and threads are unchanged. A new install imports `sql/schema.sql` instead and does not need the migration.

## Step 3 — Settings (about 5 minutes)

Choose one way to give the site the database details:

- **Environment variables (preferred):** in cPanel look for **Setup PHP Environment** / **MultiPHP INI** / the hosting panel's "Environment variables" feature and add `WHATIF_DB_HOST` (`localhost`), `WHATIF_DB_NAME`, `WHATIF_DB_USER`, `WHATIF_DB_PASS`. Optional: `WHATIF_DB_PORT`, `WHATIF_DB_SOCKET`.
- **Edit `includes/config.php`:** replace the empty defaults with the database name, user and password. This file lives inside `includes/`, which `.htaccess` blocks and PHP executes without printing anything. Set its permission to `600` if File Manager allows it. Keep the edited file out of any repository.

Do not add `WHATIF_THROTTLE_OFF` on the public site.

**Phase 8 keys (all optional, same two ways to set them):**

| Key | What to set |
| --- | --- |
| `WHATIF_ADMIN_EMAIL` | The email of your own account. That account can open `/admin/` without any password in a file. Or set the role later with `php tools/make-admin.php you@example.com`. |
| `WHATIF_MAIL_ENABLED` | `1` to send account mail with PHP `mail()`. Leave unset to keep mail off. |
| `WHATIF_MAIL_FROM` | A real mailbox on your domain, for example `no-reply@your-domain`. Needed for mail. |
| `WHATIF_MAIL_FROM_NAME` | `WHAT IF?` (optional). |
| `WHATIF_MAIL_HOST` | Optional mail host name for the mail envelope (only if your host asks for it). |
| `WHATIF_MAIL_LOG` | Optional file path. When mail is off, the confirmation and reset links are written to the server error log, and also to this file if set. Use it for your own test, then clear it. Never put it inside the public folder. |
| `WHATIF_SITE_URL` | `https://your-domain/whatif` (no trailing slash). Used for links in mail and for the Google redirect. |
| `WHATIF_GOOGLE_CLIENT_ID` | From Google Cloud; see `docs/google-sign-in.md`. |
| `WHATIF_GOOGLE_CLIENT_SECRET` | From Google Cloud; keep it secret. |
| `WHATIF_GOOGLE_REDIRECT_URI` | Optional; only if the redirect URL differs from `WHATIF_SITE_URL` + `/api/auth.php?action=google_callback`. |

If the Google values are empty, the Google button is hidden and the page says "Google sign-in is off on this site." If mail is off, the account page says so plainly and the verification link goes to the server log so you can test.

First admin: sign up normally at `account.php`, then either put that email in `WHATIF_ADMIN_EMAIL` or run `php tools/make-admin.php that-email` on the host (or from a local copy pointed at the same database). There is no default password and no hard-coded admin login.

## Step 4 — `.htaccess` (inside the WHAT IF? folder only)

The `.htaccess` that ships with the project sits in `whatif/.htaccess`. Every rule in it is relative to that folder:

- It returns 404 for `whatif/tools/`, `whatif/sql/`, `whatif/includes/`, `whatif/data/` and dotfiles (`.git`, `.github`, `.htaccess`, `.gitignore`).
- It turns off directory listings, removes `X-Powered-By` and adds `X-Content-Type-Options`, `X-Frame-Options` and `Referrer-Policy`.
- It contains a commented-out HTTPS redirect block for this folder only.

Checks after upload:

- `https://your-domain/whatif/tools/test-backend.php` returns **404**.
- `https://your-domain/whatif/includes/config.php` returns **404** (or a blank page if the host ignores `.htaccess`; it prints no secret either way).
- The existing website at `https://your-domain/` still loads exactly as before.
- If the host ignores `.htaccess` (rare), the site still works, but `includes/config.php` should then hold the settings only if you accept that it prints nothing; `tools/` must not be uploaded at all in that case.

## Step 5 — PHP version (check only, do not change blindly)

The code needs **PHP 8.1 or newer** (it uses `never` return types and `str_starts_with`). PHP 8.2, 8.3 or 8.4 is fine.

1. cPanel → **MultiPHP Manager** (or ask the host): read the PHP version for the domain.
2. If it is already 8.1 or newer: do nothing.
3. If it is older: **do not change it for the whole domain**, because the existing website shares it. Options: ask the host to confirm the other site works on 8.1+, or ask whether a subdomain with its own PHP version is allowed. Until then, do not switch on the database; the site is mostly static but the code still needs 8.1.

## Step 6 — HTTPS (host-level only)

1. cPanel → **SSL/TLS Status**: if the domain already has a valid certificate (AutoSSL) for the existing site, WHAT IF? is covered too, because it shares the domain.
2. Use the panel's **Force HTTPS Redirect** switch if it exists and is already on for the existing site. Do not edit the root `.htaccess` yourself for this.
3. Do not enable the commented HTTPS block in `whatif/.htaccess` until the certificate works; after that it is safe to uncomment, because it only redirects URLs inside `whatif/`.
4. With HTTPS on, the session cookie is sent with `Secure` automatically. Behind a proxy that ends TLS, the code also accepts `X-Forwarded-Proto: https`.

## Step 7 — Session and error log

- **Cookie:** the session cookie `whatif_session` is set with `path=/whatif/` (the folder the site sits in), `HttpOnly`, `SameSite=Lax`, and `Secure` on HTTPS. It is not sent to your uncle's pages.
- **Session files:** on shared hosting PHP session files usually live in a shared temp folder. If the panel lets you set `session.save_path` for this site only (MultiPHP INI Editor, per-domain), a private folder such as `whatif/.sessions` is better. If not, accept this small shared-hosting risk; do not change it for the whole domain.
- **Errors:** the site never prints PHP errors; they go to the PHP error log. Read them in cPanel → **Errors** or **Metrics → Error Log**. A healthy request leaves no new lines there.

## Step 8 — Production database tests (manual, on the live site)

Run these once after steps 1 to 6. Use your own test account, for example `whatif-test-1@your-domain`, never a real address. Everything here was tested locally against MariaDB; it has not been run on the cPanel database yet.

| # | Do this | Expected result |
| --- | --- | --- |
| 1 | Open `https://your-domain/whatif/api/auth.php?action=csrf` | `{"ok":true,"csrf":"<64 hex>","db":true,"user":null}`. Browser storage shows `whatif_session` with path `/whatif/`, HttpOnly, SameSite Lax, Secure. If `db` is `false`, the settings in step 3 are not reaching PHP. |
| 2 | `whatif/account.php` → **Create an account** with the test email and a 10+ character password | Redirect to `account.php?registered=1`; "Your account is ready. You are signed in." phpMyAdmin `users` row exists; `password_hash` starts with `$2y$` (never the plain password). |
| 3 | Press **Sign out**, then sign in again on `account.php` | "You are signed out." then "Welcome back. You are signed in." A wrong password shows "That email and password do not match an account." and no row changes. |
| 4 | Create the same account again with a different display name | "That email address already has an account. Try signing in instead." No second row. |
| 5 | Open the chapter, make one choice, reload the page; then `account.php` → **Save: The Library That Never Burned** | The thread continues after reload from the browser; the save button says "Saved. Your thread is now on your account." after the page reloads; `user_runs` has one row; the account page lists it. |
| 6 | On `account.php`, sign out, reload the page, then sign in and press the Save button again | The button works in the new session (token rotated on sign-in, then fresh token used). |
| 7 | CSRF rejection, from the browser console on `https://your-domain/whatif/scenario.php?slug=alexandria`:<br>`fetch('/whatif/api/timeline.php?scenario=alexandria',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({ids:['open']})}).then(r=>r.json().then(d=>console.log(r.status,d)))` | `403 {ok: false, error: 'csrf_failed'}`. No `timeline_runs` row changes. |
| 8 | CSRF cross-origin, from a terminal on your computer:<br>`curl -i -X POST 'https://your-domain/whatif/api/timeline.php?scenario=alexandria' -H 'Content-Type: application/json' -H 'Origin: https://evil.example' -d '{"ids":["open"]}'` | `HTTP/1.1 403` and `{"ok":false,"error":"cross_origin"}`. |
| 9 | Database disconnection: back up `includes/config.php` (or note the env values), temporarily change only the database password to a wrong value, then reload the chapter and `account.php`; restore the value straight after | Chapter still loads and plays, the thread stays in the browser. `account.php` shows "The database could not be reached". The chapter still saves to the browser. After restoring, everything works again without restarting anything. Do this on a quiet minute. |
| 10 | Clean up: in phpMyAdmin delete the test user row (`users`; its runs delete with it) and any `timeline_runs` rows you made; change the test password. Delete your local backup of `config.php`. | Only real data remains. |

Expected values for the two API failure modes, for reference: registration when the database password is wrong answers `503 {"ok":false,"error":"db_unavailable"}`; with no database name set it answers `503 db_not_configured`; `api/timeline.php` answers `200 {"ok":true,"persisted":false}` and the site carries on in browser storage.

**With SSH access (optional, stronger):** upload `tools/test-backend-db.php` for the test run, export `WHATIF_TEST_BASE=https://your-domain/whatif`, `WHATIF_TEST_DB_DSN` (host, database name), `WHATIF_TEST_DB_USER`, `WHATIF_TEST_DB_PASS` and run `php tools/test-backend-db.php`. The local run gave **97 passed, 0 failed**. It creates random test accounts and deletes them at the end. Remove `tools/` from the server afterwards. If you have no SSH, the table above covers the same main paths by hand.

## Step 9 — What is untested on the host

- `.htaccess` rules (404 blocking, headers, `Options -Indexes`) were never run on Apache; they are written to work inside the folder only.
- Real HTTPS cookie delivery and `Secure` flag on the host.
- The cPanel MySQL server (local tests used MariaDB 10.11.7).
- PHP version and extensions on the host (`pdo_mysql` must be enabled; it is on almost every cPanel host).
- Shared session temp folder behaviour.
- If a proxy or CDN hides the visitor address, the per-address throttle sees the proxy address for everyone. The host-level firewall or ModSecurity rule is the better place for extra rate limiting.

## Manual tasks that remain with you

1. Create the folder, upload, create the database, import the schema, set the settings, check `.htaccess` and PHP version.
2. Run the ten production database tests above and send back any row that does not match.
3. Decide about HTTPS (use the host switch).
4. Ask the host about the PHP version before switching the database on if it is below 8.1.
5. Listen to the audio and try a real phone, using `docs/audio-listening-checklist.md` and `docs/real-device-checklist.md`.
