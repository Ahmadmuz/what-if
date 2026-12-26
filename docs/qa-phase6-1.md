# WHAT IF? — Phase 6.1 QA record: CSRF fix, independent audit, launch checks

Date: 26 December 2026. Phase 6 commit: `d5ed59c`. Phase 6.1 adds no feature and changes no page design. It closes the known limit from Phase 6 ("api/timeline.php has no CSRF token"), fixes what an independent audit confirmed, and records the launch checks.

## Environment (what was real)

| Piece | What ran | Real or emulated |
| --- | --- | --- |
| Database | MariaDB 10.11.7 in a user folder (no root), TCP port 3307, database `whatif_test` | **Real server.** |
| PHP | PHP 8.4.23 built-in server, with DB on 127.0.0.1:8099, without DB on 8095/8096, a copy under `/tmp/subtest/whatif` on 8097 to test a subfolder install | Real PHP; built-in server, not Apache |
| Static export | `_site/` rebuilt by `tools/build-static.sh`, served on 127.0.0.1:8098 | Real static files |
| Browser | Headless Chromium bundled with Playwright | Real engine, no window |
| Sound | Web Audio graph and a scripted speech engine in Chromium | **No speakers, no voice.** Nobody listened. |
| Phones / tablets | Viewport sizes and touch events | **Emulated only.** No real device. |
| cPanel / Apache | None available | **Not tested on the host.** |

## 1. CSRF implementation (the Phase 6 limit, now fixed)

Requirement from the brief: secure tokens, validate on every state-changing request, reject missing or invalid tokens, constant-time comparison, legitimate frontend keeps working, expired sessions handled, cross-origin writes blocked, static mode and browser storage untouched.

**Server (`includes/auth.php`, `api/timeline.php`, `api/auth.php`, `api/runs.php`):**

