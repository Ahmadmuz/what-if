# WHAT IF? — Phase 7 QA record (The Living History Project)

Date: 26 December 2026. Scope of this record: Stages 1, 2 (Chapter I), 3, 4 and 6, as approved. Stage 5 (Era I extra scenes, Era II, Era III content) is **not** written: it waits for the site owner's answer on depth. See `docs/phase7-plan.md` for the architecture, the data contract and what is next.

## 1. What was built

- **Stage 1**: `docs/phase7-plan.md`, `docs/content-policy.md`, `data/image-register.php` + `docs/image-register.md`, `data/timeline/eras.php` (6 eras), `data/timeline/alexandria/legacy.php`, `includes/timeline.php`, tools `image-variants.php`, `build-image-docs.php`, and the data checks.
- **Stage 2**: every choice in Chapter I has its own picture (8 choices): four verified public-domain pictures (Claude Lorrain 1648, Raphael 1509–1511, Piscina Mirabilis 1768, Euclid/Ratdolt 1482) and four hand-written SVG diagrams labelled as diagrams. 480 px and 960 px copies for all 13 bitmap pictures (25 files, largest 480 copy 88 KB, largest 960 copy 284 KB; the old 706 KB hero now loads a 480 or 960 copy by `srcset`). Choice pictures use `srcset`, `sizes`, `alt`, `width`, `height` and `object-position`.
- **Stage 3**: scene kinds `turning`, `discovery`, `chapter-end`; the mandatory gate in the engine; the "Turning point" badge and note in the scene header and above choices. Chapter I's four decisions are turning points; Eras II and III are where optional discoveries will appear.
- **Stage 4**: `assets/js/timeline.js` (pure engine), saved threads in the browser (12 threads, 64 KB each), `api/threads.php`, table `threads` (`sql/migrations/phase7-threads.sql`, also in `sql/schema.sql`), era ruler, saved-thread list with select, delete, new thread, reload resume, old v1 save migration, "Continue into the next era" (hidden until a later live era has scenes), and the static export with `WHATIF_API = null` and `WHATIF_API_THREADS = null`.
- **Docs**: README, `docs/standards.md`, `docs/backend.md`, `docs/history-research.md` (section 10), `credits.php` and the static export docs list updated.

## 2. Test results (26 December 2026)

Environment: PHP 8.4.23, Node 24.22.1, MariaDB 10.11.7 on port 3307, PHP server 8099 with the test database, PHP server 8095 without a database, `_site` static export on 8098.

| Suite | Result |
| --- | --- |
| `php -l` every PHP file, `node --check` every JS file | clean |
| `tools/qa/phase7-data.php` (new) | 484 / 484 |
| `tools/qa/phase7-timeline.mjs` (new) | 56 / 56 |
| `tools/test-threads.php` no database (new) | 4 / 4 |
| `tools/test-threads.php` with MariaDB (new) | 24 / 24 |
| `tools/qa/phase7-browser.mjs` PHP (new) | 40 / 40 |
| `tools/qa/phase7-browser.mjs` static (new) | 44 / 44 |
| `tools/test-backend.php` | 38 / 38 |
| `tools/test-backend-db.php` | 97 / 97 |
| `tools/qa/phase6-1-csrf.mjs` PHP + MariaDB | 37 / 37 |
| `tools/qa/phase6-1-csrf.mjs` static | 7 / 7 |
| `tools/qa/phase5-browser.mjs` PHP | 49 / 49 |
| `tools/qa/phase5-browser.mjs` static | 48 / 48 |
| `tools/qa/phase6-a11y.mjs` | 27 / 27 |
| `tools/qa/phase6-audio.mjs` | 37 / 37 |

Old suites: 340 checks, 0 failed. New suites: 652 checks, 0 failed. Total 992 checks, 0 failed. No existing test was weakened or removed.

## 3. Bugs found and fixed during the build

- `api/threads.php`: `whatif_fail(409, 'too_many_threads')` was caught by the surrounding `catch (Throwable)` and turned into 503 `db_unavailable`. Fixed with `catch (WhatifHttpError) { throw $e; }`. The 12-thread cap test now passes.
- `timeline.js`: a scene `condition` with `not` was not evaluated; scene conditions now use the same condition evaluator as rules. `firstScene()` now picks the first scene of an era whose condition passes, so two branches read two different Era II variants with the fixture pack.
- `timeline.js`: Chapter I is a closed chapter; its last choice goes to the old ending, not straight into Era II. `continueEra()` opens the next era on request. Covered by the engine tests.
- `scenario.js`: the "12 threads full" note was overwritten by the next render; the note now persists until the next thread action.
- `index.php`: the new `srcset` for the Pharos plate pointed at the wrong variant file name; found by the existing browser suite (49/49 after the fix).

## 4. Limits and what was not tested

- The CSS was checked by script for overflow, image size and text size on phone and desktop. No human eye review of the new choice pictures and era ruler has been recorded yet.
- The `threads` table and endpoint were tested on MariaDB 10.11.7 here, not on cPanel MySQL. Run `sql/migrations/phase7-threads.sql` once on the hosting database before using saved threads with an account.
- Account sync in the browser (`WHATIF_SIGNED_IN` path: pull on load, save and delete on change) is covered by the endpoint tests and by code, but not by a browser run signed in with two accounts. To check by hand: sign in, make two decisions, reload, open the page in another browser, sign in, and confirm the same thread appears.
- The era ruler, thread list and "Continue into the next era" were tested with a fixture era in the engine tests only. In the real site the Continue button stays hidden until Era II has scenes (Stage 5).
- The Commons API rate-limited the image search after a few calls. The four new pictures were downloaded once and their licences confirmed from the earlier search output (`LicenseShortName` = Public domain, maker and date recorded in the register). Two of the four files were re-encoded to 1280 px wide to keep the repository small.
- 25 test checks in `test-threads.php` registered throwaway users on the test database; the per-address register throttle (20 per hour) was cleared in `/tmp` between runs.

## 5. Still open

1. Owner's answer on Stage 5 depth. Then write `data/timeline/alexandria/era-1.php`, `era-2.php`, `era-3.php`, the new facts and rules, 20 to 24 more pictures, and the historical notes.
2. Human look at the new choice cards and era ruler on a real phone, and at the static GitHub Pages copy.
3. Apply `sql/migrations/phase7-threads.sql` on cPanel.
4. The open items from Phase 6.2 (Impeccable detector identity-rule findings) are unchanged.
