# WHAT IF? — Phase 4 team standards (lead developer)

Read this before you change anything. It fixes the shared interfaces and who owns which file.
The lead developer integrates and commits. **Agents must not run `git commit`, `git push`, `git checkout`, `git reset`, or edit files outside their ownership.**

## 1. Product and visual rules (do not break)

- WHAT IF? is a warm-paper editorial museum: paper `#f2ead9`, ink `#1f1a15`, one oxblood accent `#8e2f1d`, ochre only on dark panels. Cormorant Garamond for display and narration; Inter for labels, captions and controls.
- Square corners, hairline rules, no shadows, no glow, no glass, no gradient backgrounds. Real public-domain images with captions. No AI images. No paid services. No Python. No third-party JS/CSS libraries.
- PHP 8, MySQL optional, plain JavaScript, SVG, Canvas. Works on cPanel. Static GitHub Pages export is built by the lead from the PHP output.
- Mobile first-class: 390 x 844 must have no horizontal page overflow. `prefers-reduced-motion: reduce` must remove animation and transitions.
- Accessibility: keyboard reachable, visible focus, ARIA labels on controls, real buttons, `aria-live` where content changes.

## 2. File ownership (Phase 4)

| Owner | Files |
| --- | --- |
| Lead developer | `data/scenarios.php`, `scenario.php`, `index.php` (final review), `credits.php`, `README.md`, `docs/**`, static export, all commits |
| UI/UX Designer | `assets/css/whatif.css`, `assets/css/scenario.css`, `assets/js/core.js`, `index.php`, `includes/header.php`, `includes/footer.php` |
| Historical Researcher | `docs/history-research.md` only (report + proposed corrections). Do not edit content files. |
| Map Specialist | `includes/map.php`, `includes/geo.php`, `tools/build-map-data.php`, `data/geo/*`, `assets/css/map.css`, `assets/js/map.js` |
| Audio and Animation Developer | `assets/js/narration.js`, `assets/js/sound.js`, `assets/js/cine.js`, `assets/css/cine.css` |
| Gameplay Developer | `assets/js/scenario.js` |

The lead adds the new `<link>` / `<script>` tags for `map.css`, `map.js`, `cine.css`, `cine.js` to `scenario.php`. Write your files so they work when loaded in this order on the scenario page:
`whatif.css`, `scenario.css`, `map.css`, `cine.css`; then scripts `core.js` (home only), `narration.js`, `sound.js`, `map.js`, `cine.js`, `scenario.js`.

## 3. Data schema (`data/scenarios.php`, owned by the lead)

```php
'cards' => [ ['slug','era','title','question','teaser','status','art','image','imageAlt','kind','imageCap','accent'], ... ],
'alexandria' => [
  'slug','title','question','era','intro','maxKnowledge','mapNote',
  'routes'  => [ key => ['label','city','year','via' => [[lat,lon],...]] ],
  'regions' => [ key => ['label','lat','lon','rx','ry','rot','rule','note'] ],   // fictional soft zones, rule = knowledge needed
  'cities'  => [ ['id','name','lat','lon','level' => lead|major|minor,'dx','dy','anchor'] ],
  'seas','islands','riversLabel','periods' => [ ['name','start','end','note','short'?] ],
  'nodes'   => [ [
      'year','yearShort','yearNum','place','realm','mood','title',
      'beats'  => [ ['i' => icon, 't' => text, 'say'?] ],
      'plate'  => ['src','alt','kind','title','cap','credit'] | absent,
      'figures'=> [ ['name','role','lat','lon'] ],
      'stats'  => [ ['value','label','note','est' => bool] ],
      'note','deeper' => [strings], 'sources' => [ ['t','u'] ],
      'mapRealm' => [ ['t','lat','lon','size' => lg|sm] ],
      'caption','choices' => [ ['id','label','hint','tag','icon','outcome','knowledge','routes','ripple'] ]
  ] ],
  'endings' => [ ['id','min','year','yearShort','yearNum','place','realm','mood','title','beats','plate','note',
                  'compare' => ['real','yours','bars' => [ ['label','real','yours'] ] ], 'consequences' => [ ['i','t','d'] ], 'mapRealm'] ]
]
```

Optional keys that the lead may add later for gameplay and maps: `choice.echo` (one line shown at the ending), `ending.requires` (id list), `places` (named sub-locations: lat, lon, label, note, kind), `snapshots` (map period views). Gameplay and map code must tolerate missing keys. **Never rename or remove an existing key.**

## 4. JavaScript interfaces

Existing global APIs (keep signatures and behaviour):

- `window.WhatifNarrator`: `init()`, `setTrack({lines:[{text,say?}], mood, audio}, autoplay)`, `play()`, `pause()`, `resume()`, `replay()`, `stop()`, `setEnabled(bool)`, `enabled()`, `status()` -> `'idle'|'speaking'|'paused'|'ended'|'unsupported'`, `voices()`, `currentVoice()`, `voiceKey(v)`, `setVoice(key)`, `rate()`, `setRate(n)`, `on(event, fn)` for `'voices'|'state'|'line'`; `supported` boolean.
- `window.WhatifSound`: `enable()`, `disable()`, `toggle()`, `setMood(name)`, `setDuck(bool)`, `isOn()`, `contextState()`, `choice()`, `shift()`, `back()`, `tick()`, `chime()`.
- DOM ids on the scenario page: `#storyYear #storyPlace #storyChapter #storyTitle #storyRealmText #storyBody #storyFacts #storyNote #storyMeter #meterBar #meterVal #choices #railFill #railSteps #mapSvg #mapViewport #mapRipple #mapYear #mapHint #zoomIn #zoomOut #zoomReset #realmStrip #realmInfo #treePanel #treeBody #treeToggle #treeSvg #cine #cineYear #cineCaption #cineEyebrow #narr #narrOn #narrState #narrControls #narrPlay #narrPlayLabel #narrReplay #narrVoice #narrRate #narrNote`.

