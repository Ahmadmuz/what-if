# WHAT IF? — Phase 5 QA record (workstream 10)

Screenshots named in this file were written to `docs/screenshots/` during the runs. That folder is gitignored and not part of the repository (about 8 MB of PNG files); the images were delivered with the Phase 5 report.

Date: 26 December 2026. Reviewer stance: find problems first, then verify each fix. All tests were run against the PHP site on a local PHP 8.4.23 server (`php -S 127.0.0.1:8099`, 8 workers) and the static export in `_site/`. Browser: headless Chromium 161 through Playwright, viewports 1440 x 1000 and 390 x 844, reduced-motion emulation where stated.

## 1. Test runs

| Run | Command | Result |
| --- | --- | --- |
| PHP syntax | `php -l` on every `.php` file (32 files) | 0 syntax errors |
| JS syntax | `node --check assets/js/*.js` | 0 errors |
| Backend smoke test | `php tools/test-backend.php` | 29 passed, 0 failed |
| Browser suite (PHP mode) | `node tools/qa/phase5-browser.mjs` | 43 passed, 0 failed |
| Browser suite (static export) | `STATIC=1 BASE=http://127.0.0.1:8098 node tools/qa/phase5-browser.mjs` | see section 4 below |
| Live Pages | `curl` and browser load of `https://ahmadmuz.github.io/what-if/` after push | see section 5 below |

## 2. What the browser suite covers

- **All 16 decision paths** (reduced motion, so each click is a clean state change): UI ending, `WhatifGame.state()` and `WhatifGame.preview()` all match an independent reference implementation of the ending rule. Result: 3 x The City of the Mind, 4 x The Quiet Workshop, 1 x The Fortress of the Scrolls, 4 x The Long Ember, 4 x The Silent Archive.
- **Structure on every path**: 4 echoes, 4 decision-log rows, 4 chosen tree nodes, 1 ending node, 1 reality note on every scene and ending, exactly 1 "because" line on scenes 2-4 and none on scene 1 or the ending.
- **Camera**: 48 BC and 415 -> Alexandria centred at k 1.8; 642 -> k 1.9 on Alexandria and the Delta; 1486 -> k 1.3 framing Venice, Rome, Athens, Constantinople and Alexandria together; every ending -> overview k 1. The Alexandria button gives k 3.2; Reset returns to k 1. One assertion also checks that the JS Mercator projection constants reproduce the Alexandria city dot in the SVG (within 0.6 map units), so a wrong bbox order cannot pass silently.
- **Realm strip**: to-scale bar has 14 segments; current segment is Ptolemaic (-305) at 48 BC, Eastern Roman (395) at 415 AD, Modern Egypt (1914) at the ending; selecting a period highlights its segment and prints its note.
- **Sound**: stays off until clicked; turns on with AudioContext `running`; stays running after a scene change (mood crossfade); turns off again.
- **Narration**: switch shows controls, preference is stored; the note either names the device voice or explains that the device reports no installed voices (headless Chromium reports zero voices, so the new message is what was verified).
- **Mobile (390 px)**: menu button visible, nav hidden, opens with three links, Escape closes, link opens Credits; chapter has 0 px overflow, single-column reality note, 40 px map buttons; scene 2 shows the because line and the camera focus; console clean.
- **Pages**: `/`, `/credits.php`, `/account.php`, unknown slug (404 page) load with expected content and no console errors other than the intentional 404 status itself.
- **Static export run** repeats the same suite with `STATIC=1`: `window.WHATIF_API === null`, `.html` links, same 16 branches.

## 3. Bugs found and fixed in this phase

