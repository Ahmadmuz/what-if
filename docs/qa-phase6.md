# WHAT IF? — Phase 6 QA record: production validation

Date: 26 December 2026. Scope: verification and polish only. No daily challenges, voting, new scenarios or redesign.

Everything below was run on 26 December 2026 against this working tree. Nothing in this file is copied from an earlier phase unless it says so.

## Environment (what was actually real)

| Piece | What ran | Real or emulated |
| --- | --- | --- |
| Database | MariaDB **10.11.7**, official Ubuntu packages unpacked into a user folder (no root), own datadir and socket, TCP port 3307, user `whatif_user`, database `whatif_test` | **Real server.** Real MySQL protocol, real SQL execution. |
| PHP | PHP 8.4.23 CLI, built-in web server on 127.0.0.1:8099 with DB env vars, and on 8095/8096 without DB | Real PHP; built-in server, not Apache |
| Browser | Headless Chromium bundled with Playwright, Node 24.22.1 | Real engine, no visible window |
| Sound output | Web Audio graph inside Chromium, inspected through `WhatifSound.levels()` | **No speakers.** No human listened. |
| Speech | Scripted mock of `speechSynthesis` injected by the test; headless Chromium itself has zero voices | **No human heard a voice.** |
| Phones / tablets | Viewport sizes plus touch events (isMobile, hasTouch, DPR 2) in headless Chromium | **Emulated only.** No real Android, iPhone or tablet. |
| Hosting | Local built-in PHP server and `_site/` static export served locally | No cPanel host was available. |

## 1. Backend on a real database server

Setup: `sql/schema.sql` imported into `whatif_test` on MariaDB 10.11.7, then `tools/test-backend-db.php` run against the PHP server with `WHATIF_DB_PORT=3307`. The test creates its own accounts with random e-mail addresses, exercises every endpoint over HTTP, inspects rows with SQL through PDO, and deletes what it made.

**Result: 73 passed, 0 failed.**

| Test (what is expected) | Result | Actual / evidence |
| --- | --- | --- |
| csrf reports db=true | PASS | as expected |
| register valid -> 201 with public user only | PASS | as expected |
| register response has no password or hash field | PASS | as expected |
| user row exists in MySQL | PASS | as expected |
| password stored as bcrypt/argon hash, not plaintext | PASS | as expected |
| display name stored as typed (UTF-8) | PASS | as expected |
| created_at is set in UTC | PASS | as expected |
| session cookie is HttpOnly and SameSite=Lax | PASS | as expected |
| session id regenerated on register | PASS | as expected |
| me returns the signed-in user | PASS | as expected |
| duplicate email (different case) -> 409 email_taken | PASS | as expected |
| email over 190 characters -> 400 invalid_email | PASS | as expected |
| display name with markup -> 400 invalid_name | PASS | as expected |
| register with wrong CSRF -> 403 csrf_failed | PASS | as expected |
| rejected registrations wrote no user row | PASS | as expected |
| logout with wrong CSRF -> 403 | PASS | as expected |
| logout with valid CSRF -> 200 | PASS | as expected |
| me after logout -> user null | PASS | as expected |
| old session id cannot be replayed after logout | PASS | as expected |
| login wrong password -> 401 invalid_credentials | PASS | as expected |
| login unknown email -> same 401 invalid_credentials | PASS | as expected |
| login with wrong CSRF -> 403 csrf_failed | PASS | as expected |
| login with correct password (email case-insensitive) -> 200 | PASS | as expected |
| login response has no password or hash | PASS | as expected |
| session id regenerated on login | PASS | as expected |
| 6th failed login in a session -> 429 too_many_attempts | PASS | as expected |
| correct password is also throttled after 5 failures in that session | PASS | as expected |
| runs GET signed in, empty -> 200, runs [] | PASS | as expected |
| runs POST without CSRF -> 403 csrf_failed | PASS | as expected |
| runs POST with X-CSRF-Token header (token kept across login) -> 201 | PASS | as expected |
| server ignores client knowledge and ending title | PASS | as expected |
| user_runs row stored with server-computed score and title | PASS | as expected |
| user_runs.choice_ids stored as JSON array | PASS | as expected |
| runs POST invalid choice id -> 400 invalid_choice_ids | PASS | as expected |
| runs POST incomplete path -> 400 invalid_choice_ids | PASS | as expected |
| runs POST unknown ending -> 400 invalid_ending | PASS | as expected |
| runs POST unknown scenario -> 404 unknown_scenario | PASS | as expected |
| runs POST choiceIds not an array -> 400 invalid_choice_ids | PASS | as expected |
| runs GET returns the saved run | PASS | as expected |
| runs GET for another scenario -> empty list | PASS | as expected |
| runs GET anonymous -> 401 not_logged_in | PASS | as expected |
| runs POST path A,A,A,B labelled city-of-mind -> 400 ending_mismatch | PASS | as expected |
| mismatched run wrote no row | PASS | as expected |
| second account registers -> 201 | PASS | as expected |
| second account sees none of the first account runs | PASS | as expected |
| second account saves path A,A,A,B with its true ending The Quiet Workshop -> 201 | PASS | as expected |
| first account still sees only its own run | PASS | as expected |
| timeline GET with DB, new session -> persisted=true, ids null | PASS | as expected |
| timeline POST with DB -> persisted=true | PASS | as expected |
| timeline GET returns the stored ids, trimmed to valid choices in order | PASS | as expected |
| timeline_runs row stored with 64-hex session key | PASS | as expected |
| timeline POST updates the same row | PASS | as expected |
| another session does not see the first session timeline | PASS | as expected |
| timeline POST over 8 KB -> 413 payload_too_large | PASS | as expected |
| auth POST body over 16 KB -> 413 payload_too_large | PASS | as expected |
| auth POST malformed JSON -> 400 bad_json | PASS | as expected |
| form register -> 303 account.php?registered=1 | PASS | as expected |
| account.php signed in shows name, email and saved-thread section | PASS | as expected |
| account.php HTML has no hash, password or PHP error | PASS | as expected |
| form logout -> 303 account.php?signed_out=1 | PASS | as expected |
| form login -> 303 account.php?signed_in=1 | PASS | as expected |
| form login wrong password -> 303 account.php?error=invalid_credentials | PASS | as expected |
| account.php lists the saved thread for the signed-in user | PASS | as expected |
| timeline with array scenario param -> JSON 404, no PHP warning | PASS | as expected |
| account.php with array error param -> 200, generic notice, no PHP warning | PASS | as expected |
| account.php never reflects free text from ?error= | PASS | as expected |
| account.php maps a known error code to a plain message | PASS | as expected |
| register with array displayName -> 400 invalid_name, no PHP warning | PASS | as expected |
| auth JSON response has no-store and nosniff | PASS | as expected |
| HTML page sends nosniff, frame options and frame-ancestors | PASS | as expected |
| runs anonymous still -> 401 not_logged_in | PASS | as expected |
| deleting a user cascades to its saved runs | PASS | as expected |
| no response leaked a hash, SQL error, stack trace or database password | PASS | as expected |

