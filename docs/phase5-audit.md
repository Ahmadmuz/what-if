# WHAT IF? — Phase 5 audit

Date: 26 December 2026. Basis: `main` at `90a8730` (Phase 4), the live Pages site, and a headless Chromium pass against the PHP site on a local PHP 8.4 server (1440 x 1000 and 390 x 844), with all 16 decision paths clicked. Method: read every source file, run the pages, inspect screenshots, check state, console, network and layout overflow.

## 1. What truly works (verified in this pass)

| Area | Evidence |
| --- | --- |
| Homepage | All five images load. Fonts load (Cormorant Garamond 500/700 + italic, Inter 400-600). 14/14 reveal items. 0 console errors. 0 px horizontal overflow at 1440 and 390. |
| Chapter page | Renders in full from `data/scenarios.php`. Plate image loads. 10 reach zones, 6 sea lanes, 12 cities. Map zoom x2 gives scale 1.742; reset works. Zone click prints its historical note in the hint line. 0 console errors. |
| Branching | All 16 paths of A/B through the four decisions advance, show the right ending and knowledge score, and match `WhatifGame.preview` exactly: 4 paths -> The City of the Mind (5 to 7), 8 -> The Long Ember (2 to 4), 4 -> The Silent Archive (-1 to 1). Each ending shows 4 echoes, 4 decision-log rows, 4 chosen tree nodes and the correct meter. |
| Narration | Module present, switch, play/pause/replay, voice list, speed, line highlight hooks, settings saved. Device-voice disclosure is shown. In headless Chromium no voices are installed, so speech itself could not be heard here. |
| Sound | Dock on every page. After a real click the AudioContext is `running`, label reads "Sound on", two sliders and mute exist. No audio files, no autoplay. |
| Scene transition | `WhatifCine` is ready and plays on every decision (instant in reduced motion). |
| Credits | 0 errors, 0 overflow, all sources and licences listed. |
| Live site | `https://ahmadmuz.github.io/what-if/` returns 200 and serves the Phase 4 export. |

## 2. What is only visual or incomplete

- **Decisions do not change later scene text.** Earlier choices only change the meter, lit map zones, sea lanes and the ending echoes. Scene 2, 3 and 4 read identically whatever happened before.
- **Endings follow the score, not the pattern.** "Open the gates -> Send the diagrams to the press -> Keep them for the city" (score 5) gets The City of the Mind, whose text says the ideas were shared, while that same ending's echo says "The press printed nothing". The narrative contradicts the chosen action.
- **Documented history and imagined staging are mixed in the main reading flow.** The 415 AD scene opens with "Hypatia teaches ... beneath the Library's colonnade", which the same scene's "Go deeper" panel admits is an imagining (the royal quarter was largely waste land by then). The distinction sits only inside a closed `<details>`.
- **Map camera never moves with the story.** The map shows the same overview for 48 BC, 415, 642, 1486 and Today. The `focusAlexandria()` function in `map.js` exists, but the page never renders the `#mapFocus` button that binds it, and `setScene()` has no focus concept.
- **"Alexandria through time" strip is a flat row of equal-width cards.** It does not show that the Ptolemaic period (275 years) and the Rashidun period (20 years) are not comparable units.
- **Backend is one anonymous table.** No accounts, no saved run history server-side, no CSRF or validation layer beyond the timeline endpoint.
- **No static build tool in the repo.** The gh-pages export was produced outside the repository and contains no reproducible script.
- **Platform copy on the live site still loads the PHP API endpoint** (`window.WHATIF_API`), so every decision on GitHub Pages fires a fetch to a PHP file that cannot run there.

## 3. Broken, conflicting or missing (defects to fix)

| # | Defect | Where | Effect |
| --- | --- | --- | --- |
| D1 | Duplicate map CSS (about 90 lines) and duplicate cine CSS (about 35 lines) still live in `scenario.css` | `assets/css/scenario.css` (lines ~327-418 and ~470-500) | Two sources of truth for the same selectors; `map.css`/`cine.css` win only because they load later. Maintenance hazard, violates Phase 4 standards section 6. |
| D2 | `#mapFocus` is bound in `map.js` but the button is not in the page | `scenario.php`, `assets/js/map.js` | Alexandria focus feature is dead code. |
| D3 | Mobile navigation is hidden (`display: none` under 641 px) with no replacement | `whatif.css`, `includes/header.php`, `assets/js/core.js` | On phones, "Chapters", "Method" and "Sources & credits" are unreachable from the header. Only the footer links remain. |
| D4 | `endingFor()` ignores `min` when an ending has `requires`/`excludes` | `assets/js/scenario.js` | Conditional endings cannot also require a score, so pattern-based endings cannot be authored safely. |
| D5 | Mobile/desktop rail label is cut to "CHAPTER I · THE LIBRARY THAT NEV..." at 1440 px | `scenario.css` `.exp__rail-label` width 232 px | Chapter title is clipped on desktop. |
| D6 | No message when the browser supports speech but reports zero voices | `assets/js/narration.js`, `scenario.js` | User turns narration on, nothing is spoken, status reads "Ended"; looks broken. Reproduced in headless Chromium (0 voices). |
| D7 | Abrupt sound cut between scene moods | `assets/js/sound.js` `buildMood()` stops every node at once | Harsh drop between scenes (for example fire crackle to press thump). |
| D8 | Live export calls `api/timeline.php` | `scenario.php` inline JS | Failed network request on GitHub Pages after every decision. |
| D9 | No mobile menu button; `core.js` is not loaded on the chapter page | `scenario.php`, `includes/footer.php` | Any shared header interaction cannot run on the chapter page. |
| D10 | Timeline endpoint trusts session cookie alone on POST | `api/timeline.php` | Low risk (payload is validated against scenario ids), but it is the only backend surface and has no CSRF token or rate limit. |

## 4. What could not be checked in this environment

- Real audible speech and real sound output (headless Chromium is muted and has no speech voices).
- Touch pinch and drag on a physical phone (mouse and synthetic pointer events only).
- Safari and iOS rendering.
- A live MySQL server: none is available here. Backend code has to be checked on the PHP server without a database, and that limit must be stated plainly.
- Live GitHub Pages behaviour after the Phase 5 push (checked at the end of the work).

## 5. Verdict

The editorial design, the map, narration, sound and branching engine are solid and match the Phase 4 report. Phase 5 does not need a visual rewrite. It needs: one coherent data and text layer that makes choices visible in later scenes and endings, honest labelling of documented history versus imagined staging, the dead map focus and mobile nav completed, the duplicate CSS removed, a calm sound crossfade between moods, a tested backend that still degrades to static mode, a reproducible static export, and a QA pass over the finished result.
