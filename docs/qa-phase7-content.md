# WHAT IF? — Phase 7 Stage 5 QA record (depth content)

Date: 26 December 2026. Scope: Stage 5, **Eras I, II, III, IV, V and VI** (approved depth plan). Eras I to VI are written, tested and live. Era VI is the last playable era; the three saga endings are next and are not built yet. See `docs/phase7-plan.md` section 9 for the Stage 5 numbers and the data contract for leads.

## 1. What was built

### Step 1: Era I (The Ancient World, 48 BC to 400 AD)

- **Engine (`assets/js/timeline.js`)**: leads in the thread (`leads:{}`), `applyEffects` opens and resolves leads, conditions `{lead}` and `{leadResolved}`, choice `when` gating in `choose()` and `choicesFor()`, `openLeads()` / `resolvedLeads()` / `hasAuthored()` / `firstAuthored()` / `nextStep()`, scene effects applied by `skip()` and `acknowledge()`. `nextEra()` keeps its old meaning (next later live era); `nextStep()` also returns Era I itself after a Chapter I ending.
- **Server (`includes/timeline.php`)**: `whatif_thread_clean()` cleans and checks the optional `leads` object (ids, question and outcome lengths, status, opened/resolved scene and era names, 60 leads at most). The fact-count sanity cap was raised from 64 to 192 to leave room for three eras (now 320 for six eras). Saves without `leads` stay valid.
- **Content (`data/timeline/alexandria/era-1.php`)**: 18 authored scenes after Chapter I: 6 turning points, 11 discoveries, 1 era end card, 45 authored choices, 9 leads opened (7 answered, 2 carried), 43 new facts and 3 rules.
- **UI**: authored-era rendering, era choices with pictures, the discovery “Leave it for now” button, the turning point marker and note, the era ledger, the era end card (open leads, “Next, you will see” line and its open lead, close button, reload returns to the card).

### Step 2: Era II (The Transforming Mediterranean, 400 to 1000 AD)

- **Content (`data/timeline/alexandria/era-2.php`)**: 18 authored scenes. 6 turning points (Chalcedon 451, fever returns 542, Persian harbour 619, paper caravan 794, House of Wisdom 832, Cairo 969), 11 discoveries, 1 era end card. 48 choices, 43 new facts, 3 rules.
- **Opening on the carried leads**: `e2-students` answers `teachers-students` and `e2-crate` answers `eastern-crate`. A crate kept or copied opens the third option in `e2-grammar`; students left in the East open the third option in `e2-medicine`.
- **Branches and leads**: `e2-chair` / `e2-desert` / `e2-bench` (exactly one, chosen by the answer to the council). 7 new leads opened, 5 answered by choices, 2 carried to Era III (`cairo-vault`, `lost-book`).

### Step 3: Era III (The Medieval World, 1000 to 1450 AD)

- **Content (`data/timeline/alexandria/era-3.php`)**: 18 authored scenes. 6 turning points (House of Knowledge 1021, merchants from the West 1099, sultan’s madrasa 1171, flooded fields 1219, plague at the harbour 1347, fleet at the mole 1365), 11 discoveries, 1 era end card. 51 authored choices, 51 new facts, 3 new rules (two `era-enter` rules read Era II; one `era-end` rule reads Era III).
- **Opening on the carried leads**: `e3-vault` answers `cairo-vault`; `e3-engines` answers `lost-book`. Their answers set facts read later in `e3-knowledge`, `e3-light` and `e3-flood`.
- **Branch scenes**: `e3-madrasa`, `e3-hospital`, `e3-hall` (exactly one). `e3-star` appears only after the light test is shown or measured. A run sees 15 or 16 of the 18 authored scenes.
- **Leads**: 8 leads open in Era III: 6 answered by choices and `press-letter`, `sea-road` (opened at `e3-sack`, carried out of Era III).
- **Gated options**: `e3-knowledge.vault`, `e3-light.tube`, `e3-flood.engine`, `e3-plague.cairo`.

### Step 4: Era IV (The Age of Global Transformation, 1450 to 1850 AD)

