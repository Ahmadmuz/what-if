# WHAT IF? — Phase 7: The Living History Project

Status: architecture and Stages 1, 2 (existing chapter), 3, 4 and 6 (tests) are built on `main`. Stage 5 (depth content) is approved and in progress: **Eras I, II, III, IV and V are written, tested and live**; Era VI is an outline and not playable yet. See section 9 for the Stage 5 record, numbers and the outline plan.

This file is the shared reference for the phase. It states what is done, what is next, and the data contract. Read `docs/standards.md` first for the older shared rules.

## 1. The idea in one page

- A **thread** is one saved alternate timeline. Chapter I (the four old decisions) opens it. The reached ending is a milestone and seeds the next era.
- An **era** is a historical band with a title, a span, a list of scenes, rules and the next era. The same thread can cross six eras, from 48 BC to the distant future.
- A **scene** is one story moment. `turning` scenes are mandatory (they move the story forward). `discovery` scenes are optional and reward curiosity. `chapter-end` scenes close a chapter or era.
- A **choice** has a scene-scoped id (`alex-48.open`), its own picture id, an outcome line and **effects**: variable changes, named **facts**, and entries in the **world record** (institutions, dynasties, cities).
- A **rule** is a declarative consequence: `when` tests facts or variable thresholds; `then` sets facts, changes variables or the world record. Rules run after a choice, at an era end, and on entering an era.
- A decision from 48 BC reaches a later era only through named facts and rules. The engine never says "one choice caused a revolution": each era resolves the previous era's facts in its own scenes and rules. The chain is visible in the data: choice -> effect -> fact -> rule -> later scene condition -> later choice or ending.

Variables (0 to 100, clamped): `science`, `stability`, `institution`, `trade`, `exchange`, `technology`, `power`. They are never shown as a scoreboard. Scenes test facts; variables are read by rules through thresholds.

## 2. What is built (this phase)

| Stage | State | What landed |
| --- | --- | --- |
| 1 Research and architecture | Done | This plan, `docs/content-policy.md`, `docs/image-register.md` + `data/image-register.php`, `data/timeline/eras.php` (6 eras: I to V live, VI outline), `data/timeline/alexandria/legacy.php`, `includes/timeline.php`, data validator `tools/qa/phase7-data.php` |
| 2 Visual upgrade | Done for Chapter I | One picture per choice (8 choices: 4 verified public-domain pictures, 4 labelled custom SVG diagrams); 480 px and 960 px display copies for every bitmap; image register with source, maker, date, licence, verified date and rating; hero and plates use `srcset` with width and height; credits read from the register; `assets/css/timeline.css` |
| 3 Mandatory events | Done (engine + marker + tests) | `turning`, `discovery`, `chapter-end` scene kinds; engine gate `canSkip()` / `choose()` / `acknowledge()` / `skip()`; "Turning point" badge and note on mandatory decisions. Eras II to V use both kinds. |
| 4 Timeline engine and persistence | Done | Pure engine `assets/js/timeline.js` (`window.WhatifTimeline`), legacy migration, saved threads in the browser (`whatif.threads.v1`, `whatif.thread.<id>`), 12-thread cap, 64 KB cap, `api/threads.php` + `threads` table, replay keeps old threads, resume, delete, erase nothing, era ruler, "Continue into the next era" button that appears only when a later live era has scenes |
| 5 Alexandria expansion | **Eras I to V done; VI outlined** | Era I: 22 playable scenes (4 chapter opening + 18 authored), 10 turning points, 11 discoveries, 53 choices, 9 leads (7 answered, 2 carried into Era II). Era II: 18 authored scenes, 6 turning points, 11 discoveries, 48 choices, 7 new leads (5 answered in Era II, 2 carried into Era III; it answers the 2 carried out of Era I in its first scenes). Era III: 18 authored scenes, 6 turning points, 11 discoveries, 51 choices, 8 leads (6 new answered in it, 2 carried into Era IV: `press-letter`, `sea-road`), and it answers the 2 carried out of Era II in its first scenes. Era IV: 18 authored scenes, 6 turning points, 11 discoveries, 51 choices; it answers the 2 carried out of Era III in its first two scenes, opens 5 new leads and answers them, and carries 2 leads out: `steam-road`, `school-charter`. Era V: 19 authored scenes, 6 turning points, 12 discoveries, 54 choices; it answers the 2 carried out of Era IV in its first two scenes, opens 8 leads (6 new ones answered in Era V, 2 carried out: `machine-keeper`, `open-ledger`), and is an invented modern world with no real named countries. 6 new labelled SVG diagrams added (register has 10 diagrams, 23 images). 54 new `e5.*` facts (264 declared in all, fact cap raised from 256 to 320). Engine leads system, era ledger, era end card, full runs through all five eras tested in the browser. See section 9. |
| 6 Testing | Done for the built work | See section 7 |

