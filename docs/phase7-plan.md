# WHAT IF? — Phase 7: The Living History Project

Status: architecture and Stages 1, 2 (existing chapter), 3, 4, 5 (depth content) and 6 (tests) are built on `main`. **Eras I, II, III, IV, V and VI, the finale and 28 new real pictures are written, tested and live.** Phase 7 is complete. See section 9 for the Stage 5 record and numbers, section 9.7 for the finale and section 9.8 for the pictures.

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
| 1 Research and architecture | Done | This plan, `docs/content-policy.md`, `docs/image-register.md` + `data/image-register.php`, `data/timeline/eras.php` (6 eras: I to VI live), `data/timeline/alexandria/legacy.php`, `includes/timeline.php`, data validator `tools/qa/phase7-data.php` |
| 2 Visual upgrade | Done, extended in section 9.8 | One picture per choice (8 choices: 4 verified public-domain pictures, 4 labelled custom SVG diagrams); 480 px and 960 px display copies for every bitmap; image register with source, maker, date, licence, licence URL, verified date and rating; hero and plates use `srcset` with width and height; credits read from the register; `assets/css/timeline.css`. Section 9.8 adds 28 real open-access pictures (41 real pictures and 19 project diagrams in all, 60 images) for the finale, Era VI, Era V and three earlier scenes |
| 3 Mandatory events | Done (engine + marker + tests) | `turning`, `discovery`, `chapter-end` scene kinds; engine gate `canSkip()` / `choose()` / `acknowledge()` / `skip()`; "Turning point" badge and note on mandatory decisions. Eras II to VI use both kinds. |
| 4 Timeline engine and persistence | Done | Pure engine `assets/js/timeline.js` (`window.WhatifTimeline`), legacy migration, saved threads in the browser (`whatif.threads.v1`, `whatif.thread.<id>`), 12-thread cap, 64 KB cap, `api/threads.php` + `threads` table, replay keeps old threads, resume, delete, erase nothing, era ruler, "Continue into the next era" button that appears only when a later live era has scenes |
| 5 Alexandria expansion | **Eras I to VI and the finale done (Phase 7 content complete)** | Era I: 22 playable scenes (4 chapter opening + 18 authored), 10 turning points, 11 discoveries, 53 choices, 9 leads (7 answered, 2 carried into Era II). Era II: 18 authored scenes, 6 turning points, 11 discoveries, 48 choices, 7 new leads (5 answered in Era II, 2 carried into Era III; it answers the 2 carried out of Era I in its first scenes). Era III: 18 authored scenes, 6 turning points, 11 discoveries, 51 choices, 8 leads (6 new answered in it, 2 carried into Era IV: `press-letter`, `sea-road`), and it answers the 2 carried out of Era II in its first scenes. Era IV: 18 authored scenes, 6 turning points, 11 discoveries, 51 choices; it answers the 2 carried out of Era III in its first two scenes, opens 5 new leads and answers them, and carries 2 leads out: `steam-road`, `school-charter`. Era V: 19 authored scenes, 6 turning points, 12 discoveries, 54 choices; it answers the 2 carried out of Era IV in its first two scenes, opens 8 leads (6 new ones answered in Era V, 2 carried out: `machine-keeper`, `open-ledger`), and is an invented modern world with no real named countries. Era VI: 19 authored scenes, 6 turning points, 12 discoveries, 54 choices; it answers the 2 carried out of Era V in its first two scenes, opens 8 leads (5 new ones answered in Era VI, 3 left open on purpose for the three saga endings: `last-choice`, `human-thread`, `machine-limit`), and is an invented far future with no real named countries. 6 new labelled SVG diagrams added for Era VI (register has 16 diagrams, 29 images). 54 new `e6.*` facts (316 declared in all, so the fact cap stays at 320). Engine leads system, era ledger, era end card, full runs through all six eras tested in the browser. **Finale (the three saga endings):** three routes (good, middle, bad), 12 scenes (4 per route: 3 playable scenes with choices and 1 end card), 27 choices, 30 new `fn.*` facts (346 declared in all, so the fact cap rose from 320 to 360); each ending is picked by a rule that reads the thread (section 9.7); 3 new labelled SVG diagrams (register has 19 diagrams, 32 images). Era VI's last card now offers Continue into the finale: The Last Choice. See section 9. |
| 6 Testing | Done for the built work | See section 7 |

## 3. What is not built, and why

- **The three saga endings**: built (section 9.7). Era VI's last card now offers Continue into the finale: The Last Choice. The finale has three routes (The Open Thread, The Kept Thread, The Closed Record), 12 scenes and 27 choices, and answers `last-choice`, `human-thread` and `machine-limit`.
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
                                         status, blurb, next)
