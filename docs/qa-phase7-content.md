# WHAT IF? — Phase 7 Stage 5 QA record (depth content)

Date: 26 December 2026. Scope: Stage 5, **Eras I, II, III and IV** (approved depth plan). Eras I, II, III and IV are written, tested and live. Eras V and VI are outlines and not playable yet. See `docs/phase7-plan.md` section 9 for the Stage 5 numbers, the data contract for leads, and the outline plan.

## 1. What was built

### Step 1: Era I (The Ancient World, 48 BC to 400 AD)

- **Engine (`assets/js/timeline.js`)**: leads in the thread (`leads:{}`), `applyEffects` opens and resolves leads, conditions `{lead}` and `{leadResolved}`, choice `when` gating in `choose()` and `choicesFor()`, `openLeads()` / `resolvedLeads()` / `hasAuthored()` / `firstAuthored()` / `nextStep()`, scene effects applied by `skip()` and `acknowledge()`. `nextEra()` keeps its old meaning (next later live era); `nextStep()` also returns Era I itself after a Chapter I ending.
- **Server (`includes/timeline.php`)**: `whatif_thread_clean()` cleans and checks the optional `leads` object (ids, question and outcome lengths, status, opened/resolved scene and era names, 60 leads at most). The fact-count sanity cap was raised from 64 to 192 to leave room for three eras (now 256 for four eras). Saves without `leads` stay valid.
- **Content (`data/timeline/alexandria/era-1.php`)**: 18 authored scenes after Chapter I: 6 turning points, 11 discoveries, 1 era end card, 45 authored choices, 9 leads opened (7 answered, 2 carried), 43 new facts and 3 rules.
- **UI**: authored-era rendering, era choices with pictures, the discovery “Leave it for now” button, the turning point marker and note, the era ledger, the era end card (open leads, “Next, you will see” line and its open lead, close button, reload returns to the card).

### Step 2: Era II (The Transforming Mediterranean, 400 to 1000 AD)

- **Content (`data/timeline/alexandria/era-2.php`)**: 18 authored scenes. 6 turning points (Chalcedon 451, fever returns 542, Persian harbour 619, paper caravan 794, House of Wisdom 832, Cairo 969), 11 discoveries, 1 era end card. 48 choices, 43 new facts, 3 rules.
- **Opening on the carried leads**: `e2-students` answers `teachers-students` and `e2-crate` answers `eastern-crate`. A crate kept or copied opens the third option in `e2-grammar`; students left in the East open the third option in `e2-medicine`.
- **Branches and leads**: `e2-chair` / `e2-desert` / `e2-bench` (exactly one, chosen by the answer to the council). 7 new leads opened, 5 answered by choices, 2 carried to Era III (`cairo-vault`, `lost-book`).

### Step 3: Era III (The Medieval World, 1000 to 1450 AD)

- **Content (`data/timeline/alexandria/era-3.php`)**: 18 authored scenes. 6 turning points (House of Knowledge 1021, merchants from the West 1099, sultan’s madrasa 1171, flooded fields 1219, plague at the harbour 1347, fleet at the mole 1365), 11 discoveries, 1 era end card. 51 authored choices, each with a label, hint, registered picture, outcome and effects. 51 new facts and 3 new rules (two `era-enter` rules read Era II; one `era-end` rule reads Era III).
- **Opening on the carried leads**: `e3-vault` (first scene, condition `lead: cairo-vault`) answers the room with no door; `e3-engines` (second scene, condition `lead: lost-book`) answers the book of engines. Their answers set facts read later: `e3.vault_catalogued` or `e3.vault_shared` opens a third option in `e3-knowledge`; `e3.engines_bought` or `e3.engines_copied` opens a third option in `e3-light` (a sighting tube) and in `e3-flood` (a windlass for the sluice gates).
- **Branch scenes**: `e3-madrasa`, `e3-hospital`, `e3-hall` (exactly one, chosen by the answer to the sultan’s endowment). `e3-star` appears only when the light test was shown in public or a sighting tube was built. A run sees 15 or 16 of the 18 authored scenes.
- **Leads**: the 2 carried from Era II are answered in the first two scenes. 8 leads open in Era III: `optics-test`, `latin-charter`, `madrasa-list`, `damietta-key`, `plague-ledger`, `sack-list` (all 6 answered by choices with different outcomes, some with a default when a discovery is left unread) and `press-letter`, `sea-road` (opened at `e3-sack` and carried out of Era III).
- **Gated options**: `e3-knowledge.vault` (vault answer), `e3-light.tube` and `e3-flood.engine` (book of engines), `e3-plague.cairo` (a hospital tradition: `e3.hospital_kept`, `e3.ward_open` or `e3.ward_teaching`).

