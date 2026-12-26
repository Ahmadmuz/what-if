# WHAT IF? — Phase 7 Stage 5 QA record (depth content)

Date: 26 December 2026. Scope: Stage 5, **Eras I, II, III, IV and V** (approved depth plan). Eras I to V are written, tested and live. Era VI is an outline and not playable yet. See `docs/phase7-plan.md` section 9 for the Stage 5 numbers, the data contract for leads, and the outline plan.

## 1. What was built

### Step 1: Era I (The Ancient World, 48 BC to 400 AD)

- **Engine (`assets/js/timeline.js`)**: leads in the thread (`leads:{}`), `applyEffects` opens and resolves leads, conditions `{lead}` and `{leadResolved}`, choice `when` gating in `choose()` and `choicesFor()`, `openLeads()` / `resolvedLeads()` / `hasAuthored()` / `firstAuthored()` / `nextStep()`, scene effects applied by `skip()` and `acknowledge()`. `nextEra()` keeps its old meaning (next later live era); `nextStep()` also returns Era I itself after a Chapter I ending.
- **Server (`includes/timeline.php`)**: `whatif_thread_clean()` cleans and checks the optional `leads` object (ids, question and outcome lengths, status, opened/resolved scene and era names, 60 leads at most). The fact-count sanity cap was raised from 64 to 192 to leave room for three eras (now 320 for five eras). Saves without `leads` stay valid.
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

- **Content (`data/timeline/alexandria/era-5.php`, new)**: 19 authored scenes. 6 turning points (the canal at the isthmus 1869, the city of lamps 1886, the year of the blockade 1917, the right to learn 1949, the thinking machine 1978, the open network 2004), 12 discoveries, 1 era end card. 54 authored choices, each with a label, hint, registered picture, outcome and effects. 54 new `e5.*` facts, 264 declared facts in all. 3 new rules: two `era-enter` rules read Era IV (`e5-enter-press`, `e5-enter-schools`), one `era-end` rule reads Era V (`e5-end-network`).
- **Owner’s rule for the late eras**: Era V is an invented modern world about institutions, knowledge and technology, and names no real country. The city, its schools, its companies, its war, its blockade and its charters are fiction; the technologies (railways, the telegraph, electric light, the computer, the network) are the documented frame and every scene note says what is fiction and what is documented. A content check scans all Era V scene text for real country names and fails if one appears.
- **Opening on the carried leads**: `e5-road` (first scene, condition `lead: steam-road`) answers the engine on the quay; `e5-list` (second scene, condition `lead: school-charter`) answers the list of names. Their answers change what Era V does next: a rail line or a company on the road opens the school of locks at the canal (public works does not); a list by examination or by the schools office opens the free district-school charter, a list by the guilds opens the charter that works with the workshops.
- **Big events (turning points)**: each opens a lead and sets facts or a world institution that later scenes read. The two `era-enter` rules read Era IV (a school press or printers at Bulaq; the school’s books in the ruler’s schools); the `era-end` rule reads Era V (an open answer to the archive question plus records opened or shared).
- **Branch scenes**: `e5-catalogue`, `e5-lectures`, `e5-market` (exactly one, chosen by the answer to the open network: the students, a company or the computer lab). `e5-polytechnic` appears only after a school, exam or wire choice (`e5.lamp_school`, `e5.canal_locks`, `e5.list_exam` or `e5.wire_school`). A run sees 16 or 17 of the 19 authored scenes.
- **Leads**: the 2 carried from Era IV are answered in the first two scenes. 6 new leads open at turning points (`canal-freight`, `power-company`, `war-children`, `school-map`, `machine-records`, `open-archive`), each answered by choices with different outcomes; `open-archive` is opened at `e5-net` and answered in whichever of the three network scenes the player reaches. 2 leads open at `e5-net` and are carried out of Era V: `machine-keeper` (who is answerable for what the machine remembers when its makers are gone) and `open-ledger` (who keeps the city’s open ledger true when anyone can copy it).
- **Gated options**: `e5-canal.locks` (rail line or company), `e5-lamp.school` (operators taught), `e5-war.hostel` (laboratories, evening school or open library), `e5-charter.free` (list by examination or office), `e5-charter.work` (list by guilds), `e5-machine.lab` (laboratories, evening school or open library), `e5-net.lab` (research lab or shared city machine).
- **Era V end card**: lists both open leads, ends with “Next, you will see: who answers for what the machine remembers when its makers are gone, and who keeps the city’s open ledger true when anyone can copy it.” tied to `machine-keeper`. After closing it names **Era VI as an outline for a later stage** (“Era VI is an outline for a later stage: Era VI: The Distant Future. It is not playable yet. These open leads wait for it.”) and offers no Continue button. The thread note reads “Era VI is an outline for a later stage. This thread is complete and saved.” The card survives reload. The five Chapter I endings are unchanged; no saga endings were invented.
- **UI (`assets/js/scenario.js`)**: the outline helpers now handle a single remaining outline era (“Era VI is an outline … It is not playable yet … wait for it.”, and the thread note “Era VI is an outline for a later stage.”). With two or more outline eras the earlier wording (“Eras V to VI are outlines …”) is unchanged. Closing the Era IV card now moves straight into Era V; the Continue label names Era V.
- **Pictures**: 6 new labelled SVG diagrams for the invented modern world, all original project work made for this turn: `diagram-canal-lock`, `diagram-telegraph`, `diagram-lamp`, `diagram-list`, `diagram-machine`, `diagram-network`. Each has its SVG file in `assets/img/diagrams/` with `<title>` and `<desc>`, and a full register entry in `data/image-register.php` (maker, date 2026, licence, source, verified date, rating G, crop, note). `docs/image-register.md` was regenerated by `tools/build-image-docs.php` (10 diagrams, 23 images in all). No AI images and no photographs as pictures of a future scene.
- **Fact cap**: the PHP fact cap in `includes/timeline.php` (`whatif_thread_clean()`) was raised from 256 to 320. Measured reason: 264 declared facts with five eras (210 + 54), and 320 leaves room for Era VI at the same size. The 64 KB thread cap is unchanged; the widest end-of-era thread serialises at 24403 bytes (about 24 KB).
- **Docs**: `docs/phase7-plan.md` (status, sections 2, 3, 7, 8; section 9.2 and 9.4 wording; section 9.3 outline plan now for Era VI with the changes against the old Era V outline row; new section 9.5 with the Era V numbers). `data/timeline/eras.php`: era-5 live, blurb updated, 54 `e5.*` facts added.

