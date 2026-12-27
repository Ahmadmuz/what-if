# WHAT IF? — an interactive history journal

An interactive alternate-history experience. Step into a real turning point, make a decision and watch the centuries bend around it. **Chapter I — The Library That Never Burned** opens a thread that crosses six eras, from 48 BC to the distant future, and reaches the finale with its three endings: the good outcome, the middle outcome and the bad outcome.

- Repository: <https://github.com/Ahmadmuz/what-if>
- Live preview: <https://ahmadmuz.github.io/what-if/> — a static export of the site served by GitHub Pages (GitHub Pages cannot run PHP). The PHP source on `main` is the version to upload to cPanel.

- Stack: **PHP 8 + HTML + CSS + vanilla JavaScript + SVG + Canvas + Web Speech + Web Audio**. No Python, no AI image generation, no paid services, no external APIs, no third-party animation or icon library, no audio files.
- Everything runs on ordinary **cPanel shared hosting**.
- MySQL is optional. With it, visitors can create an account and save finished threads (`account.php`), and the timeline mirror remembers a timeline across sessions. Without it the site renders and plays normally. The GitHub Pages copy is a pre-built static export (`tools/build-static.sh`), not a PHP server.

---

## 1. What is in the site

| File | What it does |
| --- | --- |
| `index.php` | Cinematic homepage: animated Alexandria-by-night hero (SVG + Canvas particles), kinetic title, scenario ticker, scenario cards, how-it-works steps, closing call to action |
| `scenario.php` | Chapter I: narrated scene beats, decisions, realm-period strip, interactive map of the Eastern Mediterranean, branching decision tree, cinematic transition overlay |
| `credits.php` | All asset credits, font licences, base-map and data sources, narration and sound notes |
| `data/scenarios.php` | All scenario content: cards, short narration beats, choices, scores, endings, figures, sourced stats, realm chronology, map regions and sea lanes |
| `data/geo/mediterranean.php` | Generated base map: Natural Earth 1:10m coastlines, lakes and rivers projected for the map |
| `data/geo/world.php` | Generated small world locator inset: Natural Earth 1:110m land |
| `includes/art.php` | Hand-written SVG artwork: hero scene, three card illustrations, inline icon set and sprite |
| `includes/geo.php` | Map projection helpers (latitude/longitude to SVG coordinates, curves, soft zones) |
| `includes/map.php` | Renders the story map: real coastlines, rivers, cities, realm labels, fictional reach zones, sea lanes |
| `tools/build-map-data.php` | One-time generator that converts Natural Earth GeoJSON into `data/geo/mediterranean.php` |
| `includes/header.php`, `footer.php`, `bootstrap.php`, `db.php`, `config.php` | Shared page chrome, helpers, optional database connection |
| `assets/css/whatif.css` | Design tokens, homepage and inner pages |
| `assets/css/scenario.css` | Scenario layout, narration console, decision rows, ending, tree, decision log, ending echoes |
| `assets/css/map.css` | Map figure shell and every SVG map element (zones, routes, cities, labels, controls); loaded after `scenario.css` |
| `assets/css/cine.css` | Scene transition ("ink veil") overlay; mobile slide variant and reduced-motion handling |
| `assets/css/fonts.css`, `assets/fonts/` | Locally stored Cormorant Garamond and Inter (SIL OFL 1.1) |
| `assets/js/core.js` | Homepage: header state, reveal on scroll |
| `assets/js/scenario.js` | Scenario engine: state, story render, choices, ending, decision log, run history, tree, realm strip; delegates transitions to `WhatifCine` and map interaction to `WhatifMap` (with inline fallbacks); exposes `window.WhatifGame` |
| `assets/js/map.js` | Interactive map module: `window.WhatifMap` (`init`, `setScene`, `reset`, `focusAlexandria`, `clearPick`, `state`): zoom buttons, wheel, double-click, drag, pinch, keyboard region select, zone notes, scene highlighting |
| `assets/js/cine.js` | Scene transition module: `window.WhatifCine` (`play`, `cancel`, `isBusy`, `ready`): single-flight veil from the clicked element, swap at ~760 ms, done at ~2.0 s, instant on reduced motion |
| `assets/js/narration.js` | Narration engine: browser voice with ranking and late-loading voice handling, voice choice, play/pause/replay, speed, sentence highlight, pronunciation lexicon, recorded-audio track |
| `assets/js/sound.js` | Procedural sound engine (Web Audio API): scene ambience, music pads, one-shot effects, master mute, independent volume sliders, fewer nodes on small screens, suspends when the tab is hidden or sound is off |
| `docs/history-research.md` | Historical research file: verified facts, geography with coordinates, corrections F1–F9 and S1–S18, map label review, image credit review, full source list with URLs |
| `docs/standards.md` | Phase 4 shared technical standards: file ownership, module APIs, data schema, DOM ids, storage keys |
| `api/timeline.php` | Optional JSON endpoint that saves/loads a timeline run (MySQL) |
| `includes/auth.php`, `api/auth.php` | Phase 5: sessions, CSRF tokens, validation, register / login / logout / me |
| `api/runs.php` | Phase 5: list and save finished threads for the signed-in user |
| `account.php` | Phase 5: plain PHP account page (sign in, register, saved threads, or a no-database notice) |
| `sql/schema.sql` | Three tables: `timeline_runs`, `users`, `user_runs` (all `IF NOT EXISTS`) |
| `tools/build-static.sh` | Phase 5: builds the static export in `_site/` (HTML with `.html` links, assets, docs, `.nojekyll`) |
| `tools/qa/phase5-browser.mjs` | Phase 5: Playwright QA suite (16 branches, camera, reality notes, mobile, static mode) |
| `tools/test-backend.php` | Phase 5: CLI smoke test of the auth and runs endpoints against a local server; no database needed |
| `docs/phase5-audit.md`, `docs/phase5-plan.md` | Phase 5 audit of the Phase 4 site and the shared plan (file ownership, interfaces) |
| `docs/qa-phase5.md` | Phase 5 QA record: bugs Q1–Q14, fixes, test runs, limits |
| `docs/performance.md` | Phase 5 performance and mobile review |
| `docs/backend.md` | Backend reference: modes, endpoints, CSRF, schema, cPanel steps, what was and was not tested (updated after Phase 6.1) |
| `.htaccess` | Phase 6.1: Apache rules for the WHAT IF? folder only; return 404 for `tools/`, `sql/`, `includes/`, `data/` and dotfiles, turn off directory listing, add security headers (with a commented HTTPS block for this folder) |
| `tools/test-backend-db.php` | Phase 6.1: CLI integration test against a real MySQL/MariaDB server (97 checks, including the CSRF matrix) |
| `tools/qa/phase6-audio.mjs` | Phase 6: Playwright checks of the sound graph, sliders, mute, crossfade, ducking and narration against a scripted speech engine (37 checks) |
| `tools/qa/phase6-a11y.mjs` | Phase 6.1: Playwright checks of contrast, keyboard, focus, reduced motion, emulated touch (map drag, pinch, tap), layout widths, emulated landscape rotation and the timeline tree (27 checks) |
| `tools/qa/phase6-1-csrf.mjs` | Phase 6.1: Playwright CSRF flow against PHP + MariaDB (37 checks) and, with `STATIC=1`, the static export (7 checks) |
| `docs/qa-phase6.md` | Phase 6 QA record: real database results, audio and device results, fixes Q15–Q23 and R1–R10, audit findings, deployment checklist, limits |
| `docs/qa-phase6-1.md` | Phase 6.1 QA record: CSRF design, independent audit findings F1–F4 and H1–H2, all suite results, audio and mobile status, remaining risks, manual tasks |
| `docs/qa-phase6-2.md` | Phase 6.2 QA record: Impeccable detector before and after, design critique and audit findings, fixes with files, rejected suggestions and reasons, suite results, still-open items |
| `docs/cpanel-deployment.md` | Phase 6.1: shared-hosting checklist that keeps WHAT IF? in its own folder, with the production database tests and expected results |
| `docs/audio-listening-checklist.md`, `docs/real-device-checklist.md` | What a human listener and a real phone or tablet should check |
| `docs/screenshots-web/`, `docs/screenshots/` | Phase 6: final screenshots in the working copy (contact sheet and WebP files, full PNG set); both folders are gitignored |
| `docs/phase7-plan.md`, `docs/content-policy.md` | Phase 7: The Living History Project. Shared architecture, data contract, legacy mapping, content policy and honest scope |
| `data/image-register.php`, `docs/image-register.md`, `tools/image-variants.php`, `tools/build-image-docs.php` | Phase 7: source register for every picture (maker, date, licence, verified date, rating, source URL, crop) and the script that makes the 480 px and 960 px copies (`assets/img/history/v/`) |
| `data/timeline/eras.php`, `data/timeline/alexandria/legacy.php` | Phase 7: the six eras (I to VI, all live), shared facts and variables, and the bridge from Chapter I into the thread model |
| `assets/js/timeline.js` | Phase 7: pure timeline engine `window.WhatifTimeline` (threads, mandatory gate, choice effects, rules, era continuation, legacy migration, validation). No DOM, no storage |
| `assets/img/diagrams/*.svg`, `assets/css/timeline.css` | Phase 7: hand-written choice diagrams, and the styles for the era ruler, saved threads, turning-point marker and choice pictures |
| `api/threads.php`, `sql/migrations/phase7-threads.sql` | Phase 7: saved threads for signed-in players (CSRF first, 12-thread and 64 KB caps, ownership checks) and the new `threads` table |
| `tools/qa/phase7-data.php`, `tools/qa/phase7-timeline.mjs`, `tools/qa/phase7-browser.mjs`, `tools/test-threads.php` | Phase 7 checks: data and register, engine, browser flows, and the threads endpoint |
| `docs/qa-phase7.md` | Phase 7 QA record: what was built, test counts, limits, what is still open |