- **Content (`data/timeline/alexandria/era-4.php`)**: 18 authored scenes. 6 turning points (Cape route 1498, sultan in Cairo 1517, merchants of the North 1610, press in the capital 1727, commission of scholars 1798, press at Bulaq 1822), 11 discoveries, 1 era end card. 51 authored choices, 53 new `e4.*` facts, 3 rules.
- **Opening on the carried leads**: `e4-press` answers `press-letter`; `e4-sea` answers `sea-road`. Their answers change later options (`e4-printed`, `e4-cape`, `e4-north`).
- **Branch scenes**: `e4-scholars`, `e4-cellar`, `e4-gazette` (exactly one). `e4-atlas` appears only after a printing choice. A run sees 15 or 16 of the 18 authored scenes.
- **Leads**: 5 new leads opened at turning points, each answered by choices; `steam-road` and `school-charter` opened at `e4-bulaq` and carried out of Era IV.
- **Gated options**: `e4-printed.reprint`, `e4-cape.south`, `e4-north.charts`, `e4-type.own`, `e4-bulaq.printers`.

### Step 5: Era V (The Modern World, 1850 to today, an invented future)

- **Content (`data/timeline/alexandria/era-5.php`)**: 19 authored scenes. 6 turning points (the canal at the isthmus 1869, the city of lamps 1886, the year of the blockade 1917, the right to learn 1949, the thinking machine 1978, the open network 2004), 12 discoveries, 1 era end card. 54 authored choices, 54 new `e5.*` facts, 3 new rules (two `era-enter` rules read Era IV; one `era-end` rule reads Era V).
- **Opening on the carried leads**: `e5-road` answers `steam-road`; `e5-list` answers `school-charter`. Their answers change later options (`e5-canal`, `e5-charter`, `e5-lamp`, `e5-war`, `e5-machine`, `e5-net`).
- **Branch scenes**: `e5-catalogue`, `e5-lectures`, `e5-market` (exactly one, chosen by the answer to the open network). `e5-polytechnic` appears only after a school, exam or wire choice. A run sees 16 or 17 of the 19 authored scenes.
- **Leads**: 6 new leads opened at turning points and answered by choices; `machine-keeper` and `open-ledger` opened at `e5-net` and carried out of Era V.
- **Gated options**: `e5-canal.locks`, `e5-lamp.school`, `e5-war.hostel`, `e5-charter.free`, `e5-charter.work`, `e5-machine.lab`, `e5-net.lab`.
- **Pictures**: 6 new labelled SVG diagrams for the invented modern world: `diagram-canal-lock`, `diagram-telegraph`, `diagram-lamp`, `diagram-list`, `diagram-machine`, `diagram-network`.

### Step 6: Era VI (The Distant Future, 2026 to 4026, an invented far future)

