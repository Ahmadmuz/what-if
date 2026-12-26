# WHAT IF? — Phase 7: The Living History Project

Status: architecture and Stages 1, 2 (existing chapter), 3, 4 and 6 (tests) are built on `main`. Stage 5 (depth content) is approved and in progress: **Eras I and II are written, tested and live**; Era III is still to write. See section 9 for the Stage 5 record and numbers.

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
| 1 Research and architecture | Done | This plan, `docs/content-policy.md`, `docs/image-register.md` + `data/image-register.php`, `data/timeline/eras.php` (6 eras: I live, II and III planned, IV to VI outlines), `data/timeline/alexandria/legacy.php`, `includes/timeline.php`, data validator `tools/qa/phase7-data.php` |
| 2 Visual upgrade | Done for Chapter I | One picture per choice (8 choices: 4 verified public-domain pictures, 4 labelled custom SVG diagrams); 480 px and 960 px display copies for every bitmap; image register with source, maker, date, licence, verified date and rating; hero and plates use `srcset` with width and height; credits read from the register; `assets/css/timeline.css` |
| 3 Mandatory events | Done (engine + marker + tests) | `turning`, `discovery`, `chapter-end` scene kinds; engine gate `canSkip()` / `choose()` / `acknowledge()` / `skip()`; "Turning point" badge and note on mandatory decisions. Eras II and III will be the first content with both kinds. |
| 4 Timeline engine and persistence | Done | Pure engine `assets/js/timeline.js` (`window.WhatifTimeline`), legacy migration, saved threads in the browser (`whatif.threads.v1`, `whatif.thread.<id>`), 12-thread cap, 64 KB cap, `api/threads.php` + `threads` table, replay keeps old threads, resume, delete, erase nothing, era ruler, "Continue into the next era" button that appears only when a later live era has scenes |
| 5 Alexandria expansion | **In progress: Eras I and II done** | Era I: 22 playable scenes (4 chapter opening + 18 authored), 10 turning points, 11 discoveries, 53 choices, 9 leads (7 answered, 2 carried into Era II). Era II: 18 authored scenes, 6 turning points, 11 discoveries, 48 choices, 7 new leads (5 answered in Era II, 2 carried into Era III; it also answers the 2 carried out of Era I in its first scenes). Engine leads system, era ledger, era end card, full runs through both eras tested in the browser. Era III: not started. See section 9. |
| 6 Testing | Done for the built work | See section 7 |

## 3. What is not built, and why

- **Era III content (Stage 5)**: not yet written. It needs 18 to 25 playable scenes, 5 or 6 turning points, 6 or more discoveries, branch-specific scenes and leads, to the same standard as Eras I and II, and it opens on the two leads carried out of Era II (`cairo-vault`, `lost-book`). Eras IV to VI stay outlines (names, span, themes). Era VI is about institutions, knowledge and technology only, with no predictions about real named countries.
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
- After a chapter ending, "Continue into Era I: The Ancient World" is shown: Era I holds Chapter I as its opening and then its own authored scenes (`nextStep()` returns the same era when it has authored scenes; `nextEra()` still means the next later live era). After Era I ends, the card names Era II as in preparation and the button stays hidden until Era II has scenes.

## 7. Tests and checks

Existing suites must keep passing: `test-backend.php` 38, `test-backend-db.php` 97, `phase6-1-csrf.mjs` 37 + 7, `phase5-browser.mjs` 49 + 48, `phase6-a11y.mjs` 27, `phase6-audio.mjs` 37. New checks:

| Check | What it covers |
| --- | --- |
| `tools/qa/phase7-data.php` (490 checks) | Register fields, verified dates, ratings, files, sizes, variants and size caps; every choice picture registered; facts and variables declared; 16 paths and 5 endings; docs list every image; rules use declared facts and vars |
| `tools/qa/phase7-timeline.mjs` (57 checks) | Mandatory gate (`skip` and `acknowledge` refuse a turning scene, `canAdvance` false before a decision); 16 legacy paths and 5 endings; legacy migration; era continuation with a fixture era; consequence by named fact and variable threshold; save and resume round trip, corrupt and unknown names refused, 64 KB cap; 12-thread limit |
| `tools/qa/phase7-content.mjs` (1422 checks) | Real content through the real engine with a memoised depth-first search from all 16 chapter endings, through every live era to the end: per-era counts (scenes 18 to 25, turning points, discoveries, leads); data validity (ids, declared facts and vars, registered images, choice labels and outcomes, notes and sources); every turn opens a lead; a lead resolves with different outcomes on different choices; a resolved lead unlocks a new option; a fact from an earlier scene changes the options offered later; each era end card names a lead open on the thread; leads carried across the Era I to Era II boundary pick the Era II opening scenes; the Era II three-way branch excludes itself; most leads opened in each era are answered there and at most two move on; no single run sees every scene; no dead ends; every run ends cleanly |
| `tools/test-threads.php` (4 checks no DB, 24 checks with MariaDB) | CSRF first, anonymous refusal, save, update, list, round trip, injected field dropped, invalid fact / era / choice refused, out-of-range variable clamped, oversize body 413, other user cannot read, overwrite or delete, delete, 12-thread cap 409 |
| `tools/qa/phase7-browser.mjs` (70 checks PHP, 74 static) | Era ruler, turning marker and note, 8 choice pictures loaded with `srcset`, alt, width and height, diagram captions, ending, thread list, replay keeps old thread, reload resume, select and delete thread, old v1 migration, corrupt save ignored, 12-thread refusal note, phone layout and 480 px copies, static mode with zero PHP requests; Era I flow from the chapter ending to the era end card: Continue button, first authored scene, ledger, lead opened, discovery skip, lead resolved, full run, end card with open leads and next line; then closing Era I moves into Era II: opening on teachers-students, both carried leads open, answering them opens the next scenes, full Era II run to its end card with two open leads and its next line, close to the Era III in-preparation note, reload back to the card |

Run: see `docs/qa-phase7.md` and `docs/qa-phase7-content.md`.

## 8. What is next

1. Stage 5, Era III (1000 to 1450 AD): `data/timeline/alexandria/era-3.php`, 18 to 25 scenes, 5 or 6 turning points, 6 or more discoveries, branch scenes, leads, and an opening that reads the two leads carried out of Era II (`cairo-vault`, `lost-book`). Written, tested and pushed on its own.
2. New pictures for new choices where a verified public-domain image exists; otherwise a labelled SVG diagram. Every new image goes in `data/image-register.php` with 480 and 960 px variants.
3. Then: Eras IV to VI content, following the same data contract.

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
