# WHAT IF? — audio listening checklist (for a human listener)

Automated checks in `tools/qa/phase6-audio.mjs` prove the graph, gains, fades, ducking, state machine and pronunciation text (37 checks, all passing against headless Chromium with a scripted speech engine). They cannot prove that anything sounds good. Use this list in a real browser with speakers or headphones, on a desktop and on a phone.

The site is at `https://ahmadmuz.github.io/what-if/` (static copy; sound and narration work there too) or at your PHP host. Open Chapter I.

## 1. First tap and volume
- [ ] Nothing plays when the page loads. The dock says "Sound off".
- [ ] Tap the sound dock once. Music and the harbour ambience fade in over about one second. The dock says "Sound on".
- [ ] At defaults (music 50, effects 65) the bed is clearly background: you can hear a voice over it without effort.
- [ ] Open the sliders button next to the dock. Music slider at 0 is truly silent for the music and ambience; at 100 it is about three times louder than at 50. Effects slider behaves the same for clicks, page turns, the choice chime and the veil whoosh.
- [ ] The slider values stay after a page reload, and sound still waits for a tap after reload.
- [ ] "Mute all sound" fades out over about a third of a second without a click or pop, then goes quiet. Turning sound on again restarts it.

## 2. Scenes and balance
- [ ] Scene 1 (48 BC, fire): low fire crackle and a low pad. Scene 2 (415 AD, crowd): the bed changes to a crowd murmur; the change is a short dip and rise, not a hard cut.
- [ ] Scene 3 (642 AD, army) and Scene 4 (1486, press shop) each have their own bed. None of them is louder than scene 1.
- [ ] While the ink veil plays between scenes, the music dips and comes back up under the new scene.
- [ ] Choice click, decision chime and map zone tick are short and soft; none is louder than the music bed by more than a little.

## 3. Narration
- [ ] Turn on "Listen to this scene". The first line starts within about half a second, the line being read is highlighted in the text, and the music and effects drop to a quieter bed underneath the voice.
- [ ] The voice list shows the voices installed on the device, with a "Natural" / online voice first when one exists. Each voice reads a few words differently.
- [ ] Speed 0.8× is clearly slower, 1.3× clearly faster, and pitch does not change.
- [ ] "Pause" stops the voice at once, the highlight stays on that line, music comes back up. "Resume" continues the same line and ducks again.
- [ ] On iOS Safari: lock the phone or switch apps during a line, then come back and press Resume. The voice continues (the page cancels and restarts the line if the system does not honour pause).
- [ ] Let the scene finish: the button reads "Listen again", the highlight clears and the music returns to full level.
- [ ] Turn narration off mid-line: it stops at once and the music returns to full level.
- [ ] Changing scene with narration on reads the new scene from its first line. Changing scene with narration off reads nothing.
- [ ] When you tap play on a phone after a scene change, the voice still starts (no silent block).

## 4. Pronunciation spot checks (what to expect)
| Name on screen | What the voice is sent |
| --- | --- |
| Caesar's | See-zerz |
| Cleopatra | Klee-oh-pat-rah |
| Octavian | Ok-tay-vee-un |
| Hypatia / Hypatia's | Hy-pay-shuh / Hy-pay-shuhz |
| Erhard Ratdolt | Air-hart Rat-dolt |
| Euclid | You-klid |
| Mouseion / Museion | Moo-say-on |
| Amr ibn al-As | Am-ruh ib-nul Aas |
| Umar | Oo-mar |
| Rashidun | Rah-shee-doon |
| Mamluk / Mamluks | Mam-look / Mam-looks |
| Qaitbay | Kite-bay |
| Ptolemies | Tol-uh-meez |
| Serapeum | Ser-uh-pee-um |
| Pharos | Fair-oss |
| Brucheion | Broo-kay-on |
| Heptastadion | Hep-tah-stay-dee-on |
| Eratosthenes | Air-uh-toss-thuh-neez |
| Oxyrhynchus | Ox-ee-rin-kuss |
| Fustat | Foos-tat |
| Pneumatica | new-mat-ih-kuh |

The respellings are a guide for the device voice, not a phonetic standard. The full list is in `assets/js/narration.js` (`LEXICON`) and can be tuned there. Other names (Quran, Constantinople, Byzantine, Justinian, mangonel, Kharijite) are sent as written and rely on the device voice.

## 5. If something is wrong
Note the browser, the device, the scene and what you heard (or did not hear). Check the console for errors (F12 → Console). A browser with no installed speech voices shows the note "This device reports no installed speech voices" inside the narration panel; that is expected and the text still works.
