# WHAT IF? — Phase 7 Stage 5 QA record (depth content)

Date: 26 December 2026. Scope: Stage 5, **Eras I and II** (approved depth plan). Era I and Era II are written, tested and live. Era III is not started. See `docs/phase7-plan.md` section 9 for the Stage 5 numbers and the data contract for leads.

## 1. What was built

### Step 1: Era I (The Ancient World, 48 BC to 400 AD)

- **Engine (`assets/js/timeline.js`)**: leads in the thread (`leads:{}`), `applyEffects` opens and resolves leads, conditions `{lead}` and `{leadResolved}`, choice `when` gating in `choose()` and `choicesFor()`, `openLeads()` / `resolvedLeads()` / `leadOpen()` / `leadResolved()`, `hasAuthored()` / `firstAuthored()` / `nextStep()`, scene effects applied by `skip()` and `acknowledge()`. `nextEra()` keeps its old meaning (next later live era); `nextStep()` also returns Era I itself after a Chapter I ending.
- **Server (`includes/timeline.php`)**: `whatif_thread_clean()` cleans and checks the optional `leads` object (ids, question and outcome lengths, status, opened/resolved scene and era names, 60 leads at most). The fact-count sanity cap rose from 64 to 192 to leave room for three eras. Saves without `leads` stay valid.
- **Content (`data/timeline/alexandria/era-1.php`)**: 18 authored scenes after Chapter I: 6 turning points, 11 discoveries, 1 era end card, 45 authored choices, 9 leads opened (7 answered, 2 carried), 43 new facts and 3 rules.
- **UI**: authored-era rendering in the existing story elements (`renderEraStory`), era choices with pictures, the discovery "Leave it for now" button, the turning point marker and note, the era ledger (decisions, open leads, answered leads) and the era end card (open leads, "Next, you will see" line and its open lead, close button, reload returns to the card). The Continue button reads "Continue into Era I: The Ancient World" after a Chapter I ending.

### Step 2: Era II (The Transforming Mediterranean, 400 to 1000 AD)

- **Content (`data/timeline/alexandria/era-2.php`, new)**: 18 authored scenes. 6 turning points, 11 discoveries, 1 era end card. 48 authored choices, each with a label, hint, registered picture, outcome and effects. 43 new facts and 3 new rules (two `era-enter` rules read Era I choices; one `era-end` rule reads Era II choices).
- **Opening on the carried leads**: `e2-students` (first scene, condition `lead: teachers-students`) and `e2-crate` (second scene, condition `lead: eastern-crate`) answer the two leads carried out of Era I. Their answers set facts read later: `e2.crate_kept` or `e2.crate_copied` opens the third option in `e2-grammar`; `e2.students_east` opens the third option in `e2-medicine`.
- **Big events (turning points)**: the Council of Chalcedon (451), the fever returns (Plague of Justinian, 542), the harbour under a new flag (Persian rule, 619), the paper caravan (794), the House of Wisdom (832), the city the desert built (Cairo and al-Azhar, 969). Each opens a lead and sets facts or a world institution that later scenes read.
- **Branch scenes**: `e2-chair`, `e2-desert`, `e2-bench`. Exactly one is seen, chosen by the answer to the council. A run sees at most 16 of the 18 authored scenes.
- **Leads**: the 2 carried from Era I are answered in the first two scenes. 7 new leads open in Era II (`unsettled-see`, `the-beacons`, `persian-ledger`, `paper-maker`, `translators`, `cairo-vault`, `lost-book`); 5 are answered by choices with different outcomes (`unsettled-see` in the three branch scenes, `the-beacons` and `persian-ledger` together in `e2-harbour-clerks`, `paper-maker` in `e2-paper-makers`, `translators` in `e2-translators`); 2 are carried into Era III (`cairo-vault`, `lost-book`). Each lead-answering discovery has a default resolution in its scene effects, so leaving it unread never loses the answer.
- **Era II end card**: lists both open leads at the time it is shown, ends with "Next, you will see" tied to `cairo-vault`, and after closing shows "Era III is in preparation. These open leads wait for it." The thread stays on the card after reload.
- **UI**: the Continue label now always names the era ("Continue into Era II: The Transforming Mediterranean"). Closing the Era I end card moves straight into Era II (the engine enters the next live era when one has scenes); after the Era II card the thread ends and the Era III in-preparation note shows. No new CSS was needed: Era II uses the same ledger and end-card styles.
- **Docs**: `docs/phase7-plan.md` (status, data contract, leads section 4.6, engine list, tests table, section 9 and 9.1 with the real numbers and play-time estimates). `tools/build-static.sh` doc list includes this file and `qa-phase7-content.md`.