## 3. What is not built, and why

- **Era VI content**: a designed outline only (name, span, themes, blurb and outline note). It is not playable: the era ruler marks it as outlined for a later phase, the Era V end card names Era VI as an outline and not playable yet, and the engine offers no Continue into it. Its content and the three saga endings are for the owner to decide. Era VI stays about institutions, knowledge and technology only, with no predictions about real named countries. The outline plan is in section 9.3.
- **No new map work**: map behaviour stays inside the existing soft zones and camera. The era ruler is a list, not a new map.
- **No new motion**: no animated borders, no animated timeline. Transitions are the existing scene veil only.
- **No account features in the static export**: GitHub Pages runs with `WHATIF_API = null`, `WHATIF_API_THREADS = null`; threads are saved in the browser only.
- **No audio narration files**, no new languages, no AI images, no Python, no paid service.

## 4. Data contract (all content is data)

### 4.1 Files

```
data/scenarios.php                       Chapter I (old keys kept; new: choice.image)
data/image-register.php                  every picture: file, w, h, alt, kind, title, maker, date,
                                         licence, source, credit, verified, rating, crop, sketch?
data/timeline/eras.php                   slug, vars, facts, eras[] (id, numeral, title, from, to, span,
                                         status, blurb, outline?, next)
data/timeline/<slug>/legacy.php          Chapter I scenes, scene-scoped choice ids, effects, ending seeds
data/timeline/<slug>/<eraId>.php         authored era (Stage 5): returns ['scenes' => [...], 'rules' => [...]]
```

A new era needs one row in `eras.php` (status `live`), one scene file, and facts or variables declared in `eras.php`. No template, engine, endpoint or schema change.

### 4.2 Scene

```
id, eraId, kind ('turning' | 'discovery' | 'chapter-end'), year, yearShort, yearNum,
title, place, realm, mood, beats[], note, deeper[], sources[{t,u}], plate (register id),
choices[], condition? {fact|lead|leadResolved|var|all|any|not}, effects?, card? {next, lead}
```
Authored scenes use `note` (documented history and what is fiction), `deeper[]`, `sources[]`, `plate` (register id) and string beats; Chapter I keeps its old `reality{}` / `examine` shape.

### 4.3 Choice

```
id '<sceneId>.<short>', label, hint, tag, icon, image (register id), outcome, echo,
effects { facts:{factId:bool}, vars:{name:delta}, world:[{id,name,state}],
           leads:{ open:[{id, question}], resolve:[{id, outcome}] } }, when? (condition)
```
A choice with `when` is offered only while its condition holds (for example a fact from an earlier scene, or a resolved lead). `choose()` refuses a gated choice when `when` fails.

### 4.4 Rule

```
{ id, stage?: 'era-enter' | 'era-end', when: { all:[cond], any:[cond], not:[cond] },
  then: { facts, vars, world, note? } }
cond: { fact: '<factId>' } | { lead: '<leadId>' } | { leadResolved: '<leadId>' }
    | { var: '<name>', gte|gt|lte|lt: number } | { all|any|not: [...] }
```

Scene `condition`, choice `when` and rules use the same condition shape. A bare condition object is allowed wherever a rule is expected.

### 4.6 Leads (the curiosity system)

A lead is a named open question tracked in the thread: `{ id, question, openedIn, openedEra, status:'open'|'resolved', resolvedIn, resolvedEra, outcome }`. A turning point or discovery opens leads through `effects.leads.open`; a choice resolves them through `effects.leads.resolve` with its own `outcome` text. A discovery also has a default resolution in its scene `effects`, applied when the player leaves it unread, so a skipped scene never leaves a lead without an answer. Later scenes can read a lead with `{lead}` or `{leadResolved}` in `condition` or `when`.

- Era ledger: shown in the story column during authored eras. Lists decisions in the era, open leads (with the scene that opened them) and answered leads (with the outcome).
- Era end card: `chapter-end` scene with `card: {next, lead}`. It lists the open leads from the thread, the "Next, you will see" line and the open lead it points to. The card stays on screen after the era closes; reload returns to it.
- Carried leads: leads still open at an era boundary stay in the thread and are tested by the first scene of the next era (`firstAuthored` reads the whole thread).
- `skip()` and `acknowledge()` apply the scene `effects`; `choose()` applies choice effects first, then scene effects, so a choice's own resolution wins over the scene default.