`assets/img/` holds the favicon and grain SVG, and `assets/img/history/` holds thirteen authentic public-domain historical images (paintings, engravings, a coin, a manuscript map, a papyrus, a woodcut, a printed book page). Every picture is shown with its date, maker and credit, and later reconstructions are labelled as reconstructions. There are no AI-generated images. Four choice pictures are original SVG diagrams in `assets/img/diagrams/`, labelled as diagrams. The 480 px and 960 px display copies live in `assets/img/history/v/` and are listed in `data/image-register.php` with source, maker, date, licence, verified date and age rating.

Chapter page assets load in this order: CSS `whatif.css`, `scenario.css`, `map.css`, `cine.css`; JS `sound.js` first (the footer loads it before the page scripts, because `scenario.js` reads `window.WhatifSound` when it runs), then `core.js`, `narration.js`, `map.js`, `cine.js`, `scenario.js`.

---

## 2a. Design direction

WHAT IF? is styled as a **printed history journal and a museum exhibition**, not a dark template.

- **Palette:** warm paper (`#f2ead9`), deeper paper, ink (`#1f1a15`), and one oxblood accent (`#8e2f1d`). Ochre is used only on dark panels. Real images supply all other colour.
- **Type:** Cormorant Garamond for display and narration lines; Inter for labels, captions and controls. Labels are small, uppercase and letter-spaced. Headings are large and tight.
- **Surfaces:** square corners, hairline rules, no shadows, no glow, no glass, no gradient backgrounds. The homepage has no particles, no pointer spotlight and no parallax: motion is limited to a short rise on scroll and the scene change.
- **Homepage:** a masthead with a large headline beside a framed historical plate and caption; an issue strip; a table of contents with numbered rows, thumbnails and captions (open chapters highlighted, chapters in preparation muted); a three-column method section; a dark closing band.
- **Chapter page (the exhibition):** a sticky chapter rail, then a reading column (scene label, title, realm, narration console, framed picture plate with caption, narration beats set like pull-quotes, knowledge meter, full-width decision rows) beside a sticky map set as an atlas figure with a figure number, legend, live hint line and source note. Below: the Alexandria timeline strip, the branching tree and a reality-check footnote.
- **Captions** follow one pattern everywhere: kind label (Reconstruction / Artefact / Map / Painting / Woodcut), title in italic serif, one explanatory line, then the credit.
- **Ending:** an editorial result page — unlock stamp, thread tags, a two-column comparison of real history and your thread (the fictional side marked as fiction), two bar pairs, up to three consequences, and replay / contents actions.
- **Sound dock:** a flat ink bar bottom-right, not a floating glass pill.

---

## 2. Animation architecture

The system is **CSS-first and progressively enhanced**. The server renders the whole page from `data/scenarios.php`, so content is readable and indexable before any script runs. JavaScript adds motion, state and interaction in two small files (~13 KB + ~28 KB unminified, no dependencies).

### Layers

1. **Atmosphere (CSS + one Canvas)**
   - Hero: an inline SVG scene (Pharos lighthouse, beam sweep, flame flicker, city silhouette, sea shimmer, stars) animated with CSS `transform` and `opacity` only.
   - Particles: a single `<canvas>` draws ~16–64 warm dust motes with a pre-rendered glow sprite. It uses `requestAnimationFrame`, caps device pixel ratio at 2, and **stops** when the hero scrolls out of view (`IntersectionObserver`) or the tab is hidden.
   - Film grain: one static tiled noise SVG at 5% opacity.
2. **Entrance and continuity (CSS transitions + `IntersectionObserver`)**
   - Sections carry `data-reveal`; an observer adds `.in` once, staggered with a `--rd` delay. The `.js` class is set in the `<head>`, so with JavaScript off nothing is hidden.
   - Cards add a pointer-following spotlight via two CSS variables updated in one `requestAnimationFrame`.
3. **Cinematic scene transition (CSS keyframes + small JS timeline)**
   - Choosing an option first animates the button (gold fill, flash ring, siblings dim).
   - `runTransition()` then plays a full-screen veil that **grows from the clicked button** (`clip-path: circle(...)`), shows the next year, the outcome line and expanding rings, swaps the DOM at 780 ms behind the veil, closes the veil to the centre at 1320 ms and cleans up at 2080 ms.
   - The content swap is just a re-render of `renderAll(true)`, so the story, rail, map and tree always change together.
4. **Interactive SVG map**
   - One `<svg>` with a `#mapViewport` group. Zoom and pan apply `transform="translate(x y) scale(k)"`.
   - Pointer events handle mouse drag, single-finger drag and two-finger pinch; the wheel zooms around the cursor (and lets the page scroll when the map is at rest and the user scrolls down); buttons zoom and reset.
   - Territories light up from the scenario score (`REGION_RULES`), routes flow as animated dashed paths, a pulse marks Alexandria. All state changes are CSS transitions.