### Database failure and recovery (manual, with the server stopped and started)

| Step | Result |
| --- | --- |
| Stop MariaDB, load homepage, chapter, credits | HTTP 200 each, page intact, no PHP notice in the HTML |
| Stop MariaDB, load `account.php` | HTTP 200 with "The database could not be reached" notice, no stack trace, no file path |
| Stop MariaDB, `api/auth.php?action=csrf` | `200 {"ok":true,"db":false,...}` |
| Stop MariaDB, register and login | `503 db_unavailable`, nothing written, no PHP warning on the wire |
| Stop MariaDB, `api/runs.php` anonymous / signed in | `401 not_logged_in` / `503 db_unavailable` |
| Stop MariaDB, `api/timeline.php` POST | `200 {"ok":true,"persisted":false,...}`, chapter keeps working on localStorage |
| PHP error log while down | 9 "DB connection failed" lines with the reason; no password, no request body |
| Start MariaDB again | `me`, `runs`, `login` and `timeline` work again without restarting PHP |
| Re-import `sql/schema.sql` twice | No error, tables unchanged (all `CREATE TABLE IF NOT EXISTS`) |
| Old Phase 4 `timeline_runs` table + `ALTER TABLE` from `docs/backend.md` | Applied on a scratch database without error; legacy rows still valid; scratch DB dropped |

### What was not tested on the database

- The cPanel host itself: its PHP version, session `save_path` permissions, HTTPS cookie delivery and whether ModSecurity or a proxy sits in front of `/api/`. The checklist in section 8 covers that.
- MySQL 8.0 specific behaviour (the test server is MariaDB 10.11; every SQL statement is plain MySQL 5.7+/8.0 syntax).
- Concurrent heavy load. The per-address throttle test runs sequentially.

## 2. Automated test suites

| Suite | Target | Result |
| --- | --- | --- |
| `tools/test-backend-db.php` | PHP site + MariaDB 10.11.7 | **73 passed, 0 failed** |
| `tools/test-backend.php` | PHP site, no database | **29 passed, 0 failed** |
| `tools/qa/phase5-browser.mjs` | PHP site, no-database mode (49 checks, includes new map clipping and mobile sections) | **49 passed, 0 failed** |
| `tools/qa/phase5-browser.mjs` with `STATIC=1` | rebuilt `_site/` static export | **48 passed, 0 failed** |
| `tools/qa/phase6-audio.mjs` | PHP site, headless Chromium + mock speech | **37 passed, 0 failed** |
| `tools/qa/phase6-a11y.mjs` | PHP site: contrast, keyboard, reduced motion, touch, layout, tree | **25 passed, 0 failed** |
| `php -l` every PHP file; `node --check` every JS file | working tree | clean |