### 4.5 Thread document (v2)

```
{ v:2, id:'t-...', slug, name, eraId, sceneId, status:'playing'|'ended', endingId:null|string,
  decisions:{sceneId:{choiceId, at}}, facts:{factId:bool}, vars:{name:0..100},
  world:{institutions:[{id,name,state}], dynasties:[], cities:[]},
  ack:{sceneId:true}, milestones:[{eraId, endingId, at}],
  leads:{leadId:{id, question, openedIn, openedEra, status, resolvedIn, resolvedEra, outcome}},
  createdAt, updatedAt }
```
Old saves without `leads` stay valid; `leads` is optional on load and is always written by the engine. The server checks lead ids, lengths, status and scene/era names.

Limits: 12 threads per player (browser and server), 64 KB per thread. Server checks names against the pack in `includes/timeline.php` (`whatif_thread_clean`) and never runs the rules. The browser engine is the single source of truth for the story.

## 5. Interfaces

**Content -> engine**: `window.WHATIF_TIMELINE` (from `whatif_timeline_pack()`). **Images -> UI**: `window.WHATIF_IMAGES` (from `whatif_images_public()`, with `src`, `srcset`, `w`, `h`, `alt`, `crop`, `sketch`, `kind`, `title`, `note`, `credit`, `by`).

**Engine** (`assets/js/timeline.js`, no DOM, no storage, no network): `create`, `scene`, `currentEra`, `scenesOfEra`, `isTurning`, `isDiscovery`, `canSkip`, `canAdvance`, `testWhen`, `applyEffects`, `resolveRules`, `choicesFor`, `choose`, `acknowledge`, `skip`, `endingFor`, `endingMatches`, `legacyIds`, `nextEra`, `nextStep`, `hasAuthored`, `firstAuthored`, `continueEra`, `migrateLegacy`, `openLeads`, `resolvedLeads`, `leadOpen`, `leadResolved`, `validate`, `serialize`, `parse`, `clone`, `newId`, `validId`, `zeroVars`.

**UI**: `WhatifGame` keeps `preview`, `state`, `history` unchanged and adds `thread()`, `threads()`, `resume(id)`, `newThread()`, `continueEra()`. `scenario.php` emits `window.WHATIF_API_THREADS` and `window.WHATIF_SIGNED_IN` only when PHP runs; the static export emits `null` and `false`.

**Backend**: `api/threads.php` (GET list; POST `save` / `delete`; CSRF first on every POST; signed-in only; ownership by `user_id`; 409 `too_many_threads`; 400 `invalid_thread`; 413 `payload_too_large`). Old `api/timeline.php` and `api/runs.php` are untouched.

## 6. Legacy mapping (old saves, 5 endings, 16 paths)

- Old URLs and the old flow do not change. `whatif.timeline.alexandria.v1`, `whatif.history.alexandria.v1`, `whatif_ending_for()`, `user_runs` and `api/runs.php` work as before.
- Every chapter decision is mirrored into the active thread after each change (choice, rewind, replay). A rewind rebuilds the same thread from the shorter list of decisions; Replay starts a new thread and keeps the old one.
- An old v1 save (a list of bare choice ids, node order) creates a thread through `migrateLegacy` on first load. Choice ids repeat across nodes, so mapping always uses the node index plus the old id (`legacy.php`).
- All 16 paths still reach the same 5 endings by the old rule, checked in `tools/qa/phase7-timeline.mjs`: City of the Mind 3 paths, Fortress of the Scrolls 1, The Quiet Workshop 4, The Long Ember 4, The Silent Archive 4.
- The reached ending sets Era II seed facts and variables (`library.survived`, `library.open`, `workshop.secret`, `library.faded`, `library.sealed`, and the chapter facts) and is stored as a milestone.
- After a chapter ending, "Continue into Era I: The Ancient World" is shown: Era I holds Chapter I as its opening and then its own authored scenes (`nextStep()` returns the same era when it has authored scenes; `nextEra()` still means the next later live era). Closing an era end card moves straight into the next live era: Era I into Era II, Era II into Era III. After Era III the card names Eras IV to VI as outlines and not playable yet, and the button stays hidden.

## 7. Tests and checks

Existing suites must keep passing: `test-backend.php` 38, `test-backend-db.php` 97, `phase6-1-csrf.mjs` 37 + 7, `phase5-browser.mjs` 49 + 48, `phase6-a11y.mjs` 27, `phase6-audio.mjs` 37. New checks:

| Check | What it covers |
| --- | --- |
| `tools/qa/phase7-data.php` (616 checks) | Register fields, verified dates, ratings, files, sizes, variants and size caps; every choice picture registered; facts and variables declared; 16 paths and 5 endings; docs list every image; rules use declared facts and vars; 10 diagrams; eras I to V live, VI outlined; declared facts fit the 320 fact cap |
| `tools/qa/phase7-timeline.mjs` (61 checks) | Mandatory gate (`skip` and `acknowledge` refuse a turning scene, `canAdvance` false before a decision); 16 legacy paths and 5 endings; legacy migration; era continuation with a fixture era; consequence by named fact and variable threshold; save and resume round trip, corrupt and unknown names refused, 64 KB cap; 12-thread limit |
| `tools/qa/phase7-content.mjs` (3718 checks) | Real content through the real engine with a memoised depth-first search from all 16 chapter endings, through every live era to the end: per-era counts (scenes 18 to 25, turning points, discoveries, leads); data validity (ids, declared facts and vars, registered images, choice labels and outcomes, notes and sources); every turn opens a lead; a lead resolves with different outcomes on different choices; a resolved lead unlocks a new option; a fact from an earlier scene changes the options offered later; each era end card names a lead open on the thread; the Era I to II, II to III, III to IV and IV to V carries (carried leads kept open and picking the opening scenes); the Era II, III, IV and V three-way branches exclude each other; the Era III and IV gated options; the Era V gated options (canal locks, dynamo, coast teachers, charter drafts, computer lab, open archive) and `e5-polytechnic` only after a school, exam or wire choice; Era V names no real country; most leads opened in each era are answered there and at most two move on; no single run sees every scene (77 to 82 of 91 authored scenes across the five eras); no dead ends; every run ends cleanly; Era VI stays an outline with no scenes and no Continue; the widest end-of-era thread fits well under the 64 KB save cap; declared facts fit the 320 fact cap |
| `tools/test-threads.php` (4 checks no DB, 24 checks with MariaDB) | CSRF first, anonymous refusal, save, update, list, round trip, injected field dropped, invalid fact / era / choice refused, out-of-range variable clamped, oversize body 413, other user cannot read, overwrite or delete, delete, 12-thread cap 409 |
| `tools/qa/phase7-browser.mjs` (97 checks PHP, 101 static) | Era ruler, turning marker and note, 8 choice pictures loaded with `srcset`, alt, width and height, diagram captions, ending, thread list, replay keeps old thread, reload resume, select and delete thread, old v1 migration, corrupt save ignored, 12-thread refusal note, phone layout and 480 px copies, static mode with zero PHP requests; a full run through Eras I to V in one sitting: chapter ending, Era I opening, corpus and leads, closing into Era II on teachers-students, answering both carried leads, Era II end card, closing into Era III on cairo-vault, answering both carried leads, Era III end card with two open leads and its next line, closing into Era IV on press-letter, answering both carried leads, Era IV end card with two open leads and its next line, closing into Era V on steam-road, answering both carried leads, Era V end card with two open leads and its next line, close to the Era VI outline note (no Continue), reload back to the Era V card |

Run: see `docs/qa-phase7.md` and `docs/qa-phase7-content.md`.

## 8. What is next

1. Decide the three saga endings and the content brief for Era VI (outline plan in section 9.3). The owner sets the endings; they are not invented here.
2. New pictures for any new choices where a verified public-domain image exists; otherwise a labelled SVG diagram. Every new image goes in `data/image-register.php` with 480 and 960 px variants.
3. A history research pass over the Era II, III and IV notes and sources, and a human look at the five eras on a phone.

## 9. Stage 5 record: Era I (The Ancient World, 48 BC to 400 AD)

Approved by the owner: depth, not a thin slice. `data/timeline/alexandria/era-1.php` adds 18 authored scenes after the four Chapter I decisions. All era numbers below count Chapter I as the opening of Era I.

| Measure | Era I now | Target |
| --- | --- | --- |
| Playable scenes | 22 (4 chapter opening + 18 authored) | 18 to 25 |
| Turning points | 10 (4 chapter + 6 authored) | 5 or 6 per era |
| Discoveries | 11 | 6 or more |
| Choices | 53 (8 chapter + 45 authored) | two or three per scene |
| Era-defining events | 6 authored: the morning after the fire (47 BC), the prefect's offer (30 BC), the fever ships (250 AD), the quarter in ruins (272 AD), the emperor's order (303 AD), the Serapeum falls (391 AD) | 3 or 4 |
| Leads | 9 opened; 7 answered inside the era (4 of them carried by choices, the rest answered by the choice taken or by the default when the scene is left unread); 2 left open across the era boundary: `teachers-students`, `eastern-crate` | leave 1 or 2 open |
| Branch-only scenes | 3 with conditions: `e1-market`, `e1-heir`, `e1-harbour-works`; `e1-market` and `e1-heir` cannot both be seen, `e1-market` and `e1-harbour-works` cannot both be seen | branch-specific scenes |
| Runs | one run sees 16 or 17 of the 18 authored scenes; 16 chapter endings lead to different runs | not everything in one run |
| Images | 0 new pictures added: Era I scenes reuse the 17 register entries already verified for Chapter I (13 bitmaps with 480/960 copies and 4 labelled SVG diagrams) | every image in the register |