## 2. Numbers (from `tools/qa/phase7-content.mjs`)

| Measure | Era I | Era II | Era III | Era IV | Era V |
| --- | --- | --- | --- | --- | --- |
| Playable scenes | 22 (4 chapter + 18 authored) | 18 authored | 18 authored | 18 authored | 19 authored |
| Turning points | 10 (4 chapter + 6 authored) | 6 | 6 | 6 | 6 |
| Discoveries | 11 | 11 | 11 | 11 | 12 |
| Era end card | 1 | 1 | 1 | 1 | 1 |
| Choices | 53 (8 chapter + 45 authored) | 48 | 51 | 51 | 54 |
| Leads opened in the era | 9 | 7 new (plus 2 answered from Era I) | 8 (6 answered in Era III, 2 carried out; plus 2 answered from Era II) | 7 (5 new answered in Era IV, 2 carried out; plus 2 answered from Era III) | 8 (6 new answered in Era V, 2 carried out; plus 2 answered from Era IV) |
| Leads answered in the era | 7 | 5 new, plus the 2 carried from Era I | 6 new, plus the 2 carried from Era II | 5 new, plus the 2 carried from Era III | 6 new, plus the 2 carried from Era IV |
| Leads carried forward | 2: `teachers-students`, `eastern-crate` | 2: `cairo-vault`, `lost-book` | 2: `press-letter`, `sea-road` | 2: `steam-road`, `school-charter` | 2: `machine-keeper`, `open-ledger` |
| Branch-only scenes | 3 | 3 | 3 (+1 conditional discovery) | 3 (+1 conditional discovery) | 3 (+1 conditional discovery) |
| Gated options | 4 | 2 | 4 | 5 | 7 |
| New pictures | 0 | 0 | 0 | 0 | 6 new SVG diagrams |