### Step 4: Era IV (The Age of Global Transformation, 1450 to 1850 AD)

- **Content (`data/timeline/alexandria/era-4.php`, new)**: 18 authored scenes. 6 turning points (the Cape route 1498, the sultan in Cairo 1517, the merchants of the North 1610, the press in the capital 1727, the commission of scholars 1798, the press at Bulaq 1822), 11 discoveries, 1 era end card. 51 authored choices, each with a label, hint, registered picture, outcome and effects. 53 new `e4.*` facts, 210 declared facts in all. 3 new rules: two `era-enter` rules read Era III (`e4-enter-engines`, `e4-enter-hospital`), one `era-end` rule reads Era IV (`e4-end-print`).
- **Fact cap**: the PHP fact cap in `includes/timeline.php` (`whatif_thread_clean()`) was raised from 192 to 256 so four eras fit. The 64 KB thread cap is unchanged; the widest end-of-era thread serialises at 20060 bytes.
- **Opening on the carried leads**: `e4-press` (first scene, condition `lead: press-letter`) answers the printer’s letter; `e4-sea` (second scene, condition `lead: sea-road`) answers the pilot’s request. Their answers change what Era IV does next: texts sent or the engine book printed opens the reprint option in `e4-printed` (the share of sales does not); the star tables given or a teacher sailed with the pilot opens the southern astronomer in `e4-cape` (keeping the sea map instead does not); keeping the sea map opens the chart trade in `e4-north`.
- **Big events (turning points)**: each opens a lead and sets facts or a world institution that later scenes read. The two `era-enter` rules read Era III (engines or the light tube; a hospital tradition); the `era-end` rule reads Era IV (a printing choice plus a Bulaq choice).
- **Branch scenes**: `e4-scholars`, `e4-cellar`, `e4-gazette` (exactly one, chosen by the answer to the French commission: join, hide or print). `e4-atlas` appears only when a printing choice was made (`e4.print_venice`, `e4.print_arabic` or `e4.print_reprint`, not `e4.press_share`). A run sees 15 or 16 of the 18 authored scenes.
- **Leads**: the 2 carried from Era III are answered in the first two scenes. 5 new leads open at turning points (`cape-charts`, `tax-register`, `northern-consul`, `press-type`, `rosetta-copy`), each answered by choices with different outcomes; `rosetta-copy` is opened at `e4-institute` and answered in whichever of the three commission scenes the player reaches. 2 leads open at `e4-bulaq` and are carried out of Era IV: `steam-road` (the steam engine on the quay and the road to Suez) and `school-charter` (who writes the list that decides who may enter the new schools).
- **Gated options**: `e4-printed.reprint` (texts or drawings sent), `e4-cape.south` (pilot given the tables or sailed with), `e4-north.charts` (chart copied or taught, or the sea map kept), `e4-type.own` (a printing choice), `e4-bulaq.printers` (the school press or the kept news sheet).
- **Era IV end card**: lists both open leads, ends with “Next, you will see: what the steam engine on the quay will do to the old sea road, and who writes the list that decides who may enter the new schools.” tied to `steam-road`. After closing it names **Eras V and VI as outlines for a later stage** (with both titles, The Modern World and The Distant Future), says they are **not playable yet**, and offers no Continue button. The thread note reads “Eras V to VI are outlines for a later stage. This thread is complete and saved.” The card survives reload. The five Chapter I endings are unchanged; no saga endings were invented.
- **UI (`assets/js/scenario.js`)**: no change was needed. The outline helpers added for Era III (`outlineEras()`, `outlineRange()`, `outlineSoon()`) already name the eras that are still outlines, so with Era IV live the end card names Eras V and VI. Closing the Era III card now moves straight into Era IV; the Continue label names Era IV.
- **Docs**: `docs/phase7-plan.md` (status, section 2, section 3, section 7 tests table, section 8, section 9.2 wording, section 9.3 outline plan now for Eras V and VI with the changes against the old Era IV outline row, section 9.4 Era IV numbers). `data/timeline/eras.php`: era-4 live, blurb updated, 51 `e4.*` facts added.

## 2. Numbers (from `tools/qa/phase7-content.mjs`)