| ID | Bug (reproducible before the fix) | Fix | Verified |
| --- | --- | --- | --- |
| Q1 | Open a path like A, A, A, B (open gates, guard, trade, keep the machines). Score 5. Old rule gave The City of the Mind, whose text and bars say the ideas were shared, while that ending's own echo said "The press printed nothing". | Ending rule now honours `min` with `requires`/`excludes`; new endings The Quiet Workshop and The Fortress of the Scrolls; City of the Mind requires `open` + `spread` and score 5. | mask 8 and mask 14 assertions; all 16 paths re-checked. |
| Q2 | Scenes 2-4 read the same text whatever was chosen before. | `because` lines in data + `renderBecause()`; one line, labelled fiction, chosen by the latest earlier matching choice. | every path asserted to show exactly one because line on scenes 2-4. |
| Q3 | 415 AD opened with "Hypatia teaches ... beneath the Library's colonnade" as plain narration, while its own "Go deeper" said the royal quarter was waste land. | `reality` notes (documented / imagined) under every scene and ending. | screenshot review and DOM count on each scene. |
| Q4 | Chapter on a phone: header nav hidden with no menu; Chapters, Method, Credits unreachable except in the footer. | Menu button + panel, shared through `core.js` (now also loaded on the chapter page). | mobile assertions. |
| Q5 | After the first decision the map never moved again; the `#mapFocus` button existed only in `map.js`, not in the page. | `mapFocus` per scene, Mercator projection in `map.js` from SVG `data-bbox` / `data-merc-top`, Alexandria button rendered in the map controls. | camera assertions; screenshots `chapter-scene4-venice.png`, `chapter-map-focus.png`. |
| Q6 | Dying Library CSS: about 90 lines of map rules and 35 lines of cine rules were duplicated in `scenario.css`. | Removed; `map.css` and `cine.css` are the only owners. | grep shows no `.map*`/`.cine*` selectors left in `scenario.css`; screenshots unchanged. |
| Q7 | `api/timeline.php` was called from the static GitHub Pages export, failing after every decision. | `whatif_is_static()`; `WHATIF_STATIC=1` renders `window.WHATIF_API = null`; static build script uses it. | static run asserts `WHATIF_API === null`; no failed requests. |
| Q8 | Sound mood change stopped every node at once (audible hard cut between fire crackle and press thump). | 300 ms bus fade-down, swap generators, fade-up; pending swaps cancelled on enable/disable. | unit-level: sound stays `running` after decision; by-ear quality not verified here. |
| Q9 | Narrator supported but zero device voices: switch did nothing and status read "Ended". | `fillVoices()` shows "no installed speech voices" note; restores the normal note when voices appear. | headless run (0 voices) asserts the message. |
| Q10 | Rail chapter label clipped at 1440 px ("CHAPTER I · THE LIBRARY THAT NEV..."). | Label width 300 px, rail track offset matched. | assertion `scrollWidth <= clientWidth`. |
| Q11 | Map buttons 36 px on mobile. | 40 x 40 px (text button auto width). | mobile assertion. |
| Q12 | Sound sliders had no readable value text for screen readers. | `aria-valuetext` updated on change. | code review; not announced in headless. |
| Q13 | "Three timelines" on the homepage after the ending set grew. | Now "Five timelines". | page content assertion. |
| Q14 | Map camera targets landed in the wrong place: screenshots showed the 1486 view on Egypt instead of the Venice-Alexandria corridor.  read the SVG's `data-bbox` as [lonMin, lonMax, ...] while `includes/geo.php` stores [lonMin, latMin, lonMax, latMax], so the JS projection scale was 64.3 instead of 25. Tests only checked zoom level and the focus key, so they passed. | Read the bbox in the stored order; add a projection assertion against the Alexandria dot; retune the four scene focuses after reviewing real screenshots (k 1.8 city views, k 1.9 Delta, k 1.3 corridor); show attested places from k 1.8 on so the city views keep that layer. | 43/43 browser checks; screenshots `chapter-scene1.png`, `chapter-scene2-because.png`, `chapter-scene3.png`, `chapter-scene4-venice.png` reviewed. |

## 4. Static export run

`tools/build-static.sh` with `PHP=/tmp/tools/php` writes `_site/` (index.html, scenario.html, credits.html, 404.html, assets/, docs/). The same browser suite was run with `STATIC=1` against a local server for `_site/`. Results: 42 passed, 0 failed. The PHP-only checks (API string, account page, 404 status) are skipped or adapted in static mode by design.

## 5. Live site check after deployment

Checked 26 December 2026 after the last push to `main` (commit `37da11f`). The Pages workflow `.github/workflows/pages-export.yml` rebuilt `gh-pages` on each push; the branch tip after the last rebuild is `c2017da` ("Rebuild static export from 6be19c7...").

- `https://ahmadmuz.github.io/what-if/` returns HTTP 200 (18,489 bytes) and contains "Five timelines".
- `/scenario.html` returns HTTP 200 (114,003 bytes); it contains `WHATIF_API = null`, `data-merc-top` and "The Quiet Workshop", and it has no link to `account.php`.
- `/credits.html` returns HTTP 200 (23,483 bytes) and names Phase 5.
- `/account.php` and `/api/auth.php` return 404 (the styled 404 page): there is no PHP on Pages, as designed.
- Headless Chromium (1440 x 1000, reduced motion) on the live URL: the homepage loads with 0 px overflow; `scenario.html` loads with `window.WHATIF_API === null`, `WhatifGame.version` 3, and the map camera at Alexandria k 1.8; the path A, A, A, A reaches The City of the Mind (score 7) with one reality note and four echoes; 0 console errors.

## 6. Known limits and things a human should still check

- **Speech and sound by ear**: headless Chromium is muted and has no speech voices. The narration state machine and highlight hooks are tested; the spoken quality of a real device voice, pronunciation and the sound mix are not.
- **Touch gestures**: pinch and drag were tested with synthetic pointer events only, not on a physical phone.
- **MySQL-backed backend**: no MySQL server exists in this sandbox. `api/auth.php` (register, login, logout, me), `api/runs.php` and the signed-in `account.php` view were checked for syntax, validation, CSRF and their no-database responses (29 checks), but no row was ever written to MySQL. `docs/backend.md` lists the first checks to run on cPanel.
- **Safari and iOS**: not tested.
- **Contrast**: muted captions at `#7a6d5b` on paper are about 4.2:1; body text passes. Not changed in this phase.
- **Sticky elements in full-page screenshots**: Playwright captures sticky header, rail and map twice in `*-full.png`; this is a screenshot artifact, not a page bug.