- **Content (`data/timeline/alexandria/era-6.php`, new)**: 19 authored scenes. 6 turning points (the light that never burns out 2088, the machine that writes back 2180, the long dry years 2320, the first settlement off the planet 2600, the long memory 2900, the last reading 4024), 12 discoveries, 1 era end card. 54 authored choices, each with a label, hint, registered picture, outcome and effects. 54 new `e6.*` facts, 316 declared facts in all. 3 new rules: two `era-enter` rules read Era V (`e6-enter-open`, `e6-enter-machine`), one `era-end` rule reads Era VI (`e6-end-school`).
- **Owner’s rule for the late eras**: Era VI is an invented far future about institutions, knowledge and technology, and names no real country. Every scene note starts “Fiction:” and says the scene is fiction set in an invented far future with no real named countries and that there is no documented history behind it; the sources are general reading on the technologies named. A content check scans all Era V and Era VI scene text for real country names and fails if one appears; the data check scans the Era VI blurb and the `e6-` rules.
- **Opening on the carried leads**: `e6-keeper` (first scene, condition `lead: machine-keeper`) answers the keeper of the machine; `e6-open` (second scene, condition `lead: open-ledger`) answers the open ledger. Each choice resolves its lead with its own outcome, and each answer changes what Era VI does next: a keeper trained, sworn or open opens the school of readers in `e6-mind` and the lottery in `e6-stars`; a witness bench, a sealed stamp or a public copy opens the school-run plant in `e6-light` and the lottery in `e6-stars`.
- **Big events (turning points)**: each opens a lead and sets facts that later scenes read. The two `era-enter` rules read Era V (records opened/shared or an open catalogue; a research lab, network lab or free lectures); the `era-end` rule reads Era VI (an open answer to the machine plus the charter, the archive or a vote written on the open ledger).
- **Branch scenes**: `e6-readers`, `e6-trustees`, `e6-openhall` (exactly one, chosen by the answer in `e6-memory`: the keeper’s oath, the public trust, or every record opened). A run sees 17 of the 19 authored scenes.
- **Leads**: the 2 carried from Era V are answered in the first two scenes. 5 new leads open at turning points (`power-share`, `mind-limit`, `water-share`, `star-law`, `memory-trust`), each answered by choices with different outcomes; `memory-trust` is answered in whichever of the three archive scenes the player reaches. 3 leads open at `e6-threshold` and stay open at the end on purpose: `last-choice`, `human-thread`, `machine-limit`. They are the questions the three saga endings will answer.
- **Gated options**: `e6-light.school` (a witness bench, sealed stamp, public copy or open keeper answer), `e6-mind.readers` (a keeper trained, sworn or open), `e6-drought.desalt` (the cure open or kept in the school lab), `e6-stars.lottery` (a keeper open, a witness bench or a public copy), `e6-memory.trust` (a keeper, a machine reader, a reader’s bench or a witness bench), `e6-threshold.school` (a book of edits choice).
- **Era VI end card (the last card of the run)**: lists the three open leads, ends with “Next, you will see: will humanity keep the thread, change it, or end it, and what the living will still decide for themselves.” tied to `human-thread`, and carries the only `card.final` line in the pack: “The story now stands at its last choice. Three endings come next: a good outcome, a middle outcome, and a bad outcome where humanity ends. They are not built yet.” Closing it ends the thread with a record and no chapter ending; no Continue button is offered; the thread note reads “This thread is complete and saved. The story now stands at its last choice.” The card survives reload. The five Chapter I endings are unchanged, and no saga ending was invented or described beyond the owner’s words.
- **Pictures**: 6 new labelled SVG diagrams for the invented far future, all original project work made for this turn: `diagram-keeper`, `diagram-open-ledger`, `diagram-light`, `diagram-water`, `diagram-stars`, `diagram-memory`. Each has its SVG file in `assets/img/diagrams/` with `<title>` and `<desc>`, and a full register entry in `data/image-register.php` (maker, date 2026, licence, source, verified date, rating G, crop, note). `docs/image-register.md` was regenerated by `tools/build-image-docs.php` (16 diagrams, 29 images in all). No AI images and no photographs as pictures of a future scene.
- **UI (`assets/js/scenario.js`)**: `eraEndCardHtml` now shows `card.final` in place of the outline or preparation note when present; with no outline and no planned later era the thread note adds “The story now stands at its last choice.” Closing the Era V card moves straight into Era VI on its first scene; the Continue label names Era VI.
- **Fact cap and save cap**: no cap was raised. 54 new `e6.*` facts bring the declared total to 316, under the existing 320 fact cap. The 64 KB thread cap is unchanged; the widest end-of-era thread with six eras serialises at 28692 bytes (about 28 KB).
- **Docs**: `docs/phase7-plan.md` (status, sections 2, 3, 7, 8; section 9.2 wording; section 9.3 now records how Era VI was built from the outline and every change against it; new section 9.6 with the Era VI numbers; section 9.5 end-card row updated). `data/timeline/eras.php`: era-6 live, outline removed, blurb updated, 54 `e6.*` facts added. `credits.php`: now says sixteen choice pictures and names the six Era VI diagrams.

## 2. Numbers (from `tools/qa/phase7-content.mjs`)

| Measure | Era I | Era II | Era III | Era IV | Era V | Era VI |
| --- | --- | --- | --- | --- | --- | --- |
| Playable scenes | 22 (4 chapter + 18 authored) | 18 authored | 18 authored | 18 authored | 19 authored | 19 authored |
| Turning points | 10 (4 chapter + 6 authored) | 6 | 6 | 6 | 6 | 6 |
| Discoveries | 11 | 11 | 11 | 11 | 12 | 12 |
| Era end card | 1 | 1 | 1 | 1 | 1 | 1 |
| Choices | 53 (8 chapter + 45 authored) | 48 | 51 | 51 | 54 | 54 |
| Leads opened in the era | 9 | 7 new (plus 2 answered from Era I) | 8 (6 answered in Era III, 2 carried out; plus 2 answered from Era II) | 7 (5 new answered in Era IV, 2 carried out; plus 2 answered from Era III) | 8 (6 new answered in Era V, 2 carried out; plus 2 answered from Era IV) | 8 (5 new answered in Era VI, 3 left open for the saga endings; plus 2 answered from Era V) |
| Leads answered in the era | 7 | 5 new, plus the 2 carried from Era I | 6 new, plus the 2 carried from Era II | 5 new, plus the 2 carried from Era III | 6 new, plus the 2 carried from Era IV | 5 new, plus the 2 carried from Era V |
| Leads carried forward | 2: `teachers-students`, `eastern-crate` | 2: `cairo-vault`, `lost-book` | 2: `press-letter`, `sea-road` | 2: `steam-road`, `school-charter` | 2: `machine-keeper`, `open-ledger` | 3: `last-choice`, `human-thread`, `machine-limit` |
| Branch-only scenes | 3 | 3 | 3 (+1 conditional discovery) | 3 (+1 conditional discovery) | 3 (+1 conditional discovery) | 3 |
| Gated options | 4 | 2 | 4 | 5 | 7 | 6 |
| New pictures | 0 | 0 | 0 | 0 | 6 new SVG diagrams | 6 new SVG diagrams |