| Measure | Era I | Era II | Era III | Era IV |
| --- | --- | --- | --- | --- |
| Playable scenes | 22 (4 chapter + 18 authored) | 18 authored | 18 authored | 18 authored |
| Turning points | 10 (4 chapter + 6 authored) | 6 | 6 | 6 |
| Discoveries | 11 | 11 | 11 | 11 |
| Era end card | 1 | 1 | 1 | 1 |
| Choices | 53 (8 chapter + 45 authored) | 48 | 51 | 51 |
| Leads opened in the era | 9 | 7 new (plus 2 answered from Era I) | 8 (6 answered in Era III, 2 carried out; plus 2 answered from Era II) | 7 (5 new answered in Era IV, 2 carried out; plus 2 answered from Era III) |
| Leads answered in the era | 7 | 5 new, plus the 2 carried from Era I | 6 new, plus the 2 carried from Era II | 5 new, plus the 2 carried from Era III |
| Leads carried forward | 2: `teachers-students`, `eastern-crate` | 2: `cairo-vault`, `lost-book` | 2: `press-letter`, `sea-road` | 2: `steam-road`, `school-charter` |
| Branch-only scenes | 3 | 3 | 3 (+1 conditional discovery) | 3 (+1 conditional discovery) |
| Gated options | 4 | 2 | 4 | 5 |
| New pictures | 0 | 0 | 0 | 0 |

Runs: 16 chapter endings are searched through all four live eras. One run sees 61 to 65 of the 72 authored scenes (Era I 16 or 17, Era II 16, Era III 15 or 16, Era IV 15 or 16). Eras V and VI have no scenes.

Play time: Era I about 50 to 70 minutes; Era II about 40 to 55 minutes; Era III about 40 to 55 minutes; Era IV about 45 to 60 minutes. Eras I to IV together about 175 to 240 minutes (about three to four hours) for one run, and more with replays.

## 3. Test results (26 December 2026)

Environment: PHP 8.4.23, Node 24.22.1, MariaDB 10.11.7 on port 3307, PHP server 8099 with the test database, PHP server 8095 without a database, `_site` static export on 8098.

| Suite | Result |
| --- | --- |
| `php -l` every changed PHP file, `node --check` every changed JS/MJS file | clean |
| `tools/qa/phase7-content.mjs` | 2918 / 2918 |
| `tools/qa/phase7-data.php` | 498 / 498 |
| `tools/qa/phase7-timeline.mjs` | 60 / 60 |
| `tools/test-threads.php` no database | 4 / 4 |
| `tools/test-threads.php` with MariaDB | 24 / 24 |
| `tools/qa/phase7-browser.mjs` PHP | 88 / 88 |
| `tools/qa/phase7-browser.mjs` static | 92 / 92 |
| `tools/qa/phase7-browser.mjs` static, live GitHub Pages | 92 / 92 |
| `tools/test-backend.php` (no DB, port 8095) | 38 / 38 |
| `tools/test-backend-db.php` | 97 / 97 |
| `tools/qa/phase6-1-csrf.mjs` PHP + MariaDB | 37 / 37 |
| `tools/qa/phase6-1-csrf.mjs` static | 7 / 7 |
| `tools/qa/phase5-browser.mjs` PHP | 49 / 49 |
| `tools/qa/phase5-browser.mjs` static | 48 / 48 |
| `tools/qa/phase6-a11y.mjs` | 27 / 27 |
| `tools/qa/phase6-audio.mjs` | 37 / 37 |

Total: **4024 checks, 0 failed.** Previous records: 992 after Stages 1 to 4, 2608 after Era I, 2481 after Era II, 3245 after Era III.

New coverage in the content suite for Era IV: Era IV counts and targets; data validity for all 18 scenes and 51 choices; all 18 scenes reachable; the Era IV end-card checks (a lead open on the thread, “Next, you will see”); the Era III to Era IV carry (both carried leads kept open across the boundary; `e4-press` opens when `press-letter` is open, `e4-sea` when only `sea-road` is open, `e4-printed` when both are answered); the three commission scenes exclude each other; `e4-atlas` appears only after a printing choice; each answer to a carried lead changes later options (`e4-printed`, `e4-cape`); earlier chart work and the sea map change `e4-north`; a printing choice changes `e4-type`; the school press or the kept news sheet opens the third route at Bulaq; per-era lead accounting; an era ended in Era IV offers no Continue; Eras V and VI stay outlines with no scenes and no rules; the last live era ends the thread cleanly; every end-of-era thread fits well under the 64 KB save cap (widest 20060 bytes); declared facts fit the 256 fact cap (210). New coverage in the engine and browser suites: Era IV scenes present (18 or more), no Era V scenes, `nextEra` after era-4 is null; a full four-era run in the browser ending on the Eras V and VI outline note.

## 4. Changes to existing tests, and why

No test was removed or weakened. The checks that described “Era IV has no content yet” were changed to the approved behaviour and made stricter:

