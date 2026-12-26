# WHAT IF? — Phase 6.2 QA record: design pass with the Impeccable skill

Date: 26 December 2026. Base commit: `b115fe4` (Phase 6.1). Phase 6.2 adds no feature, no scenario and no new visual effect. It is a craft pass on the existing pages, driven by the Impeccable design skill by Paul Bakaus (Apache-2.0, <https://impeccable.style>, <https://github.com/pbakaus/impeccable>), and keeps the WHAT IF? identity rules unchanged.

## 0. How the skill was used

- Installed for this pass with `npx impeccable install --project` from the project root, and telemetry turned off first with `npx impeccable telemetry off`. The generated harness folders (`.github/agents`, `.github/hooks`, `.github/skills`) were used only during the pass and are not committed. Run `npx impeccable install` again to restore them.
- Live mode was not used. The detector ran read-only, and the critique and audit were two separate read-only reviews. No file was edited by the skill itself.
- Detector command: `npx impeccable detect --json <url> --viewport <WxH>` against the running PHP site (headless Chromium). The file-mode scan of source only runs regex rules, so the rendered page scans are the real numbers below.
- Critique and audit: two independent read-only reviewer agents ran the skill's critique and audit methods on the home page, the chapter page and the account page (plus credits and the 404 page), with full-page screenshots in headless Chromium at 1440x900, 768x1024 and 390x844. They judged rendered screenshots and measurements. **No person looked at the site in this pass.**
- Environment: PHP 8.4.23 built-in server with MariaDB 10.11.7 on 127.0.0.1:8099, a no-database PHP server on 8095, the rebuilt static export on 8098, Playwright Chromium (headless). No speakers, no real phone, no real browser window.

## 1. Detector results before and after

Pages: home (`/`), chapter (`/scenario.php?slug=alexandria`), account (`/account.php`), credits (`/credits.php`).

| Viewport | Page | Before | After | What remains after |
| --- | --- | --- | --- | --- |
| 1280x800 | home | 36 | 6 | 4 italic serif headline, 1 Inter, 1 paper colour |
| 1280x800 | chapter | 50 | 2 | 1 Inter, 1 paper colour |
| 1280x800 | account | 20 | 3 | 1 italic serif headline, 1 Inter, 1 paper colour |
| 1280x800 | credits | 30 | 6 | 1 italic serif headline, 1 Inter, 1 paper colour (measured before the last line-length trim) |
| **1280x800 total** | | **136** | **14** | **all identity rules** |
| 1440x900 total | | 135 | 14 | all identity rules |
| 768x1024 total | | 129 | 9 | all identity rules |
| 390x844 total | | 101 | 9 | all identity rules |

Before breakdown at 1280x800: `undersized-ui-text` 98, `line-length` 14, `italic-serif-display` 6, `kicker-above-heading` 3, `hero-eyebrow-chip` 2, `straggler` 5, `overused-font` 4, `cream-palette` 4. The 1440/768/390 "before" numbers come from the reviewer's detector runs at the start of the pass.

After at 1280x800 the only findings left are the identity rules themselves:

| Rule | Count | Decision |
| --- | --- | --- |
| `overused-font` (Inter) | 1 per page | Rejected: the identity requires Inter for labels, captions and controls. |
| `cream-palette` (#f2ead9) | 1 per page | Rejected: the warm paper colour is the identity. |
| `italic-serif-display` (Cormorant Garamond) | home 4, account 1, credits 1 | Rejected: Cormorant Garamond display is the identity, and the roman plus oxblood italic second line is the site's editorial motif. The rule text itself says editorial register may legitimately want this. |

The built `_site/404.html` file scan went from many undersized-text, tiny-text, kicker and eyebrow findings to 3 (italic serif, Inter, paper colour). The source-only scan (`index.php scenario.php account.php credits.php includes assets`) reports 1 finding, `overused-font` on Inter in `assets/css/fonts.css`, before and after.

## 2. What the critique and audit found

**Design critique** (Nielsen heuristics 31/40, "Good"; specificity verdict: authored for this product, not category-interchangeable):

- F1 P1: the fixed sound dock covered footer text, a caption credit, the map note at 768 and the account "Display name" input at 390.
- F2 P1: the chapter rail progress line ran through the year labels like a strike-through on every scene and width.
- F3 P2: 63 CSS declarations under 11 px (8 to 10.5 px labels), 98 detector findings at 1280.
- F4 P2: kickers stacked above headings that already said the same thing ("Contents", "Method", "Your timeline", "Optional account", "Not yet written").
- F5 P2: one-word last lines (band text, footer note, realm strip sub-line, reality note, a contents question).
- F6 P2: credits lines ran about 104 characters; the map source note about 116 at 768; one source sentence appeared twice in the map figure.
- F7 P2: a failed sign-in cleared the email field, dropped focus to the page body and doubled the sentence ("That did not work: That email and password do not match an account.").
- F8 P3: "Sign in" was a solid button and "Create account" an outline button on the same page.
- F9 P3: the sticky header covered in-page anchor targets (no scroll padding).
- F10 P3: small alignment nits (masthead offset, caption indents, rail dot).
- F11 P3: small targets (map buttons 32 px on desktop, mix button 39 px, narration switch 72x20, mute 116x21, small buttons 34 px).
- F12 to F14 P3: map/dock overlap, rail loses its label under 1180 px, 404 page repeats the same label pattern.

**Technical audit** (Audit Health Score 15/20, "Good": Accessibility 3, Performance 3, Theming 3, Responsive 3, Implementation Integrity 3; verdict: pass, a coherent product-specific system):

- A1 P2: functional labels below 11 px (same root cause as F3); body notes at 11.5 px.
- A2 P2: small touch targets (narration switch, mute, contents CTA, small buttons, footer links, map buttons).
- A3 P2: the fixed sound dock covers content; the footer only had clearance on small screens.
- A4 P2: long line length in credits and on the map notes.
- A5 P2: the credits grid left Typography, Artwork and Code in half-width rows beside an empty column.
- A6 P2: `.narr__note` and footer fine print at 11.5 px.
- A7 P3: straggler words.
- A8 P3: image weight (the hero engraving is 706 KB at about 421 px wide; the coin plate is 396 KB and has no width/height attributes).
- A9 P3: `<br>` in display headings joined words in `textContent` ("is nota single line."), although screen readers read it correctly.
- A10 P3: the period strip was cut mid-card at 1440 with no scroll cue.
- A11 P3: inline code broke mid-word in the no-database notice ("config.p / hp").
- Verified as correct and kept: WCAG AA contrast (0 failures on 4 pages x 3 viewports), 2 px oxblood focus rings on every tab stop, keyboard order, one h1 per page, reduced motion, hover states, 0 console errors, no horizontal overflow at 320 to 1440 px.

## 3. What was fixed

| Fix | Files |
| --- | --- |
| Rail line now runs through the dots, with the year label above each dot. Steps are placed on zero-width points so the track starts and ends on the first and last dot; labels stay inside the gutter at 320 to 1440 px. | `assets/css/scenario.css` (markup unchanged in `scenario.php`) |
| Sound dock: 40 px minimum buttons on desktop, compact two-button 44 px dock on phones (state label kept for screen readers), footer fine row given 72 px bottom clearance at all widths. | `assets/css/whatif.css` |
| Label floor raised to 11 px (and 12 to 12.5 px for notes and fine print) across every stylesheet, with letter-spacing trimmed where needed so labels still fit. Detector undersized-text findings dropped from 98 to 0. | `assets/css/whatif.css`, `assets/css/scenario.css`, `assets/css/map.css`, `assets/css/cine.css`, `account.php` |
| Redundant kickers removed above "Three turning points. One pen.", "Facts first. Then the fiction.", "Every choice drew a line", "Your threads, kept on the shelf.", "What this site is made of." and the 404 title. Structural panel labels (figure number, "Alexandria through time", ending stamp, decision log) stay. | `index.php`, `scenario.php`, `account.php`, `credits.php` |
| One-word last lines: `text-wrap: pretty` for paragraphs and list items, `text-wrap: balance` for the band text, footer note, realm strip sub-line and credit headings. | `assets/css/whatif.css`, `assets/css/scenario.css` |
| Line length: credits paragraphs and lists capped at 58ch and 60ch (78 to 82 characters), map notes at 56ch, no non-identity line-length findings left. | `assets/css/whatif.css`, `assets/css/map.css` |
| Credits layout: Typography, Artwork and Code are now full-width sections like the rest, so no half-empty rows remain. | `credits.php` |
| Failed sign-in: the submitted email is carried through the error redirect as a URL-encoded, validated parameter, prefilled in the sign-in form, the password field gets focus, and the message reads "That email and password do not match an account." Unknown error codes still show a generic notice and never reflect free text. | `api/auth.php`, `account.php` |
| Both account actions use the same button weight. | `account.php` |
| Sticky header and rail: `scroll-padding-top` on the page and on the chapter (header plus rail), so anchor targets and the scene title focus are not hidden. | `assets/css/whatif.css`, `assets/css/scenario.css` |
| Touch targets: map buttons 40 px desktop and 44 px on phones, mix button 40 px, narration play and switch and selects at least 40 px, small buttons 40 px, contents CTA 44 px, decision-log "Change" 36 px, footer links get vertical padding. | `assets/css/whatif.css`, `assets/css/scenario.css`, `assets/css/map.css` |
| Period strip wraps onto a second row at 1024 px and wider instead of being cut at the right edge; phones keep the sideways scroll. | `assets/css/scenario.css` |
| No-database notice: inline code no longer breaks mid-word. | `account.php` |
| The duplicate Natural Earth sentence in the map figure was trimmed to one line inside the map and one line in the caption. | `includes/map.php` |
| A space before `<br>` in seven display headings, so `textContent` reads "History is not a single line." | `index.php`, `account.php`, `credits.php`, `scenario.php` |
| 404 page: same label floor and no kicker. | `assets/css/whatif.css`, `scenario.php` |

Additional browser check for the sign-in fix (manual Playwright run, not a suite): after a wrong password, URL is `account.php?error=invalid_credentials&email=...`, the email field holds the submitted address, `document.activeElement.name` is `password`, and the message is the single plain sentence.

## 4. What was rejected and why

- `overused-font` (Inter): Inter is mandated for labels, captions and controls by the WHAT IF? identity. Changing the label face would break the design system.
- `cream-palette` (#f2ead9): warm paper is the identity. The finding is a category rule, not a defect in this project.
- `italic-serif-display` (Cormorant Garamond italic headlines): Cormorant Garamond is the display face, and the roman plus oxblood-italic pairing is the editorial motif from masthead to account page. The detector's own note allows editorial register.
- "Bolder", "colorize", "delight", "overdrive" and similar commands were not run or applied: they would add effects or colour outside the identity, and the brief forbids new visual effects and redesigns.
- Live mode (the browser variant picker) was not used: the brief forbids it, and its Apply step can run another CLI with approvals and sandboxing off.
- Caption indents beside a 1 px rule (4 to 15 px from the image frame) and the masthead plate offset were kept: they are the repeated museum caption pattern, not accidental misalignment.
- Image optimisation (display-size variants for the 706 KB hero and 396 KB coin plate, width/height attributes on the plate image) was not done in this pass. It is a real performance finding (A8) and is listed below as still open; it needs new image files and a credits check, which goes beyond a styling pass.

## 5. Test results (all rerun after the changes)

| Suite | Target | Result |
| --- | --- | --- |
| `php -l` every PHP file | working tree (without `_site/`) | clean |
| `node --check` every JS file | `assets/js/*.js` | clean |
| `tools/test-backend.php` | PHP, no database (127.0.0.1:8095) | **38 / 38** |
| `tools/test-backend-db.php` | PHP + MariaDB 10.11.7 (127.0.0.1:8099) | **97 / 97** |
| `tools/qa/phase6-1-csrf.mjs` | PHP + MariaDB, Playwright | **37 / 37** |
| `tools/qa/phase6-1-csrf.mjs` `STATIC=1` | `_site/` static export (8098) | **7 / 7** |
| `tools/qa/phase5-browser.mjs` | PHP no-DB | **49 / 49** |
| `tools/qa/phase5-browser.mjs` `STATIC=1` | `_site/` | **48 / 48** |
| `tools/qa/phase6-a11y.mjs` | contrast, keyboard, touch, layout, rotation | **27 / 27** |
| `tools/qa/phase6-audio.mjs` | sound graph, narration state machine (headless, scripted voice) | **37 / 37** |

Total: **340 check results, 0 failed.** The security fixes from Phase 6.1 were not touched: CSRF on every state-changing endpoint, cookie path, `.htaccess`, `X-Powered-By` removal, NUL-byte password check, 401 recovery on the account Save button and the no-database fallback all still pass in the suites above. The static export was rebuilt with `tools/build-static.sh`; it contains no `WHATIF_CSRF`, and the source and static suites pass against it.

One first DB test run reported 95/97 because the new generic error sentence started with a capital letter while an existing hardening check expects the lowercase text "please try again.". The fallback sentence was changed to "Something went wrong, please try again." and the full DB suite rerun passed 97/97. The other hardening checks (array parameter, free-text reflection) never regressed.

The QA scripts import Playwright from a local folder, so they were run from `/tmp/tools/pw` (copies of the current `tools/qa/*.mjs`), with `BASE` set to the right server. Logs and detector JSON files are in `/tmp/imp/` in the build session and are not committed.

## 6. Still not perfect

- No person has looked at the changed pages yet. The judgement above comes from rendered screenshots and measurements in headless Chromium (plus the two independent read-only reviewer agents). Real phones, Safari and Firefox were not used.
- The fixed sound dock still sits over content while scrolling; on phones it is now two 44 px icon buttons, and the footer reserves space for it, but it is still a fixed bar.
- Image weight: the home masthead engraving is 706 KB shown at about 421 px wide, the chapter coin plate is 396 KB and has no width/height attributes, and Galle's Pharos is 550 KB. Display-size variants were not added.
- The chapter period strip now wraps on wide screens; the marked period on the to-scale bar is unchanged. No scroll hint was added on phones.
- The tree SVG labels keep their small viewBox-unit type sizes (they scale with the drawing and are tested for clipping).
- The detector's three remaining rule types are identity rules by design, so the detector will never report zero findings for this site. A future reviewer should treat those three as accepted.
- No new automated tests were added: the existing 340 checks cover behaviour, accessibility and layout; the design changes were verified by the detector before and after, by screenshots, and by the extra failed sign-in check above.

## 7. Manual tasks that remain with Ahmadmuz

1. Open the live site and look at the home, chapter, account and credits pages at desktop, tablet and phone widths. Judge the new label sizes, the rail and the compact sound dock with your own eyes.
2. Try the sign-in error on the live account page (wrong password): the email should stay filled and the password field should be focused.
3. Run the production checks from `docs/cpanel-deployment.md` when you deploy, and the audio and real-device checklists as before.