A full Era I run takes about 50 to 70 minutes of reading and deciding at a normal pace (22 scenes, about 40 to 50 words of story per scene plus notes, ledger and the end card). Eras I to III at this depth, one after another, give about three hours for a single run through, and more when the player replays to see the branch scenes and the other answers to the leads.

Scenes cut: none were cut for lack of a real choice or consequence. Each of the 18 authored scenes sets a fact or a lead and each choice has its own outcome and effects; the content test fails if a scene fails that rule.

### 9.1 Era II (The Transforming Mediterranean, 400 to 1000 AD) — built

`data/timeline/alexandria/era-2.php` adds 18 authored scenes. It opens on the two leads carried out of Era I: `e2-students` answers `teachers-students` and `e2-crate` answers `eastern-crate` in its first two scenes, and the answer sets facts that later scenes read (a crate kept or copied opens the third option in `e2-grammar`; students left in the East open the third option in `e2-medicine`).

| Measure | Era II now | Target |
| --- | --- | --- |
| Playable authored scenes | 18 | 18 to 25 |
| Turning points | 6: the Council of Chalcedon (451), the fever returns (542), the harbour under a new flag (619), the paper caravan (794), the House of Wisdom (832), the city the desert built (969) | 5 or 6 |
| Discoveries | 11 | 6 or more |
| Choices | 48 | 2 or 3 per scene |
| Big events | all 6 turning points are era-defining: a schism (council), a plague, a war and survival (Persian rule), a new technology and trade route (paper), a new centre of knowledge (Baghdad), a founding (Cairo and al-Azhar). Each sets facts or institutions that later scenes read, including the two `era-enter` rules that read Era I and the `era-end` rule that reads era II choices | 3 or 4 |
| Leads | the 2 carried from Era I answered in the first two scenes; 7 new leads opened (one at each turning point, two at the last); 5 new leads answered by choices in Era II (with different outcomes per choice); 2 carried into Era III: `cairo-vault`, `lost-book` | 1 or 2 carried |
| Branch-only scenes | `e2-chair`, `e2-desert`, `e2-bench`: exactly one is seen, chosen by the answer to the council. A run sees 16 of the 18 authored scenes at most | branch-specific scenes |
| Images | 0 new pictures: Era II reuses the register entries already verified (13 bitmaps with 480/960 copies and 4 labelled SVG diagrams) | every image in the register |

A full Era II run takes about 40 to 55 minutes of reading and deciding at a normal pace. Eras I and II together take about 90 to 125 minutes (around one and a half to two hours) for a single run, and more when the player replays for the branch scenes, the other answers to the leads, and the gated options.

Scenes cut: none. Each of the 18 scenes sets a fact or a lead and has 2 or 3 choices with their own outcomes and effects. The new sources for Era II are Wikipedia articles checked for a 200 response at the time of writing; the main historical claims are marked documented in each scene note and have not had a separate research pass yet.

### 9.2 Era III (The Medieval World, 1000 to 1450 AD) — built

`data/timeline/alexandria/era-3.php` adds 18 authored scenes. It opens on the two leads carried out of Era II: `e3-vault` answers `cairo-vault` and `e3-engines` answers `lost-book` in its first two scenes, and each answer sets facts that later scenes read (a vault opened and catalogued or shared with al-Azhar opens a third option in `e3-knowledge`; a book of engines bought or copied opens third options in `e3-light` and `e3-flood`). At the time Era III was written it was the last playable era; now its end card moves straight into Era IV (see 9.4).