5. **Branching timeline tree**
   - Re-drawn as SVG from state after every decision. Chosen path is a thick gold cubic curve, the option not taken is a faint dashed sibling, and the ending is a star node.
   - New connections draw themselves with `pathLength="1"`, `stroke-dasharray: 1`, `stroke-dashoffset: 1 → 0`.
   - Each chosen node is a `role="button"` (click or Enter/Space). Clicking it rewinds the thread to that scene through the same cinematic transition; the rail's finished steps do the same.

### Phase 4 modules and data (multi-agent upgrade)

- **`window.WhatifCine.play({eyebrow, year, caption, ox, oy, swap, done})`** plays the full-screen ink veil from the clicked point, calls `swap()` while covered, then `done()`. Only one transition runs at a time; `prefers-reduced-motion` swaps and finishes immediately.
- **`window.WhatifMap`** owns all map input: zoom buttons, wheel around the cursor, double-click, drag, two-finger pinch, zone select by pointer or Enter/Space (Escape clears), and `focusAlexandria()`. `setScene({year, knowledge, routes, ripple})` lights zones from the score, turns on chosen sea lanes and cities, shows the realm labels for that year and prints the year in the figure head. The map figure includes a list of attested places near Alexandria (Pharos, Great Harbour, Eunostos, Heptastadion, Brucheion, Rhakotis, Serapeum) and states that the Library building's site has not been identified. No point markers are drawn for those places because they sit within a few pixels of each other at this scale.
- **`window.WhatifGame`** is a read-only hook: `preview(ids)` evaluates a list of choice ids without touching state, `state()` returns the current thread, `history()` returns past runs. All content stays in `data/scenarios.php`.
- **Choice echoes:** each choice can carry `echo`, one consequence line shown in the ending section "What your decisions did". The engine falls back to `outcome`.
- **Ending extras:** endings can carry `kicker` (short label above the title) and `epilogue` (one closing line), and may use `requires` / `excludes` lists of choice ids in `endingFor`.
- **Decision log and run history:** the tree panel holds a decision log with a Change button beside each step, and a list of earlier threads on this device. Runs are stored in `localStorage` under `whatif.history.<slug>.v1` as `{v:1, runs:[{endingId, endingTitle, knowledge, choiceIds, at}]}`, newest first, capped at 20. The thread key `whatif.timeline.<slug>.v1` and the MySQL mirror are unchanged.
- **Historical review:** `docs/history-research.md` lists every correction applied after research (for example the Piri Reis map's dates, the Armada painting medium, the ending name "Mouseion", the Serapeum's location in Rhakotis, and the print and Euclid dates). `credits.php` lists the research sources and links to the research file.

### Phase 5 additions (documented / imagined, five endings, camera, mobile)

- **Five endings, rule that respects `min` together with `requires` / `excludes`:** I The City of the Mind (needs `open` and `spread`, score 5 or more), II The Fortress of the Scrolls (needs `harbour`, `hide` and `keep`, score 0 or more), III The Quiet Workshop (needs `keep`, score 2 or more), IV The Long Ember (score 2 or more), V The Silent Archive (otherwise). Over the 16 paths: 3 / 1 / 4 / 4 / 4. `WhatifGame.version` is now `3`.
- **Because lines:** nodes 2–4 can carry `because` (choice id to `{from, t}`). The engine shows one line above the decisions, chosen by the latest earlier matching choice, marked "In your thread · since … · fiction": for example *"Because you let the students guard her, Rome does not need to believe the story."*
- **Documented / imagined notes:** every node and ending has `reality: {documented, imagined}`. The chapter renders both in a two-column block under the story text, so each scene separates verified history from what the thread invented. See `docs/history-research.md` section 8.
- **Map camera:** `mapFocus: {lat, lon, k}` on a node or ending. `window.WhatifMap.setScene` glides to the new focus when the scene changes (skipped under reduced motion), `state()` returns it as `focus`, and the map's SVG carries `data-bbox` and `data-merc-top` so the JS Mercator projection matches `includes/geo.php`. City scenes sit at k 1.8 (attested places visible from k 1.8), 642 AD at k 1.9, 1486 at k 1.3 (Venice and Alexandria in one view), endings at overview k 1. A text button "Alexandria" in the map controls calls the old k 3.2 focus.
- **To-scale period strip:** the Alexandria timeline strip is now a proportional bar (14 segments, 2,405 years, 5 px minimum per segment) beside the existing scrollable period cards; the current period is marked.
- **Mobile menu:** a `Menu` button in the header opens the shared navigation on small screens (`core.js`, now also loaded on the chapter page); Escape, an outside click or a resize closes it.
- **Narration and sound:** the pronunciation list gains Amr, Caesar, Cleopatra, Octavian, Umar, Rashidun, Mamluk(s), Sassanid; when the device reports no speech voices the narration panel says so instead of showing "Ended"; a sound mood change now crossfades the bus over 300 ms instead of cutting; sliders announce their value.
- **Static mode:** `whatif_is_static()` in `includes/bootstrap.php`. `WHATIF_STATIC=1` renders `window.WHATIF_API = null` (no timeline request is sent) and hides the account link in the footer. `tools/build-static.sh` sets it, rewrites `*.php?…` links to `.html`, copies assets and docs, and writes `.nojekyll` into `_site/`.
- **Backend (optional):** see `docs/backend.md`. `api/auth.php` handles `csrf`, `me`, `register`, `login`, `logout`; `api/runs.php` lists and saves finished threads; `account.php` is the plain page. Prepared statements, `password_hash`, CSRF header or field, session id regeneration, login throttle. The home, chapter and credits pages never need it.

### Narration

Narration is short: each scene is 3–4 beats of one or two sentences, not a wall of text. The engine is `assets/js/narration.js` and exposes `window.WhatifNarrator`.

- **Voice:** the built-in browser voice (`SpeechSynthesis`). The page says plainly that it is a device voice, not a human recording. The voice list comes from the browser; the engine ranks better voices first (names with *Natural*, *Neural*, *Online*, *Google*, *Siri*, *Premium*, *Enhanced*, then the page language) and falls back to a local voice if an online voice fails.
- **Controls:** on/off switch, play/pause/resume, replay from the first line, voice select, speed select (0.8×–1.3×). The sentence being read is highlighted and scrolled into view; the music ducks while the voice speaks.
- **Moods:** each scene has a `mood` (`fire`, `crowd`, `treaty`, `press`, `ending`) that sets a slightly different rate, pitch and pause.
- **Pronunciation:** a small spoken-only list respells names for the voice (Ptolemy, Hypatia, Pharos, Qaitbay, Ratdolt…). Captions keep the real spelling; a beat can also give its own `say` text.
- **Recording swap:** give a scene (or a beat) an audio file and sentence times:
  ```php
  'audio' => ['src' => 'assets/audio/alexandria-48bc.mp3'],
  'beats' => [ ['t' => 'First sentence.', 'start' => 0, 'end' => 3.4], ... ]
  ```
  `setTrack()` then plays that `<audio>` element instead of the browser voice. Line highlight, play/pause/replay, speed and ducking keep working. No other site code changes.
- **Preference:** on/off, chosen voice and speed are stored in `localStorage` (`whatif.narration.v1`). Narration never starts before a click; if it was on, it starts with the first scene change.

### Sound

`assets/js/sound.js` (`window.WhatifSound`) makes all sound with the **Web Audio API**. No audio file is loaded anywhere.