## 2. Numbers (from `tools/qa/phase7-content.mjs`)

| Measure | Era I | Era II |
| --- | --- | --- |
| Playable scenes | 22 (4 chapter opening + 18 authored) | 18 authored |
| Turning points | 10 (4 chapter + 6 authored) | 6 |
| Discoveries | 11 | 11 |
| Era end card | 1 | 1 |
| Choices | 53 (8 chapter + 45 authored) | 48 |
| Leads opened | 9 | 7 new (plus 2 answered from Era I) |
| Leads answered in the era | 7 | 5 new, plus the 2 carried from Era I |
| Leads carried forward | 2: `teachers-students`, `eastern-crate` | 2: `cairo-vault`, `lost-book` |
| Branch-only scenes | 3 (`e1-market`, `e1-heir`, `e1-harbour-works`) | 3 (`e2-chair`, `e2-desert`, `e2-bench`) |
| New pictures | 0 | 0 |

Runs: 16 chapter endings are searched through both live eras. One run sees 31 to 33 of the 36 authored scenes, 16 or 17 of Era I and 16 of Era II.

Play time: Era I about 50 to 70 minutes; Era II about 40 to 55 minutes. Eras I and II together about 90 to 125 minutes for one run, and more with replays.

## 3. Test results (26 December 2026)

Environment: PHP 8.4.23, Node 24.22.1, MariaDB 10.11.7 on port 3307, PHP server 8099 with the test database, PHP server 8095 without a database, `_site` static export on 8098.

| Suite | Result |
| --- | --- |
| `php -l` every changed PHP file, `node --check` every changed JS/MJS file | clean |
| `tools/qa/phase7-content.mjs` | 1422 / 1422 |
| `tools/qa/phase7-data.php` | 490 / 490 |
| `tools/qa/phase7-timeline.mjs` | 57 / 57 |
| `tools/test-threads.php` no database | 4 / 4 |
| `tools/test-threads.php` with MariaDB | 24 / 24 |
| `tools/qa/phase7-browser.mjs` PHP | 70 / 70 |
| `tools/qa/phase7-browser.mjs` static | 74 / 74 |
| `tools/qa/phase7-browser.mjs` static, live GitHub Pages | 74 / 74 |
| `tools/test-backend.php` (no DB, port 8095) | 38 / 38 |
| `tools/test-backend-db.php` | 97 / 97 |
| `tools/qa/phase6-1-csrf.mjs` PHP + MariaDB | 37 / 37 |
| `tools/qa/phase6-1-csrf.mjs` static | 7 / 7 |
| `tools/qa/phase5-browser.mjs` PHP | 49 / 49 |
| `tools/qa/phase5-browser.mjs` static | 48 / 48 |
| `tools/qa/phase6-a11y.mjs` | 27 / 27 |
| `tools/qa/phase6-audio.mjs` | 37 / 37 |

Total: **2481 checks, 0 failed.** Previous records: 992 after Stages 1 to 4, 2608 after Era I. The count went down from 2608 because the content search now projects states onto the facts and leads that later scenes actually read (needed for speed with two eras) and checks more per state instead of per duplicate path; the content suite covers more ground at 1422 checks.

New coverage in the content suite for Era II: Era II counts and targets; data validity for all 18 scenes and 48 choices; all 18 scenes reachable; both Era II end-card checks (a lead open on the thread, "Next, you will see"); the Era I to Era II carry (both carried leads kept open across the boundary; `e2-students` opens when `teachers-students` is open, `e2-crate` when only `eastern-crate` is open, `e2-grammar` when both are answered); the three council scenes exclude each other; kept crate changes the options in `e2-grammar`; students left East change the options in `e2-medicine`; per-era lead accounting (most leads opened in each era answered in it, at most two carried); Era II ends the thread cleanly while Era III is not live.