data/timeline/<slug>/legacy.php          Chapter I scenes, scene-scoped choice ids, effects, ending seeds
data/timeline/<slug>/<eraId>.php         authored era (Stage 5): returns ['scenes' => [...], 'rules' => [...]]
data/timeline/<slug>/finale.php           the finale: returns ['finale' => [...routes, tieBreak], 'scenes' => [...], 'rules' => []]
```

A new era needs one row in `eras.php` (status `live`), one scene file, and facts or variables declared in `eras.php`. No template, engine, endpoint or schema change. The finale is not a seventh era: it is a `finale` block in the pack (`id`, `numeral: 'Finale'`, `title: 'The Last Choice'`, `span`, `blurb`, `tieBreak`, `routes[]` with `id`, `outcome`, `label`, `title`, `tagline`, `summary`, `when`, `facts`), and its 12 scenes are appended to `pack.scenes` with `eraId: 'finale'` after `e6-ledger`.

### 4.2 Scene

```
id, eraId, kind ('turning' | 'discovery' | 'chapter-end'), year, yearShort, yearNum,
title, place, realm, mood, beats[], note, deeper[], sources[{t,u}], plate (register id),
choices[], condition? {fact|lead|leadResolved|var|all|any|not}, effects?, card? {next, lead, final?}
```
Authored scenes use `note` (documented history and what is fiction), `deeper[]`, `sources[]`, `plate` (register id) and string beats; Chapter I keeps its old `reality{}` / `examine` shape. `card.final` is used only by the last card of Era VI (`e6-ledger`): it says the story stands at its last choice and invites the finale. When the player closes that card, the engine offers Continue into the finale: The Last Choice. Finale end cards use `card.closing` (the closing line of the ending) and have no `next`, `lead` or `final`. All six eras are live, so no outline era remains.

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

- Finale: the last card of Era VI leaves `last-choice`, `human-thread` and `machine-limit` open. `continueEra()` calls `enterFinale()`: the rule reads the thread and sets one route fact (`fn.route_good`, `fn.route_middle` or `fn.route_bad`), which opens that route's first scene. Each playable finale scene resolves one of the three leads with an outcome chosen by the player; the finale end card carries a default resolution for any lead still open, and closing it ends the thread with `endingId` set to `finale-good`, `finale-middle` or `finale-bad` and no open leads.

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
Old saves without `leads` stay valid; `leads` is optional on load and is always written by the engine. The server checks lead ids, lengths, status and scene/era names. A finished finale thread has `eraId: 'finale'` and `endingId` one of `finale-good`, `finale-middle`, `finale-bad`.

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
- After a chapter ending, "Continue into Era I: The Ancient World" is shown: Era I holds Chapter I as its opening and then its own authored scenes (`nextStep()` returns the same era when it has authored scenes; `nextEra()` still means the next later live era). Closing an era end card moves straight into the next live era: Era I into Era II, Era II into Era III, Era III into Era IV, Era IV into Era V and Era V into Era VI, and each Continue label names the era. Closing the Era VI card ends Era VI with no chapter ending and shows its `final` line, the three open leads and a Continue button labelled "Continue into the finale: The Last Choice". That Continue enters the finale on the route the rule picked. Closing the finale end card ends the thread with `endingId` recorded and offers only "Begin a new thread at Chapter I" and "Back to the timeline".

## 7. Tests and checks

Existing suites must keep passing: `test-backend.php` 38, `test-backend-db.php` 97, `phase6-1-csrf.mjs` 37 + 7, `phase5-browser.mjs` 49 + 48, `phase6-a11y.mjs` 27, `phase6-audio.mjs` 37. New checks:

| Check | What it covers |
| --- | --- |
| `tools/qa/phase7-data.php` (2799 checks) | Register fields, verified dates, ratings, files, sizes, variants and size caps; every choice picture registered; facts and variables declared; 16 paths and 5 endings; docs list every image; rules use declared facts and vars; 19 diagrams; all six eras live, none outlined; declared facts fit the 360 fact cap; pictures (section 9.8): 41 real pictures and 19 diagrams, allowed licence names, licence URL, source URL that answers (HTTP 200 check), alt text, credit, note, crop, rating, both variant files with their size budgets, every new picture used, every scene plate and choice image in the register; the history pass (section 9.9): every authored note in Eras II, III and IV starts with the required prefix, has a titled source, and all 69 era source URLs answer HTTP 2xx; the finale: three routes, 12 scenes, notes start "Fiction:", plates and pictures registered, choice and route facts declared, the server clean check accepts a playing and a finished finale thread and refuses unknown scenes and endings |
| `tools/qa/phase7-timeline.mjs` (77 checks) | Mandatory gate (`skip` and `acknowledge` refuse a turning scene, `canAdvance` false before a decision); 16 legacy paths and 5 endings; legacy migration; era continuation with a fixture era; consequence by named fact and variable threshold; save and resume round trip, corrupt and unknown names refused, 64 KB cap; 12-thread limit; all six eras live, none outlined; Era VI has scenes and is the last live era; the finale: nextStep at the Era VI card returns the finale descriptor, nextEra is still null, continueEra enters the route the rule picks (good, middle, bad), the rule and its tie-break, play to the end sets the ending, no next step and no open lead after it, save and resume under the cap |
| `tools/qa/phase7-content.mjs` (5420 checks) | Real content through the real engine with a memoised depth-first search from all 16 chapter endings, through every live era to the end: per-era counts (scenes 18 to 25, turning points, discoveries, leads); data validity (ids, declared facts and vars, registered images, choice labels and outcomes, notes and sources); every turn opens a lead; a lead resolves with different outcomes on different choices; a resolved lead unlocks a new option; a fact from an earlier scene changes the options offered later; each era end card names a lead open on the thread; the Era I to II, II to III, III to IV, IV to V and V to VI carries (carried leads kept open and picking the opening scenes); the Era II, III, IV, V and VI three-way branches exclude each other; the Era III to VI gated options; Era V and Era VI name no real country; most leads opened in each era are answered there and at most two move on (three in Era VI, left on purpose for the saga endings); no single run sees every scene (94 to 99 of 110 authored scenes across the six eras); no dead ends; every run ends cleanly; Era VI leaves exactly three open leads (`last-choice`, `human-thread`, `machine-limit`) and its card is the only one with a `final` line, naming the three endings and inviting the finale; the finale: rules per ending tested on synthetic threads, tie-break tested both ways, 44 answered leads at the last card, gated finale options, 240 fixed-seed full runs from Chapter I to the last card (middle 181, good 31, bad 28) each entering the route the rule picked, exhaustive finale play from one end per route (96 paths, all 12 scenes reached, no dead end, each ending reached by its own rule), the three last leads paid off with three or more outcomes each, no new lead opened in the finale, save and resume round trip; the widest six-era thread with the finale fits well under the 64 KB save cap (29293 bytes); declared facts fit the 360 fact cap (346) |
| `tools/test-threads.php` (4 checks no DB, 24 checks with MariaDB) | CSRF first, anonymous refusal, save, update, list, round trip, injected field dropped, invalid fact / era / choice refused, out-of-range variable clamped, oversize body 413, other user cannot read, overwrite or delete, delete, 12-thread cap 409 |
| `tools/qa/phase7-browser.mjs` (120 checks PHP, 124 static) | Era ruler, turning marker and note, 8 choice pictures loaded with `srcset`, alt, width and height, diagram captions, ending, thread list, replay keeps old thread, reload resume, select and delete thread, old v1 migration, corrupt save ignored, 12-thread refusal note, phone layout and 480 px copies, static mode with zero PHP requests; a full run through Eras I to VI in one sitting: chapter ending, Era I opening, corpus and leads, closing into Era II on teachers-students, answering both carried leads, Era II end card, closing into Era III on cairo-vault, answering both carried leads, Era III end card with two open leads and its next line, closing into Era IV on press-letter, answering both carried leads, Era IV end card with two open leads and its next line, closing into Era V on steam-road, answering both carried leads, Era V end card with two open leads and its next line, closing into Era VI on machine-keeper, answering both carried leads, Era VI end card with three open leads and its next line, close to the last-choice line naming the finale, Continue into the finale: The Last Choice on the card and in the thread bar, the thread note, reload back to the Era VI card with Continue still there, entering the finale on the route the rule picked, playing it to its end card, the card's stamp, title, closing line, thread summary with the three last questions answered, no Continue, closing it to record the ending, both ways out (Begin a new thread at Chapter I, Back to the timeline) and the thread note naming the finale, reload keeping it, and a fresh thread from the replay button |

Run: see `docs/qa-phase7.md` and `docs/qa-phase7-content.md`.

## 8. What is next

1. A history research pass over the Era II, III and IV notes and sources.
2. A human look at Eras V, VI and the finale on a phone: the new real pictures, the finale end cards and the Continue from the Era VI card.
3. No further content is planned for Phase 7. The five Chapter I endings stay unchanged.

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

Scenes cut: none. Each of the 18 scenes sets a fact or a lead and has 2 or 3 choices with their own outcomes and effects. No saga endings were invented: the five Chapter I endings are unchanged. At the time of writing Eras V and VI were still outlines; both are now built (see 9.5 and 9.6).

Closing Era III ends the thread with a record and no chapter ending; the five Alexandria endings keep working as before. The Era III sources are Wikipedia articles checked for a 200 response at the time of writing (one title, “Sack of Alexandria (1365)”, returned 404 and was not used; the sources for that scene are Peter I of Cyprus, Alexandria and the Mamluk Sultanate).

### 9.3 Era VI (The Distant Future, 2026 to 4026, an invented far future) — built from the outline

The outline for Era VI was agreed before this stage: name “The Distant Future”, span the next two thousand years, theme “institutions, knowledge and technology after thousands of years of accumulated decisions”, opening on the two leads carried out of Era V (`machine-keeper` and `open-ledger`), and a pull toward the three saga endings (chosen by the owner, not invented here). The rule for the outlined era was kept: Era VI is about institutions, knowledge and technology only and names no real country. The era is now live, and the three saga endings are built as the finale (see 9.6 for the Era VI numbers and 9.7 for the finale).

Changes against the outline, and why:

- **The outline was a table row; the built era is 19 authored scenes on a chronological span.** The span (2026 – 4026) and the theme are unchanged. Three scenes were added beyond the outline sketch where a real choice and consequence existed: “The Old Charter” (2450), “The Book of Edits” (3150) and the closing “The Last Reading” (4024) which opens the three final leads. No scene was cut for lack of a choice or consequence.
- **The outline carried the two leads straight to the saga endings; built, Era VI answers both early and leaves three questions open at the end.** A single carried lead was not enough for three endings, so the last turning point opens three leads on purpose: `last-choice`, `human-thread` and `machine-limit`. They are the questions the three endings answer. The two leads from Era V are answered in the first two scenes (`e6-keeper`, `e6-open`) and each answer changes later options.
- **The outline had no end-card wording; the last card now has a `final` line.** It says the story stands at its last choice, names the three endings plainly (one good outcome, one middle outcome, one bad outcome where humanity ends) and, since the finale was built, invites the player to continue into it (section 9.7 changed the line from "not built yet" to the Continue button). A new optional `card.final` field carries that line; `scenario.js` shows it in place of the outline note and the thread note says the story stands at its last choice.
- **The outline assumed a further fact-cap raise; none was needed.** 54 new `e6.*` facts bring the declared total to 316, under the existing cap of 320 (the cap stays 320). The 64 KB save cap is unchanged; the widest end-of-era thread with six eras is 28692 bytes (about 28 KB).
- **The outline named no pictures; six new labelled SVG diagrams were added** for this invented far future: `diagram-keeper`, `diagram-open-ledger`, `diagram-light`, `diagram-water`, `diagram-stars`, `diagram-memory`. No AI images, and no photograph is used as a picture of a future scene. The register now lists 16 diagrams, 29 images in all.
- **The “fiction” label was made explicit.** Every Era VI scene note starts “Fiction:” and says the scene is set in an invented far future with no real named countries and that there is no documented history behind it; the sources given are general reading on the technologies named (fusion power, gene editing, artificial intelligence and the like). The no-country-name content check now scans Era V and Era VI text, and the data check scans the Era VI blurb.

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
| End card | lists both open leads before closing, ends with “Next, you will see: who answers for what the machine remembers when its makers are gone, and who keeps the city’s open ledger true when anyone can copy it.” tied to `machine-keeper`; closing it now moves straight into Era VI on its first scene (see 9.6). When Era V was written, Era VI was an outline and the card said so; that wording is retired | three end-card duties (Era VI carries them; see 9.6) |
| Facts and caps | 54 new `e5.*` facts; 264 declared facts in all, so the PHP fact cap in `includes/timeline.php` rose from 256 to 320 (measured reason: 264 declared facts with five eras, and 320 leaves room for one more era at the same size). The widest end-of-era thread serialises at 24403 bytes (about 24 KB), well under the 64 KB save cap | save and fact caps hold |
| Images | 6 new labelled SVG diagrams for the invented modern world: `diagram-canal-lock`, `diagram-telegraph`, `diagram-lamp`, `diagram-list`, `diagram-machine`, `diagram-network` (register: 10 diagrams, 23 images in all). The other Era V pictures reuse the existing verified register entries | every image in the register |

A full Era V run takes about 50 to 65 minutes of reading and deciding at a normal pace. Eras I to V together take about 225 to 300 minutes (about four to five hours) for a single run, and more when the player replays for the branch scenes, the other answers to the leads and the gated options.

Scenes cut: none. Each of the 19 scenes sets a fact or a lead and has 2 or 3 choices with their own outcomes and effects. The five Chapter I endings are unchanged and the three saga endings were not invented. Closing Era V ends the thread with a record and no chapter ending. Owner’s rule for the late eras kept: Era V is an invented modern world about institutions, knowledge and technology, and names no real country. Every scene note says what is fiction and what is documented. Era V sources are Wikipedia articles checked for a 200 response at the time of writing; `Refugee education` returned 404 and was not used. No separate research pass has been made yet.

### 9.6 Era VI (The Distant Future, 2026 to 4026, an invented far future) — built

`data/timeline/alexandria/era-6.php` adds 19 authored scenes. It opens on the two leads carried out of Era V: `e6-keeper` answers `machine-keeper` and `e6-open` answers `open-ledger` in its first two scenes, and each answer changes what Era VI does next (a keeper trained, sworn or open opens the school of readers in `e6-mind` and the lottery in `e6-stars`; witnesses, a sealed stamp or a public copy open the school-run plant in `e6-light`). It is the last era: the three saga endings follow as the finale (section 9.7).

| Measure | Era VI now | Target |
| --- | --- | --- |
| Playable authored scenes | 19 | 18 to 25 |
| Turning points | 6: the light that never burns out (2088), the machine that writes back (2180), the long dry years (2320), the first settlement off the planet (2600), the long memory (2900), the last reading (4024) | 5 or 6 |
| Discoveries | 12 | 6 or more |
| Choices | 54 (3 per playable scene) | 2 or 3 per scene |
| Big events | all 6 turning points are era-defining: the ring plant and who shares its power (2088), the machine that writes reasons and who limits it (2180), the long dry years and the water ledger (2320), the first settlement off the planet and its law (2600), the thousand-year record and who may inspect the machine’s memory (2900), the last reading that opens the three final leads (4024). Each sets facts that later scenes read, plus two `era-enter` rules that read Era V facts (`e6-enter-open`, `e6-enter-machine`) and one `era-end` rule that reads Era VI choices (`e6-end-school`) | 3 or 4 |
| Leads | the 2 carried from Era V answered in the first two scenes, each with a different outcome per choice; 8 leads opened in the era: 5 answered in Era VI by choices with different outcomes (`power-share`, `mind-limit`, `water-share`, `star-law`, `memory-trust`); 3 opened at the last turning point and left open on purpose for the saga endings: `last-choice`, `human-thread`, `machine-limit` | 2 or 3 left open at the end |
| Branch-only scenes | `e6-readers`, `e6-trustees`, `e6-openhall`: exactly one is seen, chosen by the answer in `e6-memory` (the keeper’s oath, the public trust or every record opened). A run sees 17 of the 19 authored scenes | branch-specific scenes |
| Gated options | 6 options only on some threads: `e6-light.school` (an open witness, stamp, copy or keeper answer), `e6-mind.readers` (a keeper trained, sworn or open), `e6-drought.desalt` (the cure open or kept in the school lab), `e6-stars.lottery` (a keeper open, volunteer witness or public copy), `e6-memory.trust` (a keeper, machine reader, reader’s bench or witness), `e6-threshold.school` (a book of edits choice) | a fact changes later options |
| End card | `e6-ledger` lists the three open leads (`last-choice`, `human-thread`, `machine-limit`), ends with “Next, you will see: will humanity keep the thread, change it, or end it, and what the living will still decide for themselves.” tied to `human-thread`, and carries the only `card.final` line in the pack: “The story now stands at its last choice. Continue into the finale: three endings wait there, a good outcome, a middle outcome, and a bad outcome where humanity ends.” Since the finale was built, closing the card shows Continue into the finale: The Last Choice (section 9.7). The five Chapter I endings are unchanged | three end-card duties |
| Facts and caps | 54 new `e6.*` facts; 316 declared facts in all, under the existing cap of 320, so no cap raise was needed. The widest end-of-era thread with six eras serialises at 28692 bytes (about 28 KB), well under the 64 KB save cap. (The finale later added 30 facts and raised the fact cap 320 to 360; the cap stays 360. See 9.7.) | save and fact caps hold |
| Images | 6 new labelled SVG diagrams for the invented far future: `diagram-keeper`, `diagram-open-ledger`, `diagram-light`, `diagram-water`, `diagram-stars`, `diagram-memory` (register: 16 diagrams, 29 images in all). The other Era VI pictures reuse the existing verified register entries | every image in the register |

A full Era VI run takes about 50 to 65 minutes of reading and deciding at a normal pace. **Eras I to VI together take about 275 to 370 minutes (about four and a half to six hours) for one full run**, and more when the player replays for the branch scenes, the other answers to the leads and the gated options. With the finale, one full run of Eras I to VI and the finale takes about 285 to 385 minutes (about four and three quarter to six and a half hours).

Scenes cut: none. Each of the 19 scenes sets a fact or a lead and has 2 or 3 choices with their own outcomes and effects. Owner’s rule for the late eras kept: Era VI is an invented far future about institutions, knowledge and technology, and names no real country; every scene note starts “Fiction:” and labels the fiction plainly, and the no-country-name test covers Era V and Era VI text. Era VI sources are Wikipedia articles checked for a 200 response at the time of writing (Fusion power, Desalination, Space settlement, Gene editing, Gene therapy, Open data, Audit, Ombudsman, Commons, Water scarcity, Climate change adaptation, Institutional memory, AI alignment, Digital preservation, Artificial intelligence, Large language model, Public trust); they are general reading on the technologies named, not claims about history. Difficult events (drought, inherited illness, the end of humanity named on the last card) are shown through gauges, forms, books and records only, with restraint and no horror. The bad ending is named as what comes next; it is shown with restraint in the finale (see 9.7).
### 9.7 The finale: the three saga endings — built

`data/timeline/alexandria/finale.php` holds the finale. It is not a seventh era and adds no row to `pack.eras`: it is a `finale` block in the pack (`id: 'finale'`, `numeral: 'Finale'`, `title: 'The Last Choice'`, `span: '2026 – 4049'`, `blurb`, `tieBreak`, `routes[]`), and its 12 scenes are appended to `pack.scenes` with `eraId: 'finale'` after `e6-ledger`. The five Chapter I endings are unchanged; `pack.endings` still has 5 entries.

**How the ending is picked.** When the player closes the Era VI card, `continueEra()` calls `enterFinale()`. It reads the thread (facts, variables, leads and the answered-lead count) and evaluates three routes in array order: `finale-good`, `finale-bad`, `finale-middle`. The first route whose `when` holds is the route; it sets that route's fact and opens its first scene. The rules in the data (all conditions are `all` unless marked `any`):

- **Good route, `finale-good`, outcome good, "The Open Thread", fact `fn.route_good`.** All of:
  - `any` of `e6.keeper_open`, `e6.open_witness`, `e6.open_copy`, `e6.mindkeep_open`;
  - `any` of `e6.memory_open`, `e6.readers_public`, `e6.openhall_lot`, `e6.trustees_public`;
  - `any` of `e6.water_household`, `e6.power_free`, `e6.edit_clinic`;
  - `any` of `e6.charter_code`, `e6.threshold_reading`, `e6.threshold_vote`;
  - `any` of `e5.records_open`, `e5.records_shared`, `e5.lectures_free`, `e5.catalogue_open`;
  - `any` of `e4.press_texts`, `e4.press_drawings`, `e4.bulaq_handed`, `e4.bulaq_branch`, `e4.type_own`, `e4.catalogue_printed`, `e4.atlas_taught`;
  - `var technology gte 44`;
  - `var stability gte 43`;
  - `lead last-choice` (the lead is on the thread).
- **Bad route, `finale-bad`, outcome bad, "The Closed Record", fact `fn.route_bad`.** All of:
  - `any` of `e6.memory_oath`, `e6.keeper_office`, `e6.open_stamp`;
  - `any` of `e6.readers_school`, `e6.trustees_city`, `e6.openhall_school`, `e6.trustees_school`;
  - `any` of `e6.charter_keep`, `e6.threshold_school`, `e6.starlaw_home`, `e6.edit_slow`;
  - `var trade lt 50`;
  - `lead human-thread`.
- **Middle route, `finale-middle`, outcome middle, "The Kept Thread", fact `fn.route_middle`.** All of: `lead machine-limit`; `not [ the good rule, the bad rule ]`. In other words the default when neither the good nor the bad route matches. A middle run can never silently get the good ending: the good rule must hold in full.
- **Tie-break (`finale.tieBreak = {answered: 44, preferMore: 'finale-good', preferFewer: 'finale-bad'}`).** If a thread matches both the good and the bad rules, the route with the fewer side wins by the answered-lead count: fewer than 44 answered leads takes `finale-bad`, 44 or more takes `finale-good`. Care is rewarded. In the real game every full run reaches the last card with exactly 44 answered leads and 3 open leads (measured over 240 full runs of the content test), so the tie-break goes to the good route whenever both rules hold. The tie-break is tested directly on synthetic threads both ways, and the unit tests on the rules are in `tools/qa/phase7-timeline.mjs` and `tools/qa/phase7-content.mjs`.

**The scenes.** Each route is 4 scenes: 3 playable scenes (two turning points and one discovery) and one end card. 12 scenes and 27 choices in all, 3 choices per playable scene. Every choice sets an `fn.*` fact and each route's turning scenes resolve one of the three last leads with an outcome that differs by choice.

| Ending | Scenes | Choices | Turning points | Discoveries | End card | Lead resolved |
| --- | --- | --- | --- | --- | --- | --- |
| Good, The Open Thread (`finale-good`) | 4 (3 playable + card) | 9 | 2: The Morning After the Reading (4026), The Thread Goes On (4039) | 1: The Price of the Open Door (4033) | `fn-good-end` (4040), plate `diagram-finale-open` | `last-choice` at the first, `human-thread` at the second, `machine-limit` at the third |
| Middle, The Kept Thread (`finale-middle`) | 4 (3 playable + card) | 9 | 2: What Was Kept (4026), The Thread Held (4050) | 1: What Was Lost (4035) | `fn-mid-end` (4051), plate `diagram-finale-kept` | `last-choice` at the first, `human-thread` at the second, `machine-limit` at the third |
| Bad, The Closed Record (`finale-bad`) | 4 (3 playable + card) | 9 | 2: The Quiet Hall (4026), The Last Reader (4046) | 1: Fewer Hands (4031) | `fn-bad-end` (4049), plate `diagram-finale-closed` | `last-choice` at the first, `human-thread` at the second, `machine-limit` at the third |

- **Gated finale options** (a fact from Era VI opens a third option): `fn-good-cost.slow` (an open keeper, machine readers or a reader's bench), `fn-good-thread.ship` (a stars college, compact or lottery), `fn-mid-thread.open` (an open hall lot, open memory, machine readers or an edit clinic).
- **Good ending costs something chosen earlier and names it.** "The Price of the Open Door" names the cost the thread chose: wages, a bench, or slower care. Its closing line: "The city kept the thread and paid for it. The school's work is read as it is made, and the record lies open to every hand."
- **Middle ending is honest about kept and lost.** "What Was Kept" and "What Was Lost" name both, and the closing line says: "The thread was kept, not finished. Much was carried on, the school, the machine and the record, and some things were left behind."
- **Bad ending ends humanity with restraint.** No gore, no horror, no named dead: an empty hall, fewer hands each year, an unfinished entry and the last reader. Closing line: "Humanity ended quietly: fewer hands each year, until there were none. The record is kept, the rooms are quiet, and no one is left to read them." Age rating stays G.
- **Every note starts "Fiction:".** The no-country-name content test scans all finale text (beats, notes, deeper, outcomes, choice labels and hints, card lines, route metadata and the finale blurb).
- **Every scene sets or pays off a named fact or lead.** No scene was cut for filler: each of the 9 playable finale scenes has 2 or 3 choices, each choice sets a fact, and each route pays off all three last leads.
- **End card** (`finaleCardHtml` in `assets/js/scenario.js`): route stamp and label, ending title, closing line, tagline, thread summary (route line, finale choices, the three last questions with their outcomes, leads answered and open). Before closing it has one button, "Close the finale and read the record". After closing it has "Begin a new thread at Chapter I" (`data-action="replay"`) and "Back to the timeline" (`a[href="#eraPanel"]`), and no Continue. Closing sets `endingId` to the route id, `eraId` stays `finale`, 0 open leads. The card survives reload. The thread note reads "This thread is complete and saved. Its finale: <label>, <title>."
- **Era VI last card**: `card.final` now reads "The story now stands at its last choice. Continue into the finale: three endings wait there, a good outcome, a middle outcome, and a bad outcome where humanity ends." Closing it shows Continue into the finale: The Last Choice (`data-era-next` and the thread Continue button) and the thread note "This thread is saved. Continue into the finale: The Last Choice." The card and its Continue survive reload.

| Measure | Finale now |
| --- | --- |
| Routes | 3: good, bad, middle (array order; middle is the default) |
| Scenes | 12 (4 per route: 3 playable + 1 end card); none is a chapter and none is in `pack.eras` |
| Choices | 27 (9 per route, 3 per playable scene) |
| Facts | 30 new `fn.*` facts (27 choice facts + 3 route facts `fn.route_good`, `fn.route_bad`, `fn.route_middle`); 346 declared in all |
| Fact cap | raised from 320 to 360 in `includes/timeline.php` (measured reason: 346 declared facts; 360 keeps the same 14-fact margin the six-era cap had) |
| Save cap | unchanged at 65536 bytes. Widest six-era thread with the finale: 29293 bytes; widest end-of-era thread with six eras: 28694 bytes |
| Images | 3 new labelled SVG diagrams: `finale-open.svg` (`diagram-finale-open`), `finale-kept.svg` (`diagram-finale-kept`), `finale-closed.svg` (`diagram-finale-closed`). Register: 19 diagrams, 32 images in all. `docs/image-register.md` regenerated. No AI images, no new bitmaps |
| Route distribution (240 fixed-seed full runs of the content test) | middle 181 (75%), good 31 (13%), bad 28 (12%). The middle ending is the most likely one; good and bad are reachable and neither is the common case |
| Test totals | content 5420, data 885, timeline 77, browser 120 PHP + 124 static. See `docs/qa-phase7-content.md` |

Play time: the finale takes about 10 to 15 minutes (4 scenes, 3 choices). **Eras I to VI and the finale together take about 285 to 385 minutes (about four and three quarter to six and a half hours) for one full run**, and more when the player replays to reach the other endings.

Changes to tests for the finale, in brief: content suite adds the finale block and changes the old "Era VI offers no Continue" check to "offers the finale"; the Era end cards check now excludes finale cards; the fact cap checks read 360; timeline and data suites add the finale checks listed in section 7; browser suite replaces the old last-card block (no Continue, "not built yet") with the Continue into the finale, the full finale play, the end card, replay and reload checks. No test was removed or weakened. Bugs fixed during the build: the content suite's memoised era search collapsed threads that differed only in facts the finale rule reads, so the route distribution is measured on 240 fixed-seed full runs instead; the engine test fixtures needed full lead objects and every variable for the save round-trip check; the finale card shows one lead still open until it is closed (the card's own default resolves it). Nothing else failed on the first full run.


### 9.8 The pictures: 28 new real pictures

Twenty-eight real pictures from open-access collections were added. All 28 were verified on 26 December 2026, in addition to the 13 real pictures already in the register. The register now lists **41 real pictures and 19 project diagrams (60 images in all)**. No scene text, choice label, rule or ending was changed: only the `plate` of 26 scenes and the `image` of two choices changed.

**Where they went.**

| Where | Pictures | Ids (scene or choice they now illustrate) |
| --- | --- | --- |
| Finale, good ending ("The Open Thread") | 3 | `fin-reading-room` (plate, `fn-good-morning`), `fin-reading-tables` (choice image, `fn-good-morning.readers`), `fin-ledger-page` (plate, `fn-good-thread`) |
| Finale, middle ending ("The Kept Thread") | 2 | `fin-compact-shelving` (plate, `fn-mid-kept`), `fin-waterworks` (plate, `fn-mid-lost`) |
| Finale, bad ending ("The Closed Record") | 2 | `fin-abandoned-hall` (plate, `fn-bad-quiet`), `fin-empty-classroom` (plate, `fn-bad-fewer`) |
| Era VI | 9 | `e6-fusion` (`e6-light`), `e6-solar-farm` (`e6-power`), `e6-server-hall` (`e6-mind`), `e6-seed-vault` (`e6-drought`), `e6-water-engine` (`e6-watershare`), `e6-radio-telescope` (`e6-stars`), `e6-earth-orbit` (choice image, `e6-stars.lottery`), `e6-book-stacks` (`e6-memory`), `e6-gene-lab` (`e6-edit`) |
| Era V | 8 | `e5-beam-engine` (`e5-road`), `e5-telegraph` (`e5-wire`), `e5-suez` (`e5-canal`), `e5-newspaper-press` (`e5-freight`), `e5-turbine-generator` (`e5-lamp`), `e5-classroom` (`e5-charter`), `e5-eniac` (`e5-machine`), `e5-card-catalogue` (`e5-net`) |
| Era IV | 1 | `e4-bulaq-book` (plate, `e4-bulaq`) |
| Era III | 2 | `e3-biruni-moon` (plate, `e3-star`), `e3-jazari-clock` (plate, `e3-engines`) |
| Era II | 1 | `e2-paper-quran` (plate, `e2-paper`) |

**What each picture shows, and the honesty rule.** Every picture shows a real object, place, document or building that the scene talks about: a public reading room, a research room with readers, a 15th-century ledger page, mobile library shelving, a water tower pipe, an empty school hall and an empty school room for the finale; a seed vault store, a radio telescope, server racks, a fusion laboratory hall, the Earth from space, a pumping engine, DNA sequencers, a solar panel field and library shelves for Era VI; the fleet at the opening of the Suez Canal, telegraph apparatus, a beam engine, a classroom about 1900, ENIAC, a library card catalogue, a newspaper printing press and a steam turbine generator for Era V; a Bulaq Press dictionary cover, a page of al-Biruni's moon phases, al-Jazari's Elephant Clock folio and a Koran cover on paper for Eras II to IV. The notes beside each Era VI and finale picture start "Real photograph ..." and end "Era VI is fiction set in an invented far future" or "The finale is fiction set in an invented far future". The Era V pictures say "Era V is an invented modern world". No picture is captioned as a photograph of something it does not show. No AI image, no stock photo and no modern reconstruction presented as a real object is used. The three finale end-card plates stay labelled SVG diagrams (`diagram-finale-open`, `diagram-finale-kept`, `diagram-finale-closed`) because a far-future ending card has no real photograph of its own; the real pictures sit on the playable scenes beside it. Three diagrams that a new picture replaced are still used by other scenes (`diagram-light`, `diagram-water`, `diagram-stars`, `diagram-open-ledger`, `diagram-list`, `diagram-memory`, `diagram-keeper`).

**Licences used (new 28):** 9 public domain, 6 CC0, 8 CC BY-SA (5 CC BY-SA 4.0, 2 CC BY-SA 3.0, 1 CC BY-SA 2.0) and 5 CC BY (1 CC BY 4.0, 2 CC BY 3.0, 1 CC BY 2.5, 1 CC BY 2.0). Public domain: Carol M. Highsmith / Library of Congress (reading room), DPLA ledger page, Dag Endresen / NordGen seed vault, NASA Earth disc, DPLA classroom, U.S. Army ENIAC, Sue Clark / 1911 dictionary press, Bulaq dictionary cover, al-Biruni moon phases. CC0: Rijksmuseum (Suez), Janezdrilc solar field, HonjuTheCat library shelves, Nosferattus beam engine, Metropolitan Museum of Art Elephant Clock, British Library Koran cover. CC BY-SA: Raimond Spekking, Vysotsky, Czeva, Bestbudbrian, Milica Buha, BalticServers.com, Dr. Marcus Gossler, Clay Gilliland. CC BY: Christophe Roux / IRFM, Scotted400, Sandstein, David Iliff (Diliff), Tiffany Bailey. Credits for the CC BY and CC BY-SA pictures name the author, the licence, the licence link and the source page, and say the copy is scaled.

**How each licence was checked.** For every new picture the Wikimedia Commons file page and its record (API `extmetadata`: `LicenseShortName`, `LicenseUrl`, `Artist`, `Credit`, date) were read, and the file page text itself was fetched and checked for the same licence name; all 28 matched. Collection records named in the credit line confirm the open-access status of the museum and library files (Rijksmuseum, Metropolitan Museum of Art, British Library, Library of Congress, Digital Public Library of America, NASA). The source URL of every real picture in the register (all 41) answered HTTP 200 in the data test. No licence was guessed: candidates whose licence could not be confirmed on a source page were not used, and no picture was dropped for an unclear licence. The files were downloaded at up to 1280 px wide, converted to JPEG at quality 80 (PNG sources converted the same way) and given 480 and 960 px variants with `tools/image-variants.php`; the originals are 819 px to 1280 px wide. `e4-bulaq-book` (819 px) has its 480 variant only, the same rule as `hypatia-mitchell` (792 px).

**Weight.** New originals: 28 files, 6,875 KB. New variants: 55 files, 3,930 KB. Total added to the repository and to the published site: **10,806 KB (about 10.6 MB)**. Every new 480 variant is under the 130 KB budget (heaviest `bulaq-qamus-1872-480.jpg`, 107 KB) and every new 960 variant is under the 300 KB budget (heaviest `serpon-beam-engine-960.jpg`, 213 KB). Widest page weight measured: the first load of `scenario.html` in the static export with a 1280 px viewport is 20 requests and 1,162 KB (the page HTML with the content data is 592 KB of that, the rest fonts, styles, scripts and the first pictures); showing the heaviest new 960 picture on a scene adds 213 KB, and a phone gets the 480 copy (107 KB). Nothing new was added to the CSS or JavaScript for the pictures; they use the existing plate and choice picture markup with `srcset`, width and height, caption and credit.

**Alt text.** Every new picture has alt text that says what is in the frame and nothing more (for example "Two large white benchtop DNA sequencing machines sit on a laboratory bench under strip lights."), written after looking at each downloaded picture. Captions are short and do not claim the picture proves the fiction. The two empty school rooms for the bad ending are rated PG (empty rooms, no people and no harm shown); all other new pictures are rated G.

**Rejected pictures.** None was dropped after download. Candidates found on search pages without a clear licence on the file page, or without a usable free licence, were not downloaded or used.

**Tests added for the pictures** (in `tools/qa/phase7-data.php`): every real picture has a licence from the allowed list, a licence URL, a source page URL that answers (HTTP 200, checked with curl in the test), alt text, credit, note, crop focus and rating; every bitmap wide enough for it has its 480 and 960 variant files on disk under the size budgets; 28 new real pictures are registered; the register holds 41 real pictures and 19 diagrams; every new picture is used by a scene or a choice; every scene plate and choice image is in the register. All 41 source URLs answered 200 on 26 December 2026.

A note on style: the pictures use the existing paper-and-ink frame, hairline rules, square corners and caption style. Nothing was added for glow, glass, gradients, particles or animation.


### 9.9 The history check: Eras II, III and IV

On 26 December 2026 every factual claim in the 54 scene notes of Eras II, III and IV, their deeper lines, the captions and alt text of their four real pictures, and their source lists were checked against the listed sources and, for contested dates or numbers, a second source. 32 notes changed (7 in Era II, 12 in Era III, 13 in Era IV), 22 were checked and left as written, 5 more scenes had source-list changes only, and 4 picture captions or alt text were corrected. Source URLs in the three files went from 55 to 69; four Britannica URLs that answered 403 to the automated open were replaced by open sources, and the Wikipedia "Fondaco" redirect was replaced. The data test now also checks the note prefix, a titled source and a 2xx answer for all 69 URLs. The full change log, the sources that failed and what is still unverified are in `docs/history-check.md`.