- **Layers:** layered sea wash, moving wind, fire crackle and pops, a crowd murmur, and a warm string-like pad per scene mood (`home`, `fire`, `crowd`, `treaty`, `press`, `ending`), plus acoustic-inspired one-shot effects (`choice`, `shift`, `back`, `tick`, `chime`). A generated room impulse and a gentle compressor soften the mix.
- **Voice:** narration uses the browser's built-in speech voices and ranks natural, neural, online and enhanced voices above old robotic engines. A recorded narration track can replace the browser voice.
- **Dock:** a small bar on every page lets the visitor turn sound on or off, open the mix panel (`Music` and `Effects` sliders, master mute) and see the state. The choice is saved in `localStorage` (`whatif.sound.v1`).
- **Autoplay rule:** the audio context is created only after a real click or tap. Sound never starts on page load.
- **Narration priority:** while the narrator is speaking, the engine lowers music and ambience (`setDuck(true)`) so the voice stays clear.

### Accurate maps

The story map (`includes/map.php`) uses **real geography from Natural Earth 1:10m** (public domain): land, lakes and river centrelines, clipped correctly to longitude 8–44 and latitude 22–46.5 and drawn with a Mercator projection (`includes/geo.php`). Every land ring is clipped as a whole, so outside points never become straight chords. `tools/build-map-data.php` builds `data/geo/mediterranean.php` and a small world locator inset at `data/geo/world.php` (Natural Earth 1:110m). To rebuild:

```bash
for f in ne_10m_land ne_10m_lakes ne_10m_rivers_lake_centerlines ne_110m_land; do
  curl -LO "https://raw.githubusercontent.com/nvkelso/natural-earth-vector/master/geojson/$f.geojson"
done
php tools/build-map-data.php ne_10m_land.geojson ne_10m_rivers_lake_centerlines.geojson ne_10m_lakes.geojson ne_110m_land.geojson
```

- **No invented borders.** Real political borders for these periods are disputed and hard to verify, so the map draws **none**. It shows coastlines, rivers, real cities at their true latitude and longitude, and a text label for the realm that held the area in each year (checked against the sources listed on each scene). The period strip on the page shows the full chronology.
- **Fictional overlay is labelled.** The soft golden &ldquo;reach of the Library&rdquo; zones and the glowing sea lanes are part of the alternate timeline. The legend says *fictional*. Sea lanes follow real sailing directions as latitude/longitude waypoints (Alexandria → Levant → Cyprus → Myra → Rhodes → Crete → Sicily → Puteoli → Rome, the Aegean, Constantinople, the Levant, Venice, the Red Sea route).
- **Cities and regions** are data, not strings: `cities`, `regions`, `routes` and `periods` in `data/scenarios.php`, with each region clickable or keyboard-focusable to show a short, factual note.
- **Ending comparison:** each ending shows documented history beside the alternate timeline as bars. Alternate numbers are marked as fictional estimates; documented numbers carry their source.

### State

`state.choices` is an ordered list of decisions. Everything else is derived:

- `knowledge()` sums the choice scores; it drives the meter, ending and how much of the map lights up.
- `endingFor(k)` walks the endings in order and picks the first whose rules pass. An ending passes when `k >= min` and, if it lists `requires` / `excludes` choice ids, when those match too. Current order: **The City of the Mind** (open + spread, min 5), **The Fortress of the Scrolls** (harbour + hide + keep, min 0), **The Quiet Workshop** (keep, min 2), **The Long Ember** (min 2), **The Silent Archive** (min −99, always last).
- The timeline is saved to `localStorage` as `{v:1, ids:[...]}`, then rebuilt from the scenario file so stale data is ignored. A best-effort `fetch` mirrors it to `api/timeline.php` if MySQL is configured. On first visit with no local state, the page restores from the server.

### Accessibility and performance

- `prefers-reduced-motion: reduce`: particles are not created, all CSS animation and transitions are removed, the cinematic overlay is skipped (instant swap), tree links show drawn, and map pulses/city glow are static. Verified in testing.
- Keyboard: skip link, visible focus rings, real buttons for choices/rail/tree, `aria-live` story body, `aria-current` on the rail, focus moves to the scene title after a shift.
- Images: all artwork is inline SVG (no large raster images to lazy-load). If you add photographs later, use `<img loading="lazy" decoding="async">` with explicit width/height.
- Fonts: two `woff2` families stored locally and preloaded; `font-display: swap`.
- Scroll listeners are passive and throttled by `requestAnimationFrame`. All animations use `transform`, `opacity` or `clip-path` (compositor-friendly). Plain `php -S` serves the full homepage in ~38 KB of HTML.

---

## 3. Free assets and libraries

### Used in this site

| Asset | Source | Licence / credit |
| --- | --- | --- |
| Cormorant Garamond (500–700, italic 500) | Google Fonts, stored locally | SIL OFL 1.1 — Christian Thalmann / Catharsis Fonts |
| Inter (400–600) | Google Fonts, stored locally | SIL OFL 1.1 — Rasmus Andersson |
| Icons, favicon, grain | Drawn for this project in `includes/art.php` and `assets/img/` | Original work, no restriction |
| Historical images (13 files, `assets/img/history/`) | Wikimedia Commons: von Corven engraving, Cleopatra VII tetradrachm (Ascalon), Mitchell *Hypatia* (1885), Piri Reis map of Alexandria (Walters W.658), Josse Bade press woodcut (1511), P.Oxy. LXXVII 5101 papyrus, *English Ships and the Spanish Armada, August 1588* (RMG BHC0262), Thomas Cole *The Course of Empire: Destruction* (1836), Philip Galle *Pharos* (1572), Claude Lorrain *Seaport…* (1648), Raphael *The School of Athens* (1509–1511), Natali and Volpato *Piscina Mirabilis* (1768), Euclid *Elements* printed by Ratdolt (1482) | Public domain; full list with links, licence check dates and ratings in `docs/image-register.md` and on `credits.php` |
| Choice diagrams (4 SVG files, `assets/img/diagrams/`) | Drawn for this project | Original work, no restriction |
| Old SVG hero scene and card illustrations | Drawn for this project in `includes/art.php` | No longer used on the page; kept for reuse |
| Map coastlines, lakes and rivers | Natural Earth 1:10m physical layers (land, lakes, rivers) and 1:110m world locator, via `nvkelso/natural-earth-vector` | Public domain |
| Narration voice | Browser `SpeechSynthesis` (or a recorded track added by you) | None needed; browser-dependent |
| Music and sound effects | Synthesised in `assets/js/sound.js` (Web Audio API) | Original work, no audio files |
| JavaScript | Written for this project | No library |

No icon library is loaded. **Nothing paid, nothing AI-generated.** Phase 5 added no new assets of any kind: no images, fonts, audio files or libraries. The screenshots in `docs/screenshots/` were taken from this site with headless Chromium by the QA workstream and are the project's own work.

### Vetted sources for future historical artwork (also listed on `credits.php`)

- **Wikimedia Commons** — public-domain paintings, engravings and old maps. Every file page states author and licence; public-domain files need no credit, but keep one. Reuse guide: <https://commons.wikimedia.org/wiki/Commons:Reusing_content_outside_Wikimedia>
- **The Met Museum Open Access** — CC0 images of artworks and objects.
- **Smithsonian Open Access** — CC0 images and records.
- **Library of Congress Free to Use sets** — historical maps and prints; check each item's rights note.
- **Old Book Illustrations** — public-domain book engravings.
- **Open-source icon sets**, if you ever need more than the hand-drawn inline icons: Lucide (ISC), Tabler Icons (MIT), Phosphor (MIT). Download only the few icons you use as inline SVG; do not ship the whole set.
- **Old maps**: use a public-domain scan as a low-opacity texture under the interactive SVG layer, or trace simplified territories. Record the source URL in `credits.php` every time.