New modules in Phase 4:

- **`window.WhatifMap`** (map specialist; `assets/js/map.js`, loaded before `scenario.js`):
  - `init({ svg: '#mapSvg', viewport: '#mapViewport', hint: '#mapHint', onPick: fn })` called once by `scenario.js`.
  - `setScene({ year, knowledge, routes: [...routeKeys], ripple: bool })` updates realm labels, lit zones, lit routes and cities, the ripple, `#mapYear`, and clears a picked zone.
  - `reset()`. Handles zoom, pan, pinch, wheel, keyboard on `.region`, click-to-note using `#mapHint`.
  - Map must not require any other new API. `scenario.js` keeps a fallback: if `window.WhatifMap` is missing, it does the old render itself (or does nothing map-related).
- **`window.WhatifCine`** (audio/animation developer; `assets/js/cine.js`, loaded before `scenario.js`):
  - `play({ eyebrow, year, caption, ox, oy, swap, done })` plays the scene-change veil, calls `swap()` while covered, calls `done()` when finished. Respects reduced motion (calls `swap()` immediately). Duration about 2.1 s. Only one play at a time.
  - `scenario.js` calls `WhatifCine.play(...)` if present, otherwise runs its own inline fallback transition.
  - Transition CSS lives in `assets/css/cine.css` (classes `.cine`, `.is-active`, `.is-open`, `.is-closing`, `.cine__veil`, `.cine__content`, `.cine__eyebrow`, `.cine__year`, `.cine__rule`, `.cine__caption`, `body.is-shifting`).

## 5. State and persistence

- `state.choices` is an ordered array of `{ node, pos, id, label, tag, knowledge, routes, ripple, outcome, echo? }`. Engine functions derive everything else from it.
- localStorage: `whatif.timeline.<slug>.v1` -> `{"v":2,"ids":[...]}` (unchanged, keep compatible). Optional run history may use `whatif.history.<slug>.v1`.
- MySQL mirror: `api/timeline.php` GET/POST with `{"ids":[...]}` (unchanged).

## 6. CSS conventions

- Tokens live in `:root` in `assets/css/whatif.css`: `--paper --paper-2 --paper-3 --ink --ink-2 --muted --line --line-2 --ox --ox-2 --ochre --ochre-2 --dark --serif --sans --wrap --gut --head-h --ease`.
- New CSS files (`map.css`, `cine.css`) use these tokens and a clear prefix (`.map*`, `.cine*`). Do not redefine tokens.
- `scenario.css` must not style `.cine*` after Phase 4 (move those rules to `cine.css`) and must not style `.map*` SVG internals that `map.css` owns; agree by leaving map SVG visuals to `map.css`.

## 7. Testing

- Local server: `http://127.0.0.1:8099/` is already running. If it is not, start your own on another port (`php -S 127.0.0.1:80XX -t "/Users/muzamel/Desktop/website test 3"`).
- No Node, no Python. Use headless Chrome with the DevTools protocol or plain `curl` + `php -l`. Put scratch files under `/tmp/<your-agent>/`, not in the repo.
- Do not touch `data/scenarios.php`, `scenario.php`, `credits.php`, `README.md`. Report any change you need in those files in your final report so the lead can apply it.

---

## Phase 7 additions (The Living History Project)

Read `docs/phase7-plan.md` for the full data contract. Short version:

- **Timeline engine**: `assets/js/timeline.js` exposes `window.WhatifTimeline`. It is pure: no DOM, no storage, no network. Every function takes the content pack (`window.WHATIF_TIMELINE`) and a thread document and returns a new thread document (or null when refused).
- **Scene kinds**: `turning` (mandatory; `canSkip()` is false, `skip()` and `acknowledge()` refuse it), `discovery` (optional; may be skipped), `chapter-end` (acknowledged, ends the era).
- **Thread document** (v2): `{v:2, id, slug, name, eraId, sceneId, status, endingId, decisions, facts, vars, world, ack, milestones, createdAt, updatedAt}`. Limits: 12 threads, 64 KB each.
- **Storage keys**: `whatif.threads.v1` (index `{v:1, active, ids}`), `whatif.thread.<id>` (one thread document). Old keys `whatif.timeline.<slug>.v1` and `whatif.history.<slug>.v1` are unchanged and still written.
- **Globals from `scenario.php`**: `WHATIF_IMAGES` (register subset), `WHATIF_TIMELINE` (content pack), `WHATIF_API_THREADS` and `WHATIF_SIGNED_IN` (PHP only; both null/false in the static export).
- **`WhatifGame` additions**: `thread()`, `threads()`, `resume(id)`, `newThread()`, `continueEra()`. Existing `version`, `preview`, `state`, `history` are unchanged.
- **Choice ids** are scene-scoped: `<sceneId>.<short>` (for example `alex-48.open`). Never key a choice by its bare old id.
- **Images**: every picture is registered in `data/image-register.php`; `choice.image` and plate `src` must exist there. Bitmap variants live in `assets/img/history/v/` and are made with `tools/image-variants.php`.
- **CSS**: `assets/css/timeline.css` owns the era ruler, saved threads, turning-point marker and choice pictures. Tokens are not redefined. Square corners, hairlines, no shadows, no glow, no gradients, no new motion.
- **Backend**: `api/threads.php` (CSRF first on POST, signed-in only, ownership by `user_id`, table `threads`). It validates names through `whatif_thread_clean()` and never runs the rules.