- Token: 32 random bytes from `random_bytes(32)` (64 hex), stored in `$_SESSION['whatif_csrf']`. Created by `whatif_csrf_token()` on `GET api/auth.php?action=csrf` or when the chapter page renders.
- Rotation: `whatif_login_user()` and `whatif_logout_user()` call `whatif_csrf_rotate()` after `session_regenerate_id(true)`. Register and login issue a fresh token; a pre-login token gets `403 csrf_failed`.
- Accepted places: header `X-CSRF-Token` or body field `csrf` (JSON or url-encoded form). Comparison: `hash_equals()` (constant time).
- Same-origin check `whatif_is_cross_origin()` runs first in `whatif_csrf_verify()`: rejects when `Sec-Fetch-Site` is `cross-site` or `same-site`, or when the `Origin` (else `Referer`) host differs from `Host`. Requests with neither header (curl, old browsers) go on to the token check.
- Error codes: `403 cross_origin`, `403 csrf_failed` (no token, or a token that is not this session's), `403 session_expired` (a token was sent but the session holds none, for example after the session ended or from another session). Every state-changing route calls `whatif_csrf_verify()`: `api/auth.php` register/login/logout, `api/runs.php` POST, `api/timeline.php` POST. GET handlers and 405 paths change nothing.
- `api/timeline.php` POST order is now: read body under the 8 KB cap -> CSRF verify -> size check -> JSON shape check -> throttle -> database. A rejected request never reaches the throttle or the database. With no database, the token is checked first, then the answer is `200 persisted:false`.
- `account.php` and `api/auth.php` form posts carry a hidden `csrf` field. `scenario.php` embeds the token as `window.WHATIF_CSRF` (only when not building the static export). `whatif_json_out()` removes `X-Powered-By`.

**Browser (`assets/js/scenario.js`, `account.php`):**

- `syncRemote()` sends `X-CSRF-Token`. On `403` with `csrf_failed` or `session_expired` it clears `window.WHATIF_CSRF`, fetches `api/auth.php?action=csrf`, and retries once (new token, new session if the old session had ended). Failures stay silent; the thread remains in localStorage.
- `account.php` save button: on `403` it fetches a fresh token and retries once; if the retry still fails, or the answer is `401 not_logged_in`, it says the session ended and reloads to the sign-in form.
- Static export: `window.WHATIF_API` is `null` and `window.WHATIF_CSRF` is not emitted, so no PHP request is made; the thread stays in localStorage.

**Expired session recovery (tested in a real browser):** cookies cleared while the chapter page still holds the old token -> next decision -> `403 session_expired` -> script fetches a fresh token -> second attempt returns `200 persisted:true` -> the new session has the saved ids; the old token is rejected afterwards.

## 2. Independent security audit

A separate reviewer agent (`freebuff-auditor`) audited the whole PHP application with fresh eyes, without relying on the Phase 6 notes. It read the code and exercised the live PHP + MariaDB server. Confirmed findings, all fixed:

| ID | Severity | Finding | Fix | Evidence |
| --- | --- | --- | --- | --- |
| F1 | Medium | Session cookie was set with `path=/`, so on a shared account (`public_html/whatif`) the uncle's pages would receive the WHAT IF? cookie | `whatif_cookie_path()` derives the path from the app folder inside the document root; `/` at a domain root | Copy served from `/tmp/subtest/whatif`: `Set-Cookie: whatif_session=...; path=/whatif/; HttpOnly; SameSite=Lax`; at a root install: `path=/` |
| F2 | Low | JSON responses from `api/auth.php` and `api/runs.php` still carried `X-Powered-By: PHP/8.4.23` | `header_remove('X-Powered-By')` moved into `whatif_json_out()` | DB test: "auth JSON response does not expose X-Powered-By", "runs JSON response does not expose X-Powered-By"; curl headers show none |
| F3 | Low | A NUL byte in a password passed validation and made `password_hash()` throw, giving HTTP 500 | `whatif_valid_password()` rejects `\0` | DB test: "register with a NUL byte in the password -> 400 weak_password (not 500)"; no-DB test: "register password with a NUL byte -> 400 weak_password" |
| F4 | Low | Account Save button on an ended session printed the raw code `not_logged_in` and stayed on the page | `401` is handled like the final `403`: message and reload to the sign-in form | Browser test: "account save with an expired session reloads to the sign-in form (401 recovery)" |
| H1 | Hardening | `.htaccess` `RedirectMatch` fallback pattern likely never matched in a folder `.htaccess`; dotfiles other than `.git`/`.github` not blocked | Pattern `"(^\|/)(tools\|sql\|includes\|data)(/\|$)"`; rewrite rule `(^\|/)\.(?!well-known)` returns 404 for dotfiles | Manual review; not run on Apache |
| H2 | Hardening | `includes/` and `data/` were reachable on Apache | Added to both `.htaccess` block rules | Manual review; not run on Apache |

Docs drift found by the reviewer was closed: `docs/backend.md` (CSRF on timeline, rotation, cookie path, test numbers), `sql/schema.sql` header comment, `README.md`, this record and the new cPanel checklist.

Minor notes accepted and recorded under "Remaining risks": no per-account cap on saved runs (each save needs a valid login, a valid CSRF token and a fully valid path); bcrypt uses the first 72 bytes of a password; passwords 73 to 200 bytes are accepted; no HSTS (belongs to the host); rate limit keys on `REMOTE_ADDR` (a proxy in front would share one bucket); shared `/tmp` session files on shared hosting (checklist suggests a private `session.save_path` if the panel allows it); docs/ is public on purpose and holds no credentials.

Reviewer verified as correctly handled: all queries prepared with emulated prepares off; output escaped with `e()` or `whatif_json`; no XSS found; session strict mode, cookies only, HttpOnly, Lax, Secure detection, id regeneration, old id rejected; bcrypt, dummy verify, uniform 401, rehash; CSRF matrix (missing, wrong, other session, cross-origin, `Sec-Fetch-Site`, form posts, rotation); static export has no `tools/`, `sql/`, `includes/`, `data/`, `.htaccess` or `.git`.

## 3. Test results (all run again in Phase 6.1)

| Suite | Target | Phase 6 | Phase 6.1 | Result |
| --- | --- | --- | --- | --- |
| `tools/test-backend.php` | PHP, no database | 29 / 29 | **38 / 38** | pass |
| `tools/test-backend-db.php` | PHP + MariaDB 10.11.7 | 73 / 73 | **97 / 97** | pass |
| `tools/qa/phase6-1-csrf.mjs` | PHP + MariaDB, Playwright | new | **37 / 37** | pass |
| `tools/qa/phase6-1-csrf.mjs` `STATIC=1` | `_site/` static export | new | **7 / 7** | pass |
| `tools/qa/phase5-browser.mjs` | PHP no-DB (49 checks) | 49 / 49 | **49 / 49** | pass |
| `tools/qa/phase5-browser.mjs` `STATIC=1` | `_site/` (48 checks) | 48 / 48 | **48 / 48** | pass |
| `tools/qa/phase6-a11y.mjs` | contrast, keyboard, touch, layout, rotation | 25 / 25 | **27 / 27** | pass |
| `tools/qa/phase6-audio.mjs` | sound graph, narration state machine | 37 / 37 | **37 / 37** (see note) | pass on rerun |
| `php -l` all PHP, `node --check` all JS | working tree | clean | clean | pass |

Total Phase 6.1: **340 check results, 0 failed on the final runs** (38 + 97 + 37 + 7 + 49 + 48 + 27 + 37).

**Audio suite note (not hidden):** the first Phase 6.1 run of `phase6-audio.mjs` reported 33/37: B7 (resume highlight), B8 (natural end line count), B11 (new scene first line) and B13 (pause fallback) failed on timing. The same script passed 37/37 on an immediate rerun without any code change. These four checks depend on a mock speech timer and are timing sensitive; the failures are recorded here as a flaky test, not a code regression. No audio code changed in Phase 6.1.

**New checks added in Phase 6.1 (names as printed by the suites):**

- No-DB (`test-backend.php`): timeline GET and headers never carry the CSRF token; timeline POST without CSRF, with a wrong CSRF, with a valid token from another origin, with `Sec-Fetch-Site: cross-site`; timeline POST with the header and with the body field accepted without DB; timeline POST over 8 KB with a token (413) and without (403 csrf_failed); register password with a NUL byte.
- DB (`test-backend-db.php`): CSRF token rotates on register, on logout and on login; logout with the pre-register token 403; runs POST with the pre-login token 403; runs POST from another origin 403; timeline POST without token 403 csrf_failed; timeline POST with another session's token in a fresh session 403 session_expired; timeline POST with a wrong token 403 csrf_failed; timeline POST with another session's token 403 csrf_failed; timeline POST from another origin 403 cross_origin; timeline POST with `Sec-Fetch-Site: cross-site` 403 cross_origin; rejected timeline POSTs wrote no row; timeline POST with a valid header persisted=true; timeline GET response carries no CSRF token; timeline POST with the body field updates the same row; another session cannot write with this session's token; the first session's timeline is unchanged by the other session's attempt; timeline POST over 8 KB with a token 413 and without 403; expired session (no cookie, old token) 403 session_expired; the fresh re-auth token saves in the new session; account.php embeds the session CSRF token for the save button; register with a NUL byte 400 weak_password; JSON responses do not expose X-Powered-By.
- Browser CSRF PHP + MariaDB (`phase6-1-csrf.mjs`, 37 checks): see the names in the run log; they cover token fetch, register, rotation, logout, login, the frontend save, valid, missing, wrong, other-session and cross-origin saves, no change after rejected writes, expired-session recovery, the no-JavaScript account forms, the 401 recovery of the Save button and no console errors.
- Browser static (`phase6-1-csrf.mjs` `STATIC=1`, 7 checks): page loads, no API and no token, decision kept in localStorage, restored after reload, no PHP request, no console errors.
- Accessibility suite: 6b (no horizontal overflow at emulated landscape 844x390, 740x360, 1180x820 on /, chapter, credits, account) and 6c (chapter map and its focus button stay inside the landscape viewport).
- Subfolder cookie path (manual curl, recorded above): `path=/whatif/` under a subfolder, `path=/` at root.

**Full per-check logs** from the final runs are in the working copy of the build session (`/tmp/dbtest61.log`, `/tmp/qa61-nodb.log`, `/tmp/qa61-csrf-browser.log`, `/tmp/qa61-csrf-static.log`, `/tmp/qa61-p5.log`, `/tmp/qa61-p5-static.log`, `/tmp/qa61-a11y.log`, `/tmp/qa61-audio2.log`). They are not committed.

## 4. Audio verification status

Unchanged from Phase 6: **no one heard any sound.** The environment is headless Chromium with no speakers and no installed speech voices; the audio suite uses a scripted speech engine. In Phase 6.1 no audio code changed; the suite was rerun as a regression check and passed 37/37 on the rerun (see the flake note above). Verified in code and tests: gain mapping, sliders and persistence, first-gesture start and the autoplay wait, mute fade, scene crossfade, ducking, pause/resume/replay state machine, pause fallback, speed, pronunciation spellings. **Not verified: voice naturalness, pronunciation on a real voice, mix balance, phone loudness, iOS audio rules.** The short checklist is `docs/audio-listening-checklist.md`.

## 5. Mobile verification status

No physical phone was available. Emulation only: headless Chromium at 320, 360, 390, 414, 768, 820, 1024 and 1440 px, plus new landscape checks 844x390, 740x360 and 1180x820 (no horizontal overflow, map and focus button inside the viewport), plus touch events for map drag, pinch, zone tap, mobile menu, scrolling and the timeline tree. **Real Android Chrome, real iPhone Safari, real pinch and real rotation still need a person.** The checklist is `docs/real-device-checklist.md` (now includes iPhone rotation).

## 6. cPanel deployment readiness

The step-by-step checklist is `docs/cpanel-deployment.md`. Key points:

- WHAT IF? stays in its own folder (`public_html/whatif/`). `.htaccess` lives in that folder; its rules are relative to it and cannot affect the existing site or the root `.htaccess`.
- The session cookie is scoped to `/whatif/`; it is not sent to the rest of the account.
- `tools/`, `sql/`, `includes/`, `data/` and dotfiles are blocked by the folder `.htaccess`; the static export never contains them.
- HTTPS uses the host switch and AutoSSL, not a root `.htaccess` edit; an optional folder-only HTTPS block is in `.htaccess` commented out.
- PHP 8.1 or newer is required. Do not change the domain's PHP version without checking the uncle's site first.
- Production database tests with expected results are step 8 of that checklist (register, sign-in/out, save timeline, reload, invalid credentials, duplicate account, CSRF rejection, DB disconnection and recovery, cleanup).
- Untested on the host: Apache `.htaccess` behaviour, real HTTPS cookies, cPanel MySQL, host PHP version/extensions, shared session folder, proxy handling.

## 7. Remaining risks and limitations

- No human listened to audio; no real phone, tablet, Safari or Firefox was used.
- No cPanel host was available: production database testing (section 6 of the brief) was **not** done; only the steps and expected results were prepared.
- CSRF: a script that already has the session cookie and knows the token can still act; that is the normal model. The token is embedded in the chapter HTML, which is sent with `no-store`.
- `api/runs.php` has no per-account write cap (low risk: login, CSRF and a full valid path are all required).
- bcrypt uses the first 72 bytes of a password; longer passwords are accepted but not stronger past 72 bytes.
- Rate limiting keys on `REMOTE_ADDR`; behind a proxy or CDN all visitors share one bucket.
- Shared-hosting session files may sit in a shared temp folder; set a private `session.save_path` if the panel allows it.
- No HSTS header (host-level setting).
- The audio suite has four timing-sensitive mock-speech checks (seen once as 33/37, then 37/37).
- Chapters II and III remain "in preparation"; no new features or scenarios were added.

## 8. Manual tasks that remain with Ahmadmuz

1. Deploy to cPanel using `docs/cpanel-deployment.md` (folder only) and run the ten production database tests.
2. Check whether the domain's PHP version is 8.1 or newer before switching the database on.
3. Listen to the audio with `docs/audio-listening-checklist.md`.
4. Try a real Android phone and a real iPhone using `docs/real-device-checklist.md` (now includes rotation).
5. Confirm the live GitHub Pages site after the push (rebuilt by the Pages workflow).
