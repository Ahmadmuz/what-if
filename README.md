# WHAT IF? — visual animation prototype

An interactive alternate-history experience. This folder is a working prototype for **Chapter I — The Library That Never Burned**, plus the animation system that later chapters will reuse.

- Repository: <https://github.com/Ahmadmuz/what-if>
- Live preview: <https://ahmadmuz.github.io/what-if/> — a static export of the site served by GitHub Pages (GitHub Pages cannot run PHP). The PHP source on `main` is the version to upload to cPanel.

- Stack: **PHP 8 + HTML + CSS + vanilla JavaScript + SVG + Canvas + Web Speech + Web Audio**. No Python, no AI image generation, no paid services, no external APIs, no third-party animation or icon library, no audio files.
- Everything runs on ordinary **cPanel shared hosting**.
- MySQL is optional and used only to remember a visitor's timeline across devices/sessions when local storage is cleared. The site renders and plays without it.

---

## 1. What is in the prototype

| File | What it does |
| --- | --- |
| `index.php` | Cinematic homepage: animated Alexandria-by-night hero (SVG + Canvas particles), kinetic title, scenario ticker, scenario cards, how-it-works steps, closing call to action |
| `scenario.php` | Chapter I: narrated scene beats, decisions, realm-period strip, interactive map of the Eastern Mediterranean, branching decision tree, cinematic transition overlay |
| `credits.php` | All asset credits, font licences, base-map and data sources, narration and sound notes |
| `data/scenarios.php` | All scenario content: cards, short narration beats, choices, scores, endings, figures, sourced stats, realm chronology, map regions and sea lanes |
| `data/geo/mediterranean.php` | Generated base map: Natural Earth coastlines and rivers projected for the map |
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
| `sql/schema.sql` | One table for optional timeline persistence |

`assets/img/` holds the favicon and grain SVG, and `assets/img/history/` holds nine authentic public-domain historical images (paintings, engravings, a coin, a manuscript map, a papyrus, a woodcut). Every picture is shown with its date, maker and credit, and later reconstructions are labelled as reconstructions. There are no AI-generated images.

Chapter page assets load in this order: CSS `whatif.css`, `scenario.css`, `map.css`, `cine.css`; JS `narration.js`, `map.js`, `cine.js`, `scenario.js`, `sound.js`.

---

## 2a. Design direction

WHAT IF? is styled as a **printed history journal and a museum exhibition**, not a dark template.

- **Palette:** warm paper (`#f2ead9`), deeper paper, ink (`#1f1a15`), and one oxblood accent (`#8e2f1d`). Ochre is used only on dark panels. Real images supply all other colour.
- **Type:** Cormorant Garamond for display and narration lines; Inter for labels, captions and controls. Labels are small, uppercase and letter-spaced. Headings are large and tight.
- **Surfaces:** square corners, hairline rules, no shadows, no glow, no glass, no gradient backgrounds. The homepage has no particles, no pointer spotlight and no parallax: motion is limited to a short rise on scroll and the scene change.
- **Homepage:** a masthead with a large headline beside a framed historical plate and caption; an issue strip; a table of contents with numbered rows, thumbnails and captions (open chapters highlighted, chapters in preparation muted); a three-column method section; a dark closing band.
- **Chapter page (the exhibition):** a sticky chapter rail, then a reading column (scene label, title, realm, narration console, framed picture plate with caption, narration beats set like pull-quotes, knowledge meter, full-width decision rows) beside a sticky map set as an atlas figure with a figure number, legend, live hint line and source note. Below: the Alexandria timeline strip, the branching tree and a reality-check footnote.
- **Captions** follow one pattern everywhere: kind label (Reconstruction / Artefact / Map / Painting / Woodcut), title in italic serif, one explanatory line, then the credit.
- **Ending:** an editorial result page — unlock stamp, thread tags, a two-column comparison of real history and your thread (the fictional side marked as fiction), two bar pairs, three consequences, and replay / contents actions.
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

- **Layers:** a sea wash, wind, fire crackle, and a soft tone pad per scene mood (`home`, `fire`, `crowd`, `treaty`, `press`, `ending`), plus one-shot effects (`choice`, `shift`, `back`, `tick`, `chime`).
- **Dock:** a small bar on every page lets the visitor turn sound on or off, open the mix panel (`Music` and `Effects` sliders, master mute) and see the state. The choice is saved in `localStorage` (`whatif.sound.v1`).
- **Autoplay rule:** the audio context is created only after a real click or tap. Sound never starts on page load.
- **Narration priority:** while the narrator is speaking, the engine lowers music and ambience (`setDuck(true)`) so the voice stays clear.

### Accurate maps

