# WHAT IF? — Phase 5 plan: ownership and shared interfaces

Read `docs/standards.md` first. This file only lists what changes in Phase 5. Nothing in the Phase 4 API contracts is renamed or removed.

## 1. Workstreams and file ownership (Phase 5)

| # | Agent | Owns | Does not touch |
| --- | --- | --- | --- |
| 1 | UI/UX Design Director | `includes/header.php`, `includes/footer.php`, `assets/css/whatif.css` | scenario content |
| 2 | Historical Researcher | `docs/history-research.md` (Phase 5 section), proposed data text; lead applies to `data/scenarios.php`, `credits.php` | JS, CSS |
| 3 | Map and Geographical Specialist | `assets/js/map.js`, `assets/css/map.css`, `includes/map.php` | `data/scenarios.php` (lead adds data) |
| 4 | Audio and Sound Design Engineer | `assets/js/sound.js` | narration |
| 5 | Narration and Voice Experience Specialist | `assets/js/narration.js` | sound |
| 6 | Gameplay and Branching Story Engineer | `assets/js/scenario.js` | data (lead), CSS |
| 7 | Visual Storytelling and Animation Specialist | `assets/js/core.js`, chapter markup in `scenario.php` (lead applies), `assets/css/scenario.css` | map SVG internals |
| 8 | Backend and Database Engineer | `sql/schema.sql`, `includes/db.php`, `includes/auth.php` (new), `api/auth.php` (new), `api/runs.php` (new), `api/timeline.php`, `account.php` (new), `docs/backend.md`, `tools/test-backend.php` | front-end scenario JS |
| 9 | Performance and Mobile Engineer | `docs/performance.md`, review across CSS/HTML (lead applies), `tools/build-static.sh` | scenario content |
| 10 | Independent QA and Critical Reviewer | `docs/qa-phase5.md` | code |

The lead owns `data/scenarios.php`, `scenario.php`, `credits.php`, `index.php`, `README.md`, `docs/phase5-*.md`, the static export and all commits. Only the lead commits.

## 2. Data schema additions (`data/scenarios.php`, all optional, existing keys unchanged)

```php
'node' => [
  ...,                                  // every Phase 4 key unchanged
  'reality' => [                        // shown under the beats in every scene
      'documented' => 'one paragraph, source-backed',
      'imagined'   => 'one paragraph, plainly fictional',
  ],
  'because' => [                        // react to an earlier choice: choiceId => line
      'open' => ['from' => '48 BC', 't' => 'one line, fiction, shown when that choice was made'],
  ],
  'mapFocus' => ['lat' => 31.2, 'lon' => 29.92, 'k' => 2.2],   // camera target for this scene
],
'ending' => [
  ...,                                  // every Phase 4 key unchanged
  'requires' => ['keep'],               // now combined with 'min' when both are present
  'min' => 2,
  'reality' => ['documented' => '...', 'imagined' => '...'],
],
```

Ending rule (unchanged order, one clarification):

1. The first ending whose `requires`/`excludes` match AND whose `min` (if any) is reached wins.
2. Otherwise the first ending without `requires`/`excludes` whose `min` is reached wins.
3. Otherwise the last ending is used.

`state.choices` shape is unchanged. localStorage keys are unchanged (`whatif.timeline.<slug>.v1`, `whatif.history.<slug>.v1`, `whatif.narration.v1`, `whatif.sound.v1`). No new storage key is required.

## 3. JavaScript interfaces (additions only)

- `window.WhatifMap.setScene({ year, knowledge, routes, ripple, focus? })`: `focus` is `{lat, lon, k}`. When present and different from the last focus, the camera glides to it (instant with reduced motion). `reset()` returns to the overview. `focusAlexandria()` stays.
- `window.WhatifGame`: existing `version`, `preview(ids)`, `state()`, `history()` stay. `preview` uses the updated ending rule.
- `window.WhatifNarrator`, `window.WhatifSound`, `window.WhatifCine`: signatures unchanged.
- DOM ids added: `#navToggle` (mobile menu button), `#mapFocus` (Alexandria focus), `#realmScale` (proportional period bar), `.because` and `.reality` blocks inside `#storyBody`, `#siteNav` (nav id).

## 4. CSS

- New rules for `.site-head__menu` go in `whatif.css`.
- Duplicate `.map*` rules are removed from `scenario.css`; `map.css` is the only owner of map visuals.
- Duplicate `.cine*` rules are removed from `scenario.css`; `cine.css` is the only owner.
- New chapter rules (`.because`, `.reality`, `.realm-scale`, `.map-btn--text`) go in `scenario.css` (and `.map-btn--text` in `map.css`).
- Tokens are not redefined. Square corners, hairline rules, no shadows, no gradients.

## 5. Static export

- `WHATIF_STATIC=1` (env var) makes `scenario.php` emit `window.WHATIF_API = null;`, so the static build never calls a PHP endpoint.
- `tools/build-static.sh` renders `index`, `scenario`, `credits` and the 404 page through a local PHP server, rewrites `.php` links to `.html`, copies assets and docs into `_site/`, and writes `.nojekyll`. The gh-pages branch is updated from `_site/`.

## 6. Verification

- PHP: `php -l` on every PHP file; local server; pages 200; unknown slug 404.
- Browser: headless Chromium at 1440 x 1000 and 390 x 844, all 16 branches, map focus/zoom/pick, narration states, sound states, reduced motion, console and overflow checks.
- Backend: tested on the PHP server in no-database mode plus validation, CSRF and method checks. MySQL-backed paths cannot be run here and will be reported as not run.