Runs: 16 chapter endings are searched through all six live eras. One run sees 94 to 99 of the 110 authored scenes (Era I 16 or 17, Era II 16, Era III 15 or 16, Era IV 15 or 16, Era V 16 or 17, Era VI 17). Every run ends Era VI with exactly the same three open leads: `last-choice`, `human-thread`, `machine-limit`.

Play time: Era I about 50 to 70 minutes; Era II about 40 to 55 minutes; Era III about 40 to 55 minutes; Era IV about 45 to 60 minutes; Era V about 50 to 65 minutes; Era VI about 50 to 65 minutes. Eras I to VI together about 275 to 370 minutes (about four and a half to six hours) for one full run, and more with replays.

## 3. Test results (26 December 2026)

Environment: PHP 8.4.23, Node 24.22.1, MariaDB 10.11.7 on port 3307, PHP server 8099 with the test database, PHP server 8095 without a database, `_site` static export on 8098.

| Suite | Result |
| --- | --- |
| `php -l` every changed PHP file, `node --check` every changed JS/MJS file | clean |
| `tools/qa/phase7-content.mjs` | 4530 / 4530 |
| `tools/qa/phase7-data.php` | 735 / 735 |
| `tools/qa/phase7-timeline.mjs` | 61 / 61 |
| `tools/test-threads.php` no database | 4 / 4 |
| `tools/test-threads.php` with MariaDB | 24 / 24 |
| `tools/qa/phase7-browser.mjs` PHP | 107 / 107 |
| `tools/qa/phase7-browser.mjs` static | 111 / 111 |
| `tools/qa/phase7-browser.mjs` static, live GitHub Pages | 111 / 111 |
| `tools/test-backend.php` (no DB, port 8095) | 38 / 38 |
| `tools/test-backend-db.php` | 97 / 97 |
| `tools/qa/phase6-1-csrf.mjs` PHP + MariaDB | 37 / 37 |
| `tools/qa/phase6-1-csrf.mjs` static | 7 / 7 |
| `tools/qa/phase5-browser.mjs` PHP | 49 / 49 |
| `tools/qa/phase5-browser.mjs` static | 48 / 48 |
| `tools/qa/phase6-a11y.mjs` | 27 / 27 |
| `tools/qa/phase6-audio.mjs` | 37 / 37 |

Total local run: **5912 checks, 0 failed** (the live browser run of 111 is the same suite as the static browser run). Previous records: 992 after Stages 1 to 4, 2608 after Era I, 2481 after Era II, 3245 after Era III, 4024 after Era IV, 4961 after Era V.

New coverage in the content suite for Era VI: Era VI counts and targets; data validity for all 19 scenes and 54 choices; all 19 scenes reachable; the Era VI end-card checks (a lead open on the thread, “Next, you will see”); the Era V to Era VI carry (both carried leads kept open across the boundary; `e6-keeper` opens when `machine-keeper` is open, `e6-open` when only `open-ledger` is open, `e6-light` when both are answered; Continue names Era VI); every answer to `machine-keeper` and `open-ledger` is set by a choice and each lead resolves with three different outcomes; the three archive scenes exclude each other; each answer to a carried lead changes later options (`e6-light`, `e6-mind`); the cure choice changes `e6-drought`; an open ledger opens `e6-stars.lottery`; machine readers open `e6-memory.trust`; the book of edits opens `e6-threshold.school`; only the last card has a `final` line; the last card names the last choice and the three endings (good, middle, bad where humanity ends) as not built; no Continue that leads nowhere; every run ends Era VI with exactly `last-choice`, `human-thread`, `machine-limit` open; all three are opened at `e6-threshold`; the next line is tied to `human-thread`; the five Alexandria endings are unchanged and no saga ending exists; Eras V and VI name no real country; per-era lead accounting (Era VI resolves 5 of the 8 opened and leaves 3); every end-of-era thread fits well under the 64 KB save cap (widest 28692 bytes); declared facts fit the 320 fact cap (316). New coverage in the engine, data and browser suites: all six eras live and none outlined; Era VI has scenes and is the last live era; register has 16 diagrams; a full six-era run in the browser from the chapter ending to the last card, including closing Era V into Era VI, the three open leads, the last-choice line, no Continue, the thread note, and reload back to the last card.