| Measure | Era III now | Target |
| --- | --- | --- |
| Playable authored scenes | 18 | 18 to 25 |
| Turning points | 6: the House of Knowledge (1021), the merchants from the West (1099), the sultan’s madrasa (1171), the flooded fields (1219), the plague at the harbour (1347), the fleet at the mole (1365) | 5 or 6 |
| Discoveries | 11 | 6 or more |
| Choices | 51 | 2 or 3 per scene |
| Big events | all 6 turning points are era-defining: a new centre of knowledge (the House of Knowledge and the optics test), a trade route and a war (the Latin merchants), a dynastic collapse with new institutions (the Ayyubid madrasa and hospital endowments), a war and survival (the flooding of the Delta), a plague and recovery, a sack and survival (the raid of 1365). Each sets facts or institutions that later scenes read, including two `era-enter` rules that read Era II and one `era-end` rule that reads Era III choices | 3 or 4 |
| Leads | the 2 carried from Era II answered in the first two scenes; 8 leads opened in the era (6 new ones answered by choices in Era III, each with different outcomes, and 2 carried toward Eras IV to VI: `press-letter`, `sea-road`); the 2 carried are opened at the last turning point so the end card lists them | 1 or 2 carried |
| Branch-only scenes | `e3-madrasa`, `e3-hospital`, `e3-hall`: exactly one is seen, chosen by the answer to the sultan’s offer. `e3-star` appears only when the light test was shown or a sighting tube built. A run sees 15 or 16 of the 18 authored scenes at most | branch-specific scenes |
| Gated options | 4 options only on some threads: `e3-knowledge.vault` (vault answer), `e3-light.tube` and `e3-flood.engine` (book of engines), `e3-plague.cairo` (a hospital tradition) | a fact changes later options |
| End card | lists both open leads before closing, ends with a “Next, you will see” line tied to `press-letter`; closing it now moves straight into Era IV | three end-card duties (Era IV carries them; see 9.4) |
| Images | 0 new pictures: Era III reuses the 17 register entries already verified (13 bitmaps with 480/960 copies and 4 labelled SVG diagrams) | every image in the register |

A full Era III run takes about 40 to 55 minutes of reading and deciding at a normal pace. Eras I, II and III together take about 130 to 180 minutes (a little over two to three hours) for a single run, and more when the player replays for the branch scenes, the other answers to the leads and the gated options.

Scenes cut: none. Each of the 18 scenes sets a fact or a lead and has 2 or 3 choices with their own outcomes and effects. No saga endings were invented: the five Chapter I endings are unchanged, and Eras V and VI remain outlines.

Closing Era III ends the thread with a record and no chapter ending; the five Alexandria endings keep working as before. The Era III sources are Wikipedia articles checked for a 200 response at the time of writing (one title, “Sack of Alexandria (1365)”, returned 404 and was not used; the sources for that scene are Peter I of Cyprus, Alexandria and the Mamluk Sultanate).

### 9.3 Outline plan for Era VI (not playable)

Era IV and Era V were planned here and are now built (see 9.4 and 9.5). Era VI stays as an outline in `data/timeline/eras.php` until the owner sets the three saga endings and gives the brief. It follows the same data contract and the same depth targets as Eras I to V (18 to 25 authored scenes, 5 or 6 turning points, 6 or more discoveries, 2 or 3 choices per decision, branch-only scenes, leads opened at every turning point and carried forward, an opening that answers the leads carried out of the previous era).

| Era | Span | Theme (existing outline) | Carried leads it would open on | Pull for the next era |
| --- | --- | --- | --- | --- |
| VI The Distant Future | the next two thousand years | Institutions, knowledge and technology after thousands of years of accumulated decisions | `machine-keeper` (who is answerable for what the machine remembers when its makers are gone) and `open-ledger` (who keeps the city’s open ledger true when anyone can copy it) | the saga endings (chosen by the owner) |

Rules kept for the outlined era: no content is written into it until its stage; the era ruler and the Era V end card call it an outline and not playable; Era VI stays about institutions, knowledge and technology only, with no predictions about real named countries; the three saga endings are not invented here.

Changes made against the old Era V outline row: the span (1850 – today) and the list of themes are unchanged. The outline called Era V “The Modern World” with “global powers, industrial and technological competition, new economic systems, modern institutions” and said its carried leads were `steam-road` and `school-charter`, with “one or two leads toward Era VI”. Built, Era V is an invented modern world with no real named countries, as the owner’s rule for the late eras asks: the city, its schools, its companies, its war, its blockade and its charters are fiction, while the technologies (railways, the telegraph, electric light, the computer, the network) are the documented frame and are labelled so in each note. “Global powers” became one invented war and blockade between unnamed powers, and “new political systems” became the city’s school charter. The outline’s “modern institutions” are the district schools, the public examination, the civic polytechnic and the open archive. The outline said one or two leads toward Era VI; Era V carries two: `machine-keeper` and `open-ledger`, both questions about knowledge and institutions in the far future. Six new labelled SVG diagrams were added for this invented world (no photographs are used as pictures of a future scene); the register now lists 10 diagrams, 23 images in all.