Total: 261 checks, 0 failed. The Phase 5 browser suite first came back with a timeout when pointed at the database-enabled server: the server-side timeline mirror restored the previous branch in a reused browser session, so the next branch had no choices left. That is the mirror doing its job. The suite is meant for the no-database mode (and the static export); the API itself is covered by the 73-check database test.

### 2a. Browser suite (Phase 5 suite, 49 checks, PHP no-database mode)

| Test (what is expected) | Result | Actual / evidence |
| --- | --- | --- |
| modules loaded (game v3, cine ready) | PASS | as expected |
| PHP mode: WHATIF_API points at api/timeline.php | PASS | as expected |
| scene 1: reality note with 2 columns, no because line | PASS | as expected |
| realm scale: 14 segments, Ptolemaic (-305) current at 48 BC | PASS | as expected |
| mapFocus button present | PASS | as expected |
| rail label not clipped at 1440 | PASS | as expected |
| narration message when zero voices are installed | PASS | as expected |
| map camera focuses on Alexandria (k 1.8) at 48 BC | PASS | as expected |
| map projection constants agree with the Alexandria city dot (< 0.6 map units) | PASS | as expected |
| all 16 branches match the reference ending rule (UI, state, preview) | PASS | as expected |
| every branch: 4 echoes, 4 log rows, 4 tree nodes, 1 ending node | PASS | as expected |
| every scene 2-4 shows exactly one because line and one reality note | PASS | as expected |
| every ending: reality note shown, no because line, camera back at overview, Modern Egypt (1914) current | PASS | as expected |
| five endings reachable | PASS | as expected |
| mask 8 (open>guard>trade>keep) | PASS | The Quiet Workshop (old contradiction fixed) |
| mask 14 (open>harbour>hide>keep) | PASS | The Fortress of the Scrolls |
| mask 0 (open>guard>trade>spread) | PASS | The City of the Mind |
| zero console errors across branches | PASS | as expected |
| sound turns on after a click (context running) | PASS | as expected |
| scene 2 reacts to "open" with a because line | PASS | as expected |
| map focus follows scene 2 (Alexandria, k 1.8) | PASS | as expected |
| sound still on and running after the mood crossfade | PASS | as expected |
| map 415 AD at 1440: no partially cut city, realm or place label | PASS | as expected |
| period strip marks Eastern Roman (395) at 415 AD | PASS | as expected |
| Alexandria focus button zooms to k 3.2 | PASS | as expected |
| map reset returns to k 1 | PASS | as expected |
| selecting a period highlights its to-scale segment and prints its note | PASS | as expected |
| narration switch shows controls and stores the preference | PASS | as expected |
| narration note explains device voice or missing voices | PASS | as expected |
| scene 3 map focus (642 AD, k 1.85) | PASS | as expected |
| map 642 AD at 1440: no partially cut city, realm or place label (Cyrene, Athens included) | PASS | as expected |
| scene 4 map camera frames Venice and the Levant together (1486, k 1.3) | PASS | as expected |
| map 1486 at 1440: Antioch, Damascus, Jerusalem, Venice, Rome, Athens, Constantinople, Alexandria labels all inside the frame | PASS | as expected |
| ending: overview camera, no overflow, echoes and reality note present | PASS | as expected |
| desktop console errors 0 | PASS | as expected |
| mobile: menu opens with 3 links, Escape closes it | PASS | as expected |
| mobile menu causes no horizontal overflow | PASS | as expected |
| mobile menu link opens the credits page | PASS | as expected |
| mobile chapter: no overflow, menu available, reality single column, map buttons 40px+ | PASS | as expected |
| mobile scene 2: because line, map focus, no overflow | PASS | as expected |
| mobile console errors 0 | PASS | as expected |
| map 390px: no partially cut city, realm or place label on any of the 5 views | PASS | as expected |
| map 360px: no partially cut city, realm or place label on any of the 5 views | PASS | as expected |
| map 768px: no partially cut city, realm or place label on any of the 5 views | PASS | as expected |
| page / loads with expected content | PASS | as expected |
| page /credits.php loads with expected content | PASS | as expected |
| page /account.php loads with expected content | PASS | as expected |
| page /scenario.php?slug=nope loads with expected content | PASS | as expected |
| page console errors 0 | PASS | as expected |

The static export passed the same checks except the one that only applies to the PHP account link (48 of 49 checks exist in static mode; all passed).

### 2b. Audio checks (Phase 6)

