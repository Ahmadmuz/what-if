# WHAT IF? — performance and mobile review (Phase 5, workstream 9)

Date: 26 December 2026. Measured on the PHP site served by `php -S` (no gzip, no HTTP/2) in headless Chromium at 1440 x 1000 and 390 x 844. Live GitHub Pages timing was not measured from this sandbox; the numbers below are the source-side audit.

## 1. What was already good (kept)

- No framework, no third-party JS or CSS. Six small files: `core.js` 2.3 KB, `cine.js` 5.0 KB, `map.js` 14.8 KB, `sound.js` 20.7 KB, `narration.js` 22.8 KB, `scenario.js` 59.6 KB (unmodified sizes, unminified).
- Fonts are local `woff2` (three files, 110 KB total), preloaded, `font-display: swap`.
- Two preloaded critical fonts, CSS `?v=filemtime` cache busting, passive scroll listener throttled with `requestAnimationFrame`.
- Animations use `transform`, `opacity` and `clip-path`. `prefers-reduced-motion: reduce` removes transitions and animation in CSS and short-circuits JS (cine, map glide, particles are not used).
- Images on the homepage are lazy below the fold; all nine historical images are real photographs/scans (no generated images).
- Sound creates no nodes before a click, suspends on hidden tab, and uses fewer oscillators under 720 px.

## 2. Changes made in Phase 5

| Change | Effect |
| --- | --- |
| `core.js` is now also loaded on the chapter page (2.3 KB defer) | Gives the chapter the shared mobile menu; no measurable cost. |
| Mobile menu button and panel in the header | Phones can reach Chapters, Method and Credits from the header; panel is plain DOM, opens with one class toggle. |
| `scenario.css` duplicate map and cine blocks removed (about 7 KB) | Smaller CSS and one owner per selector. |
| `.reality` block is rendered in the server-fed story HTML | No new requests. |
| Map camera glide uses one `requestAnimationFrame` loop, stops at the target, and is skipped under reduced motion | No idle timers. |
| Map and story text now come with `because` and `reality` blocks | Chapter HTML grew from about 100 KB to about 114 KB (uncompressed, includes inline SVG map). |
| Mobile map buttons increased to 40 x 40 px | Better touch targets; the control row still fits a 390 px screen (tested). |
| Sound sliders got `aria-valuetext` | Screen readers announce "50 percent" instead of a bare number. |
| New in Phase 5: `tools/build-static.sh` writes `_site/` with cache-busted asset URLs | Static export is reproducible from the repo. |

No new images, fonts, libraries or network requests were added. The chapter page makes no network request at all on the static export (`window.WHATIF_API` is `null`), removing the failed `api/timeline.php` call that the Phase 4 export made after every decision.

## 3. Layout checks (headless Chromium)

| Width | Home | Chapter | Ending | Credits | Mobile menu open |
| --- | --- | --- | --- | --- | --- |
| 1440 px | 0 px overflow | 0 px overflow | 0 px overflow | 0 px overflow | not shown (desktop nav) |
| 390 px | 0 px overflow | 0 px overflow | 0 px overflow | 0 px overflow | 0 px overflow |

- Reality note: two columns on desktop, one column at 390 px.
- Period scale bar: 14 segments, fits 350 px with no page overflow; segments have a 5 px minimum so the 20-year Rashidun period stays visible.
- Rail label: now fully readable at 1440 px; hidden under 1180 px where the step buttons take the full row.
- Focus-visible outlines: kept on all new controls (`.site-head__menu`, `.map-btn--text`) through the shared `:focus-visible` rule.
- Contrast: body ink `#1f1a15` on paper `#f2ead9` is about 13.9:1; muted `#7a6d5b` on paper is about 4.2:1 (used for captions and small labels at 9.5-13 px; not changed in Phase 5, noted as a known limit); oxblood `#8e2f1d` on paper is about 6.9:1.

## 4. Not done (honest limits)

- JavaScript is not minified or bundled; the project keeps readable source on purpose.
- Images are not resized or converted to WebP/AVIF. The nine history JPEGs total about 2.7 MB, mostly loaded lazily. A future pass could offer width-specific files.
- No real-device timing (Lighthouse or WebPageTest) was run; the sandbox has no GPU and throttling is not representative.
- The `woff2` files contain one weight range each; no change.
