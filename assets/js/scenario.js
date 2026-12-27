/* ==========================================================================
   WHAT IF? — scenario engine (no libraries)

   - story rendering from window.WHATIF_SCENARIO (short beats + picture plates)
   - voice narration through window.WhatifNarrator (sentence highlight)
   - sound mood + effects through window.WhatifSound
   - decision state (localStorage + optional MySQL mirror)
   - branching tree + readable decision log + persistent run history
   - scene transitions (delegates to window.WhatifCine when present)
   - map (delegates to window.WhatifMap when present; inline fallback otherwise)

   Decisions are data-driven. Every decision comes from data/scenarios.php:
     choice = { id, label, hint, tag, icon, outcome, knowledge, routes, ripple,
                echo? }          echo = one line shown at the ending (falls back to outcome)
     ending = { id, min, ..., requires? [choiceId], excludes? [choiceId],
                kicker?, epilogue? }
   Ending rule (deterministic):
     1. The first ending whose optional `requires` (all chosen) / `excludes`
        (none chosen) match wins, in data order.
     2. Otherwise the first ending without requires/excludes whose `min` is
        reached (knowledge >= min) wins, in data order.
     3. Otherwise the last ending in the data is used.
   ========================================================================== */
(function () {
  'use strict';

  var S = window.WHATIF_SCENARIO;
  if (!S) return;

  var ROMAN = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII'];
  var STORE_KEY = 'whatif.timeline.' + S.slug + '.v1';
  var HIST_KEY = 'whatif.history.' + S.slug + '.v1';
  var MAX_HISTORY = 20;
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  var narrator = window.WhatifNarrator || null;
  var snd = window.WhatifSound || null;
  var IMG = window.WHATIF_IMAGES || {};
  var PACK = window.WHATIF_TIMELINE || null;
  var TL = window.WhatifTimeline || null;
  var THREADS_KEY = 'whatif.threads.v1';
  var THREAD_PREFIX = 'whatif.thread.';
  var MAX_THREADS = (PACK && PACK.limits && PACK.limits.maxThreads) || 12;

  function sound(name) {
    if (snd && typeof snd[name] === 'function') {
      try { snd[name](); } catch (err) { /* sound must never break the story */ }
    }
  }

  function $(sel, root) { return (root || document).querySelector(sel); }
  function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
  function clamp(v, a, b) { return Math.max(a, Math.min(b, v)); }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"]/g, function (ch) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[ch];
    });
  }
  function ic(name, cls) {
    return '<svg class="' + (cls || 'ic') + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><use href="#ic-' + esc(name) + '"/></svg>';
  }
  function signed(n) { return (n > 0 ? '+' : '') + n; }

  var el = {
    story: $('.story'),
    head: $('#storyHead'),
    year: $('#storyYear'),
    place: $('#storyPlace'),
    chapter: $('#storyChapter'),
    title: $('#storyTitle'),
    realm: $('#storyRealmText'),
    body: $('#storyBody'),
    facts: $('#storyFacts'),
    note: $('#storyNote'),
    meter: $('#storyMeter'),
    meterBar: $('#meterBar'),
    meterVal: $('#meterVal'),
    choices: $('#choices'),
    railFill: $('#railFill'),
    railSteps: $('#railSteps'),
    mapSvg: $('#mapSvg'),
    mapYear: $('#mapYear'),
    mapViewport: $('#mapViewport'),
    mapRipple: $('#mapRipple'),
    mapHint: $('#mapHint'),
    zoomIn: $('#zoomIn'),
    zoomOut: $('#zoomOut'),
    zoomReset: $('#zoomReset'),
    realmStrip: $('#realmStrip'),
    realmScale: $('#realmScale'),
    realmInfo: $('#realmInfo'),
    treeSvg: $('#treeSvg'),
    treePanel: $('#treePanel'),
    treeBody: $('#treeBody'),
    treeScroll: $('#treeScroll'),
    treeToggle: $('#treeToggle'),
    cine: $('#cine'),
    cineYear: $('#cineYear'),
    cineCaption: $('#cineCaption'),
    cineEyebrow: $('#cineEyebrow'),
    narr: $('#narr'),
    narrOn: $('#narrOn'),
    narrState: $('#narrState'),
    narrControls: $('#narrControls'),
    narrPlay: $('#narrPlay'),
    narrPlayLabel: $('#narrPlayLabel'),
    narrReplay: $('#narrReplay'),
    narrVoice: $('#narrVoice'),
    narrRate: $('#narrRate'),
    narrNote: $('#narrNote'),
    turning: $('#storyTurning'),
    turningNote: $('#turningNote'),
    eraRuler: $('#eraRuler'),
    threadsPanel: $('#threadsPanel'),
    threadsList: $('#threadsList'),
    threadNew: $('#threadNew'),
    threadContinue: $('#threadContinue'),
    threadsNote: $('#threadsNote')
  };

  var mapHintDefault = el.mapHint ? el.mapHint.textContent : '';
  var narrNoteDefault = el.narrNote ? el.narrNote.textContent : '';

  /* ---------------------------------------------------------------------
     State
     --------------------------------------------------------------------- */
  var state = { choices: [] };
  var busy = false;
  var timers = [];
  var enterTimer = 0;
  var storeOk = true;
  var pendingRunRecord = false;   /* true only when a choice has just completed a run */
  var logBox = null;              /* decision log + earlier runs, created inside #treeBody */

  function makeRecord(nodeIndex, pos) {
    var node = S.nodes[nodeIndex];
    var c = node.choices[pos];
    return {
      node: nodeIndex,
      pos: pos,
      id: c.id,
      label: c.label,
      tag: c.tag,
      knowledge: typeof c.knowledge === 'number' ? c.knowledge : 0,
      routes: Array.isArray(c.routes) ? c.routes.slice() : [],
      ripple: !!c.ripple,
      outcome: c.outcome || '',
      echo: c.echo || c.outcome || ''
    };
  }

  /* Rebuild records from saved ids so stored data can never go stale. */
  function normalizeChoices(ids) {
    var out = [];
    if (!Array.isArray(ids)) return out;
    for (var i = 0; i < ids.length && i < S.nodes.length; i++) {
      var opts = S.nodes[i].choices;
      var pos = -1;
      for (var j = 0; j < opts.length; j++) {
        if (opts[j].id === ids[i]) { pos = j; break; }
      }
      if (pos < 0) break;
      out.push(makeRecord(i, pos));
    }
    return out;
  }

  function knowledgeOf(choices) {
    var k = 0;
    (choices || []).forEach(function (c) { k += c.knowledge || 0; });
    return k;
  }
  function knowledge() { return knowledgeOf(state.choices); }

  function saveState() {
    if (!storeOk) return;
    try {
      var ids = state.choices.map(function (c) { return c.id; });
      window.localStorage.setItem(STORE_KEY, JSON.stringify({ v: 2, ids: ids }));
    } catch (err) {
      storeOk = false;
    }
  }

  function loadState() {
    try {
      var raw = null;
      try { raw = window.localStorage.getItem(STORE_KEY); } catch (err) { storeOk = false; }
      if (!raw) return null;
      var data = JSON.parse(raw);
      if (!data || !Array.isArray(data.ids)) return null;
      return { choices: normalizeChoices(data.ids) };
    } catch (err) {
      return null;
    }
  }

  /* ---- Run history (separate optional key; never breaks the timeline) ---- */
  function readHistory() {
    try {
      var raw = window.localStorage.getItem(HIST_KEY);
      if (!raw) return [];
      var data = JSON.parse(raw);
      var runs = data && Array.isArray(data.runs) ? data.runs : (Array.isArray(data) ? data : []);
      return runs.filter(function (r) {
        return r && typeof r.endingId === 'string' && Array.isArray(r.choiceIds);
      }).slice(0, MAX_HISTORY);
    } catch (err) {
      return [];
    }
  }

  function recordRun(endingData) {
    try {
      var ids = state.choices.map(function (c) { return c.id; });
      var entry = {
        endingId: endingData.id,
        endingTitle: endingData.title,
        knowledge: knowledge(),
        choiceIds: ids,
        at: Date.now()
      };
      var list = readHistory();
      if (list.length && list[0].endingId === entry.endingId && list[0].choiceIds.join(',') === ids.join(',')) {
        list[0].at = entry.at;           /* same run finished again: refresh, do not duplicate */
      } else {
        list.unshift(entry);
      }
      if (list.length > MAX_HISTORY) list = list.slice(0, MAX_HISTORY);
      window.localStorage.setItem(HIST_KEY, JSON.stringify({ v: 1, runs: list }));
    } catch (err) { /* storage full or blocked: history is optional */ }
  }

  /* Optional MySQL sync through api/timeline.php (fails silently).
     The endpoint needs the session's CSRF token. A page load embeds it in
     window.WHATIF_CSRF; if the session has ended, the first try answers
     session_expired, we fetch a fresh token and try once more. */
  function fetchCsrfToken() {
    if (!window.fetch) return Promise.resolve(null);
    try {
      return window.fetch('api/auth.php?action=csrf', {
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json' }
      })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (data) {
          if (data && typeof data.csrf === 'string' && data.csrf) {
            window.WHATIF_CSRF = data.csrf;
            return data.csrf;
          }
          return null;
        })
        .catch(function () { return null; });
    } catch (err) { return Promise.resolve(null); }
  }

  function syncRemote(retried) {
    if (!window.WHATIF_API || !window.fetch) return;
    try {
      var ready = (typeof window.WHATIF_CSRF === 'string' && window.WHATIF_CSRF)
        ? Promise.resolve(window.WHATIF_CSRF)
        : fetchCsrfToken();
      ready.then(function (token) {
        if (!token) return null;
        return window.fetch(window.WHATIF_API, {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': token },
          body: JSON.stringify({ ids: state.choices.map(function (c) { return c.id; }) })
        }).then(function (r) {
          if (r.status === 403 && !retried) {
            return r.json().then(function (d) {
              if (d && (d.error === 'session_expired' || d.error === 'csrf_failed')) {
                window.WHATIF_CSRF = '';
                return fetchCsrfToken().then(function (fresh) {
                  if (fresh) syncRemote(true);
                });
              }
            }).catch(function () {});
          }
          return null;
        });
      }).catch(function () {});
    } catch (err) { /* ignore */ }
  }

  function restoreFromRemote() {
    if (!window.WHATIF_API || !window.fetch) return;
    try {
      window.fetch(window.WHATIF_API, {
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json' }
      })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (data) {
          if (!data || !data.persisted || !Array.isArray(data.ids) || !data.ids.length) return;
          if (busy || state.choices.length) return;
          var choices = normalizeChoices(data.ids);
          if (!choices.length) return;
          state.choices = choices;
          renderAll(true);
        })
        .catch(function () {});
    } catch (err) { /* ignore */ }
  }

  /* ---------------------------------------------------------------------
     Endings
     --------------------------------------------------------------------- */
  function endingMatches(e, ids) {
    var i;
    if (Array.isArray(e.requires) && e.requires.length) {
      for (i = 0; i < e.requires.length; i++) {
        if (ids.indexOf(e.requires[i]) < 0) return false;
      }
    }
    if (Array.isArray(e.excludes) && e.excludes.length) {
      for (i = 0; i < e.excludes.length; i++) {
        if (ids.indexOf(e.excludes[i]) >= 0) return false;
      }
    }
    return true;
  }

  function endingFor(k, ids) {
    var list = S.endings || [];
    if (!list.length) return {};
    if (!ids) ids = state.choices.map(function (c) { return c.id; });
    var i, e;

    /* 1. Conditional endings (requires / excludes, and min when both are given), in data order. */
    for (i = 0; i < list.length; i++) {
      e = list[i];
      if (!e.requires && !e.excludes) continue;
      if (typeof e.min === 'number' && k < e.min) continue;
      if (endingMatches(e, ids)) return e;
    }
    /* 2. Knowledge thresholds, in data order. */
    for (i = 0; i < list.length; i++) {
      e = list[i];
      if (e.requires || e.excludes) continue;
      if (typeof e.min !== 'number' || k >= e.min) return e;
    }
    /* 3. Safe fallback. */
    return list[list.length - 1];
  }

  function currentNode() {
    var i = state.choices.length;
    if (i < S.nodes.length) {
      return { kind: 'node', index: i, data: S.nodes[i], chapter: 'Decision ' + (i + 1) + ' of ' + S.nodes.length };
    }
    return { kind: 'ending', index: i, data: endingFor(knowledge()), chapter: 'Ending unlocked' };
  }

  /* ---------------------------------------------------------------------
     Narration
     --------------------------------------------------------------------- */
  function setSpeakingLine(i) {
    $$('.beat', el.body).forEach(function (beat, idx) {
      var on = idx === i;
      beat.classList.toggle('is-speaking', on);
      if (on) beat.setAttribute('aria-current', 'true');
      else beat.removeAttribute('aria-current');
    });
  }

  function syncNarr() {
    if (!el.narr || !narrator) return;
    var supported = narrator.supported;
    var on = supported && narrator.enabled();
    el.narr.classList.toggle('is-on', !!on);
    if (el.narrOn) {
      el.narrOn.checked = !!on;
      el.narrOn.disabled = !supported;
    }
    if (el.narrControls) el.narrControls.hidden = !on;
    if (el.narrState) el.narrState.textContent = supported ? (on ? 'On' : 'Off') : 'Unavailable';
    var st = narrator.status();
    /* Music and ambience soften only while speech is actually running; the
       state event fires after pause, stop, error and the natural end too. */
    if (snd && typeof snd.setDuck === 'function') snd.setDuck(st === 'speaking');
    var label = st === 'speaking' ? 'Pause' : st === 'paused' ? 'Resume' : st === 'ended' ? 'Listen again' : 'Listen';
    if (el.narrPlayLabel) el.narrPlayLabel.textContent = label;
    if (el.narrPlay) el.narrPlay.setAttribute('aria-label', label + ' narration');
    el.narr.classList.toggle('is-speaking', st === 'speaking');
    el.narr.classList.toggle('is-paused', st === 'paused');
  }

  function fillVoices(list) {
    if (!el.narrVoice || !narrator) return;
    if (!list || !list.length) {
      el.narrVoice.innerHTML = '<option value="">No voices installed</option>';
      if (el.narrNote) el.narrNote.textContent = 'This device reports no installed speech voices, so the reading voice cannot play here. The story and the captions below work as normal.';
      return;
    }
    if (el.narrNote) el.narrNote.textContent = narrNoteDefault;
    el.narrVoice.innerHTML = list.map(function (v) {
      return '<option value="' + esc(narrator.voiceKey(v)) + '">' + esc(v.name) + ' · ' + esc(v.lang) + '</option>';
    }).join('');
    var cur = narrator.currentVoice();
    if (cur) el.narrVoice.value = narrator.voiceKey(cur);
  }

  function initNarration() {
    if (!el.narr || !narrator) return;
    narrator.init();
    if (el.narrRate) el.narrRate.value = String(narrator.rate());

    if (!narrator.supported) {
      if (el.narrNote) el.narrNote.textContent = 'This browser does not offer built-in speech, so narration is unavailable. The story still works, with captions below.';
      if (el.narrRate) el.narrRate.disabled = true;
      if (el.narrVoice) el.narrVoice.disabled = true;
      syncNarr();
      return;
    }

    narrator.on('voices', fillVoices);
    narrator.on('state', syncNarr);
    narrator.on('line', setSpeakingLine);
    fillVoices(narrator.voices());

    if (el.narrOn) {
      el.narrOn.addEventListener('change', function () {
        if (el.narrOn.checked) {
          narrator.setEnabled(true);
          syncNarr();
          narrator.play();
        } else {
          narrator.setEnabled(false);
          setSpeakingLine(-1);
          syncNarr();
        }
      });
    }
    if (el.narrPlay) {
      el.narrPlay.addEventListener('click', function () {
        var st = narrator.status();
        if (st === 'speaking') narrator.pause();
        else if (st === 'paused') narrator.resume();
        else narrator.play();
      });
    }
    if (el.narrReplay) {
      el.narrReplay.addEventListener('click', function () { narrator.replay(); });
    }
    if (el.narrVoice) {
      el.narrVoice.addEventListener('change', function () { narrator.setVoice(el.narrVoice.value); });
    }
    if (el.narrRate) {
      el.narrRate.addEventListener('change', function () { narrator.setRate(parseFloat(el.narrRate.value) || 1); });
    }
    syncNarr();
  }

  function setNarrationTrack(d) {
    if (!narrator || !narrator.supported) return;
    var lines = (d.beats || []).map(function (b) { return { text: b.t, say: b.say }; });
    narrator.setTrack({ lines: lines, mood: d.mood || 'default', audio: d.audio || null }, false);
  }

  function startNarration() {
    if (!narrator || !narrator.supported || !narrator.enabled()) return;
    window.setTimeout(function () { if (!busy) narrator.play(); }, 140);
  }

  function stopNarration() {
    if (narrator && narrator.supported) narrator.stop();
    setSpeakingLine(-1);
  }

  /* ---------------------------------------------------------------------
     Story rendering
     --------------------------------------------------------------------- */
  function fillMeter(k) {
    var segs = $$('i', el.meterBar);
    var on = clamp(Math.round(k), 0, segs.length);
    segs.forEach(function (s, i) { s.classList.toggle('is-on', i < on); });
    el.meterVal.textContent = signed(k);
  }

  /* The image register entry for a plate (matched by file path). */
  function imgFor(src) {
    for (var k in IMG) {
      if (Object.prototype.hasOwnProperty.call(IMG, k) && (IMG[k].file === src || IMG[k].src === src)) return IMG[k];
    }
    return null;
  }

  /* One responsive <img> from the register. Returns '' when the image is unknown. */
  function imgTag(id, cls, sizes) {
    var m = IMG[id];
    if (!m) return '';
    return '<img class="' + esc(cls) + '" src="' + esc(m.src) + '" srcset="' + esc(m.srcset) + '" sizes="' + esc(sizes || '100vw') + '" width="' + m.w + '" height="' + m.h + '" alt="' + esc(m.alt) + '" loading="lazy" decoding="async" style="object-position:' + esc(m.crop || '50% 50%') + '">';
  }

  function renderPlate(p) {
    if (!p || !p.src) return '';
    var m = imgFor(p.src);
    var attrs = m
      ? ' srcset="' + esc(m.srcset) + '" sizes="(max-width: 900px) 92vw, 560px" width="' + m.w + '" height="' + m.h + '"'
      : '';
    return '<figure class="plate">'
      + '<div class="plate__frame"><img src="' + esc(p.src) + '"' + attrs + ' alt="' + esc(p.alt || '') + '" loading="eager" decoding="async"></div>'
      + '<figcaption class="plate__cap">'
      + '<span class="plate__kind">' + esc(p.kind || '') + '</span>'
      + '<span class="plate__title">' + (p.title || '') + '</span>'
      + (p.cap ? '<span class="plate__note">' + esc(p.cap) + '</span>' : '')
      + (p.credit ? '<span class="plate__credit">' + esc(p.credit) + '</span>' : '')
      + '</figcaption></figure>';
  }

  /* One line of fiction that reacts to the latest earlier choice it knows. */
  function renderBecause(d) {
    if (!d.because) return '';
    for (var i = state.choices.length - 1; i >= 0; i--) {
      var b = d.because[state.choices[i].id];
      if (b) {
        return '<p class="because"><span class="because__k">In your thread' + (b.from ? ' · since ' + esc(b.from) : '') + ' · fiction</span><span class="because__t">' + esc(b.t) + '</span></p>';
      }
    }
    return '';
  }

  /* Keep sourced history and invented staging visibly apart. */
  function renderReality(d) {
    if (!d.reality || (!d.reality.documented && !d.reality.imagined)) return '';
    return '<section class="reality" aria-label="Documented history and imagination">'
      + '<p class="reality__title">What is documented, <em>what is imagined here</em></p>'
      + '<div class="reality__cols">'
      + '<div class="reality__col"><span class="reality__k">Documented</span><p>' + esc(d.reality.documented || '') + '</p></div>'
      + '<div class="reality__col reality__col--im"><span class="reality__k">Imagined in this scene</span><p>' + esc(d.reality.imagined || '') + '</p></div>'
      + '</div></section>';
  }

  function renderBeats(d) {
    var beats = d.beats || [];
    var html = renderPlate(d.plate);
    html += '<div class="beats">' + beats.map(function (b, i) {
      return '<p class="beat" data-beat="' + i + '">'
        + '<span class="beat__ic" aria-hidden="true">' + ic(b.i || 'star') + '</span>'
        + '<span class="beat__text">' + esc(b.t) + '</span>'
        + '</p>';
    }).join('') + '</div>';
    return html;
  }

  function renderFacts(d) {
    var html = '';
    if (d.figures && d.figures.length) {
      html += '<div class="facts__group"><p class="facts__label">People</p><ul class="figures">';
      d.figures.forEach(function (f) {
        html += '<li class="figure"><span class="figure__badge" aria-hidden="true">' + esc(String(f.name).charAt(0)) + '</span>'
          + '<span class="figure__body"><b>' + esc(f.name) + '</b><em>' + esc(f.role) + '</em></span></li>';
      });
      html += '</ul></div>';
    }
    if (d.stats && d.stats.length) {
      html += '<div class="facts__group"><p class="facts__label">Figures</p><ul class="stats">';
      d.stats.forEach(function (s) {
        html += '<li class="stat"><span class="stat__val">' + esc(s.value) + '</span>'
          + '<span class="stat__text"><span class="stat__label">' + esc(s.label) + (s.est ? ' <span class="stat__tag">Estimate</span>' : '') + '</span>'
          + '<span class="stat__note">' + esc(s.note) + '</span></span></li>';
      });
      html += '</ul></div>';
    }
    return html;
  }

  function renderNote(d) {
    if (!d.note) return '';
    var deeper = (d.deeper || []).map(function (p) { return '<li>' + esc(p) + '</li>'; }).join('');
    var sources = (d.sources || []).map(function (s) {
      return '<a href="' + esc(s.u) + '" target="_blank" rel="noopener">' + esc(s.t) + '</a>';
    }).join('');
    return '<details class="note"><summary>Go deeper — the history</summary>'
      + '<div class="note__body"><p>' + esc(d.note) + '</p>'
      + (deeper ? '<ul class="note__deeper">' + deeper + '</ul>' : '')
      + (sources ? '<p class="note__src"><span>Sources</span>' + sources + '</p>' : '')
      + '</div></details>';
  }

  /* One line per decision: what your choice did. Fiction, marked as such. */
  function renderEchoes() {
    if (!state.choices.length) return '';
    var items = state.choices.map(function (c, i) {
      var node = S.nodes[c.node] || {};
      return '<li class="echo">'
        + '<span class="echo__step" aria-hidden="true">' + (ROMAN[i] || (i + 1)) + '</span>'
        + '<span class="echo__body">'
        + '<span class="echo__meta">' + esc(node.yearShort || '') + ' · ' + esc(c.label) + ' <span class="echo__delta">' + esc(signed(c.knowledge || 0)) + '</span></span>'
        + '<span class="echo__text">' + esc(c.echo || c.outcome || '') + '</span>'
        + '</span></li>';
    }).join('');
    return '<section class="echoes" aria-label="What your decisions did in this thread">'
      + '<p class="echoes__title">What your decisions did <em>your thread, fiction</em></p>'
      + '<ol class="echoes__list">' + items + '</ol>'
      + '</section>';
  }

  function renderEnding(d) {
    var thread = state.choices.map(function (c) { return '<b>' + esc(c.tag) + '</b>'; }).join('<i>→</i>');
    var html = '<div class="ending">'
      + '<span class="ending__stamp">' + ic('star', 'icon') + 'Ending unlocked</span>'
      + (d.kicker ? '<p class="ending__kicker">' + esc(d.kicker) + '</p>' : '')
      + '<p class="ending__thread"><span>Your thread</span>' + (thread || '<b>No choices</b>') + '</p>';

    html += renderEchoes();

    if (d.compare) {
      var c = d.compare;
      html += '<section class="compare" aria-label="Our history and your thread">'
        + '<p class="compare__title">Two timelines, side by side</p>'
        + '<div class="compare__cols">'
        + '<div class="compare__col compare__col--real"><span class="compare__k">Our history</span><p>' + esc(c.real) + '</p></div>'
        + '<div class="compare__col compare__col--yours"><span class="compare__k">Your thread <em>fiction</em></span><p>' + esc(c.yours) + '</p></div>'
        + '</div>';
      if (c.bars && c.bars.length) {
        html += '<div class="bars">';
        c.bars.forEach(function (b) {
          html += '<div class="bar">'
            + '<p class="bar__label">' + esc(b.label) + '</p>'
            + '<div class="bar__row"><span class="bar__k">Our history</span><span class="bar__track"><i class="bar__fill bar__fill--real" data-w="' + clamp(b.real, 0, 100) + '"></i></span><span class="bar__v">' + clamp(b.real, 0, 100) + '%</span></div>'
            + '<div class="bar__row"><span class="bar__k">Your thread</span><span class="bar__track"><i class="bar__fill bar__fill--yours" data-w="' + clamp(b.yours, 0, 100) + '"></i></span><span class="bar__v">' + clamp(b.yours, 0, 100) + '%</span></div>'
            + '</div>';
        });
        html += '</div>';
      }
      html += '<p class="compare__note">“Your thread” bars are fictional estimates for this alternate history, not historical data. “Our history”: the ancient Library’s own collection is not preserved; its works survive only through later copies.</p>'
        + '</section>';
    }

    if (d.consequences && d.consequences.length) {
      html += '<ul class="cons" aria-label="What your thread changed">';
      d.consequences.forEach(function (x) {
        html += '<li class="con">' + ic(x.i || 'star', 'con__ic') + '<span class="con__body"><b>' + esc(x.t) + '</b><em>' + esc(x.d) + '</em></span></li>';
      });
      html += '</ul>';
    }

    if (d.epilogue) {
      html += '<p class="ending__epilogue">' + esc(d.epilogue) + '</p>';
    }

    html += '<div class="ending__actions">'
      + '<button type="button" class="btn btn--ink btn--sm" data-action="replay"><span>Replay this thread</span>' + ic('arrow') + '</button>'
      + '<a class="btn btn--ghost btn--sm" href="index.php#chapters"><span>All chapters</span></a>'
      + '</div></div>';
    return html;
  }

  /* ---------------------------------------------------------------------
     Authored eras (Phase 7, Stage 5): Era I to III scenes from the pack.
     Chapter I keeps its own rendering above. When the active thread is on an
     authored scene, renderEraStory takes over the same story elements.
     --------------------------------------------------------------------- */
  function tScene(id) {
    var list = (PACK && PACK.scenes) || [];
    for (var i = 0; i < list.length; i++) if (list[i].id === id) return list[i];
    return null;
  }

  /* The active thread on an authored scene: {t, sc} while playing (or the
     chapter-end scene), {t, sc, over:true} after the era has ended. */
  function eraNow() {
    if (!tEnabled()) return null;
    var t = tActive();
    if (!t) return null;
    var sc = tScene(t.sceneId);
    if (!sc || sc.chapter) return null;
    /* The finale (the three saga endings) keeps its own card after the end. */
    if (PACK.finale && t.eraId === PACK.finale.id) {
      if (t.status === 'playing') return { t: t, sc: sc };
      if (t.status === 'ended') return { t: t, sc: sc, over: true };
      return null;
    }
    if (t.status === 'playing') return { t: t, sc: sc };
    if (t.status === 'ended' && t.endingId === null) return { t: t, sc: sc, over: true };
    return null;
  }

  function eraSceneTitle(id) {
    var s = tScene(id);
    return s ? s.title : '';
  }

  function eraLedgerHtml(t, era) {
    var visited = [], open = TL.openLeads(t), done = TL.resolvedLeads(t);
    (PACK.scenes || []).forEach(function (s) {
      if (s.chapter || s.eraId !== era.id) return;
      var d = t.decisions[s.id];
      if (!d) return;
      var label = '';
      (s.choices || []).forEach(function (c) { if (c.id === d.choiceId) label = c.label; });
      visited.push('<li><b>' + esc(s.title) + '</b><span>' + esc(label) + '</span></li>');
    });
    var openHtml = open.map(function (l) {
      return '<li><b>' + esc(l.question) + '</b><span>Open since ' + esc(eraSceneTitle(l.openedIn)) + '</span></li>';
    }).join('');
    var doneHtml = done.map(function (l) {
      return '<li><b>' + esc(l.question) + '</b><span>' + esc(l.outcome || 'Answered.') + '</span></li>';
    }).join('');
    return '<section class="era-ledger" aria-label="Era ledger">'
      + '<p class="era-ledger__title">' + (era.id === 'finale' ? 'Finale ledger' : 'Era ledger') + ' <em>your thread</em></p>'
      + '<div class="era-ledger__cols">'
      + '<div class="era-ledger__col"><p class="era-ledger__k">Decisions in this era</p><ol class="era-ledger__list">' + (visited.join('') || '<li><span>No decision yet.</span></li>') + '</ol></div>'
      + '<div class="era-ledger__col"><p class="era-ledger__k">Open leads</p><ul class="era-ledger__list">' + (openHtml || '<li><span>No lead is open.</span></li>') + '</ul>'
      + '<p class="era-ledger__k">Leads answered</p><ul class="era-ledger__list era-ledger__list--done">' + (doneHtml || '<li><span>No lead answered yet.</span></li>') + '</ul></div>'
      + '</div></section>';
  }

  /* The last card of the run: one per ending. Closing line, thread summary,
     and a way back to the start and to the timeline. No Continue anywhere. */
  function finaleCardHtml(em, era) {
    var t = em.t, sc = em.sc, card = sc.card || {};
    var route = TL.finaleEnding ? (TL.finaleEnding(PACK, t) || {}) : {};
    var open = TL.openLeads(t), done = TL.resolvedLeads(t);
    var html = '<div class="ending era-end finale-card">'
      + '<span class="ending__stamp">' + ic('star', 'icon') + esc(route.label || 'The finale') + '</span>'
      + '<p class="ending__kicker">' + esc(route.title || sc.title || '') + '</p>'
      + '<p class="ending__epilogue">' + esc(card.closing || '') + '</p>';
    if (route.tagline) html += '<p class="finale-card__tagline">' + esc(route.tagline) + '</p>';
    html += '<section class="finale-summary" aria-label="Thread summary">'
      + '<p class="era-end__k">Thread summary <em>what your thread carried here</em></p>';
    if (route.summary) html += '<p class="finale-summary__route">' + esc(route.summary) + '</p>';
    var picks = [];
    (PACK.scenes || []).forEach(function (s) {
      if (s.eraId !== era.id) return;
      var d = t.decisions[s.id];
      if (!d) return;
      var label = '';
      (s.choices || []).forEach(function (c) { if (c.id === d.choiceId) label = c.label; });
      picks.push('<li><b>' + esc(s.title) + '</b><span>' + esc(label) + '</span></li>');
    });
    html += '<p class="era-end__k">Choices in the finale</p><ol class="era-end__list">' + (picks.join('') || '<li><span>No choice yet.</span></li>') + '</ol>';
    var finals = ['last-choice', 'human-thread', 'machine-limit'].filter(function (id) { return t.leads && t.leads[id]; });
    html += '<p class="era-end__k">The three last questions, answered</p><ul class="era-end__list">';
    finals.forEach(function (id) {
      var l = t.leads[id];
      html += '<li><b>' + esc(l.question) + '</b><span>' + esc(l.outcome || 'Answered.') + '</span></li>';
    });
    if (!finals.length) html += '<li><span>No lead recorded.</span></li>';
    html += '</ul>';
    html += '<p class="era-end__count">' + done.length + ' leads answered on this thread. ' + open.length + ' left open.</p>';
    html += '</section>';
    if (!em.over) {
      html += '<div class="ending__actions"><button type="button" class="btn btn--ink btn--sm" data-era-ack><span>Close the finale and read the record</span>' + ic('arrow') + '</button></div>';
    } else {
      html += '<div class="ending__actions">'
        + '<button type="button" class="btn btn--ink btn--sm" data-action="replay"><span>Begin a new thread at Chapter I</span>' + ic('arrow') + '</button>'
        + '<a class="btn btn--ghost btn--sm" href="#eraPanel"><span>Back to the timeline</span></a>'
        + '</div>';
    }
    html += '</div>';
    return html;
  }

  function eraEndCardHtml(em, era) {
    if (era.id === 'finale') return finaleCardHtml(em, era);
    var t = em.t, sc = em.sc, card = sc.card || {};
    var open = TL.openLeads(t), done = TL.resolvedLeads(t);
    var html = '<div class="ending era-end">'
      + '<span class="ending__stamp">' + ic('star', 'icon') + 'End of Era ' + esc(era.numeral) + '</span>'
      + '<p class="ending__epilogue">' + esc(sc.note || '') + '</p>'
      + '<section class="era-end__leads" aria-label="Open leads">'
      + '<p class="era-end__k">Open leads <em>questions still pulling at your thread</em></p>'
      + '<ul class="era-end__list">';
    open.forEach(function (l) {
      var carried = l.openedEra !== era.id;
      html += '<li><b>' + esc(l.question) + '</b><span>Open since ' + esc(eraSceneTitle(l.openedIn)) + (carried ? ' · carried from an earlier era' : '') + '</span></li>';
    });
    if (!open.length) html += '<li><span>No lead is open.</span></li>';
    html += '</ul>';
    html += '<p class="era-end__k">Leads answered in Era ' + esc(era.numeral) + '</p><p class="era-end__count">' + done.filter(function (l) { return l.resolvedEra === era.id; }).length + ' answered. ' + done.length + ' in total on this thread.</p>';
    if (card.next) {
      html += '<p class="era-end__next">' + esc(card.next) + '</p>';
      if (card.lead && t.leads && t.leads[card.lead]) {
        html += '<p class="era-end__pull"><span>Open lead</span>' + esc(t.leads[card.lead].question) + '</p>';
      }
    }
    html += '</section>';
    var next = TL.nextStep ? TL.nextStep(PACK, t) : null;
    if (!em.over) {
      html += '<div class="ending__actions"><button type="button" class="btn btn--ink btn--sm" data-era-ack><span>Close Era ' + esc(era.numeral) + ' and read the ledger</span>' + ic('arrow') + '</button></div></div>';
    } else if (next) {
      if (card.final) html += '<p class="era-end__soon">' + esc(card.final) + '</p>';
      var nextLabel = next.finale
        ? 'Continue into the finale: ' + esc(next.title || '')
        : 'Continue into Era ' + esc(next.numeral || '') + ': ' + esc(next.title || '');
      html += '<div class="ending__actions"><button type="button" class="btn btn--ink btn--sm" data-era-next><span>' + nextLabel + '</span>' + ic('arrow') + '</button></div></div>';
    } else {
      var soon = card.final ? esc(card.final) : 'This is the end of the playable thread.';
      html += '<div class="ending__actions"><p class="era-end__soon">' + soon + '</p></div></div>';
    }
    return html;
  }

  function renderEraStory(em, entering) {
    var sc = em.sc, t = em.t, era = TL.currentEra(PACK, t) || {};
    el.year.textContent = sc.year || '';
    el.place.textContent = sc.place || '';
    el.chapter.textContent = (era.id === 'finale' ? 'Finale' : 'Era ' + (era.numeral || '')) + ' · ' + (era.title || '');
    el.title.textContent = sc.title || '';
    if (el.realm) el.realm.textContent = sc.realm || '';

    var body = '';
    var im = sc.plate && IMG[sc.plate];
    if (im) {
      body += '<figure class="plate"><div class="plate__frame">' + imgTag(sc.plate, '', '(max-width: 900px) 92vw, 560px') + '</div>'
        + '<figcaption class="plate__cap"><span class="plate__kind">' + esc(im.kind) + '</span>'
        + '<span class="plate__title">' + esc(im.title) + '</span>'
        + (im.note ? '<span class="plate__note">' + esc(im.note) + '</span>' : '')
        + '<span class="plate__credit">' + esc(im.credit) + '</span></figcaption></figure>';
    }
    body += '<div class="beats">' + (sc.beats || []).map(function (b, i) {
      var txt = typeof b === 'string' ? b : (b && b.t) || '';
      return '<p class="beat" data-beat="' + i + '"><span class="beat__ic" aria-hidden="true">' + ic((b && b.i) || 'star') + '</span><span class="beat__text">' + esc(txt) + '</span></p>';
    }).join('') + '</div>';
    el.body.innerHTML = body;
    if (el.facts) el.facts.innerHTML = '';

    /* Turning point and discovery markers work the same way as in Chapter I. */
    var playable = !em.over && sc.kind !== 'chapter-end';
    var isTurning = playable && sc.kind === 'turning';
    if (el.turning) el.turning.hidden = !isTurning;
    if (el.turningNote) {
      el.turningNote.hidden = !playable;
      el.turningNote.textContent = isTurning
        ? 'Turning point. This moment cannot be skipped. Make a choice to continue.'
        : 'Optional discovery. You may read it or leave it for now.';
    }

    var noteHtml = '';
    if (sc.note) {
      noteHtml = '<details class="note" open><summary>Documented and imagined</summary><div class="note__body"><p>' + esc(sc.note) + '</p>'
        + ((sc.deeper && sc.deeper.length) ? '<ul class="note__deeper">' + sc.deeper.map(function (p) { return '<li>' + esc(p) + '</li>'; }).join('') + '</ul>' : '')
        + ((sc.sources && sc.sources.length) ? '<p class="note__src"><span>Sources</span>' + sc.sources.map(function (s) { return '<a href="' + esc(s.u) + '" target="_blank" rel="noopener">' + esc(s.t) + '</a>'; }).join('') + '</p>' : '')
        + '</div></details>';
    }
    el.note.innerHTML = eraLedgerHtml(t, era) + noteHtml;

    if (sc.kind === 'chapter-end') {
      el.choices.innerHTML = eraEndCardHtml(em, era);
    } else {
      var list = em.over ? [] : (TL.choicesFor ? TL.choicesFor(PACK, t, sc) : (sc.choices || []));
      var html = '<p class="choices__label">' + (isTurning ? 'What do you do?' : 'What do you do?') + '</p>';
      list.forEach(function (c, idx) {
        var cim = c.image && IMG[c.image] ? IMG[c.image] : null;
        html += '<button type="button" class="choice' + (cim ? ' choice--visual' : '') + '" data-era-pos="' + idx + '">'
          + '<span class="choice__key" aria-hidden="true">' + (idx === 0 ? 'A' : (idx === 1 ? 'B' : 'C')) + '</span>';
        if (cim) {
          html += '<span class="choice__media">' + imgTag(c.image, 'choice__img', '(max-width: 720px) 86vw, 150px')
            + '<span class="choice__cap">' + esc(cim.kind) + (cim.sketch ? '' : ' · ' + esc(cim.by)) + '</span></span>';
        } else {
          html += '<span class="choice__glyph" aria-hidden="true">' + ic(c.icon || 'arrow') + '</span>';
        }
        html += '<span class="choice__body">'
          + '<span class="choice__label">' + esc(c.label) + '</span>'
          + '<span class="choice__hint">' + esc(c.hint || '') + '</span>'
          + '</span>'
          + '<span class="choice__tag">' + esc(c.tag || 'Choice') + '</span>'
          + '<span class="choice__arrow" aria-hidden="true">' + ic('arrow') + '</span>'
          + '</button>';
      });
      if (!em.over && !list.length) {
        html += '<button type="button" class="btn btn--ink btn--sm era-ack" data-era-ack><span>Turn the page</span>' + ic('arrow') + '</button>';
      }
      if (!em.over && sc.kind === 'discovery' && list.length) {
        html += '<button type="button" class="btn btn--ghost btn--sm era-skip" data-era-skip><span>Leave it for now</span></button>';
      }
      el.choices.innerHTML = html;
    }

    /* Keep the Chapter I meter as it is; it reflects the four chapter choices. */
    var max = S.maxKnowledge || 0;
    var seg = '';
    for (var i = 0; i < max; i++) seg += '<i></i>';
    el.meterBar.innerHTML = seg;
    fillMeter(knowledge());

    if (snd && typeof snd.setMood === 'function') snd.setMood(sc.mood || 'node');
    setNarrationTrack({ beats: (sc.beats || []).map(function (b) { return { t: typeof b === 'string' ? b : (b && b.t) || '' }; }) });

    window.clearTimeout(enterTimer);
    if (el.story) {
      el.story.classList.remove('is-enter');
      if (entering && !reduceMotion.matches) {
        var risers = [el.head].concat($$('.beat', el.body)).concat([el.note]);
        if (sc.kind === 'chapter-end' || em.over) risers = risers.concat([$('.ending', el.choices)]);
        else risers = risers.concat($$('.choice', el.choices));
        risers.forEach(function (node, idx) {
          if (!node) return;
          node.setAttribute('data-rise', '');
          node.style.setProperty('--i', idx);
        });
        void el.story.offsetWidth;
        el.story.classList.add('is-enter');
        enterTimer = window.setTimeout(function () {
          el.story.classList.remove('is-enter');
        }, 1700);
      }
    }
  }

  function eraStore(t) {
    tStore(t);
    tRemoteSave(t);
  }

  function eraChoose(pos, btn) {
    if (busy) return;
    playAction();
    var em = eraNow();
    if (!em || em.over) return;
    var list = TL.choicesFor(PACK, em.t, em.sc);
    var picked = list[pos];
    if (!picked) return;
    var t2 = TL.choose(PACK, em.t, picked.id, Date.now());
    if (!t2) return;
    var rect = btn && btn.getBoundingClientRect ? btn.getBoundingClientRect() : { left: window.innerWidth / 2, top: window.innerHeight / 2, width: 0, height: 0 };
    var nx = TL.scene(PACK, t2);
    var era = TL.currentEra(PACK, t2) || {};
    stopNarration();
    sound('choice');
    $$('.choice', el.choices).forEach(function (b) {
      if (b === btn) b.classList.add('is-chosen'); else b.classList.add('is-dimmed');
      b.disabled = true;
    });
    runTransition({
      eyebrow: 'The thread shifts',
      year: nx && nx.yearShort ? nx.yearShort : (era.span || ''),
      caption: picked.outcome || picked.label,
      ox: rect.left + rect.width / 2, oy: rect.top + rect.height / 2,
      swap: function () {
        eraStore(t2);
        state.choices = normalizeChoices(TL.legacyIds(PACK, t2));
        renderAll(true);
      },
      done: afterSwap
    });
  }

  function eraSkip() {
    if (busy) return;
    playAction();
    var em = eraNow();
    if (!em || em.over) return;
    var t2 = TL.skip(PACK, em.t, Date.now());
    if (!t2) return;
    stopNarration();
    sound('back');
    var nx = TL.scene(PACK, t2);
    var era = TL.currentEra(PACK, t2) || {};
    runTransition({
      eyebrow: 'The thread moves on',
      year: nx && nx.yearShort ? nx.yearShort : (era.span || ''),
      caption: 'You leave this for now. It stays in the record.',
      ox: window.innerWidth / 2, oy: window.innerHeight * 0.55,
      swap: function () {
        eraStore(t2);
        state.choices = normalizeChoices(TL.legacyIds(PACK, t2));
        renderAll(true);
      },
      done: afterSwap
    });
  }

  function eraAck() {
    if (busy) return;
    playAction();
    var em = eraNow();
    if (!em || em.over) return;
    if (em.sc.kind !== 'chapter-end') return;
    var t2 = TL.acknowledge(PACK, em.t, Date.now());
    if (!t2) return;
    stopNarration();
    sound('chime');
    eraStore(t2);
    state.choices = normalizeChoices(TL.legacyIds(PACK, t2));
    renderAll(true);
    afterSwap();
  }

  function renderStory(entering) {
    var emNow = eraNow();
    if (emNow) { renderEraStory(emNow, entering); return; }
    var cur = currentNode();
    var d = cur.data;

    el.year.textContent = d.year;
    el.place.textContent = d.place;
    el.chapter.textContent = cur.chapter;
    el.title.textContent = d.title;
    if (el.realm) el.realm.textContent = d.realm || '';

    el.body.innerHTML = renderBecause(d) + renderBeats(d) + renderReality(d);
    if (el.facts) el.facts.innerHTML = renderFacts(d);
    el.note.innerHTML = renderNote(d);

    /* Turning-point marker: data only. Every Chapter I decision is a turning point. */
    var isTurning = false;
    if (cur.kind === 'node' && PACK && PACK.scenes) {
      for (var pi = 0; pi < PACK.scenes.length; pi++) {
        var ps = PACK.scenes[pi];
        if (ps.chapter && ps.node === cur.index) { isTurning = ps.kind === 'turning'; break; }
      }
    }
    if (el.turning) el.turning.hidden = !isTurning;
    if (el.turningNote) el.turningNote.hidden = !isTurning;

    if (cur.kind === 'node') {
      var html = '<p class="choices__label">What do you do?</p>';
      d.choices.forEach(function (c, idx) {
        var delta = typeof c.knowledge === 'number' ? c.knowledge : 0;
        var im = c.image && IMG[c.image] ? IMG[c.image] : null;
        html += '<button type="button" class="choice' + (im ? ' choice--visual' : '') + '" data-pos="' + idx + '" data-delta="' + delta + '">'
          + '<span class="choice__key" aria-hidden="true">' + (idx === 0 ? 'A' : 'B') + '</span>';
        if (im) {
          html += '<span class="choice__media">' + imgTag(c.image, 'choice__img', '(max-width: 720px) 86vw, 150px')
            + '<span class="choice__cap">' + esc(im.kind) + (im.sketch ? '' : ' · ' + esc(im.by)) + '</span></span>';
        } else {
          html += '<span class="choice__glyph" aria-hidden="true">' + ic(c.icon || 'arrow') + '</span>';
        }
        html += '<span class="choice__body">'
          + '<span class="choice__label">' + esc(c.label) + '</span>'
          + '<span class="choice__hint">' + esc(c.hint) + '</span>'
          + '</span>'
          + '<span class="choice__tag">' + esc(c.tag) + ' <span class="choice__delta" aria-label="' + esc('Knowledge ' + signed(delta)) + '">' + esc(signed(delta)) + '</span></span>'
          + '<span class="choice__arrow" aria-hidden="true">' + ic('arrow') + '</span>'
          + '</button>';
      });
      el.choices.innerHTML = html;
    } else {
      el.choices.innerHTML = renderEnding(d);
      if (pendingRunRecord) {
        pendingRunRecord = false;
        recordRun(d);
      }
    }

    /* Meter */
    var max = S.maxKnowledge || 0;
    var seg = '';
    for (var i = 0; i < max; i++) seg += '<i></i>';
    el.meterBar.innerHTML = seg;
    fillMeter(knowledge());

    /* Sound + narration for this scene */
    if (snd && typeof snd.setMood === 'function') snd.setMood(d.mood || 'ending');
    setNarrationTrack(d);

    /* Staggered entrance */
    window.clearTimeout(enterTimer);
    if (el.story) {
      el.story.classList.remove('is-enter');
      if (entering && !reduceMotion.matches) {
        var risers = [el.head, el.facts].concat($$('.beat', el.body)).concat([el.note]);
        if (cur.kind === 'ending') risers = risers.concat([$('.ending', el.choices)]);
        else risers = risers.concat($$('.choice', el.choices));
        risers.forEach(function (node, idx) {
          if (!node) return;
          node.setAttribute('data-rise', '');
          node.style.setProperty('--i', idx);
        });
        void el.story.offsetWidth;
        el.story.classList.add('is-enter');
        enterTimer = window.setTimeout(function () {
          el.story.classList.remove('is-enter');
        }, 1700);
      }
    }

    if (cur.kind === 'ending') {
      var fills = $$('.bar__fill', el.choices);
      if (reduceMotion.matches) {
        fills.forEach(function (f) { f.style.width = (f.getAttribute('data-w') || '0') + '%'; });
      } else {
        requestAnimationFrame(function () {
          requestAnimationFrame(function () {
            fills.forEach(function (f) {
              f.style.width = (f.getAttribute('data-w') || '0') + '%';
            });
          });
        });
      }
    }
  }

  /* ---------------------------------------------------------------------
     Timeline rail
     --------------------------------------------------------------------- */
  function renderRail() {
    var step = Math.min(state.choices.length, S.nodes.length);
    var buttons = $$('.rail-step', el.railSteps);
    buttons.forEach(function (btn, i) {
      var isDone = i < step;
      var isCurrent = i === step;
      btn.classList.toggle('is-done', isDone);
      btn.classList.toggle('is-current', isCurrent);
      btn.disabled = !isDone;
      if (isCurrent) btn.setAttribute('aria-current', 'step');
      else btn.removeAttribute('aria-current');
    });
    el.railFill.style.width = ((step / S.nodes.length) * 100) + '%';
  }

  /* ---------------------------------------------------------------------
     Map
     --------------------------------------------------------------------- */
  var mapApi = null;
  var mapApiOn = false;

  function mapSceneState() {
    var reached = [];
    var seen = {};
    var ripple = false;
    state.choices.forEach(function (c) {
      (c.routes || []).forEach(function (r) {
        if (!seen[r]) { seen[r] = true; reached.push(r); }
      });
      if (c.ripple) ripple = true;
    });
    var cur = currentNode();
    return {
      year: cur.data.year,
      knowledge: knowledge(),
      routes: reached,
      ripple: ripple,
      focus: cur.data.mapFocus || null
    };
  }

  function initMapModule() {
    mapApi = window.WhatifMap || null;
    if (mapApi && typeof mapApi.init === 'function' && el.mapSvg) {
      try {
        mapApi.init({
          svg: '#mapSvg',
          viewport: '#mapViewport',
          hint: '#mapHint',
          onPick: function () { sound('tick'); }
        });
        mapApiOn = true;
        return;
      } catch (err) {
        mapApiOn = false;
      }
    }
    initMapFallback();
  }

  function renderMap() {
    var st = mapSceneState();
    if (mapApiOn && mapApi && typeof mapApi.setScene === 'function') {
      try {
        mapApi.setScene(st);
        return;
      } catch (err) {
        mapApiOn = false;
      }
    }
    renderMapFallback(st);
  }

  /* ---- Inline fallback map (used only when window.WhatifMap is absent) ---- */
  var MAP_W = 900;
  var MAP_H = 753;
  var MIN_K = 1;
  var MAX_K = 4;
  var view = { k: 1, x: 0, y: 0 };
  var fallbackMapReady = false;

  function applyMap() {
    if (!el.mapViewport) return;
    el.mapViewport.setAttribute('transform', 'translate(' + view.x.toFixed(2) + ' ' + view.y.toFixed(2) + ') scale(' + view.k.toFixed(3) + ')');
  }

  function clampView() {
    view.k = clamp(view.k, MIN_K, MAX_K);
    if (view.k <= 1.0001) {
      view.k = 1;
      view.x = 0;
      view.y = 0;
      return;
    }
    view.x = clamp(view.x, MAP_W - MAP_W * view.k, 0);
    view.y = clamp(view.y, MAP_H - MAP_H * view.k, 0);
  }

  function zoomAt(px, py, factor) {
    var k = clamp(view.k * factor, MIN_K, MAX_K);
    var ratio = k / view.k;
    if (ratio === 1) return;
    view.x = px - (px - view.x) * ratio;
    view.y = py - (py - view.y) * ratio;
    view.k = k;
    clampView();
    applyMap();
  }

  function toSvg(clientX, clientY) {
    var r = el.mapSvg.getBoundingClientRect();
    return { x: (clientX - r.left) * (MAP_W / r.width), y: (clientY - r.top) * (MAP_H / r.height) };
  }

  function selectRegionFallback(region) {
    if (!el.mapHint || !region) return;
    var wasPicked = region.classList.contains('is-picked');
    $$('.region.is-picked', el.mapSvg).forEach(function (r) { r.classList.remove('is-picked'); });
    if (wasPicked) {
      el.mapHint.textContent = mapHintDefault;
      return;
    }
    region.classList.add('is-picked');
    var label = region.getAttribute('data-label') || '';
    var note = region.getAttribute('data-note') || '';
    /* notes often already start with the region name ("Greece — ...") */
    el.mapHint.textContent = note.indexOf(label) === 0 ? note : label + ' — ' + note;
    sound('tick');
  }

  function renderMapFallback(st) {
    if (!el.mapSvg) return;
    var k = st.knowledge;
    var reached = {};
    st.routes.forEach(function (r) { reached[r] = true; });

    $$('.region', el.mapSvg).forEach(function (region) {
      var rule = parseInt(region.getAttribute('data-rule'), 10);
      var lvl = 0;
      if (!isNaN(rule)) {
        if (k >= rule) lvl = 1;
        if (k >= rule + 2) lvl = 2;
      }
      region.classList.toggle('is-lit', lvl >= 1);
      region.classList.toggle('is-strong', lvl >= 2);
    });

    var litCities = { alexandria: true };
    $$('.route', el.mapSvg).forEach(function (path) {
      var on = !!reached[path.getAttribute('data-to')];
      path.classList.toggle('is-on', on);
      if (on) {
        var city = path.getAttribute('data-city');
        if (city) litCities[city] = true;
      }
    });
    $$('.city', el.mapSvg).forEach(function (city) {
      city.classList.toggle('is-on', !!litCities[city.getAttribute('data-city')]);
    });

    $$('.map__realm', el.mapSvg).forEach(function (g) {
      g.classList.toggle('is-on', g.getAttribute('data-realm') === st.year);
    });

    if (el.mapRipple) el.mapRipple.classList.toggle('is-on', !!st.ripple);
    if (el.mapYear) el.mapYear.textContent = st.year;

    /* Reset region pick when the scene changes */
    $$('.region.is-picked', el.mapSvg).forEach(function (r) { r.classList.remove('is-picked'); });
    if (el.mapHint) el.mapHint.textContent = mapHintDefault;
  }

  function initMapFallback() {
    if (!el.mapSvg || !el.mapViewport || fallbackMapReady) return;
    fallbackMapReady = true;

    /* Map size comes from the SVG itself (Natural Earth extent). */
    var vb = el.mapSvg.viewBox && el.mapSvg.viewBox.baseVal;
    if (vb && vb.width && vb.height) { MAP_W = vb.width; MAP_H = vb.height; }

    var pointers = new Map();
    var drag = null;
    var pinch = null;
    var down = null;
    var lastDrag = 0;
    var tapTarget = null;   /* real target of pointerdown (pointer capture retargets click) */

    function pinchInfo() {
      var pts = Array.from(pointers.values());
      return {
        dist: Math.hypot(pts[0].x - pts[1].x, pts[0].y - pts[1].y),
        mx: (pts[0].x + pts[1].x) / 2,
        my: (pts[0].y + pts[1].y) / 2
      };
    }

    el.mapSvg.addEventListener('pointerdown', function (e) {
      if (e.pointerType === 'mouse' && e.button !== 0) return;
      pointers.set(e.pointerId, { x: e.clientX, y: e.clientY });
      down = { x: e.clientX, y: e.clientY, target: e.target, moved: false };
      tapTarget = e.target;
      try { el.mapSvg.setPointerCapture(e.pointerId); } catch (err) { /* ignore */ }
      el.mapSvg.classList.add('is-grabbing');

      if (pointers.size === 1) {
        drag = { sx: e.clientX, sy: e.clientY, vx: view.x, vy: view.y };
        pinch = null;
      } else if (pointers.size === 2) {
        drag = null;
        pinch = pinchInfo();
        if (down) down.moved = true;
      }
    });

    el.mapSvg.addEventListener('pointermove', function (e) {
      if (!pointers.has(e.pointerId)) return;
      pointers.set(e.pointerId, { x: e.clientX, y: e.clientY });
      if (down && Math.hypot(e.clientX - down.x, e.clientY - down.y) > 5) down.moved = true;

      if (pointers.size >= 2) {
        var now = pinchInfo();
        if (pinch && now.dist > 0 && pinch.dist > 0) {
          var mid = toSvg(now.mx, now.my);
          var prev = toSvg(pinch.mx, pinch.my);
          view.x += mid.x - prev.x;
          view.y += mid.y - prev.y;
          clampView();
          zoomAt(mid.x, mid.y, now.dist / pinch.dist);
        }
        pinch = now;
        return;
      }

      if (!drag) return;
      var r = el.mapSvg.getBoundingClientRect();
      view.x = drag.vx + (e.clientX - drag.sx) * (MAP_W / r.width);
      view.y = drag.vy + (e.clientY - drag.sy) * (MAP_H / r.height);
      clampView();
      applyMap();
    });

    function endPointer(e) {
      if (!pointers.has(e.pointerId)) return;
      pointers.delete(e.pointerId);
      try { el.mapSvg.releasePointerCapture(e.pointerId); } catch (err) { /* ignore */ }

      if (pointers.size === 1) {
        var rest = Array.from(pointers.values())[0];
        drag = { sx: rest.x, sy: rest.y, vx: view.x, vy: view.y };
        pinch = null;
      } else if (pointers.size === 0) {
        drag = null;
        pinch = null;
        el.mapSvg.classList.remove('is-grabbing');
      }
    }

    el.mapSvg.addEventListener('pointerup', function (e) {
      if (down && down.moved) lastDrag = Date.now();
      endPointer(e);
      down = null;
    });
    el.mapSvg.addEventListener('pointercancel', function (e) {
      if (down && down.moved) lastDrag = Date.now();
      endPointer(e);
      down = null;
    });

    /* Click or tap a zone to read about the real region under it. A drag never counts. */
    el.mapSvg.addEventListener('click', function (e) {
      var target = tapTarget || e.target;
      tapTarget = null;
      if (Date.now() - lastDrag < 280) return;
      if (!target || !target.closest) return;
      var reg = target.closest('.region');
      if (reg) selectRegionFallback(reg);
    });

    el.mapSvg.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter' && e.key !== ' ') return;
      var target = e.target;
      if (!target || !target.classList || !target.classList.contains('region')) return;
      e.preventDefault();
      selectRegionFallback(target);
    });

    el.mapSvg.addEventListener('wheel', function (e) {
      /* Let the page scroll when the map is at its resting zoom and the user scrolls down */
      if (view.k <= 1.001 && e.deltaY > 0) return;
      e.preventDefault();
      var pt = toSvg(e.clientX, e.clientY);
      var factor = clamp(Math.exp(-e.deltaY * 0.0016), 0.75, 1.35);
      zoomAt(pt.x, pt.y, factor);
    }, { passive: false });

    el.mapSvg.addEventListener('dblclick', function (e) {
      var pt = toSvg(e.clientX, e.clientY);
      zoomAt(pt.x, pt.y, 1.6);
    });

    if (el.zoomIn) {
      el.zoomIn.addEventListener('click', function () { zoomAt(MAP_W / 2, MAP_H / 2, 1.32); });
    }
    if (el.zoomOut) {
      el.zoomOut.addEventListener('click', function () { zoomAt(MAP_W / 2, MAP_H / 2, 1 / 1.32); });
    }
    if (el.zoomReset) {
      el.zoomReset.addEventListener('click', function () {
        view.k = 1;
        view.x = 0;
        view.y = 0;
        applyMap();
      });
    }

    applyMap();
  }

  /* ---------------------------------------------------------------------
     Who held Alexandria strip
     --------------------------------------------------------------------- */
  /* Proportional bar above the period cards: duration is shown to scale. */
  function markScale() {
    if (!el.realmScale) return;
    var cur = currentNode();
    var y = cur.data.yearNum;
    var selected = null;
    if (el.realmStrip) {
      $$('.period.is-selected', el.realmStrip).forEach(function (b) { selected = b.getAttribute('data-start'); });
    }
    $$('.realm-scale__seg', el.realmScale).forEach(function (seg) {
      var s = parseInt(seg.getAttribute('data-start'), 10);
      var e = parseInt(seg.getAttribute('data-end'), 10);
      seg.classList.toggle('is-current', typeof y === 'number' && y >= s && y < e);
      seg.classList.toggle('is-selected', selected !== null && String(s) === selected);
    });
  }

  function renderRealmStrip() {
    if (!el.realmStrip) { markScale(); return; }
    var cur = currentNode();
    var y = cur.data.yearNum;
    var currentBtn = null;

    $$('.period', el.realmStrip).forEach(function (btn) {
      btn.classList.remove('is-selected');
      var s = parseInt(btn.getAttribute('data-start'), 10);
      var e = parseInt(btn.getAttribute('data-end'), 10);
      var on = typeof y === 'number' && y >= s && y < e;
      btn.classList.toggle('is-current', on);
      if (on) { btn.setAttribute('aria-current', 'true'); currentBtn = btn; }
      else btn.removeAttribute('aria-current');
    });

    if (el.realmInfo) {
      if (currentBtn) {
        var years = $('.period__years', currentBtn);
        el.realmInfo.textContent = currentBtn.getAttribute('data-name') + ' (' + (years ? years.textContent : '') + ') — ' + currentBtn.getAttribute('data-note');
      } else {
        el.realmInfo.textContent = 'Today — the Arab Republic of Egypt. The periods above show who ruled Alexandria before.';
      }
    }

    if (currentBtn && el.realmStrip.scrollWidth > el.realmStrip.clientWidth + 4) {
      var target = currentBtn.offsetLeft - (el.realmStrip.clientWidth - currentBtn.offsetWidth) / 2;
      el.realmStrip.scrollLeft = Math.max(0, target);
    }
    markScale();
  }

  /* ---------------------------------------------------------------------
     Branching tree
     --------------------------------------------------------------------- */
  var T = { stepW: 172, startX: 86, rootX: 34, midY: 160, upY: 88, downY: 232, h: 320 };

  function renderTree(entering) {
    var svg = el.treeSvg;
    if (!svg) return;
    var n = S.nodes.length;
    var choices = state.choices;
    var width = T.startX + n * T.stepW + 122;

    /* Empty state: a short note instead of an empty chart */
    if (!choices.length) {
      svg.setAttribute('viewBox', '0 0 640 96');
      svg.setAttribute('width', 640);
      svg.setAttribute('height', 96);
      svg.setAttribute('aria-label', 'Your branching tree is empty. Make a decision to draw the first line.');
      svg.innerHTML = '<text class="tnode__year" x="24" y="52" style="font-size:13px;letter-spacing:.14em">YOUR THREAD STARTS AT ' + esc(String(S.nodes[0] ? S.nodes[0].yearShort : '')) + '.</text>'
        + '<text class="tnode__tag" x="24" y="74" style="font-size:12px;letter-spacing:.02em;fill:#6b5f4f">Make a decision and the first line will be drawn here.</text>';
      return;
    }

    var lastNew = entering ? choices.length - 1 : -1;
    var out = [];

    out.push('<defs><linearGradient id="tGold" x1="0" y1="0" x2="1" y2="0">'
      + '<stop offset="0" stop-color="#1f1a15"/><stop offset=".55" stop-color="#8e2f1d"/><stop offset="1" stop-color="#8e2f1d"/>'
      + '</linearGradient></defs>');

    /* Root */
    out.push('<g class="tnode tnode--root" aria-hidden="true">'
      + '<circle cx="' + T.rootX + '" cy="' + T.midY + '" r="6" fill="#f2ead9" stroke="#1f1a15" stroke-width="1.4"/>'
      + '<text x="' + T.rootX + '" y="' + (T.midY + 26) + '" text-anchor="middle" class="tnode__year">START</text>'
      + '</g>');

    function pt(i) {
      return { x: T.startX + i * T.stepW, y: choices[i].pos === 0 ? T.upY : T.downY };
    }
    function curve(a, b) {
      var dx = Math.max(42, (b.x - a.x) * 0.5);
      return 'M' + a.x + ',' + a.y + ' C' + (a.x + dx) + ',' + a.y + ' ' + (b.x - dx) + ',' + b.y + ' ' + b.x + ',' + b.y;
    }

    for (var i = 0; i < choices.length; i++) {
      var c = choices[i];
      var node = S.nodes[i];
      var parent = i === 0 ? { x: T.rootX + 6, y: T.midY } : pt(i - 1);
      var p = pt(i);
      var isNew = i === lastNew;
      var newCls = isNew ? ' is-new' : '';
      var linkCls = isNew ? '' : ' is-drawn';
      var newAttr = isNew ? ' data-new="1"' : '';
      var ghostPos = c.pos === 0 ? 1 : 0;
      var g = { x: p.x, y: ghostPos === 0 ? T.upY : T.downY };
      var ghost = node.choices[ghostPos];

      if (ghost) {
        /* Ghost branch: the path not taken */
        out.push('<path class="tlink tlink--ghost' + linkCls + '"' + newAttr + ' pathLength="1" d="' + curve(parent, g) + '"/>');
        out.push('<g class="tnode tnode--ghost' + newCls + '" data-step="' + i + '" aria-hidden="true">'
          + '<circle class="tnode__ring" cx="' + g.x + '" cy="' + g.y + '" r="12"/>'
          + '<text class="tnode__tag" x="' + g.x + '" y="' + (g.y + 32) + '" text-anchor="middle">' + esc(String(ghost.tag).toUpperCase()) + '</text>'
          + '</g>');
      }

      /* Chosen branch */
      out.push('<path class="tlink tlink--chosen' + linkCls + '"' + newAttr + ' pathLength="1" d="' + curve(parent, p) + '"/>');
      out.push('<g class="tnode tnode--chosen' + newCls + '" data-step="' + i + '" role="button" tabindex="0"'
        + ' aria-label="Decision ' + (i + 1) + ', ' + esc(node.yearShort) + ': ' + esc(c.label) + '. Take it again.">'
        + '<circle class="tnode__halo" cx="' + p.x + '" cy="' + p.y + '" r="23"/>'
        + '<circle class="tnode__dot" cx="' + p.x + '" cy="' + p.y + '" r="15"/>'
        + '<text class="tnode__num" x="' + p.x + '" y="' + (p.y + 5) + '" text-anchor="middle">' + (ROMAN[i] || String(i + 1)) + '</text>'
        + '<text class="tnode__year" x="' + p.x + '" y="' + (p.y - 24) + '" text-anchor="middle">' + esc(node.yearShort) + '</text>'
        + '<text class="tnode__tag" x="' + p.x + '" y="' + (p.y + 33) + '" text-anchor="middle">' + esc(String(c.tag).toUpperCase()) + '</text>'
        + '</g>');
    }

    /* Ending node once the last decision is made */
    var total = S.nodes.length;
    if (choices.length >= total) {
      var end = endingFor(knowledge());
      var from = pt(choices.length - 1);
      var e = { x: T.startX + choices.length * T.stepW, y: T.midY };
      var eNew = entering && lastNew === choices.length - 1;
      out.push('<path class="tlink tlink--chosen' + (eNew ? '' : ' is-drawn') + '"' + (eNew ? ' data-new="1"' : '') + ' pathLength="1" d="' + curve(from, e) + '"/>');
      out.push('<g class="tnode tnode--ending' + (eNew ? ' is-new' : '') + '" aria-hidden="true">'
        + '<circle class="tnode__halo tnode__halo--ending" cx="' + e.x + '" cy="' + e.y + '" r="25"/>'
        + '<circle class="tnode__dot" cx="' + e.x + '" cy="' + e.y + '" r="18"/>'
        + '<path class="tnode__glyph" transform="translate(' + e.x + ' ' + e.y + ') scale(1.15)" d="M0,-7 L2,-2 L7,-2 L3,1.5 L4.5,7 L0,3.5 L-4.5,7 L-3,1.5 L-7,-2 L-2,-2 Z"/>'
        + '<text class="tnode__tag tnode__tag--ending" x="' + e.x + '" y="' + (e.y + 40) + '" text-anchor="middle">' + esc(end.title || '') + '</text>'
        + '</g>');
    }

    svg.setAttribute('viewBox', '0 0 ' + width + ' ' + T.h);
    svg.setAttribute('width', width);
    svg.setAttribute('height', T.h);
    svg.setAttribute('aria-label', 'Branching tree of your decisions: ' + choices.map(function (c) { return c.tag; }).join(' to ') + (choices.length >= total ? '. Ending: ' + endingFor(knowledge()).title : ''));
    svg.innerHTML = out.join('');

    if (entering && el.treeScroll) {
      /* Keep the newest decision in view on narrow screens. Scrolling to the
         very end overshoots while the ending slot is still empty, so stop
         about 90px past the newest node (or the ending node when it exists). */
      var sc = el.treeScroll;
      var newestX = choices.length >= total ? T.startX + choices.length * T.stepW : T.startX + (choices.length - 1) * T.stepW;
      var want = newestX + 90 - sc.clientWidth;
      sc.scrollLeft = Math.max(0, Math.min(sc.scrollWidth - sc.clientWidth, want));
    }

    if (entering) {
      var fresh = $$('.tlink[data-new]', svg);
      if (reduceMotion.matches) {
        fresh.forEach(function (p) { p.classList.add('is-drawn'); });
      } else {
        requestAnimationFrame(function () {
          requestAnimationFrame(function () {
            fresh.forEach(function (p) { p.classList.add('is-drawn'); });
          });
        });
      }
    }
  }

  /* ---------------------------------------------------------------------
     Decision log + earlier runs (readable text version of the timeline)
     --------------------------------------------------------------------- */
  function ensureLogBox() {
    if (logBox || !el.treeBody) return;
    logBox = document.createElement('div');
    logBox.className = 'dlog';
    logBox.id = 'gameLog';
    var legend = $('.tree-legend', el.treeBody);
    if (legend && legend.parentNode === el.treeBody) el.treeBody.insertBefore(logBox, legend);
    else el.treeBody.appendChild(logBox);
  }

  function fmtDate(at) {
    var d = new Date(at);
    if (isNaN(d.getTime())) return '';
    function p(n) { return n < 10 ? '0' + n : '' + n; }
    return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate());
  }

  function renderLog() {
    ensureLogBox();
    if (!logBox) return;

    var html = '<div class="dlog__block">'
      + '<p class="dlog__title">Decision log</p>';
    if (!state.choices.length) {
      html += '<p class="dlog__empty">No decisions yet. Your chosen path will be listed here, step by step.</p>';
    } else {
      html += '<ol class="dlog__list">';
      state.choices.forEach(function (c, i) {
        var node = S.nodes[c.node] || {};
        html += '<li class="dlog__item">'
          + '<span class="dlog__num" aria-hidden="true">' + (i + 1) + '</span>'
          + '<span class="dlog__body">'
          + '<span class="dlog__year">' + esc(node.yearShort || '') + '</span>'
          + '<span class="dlog__label">' + esc(c.label) + '</span>'
          + '<span class="dlog__meta">' + esc(c.tag) + ' · <span class="dlog__delta">' + esc(signed(c.knowledge || 0)) + ' knowledge</span></span>'
          + '</span>'
          + '<button type="button" class="dlog__revisit" data-revisit="' + i + '" aria-label="' + esc('Change decision ' + (i + 1) + ', ' + (node.yearShort || '') + ': ' + c.label) + '">Change</button>'
          + '</li>';
      });
      html += '</ol>';
      if (state.choices.length >= S.nodes.length) {
        var end = endingFor(knowledge());
        html += '<p class="dlog__end"><span>Ending</span> ' + esc(end.title || '') + '</p>';
      } else {
        var nextNode = S.nodes[state.choices.length];
        if (nextNode) html += '<p class="dlog__next"><span>Next</span> ' + esc(nextNode.yearShort) + ' · ' + esc(nextNode.title) + '</p>';
      }
    }
    html += '</div>';

    var runs = readHistory();
    html += '<div class="dlog__block dlog__block--history"' + (runs.length ? '' : ' hidden') + '>'
      + '<p class="dlog__title">Earlier threads on this device</p>'
      + '<ol class="dlog__history">';
    runs.slice(0, 5).forEach(function (r) {
      html += '<li class="dlog__run"><span class="dlog__run-title">' + esc(r.endingTitle || r.endingId) + '</span>'
        + '<span class="dlog__run-meta">' + esc(signed(typeof r.knowledge === 'number' ? r.knowledge : 0)) + ' knowledge · ' + esc(fmtDate(r.at)) + '</span></li>';
    });
    html += '</ol></div>';

    logBox.innerHTML = html;
  }

  /* ---------------------------------------------------------------------
     Full render
     --------------------------------------------------------------------- */
  function renderAll(entering) {
    renderStory(entering);
    renderRail();
    renderMap();
    renderRealmStrip();
    renderTree(entering);
    renderLog();
    renderThreads();
    saveState();
    syncRemote();
  }

  /* ---------------------------------------------------------------------
     Scene transition (delegates to window.WhatifCine when present)
     --------------------------------------------------------------------- */
  function clearTimers() {
    timers.forEach(function (t) { window.clearTimeout(t); });
    timers = [];
  }

  function runTransition(opts) {
    clearTimers();
    if (busy) return;
    busy = true;
    sound('shift');

    var swap = opts.swap || function () {};
    var done = opts.done || function () {};
    var ox = typeof opts.ox === 'number' ? opts.ox : window.innerWidth / 2;
    var oy = typeof opts.oy === 'number' ? opts.oy : window.innerHeight * 0.5;
    var swapped = false;
    var finished = false;

    function safeSwap() {
      if (swapped) return;
      swapped = true;
      try { swap(); } catch (err) { /* a render error must not leave the veil open */ }
    }
    function finish() {
      if (finished) return;
      finished = true;
      busy = false;
      try { done(); } catch (err) { /* ignore */ }
    }

    /* Shared overlay text (used by the fallback; cine.js may show its own copy) */
    if (el.cineEyebrow) el.cineEyebrow.textContent = opts.eyebrow || 'The thread shifts';
    if (el.cineYear) el.cineYear.textContent = opts.year || '';
    if (el.cineCaption) el.cineCaption.textContent = opts.caption || '';
    if (el.cine) {
      el.cine.style.setProperty('--ox', ox + 'px');
      el.cine.style.setProperty('--oy', oy + 'px');
      el.cine.setAttribute('aria-hidden', 'false');
    }

    /* 1. External film-like transition module */
    var cine = window.WhatifCine;
    if (cine && typeof cine.play === 'function' && el.cine) {
      try {
        cine.play({
          eyebrow: opts.eyebrow || 'The thread shifts',
          year: opts.year || '',
          caption: opts.caption || '',
          ox: ox,
          oy: oy,
          swap: safeSwap,
          done: function () {
            if (el.cine) el.cine.setAttribute('aria-hidden', 'true');
            finish();
          }
        });
        return;
      } catch (err) {
        /* fall through to the inline transition */
      }
    }

    /* 2. Inline fallback transition */
    if (reduceMotion.matches) {
      safeSwap();
      window.setTimeout(finish, 0);
      return;
    }

    if (!el.cine) {
      safeSwap();
      window.setTimeout(finish, 0);
      return;
    }

    el.cine.classList.remove('is-open', 'is-closing');
    document.body.classList.add('is-shifting');
    void el.cine.offsetWidth;
    el.cine.classList.add('is-active');

    requestAnimationFrame(function () {
      requestAnimationFrame(function () { el.cine.classList.add('is-open'); });
    });

    /* veil grows from the chosen row, content swaps behind it, veil closes */
    timers.push(window.setTimeout(safeSwap, 780));
    timers.push(window.setTimeout(function () { el.cine.classList.add('is-closing'); }, 1320));
    timers.push(window.setTimeout(function () {
      el.cine.classList.remove('is-active', 'is-open', 'is-closing');
      el.cine.setAttribute('aria-hidden', 'true');
      document.body.classList.remove('is-shifting');
      finish();
    }, 2080));
  }

  function focusStory() {
    if (!el.title) return;
    try { el.title.focus({ preventScroll: true }); } catch (err) { el.title.focus(); }
  }

  function afterSwap() {
    focusStory();
    startNarration();
  }

  /* ---------------------------------------------------------------------
     Decisions
     --------------------------------------------------------------------- */
  function choose(pos, btn) {
    if (busy) return;
    playAction();
    var cur = currentNode();
    if (cur.kind !== 'node') return;

    var picked = cur.data.choices[pos];
    if (!picked) return;

    var rect = btn && btn.getBoundingClientRect ? btn.getBoundingClientRect() : { left: window.innerWidth / 2, top: window.innerHeight / 2, width: 0, height: 0 };
    var ox = rect.left + rect.width / 2;
    var oy = rect.top + rect.height / 2;

    stopNarration();
    sound('choice');

    /* Mark the chosen option before the veil covers it */
    $$('.choice', el.choices).forEach(function (b) {
      if (b === btn) b.classList.add('is-chosen');
      else b.classList.add('is-dimmed');
      b.disabled = true;
    });

    var nextIdx = cur.index + 1;
    var nextK = knowledge() + (typeof picked.knowledge === 'number' ? picked.knowledge : 0);
    var bigYear;
    var willEnd = nextIdx >= S.nodes.length;
    if (!willEnd) {
      bigYear = S.nodes[nextIdx].yearShort;
    } else {
      bigYear = 'The present';
      void nextK;
    }

    runTransition({
      eyebrow: 'The thread shifts',
      year: bigYear,
      caption: picked.outcome || picked.label,
      ox: ox,
      oy: oy,
      swap: function () {
        state.choices.push(makeRecord(cur.index, pos));
        pendingRunRecord = willEnd;
        threadMirror();
        renderAll(true);
      },
      done: function () {
        if (currentNode().kind === 'ending') sound('chime');
        afterSwap();
      }
    });
  }

  function revisit(index) {
    if (busy) return;
    playAction();
    index = parseInt(index, 10);
    if (isNaN(index) || index < 0 || index >= state.choices.length || !S.nodes[index]) return;

    stopNarration();
    sound('back');

    runTransition({
      eyebrow: 'The thread rewinds',
      year: S.nodes[index].yearShort,
      caption: 'Choose again — the line will bend from here',
      ox: window.innerWidth / 2,
      oy: window.innerHeight * 0.55,
      swap: function () {
        pendingRunRecord = false;
        state.choices = state.choices.slice(0, index);
        threadMirror();
        renderAll(true);
      },
      done: afterSwap
    });
  }

  function replay() {
    if (busy) return;
    playNewThreadRun();

    stopNarration();
    sound('back');

    runTransition({
      eyebrow: 'A new thread',
      year: (S.nodes[0] && S.nodes[0].yearShort) || '',
      caption: 'The pen is back in your hand',
      swap: function () {
        pendingRunRecord = false;
        state.choices = [];
        threadStart();
        renderAll(true);
      },
      done: afterSwap
    });
  }

  /* ---------------------------------------------------------------------
     Living timeline: saved threads (Phase 7)
     - The engine (assets/js/timeline.js) is pure. This block only stores
       threads in localStorage (and, when signed in on PHP, api/threads.php).
     - Chapter I keeps its old state and old keys. After every state change
       the active thread is rebuilt from the four Chapter I decisions, so the
       thread, the save and the ending can never disagree.
     --------------------------------------------------------------------- */
  var tIndex = { active: null, ids: [] };
  var tPulled = false;
  var tNotice = '';

  function tEnabled() { return !!(TL && PACK && TL.create && PACK.scenes && PACK.scenes.length); }

  function tReadIndex() {
    try {
      var raw = window.localStorage.getItem(THREADS_KEY);
      var d = raw ? JSON.parse(raw) : null;
      var ids = d && Array.isArray(d.ids) ? d.ids.filter(function (x) { return TL.validId(x); }) : [];
      tIndex = { active: d && TL.validId(d.active) ? d.active : (ids[0] || null), ids: ids.slice(0, MAX_THREADS) };
    } catch (err) { tIndex = { active: null, ids: [] }; }
  }
  function tWriteIndex() {
    try { window.localStorage.setItem(THREADS_KEY, JSON.stringify({ v: 1, active: tIndex.active, ids: tIndex.ids })); } catch (err) { /* storage blocked */ }
  }
  function tLoad(id) {
    try {
      var raw = window.localStorage.getItem(THREAD_PREFIX + id);
      return raw ? TL.parse(PACK, raw) : null;
    } catch (err) { return null; }
  }
  function tStore(t) {
    if (!t || !TL.validate(PACK, t)) return false;
    try { window.localStorage.setItem(THREAD_PREFIX + t.id, TL.serialize(t)); return true; } catch (err) { return false; }
  }
  function tAll() {
    var out = [];
    tIndex.ids.forEach(function (id) { var t = tLoad(id); if (t) out.push(t); });
    out.sort(function (a, b) { return (b.updatedAt || 0) - (a.updatedAt || 0); });
    return out;
  }
  function tActive() { return tIndex.active ? tLoad(tIndex.active) : null; }

  /* Rebuild a thread from Chapter I decision records (never mutates `base`). */
  function tBuild(base, records) {
    if (!base && tIndex.ids.length >= MAX_THREADS) return null;
    var t = TL.create(PACK, {
      id: base ? base.id : undefined,
      name: base ? base.name : 'Thread ' + (tIndex.ids.length + 1),
      now: Date.now()
    });
    if (base) t.createdAt = base.createdAt;
    for (var i = 0; i < records.length; i++) {
      var r = records[i], sc = null;
      for (var j = 0; j < PACK.scenes.length; j++) {
        if (PACK.scenes[j].chapter && PACK.scenes[j].node === r.node) { sc = PACK.scenes[j]; break; }
      }
      if (!sc) { t = null; break; }
      var cid = null;
      sc.choices.forEach(function (c) { if (c.oldId === r.id) cid = c.id; });
      if (!cid) { t = null; break; }
      t = TL.choose(PACK, t, cid, Date.now() - (records.length - i));
      if (!t) break;
    }
    if (!t) return null;
    if (t.status === 'ended' && t.endingId) {
      for (var e = 0; e < (PACK.endings || []).length; e++) {
        if (PACK.endings[e].id === t.endingId) t.name = String(PACK.endings[e].title).slice(0, 60);
      }
    }
    t.updatedAt = Date.now();
    return t;
  }

  function threadMirror() {
    if (!tEnabled()) return;
    var cur = tActive();
    var t = tBuild(cur, state.choices);
    if (!t) return;
    if (tIndex.ids.indexOf(t.id) < 0) tIndex.ids.push(t.id);
    tIndex.active = t.id;
    tStore(t);
    tWriteIndex();
    tRemoteSave(t);
  }

  function threadStart() {
    if (!tEnabled()) return;
    playNewThreadRun();
    if (tIndex.ids.length >= MAX_THREADS) {
      tNotice = 'You have ' + MAX_THREADS + ' saved threads. Delete one to begin another.';
      renderThreads();
      return;
    }
    tNotice = '';
    var t = TL.create(PACK, { name: 'Thread ' + (tIndex.ids.length + 1), now: Date.now() });
    tIndex.ids.push(t.id);
    tIndex.active = t.id;
    tStore(t);
    tWriteIndex();
    tRemoteSave(t);
  }

  function threadSelect(id) {
    if (!TL.validId(id) || tIndex.ids.indexOf(id) < 0) return;
    playAction();
    var doc = tLoad(id);
    if (!doc) return;
    stopNarration();
    tIndex.active = id;
    tWriteIndex();
    pendingRunRecord = false;
    state.choices = normalizeChoices(TL.legacyIds(PACK, doc));
    renderAll(false);
    afterSwap();
  }

  function threadDelete(id) {
    if (!TL.validId(id) || id === tIndex.active) return;
    tIndex.ids = tIndex.ids.filter(function (x) { return x !== id; });
    try { window.localStorage.removeItem(THREAD_PREFIX + id); } catch (err) { /* ignore */ }
    tWriteIndex();
    tRemoteDelete(id);
    renderThreads();
  }

  function threadContinue() {
    if (!tEnabled()) return;
    playAction();
    var doc = tActive();
    if (!doc) return;
    var t = TL.continueEra(PACK, doc, Date.now());
    if (!t) return;
    tStore(t);
    tRemoteSave(t);
    pendingRunRecord = false;
    state.choices = normalizeChoices(TL.legacyIds(PACK, t));
    renderAll(false);
    afterSwap();
  }

  function tToken() {
    return (typeof window.WHATIF_CSRF === 'string' && window.WHATIF_CSRF) ? Promise.resolve(window.WHATIF_CSRF) : fetchCsrfToken();
  }
  function tRemoteSave(t) {
    if (!window.WHATIF_SIGNED_IN || !window.WHATIF_API_THREADS || !window.fetch) return;
    try {
      tToken().then(function (token) {
        if (!token) return null;
        return window.fetch(window.WHATIF_API_THREADS, {
          method: 'POST', credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': token },
          body: JSON.stringify({ action: 'save', csrf: token, thread: t })
        }).then(function (r) { return null; });
      }).catch(function () {});
    } catch (err) { /* account sync is optional */ }
  }
  function tRemoteDelete(id) {
    if (!window.WHATIF_SIGNED_IN || !window.WHATIF_API_THREADS || !window.fetch) return;
    try {
      tToken().then(function (token) {
        if (!token) return null;
        return window.fetch(window.WHATIF_API_THREADS, {
          method: 'POST', credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': token },
          body: JSON.stringify({ action: 'delete', csrf: token, id: id })
        });
      }).catch(function () {});
    } catch (err) { /* optional */ }
  }
  function tRemotePull() {
    if (!window.WHATIF_SIGNED_IN || !window.WHATIF_API_THREADS || !window.fetch) return;
    try {
      window.fetch(window.WHATIF_API_THREADS + '?scenario=' + encodeURIComponent(PACK.slug), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (data) {
          if (!data || !Array.isArray(data.threads)) return;
          var changed = false;
          data.threads.forEach(function (row) {
            var doc = row && row.doc;
            if (!TL.validate(PACK, doc)) return;
            var local = tLoad(doc.id);
            if (local && (local.updatedAt || 0) >= (doc.updatedAt || 0)) return;
            if (!local && tIndex.ids.length >= MAX_THREADS) return;
            if (tStore(doc)) {
              if (tIndex.ids.indexOf(doc.id) < 0) tIndex.ids.push(doc.id);
              if (!tIndex.active) tIndex.active = doc.id;
              changed = true;
            }
          });
          if (changed) {
            tWriteIndex();
            if (!state.choices.length && !tPulled) {
              var cur = tActive();
              var ids = cur ? TL.legacyIds(PACK, cur) : [];
              if (ids.length) { tPulled = true; state.choices = normalizeChoices(ids); renderAll(false); }
            }
          }
          renderThreads();
        }).catch(function () {});
    } catch (err) { /* optional */ }
  }

  function threadInit() {
    if (!tEnabled()) return;
    tReadIndex();
    var cur = tActive();
    if (cur) {
      var ids = TL.legacyIds(PACK, cur);
      if (!state.choices.length && ids.length) {
        state.choices = normalizeChoices(ids);
      } else if (state.choices.length) {
        var have = state.choices.map(function (c) { return c.id; }).join(',');
        if (have !== ids.slice(0, state.choices.length).join(',')) {
          var t = tBuild(cur, state.choices);
          if (t) tStore(t);
        }
      }
    } else if (state.choices.length) {
      threadMirror();   /* old v1 save with no thread yet: migrate it */
    }
    if (window.WHATIF_SIGNED_IN) tRemotePull();
  }

  function tStatusText() {
    return 'Live';
  }

  function renderThreads() {
    if (!tEnabled() || !el.eraRuler) return;
    var cur = tActive();
    var curEra = cur ? cur.eraId : 'era-1';
    var html = '';
    (PACK.eras || []).forEach(function (era) {
      var on = era.id === curEra;
      html += '<li class="era era--' + esc(era.status) + (on ? ' is-current' : '') + '"' + (on ? ' aria-current="true"' : '') + '>'
        + '<span class="era__num" aria-hidden="true">' + esc(era.numeral) + '</span>'
        + '<span class="era__body"><span class="era__title">' + esc(era.title) + '</span>'
        + '<span class="era__span">' + esc(era.span) + '</span>'
        + '<span class="era__state">' + esc(tStatusText()) + '</span></span></li>';
    });
    var fin = PACK.finale;
    if (fin) {
      var finOn = curEra === fin.id;
      var finSpan = (fin.span ? fin.span + ' · ' : '') + 'three endings';
      html += '<li class="era era--live era--finale' + (finOn ? ' is-current' : '') + '"' + (finOn ? ' aria-current="true"' : '') + '>'
        + '<span class="era__num" aria-hidden="true">' + esc(fin.numeral) + '</span>'
        + '<span class="era__body"><span class="era__title">' + esc(fin.title) + '</span>'
        + '<span class="era__span">' + esc(finSpan) + '</span>'
        + '<span class="era__state">' + esc(tStatusText()) + '</span></span></li>';
    }
    el.eraRuler.innerHTML = html;

    var docs = tAll();
    if (el.threadsPanel) el.threadsPanel.hidden = !docs.length;
    if (el.threadsList) {
      el.threadsList.innerHTML = docs.map(function (t) {
        var era = TL.currentEra(PACK, t) || {};
        var eraBit = era.id === 'finale' ? 'Finale · ' : (era.numeral ? 'Era ' + era.numeral + ' · ' : '');
        var meta = eraBit + (t.status === 'ended' ? 'Ending reached' : 'In progress');
        var on = t.id === tIndex.active;
        return '<li class="thread-item' + (on ? ' is-active' : '') + '">'
          + '<button type="button" class="thread" data-thread="' + esc(t.id) + '"' + (on ? ' aria-current="true"' : '') + '>'
          + '<span class="thread__name">' + esc(t.name) + '</span>'
          + '<span class="thread__meta">' + esc(meta) + ' · ' + esc(fmtDate(t.updatedAt)) + '</span></button>'
          + (on ? '' : '<button type="button" class="thread__del" data-thread-del="' + esc(t.id) + '" aria-label="' + esc('Delete ' + t.name) + '">Delete</button>')
          + '</li>';
      }).join('');
    }
    var next = cur && cur.status === 'ended' ? TL.nextStep(PACK, cur) : null;
    if (el.threadContinue) {
      el.threadContinue.hidden = !next;
      if (next) el.threadContinue.textContent = next.finale ? 'Continue into the finale: ' + next.title : 'Continue into Era ' + next.numeral + ': ' + next.title;
    }
    if (el.threadsNote) {
      var msg = '';
      var finRoute = (cur && cur.status === 'ended' && cur.eraId === (PACK.finale && PACK.finale.id) && TL.finaleEnding) ? TL.finaleEnding(PACK, cur) : null;
      if (tNotice) msg = tNotice;
      else if (finRoute) msg = 'This thread is complete and saved. Its finale: ' + finRoute.label + ', ' + finRoute.title + '.';
      else if (cur && cur.status === 'ended' && next && next.finale) msg = 'This thread is saved. Continue into the finale: ' + next.title + '.';
      else if (cur && cur.status === 'ended' && !next) msg = 'This thread is complete and saved.';
      else if (docs.length) msg = window.WHATIF_SIGNED_IN ? 'Saved in this browser and to your account.' : 'Saved in this browser only.';
      el.threadsNote.textContent = msg;
    }
  }

  /* ---------------------------------------------------------------------
     Phase 8: play time tracking (signed-in players only)
     - The counter is the pure module assets/js/playtime.js. This block sends
       a light heartbeat every 30 seconds with the current progress.
     - Guests are never tracked: no request is made unless WHATIF_SIGNED_IN.
     - The server caps each heartbeat (see api/play.php).
     --------------------------------------------------------------------- */
  var pt = null;
  var ptRunKey = '';
  var ptSending = false;

  function playEnabled() {
    return !!(window.WHATIF_SIGNED_IN && window.WHATIF_API_PLAY && window.WhatifPlayTime && window.fetch);
  }
  function playNewRun() {
    var rnd = Math.random().toString(16).slice(2, 10);
    ptRunKey = 'r-' + Date.now().toString(36) + '-' + rnd;
    try { window.sessionStorage.setItem('whatif.playrun', ptRunKey); } catch (err) { /* storage blocked */ }
  }
  function playProgress() {
    var out = { eraId: 'era-1', scenesSeen: 0, leadsAnswered: 0, endingsReached: 0, runTime: pt ? pt.countedSeconds : 0, erasFinished: [], endingIds: [] };
    var t = tActive();
    if (!t || !PACK) return out;
    out.eraId = t.eraId || 'era-1';
    out.scenesSeen = Object.keys(t.decisions || {}).length + Object.keys(t.ack || {}).length;
    out.leadsAnswered = TL.resolvedLeads ? TL.resolvedLeads(t).length : 0;
    var seen = {};
    (t.milestones || []).forEach(function (m) { if (m && m.endingId) seen[m.endingId] = true; });
    if (t.endingId) seen[t.endingId] = true;
    out.endingIds = Object.keys(seen);
    out.endingsReached = out.endingIds.length;
    var finId = PACK.finale ? PACK.finale.id : 'finale';
    (PACK.eras || []).forEach(function (era) {
      var list = TL.scenesOfEra(PACK, era.id);
      var last = list.length ? list[list.length - 1] : null;
      if (last && ((t.decisions && t.decisions[last.id]) || (t.ack && t.ack[last.id]))) out.erasFinished.push(era.id);
    });
    if (t.eraId === finId && t.status === 'ended' && t.endingId) out.erasFinished.push(finId);
    return out;
  }
  function playSend(delta, keepalive) {
    if (!playEnabled() || !ptRunKey || ptSending) return;
    ptSending = true;
    var progress = playProgress();
    var payload = {
      runKey: ptRunKey,
      deltaSeconds: delta,
      eraId: progress.eraId,
      scenesSeen: progress.scenesSeen,
      leadsAnswered: progress.leadsAnswered,
      endingsReached: progress.endingsReached,
      runTime: progress.runTime,
      erasFinished: progress.erasFinished,
      endingIds: progress.endingIds
    };
    function post(token, retried) {
      return window.fetch(window.WHATIF_API_PLAY, {
        method: 'POST', credentials: 'same-origin', keepalive: !!keepalive,
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': token, 'Accept': 'application/json' },
        body: JSON.stringify(payload)
      }).then(function (r) {
        if (r.status === 403 && !retried) {
          return fetchCsrfToken().then(function (tok) { return tok ? post(tok, true) : null; });
        }
        return r.json().catch(function () { return null; });
      });
    }
    tToken().then(function (token) { return token ? post(token, false) : null; })
      .catch(function () {})
      .then(function () { ptSending = false; });
  }
  function playInit() {
    if (!playEnabled() || pt) return;
    pt = window.WhatifPlayTime.create({ onHeartbeat: function (delta) { playSend(delta, false); } });
    var key = '';
    try { key = window.sessionStorage.getItem('whatif.playrun') || ''; } catch (err) { key = ''; }
    if (key && /^[A-Za-z0-9][A-Za-z0-9_-]{7,47}$/.test(key)) { ptRunKey = key; } else { playNewRun(); }
    pt.start(Date.now());
    document.addEventListener('visibilitychange', function () {
      if (!pt) return;
      pt.setHidden(document.visibilityState === 'hidden', Date.now());
    });
    window.addEventListener('pagehide', function () { if (pt) pt.flush(Date.now()); });
    try { window.setInterval(function () { if (pt) pt.tick(Date.now()); }, 1000); } catch (err) { /* ignore */ }
  }
  function playAction() {
    if (pt) pt.action(Date.now());
  }
  function playNewThreadRun() {
    if (!playEnabled() || !pt) return;
    playNewRun();
    pt.start(Date.now());
  }

  /* ---------------------------------------------------------------------
     Bindings
     --------------------------------------------------------------------- */
  function bindEvents() {
    if (el.threadsList) {
      el.threadsList.addEventListener('click', function (e) {
        var target = e.target;
        if (!target || !target.closest) return;
        var del = target.closest('[data-thread-del]');
        if (del) { threadDelete(del.getAttribute('data-thread-del')); return; }
        var btn = target.closest('[data-thread]');
        if (btn) { sound('tick'); threadSelect(btn.getAttribute('data-thread')); }
      });
    }
    if (el.threadNew) el.threadNew.addEventListener('click', function () { if (!busy) replay(); });
    if (el.threadContinue) el.threadContinue.addEventListener('click', function () { if (!busy) threadContinue(); });
    el.choices.addEventListener('click', function (e) {
      var target = e.target;
      if (!target || !target.closest) return;

      var eraBtn = target.closest('[data-era-pos]');
      if (eraBtn && el.choices.contains(eraBtn)) {
        eraChoose(parseInt(eraBtn.getAttribute('data-era-pos'), 10), eraBtn);
        return;
      }
      if (target.closest('[data-era-skip]') && el.choices.contains(target.closest('[data-era-skip]'))) { eraSkip(); return; }
      if (target.closest('[data-era-ack]') && el.choices.contains(target.closest('[data-era-ack]'))) { eraAck(); return; }
      if (target.closest('[data-era-next]') && el.choices.contains(target.closest('[data-era-next]'))) { threadContinue(); return; }

      var choice = target.closest('.choice');
      if (choice && el.choices.contains(choice)) {
        choose(parseInt(choice.getAttribute('data-pos'), 10), choice);
        return;
      }

      var action = target.closest('[data-action]');
      if (action && action.getAttribute('data-action') === 'replay') replay();
    });

    el.railSteps.addEventListener('click', function (e) {
      var target = e.target;
      if (!target || !target.closest) return;
      var btn = target.closest('.rail-step');
      if (!btn || btn.disabled) return;
      revisit(parseInt(btn.getAttribute('data-step'), 10));
    });

    if (el.realmStrip) {
      el.realmStrip.addEventListener('click', function (e) {
        var target = e.target;
        if (!target || !target.closest) return;
        var btn = target.closest('.period');
        if (!btn) return;
        var was = btn.classList.contains('is-selected');
        $$('.period', el.realmStrip).forEach(function (b) { b.classList.remove('is-selected'); });
        if (was) { markScale(); return; }
        btn.classList.add('is-selected');
        markScale();
        sound('tick');
        if (el.realmInfo) {
          var years = $('.period__years', btn);
          el.realmInfo.textContent = btn.getAttribute('data-name') + ' (' + (years ? years.textContent : '') + ') — ' + btn.getAttribute('data-note');
        }
      });
    }

    if (el.treeBody) {
      el.treeBody.addEventListener('click', function (e) {
        var target = e.target;
        if (!target || !target.closest) return;
        var btn = target.closest('[data-revisit]');
        if (btn && el.treeBody.contains(btn)) {
          revisit(parseInt(btn.getAttribute('data-revisit'), 10));
        }
      });
    }

    function treeNodeFrom(target) {
      if (!target || !target.closest) return null;
      var node = target.closest('.tnode--chosen');
      return node && el.treeSvg.contains(node) ? node : null;
    }

    el.treeSvg.addEventListener('click', function (e) {
      var node = treeNodeFrom(e.target);
      if (node) revisit(parseInt(node.getAttribute('data-step'), 10));
    });

    el.treeSvg.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter' && e.key !== ' ') return;
      var node = treeNodeFrom(e.target);
      if (!node) return;
      e.preventDefault();
      revisit(parseInt(node.getAttribute('data-step'), 10));
    });

    if (el.treeToggle) {
      el.treeToggle.addEventListener('click', function () {
        var collapsed = el.treePanel.classList.toggle('is-collapsed');
        el.treeToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        var label = $('.tree-toggle__label', el.treeToggle);
        if (label) label.textContent = collapsed ? 'Show' : 'Hide';
      });
    }
  }

  /* ---------------------------------------------------------------------
     Start
     --------------------------------------------------------------------- */
  function init() {
    var saved = loadState();
    if (saved) state = saved;

    threadInit();
    initNarration();
    initMapModule();
    ensureLogBox();
    bindEvents();
    renderAll(false);
    playInit();

    if (!saved) restoreFromRemote();
    /* No token in the page (for example an older cached page): get one now. */
    if (window.WHATIF_API && !(typeof window.WHATIF_CSRF === 'string' && window.WHATIF_CSRF)) fetchCsrfToken();
  }

  /* Small read-only hook for QA and future chapters (not required by the UI). */
  window.WhatifGame = {
    version: 3,
    /** Pure evaluation of a list of choice ids; does not touch state or storage. */
    preview: function (ids) {
      var choices = normalizeChoices(ids || []);
      var k = knowledgeOf(choices);
      var e = endingFor(k, choices.map(function (c) { return c.id; }));
      return {
        steps: choices.length,
        knowledge: k,
        endingId: e.id || '',
        endingTitle: e.title || '',
        choiceIds: choices.map(function (c) { return c.id; })
      };
    },
    state: function () {
      var cur = currentNode();
      return {
        choices: state.choices.slice(),
        knowledge: knowledge(),
        endingId: cur.kind === 'ending' ? (cur.data.id || '') : null
      };
    },
    history: readHistory,
    /* Phase 7: the living timeline (pure engine in assets/js/timeline.js). */
    thread: function () { return tActive(); },
    threads: function () { return tAll(); },
    resume: function (id) { threadSelect(id); return tActive(); },
    newThread: function () { replay(); return true; },
    continueEra: function () { threadContinue(); return tActive(); }
  };

  init();
})();