Runs: 16 chapter endings are searched through all five live eras. One run sees 77 to 82 of the 91 authored scenes (Era I 16 or 17, Era II 16, Era III 15 or 16, Era IV 15 or 16, Era V 16 or 17). Era VI has no scenes.

Play time: Era I about 50 to 70 minutes; Era II about 40 to 55 minutes; Era III about 40 to 55 minutes; Era IV about 45 to 60 minutes; Era V about 50 to 65 minutes. Eras I to V together about 225 to 300 minutes (about four to five hours) for one run, and more with replays.

## 3. Test results (26 December 2026)

Environment: PHP 8.4.23, Node 24.22.1, MariaDB 10.11.7 on port 3307, PHP server 8099 with the test database, PHP server 8095 without a database, `_site` static export on 8098.

| Suite | Result |
| --- | --- |
| `php -l` every changed PHP file, `node --check` every changed JS/MJS file | clean |
| `tools/qa/phase7-content.mjs` | 3718 / 3718 |
| `tools/qa/phase7-data.php` | 616 / 616 |
| `tools/qa/phase7-timeline.mjs` | 61 / 61 |
| `tools/test-threads.php` no database | 4 / 4 |
| `tools/test-threads.php` with MariaDB | 24 / 24 |
| `tools/qa/phase7-browser.mjs` PHP | 97 / 97 |
| `tools/qa/phase7-browser.mjs` static | 101 / 101 |
| `tools/qa/phase7-browser.mjs` static, live GitHub Pages | 101 / 101 |
| `tools/test-backend.php` (no DB, port 8095) | 38 / 38 |
| `tools/test-backend-db.php` | 97 / 97 |
| `tools/qa/phase6-1-csrf.mjs` PHP + MariaDB | 37 / 37 |
| `tools/qa/phase6-1-csrf.mjs` static | 7 / 7 |
| `tools/qa/phase5-browser.mjs` PHP | 49 / 49 |
| `tools/qa/phase5-browser.mjs` static | 48 / 48 |
| `tools/qa/phase6-a11y.mjs` | 27 / 27 |
| `tools/qa/phase6-audio.mjs` | 37 / 37 |

Total: **4961 checks, 0 failed.** Previous records: 992 after Stages 1 to 4, 2608 after Era I, 2481 after Era II, 3245 after Era III, 4024 after Era IV.

New coverage in the content suite for Era V: Era V counts and targets; data validity for all 19 scenes and 54 choices; all 19 scenes reachable (and the search now explores gated choices after a fact set at the same scene); the Era V end-card checks (a lead open on the thread, “Next, you will see”); the Era IV to Era V carry (both carried leads kept open across the boundary; `e5-road` opens when `steam-road` is open, `e5-list` when only `school-charter` is open, `e5-wire` when both are answered); the three network scenes exclude each other; `e5-polytechnic` appears only after a school, exam or wire choice; each answer to a carried lead changes later options (`e5-canal`, `e5-charter`); teaching operators changes `e5-lamp`; laboratories change `e5-war`; an evening school changes `e5-machine`; a research lab changes `e5-net`; Era V names no real country; per-era lead accounting; an era ended in Era V offers no Continue; Era VI stays an outline with no scenes and no rules; the last live era ends the thread cleanly; every end-of-era thread fits well under the 64 KB save cap (widest 24403 bytes); declared facts fit the 320 fact cap (264). New coverage in the engine, data and browser suites: Era V scenes present (18 or more), no Era VI scenes, `nextEra` after era-5 is null; register has 10 diagrams; eras I to V live and era VI outlined; a full five-era run in the browser ending on the Era VI outline note with no Continue.

## 4. Changes to existing tests, and why

No test was removed or weakened. The checks that described “Era V has no content yet” were changed to the approved behaviour and made stricter:

- `tools/qa/phase7-timeline.mjs`: status checks now read “Eras I to V live, era VI outline”; real-content checks now assert “Era V has scenes now (18 or more)”, “Era VI has no scenes yet”, “the last live era is era-5 and nextEra after it is null”.
- `tools/qa/phase7-data.php`: status check now reads “Eras I to V live, VI outlined” and requires era-5 to have no outline text; diagram count check now expects 10 custom diagrams; fact cap check now expects 320.
- `tools/qa/phase7-content.mjs`: the search state key now includes facts and leads read at the current scene, because its own choice gates depend on them (see section 5); deepest-run thresholds raised from 60/64 to 76/80 for five eras (measured 77 to 82 of 91); the end-of-thread checks now expect era-5 and Era VI as the only outline; the old “Eras V and VI stay outlines” checks replaced by the Era V block above.
- `tools/qa/phase7-browser.mjs`: era ruler check now expects Eras I to V Live and era VI outlined. Closing the Era IV card now moves into Era V, so the old “Eras V and VI are outlines” checks at that point were replaced by a full Era V flow: opening on `e5-road`, both carried leads open, answering them opens `e5-list` and then `e5-wire`, a full run to “The Ledger of Wires and Networks”, end card with two open leads and its next line tied to `machine-keeper`, close to the “Era VI is an outline, not playable yet” note with no Continue, reload back to the Era V card.

## 5. Bugs found and fixed during the build

- **Search state key (found this turn)**: the memoised depth-first search in `phase7-content.mjs` keyed a state on the facts read by later scenes only, not by the current scene’s own choice gates. Two threads that reached a scene with different facts for that scene’s gated options collapsed into one state, so a gated branch such as `e5-net.lab` → `e5-lectures` was never explored and the test said `e5-lectures` was unreachable. The key now includes reads at the current scene. The search still runs in under a second, and the Era IV gated options are now truly explored as well. No production code was affected.
- **Single outline era wording (found this turn)**: the outline helpers in `assets/js/scenario.js` always said “Eras X to Y are outlines … They are not playable yet … wait for them.” With only Era VI left that would read “Era VI to VI” and use plural pronouns. `outlineRange()`, `outlineSoon()` and the thread note now use “Era VI is an outline … It is not playable yet. These open leads wait for it.” when one outline era remains; two or more keep the old wording.
- **Draft choice ids (found this turn)**: three draft choices `e5-polytechnic.*` were keyed `e5-poly.*` and failed the scene-scoped id check; fixed before the first green run.
- Earlier turns: `testWhen()` bare conditions; `continueEra()` passing only facts to `firstAuthored()`; unread discoveries leaving leads open for ever (scene effects now apply on skip and acknowledge); carried leads opened at the card scene itself; memo search memory; fact cap 64 → 192 → 256 → 320; outline wording for eras that are outlines; the narration mock timing in `phase6-audio.mjs`.

## 6. Limits and what was not tested

- The browser run uses a reduced-motion desktop context for the five-era flow. The ledgers and end cards were not looked at by a human eye on a real phone yet; the CSS uses the existing tokens and a one-column ledger under 640 px.
- Era V is fiction: an invented modern world with no real named countries. The new SVG diagrams are labelled “WHAT IF? DIAGRAM · FICTION” and described as diagrams in the register. No photograph is used as a picture of a future scene. The historical notes for Eras II to IV rely on short, plain summaries with Wikipedia sources (links returned a 200 response when written; `Refugee education` returned 404 and was not used); a separate research pass has not been done.
- Difficult events (the blockade, displacement, war) are shown through registers, school doors, lists, lamps and printed sheets only, in line with the content policy.
- Era VI exists only as an outline: no scenes, no endings, no Continuation. The three saga endings were not invented; the owner will decide them.
- The largest saved thread with five eras is about 24 KB of the 64 KB cap; no 12-thread storage total was measured beyond the existing thread tests.

## 7. Still open

1. The owner sets the three saga endings and the content brief for Era VI (outline plan in `docs/phase7-plan.md` section 9.3).
2. A human look at Eras II to V on the live site (desktop and phone): ledgers, end cards, the new Era V diagrams, the Era VI outline note.
3. A history research pass over the Era II, III and IV notes and sources.
4. Apply `sql/migrations/phase7-threads.sql` on cPanel if not done yet (no schema change in this step; `leads` is stored inside the thread JSON; the fact cap is code-only).
