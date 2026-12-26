# WHAT IF? — Phase 7 Stage 5 QA record (depth content)

Date: 26 December 2026. Scope: Stage 5, **Era I only** (approved depth plan). Era I is written, tested and live. Eras II and III are not started. See `docs/phase7-plan.md` section 9 for the Stage 5 numbers and the data contract for leads.

## 1. What was built in this step

- **Engine (`assets/js/timeline.js`)**: leads in the thread (`leads:{}`), `applyEffects` opens and resolves leads, conditions `{lead}` and `{leadResolved}`, choice `when` gating in `choose()` and new `choicesFor()`, `openLeads()` / `resolvedLeads()` / `leadOpen()` / `leadResolved()`, `hasAuthored()` / `firstAuthored()` / `nextStep()`, scene effects applied by `skip()` and `acknowledge()`. `nextEra()` keeps its old meaning (next later live era); `nextStep()` also returns Era I itself after a Chapter I ending, because Era I now holds authored scenes after the opening chapter.
- **Server (`includes/timeline.php`)**: `whatif_thread_clean()` cleans and checks the optional `leads` object (ids, question and outcome lengths, status, opened/resolved scene and era names, 60 leads at most). Saves without `leads` stay valid.
- **Content (`data/timeline/alexandria/era-1.php`, new)**: 18 authored scenes after Chapter I. 6 turning points, 11 discoveries, 1 era end card. 45 authored choices, each with a label, hint, registered picture, outcome and effects. 9 leads opened, 7 answered in the era, 2 carried (`teachers-students`, `eastern-crate`). 43 new facts and 3 rules (two `era-enter` rules read the Chapter I ending; one `era-end` rule reads Era I choices).
- **Branch design**: `e1-market` (rebuilt reading room or catalogue) and `e1-heir` (kept, moved or merged school, without a rebuilt reading room or catalogue) cannot both be seen; `e1-harbour-works` (harbour funded after the fire) excludes `e1-market`. Options are gated by earlier facts in `e1-rival-school` (`pay` needs Roman patronage or the palace move), `e1-caravan` (`diagrams` needs Hero's device built) and `e1-list` (`reveal` needs the hidden shelves), and by a resolved lead in `e1-letter` (`east` needs `sealed-room` resolved).
- **UI (`assets/js/scenario.js`, `assets/css/timeline.css`)**: authored-era rendering in the existing story elements (`renderEraStory`), era choices with pictures, the discovery "Leave it for now" button, the turning point marker and note for era scenes, the era ledger (decisions, open leads, answered leads), and the era end card (open leads, answered count, "Next, you will see" line and its open lead, close button; after closing it shows the Era II in-preparation note). Reload returns to the card. The Continue button now reads "Continue into Era I: The Ancient World" after a Chapter I ending. Chapter I's own rendering, keys and endings are unchanged.
- **Docs**: `docs/phase7-plan.md` updated (status, data contract, leads section 4.6, engine list, tests table, section 9 with the real numbers and the play-time estimate). `tools/build-static.sh` doc list now includes this file and `qa-phase7-content.md`.

## 2. Era I numbers (from `tools/qa/phase7-content.mjs`)

| Measure | Count |
| --- | --- |
| Playable scenes | 22 (4 chapter opening + 18 authored) |
| Turning points | 10 (4 chapter + 6 authored: `e1-aftermath`, `e1-prefect`, `e1-plague`, `e1-fire270`, `e1-edict`, `e1-serapeum`) |
| Discoveries | 11 |
| Era end card | 1 (`e1-ledger`) |
| Choices | 53 (8 chapter + 45 authored) |
| Leads | 9 opened, 7 answered in Era I, 2 carried to Era II (`teachers-students`, `eastern-crate`) |
| Runs searched | 16 chapter endings; one run sees 16 or 17 of the 18 authored scenes |
| New pictures | 0 (Era I reuses the 17 register entries verified for Chapter I) |

Play time: about 50 to 70 minutes for one full Era I run at a normal reading pace.

## 3. Test results (26 December 2026)

Environment: PHP 8.4.23, Node 24.22.1, MariaDB 10.11.7 on port 3307, PHP server 8099 with the test database, PHP server 8095 without a database, `_site` static export on 8098.

| Suite | Result |
| --- | --- |
| `php -l` every changed PHP file, `node --check` every changed JS/MJS file | clean |
| `tools/qa/phase7-content.mjs` (new) | 1571 / 1571 |
| `tools/qa/phase7-data.php` | 487 / 487 |
| `tools/qa/phase7-timeline.mjs` | 56 / 56 |
| `tools/test-threads.php` no database | 4 / 4 |
| `tools/test-threads.php` with MariaDB | 24 / 24 |
| `tools/qa/phase7-browser.mjs` PHP | 61 / 61 |
| `tools/qa/phase7-browser.mjs` static | 65 / 65 |
| `tools/test-backend.php` (no DB, port 8095) | 38 / 38 |
| `tools/test-backend-db.php` | 97 / 97 |
| `tools/qa/phase6-1-csrf.mjs` PHP + MariaDB | 37 / 37 |
| `tools/qa/phase6-1-csrf.mjs` static | 7 / 7 |
| `tools/qa/phase5-browser.mjs` PHP | 49 / 49 |
| `tools/qa/phase5-browser.mjs` static | 48 / 48 |
| `tools/qa/phase6-a11y.mjs` | 27 / 27 |
| `tools/qa/phase6-audio.mjs` | 37 / 37 |

Total: **2608 checks, 0 failed.** The previous record (Phase 7 Stages 1 to 4) was 992 checks. The new total adds the content suite (1571), 42 new browser checks (Era I flow) and 3 new data checks.

## 4. Changes to existing tests, and why

No test was removed or weakened. Three existing checks described the old state "no Era I authored content", so they were changed to the approved behaviour and made stricter:

- `tools/qa/phase7-browser.mjs`: "Continue button is hidden until Era II content exists" became "Continue button is shown after Chapter I because Era I has authored scenes" (now also checks the button names Era I and The Ancient World).
- `tools/qa/phase7-browser.mjs`: "thread note explains the next era is in preparation" became "thread note says the thread is saved in this browser"; the in-preparation check now runs at the end of Era I ("Era II is named as in preparation with its open leads waiting" and "thread note points to Era II in preparation").
- `tools/qa/phase7-timeline.mjs`: the in-memory fixture pack now removes authored era-1 scenes, so the fixture era-2 continuation checks still test the same rules; the real Era I content is covered by `tools/qa/phase7-content.mjs`.

## 5. Bugs found and fixed during the build

- `testWhen()` did not evaluate a bare condition object such as `{fact:'x'}` (only `{all}`, `{any}`, `{not}`); choice `when` gates were therefore ignored. Fixed; a bare condition is now sent to `testCondition()`.
- `continueEra()` passed only facts and vars to `firstAuthored()`, so a first scene conditioned on a carried lead was skipped. It now passes the whole thread.
- A discovery that was left unread left its lead open for ever. Now `skip()` applies the scene `effects`, and each lead-answering discovery carries a default resolution in its scene effects; a choice's own resolution is applied first and wins.
- The era end card showed no open leads before closing, because the two carried leads opened only on acknowledgement. They now open in the scene effects of `e1-letter`, so the card lists them before and after closing.
- The first test search ran out of memory (the path tree is large). The search is now memoised on the scene plus the facts and leads that some later scene or option actually reads.

## 6. Limits and what was not tested

- The browser run uses a reduced-motion desktop context for the Era I flow. The era ledger and end card were not looked at by a human eye on a real phone yet; the CSS uses the existing tokens and a one-column ledger under 640 px, checked only by the automated overflow tests for Chapter I.
- No new pictures were added for Era I; every authored scene and choice reuses a registered picture or labelled diagram from Chapter I. New pictures for Era II and III must follow `docs/content-policy.md` and be entered in the register.
- The historical notes are short and use existing sources from the Chapter I list. A separate research pass over every Era I scene (dates, names, the status of the Library at the Serapeum, the 365 tsunami, the 303 edict) has not been done since the writing.
- One scene (the `e1-tide` tsunami and `e1-plague` fever) is described through water, doors and lists only, in line with the content policy.
- Era II and Era III do not exist yet: the Continue button stays hidden after Era I and the card says Era II is in preparation.

## 7. Still open

1. Era II content (`data/timeline/alexandria/era-2.php`), then Era III — each written, tested and pushed on its own.
2. A human look at the Era I scenes, ledger and end card on the live site (desktop and phone).
3. A history research pass over the Era I notes and sources.
4. Apply `sql/migrations/phase7-threads.sql` on cPanel if not done yet (no schema change in this step; `leads` is stored inside the thread JSON).