The story map (`includes/map.php`) uses **real geography from Natural Earth 1:50m** (public domain): land and river centrelines, clipped to longitude 8–44 and latitude 22–46.5 and drawn with a Mercator projection (`includes/geo.php`). `tools/build-map-data.php` builds `data/geo/mediterranean.php` from the GeoJSON. To rebuild:

```bash
curl -LO https://raw.githubusercontent.com/nvkelso/natural-earth-vector/master/geojson/ne_50m_land.geojson
curl -LO https://raw.githubusercontent.com/nvkelso/natural-earth-vector/master/geojson/ne_50m_rivers_lake_centerlines.geojson
php tools/build-map-data.php ne_50m_land.geojson ne_50m_rivers_lake_centerlines.geojson
```

- **No invented borders.** Real political borders for these periods are disputed and hard to verify, so the map draws **none**. It shows coastlines, rivers, real cities at their true latitude and longitude, and a text label for the realm that held the area in each year (checked against the sources listed on each scene). The period strip on the page shows the full chronology.
- **Fictional overlay is labelled.** The soft golden &ldquo;reach of the Library&rdquo; zones and the glowing sea lanes are part of the alternate timeline. The legend says *fictional*. Sea lanes follow real sailing directions as latitude/longitude waypoints (Alexandria → Levant → Cyprus → Myra → Rhodes → Crete → Sicily → Puteoli → Rome, the Aegean, Constantinople, the Levant, Venice, the Red Sea route).
- **Cities and regions** are data, not strings: `cities`, `regions`, `routes` and `periods` in `data/scenarios.php`, with each region clickable or keyboard-focusable to show a short, factual note.
- **Ending comparison:** each ending shows documented history beside the alternate timeline as bars. Alternate numbers are marked as fictional estimates; documented numbers carry their source.

### State

`state.choices` is an ordered list of decisions. Everything else is derived:

- `knowledge()` sums the choice scores; it drives the meter, ending and how much of the map lights up.
- `endingFor(k)` picks the ending (>= 5 **The City of the Mind**, >= 2 **The Long Ember**, otherwise **The Silent Archive**).
- The timeline is saved to `localStorage` as `{v:1, ids:[...]}`, then rebuilt from the scenario file so stale data is ignored. A best-effort `fetch` mirrors it to `api/timeline.php` if MySQL is configured. On first visit with no local state, the page restores from the server.

### Accessibility and performance

- `prefers-reduced-motion: reduce`: particles are not created, all CSS animation and transitions are removed, the cinematic overlay is skipped (instant swap), tree links show drawn, and map pulses/city glow are static. Verified in testing.
- Keyboard: skip link, visible focus rings, real buttons for choices/rail/tree, `aria-live` story body, `aria-current` on the rail, focus moves to the scene title after a shift.
- Images: all artwork is inline SVG (no large raster images to lazy-load). If you add photographs later, use `<img loading="lazy" decoding="async">` with explicit width/height.
- Fonts: two `woff2` families stored locally and preloaded; `font-display: swap`.
- Scroll listeners are passive and throttled by `requestAnimationFrame`. All animations use `transform`, `opacity` or `clip-path` (compositor-friendly). Plain `php -S` serves the full homepage in ~38 KB of HTML.

---

## 3. Free assets and libraries

### Used in this prototype

| Asset | Source | Licence / credit |
| --- | --- | --- |
| Cormorant Garamond (500–700, italic 500) | Google Fonts, stored locally | SIL OFL 1.1 — Christian Thalmann / Catharsis Fonts |
| Inter (400–600) | Google Fonts, stored locally | SIL OFL 1.1 — Rasmus Andersson |
| Icons, favicon, grain | Drawn for this project in `includes/art.php` and `assets/img/` | Original work, no restriction |
| Historical images (9 files, `assets/img/history/`) | Wikimedia Commons: von Corven engraving, Cleopatra VII tetradrachm (Ascalon), Mitchell *Hypatia* (1885), Piri Reis map of Alexandria (Walters W.658), Josse Bade press woodcut (1511), P.Oxy. LXXVII 5101 papyrus, *English Ships and the Spanish Armada, August 1588* (RMG BHC0262), Thomas Cole *The Course of Empire: Destruction* (1836), Philip Galle *Pharos* (1572) | Public domain; full list with links on `credits.php` |
| Old SVG hero scene and card illustrations | Drawn for this project in `includes/art.php` | No longer used on the page; kept for reuse |
| Map coastlines and rivers | Natural Earth 1:50m physical layers (land, rivers), via `nvkelso/natural-earth-vector` | Public domain |
| Narration voice | Browser `SpeechSynthesis` (or a recorded track added by you) | None needed; browser-dependent |
| Music and sound effects | Synthesised in `assets/js/sound.js` (Web Audio API) | Original work, no audio files |
| JavaScript | Written for this project | No library |