## 4. Changes to existing tests, and why

No test was removed or weakened. The checks that described "Era II has no content yet" were changed to the approved behaviour and made stricter:

- `tools/qa/phase7-timeline.mjs`: status checks now read "Eras I and II live, Era III planned"; the fixture pack keeps only the chapter opening and the fixture era scenes (so era-continuation rules are still tested without real content); the real-content checks now assert "Era II has scenes now (18 or more)", "Era III has no scenes yet" and "nextEra from a fresh Chapter I thread names era-2 and does not enter it".
- `tools/qa/phase7-data.php`: status check now reads "Eras I and II live, III planned, IV to VI outlined".
- `tools/qa/phase7-browser.mjs`: era ruler check now expects era II Live and era III In preparation. In the era flow, closing the Era I card now moves into Era II, so the old "Era II is in preparation" checks were replaced by a full Era II flow: opening on `teachers-students`, both carried leads open, answering them opens `e2-crate` and then `e2-grammar`, a full run to "The Ledger of the Middle Sea", end card with two open leads and its next line tied to `cairo-vault`, close to "Era III is in preparation", reload back to the card. The Era I card checks are unchanged and still pass.

## 5. Bugs found and fixed during the build

- `testWhen()` did not evaluate a bare condition object such as `{fact:'x'}` (only `{all}`, `{any}`, `{not}`); choice `when` gates were ignored. Fixed.
- `continueEra()` passed only facts and vars to `firstAuthored()`, so a first scene conditioned on a carried lead was skipped. It now passes the whole thread.
- A discovery that was left unread left its lead open for ever. Now `skip()` and `acknowledge()` apply the scene `effects`, and each lead-answering discovery carries a default resolution in its scene effects; a choice's own resolution is applied first and wins.
- The Era I end card showed no open leads before closing, because the two carried leads opened only on acknowledgement. They now open in the scene effects of `e1-letter`, so the card lists them before and after closing. The same was done for Era II: `cairo-vault` and `lost-book` both open at `e2-cairo`, so the Era II card lists both before it is closed.
- The content search ran out of memory with two eras (long path tree). It is now memoised on the scene plus the facts and leads that some later scene or option reads, with a suffix scan over the pack order: the whole search runs in under a second.
- The fact-count sanity cap in `whatif_thread_clean()` (64) would have refused saves once three eras declared their facts; raised to 192 (a thread still stores only the facts it sets, and the 64 KB thread cap is unchanged).

## 6. Limits and what was not tested

- The browser run uses a reduced-motion desktop context for the Era I and Era II flow. The ledger and end cards were not looked at by a human eye on a real phone yet; the CSS uses the existing tokens and a one-column ledger under 640 px.
- No new pictures were added for Era II; every scene and choice reuses a registered picture or labelled diagram from the Chapter I register. New pictures for Era III must follow `docs/content-policy.md` and be entered in the register.
- The historical notes use short, plain summaries with Wikipedia sources for Era II (links returned 200 when written) and the earlier sources for Era I. A separate research pass over every Era II scene (Chalcedon, the Plague of Justinian, Persian rule 619 to 629, paper in Baghdad, al-Ma'mun's House of Wisdom, al-Azhar) has not been done since the writing.
- Difficult events (the fever, the occupation) are shown through lamps, ledgers, doors and empty benches only, in line with the content policy.
- Era III does not exist yet: after Era II the Continue button stays hidden and the card says Era III is in preparation.

## 7. Still open

1. Era III content (`data/timeline/alexandria/era-3.php`), opening on `cairo-vault` and `lost-book`; written, tested and pushed on its own.
2. A human look at the Era II scenes, ledger and end cards on the live site (desktop and phone).
3. A history research pass over the Era II notes and sources.
4. Apply `sql/migrations/phase7-threads.sql` on cPanel if not done yet (no schema change in this step; `leads` is stored inside the thread JSON).
