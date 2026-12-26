# WHAT IF? — Phase 7 Stage 5 QA record (depth content)

Date: 26 December 2026. Scope: Stage 5, **Eras I, II and III** (approved depth plan). Eras I, II and III are written, tested and live. Eras IV to VI are outlines and not playable yet. See `docs/phase7-plan.md` section 9 for the Stage 5 numbers, the data contract for leads, and the outline plan.

## 1. What was built

### Step 1: Era I (The Ancient World, 48 BC to 400 AD)

- **Engine (`assets/js/timeline.js`)**: leads in the thread (`leads:{}`), `applyEffects` opens and resolves leads, conditions `{lead}` and `{leadResolved}`, choice `when` gating in `choose()` and `choicesFor()`, `openLeads()` / `resolvedLeads()` / `hasAuthored()` / `firstAuthored()` / `nextStep()`, scene effects applied by `skip()` and `acknowledge()`. `nextEra()` keeps its old meaning (next later live era); `nextStep()` also returns Era I itself after a Chapter I ending.
- **Server (`includes/timeline.php`)**: `whatif_thread_clean()` cleans and checks the optional `leads` object (ids, question and outcome lengths, status, opened/resolved scene and era names, 60 leads at most). The fact-count sanity cap was raised from 64 to 192 to leave room for three eras. Saves without `leads` stay valid.
- **Content (`data/timeline/alexandria/era-1.php`)**: 18 authored scenes after Chapter I: 6 turning points, 11 discoveries, 1 era end card, 45 authored choices, 9 leads opened (7 answered, 2 carried), 43 new facts and 3 rules.
- **UI**: authored-era rendering, era choices with pictures, the discovery “Leave it for now” button, the turning point marker and note, the era ledger, the era end card (open leads, “Next, you will see” line and its open lead, close button, reload returns to the card).

### Step 2: Era II (The Transforming Mediterranean, 400 to 1000 AD)

- **Content (`data/timeline/alexandria/era-2.php`)**: 18 authored scenes. 6 turning points (Chalcedon 451, fever returns 542, Persian harbour 619, paper caravan 794, House of Wisdom 832, Cairo 969), 11 discoveries, 1 era end card. 48 choices, 43 new facts, 3 rules.
- **Opening on the carried leads**: `e2-students` answers `teachers-students` and `e2-crate` answers `eastern-crate`. A crate kept or copied opens the third option in `e2-grammar`; students left in the East open the third option in `e2-medicine`.
- **Branches and leads**: `e2-chair` / `e2-desert` / `e2-bench` (exactly one, chosen by the answer to the council). 7 new leads opened, 5 answered by choices, 2 carried to Era III (`cairo-vault`, `lost-book`).

### Step 3: Era III (The Medieval World, 1000 to 1450 AD)

- **Content (`data/timeline/alexandria/era-3.php`, new)**: 18 authored scenes. 6 turning points (House of Knowledge 1021, merchants from the West 1099, sultan’s madrasa 1171, flooded fields 1219, plague at the harbour 1347, fleet at the mole 1365), 11 discoveries, 1 era end card. 51 authored choices, each with a label, hint, registered picture, outcome and effects. 51 new facts and 3 new rules (two `era-enter` rules read Era II; one `era-end` rule reads Era III).
- **Opening on the carried leads**: `e3-vault` (first scene, condition `lead: cairo-vault`) answers the room with no door; `e3-engines` (second scene, condition `lead: lost-book`) answers the book of engines. Their answers set facts read later: `e3.vault_catalogued` or `e3.vault_shared` opens a third option in `e3-knowledge`; `e3.engines_bought` or `e3.engines_copied` opens a third option in `e3-light` (a sighting tube) and in `e3-flood` (a windlass for the sluice gates).
- **Big events (turning points)**: each opens a lead and sets facts or a world institution that later scenes read. The two `era-enter` rules read Era II (a Cairo house; paper in the school); the `era-end` rule reads Era III (engines plus the light test).
- **Branch scenes**: `e3-madrasa`, `e3-hospital`, `e3-hall` (exactly one, chosen by the answer to the sultan’s endowment). `e3-star` appears only when the light test was shown in public or a sighting tube was built. A run sees 15 or 16 of the 18 authored scenes.
- **Leads**: the 2 carried from Era II are answered in the first two scenes. 8 leads open in Era III: `optics-test`, `latin-charter`, `madrasa-list`, `damietta-key`, `plague-ledger`, `sack-list` (all 6 answered by choices with different outcomes, some with a default when a discovery is left unread) and `press-letter`, `sea-road` (opened at `e3-sack` and carried out of Era III). Both carried leads are open when the end card is shown, so the card lists them before it is closed.
- **Gated options**: `e3-knowledge.vault` (vault answer), `e3-light.tube` and `e3-flood.engine` (book of engines), `e3-plague.cairo` (a hospital tradition: `e3.hospital_kept`, `e3.ward_open` or `e3.ward_teaching`).
- **Era III end card**: lists both open leads, ends with “Next, you will see: what the letter about printed letters wants with the school’s books, and where the ships on the open sea are going.” tied to `press-letter`. After closing it names **Eras IV to VI as outlines for a later stage** (with all three titles), says they are **not playable yet**, and offers no Continue button. The thread note reads “Eras IV to VI are outlines for a later stage. This thread is complete and saved.” The card survives reload. The five Chapter I endings are unchanged; no saga endings were invented.
- **UI (`assets/js/scenario.js`)**: the Continue label names the era; closing an era card moves straight into the next live era (Era I into Era II, Era II into Era III); after the last live era the end card and thread note use the outline wording above (new helpers `outlineEras()`, `outlineRange()`, `outlineSoon()`). No new CSS was needed.
- **Docs**: `docs/phase7-plan.md` (status, data contract, engine, tests table, section 9.2 Era III numbers, section 9.3 outline plan for Eras IV to VI). `data/timeline/eras.php`: era-3 live, blurbs updated, Eras IV to VI outline notes updated to “Not playable yet…”.

