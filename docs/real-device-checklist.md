# WHAT IF? — real-device checklist (for a human with a phone and a tablet)

What was tested here is logged in `docs/qa-phase6.md`: headless Chromium at nine viewport sizes from 320 px to 1440 px, Android-style touch emulation (390×844, touch events, device pixel ratio 2), a mock speech engine and a scripted touch drag and pinch. That is emulation, not a real phone. The items below need real hardware.

The site is at `https://ahmadmuz.github.io/what-if/` (static GitHub Pages copy) or on your own host.

## Android Chrome (phone)
- [ ] Open the chapter at `https://ahmadmuz.github.io/what-if/scenario.html`. No horizontal scrollbars; text is readable without zoom.
- [ ] Tap MENU: three links drop down, each easy to hit. Tap outside closes it. Tap "Sources & credits" and use Back.
- [ ] Scroll the page with a finger over the article text. It scrolls smoothly.
- [ ] One finger on the map scrolls the page; one finger drags only after the map is zoomed in. Drag left and right: the map moves with the finger.
- [ ] Pinch on the map zooms in and out, and does not zoom the page itself.
- [ ] Tap the Egypt zone: it lights up and the hint line prints its note. Tap it again to clear.
- [ ] Tap + twice, then "Reset view": the map returns to the scene focus.
- [ ] Read through to scene 4 (1486). Antioch, Damascus, Jerusalem, Venice, Rome and Athens are all fully inside the map, with no label cut at the edge.
- [ ] Play the narration: the line highlight follows the voice, music ducks under it. Use the phone's volume keys.
- [ ] Lock the screen during a line, unlock, press Resume. The voice continues or restarts the line; it never stays stuck on "Pause".
- [ ] Rotate the phone to landscape and back: layout stays inside the screen.
- [ ] Audio starts only after a tap on the sound dock. Chrome's autoplay block is handled.
- [ ] If Chrome is set to "Desktop site", the map and page still work.

## iPhone Safari (phone)
- [ ] Same page in Safari. No horizontal scroll; the header and bottom sound dock do not cover text.
- [ ] Pinch on the map does not zoom the page; map pinch works (Safari 13+ pointer events).
- [ ] Start narration in Safari. Safari needs a direct tap on the narration switch; that tap is the user gesture.
- [ ] Start a line, press the side button to lock, unlock, press Resume. The line restarts if Safari dropped the utterance.
- [ ] Rotate the phone to landscape and back: no horizontal scroll, the map and its buttons stay on screen.
- [ ] Mute the phone with the ring switch, play narration: voice is heard only if the page is allowed; Web Audio follows the ring switch. Note what happens on your device.
- [ ] The sound dock has room above the home indicator; the menu closes on scroll outside.
- [ ] Check the chapter map labels at 1486 as above.

## Tablet (iPad Safari / Android tablet, portrait and landscape)
- [ ] Two-column chapter layout: article left, map right, no overlap.
- [ ] The map panel is not taller than the screen at 768 and 820 px wide.
- [ ] Touch drag and pinch on the map as on the phone.
- [ ] Rotate to landscape: the article column stays readable and the map is still visible.

## Desktop Safari and Firefox (if you have them)
- [ ] Map wheel zoom, drag and double click.
- [ ] Narration voice list and pause/resume.
- [ ] Web Audio balance and fades.

## What to send back
For each item that fails: browser and version, device, scene, what you did, what happened, and a screenshot if the layout is wrong. The most likely differences vs the emulated tests are speech voice names and availability (they depend on the OS), iOS audio routing, and Safari-specific rendering.
