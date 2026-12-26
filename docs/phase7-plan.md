# WHAT IF? — Phase 7: The Living History Project

Status: architecture and Stages 1, 2 (existing chapter), 3, 4 and 6 (tests) are built on `main`. Stage 5 content (Eras II and III, and the new Era I scenes) is designed but not written: it waits for the site owner's answer on depth. Committed and live: see `docs/qa-phase7.md` for the test counts.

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
| 5 Alexandria expansion | **Waiting** | Eras I (2 new scenes), II (5 scenes) and III (5 scenes) are specified in the approved proposal. No scene text is written until the owner answers on depth. |
| 6 Testing | Done for the built work | See section 7 |

## 3. What is not built, and why

- **Era scene content (Stage 5)**: waits for the site owner's answer on depth. Eras IV to VI stay outlines (names, span, themes). Era VI is about institutions, knowledge and technology only, with no predictions about real named countries.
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
title, place, realm, beats[], plate, choices[] | examine, sources[], reality{},
condition? {fact|var|all|any|not}, next?
```

### 4.3 Choice

```
id '<sceneId>.<short>', label, hint, tag, icon, image (register id), outcome, echo,
effects { facts:{factId:bool}, vars:{name:delta}, world:[{id,name,state}] }, when? (rule)
```

### 4.4 Rule

```
{ id, stage?: 'era-enter' | 'era-end', when: { all:[cond], any:[cond], not:[cond] },
  then: { facts, vars, world, note? } }
cond: { fact: '<factId>' } | { var: '<name>', gte|gt|lte|lt: number } | { all|any|not: [...] }
```

Scene `condition` uses the same condition shape. The engine tests `condition` against facts and variables.

### 4.5 Thread document (v2)

```
{ v:2, id:'t-...', slug, name, eraId, sceneId, status:'playing'|'ended', endingId:null|string,
  decisions:{sceneId:{choiceId, at}}, facts:{factId:bool}, vars:{name:0..100},
  world:{institutions:[{id,name,state}], dynasties:[], cities:[]},
  ack:{sceneId:true}, milestones:[{eraId, endingId, at}], createdAt, updatedAt }
```

Limits: 12 threads per player (browser and server), 64 KB per thread. Server checks names against the pack in `includes/timeline.php` (`whatif_thread_clean`) and never runs the rules. The browser engine is the single source of truth for the story.

## 5. Interfaces

**Content -> engine**: `window.WHATIF_TIMELINE` (from `whatif_timeline_pack()`). **Images -> UI**: `window.WHATIF_IMAGES` (from `whatif_images_public()`, with `src`, `srcset`, `w`, `h`, `alt`, `crop`, `sketch`, `kind`, `title`, `note`, `credit`, `by`).

**Engine** (`assets/js/timeline.js`, no DOM, no storage, no network): `create`, `scene`, `currentEra`, `scenesOfEra`, `isTurning`, `isDiscovery`, `canSkip`, `canAdvance`, `testWhen`, `applyEffects`, `resolveRules`, `choose`, `acknowledge`, `skip`, `endingFor`, `endingMatches`, `legacyIds`, `nextEra`, `continueEra`, `migrateLegacy`, `validate`, `serialize`, `parse`, `clone`, `newId`, `validId`, `zeroVars`.

**UI**: `WhatifGame` keeps `preview`, `state`, `history` unchanged and adds `thread()`, `threads()`, `resume(id)`, `newThread()`, `continueEra()`. `scenario.php` emits `window.WHATIF_API_THREADS` and `window.WHATIF_SIGNED_IN` only when PHP runs; the static export emits `null` and `false`.

**Backend**: `api/threads.php` (GET list; POST `save` / `delete`; CSRF first on every POST; signed-in only; ownership by `user_id`; 409 `too_many_threads`; 400 `invalid_thread`; 413 `payload_too_large`). Old `api/timeline.php` and `api/runs.php` are untouched.

## 6. Legacy mapping (old saves, 5 endings, 16 paths)

- Old URLs and the old flow do not change. `whatif.timeline.alexandria.v1`, `whatif.history.alexandria.v1`, `whatif_ending_for()`, `user_runs` and `api/runs.php` work as before.
- Every chapter decision is mirrored into the active thread after each change (choice, rewind, replay). A rewind rebuilds the same thread from the shorter list of decisions; Replay starts a new thread and keeps the old one.
- An old v1 save (a list of bare choice ids, node order) creates a thread through `migrateLegacy` on first load. Choice ids repeat across nodes, so mapping always uses the node index plus the old id (`legacy.php`).
- All 16 paths still reach the same 5 endings by the old rule, checked in `tools/qa/phase7-timeline.mjs`: City of the Mind 3 paths, Fortress of the Scrolls 1, The Quiet Workshop 4, The Long Ember 4, The Silent Archive 4.
- The reached ending sets Era II seed facts and variables (`library.survived`, `library.open`, `workshop.secret`, `library.faded`, `library.sealed`, and the chapter facts) and is stored as a milestone. "Continue into the next era" appears only when a later live era has scenes; it is hidden today.

## 7. Tests and checks

Existing suites must keep passing: `test-backend.php` 38, `test-backend-db.php` 97, `phase6-1-csrf.mjs` 37 + 7, `phase5-browser.mjs` 49 + 48, `phase6-a11y.mjs` 27, `phase6-audio.mjs` 37. New checks:

| Check | What it covers |
| --- | --- |
| `tools/qa/phase7-data.php` (484 checks) | Register fields, verified dates, ratings, files, sizes, variants and size caps; every choice picture registered; facts and variables declared; 16 paths and 5 endings; docs list every image |
| `tools/qa/phase7-timeline.mjs` (56 checks) | Mandatory gate (`skip` and `acknowledge` refuse a turning scene, `canAdvance` false before a decision); 16 legacy paths and 5 endings; legacy migration; era continuation with a fixture era (not committed content); consequence by named fact and variable threshold; save and resume round trip, corrupt and unknown names refused, 64 KB cap; 12-thread limit |
| `tools/test-threads.php` (4 checks no DB, 24 checks with MariaDB) | CSRF first, anonymous refusal, save, update, list, round trip, injected field dropped, invalid fact / era / choice refused, out-of-range variable clamped, oversize body 413, other user cannot read, overwrite or delete, delete, 12-thread cap 409 |
| `tools/qa/phase7-browser.mjs` (40 checks PHP, 44 static) | Era ruler, turning marker and note, 8 choice pictures loaded with `srcset`, alt, width and height, diagram captions, ending, thread list, replay keeps old thread, reload resume, select and delete thread, old v1 migration, corrupt save ignored, 12-thread refusal note, phone layout and 480 px copies, static mode with zero PHP requests |

Run: see `docs/qa-phase7.md`.

## 8. What is next

1. Owner's answer on Stage 5 depth (eras and scenes per era).
2. Stage 5: write `data/timeline/alexandria/era-1.php` (2 new scenes), `era-2.php` (5 scenes), `era-3.php` (5 scenes), rules and facts, decision pictures for new choices (through the register), history research notes, and QA. "Continue into the next era" becomes visible when Era II is live with scenes.
3. Then: Eras IV to VI content, following the same data contract.