| Test (what is expected) | Result | Actual / evidence |
| --- | --- | --- |
| A1. before any tap: sound off, no AudioContext created, label "Sound off" | PASS | as expected |
| A2. touch tap turns sound on and the AudioContext runs | PASS | as expected |
| A3. master bus settles at 0.78 after fade-in | PASS | as expected |
| A4. default volumes map to bus gains (music 50 -> 0.148, sfx 65 -> 0.356) | PASS | as expected |
| A5. scene 1 mood "fire" builds generators (noise, pad, crackle timer) | PASS | as expected |
| A6. sound settings panel opens | PASS | as expected |
| A7. music slider at 100 -> music bus 0.42, output text and aria-valuetext updated | PASS | as expected |
| A8. music slider at 0 -> music bus silent (<= 0.003 after 1.7 s fade, factor 0.0001 target) | PASS | as expected |
| A9. effects slider at 100 -> sfx bus 0.68 | PASS | as expected |
| A10. sliders at music 40 / sfx 60 -> 0.106 / 0.316 | PASS | as expected |
| A11. choice, shift, tick, chime and back effects fire without error | PASS | as expected |
| A12. mute button fades master to 0, stops all generators and suspends the context | PASS | as expected |
| A13. turning sound on again after mute resumes the same context | PASS | as expected |
| A14. scene change crossfades: buses dip toward silence, then rise to the new mood level | PASS | as expected |
| A15. after reload with saved "on": still off and no AudioContext until a gesture; slider values restored | PASS | as expected |
| A16. first tap starts the saved sound once (it does not toggle straight back off) and uses the saved volumes | PASS | as expected |
| A17. sound block: no console errors | PASS | as expected |
| B1. mock speech engine is detected; voices are ranked (Natural/online first) and listed | PASS | as expected |
| B2. narration switch starts speech: status speaking, controls shown, first beat highlighted first | PASS | as expected |
| B3. pronunciations: "Caesar's" is spoken "See-zerz", the raw name is not sent | PASS | as expected |
| B4. delivery: fire mood rate 1.04, pitch 0.92, ranked voice used | PASS | as expected |
| B5. ducking while speaking: music drops to 0.22x and effects to 0.55x | PASS | as expected |
| B6. pause: status paused, button reads Resume, highlight stays on the paused line, music ducking releases | PASS | as expected |
| B7. resume: speaking again, ducking back on, button reads Pause, same line still highlighted | PASS | as expected |
| B8. natural end: status ended, button "Listen again", highlight cleared, all 4 lines spoken | PASS | as expected |
| B9. ducking releases after the last line (music back to full level) | PASS | as expected |
| B10. speed control stores 1.3x | PASS | as expected |
| B11. new scene with narration on starts reading the new beats; "Hypatia" is spoken "Hy-pay-shuh" | PASS | as expected |
| B12. speed multiplies the scene mood rate (1.3 x 0.92 crowd = 1.196) | PASS | as expected |
| B13. browser ignores pause(): narrator cancels and restarts the same line on resume | PASS | as expected |
| B14. 642 AD: "Amr ibn al-As" line is read "Am-ruh ib-nul Aas ..." (phonetic line text) | PASS | as expected |
| B15. 1486: "Air-hart Rat-dolt" and "You-klid" are what the voice receives | PASS | as expected |
| B16. switching narration off: status idle, controls hidden, highlight cleared, ducking released | PASS | as expected |
| B17. ending: "Mouseion" is spoken "Moo-say-on" and "Hypatia's" becomes "Hy-pay-shuh'z" | PASS | as expected |
| B18. narration block: no console errors | PASS | as expected |
| C1. zero voices: note says no installed speech voices, list shows "No voices installed" | PASS | as expected |
| C2. zero voices: turning narration on ends quietly without a stuck highlight or error | PASS | as expected |

### 2c. Accessibility, keyboard, reduced motion, touch and layout checks (Phase 6)