## 2. Numbers (from `tools/qa/phase7-content.mjs`)

| Measure | Era I | Era II | Era III |
| --- | --- | --- | --- |
| Playable scenes | 22 (4 chapter + 18 authored) | 18 authored | 18 authored |
| Turning points | 10 (4 chapter + 6 authored) | 6 | 6 |
| Discoveries | 11 | 11 | 11 |
| Era end card | 1 | 1 | 1 |
| Choices | 53 (8 chapter + 45 authored) | 48 | 51 |
| Leads opened in the era | 9 | 7 new (plus 2 answered from Era I) | 8 (6 answered in Era III, 2 carried out; plus 2 answered from Era II) |
| Leads answered in the era | 7 | 5 new, plus the 2 carried from Era I | 6 new, plus the 2 carried from Era II |
| Leads carried forward | 2: `teachers-students`, `eastern-crate` | 2: `cairo-vault`, `lost-book` | 2: `press-letter`, `sea-road` |
| Branch-only scenes | 3 | 3 | 3 (+1 conditional discovery) |
| Gated options | 4 | 2 | 4 |
| New pictures | 0 | 0 | 0 |

Runs: 16 chapter endings are searched through all three live eras. One run sees 46 to 49 of the 54 authored scenes (Era I 16 or 17, Era II 16, Era III 15 or 16). Eras IV to VI have no scenes.

Play time: Era I about 50 to 70 minutes; Era II about 40 to 55 minutes; Era III about 40 to 55 minutes. Eras I to III together about 130 to 180 minutes (a little over two to three hours) for one run, and more with replays.

## 3. Test results (26 December 2026)

Environment: PHP 8.4.23, Node 24.22.1, MariaDB 10.11.7 on port 3307, PHP server 8099 with the test database, PHP server 8095 without a database, `_site` static export on 8098.

| Suite | Result |
| --- | --- |
| `php -l` every changed PHP file, `node --check` every changed JS/MJS file | clean |
| `tools/qa/phase7-content.mjs` | 2162 / 2162 |
| `tools/qa/phase7-data.php` | 494 / 494 |
| `tools/qa/phase7-timeline.mjs` | 59 / 59 |
| `tools/test-threads.php` no database | 4 / 4 |
| `tools/test-threads.php` with MariaDB | 24 / 24 |
| `tools/qa/phase7-browser.mjs` PHP | 79 / 79 |
| `tools/qa/phase7-browser.mjs` static | 83 / 83 |
| `tools/qa/phase7-browser.mjs` static, live GitHub Pages | 83 / 83 |
| `tools/test-backend.php` (no DB, port 8095) | 38 / 38 |
| `tools/test-backend-db.php` | 97 / 97 |
| `tools/qa/phase6-1-csrf.mjs` PHP + MariaDB | 37 / 37 |
| `tools/qa/phase6-1-csrf.mjs` static | 7 / 7 |
| `tools/qa/phase5-browser.mjs` PHP | 49 / 49 |
| `tools/qa/phase5-browser.mjs` static | 48 / 48 |
| `tools/qa/phase6-a11y.mjs` | 27 / 27 |
| `tools/qa/phase6-audio.mjs` | 37 / 37 (three runs in a row) |

Total: **3245 checks, 0 failed.** Previous records: 992 after Stages 1 to 4, 2608 after Era I, 2481 after Era II.

New coverage in the content suite for Era III: Era III counts and targets; data validity for all 18 scenes and 51 choices; all 18 scenes reachable; the Era III end-card checks (a lead open on the thread, “Next, you will see”); the Era II to Era III carry (both carried leads kept open across the boundary; `e3-vault` opens when `cairo-vault` is open, `e3-engines` when only `lost-book` is open, `e3-knowledge` when both are answered); the three sultan scenes exclude each other; `e3-star` appears only after the light test is shown or measured; the vault answer changes the options in `e3-knowledge`; the book of engines changes the options in `e3-light` and `e3-flood`; a hospital tradition changes the options in `e3-plague`; per-era lead accounting; an era ended in Era III offers no Continue; Eras IV to VI stay outlines with no scenes and no rules; the last live era ends the thread cleanly. New coverage in the engine and browser suites: Era III scenes present, no Era IV scenes, `nextEra` after era-3 is null; a full three-era run in the browser ending on the outline note.