Rule of thumb: keep every downloaded file in `assets/img/` with its credit line in `credits.php`, and record the licence next to the filename in this README table.

---

## 4. Run and test locally

Requires PHP 8+ only.

```bash
php -S 127.0.0.1:8000 -t .
# then open http://127.0.0.1:8000/
```

Pages: `/index.php`, `/scenario.php?slug=alexandria`, `/credits.php`.

What was checked for this site:

- `php -l` on every PHP file: no syntax errors.
- All pages return HTTP 200 (unknown scenario returns 404 with a styled page); no PHP warnings or notices in the HTML or server log.
- Headless Chrome (driven through the DevTools protocol with virtual time):
  - homepage hero, ticker, cards (3/3 revealed, artwork heights 650/229/229 px), steps reveal;
  - full decision path `A, A, A, A` → **The City of the Mind** (+7, 4 chosen + 4 ghost + ending node, 9 links, all regions lit, rail 100%);
  - path `B, B, B, B` → **The Silent Archive** (−1, no meter segments lit);
  - `A, B, A, A` → **The Long Ember**;
  - cinematic overlay opens with the next year and outcome, swaps behind the veil and hides again;
  - tree links draw incrementally (2 new links per decision), revisit from tree and from rail rewinds state, replay resets;
  - map: zoom ×2 → scale 1.742, drag while zoomed moves the view, reset returns to identity;
  - reduced-motion mode: hero visible, particles off, instant decision swap;
  - saved timeline restores after a page reload (localStorage);
  - mobile 390×844: no horizontal page overflow; tree scrolls inside its panel;
  - console: 0 errors, 0 warnings.

Checks after the narration/map/sound upgrade (same headless Chrome setup, 1440×980 desktop and 390×844 mobile):

- Map: 68 real coastline paths, 8 rivers, 12 cities, 10 zones, 6 sea lanes; realm labels change with the year (48 BC → 415 → 642 → 1486 → Today); period strip follows; click a zone → note shown, click again → cleared; drag at rest does nothing, zoom ×2 → scale 1.742, drag while zoomed moves the view, reset returns to identity; no console errors.
- Narration: voice list filled, default voice picked, play → speaking + active beat highlighted, pause → paused, resume → speaking, automatic restart on the next scene, off → idle and controls hidden, settings saved. (Headless Chrome has no audible output; the test checks state and labels, not sound.)
- Sound: dock on every page; after a real click → `AudioContext` state `running`, label &ldquo;Sound on&rdquo;; sliders save `{music, sfx, on}`; master mute works; zero console warnings.
- Ending: &ldquo;The City of the Mind&rdquo;, compare bars 0 / 90 / 0 / 95, three consequences, thread tags.
- Mobile 390×844: no horizontal page overflow on the story, narration controls, ending, home or credits; first choice is visible without scrolling; compare columns stack; period strip scrolls sideways; sound dock fits.
- Reduced motion: instant scene swap, no transition class.
- `php -l` on every PHP file: no syntax errors.

Checks after the design update (Phase 3), same headless Chrome setup, 1440×1000 desktop and 390×844 mobile:

- Homepage: no horizontal overflow at either size; all four page images load; no console errors; table of contents, method and dark band render; credits reveal and render (9 sections, 0 warnings).
- Chapter: picture plate loads for every scene (coin → Mitchell → Piri Reis → press woodcut → papyrus on endings); map labels now 15–23 viewBox units (about 8–11 CSS px on desktop, 7–9 px on mobile); trusted click on a reach zone selects it and prints the note; sound turns on with `AudioContext` running; narration toggle shows controls and speaks; no console errors.
- Full path A, A, A, A: four scenes advance, ending shows compare columns, bars 0/90/0/95, three consequences, four chosen tree nodes, no overflow; source scene screenshots inspected.
- Mobile: no horizontal overflow on home, chapter, ending, credits; rail fits in one row; narration selects stack; choice rows fit; map figure is 348 px wide; compare columns stack; map is no longer sticky on small screens.
- 404 page, credits and reduced-motion behaviour (instant scene change, no transition class) re-checked.
- `php -l` on every PHP file: no syntax errors.

Checks after the multi-agent upgrade (Phase 4), same headless Chrome setup, 1440×1000 desktop and 390×844 mobile, against the PHP site:

- `php -l` on every PHP file: no syntax errors. `/`, `/index.php`, `/scenario.php?slug=alexandria`, `/credits.php` return 200; unknown slug returns 404 with the styled page; all new CSS/JS files return 200.
- Modules loaded: `WhatifMap`, `WhatifCine`, `WhatifGame`, `WhatifNarrator`, `WhatifSound`; `WhatifCine.ready()` true; console 0 errors on desktop and mobile.
- Map: zoom button ×1 → scale 1.32, ×2 → 1.742, reset → 1; real mouse click on a reach zone selects it (`aegyptvs`) and prints its note in the hint line; after the first decision the map shows 3 sea lanes, 3 lit zones and the new year; realm labels follow the year.
- Narration: switch on shows controls, voice list filled (199 voices in this Chrome), play/pause/replay/rate change and switch off all update labels and highlight (headless Chrome has no audible output; the test checks state, not sound).
- Sound: dock on, mix panel opens, sliders set to 20 / 90, mute, dock off; no console warnings.
- Cine: choosing an option activates the veil with the next year and outcome line while the old scene is still shown, then swaps and closes; title changes to "The Teacher of the Colonnade", knowledge 2, one choice recorded.
- All 16 branches clicked through with reduced motion: 4 → The City of the Mind (7, 5, 5, 6), 8 → The Long Ember (3, 4, 4, 2, 4, 2, 2, 3), 4 → The Silent Archive (0, 1, 1, −1). `WhatifGame.preview` agrees on all 16. Ending shows kicker, epilogue, 4 echoes with the new `echo` text, 4 decision-log rows, 2 comparison bars and the run history (runs stored with `endingId`, `endingTitle`, `knowledge`, `choiceIds`, `at`).
- Revisit from the decision log rewinds to the earlier scene; keyboard Enter on a focused choice advances the thread; replay starts a new thread; localStorage restore across reload works.
- Mobile 390×844: 0 horizontal overflow on chapter, ending, decision log, homepage and credits; 0 console errors; the ink veil plays; ending echoes, decision log, history and tree fit at 336 px.
- Screenshots reviewed: chapter top (coin plate, Piri Reis plate, new caption, attested-places line), sound panel, cine veil, ending with echoes and comparison, mobile top, mobile ending, mobile decision log, homepage desktop/mobile, credits, cine frame.

Checks after Phase 5 (26 December 2026), same setup, logged in full in `docs/qa-phase5.md`:

- `php -l` on every PHP file: clean. `node --check` on every JS file: clean. `php tools/test-backend.php`: 29 passed, 0 failed (syntax, CSRF, validation, no-database responses; no MySQL was available, so no row was ever written).
- `node tools/qa/phase5-browser.mjs` against the PHP site: **43 passed, 0 failed**. Against the static export in `_site/` with `STATIC=1`: **42 passed, 0 failed**.
- All 16 branches match an independent implementation of the ending rule: The City of the Mind 3, The Fortress of the Scrolls 1, The Quiet Workshop 4, The Long Ember 4, The Silent Archive 4. Every scene and ending shows one reality note; scenes 2–4 show exactly one because line; scenes 1 and the ending show none.
- Camera: 48 BC and 415 AD focus on Alexandria at k 1.8, 642 AD at k 1.9 (lowered to 1.85 in Phase 6), 1486 at k 1.3 on the Venice–Alexandria corridor (re-aimed in Phase 6, see below), endings at overview k 1; the projection constants reproduce the Alexandria city dot in the SVG. The to-scale strip has 14 segments and marks the right period per scene.
- Static export: `window.WHATIF_API` is `null`; links end in `.html`; the account link is gone; no request leaves the page.
- Mobile 390 px: menu button opens the three-link panel and Escape closes it; chapter has no horizontal overflow; reality note is one column; map buttons are at least 40 px.
- Screenshots reviewed (saved to `docs/screenshots/` locally; that folder is gitignored and not in the repository, the images were delivered with the report): `chapter-scene1.png`, `chapter-scene2-because.png`, `chapter-scene3.png`, `chapter-scene4-venice.png`, `chapter-map-focus.png`, `ending-city-of-mind.png`, `home-mobile-menu.png`, `chapter-mobile.png`.

Not covered by automated checks: real audible speech and sound quality on a human browser (voice availability and sound depend on the device), real touch pinch gestures on a physical phone, Safari/iOS rendering, and the live GitHub Pages copy beyond a basic load check (the code uses standard APIs: `clip-path`, `pathLength`, Pointer Events, `IntersectionObserver`, CSS custom properties, Web Speech, Web Audio).

Checks after Phase 6 (26 December 2026), logged in full with every test name in `docs/qa-phase6.md`:

- **Real database.** MariaDB 10.11.7 was installed in user space (no root) and the PHP backend was run against it: `tools/test-backend-db.php` **73 passed, 0 failed** (register, login, hashing, session regeneration, CSRF, duplicate accounts, invalid credentials, throttle, saved threads with server-computed ending, timeline mirror, account isolation, cascade delete, headers, no leaks). Outage and recovery tested with the server stopped and started. `tools/test-backend.php` (no database): 29 passed, 0 failed.
- **Browser suite.** `tools/qa/phase5-browser.mjs`: **49 passed, 0 failed** against PHP without a database; **48 passed, 0 failed** against the rebuilt static export with `STATIC=1`. It now also checks that map labels are not clipped at 1440, 820, 768, 390 and 360 px for all five views.
- **Audio.** `tools/qa/phase6-audio.mjs`: **37 passed, 0 failed**. Found and fixed a load-order bug: `sound.js` loaded after `scenario.js`, so mood music never changed and narration ducking never engaged in a real browser. Gain mapping, sliders, persistence, first-gesture start, fade-out on mute, crossfade, ducking, the narration state machine, pause fallback and the pronunciation text all pass against headless Chromium with a scripted speech engine. No one has listened to it; see `docs/audio-listening-checklist.md`.
- **Accessibility, keyboard, touch, layout.** `tools/qa/phase6-a11y.mjs`: **25 passed, 0 failed**. Footer contrast fixed to WCAG AA; 0 contrast failures on /, chapter, credits and account; keyboard order and 2 px oxblood focus rings verified; reduced motion verified; emulated touch drag, pinch, zone tap, menu, scrolling and a 40 px fixed overflow at 320 px verified; timeline tree scroll fixed.
- **Security.** Independent audit findings R1–R10 all fixed and re-tested: timeline endpoint cannot fatal or leak a path, array parameters produce no PHP warnings, `tools/` and `sql/` blocked by `.htaccess`, per-address throttle, server-side ending check on saved runs, database state checked before auth on runs, `account.php` error allowlist, timing-equalised login, hardened session and headers.
- **Map.** 1486 focus now keeps Antioch, Damascus, Jerusalem, Venice, Rome, Athens, Constantinople and Alexandria inside the frame; Athens label nudged down; 642 AD zoom lowered to 1.85; realm labels for 1486 and the later scenes moved onto land.
- **Screenshots.** Final set in the working copy: `docs/screenshots-web/contact-sheet.webp` (eight-panel overview), eight WebP files and 39 full-resolution PNGs under `docs/screenshots/` (gitignored).

Not verified in Phase 6: a human listening to the audio, any real phone, tablet or Safari, and the cPanel host itself. `docs/audio-listening-checklist.md`, `docs/real-device-checklist.md` and `docs/qa-phase6.md` section 8 list exactly what to check.

Checks after Phase 6.1 (26 December 2026), logged with every test name in `docs/qa-phase6-1.md`:

- **CSRF on `api/timeline.php` (the Phase 6 known limit).** Token required on POST (header or body field), verified with `hash_equals`; token rotated on register, login and logout; origin check (`Origin`/`Referer`/`Sec-Fetch-Site`) rejects cross-origin writes even with a valid token; error codes `csrf_failed`, `session_expired`, `cross_origin`. The chapter script embeds the token, retries once with a fresh token after 403 (expired session recovery), and stays silent when the server is unreachable or there is no database. Static export unchanged.
- **Independent audit (fresh reviewer).** Four confirmed findings fixed: session cookie path now scoped to the app folder (`/whatif/` on a subfolder install), `X-Powered-By` removed from JSON responses, NUL-byte password gives `400 weak_password` instead of 500, account Save button recovers to the sign-in form after a 401. Two `.htaccess` hardening fixes (`includes/` and `data/` blocked, dotfile guard, working `RedirectMatch` fallback).
- **Results.** `tools/test-backend-db.php` **97 passed, 0 failed** (MariaDB 10.11.7); `tools/test-backend.php` **38 passed, 0 failed** (no DB); `tools/qa/phase6-1-csrf.mjs` **37 passed, 0 failed** (PHP + MariaDB, real browser) and **7 passed, 0 failed** (static export); `tools/qa/phase5-browser.mjs` **49/49** PHP no-DB and **48/48** static; `tools/qa/phase6-a11y.mjs` **27/27** (adds emulated landscape rotation); `tools/qa/phase6-audio.mjs` **37/37** on rerun after one timing-flake run (33/37, recorded in the Phase 6.1 record).
- **Subfolder cookie check:** copy served from `/tmp/subtest/whatif` sets `whatif_session ... path=/whatif/; HttpOnly; SameSite=Lax`.
- **Still not verified:** audible audio, real phones and Safari, and the cPanel host. The production database tests are prepared in `docs/cpanel-deployment.md` step 8; they have not been run on cPanel.

Checks after Phase 6.2 (26 December 2026), logged in full in `docs/qa-phase6-2.md`:

- **Design pass with the Impeccable skill.** Detector (headless Chromium, four pages at 1280x800): 136 findings before, 14 after; at 1440/768/390 the totals went from 135/129/101 to 14/9/9. Every remaining finding is one of the three identity rules (Cormorant italic display, Inter labels, warm paper background) and was rejected on purpose. Fixes: label floor 11 px (98 undersized-text findings to 0), chapter rail line moved onto the dots with labels above, compact phone sound dock and footer clearance, redundant kickers removed, straggler and line-length wrapped, credits in one column, failed sign-in keeps the email and focuses the password, equal account button weight, scroll padding, larger touch targets, period strip wraps on wide screens, no-database code wraps cleanly, duplicate map source line trimmed.
- **Results (all suites rerun):** `php -l` clean; `node --check` clean; `tools/test-backend.php` 38/38; `tools/test-backend-db.php` 97/97 (MariaDB 10.11.7); `tools/qa/phase6-1-csrf.mjs` 37/37 PHP + DB and 7/7 static; `tools/qa/phase5-browser.mjs` 49/49 PHP no-DB and 48/48 static; `tools/qa/phase6-a11y.mjs` 27/27; `tools/qa/phase6-audio.mjs` 37/37. Total 340 check results, 0 failed. No Phase 6.1 security fix was changed.
- **Still not verified:** no person looked at the changed pages yet; a real phone, Safari, audible audio and a cPanel host were still not available. Open item: display-size image variants for the 706 KB hero engraving and the 396 KB coin plate.