| Test (what is expected) | Result | Actual / evidence |
| --- | --- | --- |
| 1. contrast: every checked text element meets WCAG AA (4.5:1 normal, 3:1 large) on /, chapter, credits, account at 1440 and 390 | PASS | as expected |
| 2a. first Tab reaches the skip link; Enter jumps to the main content | PASS | as expected |
| 2b. header order by Tab: skip, brand, Chapters, Method, Sources & credits, Enter Chapter I | PASS | as expected |
| 2c. Enter on "Enter Chapter I" opens the chapter | PASS | as expected |
| 3a. Tab reaches a map region; focus ring is the 2px oxblood outline | PASS | as expected |
| 3b. Enter on a region shows its note and aria-pressed=true; Escape clears both | PASS | as expected |
| 3c. Tab reaches the first decision button with a visible 2px focus ring | PASS | as expected |
| 3d. Tab from the sound button reaches the sound settings button (visible focus ring) | PASS | as expected |
| 3e. keyboard: Enter opens sound settings, Tab reaches the Music slider, arrow keys change it, Escape closes the panel | PASS | as expected |
| 3f. Enter on the sound button starts audio (keyboard counts as a user gesture) | PASS | as expected |
| 3g. keyboard block: no console errors | PASS | as expected |
| 4a. reduced motion: map transitions and route animation are off, camera reaches the new scene focus at once | PASS | as expected |
| 4b. normal motion: transitions are active and lit routes animate | PASS | as expected |
| 5a. tap zoom-in twice on a phone raises zoom to about 3.1x | PASS | as expected |
| 5b. one-finger drag pans the map by the touch distance (in map units) | PASS | as expected |
| 5c. two-finger pinch widens the zoom (finger distance doubled -> zoom up, never beyond 5x) | PASS | as expected |
| 5d. a real touch tap on the Egypt zone selects it and prints its note | PASS | as expected |
| 5e. the page scrolls vertically while the map sits under the finger (touch-action: none only on the map) | PASS | as expected |
| 5f. mobile menu: tap opens (links 40px+ tall), tap outside closes, tap on a link navigates | PASS | as expected |
| 5g. touch block: no console errors | PASS | as expected |
| 6a. no horizontal overflow on any page at 320, 360, 390, 414, 768, 820, 1024 and 1440 px | PASS | as expected |
| 7a. desktop mouse: reset to k 1, wheel up zooms in, double click zooms further, wheel down at rest leaves the page scroll alone | PASS | as expected |
| 7b. mouse block: no console errors | PASS | as expected |
| 8a. timeline tree on a phone: after every decision the newest node (and the ending node) sits fully inside the visible window | PASS | as expected |
| 8b. timeline block: no console errors | PASS | as expected |

## 3. Issues found and fixed in Phase 6

Every item below was found during this phase, fixed in the working tree and re-tested. Q15–Q18 and R1–R10 were fixed before the final suite runs; Q19–Q20 were found by the new audio checks.