### 9.4 Era IV (The Age of Global Transformation, 1450 to 1850 AD) — built

`data/timeline/alexandria/era-4.php` adds 18 authored scenes. It opens on the two leads carried out of Era III: `e4-press` answers `press-letter` and `e4-sea` answers `sea-road` in its first two scenes, and each answer changes what Era IV does next (texts sent or the engine book printed opens the reprint option in `e4-printed`; the pilot given the tables or sailed with opens the southern astronomer in `e4-cape`; keeping the sea-road map instead opens the chart trade in `e4-north`).

| Measure | Era IV now | Target |
| --- | --- | --- |
| Playable authored scenes | 18 | 18 to 25 |
| Turning points | 6: the Cape route (1498), the sultan in Cairo (1517), the merchants of the North (1610), the press in the capital (1727), the commission of scholars (1798), the press at Bulaq (1822) | 5 or 6 |
| Discoveries | 11 | 6 or more |
| Choices | 51 | 2 or 3 per scene |
| Big events | all 6 turning points are era-defining: a sea route that moves trade (the Cape route and the chart), a new empire and its registers (the Ottoman conquest and the land survey), new northern merchants and a new public talk (the consul and the coffee house), a press in the capital (the printed engine plates), a foreign commission and its scholars (the institute and the Rashid stone), a state press and new schools (Bulaq and the schools charter). Each sets facts or institutions that later scenes read, including two `era-enter` rules that read Era III (`e4-enter-engines`, `e4-enter-hospital`) and one `era-end` rule that reads Era IV choices (`e4-end-print`) | 3 or 4 |
| Leads | the 2 carried from Era III answered in the first two scenes; 5 new leads opened in the era at turning points (`cape-charts`, `tax-register`, `northern-consul`, `press-type`, `rosetta-copy`), each answered by choices with different outcomes; 2 opened at the last turning point and carried out: `steam-road`, `school-charter` | 1 or 2 carried |
| Branch-only scenes | `e4-scholars`, `e4-cellar`, `e4-gazette`: exactly one is seen, chosen by the answer to the commission (`e4-institute`). `e4-atlas` appears only when a printing choice was made (Venice, the school’s own script, or the reprinted proofs; not the share of sales). A run sees 15 or 16 of the 18 authored scenes | branch-specific scenes |
| Gated options | 5 options only on some threads: `e4-printed.reprint` (texts or drawings sent), `e4-cape.south` (pilot given the tables or sailed with), `e4-north.charts` (chart copied or taught, or the sea map kept), `e4-type.own` (a printing choice), `e4-bulaq.printers` (the school press or the kept news sheet) | a fact changes later options |
| End card | lists both open leads before closing, ends with “Next, you will see: what the steam engine on the quay will do to the old sea road, and who writes the list that decides who may enter the new schools.” tied to `steam-road`; closing it now moves straight into Era V (see 9.5) | three end-card duties (Era V carries them; see 9.5) |
| Facts and caps | 53 new `e4.*` facts; 210 declared facts in all, so the PHP fact cap in `includes/timeline.php` rose from 192 to 256. The widest end-of-era thread serialises at 20060 bytes (about 20 KB), well under the 64 KB save cap | save and fact caps hold |
| Images | 0 new pictures: Era IV reuses the 17 register entries already verified (13 bitmaps with 480/960 copies and 4 labelled SVG diagrams) | every image in the register |

A full Era IV run takes about 45 to 60 minutes of reading and deciding at a normal pace. Eras I to IV together take about 175 to 240 minutes (about three to four hours) for a single run, and more when the player replays for the branch scenes, the other answers to the leads and the gated options.

Scenes cut: none. Each of the 18 scenes sets a fact or a lead and has 2 or 3 choices with their own outcomes and effects. The five Chapter I endings are unchanged and the three saga endings were not invented. Closing Era IV ends the thread with a record and no chapter ending. Era IV sources are Wikipedia articles checked for a 200 response at the time of writing; `History of printing in the Ottoman Empire` returned 404 and was not used. The historical frame is marked documented in each scene note: the printing press and Venice, Vasco da Gama and the spice trade, the Ottoman conquest of Egypt and Ottoman land registers, the Levant Company and coffee houses, Ibrahim Muteferrika, the Institut d’Égypte and the French campaign, the Rosetta Stone, Muhammad Ali of Egypt and the Bulaq Press, the Suez Canal, the steam engine and the capitulation treaties. People, ships, letters, workshops and clerks inside the scenes are fiction unless the note says otherwise. No separate research pass has been made yet.