---

## 4b. Phase 4 task list

Completed:

- Refined homepage and chapter styling within the editorial-museum identity (masthead, contents rows, method, dark band with Galle's Pharos, chapter rail, decision rows, ending layout).
- Historical research file `docs/history-research.md`: verified facts, geography with coordinates, primary and secondary sources with URLs, corrections F1–F9 and S1–S18.
- All corrections applied to `data/scenarios.php` and `credits.php`: Piri Reis map dates and folio, Armada painting medium, Oxyrhynchus papyrus identity, Cleopatra coin date and museum, Serapeum location, Mouseion ending line, Euclid 1482 and Ratdolt 1486 dates, Hero 1575 / 1589 editions, Qaitbay fort 1477, Amr and Cyrus descriptions, softened population and book-number caveats, period strip with the 905–935 gap filled and Modern Egypt added, realm label positions moved onto land, sea lanes corrected (Crete, Adriatic, Constantinople, Aegean, Rome) and relabelled as schematic.
- Interactive map module with zoom, wheel, double-click, drag, pinch, keyboard zone select, zone notes, per-scene realm labels, routes and reach; attested-places list under the figure.
- Scene transition module (`cine.js`, `cine.css`) with single-flight lock, mobile slide variant and reduced-motion shortcut.
- Narration engine improvements (voice ranking, late voices, watchdog, local-voice retry, pronunciation lexicon) and quieter, mobile-lighter procedural sound that suspends when hidden or off.
- Branching engine: decision log with Change buttons, run history, choice echoes, ending kicker and epilogue, `WhatifGame` preview hook.
- Credits page: corrected image credits, object-page links, primary sources, and a link to the research file.
- Tested on headless Chrome at 1440×1000 and 390×844 as logged above.

Incomplete or unverified:

- Audible quality of the browser voice and procedural sound was not checked by ear; only state and labels were verified.
- Touch pinch and drag were not tested on a physical phone.
- Live MySQL timeline mirroring was not re-tested against a database; the endpoint and keys are unchanged.
- The map does not draw political borders or point markers for the Alexandria harbour sites; the Library building's exact site is unknown. Both choices are documented on the page.
- Chapter II and III remain marked "in preparation".

---

## 4c. Phase 5 task list

Completed:

- Audit of the Phase 4 site (`docs/phase5-audit.md`, defects D1–D10) and shared plan (`docs/phase5-plan.md`).
- Gameplay: ending rule honours `min` with conditionals; two new endings; because lines; all 16 paths re-tested.
- History: "What is documented, what is imagined here" on every scene and ending; Phase 5 review of the new claims in `docs/history-research.md` section 8; eight more source links on the scenes.
- Map: per-scene camera focus, corrected JS projection, Alexandria button restored in the page, to-scale period strip.
- Narration and sound: zero-voice message, more pronunciations, mood crossfade.
- Design and mobile: accessible header menu on all pages, readable rail label, duplicated CSS removed, 40 px map buttons, slider value text.
- Backend: accounts, CSRF, saved threads, schema, account page, smoke test, `docs/backend.md`.
- Export and deployment: `tools/build-static.sh`, `WHATIF_STATIC`, `.nojekyll`, docs copied into `_site/`.
- QA: `tools/qa/phase5-browser.mjs`, `docs/qa-phase5.md` with 14 bugs found and fixed; `docs/performance.md`.

Not completed or not verified:

- MySQL-backed register, login and saved-thread paths were not run (no MySQL server here). They are implemented and pass syntax, validation, CSRF and no-database checks only.
- Daily scenarios and community voting were left out deliberately: they do not fit one chapter and would need moderation.
- Speech and sound were not heard; touch gestures were not tried on a physical phone; Safari and iOS were not tested.
- The 1486 map view clips the far-right city labels (Antioch, Damascus, Jerusalem) at the map edge; Venice, Rome, Athens, Constantinople and Alexandria are fully visible.

---

## 4d. Phase 6 task list

Completed:

- Backend verified against a real MariaDB 10.11.7 server (73 checks) plus outage, recovery, re-import and migration runs; fixes from the security audit in `api/timeline.php`, `api/auth.php`, `api/runs.php`, `account.php`, `includes/auth.php`, `includes/bootstrap.php`, `includes/header.php`, `includes/config.php`, `includes/db.php` and the new `.htaccess`.
- Audio: load-order bug fixed (mood and ducking were dead in the browser), fade-out on mute, iOS context resume, ducking tied to speaking state, "Mouseion" pronunciation, and the 37-check audio suite.
- Map: 1486 clipping fixed, label anchors and realm labels moved, camera clip checks added to the browser suite at five widths.
- Accessibility: AA contrast for footer text and muted tokens, 320 px overflow fixed, timeline tree scroll fixed, keyboard, focus, reduced-motion, touch and layout checks (25) added.
- QA: `docs/qa-phase6.md` with every test name, result and evidence; listening and real-device checklists; final screenshots committed.

Not completed or not verified:

- Nobody listened to the audio; no real phone, tablet or Safari was used; the cPanel host was not available. The three checklists cover these.
- No new features were added, as instructed (no daily challenges, voting or new scenarios).

---

## 4e. Phase 6.1 task list

Completed:

- CSRF protection on `api/timeline.php` and every other state-changing endpoint, with token rotation, same-origin checks, expired-session recovery in the chapter and the account Save button, and the static export left untouched.
- Independent security audit: F1 (cookie path), F2 (`X-Powered-By`), F3 (NUL-byte password), F4 (account Save on 401), H1–H2 (`.htaccess`) fixed and tested.
- New tests: `tools/qa/phase6-1-csrf.mjs` (37 PHP + 7 static), CSRF checks in both backend tests, landscape rotation checks in the a11y suite (6b, 6c).
- Docs: `docs/qa-phase6-1.md`, `docs/cpanel-deployment.md`, updated `docs/backend.md`, `sql/schema.sql`, README, checklists.

Not completed or not verified:

- Nobody listened to the audio; no real phone, tablet or Safari was used; no cPanel host was available, so the production database tests were not run.

---

## 4f. Phase 6.2 task list

Completed:

- Ran the Impeccable detector read-only on the rendered site (no live mode, telemetry off) and ran its critique and audit methods as two independent read-only reviews at 1440, 768 and 390 px.
- Fixed the craft findings within the identity: label size floor, rail geometry, sound dock overlap and size, redundant kickers, stragglers, line length, credits layout, failed sign-in recovery, button weight, scroll padding, touch targets, period strip wrapping, code wrapping, heading spacing and the duplicate map credit.
- New record `docs/qa-phase6-2.md` with detector scores before and after, fixes, rejected suggestions, suite results and still-open items.

Not completed or not verified:

- No person has looked at the result yet; real phones, Safari and audible audio were not checked; display-size image variants were not added.

---

## 5. Deploy to cPanel

### Option A — no database (fastest)

1. In cPanel **File Manager**, open `public_html/` (or a subfolder such as `public_html/whatif/`).
2. Upload the project files, keeping the folder structure:
   ```
   index.php  scenario.php  credits.php  account.php  README.md  .htaccess
   api/  assets/  data/  docs/  includes/  sql/
   ```
   `docs/` is optional on the server (it holds the research and standards notes linked from `credits.php` and this README). Upload `.htaccess` too: it returns 404 for `/tools` and `/sql`, turns off directory listing, adds security headers and removes `X-Powered-By`. Without it the site still works, but the test scripts in `tools/` would be downloadable; if your host ignores `.htaccess`, delete `tools/` on the server after uploading.
   You can upload a ZIP of the folder and use **Extract** in File Manager.
3. In cPanel **MultiPHP Manager**, make sure the domain uses **PHP 8.0 or newer** (8.2 recommended).
4. File permissions: folders `755`, files `644` (defaults from Extract are usually correct). No folder needs to be writable.
5. Visit `https://your-domain.com/` (or `/whatif/`). The homepage is the index; the scenario is at `/scenario.php?slug=alexandria`.
6. That is all. Local storage keeps each visitor's timeline in their browser.

### Option B — with MySQL (remember timelines server-side)

1. In cPanel **MySQL® Databases**: create a database (e.g. `whatif_db`) and a user with a strong password; add the user to the database with **ALL PRIVILEGES**. Note the full names, which on cPanel look like `account_whatif_db` and `account_user`.
2. Open **phpMyAdmin**, select that database, go to **Import**, and import `sql/schema.sql`. It creates three tables: `timeline_runs` (timeline mirror), `users` (accounts) and `user_runs` (saved threads). Every statement uses `CREATE TABLE IF NOT EXISTS`, so importing again is safe.
3. Edit `includes/config.php` and fill in the defaults (or set the environment variables `WHATIF_DB_HOST`, `WHATIF_DB_NAME`, `WHATIF_DB_USER`, `WHATIF_DB_PASS` in your hosting panel):
   ```php
   'host' => 'localhost',
   'name' => 'account_whatif_db',
   'user' => 'account_user',
   'pass' => 'your-password',
   ```
4. Save the file. Check `https://your-domain.com/api/timeline.php?scenario=alexandria` — it should return `{"ok":true,"persisted":true,"ids":null}` on a first visit. Check `https://your-domain.com/api/auth.php?action=csrf` — it should return `{"ok":true,"csrf":"…","db":true,"user":null}`.
5. Open `https://your-domain.com/account.php`, register a test account (password at least 10 characters), finish a thread in the chapter, and press "Save thread to this account". If any step fails, read `docs/backend.md` section 6 for the first checks to run.
6. If the database settings are wrong, the site still works: `db.php` logs the error and returns `null`, the API answers `persisted:false` or `db_not_configured`, and the browser keeps using localStorage.

### Subfolder installs

Everything uses relative paths (`assets/...`, `api/...`, `index.php`). Uploading into `public_html/whatif/` works without changes.

### Updates

CSS and JS links include a `?v=<filemtime>` stamp, so a browser fetches the new file as soon as you overwrite it on the server.

### GitHub Pages (static export)

GitHub Pages cannot run PHP. The `gh-pages` branch holds the built copy (`index.html`, `scenario.html`, `credits.html`, `404.html`, `assets/`, `docs/`, `.nojekyll`).

**Automatic:** `.github/workflows/pages-export.yml` runs on every push to `main` (and on manual dispatch): it runs `bash tools/build-static.sh` on the runner, then copies `_site/` into `gh-pages` and pushes that branch. Requirements: GitHub Actions enabled for the repository, Pages set to the `gh-pages` branch, and workflow permission "Read and write" (the file asks for `contents: write`). Check the **Actions** tab after a push; the job is called "Rebuild GitHub Pages export".

**Manual** (if Actions is unavailable, or to publish from your own machine):

```bash
# needs PHP 8 on your PATH
bash tools/build-static.sh              # writes _site/ (gitignored on main)

# preview the export locally
php -S 127.0.0.1:8000 -t _site
# open http://127.0.0.1:8000/index.html and /scenario.html

# publish the export to gh-pages
git worktree add /tmp/whatif-ghp gh-pages   # or: git fetch origin gh-pages:gh-pages
git -C /tmp/whatif-ghp rm -rq . && cp -r _site/. /tmp/whatif-ghp/
git -C /tmp/whatif-ghp add -A
git -C /tmp/whatif-ghp commit -m "Publish static export"
git -C /tmp/whatif-ghp push origin gh-pages
git worktree remove /tmp/whatif-ghp
```

In the GitHub repository settings, **Pages** must point to the `gh-pages` branch, folder `/ (root)`. On Pages there is no account link and no timeline mirror: `window.WHATIF_API` is `null`. Everything else (chapter, 16 branches, five endings, map camera, narration, sound) works the same as in PHP mode. `docs/` links in the credits page resolve to `docs/*.md` inside the export.

What works where:

| | GitHub Pages | cPanel PHP, no database | cPanel PHP + MySQL |
| --- | --- | --- | --- |
| Homepage, chapter, all 16 branches, five endings | yes | yes | yes |
| Map, camera, narration, sound, to-scale strip | yes | yes | yes |
| Timeline kept in localStorage | yes | yes | yes |
| Timeline mirrored server-side | no | no (`persisted:false`) | yes |
| Accounts and saved threads | no | no | yes (API tested against MariaDB 10.11; cPanel host not yet) |

---

## 6. Adding the next scenario

1. In `data/scenarios.php`, change the card's `status` from `soon` to `playable`.
2. Add a scenario array beside `alexandria` with the same keys: `slug`, `title`, `question`, `era`, `intro`, `maxKnowledge`, `routes`, `nodes` (each with `year`, `place`, `title`, `text`, `note`, `caption`, `choices`) and `endings`.
3. Give each choice an `id`, `label`, `hint`, `tag`, `outcome`, `echo`, `knowledge`, `routes` and `ripple`. `echo` is the short consequence line shown at the ending (it falls back to `outcome`). `routes` refers to keys in that scenario's `routes` map.
4. Endings can add `kicker` and `epilogue`, and `requires` / `excludes` lists of choice ids for finer control beside `min`. Endings are tested in order; a conditional ending now also needs its `min` (or `max`) score. Put the most specific ending first.
5. Optional Phase 5 keys: a node or ending can carry `reality: ['documented' => '…', 'imagined' => '…']` (shown as the documented / imagined block) and `mapFocus: ['lat' => …, 'lon' => …, 'k' => …]` (camera target for a node or ending). Nodes 2–4 can carry `because` (choice id to `['from' => '48 BC', 't' => '…']`).
6. `scenario.php?slug=<new-slug>` plays it immediately; the homepage card, transition, map, tree, decision log and endings are driven by the data — no new JavaScript is needed. The script order stays the same: `includes/footer.php` loads `sound.js` first, then the page scripts in `scenario.php` (`core.js`, `narration.js`, `map.js`, `cine.js`, `scenario.js`).

Map fields for a scenario: `cities` (name, `lat`, `lon`, `size`), `regions` (label, `lat`, `lon`, `rx`, `ry`, `rot`, `rule`, `note`), `routes` (`via` as `[lat, lon]` waypoints, `city` key to light up), `seas`, `islands`, `riversLabel`, `mapRealm` per scene and per ending, and `periods` (name, `start`, `end`, `note`). The base map (`data/geo/mediterranean.php`) covers the Eastern Mediterranean only; for another part of the world, change the bounding box in `tools/build-map-data.php` and rebuild.