| ID | What was wrong | How it was found | Fix | Re-tested by |
| --- | --- | --- | --- | --- |
| Q15 | 1486 map focus clipped Antioch, Damascus and Jerusalem at the right edge | Screenshot review, carried from the Phase 5 notes | Scene focus moved to lat 37.6, lon 25.4, k 1.3; Rome and Venice labels anchor from the left, Antioch and Damascus from the right, Athens nudged down; realm labels for Venice, Roman Syria, Eastern Roman Empire (415 and 642) and Rashidun Caliphate moved onto land | Browser suite clip checks at 1440, 820, 768, 390 and 360 for all five views |
| Q16 | Footer text on the dark band below WCAG AA (3.6–4.0:1 for small text) | New contrast audit | Column headings, note, fine print and "Back to top" raised to alpha .64–.82 on the dark background | a11y 1 |
| Q17 | 320 px wide chapter overflowed by 40 px: map controls pushed past the panel | Layout sweep at eight widths | Under 720 px the map header may wrap and the controls sit right-aligned on a second row | a11y 6a |
| Q18 | Timeline tree on a phone scrolled to the far end of the SVG and showed an empty box after each decision | Screenshot review of the mobile full page | Scroll now stops 90 px past the newest node (or the ending node once it exists) | a11y 8a |
| Q19 | **Mood music never changed and narration ducking never engaged in a real browser.** `sound.js` loaded after `scenario.js`, so `scenario.js` held `null` instead of the sound module | First run of the new audio checks (scene 1 reported mood "home", ducking false) | `includes/footer.php` loads `sound.js` before the page scripts | audio A5, A14, B5, B7 |
| Q20 | Sound off cut the master bus instantly (click risk); an iOS "interrupted" AudioContext was not resumed on enable | Code review | `disable()` fades the master for 0.3 s then stops generators and suspends; `enable()` and `resumeIfNeeded()` resume whenever the state is not "running" | audio A12, A13, A16 |
| Q21 | Muted caption colour tokens were below AA on paper backgrounds | Contrast maths | `--muted` set to #6b5f4f (5.20:1 on paper, 4.70:1 on paper-2, 5.77:1 on paper-3); `--ochre` text to #85571a; decorative SVG opacities raised in `map.css`; tree tag fill set to #6b5f4f | a11y 1 |
| Q22 | "Mouseion" was not in the pronunciation list | Narration review | Added Mouseion -> Moo-say-on | audio B17 |
| Q23 | Music stayed ducked after narration pause, stop or natural end | Code review of `scenario.js` | Ducking moved into `syncNarr()`: `snd.setDuck(status === 'speaking')` | audio B6, B9, B16 |
| R1 | `api/timeline.php` could die with a PHP fatal error and print a stack trace and path on malformed input; DB errors were unhandled | Independent security audit | Rewritten: `whatif_session_start()`, `try/catch` around every DB call and the handler, `WhatifHttpError`, error details to the log only, GET/POST fall back to `persisted:false` | DB test timeline rows, no-database smoke test |
| R2 | PHP warnings with the server path appeared on array query and body parameters (`scenario[]=x`, `error[]=x`, `displayName[]=x`) | Security audit | `whatif_str()` helper used on every string input; `account.php` uses `$hasError`; a non-string scenario is `404 unknown_scenario` | DB test rows "array scenario param", "array error param", "array displayName" |
| R3 | `tools/` (test scripts) and `sql/` (schema) were publicly reachable on Apache | Security audit | New `.htaccess`: `RedirectMatch 404` for `/tools`, `/sql`, `.git`, `.github`; `Options -Indexes`; headers unset/set | Manual review; applies to Apache only (the Pages export has no `tools/` or `sql/`) |
| R4 | Login throttle was per session only; a bot could drop cookies and retry for ever | Security audit | Per-address file throttle in `includes/auth.php`: register 20 per hour, login 30 failures per 10 minutes, timeline 600 per 10 minutes; flock-protected files under the system temp dir; `WHATIF_THROTTLE_OFF=1` honoured only from the server environment | DB test 6th failed login and 429 rows |
| R5 | `api/runs.php` stored the ending the client claimed | Security audit | Ending computed on the server with the PHP port of the ending rule (`whatif_ending_for`); unknown id -> `400 invalid_ending`, wrong id for the path -> `400 ending_mismatch`; client knowledge and title are ignored | DB test "server ignores client knowledge...", "ending_mismatch" rows |
| R6 | `api/runs.php` answered 401 before checking the database, and did not tell "not configured" from "down" | Security audit | Session user is checked first; database state then answers `503 db_not_configured` or `503 db_unavailable`; anonymous stays `401 not_logged_in` | DB test, no-database smoke, manual outage run |
| R7 | `account.php` printed the value of `?error=` straight into the notices | Security audit | Allowlist map of known codes to plain sentences; anything else gets one generic "please try again." line | DB test "never reflects free text", "maps a known error code" |
| R8 | Login was measurably faster for an unknown e-mail than for a wrong password | Security audit | Dummy `password_verify()` against a fixed hash when the e-mail is unknown; same `401 invalid_credentials` both ways | DB test unknown / wrong-password rows |
| R9 | Session and header hardening were incomplete: no strict mode, no `use_only_cookies`, `X-Powered-By` exposed, no frame-ancestors, PHP display_errors could print warnings | Security audit | `use_strict_mode`, `use_only_cookies`, `use_trans_sid=0`, HTTPS detection also honours `X-Forwarded-Proto`, `display_errors=0` with `log_errors=1`, `header_remove('X-Powered-By')`, CSP `frame-ancestors 'self'` on pages | DB test header rows; no-database smoke |
| R10 | Database settings had no way to set a port or socket (needed for non-default MySQL setups) | Deployment review | `includes/config.php` and `includes/db.php` accept `WHATIF_DB_PORT` and `WHATIF_DB_SOCKET` | The whole DB test ran through port 3307 |

Audit items with **no finding**: SQL injection (all queries prepared, emulation off, identifiers fixed), XSS in PHP-rendered pages and JSON (escaping and JSON encoding correct), password storage and return values (bcrypt/argon2 hash only, never returned), CSRF on every state-changing auth and runs call (`hash_equals`, token kept across session regeneration), secrets in the repository (none; credentials come from the environment), schema (types, indexes, unique e-mail, cascade delete), open redirects (none).

Accepted limits, recorded not hidden:
- `api/timeline.php` has no CSRF token, because the chapter page posts without one and the contract is shared with the static export. It only writes the visitor's own session row and only values already checked against the scenario choices.
- Registration reveals `409 email_taken`, which is normal for a sign-up form.
- The per-address throttle is file based in the system temp folder. On a host where that folder is not writable the limits would not apply; ModSecurity or a firewall rule on `/api/auth.php` is still the right first line for a public site.
- There is no password reset by e-mail (no mail is sent by this project).

## 4. Audio: what the automated checks prove, and what they do not