### 9.5 Era V (The Modern World, 1850 to today, an invented future) — built

`data/timeline/alexandria/era-5.php` adds 19 authored scenes. It opens on the two leads carried out of Era IV: `e5-road` answers `steam-road` and `e5-list` answers `school-charter` in its first two scenes, and each answer changes what Era V does next (a rail line or company on the road opens the school of locks at the canal; a list written by examination or by the schools office opens the free district-school charter, and a list written by the guilds opens the charter that works with the workshops).

| Measure | Era V now | Target |
| --- | --- | --- |
| Playable authored scenes | 19 | 18 to 25 |
| Turning points | 6: the canal at the isthmus (1869), the city of lamps (1886), the year of the blockade (1917), the right to learn (1949), the thinking machine (1978), the open network (2004) | 5 or 6 |
| Discoveries | 12 | 6 or more |
| Choices | 54 | 2 or 3 per scene |
| Big events | all 6 turning points are era-defining: a waterway that moves trade (the canal and the freight ledger), electric power (the lamps and the meter), a war and blockade (the school in wartime and the coast’s children), a charter for schooling (the right to learn and the printed course), the computer (the thinking machine and the student records), the network (the open network and the open archive). Each sets facts or institutions that later scenes read, including two `era-enter` rules that read Era IV (`e5-enter-press`, `e5-enter-schools`) and one `era-end` rule that reads Era V choices (`e5-end-network`) | 3 or 4 |
| Leads | the 2 carried from Era IV answered in the first two scenes; 6 new leads opened at turning points (`canal-freight`, `power-company`, `war-children`, `school-map`, `machine-records`, `open-archive`), each answered by choices with different outcomes; 2 opened at the last turning point and carried out: `machine-keeper`, `open-ledger` | 1 or 2 carried |
| Branch-only scenes | `e5-catalogue`, `e5-lectures`, `e5-market`: exactly one is seen, chosen by the answer to the open network (`e5-net`). `e5-polytechnic` appears only after a school, exam or wire choice (not after the maps sale, the private company, the harbour board or a leased wire). A run sees 16 or 17 of the 19 authored scenes | branch-specific scenes |
| Gated options | 7 options only on some threads: `e5-canal.locks` (rail line or company on the road), `e5-lamp.school` (operators taught), `e5-war.hostel` (labs, evening school or open library), `e5-charter.free` (list by examination or office), `e5-charter.work` (list by guilds), `e5-machine.lab` (labs, evening school or open library), `e5-net.lab` (research lab or shared city machine) | a fact changes later options |
| End card | lists both open leads before closing, ends with “Next, you will see: who answers for what the machine remembers when its makers are gone, and who keeps the city’s open ledger true when anyone can copy it.” tied to `machine-keeper`; after closing it names Era VI as an outline for a later stage (“Era VI is an outline … Era VI: The Distant Future. It is not playable yet. These open leads wait for it.”), and offers no Continue. The thread note reads “Era VI is an outline for a later stage. This thread is complete and saved.” | three end-card duties |
| Facts and caps | 54 new `e5.*` facts; 264 declared facts in all, so the PHP fact cap in `includes/timeline.php` rose from 256 to 320 (measured reason: 264 declared facts with five eras, and 320 leaves room for one more era at the same size). The widest end-of-era thread serialises at 24403 bytes (about 24 KB), well under the 64 KB save cap | save and fact caps hold |
| Images | 6 new labelled SVG diagrams for the invented modern world: `diagram-canal-lock`, `diagram-telegraph`, `diagram-lamp`, `diagram-list`, `diagram-machine`, `diagram-network` (register: 10 diagrams, 23 images in all). The other Era V pictures reuse the existing verified register entries | every image in the register |

A full Era V run takes about 50 to 65 minutes of reading and deciding at a normal pace. Eras I to V together take about 225 to 300 minutes (about four to five hours) for a single run, and more when the player replays for the branch scenes, the other answers to the leads and the gated options.

Scenes cut: none. Each of the 19 scenes sets a fact or a lead and has 2 or 3 choices with their own outcomes and effects. The five Chapter I endings are unchanged and the three saga endings were not invented. Closing Era V ends the thread with a record and no chapter ending. Owner’s rule for the late eras kept: Era V is an invented modern world about institutions, knowledge and technology, and names no real country. Every scene note says what is fiction and what is documented. Era V sources are Wikipedia articles checked for a 200 response at the time of writing; `Refugee education` returned 404 and was not used. No separate research pass has been made yet.