No icon library is loaded. **Nothing paid, nothing AI-generated.**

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

What was checked for this prototype:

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

Not covered by automated checks: real audible speech and sound quality on a human browser (voice availability and sound depend on the device), real touch pinch gestures on a physical phone, Safari/iOS rendering, and the live GitHub Pages copy beyond a basic load check (the code uses standard APIs: `clip-path`, `pathLength`, Pointer Events, `IntersectionObserver`, CSS custom properties, Web Speech, Web Audio).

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

## 5. Deploy to cPanel

### Option A — no database (fastest)

1. In cPanel **File Manager**, open `public_html/` (or a subfolder such as `public_html/whatif/`).
2. Upload the project files, keeping the folder structure:
   ```
   index.php  scenario.php  credits.php  README.md
   api/  assets/  data/  docs/  includes/  sql/
   ```
   `docs/` is optional on the server (it holds the research and standards notes linked from `credits.php` and this README).
   You can upload a ZIP of the folder and use **Extract** in File Manager.
3. In cPanel **MultiPHP Manager**, make sure the domain uses **PHP 8.0 or newer** (8.2 recommended).
4. File permissions: folders `755`, files `644` (defaults from Extract are usually correct). No folder needs to be writable.
5. Visit `https://your-domain.com/` (or `/whatif/`). The homepage is the index; the scenario is at `/scenario.php?slug=alexandria`.
6. That is all. Local storage keeps each visitor's timeline in their browser.

### Option B — with MySQL (remember timelines server-side)

1. In cPanel **MySQL® Databases**: create a database (e.g. `whatif_db`) and a user with a strong password; add the user to the database with **ALL PRIVILEGES**. Note the full names, which on cPanel look like `account_whatif_db` and `account_user`.
2. Open **phpMyAdmin**, select that database, go to **Import**, and import `sql/schema.sql`. It creates one table, `timeline_runs`.
3. Edit `includes/config.php` and fill in the defaults (or set the environment variables `WHATIF_DB_HOST`, `WHATIF_DB_NAME`, `WHATIF_DB_USER`, `WHATIF_DB_PASS` in your hosting panel):
   ```php
   'host' => 'localhost',
   'name' => 'account_whatif_db',
   'user' => 'account_user',
   'pass' => 'your-password',
   ```
4. Save the file. Check `https://your-domain.com/api/timeline.php?scenario=alexandria` — it should return `{"ok":true,"persisted":true,"ids":null}` on a first visit.
5. If the database settings are wrong, the site still works: `db.php` logs the error and returns `null`, the API answers `persisted:false`, and the browser keeps using localStorage.

### Subfolder installs

Everything uses relative paths (`assets/...`, `api/...`, `index.php`). Uploading into `public_html/whatif/` works without changes.

### Updates

CSS and JS links include a `?v=<filemtime>` stamp, so a browser fetches the new file as soon as you overwrite it on the server.

---

## 6. Adding the next scenario

1. In `data/scenarios.php`, change the card's `status` from `soon` to `playable`.
2. Add a scenario array beside `alexandria` with the same keys: `slug`, `title`, `question`, `era`, `intro`, `maxKnowledge`, `routes`, `nodes` (each with `year`, `place`, `title`, `text`, `note`, `caption`, `choices`) and `endings`.
3. Give each choice an `id`, `label`, `hint`, `tag`, `outcome`, `echo`, `knowledge`, `routes` and `ripple`. `echo` is the short consequence line shown at the ending (it falls back to `outcome`). `routes` refers to keys in that scenario's `routes` map.
4. Endings can add `kicker` and `epilogue`, and `requires` / `excludes` lists of choice ids for finer control beside `min`.
5. `scenario.php?slug=<new-slug>` plays it immediately; the homepage card, transition, map, tree, decision log and endings are driven by the data — no new JavaScript is needed. The script order in `scenario.php` (`narration.js`, `map.js`, `cine.js`, `scenario.js`) stays the same.

Map fields for a scenario: `cities` (name, `lat`, `lon`, `size`), `regions` (label, `lat`, `lon`, `rx`, `ry`, `rot`, `rule`, `note`), `routes` (`via` as `[lat, lon]` waypoints, `city` key to light up), `seas`, `islands`, `riversLabel`, `mapRealm` per scene and per ending, and `periods` (name, `start`, `end`, `note`). The base map (`data/geo/mediterranean.php`) covers the Eastern Mediterranean only; for another part of the world, change the bounding box in `tools/build-map-data.php` and rebuild.
