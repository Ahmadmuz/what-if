# WHAT IF? — visual animation prototype

An interactive alternate-history experience. This folder is a working prototype for **Chapter I — The Library That Never Burned**, plus the animation system that later chapters will reuse.

- Repository: <https://github.com/Ahmadmuz/what-if>
- Live preview: <https://ahmadmuz.github.io/what-if/> — a static export of the site served by GitHub Pages (GitHub Pages cannot run PHP). The PHP source on `main` is the version to upload to cPanel.

- Stack: **PHP 8 + HTML + CSS + vanilla JavaScript + SVG + Canvas**. No Python, no AI image generation, no paid services, no external APIs, no third-party animation or icon library.
- Everything runs on ordinary **cPanel shared hosting**.
- MySQL is optional and used only to remember a visitor's timeline across devices/sessions when local storage is cleared. The site renders and plays without it.

---

## 1. What is in the prototype

| File | What it does |
| --- | --- |
| `index.php` | Cinematic homepage: animated Alexandria-by-night hero (SVG + Canvas particles), kinetic title, scenario ticker, scenario cards, how-it-works steps, closing call to action |
| `scenario.php` | Chapter I: story scenes, decisions, animated historical timeline rail, interactive SVG map (zoom, pan, territories, trade routes), branching decision tree, cinematic transition overlay |
| `credits.php` | All asset credits, font licences and a vetted list of free historical asset sources |
| `data/scenarios.php` | All scenario content in one place (cards, scenes, choices, scores, endings, routes) |
| `includes/art.php` | Hand-written SVG artwork: hero scene, three card illustrations, map, small icons |
| `includes/header.php`, `footer.php`, `bootstrap.php`, `db.php`, `config.php` | Shared page chrome, helpers, optional database connection |
| `assets/css/whatif.css` | Design tokens, homepage and inner pages |
| `assets/css/scenario.css` | Scenario layout, map, tree, overlay |
| `assets/css/fonts.css`, `assets/fonts/` | Locally stored Cormorant Garamond and Inter (SIL OFL 1.1) |
| `assets/js/core.js` | Homepage: header state, reveal on scroll, card spotlight, hero parallax, particle canvas |
| `assets/js/scenario.js` | Scenario engine: state, story render, transition, map, tree |
| `api/timeline.php` | Optional JSON endpoint that saves/loads a timeline run (MySQL) |
| `sql/schema.sql` | One table for optional timeline persistence |

`assets/img/` holds only two tiny hand-made SVGs (favicon and grain texture). There are no AI-generated images.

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
| Hero scene, card art, map, icons, favicon, grain | Drawn for this project in `includes/art.php` | Original work, no restriction |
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

Not covered by automated checks: real touch pinch gestures on a physical phone, and Safari/iOS rendering (the code uses standard APIs: `clip-path`, `pathLength`, Pointer Events, `IntersectionObserver`, CSS custom properties).

---

## 5. Deploy to cPanel

### Option A — no database (fastest)

1. In cPanel **File Manager**, open `public_html/` (or a subfolder such as `public_html/whatif/`).
2. Upload the project files, keeping the folder structure:
   ```
   index.php  scenario.php  credits.php  README.md
   api/  assets/  data/  includes/  sql/
   ```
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
3. Give each choice an `id`, `label`, `hint`, `tag`, `outcome`, `knowledge`, `routes` and `ripple`. `routes` refers to keys in that scenario's `routes` map.
4. `scenario.php?slug=<new-slug>` plays it immediately; the homepage card, transition, map, tree and endings are driven by the data — no new JavaScript is needed.

For a new map, copy `art_map()` in `includes/art.php`, replace the region paths, labels, city coordinates and route paths, and update `REGION_RULES` and `routes` to match.