Verified by `tools/qa/phase6-audio.mjs` (37 checks, evidence above):
- Gain mapping: music 50 -> bus gain 0.148, 100 -> 0.42, 0 -> silence (0.0001 target); effects 65 -> 0.356, 100 -> 0.68; master fade-in to 0.78.
- Volume sliders update the buses, the number readout and `aria-valuetext`, persist across reload, and the first tap after reload starts sound once (not toggling straight back off).
- Mute fades the master to zero, stops every generator and timer, and suspends the AudioContext; turning sound on again resumes the same context.
- Ending a scene dips the buses, the mood switches (fire -> crowd), generators are rebuilt for the new mood and the buses rise to the new level.
- Touch tap on the dock starts audio; no AudioContext exists before the first gesture.
- Narration state machine against the mock engine: on -> speaking with the first line highlighted and `aria-current`, pause -> paused with ducking released, resume -> same line highlighted and ducking on, natural end -> ended, highlight cleared, ducking released, four lines spoken; switch off -> idle, controls hidden, highlight and ducking cleared; zero-voice device -> voice list says "No voices installed", the note explains, narration ends quietly.
- Ducking while speaking: music to 0.22x, effects to 0.55x, restored on pause and on end.
- Speed control multiplies the scene's mood rate (1.3 x 0.92 = 1.196) and is applied to the utterance.
- Pronunciation respellings actually reach the voice: See-zerz, Hy-pay-shuh, Air-hart Rat-dolt, You-klid, Moo-say-on, Am-ruh (line text).
- Pause fallback: when the engine ignores `pause()`, the narrator cancels and restarts the line on resume.
- No console errors in any audio block.

Not verified (needs a person): whether the voice sounds pleasant, whether a pronunciation is right on a particular OS voice, whether the mix balance is comfortable on real speakers, phone loudness, iOS ringer-switch behaviour, and the actual audible result on iOS Safari and Android Chrome. The listening checklist is in `docs/audio-listening-checklist.md`.

## 5. Devices: emulated viewports and touch

Tested in headless Chromium (Phase 5 suite and Phase 6 a11y suite): 320, 360, 390, 414, 768, 820, 1024 and 1440 px wide. Home, chapter, credits and account: no horizontal overflow at any of them. Touch context (390x844, isMobile, hasTouch, DPR 2):
- Tap zoom-in twice -> about 3.1x; one-finger drag pans by the touch distance; two-finger pinch zooms and stays under 5x; a real touch tap on the Egypt zone selects it and prints its note; the page still scrolls vertically.
- Mobile menu: tap opens, links 40 px or taller, tap outside closes, tap on a link navigates; Escape closes and returns focus to the button.
- Narration and sound controls stack and remain tappable (the audio suite runs in a touch context using `.tap()`).
- Timeline tree keeps the newest node in view (a11y 8a).
- Desktop mouse: wheel up zooms, double click zooms, wheel down at rest scrolls the page, buttons work.
- Screenshots taken at 360, 390, 768 and 1440 (`home-360.png`, `home-tablet-768.png`, `chapter-tablet-768.png`, `chapter-scene4-mobile.png` and others).

Not done: any real phone or tablet, iPhone Safari, Android Chrome on hardware, real pinch gestures with a finger, landscape rotation on a device, real iOS audio session rules. `docs/real-device-checklist.md` lists what to try and what to report.

## 6. Map: 1486 fix and camera checks

- 1486 focus: Antioch, Damascus, Jerusalem, Venice, Rome, Athens, Constantinople and Alexandria are all inside the map frame with no partial clipping at 1440, 820, 768, 390 and 360 px (suite checks in the desktop walkthrough and section C2).
- Camera positions for the other scenes: 48 BC and 415 AD lat 31.4, lon 29.92, k 1.8; 642 AD lat 31.7, lon 29.8, k 1.85; endings at overview (k 1).
- Realm labels moved onto land for each year so the 1486 label set does not cover cities.
- The clipping helper checks every city, realm and place label box against the SVG frame after each camera move.

## 7. Accessibility and visual polish

- Contrast: an in-page audit walks every visible text element on /, chapter (desktop and phone), credits and account, computes the real composited colour against its effective background and compares with WCAG AA (4.5:1 normal, 3:1 large). Text over photographs is left out of the automatic audit and was judged by eye on the screenshots. Result: 0 failures (a11y 1).
- Keyboard: the skip link is the first Tab stop and jumps to `#main`; header order is skip, brand, Chapters, Method, Sources & credits, Enter Chapter I, each with the 2 px oxblood outline; Enter on Enter Chapter I opens the chapter; Tab reaches map zones (Enter reads the note, Escape clears), decision buttons, the sound button, the sound settings button and the Music slider (arrow keys change the value, aria-valuetext follows, Escape closes the panel). Focus rings were checked as computed outline values, not by eye.
- Reduced motion: map transitions, route animation and camera glide are off and the camera reaches the new scene focus at once; normal motion keeps them (a11y 4a, 4b).
- Spacing and consistency: the only spacing changes are the footer colour values (contrast), the 320 px map header wrap and the timeline scroll target. No new effects, glass, glow or gradients were added.

## 8. Deployment