## 4. Changes to existing tests, and why

No test was removed or weakened. The checks that described “Era III has no content yet” were changed to the approved behaviour and made stricter:

- `tools/qa/phase7-timeline.mjs`: status checks now read “Eras I, II and III live, Eras IV to VI outlines”; real-content checks now assert “Era III has scenes now (18 or more)”, “Era IV has no scenes yet”, “the last live era is era-3 and nextEra after it is null”.
- `tools/qa/phase7-data.php`: status check now reads “Eras I, II and III live, IV to VI outlined” and requires era-3 to have no outline text.
- `tools/qa/phase7-browser.mjs`: era ruler check now expects Eras I, II and III Live and Eras IV to VI outlined. Closing the Era II card now moves into Era III, so the old “Era III is in preparation” checks were replaced by a full Era III flow: opening on `cairo-vault`, both carried leads open, answering them opens `e3-engines` and then `e3-knowledge`, a full run to “The Ledger of Two Shores”, end card with two open leads and its next line tied to `press-letter`, close to the “Eras IV to VI are outlines, not playable yet” note with no Continue, reload back to the card.
- `tools/qa/phase6-audio.mjs` (timing repairs in the narration mock, no assertion weakened): the mock `pause()` now freezes the current line and `resume()` finishes the remaining time, like a real browser, instead of letting the line end during a pause. The test now waits for the next line to begin before pausing, so the pause cannot land in the silent gap between lines. Two expectations were corrected to the real chapter data: scene 1 (`alex-48`) has three beats, not four, so B8 checks three lines spoken once each (previously it passed only when a line was spoken twice) and B11 reads the new scene’s lines from index 3. B13 now compares the restarted line with the line that was highlighted when paused instead of a fixed index. The suite passed three runs in a row.

## 5. Bugs found and fixed during the build

- `testWhen()` did not evaluate a bare condition object such as `{fact:'x'}` (only `{all}`, `{any}`, `{not}`); choice `when` gates were ignored. Fixed.
- `continueEra()` passed only facts and vars to `firstAuthored()`, so a first scene conditioned on a carried lead was skipped. It now passes the whole thread.
- A discovery that was left unread left its lead open for ever. Now `skip()` and `acknowledge()` apply the scene `effects`, and each lead-answering discovery carries a default resolution; a choice’s own resolution is applied first and wins.
- Era end cards showed no open leads before closing when the leads opened on the card scene itself. Carried leads now open in a playable scene before the card (Era II: `e2-cairo`; Era III: `e3-sack`), so the card lists them before and after closing.
- The content search ran out of memory with two eras; it is memoised on the scene plus the facts and leads that some later scene or option reads, with a suffix scan over the pack order, and runs in about a second for three eras.
- The fact-count sanity cap in `whatif_thread_clean()` was raised from 64 to 192 so three eras fit (a thread still stores only the facts it sets; the 64 KB thread cap is unchanged).
- The end card had no wording for eras that are outlines rather than “in preparation”; the old branch fell through to “This is the end of the playable thread.” New helpers name Eras IV to VI as outlines for a later stage, list their titles and say they are not playable yet, on the card and in the thread note.
- The narration mock in `phase6-audio.mjs` let a paused line end on its own timer, which made B7/B8/B11/B13 depend on whether the pause click landed in a line or in the gap between lines. Fixed as described in section 4; production narration code was not changed.

## 6. Limits and what was not tested

- The browser run uses a reduced-motion desktop context for the three-era flow. The ledgers and end cards were not looked at by a human eye on a real phone yet; the CSS uses the existing tokens and a one-column ledger under 640 px.
- No new pictures were added for Eras II and III; every scene and choice reuses a registered picture or labelled diagram from the Chapter I register. New pictures for later eras must follow `docs/content-policy.md` and be entered in the register.
- The historical notes use short, plain summaries with Wikipedia sources (links returned a 200 response when written; “Sack of Alexandria (1365)” returned 404 and was not used). A separate research pass over every Era II and Era III scene has not been done since the writing.
- Difficult events (the fever, the plague, the sack of 1365) are shown through lamps, registers, shutters, bells and doors only, in line with the content policy.
- Eras IV to VI exist only as outlines: no scenes, no endings, no Continuation. The three saga endings were not invented; the owner will decide them.
- The `phase6-audio.mjs` repairs are test-only; `assets/js/narration.js` and `assets/js/sound.js` were not changed.

## 7. Still open

1. The owner sets the three saga endings and the content brief for Eras IV to VI (outline plan in `docs/phase7-plan.md` section 9.3).
2. A human look at Eras II and III on the live site (desktop and phone): ledgers, end cards, the Era III outline note.
3. A history research pass over the Era II and Era III notes and sources.
4. Apply `sql/migrations/phase7-threads.sql` on cPanel if not done yet (no schema change in this step; `leads` is stored inside the thread JSON).