## 4. Changes to existing tests, and why

No test was removed or weakened. The checks that described “Era VI has no content yet” were changed to the approved behaviour and made stricter:

- `tools/qa/phase7-timeline.mjs`: status checks now read “Eras I to VI all live, no era stays an outline”; real-content checks now assert “Era VI has scenes now (18 or more)”, “the last live era is era-6 and nextEra after it is null”.
- `tools/qa/phase7-data.php`: status check now reads “all six eras are live, none outlined”; diagram count check now expects 16 custom diagrams; the outline country check became “era VI blurb names no real country”; added a check that Era VI has 18 or more scenes and is the last era.
- `tools/qa/phase7-content.mjs`: deepest-run thresholds raised from 76/80 to 93/97 for six eras (measured 94 to 99 of 110); the carry check now reads “two or three leads stay open deliberately at the end of the last live era”; per-era lead accounting allows Era VI to leave 3 open and adds a check that it leaves 2 or 3; the end-of-thread checks now expect era-6 and no outline era; the old “Era VI has no scenes and no era rule fires for it” check replaced by “Era VI has its own era rules and they read the later eras”; the country-name scan now covers Era V and Era VI text and the Era VI blurb and rules; the cap checks now read “with six eras”. New Era VI block added.
- `tools/qa/phase7-browser.mjs`: era ruler check now expects all six eras Live and none outlined. Closing the Era V card now moves into Era VI, so the old “Era VI is an outline, not playable yet” checks at that point were replaced by a full Era VI flow: opening on `e6-keeper`, both carried leads open, answering them opens `e6-open` and then `e6-light`, a full run to “The Ledger of the Distant Future”, the last card with three open leads and its next line tied to `human-thread`, close to the last-choice line naming the three endings as not built with no Continue, the thread note, reload back to the last card.

## 5. Bugs found and fixed during the build

- **No production bug this turn.** All three Era VI test suites passed on their first run after the content and tests were written; the only fix was regenerating `docs/image-register.md` for the 6 new diagrams (the data check compares the doc to the register).
- Earlier turns: `testWhen()` bare conditions; `continueEra()` passing only facts to `firstAuthored()`; unread discoveries leaving leads open for ever (scene effects now apply on skip and acknowledge); carried leads opened at the card scene itself; memo search memory; fact cap 64 → 192 → 256 → 320 (no raise for Era VI); search state key including reads at the current scene; single outline era wording; draft choice ids; the narration mock timing in `phase6-audio.mjs`.

## 6. Limits and what was not tested

- The browser run uses a reduced-motion desktop context for the six-era flow. The ledgers and end cards were not looked at by a human eye on a real phone yet; the CSS uses the existing tokens and a one-column ledger under 640 px.
- Era VI is fiction: an invented far future with no real named countries. Every scene note starts “Fiction:” and says there is no documented history behind it; the sources are general reading on the technologies named (fusion power, desalination, space settlement, gene editing, artificial intelligence, digital preservation and the like). The new SVG diagrams are labelled “WHAT IF? DIAGRAM · FICTION”. No photograph is used as a picture of a future scene. A history research pass over Eras II to IV has not been done.
- Difficult events (the long dry years, inherited illness, the end of humanity named on the last card) are shown through gauges, forms, books and records only, in line with the content policy. The bad ending is named with restraint as what comes next; it is not built, described or shown.
- The three saga endings are not built. Era VI ends at its last choice, with the three open leads and no Continue.
- The largest saved thread with six eras is about 28 KB of the 64 KB cap; no 12-thread storage total was measured beyond the existing thread tests.

## 7. Still open

1. The owner sets the three saga endings and the content brief for them: they answer `last-choice`, `human-thread` and `machine-limit` (one good outcome, one middle outcome, one bad outcome where humanity ends). The five Chapter I endings stay unchanged.
2. A human look at Eras V and VI on the live site (desktop and phone): the new Era VI diagrams, the three-lead last card, the last-choice line, no Continue.
3. A history research pass over the Era II, III and IV notes and sources.
4. Apply `sql/migrations/phase7-threads.sql` on cPanel if not done yet (no schema change in this step; `leads` is stored inside the thread JSON; the fact cap is code-only and unchanged at 320).