### GitHub Pages (live site)
Push to `main`. `.github/workflows/pages-export.yml` rebuilds `_site/` and publishes `gh-pages`. `_site/` is not committed. `tools/`, `sql/`, `.github/` are not part of the export. After the Phase 6 push, `https://ahmadmuz.github.io/what-if/` was loaded in headless Chromium and checked (load, chapter, 1486 view, sound dock, console).

### cPanel (PHP + MySQL)
Full steps are in `docs/backend.md` sections 4 and 6. Short form:
1. Upload the project (including the new `.htaccess`) to `public_html/` or a subfolder; PHP 8.0+ (8.2+ recommended); folders 755, files 644.
2. Option A (no database): nothing else. The site works; `account.php` explains it is not configured; no folder needs to be writable.
3. Option B (database): create a database and user in cPanel, import `sql/schema.sql` in phpMyAdmin, then either set environment variables `WHATIF_DB_HOST`, `WHATIF_DB_NAME`, `WHATIF_DB_USER`, `WHATIF_DB_PASS` (plus `WHATIF_DB_PORT` or `WHATIF_DB_SOCKET` only if your host does not use the default), or fill the defaults in `includes/config.php` outside version control.
4. Confirm `https://your-domain/api/auth.php?action=csrf` shows `"db":true`.

### Host checklist (what only you can run on cPanel)
| Check | Expected |
| --- | --- |
| `/account.php` with DB configured | Sign-in and create-account forms, no setup notice |
| Register with a test e-mail | Signed in, name shown, one row in `users`, password column holds a `$2y$` or `$argon2id$` hash |
| Sign out, sign in | Works; browser cookie `whatif_session` is HttpOnly, Secure, SameSite=Lax |
| Finish the chapter, open `account.php`, "Save the thread in this browser" | Row appears in `user_runs` and in the list on the page |
| Finish the chapter, reload in the same browser | Timeline restored from the server (the same cookie sees the same choices) |
| Register the same e-mail again | "That e-mail is already registered" |
| Wrong password 6 times | "Too many attempts" after the limit |
| Request `/tools/test-backend.php` in the browser | 404 (from `.htaccess`) |
| Request `/sql/schema.sql` in the browser | 404 |
| Stop the database (or wrong password in config) | Pages still load; `account.php` says the database could not be reached; API returns 503 `db_unavailable`; PHP error log shows the reason, the page does not |
| `https://your-domain/` over HTTPS | Padlock valid; no mixed content in the console |
| Cleanup after testing | `DELETE FROM users WHERE email = 'your test e-mail';` (cascades to `user_runs`); optional periodic cleanup: `DELETE FROM timeline_runs WHERE updated_at < UTC_TIMESTAMP() - INTERVAL 90 DAY;` |

## 9. Screenshots

Updated on 26 December 2026 from the final tree with headless Chromium (1440x1000 desktop unless noted).

The screenshots are in the working copy (the `docs/screenshots/` folder is gitignored, so no image is committed to the repository):

- `docs/screenshots-web/contact-sheet.webp` (about 96 KB): an eight-panel sheet with home desktop, the 1486 scene and fixed map, scene 1 with the sound panel open, the ending, the account page, home on a phone, the phone full page and scene 1 desktop. Good for a quick look.
- `docs/screenshots/webp/`: eight individual WebP files of the same pages (home-desktop, home-mobile, chapter-scene1, chapter-scene4-venice, chapter-scene4-mobile-full, chapter-sound-panel, ending-city-of-mind, account-desktop).
- `docs/screenshots/`: 39 full-resolution PNGs (about 15 MB), including `chapter-map-focus.png`, `chapter-map-zoomed.png`, `chapter-scene4-mobile.png`, `chapter-scene4-mobile-full.png`, `chapter-tablet-768.png`, `home-360.png`, `home-tablet-768.png`, `account-nodb-desktop.png`, `audio-narration-playing.png` and the `static/` folder with shots of the built export.

Everything in `chapter-scene4-venice`, `chapter-scene4-mobile-full` and `chapter-map-focus` is from the fixed 1486 and 415 camera. The contact sheet was built from the PNGs with ffmpeg (lossy WebP, 62 quality).

## 10. Remaining limitations

- No human listened to any sound or voice; the audio evidence is graph values, state and mock-engine behaviour only.
- No real iPhone, Android phone or tablet was used. Everything about touch and small screens is emulation.
- No cPanel host was available, so the Apache modules (`.htaccess`), real HTTPS cookie delivery and host session settings are untested on the target host.
- The database was tested on MariaDB 10.11.7 in a user-space install, not on the cPanel MySQL server itself.
- Chapters II and III remain "in preparation"; no new scenarios were added, as instructed.
- `api/timeline.php` has no CSRF token (accepted limit, see section 3).
- Text over photographs is not part of the automatic contrast audit.
- Narration voices and audible pronunciation depend on each device's installed voices.