- `tools/qa/phase7-timeline.mjs`: status checks now read “Eras I to IV live, Eras V and VI outlines”; real-content checks now assert “Era IV has scenes now (18 or more)”, “Era V has no scenes yet”, “the last live era is era-4 and nextEra after it is null”.
- `tools/qa/phase7-data.php`: status check now reads “Eras I to IV live, V and VI outlined” and requires era-4 to have no outline text; new check that declared facts fit the 256 fact cap.
- `tools/qa/phase7-content.mjs`: deepest-run thresholds raised from 46/48 to 60/64 for four eras (measured 61 to 65 of 72); the end-of-thread checks now expect era-4 and Eras V and VI outlines. New Era IV block added as listed in section 3.
- `tools/qa/phase7-browser.mjs`: era ruler check now expects Eras I to IV Live and Eras V and VI outlined. Closing the Era III card now moves into Era IV, so the old “Eras IV to VI are outlines” checks at that point were replaced by a full Era IV flow: opening on `e4-press`, both carried leads open, answering them opens `e4-sea` and then `e4-printed`, a full run to “The Ledger of Steam and Print”, end card with two open leads and its next line tied to `steam-road`, close to the “Eras V and VI are outlines, not playable yet” note with no Continue, reload back to the Era IV card.
- `tools/qa/phase6-audio.mjs` (timing repairs made in the Era III turn, no assertion weakened): the narration mock freezes and resumes a line, the test waits for the next line before pausing, and three expectations were corrected to the real chapter data. Passed again this turn (37 / 37).

## 5. Bugs found and fixed during the build

- `testWhen()` did not evaluate a bare condition object such as `{fact:'x'}` (only `{all}`, `{any}`, `{not}`); choice `when` gates were ignored. Fixed.
- `continueEra()` passed only facts and vars to `firstAuthored()`, so a first scene conditioned on a carried lead was skipped. It now passes the whole thread.
- A discovery that was left unread left its lead open for ever. Now `skip()` and `acknowledge()` apply the scene `effects`, and each lead-answering discovery carries a default resolution; a choice’s own resolution is applied first and wins.
- Era end cards showed no open leads before closing when the leads opened on the card scene itself. Carried leads now open in a playable scene before the card (Era III: `e3-sack`; Era IV: `e4-bulaq`), so the card lists them before and after closing.
- The content search ran out of memory with two eras; it is memoised on the scene plus the facts and leads that some later scene or option reads, with a suffix scan over the pack order, and runs in about a second for four eras.
- The fact-count sanity cap in `whatif_thread_clean()` was raised from 64 to 192 for three eras, and from 192 to 256 this turn for four eras (210 declared facts). The 64 KB thread cap is unchanged.
- The end card had no wording for eras that are outlines rather than “in preparation”; the old branch fell through to “This is the end of the playable thread.” New helpers name the outlined eras for a later stage, list their titles and say they are not playable yet, on the card and in the thread note. They now read Eras V and VI with no change needed.
- The narration mock in `phase6-audio.mjs` let a paused line end on its own timer, which made B7/B8/B11/B13 depend on whether the pause click landed in a line or in the gap between lines. Fixed as described in section 4; production narration code was not changed.
- No Era IV bug was found by the tests this turn. One image id in the draft scene `e4-scholars` was not registered and was changed to `diagram-copies-treaty` before the first test run.

## 6. Limits and what was not tested

- The browser run uses a reduced-motion desktop context for the four-era flow. The ledgers and end cards were not looked at by a human eye on a real phone yet; the CSS uses the existing tokens and a one-column ledger under 640 px.
- No new pictures were added for Eras II, III and IV; every scene and choice reuses a registered picture or labelled diagram from the Chapter I register. New pictures for later eras must follow `docs/content-policy.md` and be entered in the register.
- The historical notes use short, plain summaries with Wikipedia sources (links returned a 200 response when written; `History of printing in the Ottoman Empire` returned 404 and was not used). A separate research pass over every Era II, III and IV scene has not been done since the writing.
- Difficult events are shown through objects, records and consequences only, in line with the content policy: registers, deeds, cellar doors, shutters, printed sheets, a stone and its rubbings.
- Eras V and VI exist only as outlines: no scenes, no endings, no Continuation. The three saga endings were not invented; the owner will decide them.

## 7. Still open

1. The owner sets the three saga endings and the content brief for Eras V and VI (outline plan in `docs/phase7-plan.md` section 9.3).
2. A human look at Eras II, III and IV on the live site (desktop and phone): ledgers, end cards, the Era IV outline note for Eras V and VI.
3. A history research pass over the Era II, III and IV notes and sources.
4. Apply `sql/migrations/phase7-threads.sql` on cPanel if not done yet (no schema change in this step; `leads` is stored inside the thread JSON).
