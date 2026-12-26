/* ==========================================================================
   WHAT IF? — scenario engine (no libraries)
   - story rendering from window.WHATIF_SCENARIO (short beats + visuals)
   - voice narration through window.WhatifNarrator (sentence highlight)
   - sound mood + effects through window.WhatifSound
   - decision state (localStorage + optional MySQL sync)
   - cinematic transition overlay
   - Natural Earth map: reach zones, real lanes, realm labels, zoom and pan
   - branching decision tree with drawn connections and revisit
   ========================================================================== */
(function () {
  'use strict';

  var S = window.WHATIF_SCENARIO;
  if (!S) return;

  var ROMAN = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII'];
  var STORE_KEY = 'whatif.timeline.' + S.slug + '.v1';
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  var narrator = window.WhatifNarrator || null;
  var snd = window.WhatifSound || null;

  function sound(name) {
    if (snd && typeof snd[name] === 'function') {
      try { snd[name](); } catch (err) { /* sound must never break the story */ }
    }
  }

  function $(sel, root) { return (root || document).querySelector(sel); }
  function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
  function clamp(v, a, b) { return Math.max(a, Math.min(b, v)); }
  function esc(s) {
    return String(s).replace(/[&<>"]/g, function (ch) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[ch];
    });
  }
  function ic(name, cls) {
    return '<svg class="' + (cls || 'ic') + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><use href="#ic-' + esc(name) + '"/></svg>';
  }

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
    realmInfo: $('#realmInfo'),
    treeSvg: $('#treeSvg'),
    treePanel: $('#treePanel'),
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
    narrNote: $('#narrNote')
  };

  var mapHintDefault = el.mapHint ? el.mapHint.textContent : '';

  /* ---------------------------------------------------------------------
     State
     --------------------------------------------------------------------- */
  var state = { choices: [] };
  var busy = false;
  var timers = [];
  var enterTimer = 0;
  var storeOk = true;

  function makeRecord(nodeIndex, pos) {
    var c = S.nodes[nodeIndex].choices[pos];
    return {
      node: nodeIndex,
      pos: pos,
      id: c.id,
      label: c.label,
      tag: c.tag,
      knowledge: c.knowledge,
      routes: c.routes || [],
      ripple: !!c.ripple,
      outcome: c.outcome
    };
  }

  /* Rebuild records from saved ids so the stored data can never go stale. */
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

  /* Optional MySQL sync through api/timeline.php (fails silently). */
  function syncRemote() {
    if (!window.WHATIF_API || !window.fetch) return;
    try {
      window.fetch(window.WHATIF_API, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ ids: state.choices.map(function (c) { return c.id; }) })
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
     Derived values
     --------------------------------------------------------------------- */
  function stepCount() { return state.choices.length; }

  function knowledge() {
    var k = 0;
    state.choices.forEach(function (c) { k += c.knowledge || 0; });
    return k;
  }

  function endingFor(k) {
    for (var i = 0; i < S.endings.length; i++) {
      if (k >= S.endings[i].min) return S.endings[i];
    }
    return S.endings[S.endings.length - 1];
  }

  function currentNode() {
    var i = stepCount();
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
    if (snd && typeof snd.setDuck === 'function') {
      snd.setDuck(narrator && narrator.status() === 'speaking');
    }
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
    var label = st === 'speaking' ? 'Pause' : st === 'paused' ? 'Resume' : st === 'ended' ? 'Listen again' : 'Listen';
    if (el.narrPlayLabel) el.narrPlayLabel.textContent = label;
    if (el.narrPlay) el.narrPlay.setAttribute('aria-label', label + ' narration');
    el.narr.classList.toggle('is-speaking', st === 'speaking');
    el.narr.classList.toggle('is-paused', st === 'paused');
  }

  function fillVoices(list) {
    if (!el.narrVoice || !narrator) return;
    if (!list || !list.length) {
      el.narrVoice.innerHTML = '<option value="">No voices found</option>';
      return;
    }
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
    el.meterVal.textContent = (k > 0 ? '+' : '') + k;
  }

  function renderPlate(p) {
    if (!p || !p.src) return '';
    return '<figure class="plate">'
      + '<div class="plate__frame"><img src="' + esc(p.src) + '" alt="' + esc(p.alt || '') + '" loading="eager" decoding="async"></div>'
      + '<figcaption class="plate__cap">'
      + '<span class="plate__kind">' + esc(p.kind || '') + '</span>'
      + '<span class="plate__title">' + (p.title || '') + '</span>'
      + (p.cap ? '<span class="plate__note">' + esc(p.cap) + '</span>' : '')
      + (p.credit ? '<span class="plate__credit">' + esc(p.credit) + '</span>' : '')
      + '</figcaption></figure>';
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

  function renderEnding(d) {
    var thread = state.choices.map(function (c) { return '<b>' + esc(c.tag) + '</b>'; }).join('<i>→</i>');
    var html = '<div class="ending">'
      + '<span class="ending__stamp">' + ic('star', 'icon') + 'Ending unlocked</span>'
      + '<p class="ending__thread"><span>Your thread</span>' + (thread || '<b>No choices</b>') + '</p>';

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

    html += '<div class="ending__actions">'
      + '<button type="button" class="btn btn--gold btn--sm" data-action="replay"><span>Replay this thread</span></button>'
      + '<a class="btn btn--ghost btn--sm" href="index.php#scenarios"><span>All scenarios</span></a>'
      + '</div></div>';
    return html;
  }

  function renderStory(entering) {
    var cur = currentNode();
    var d = cur.data;

    el.year.textContent = d.year;
    el.place.textContent = d.place;
    el.chapter.textContent = cur.chapter;
    el.title.textContent = d.title;
    if (el.realm) el.realm.textContent = d.realm || '';

    el.body.innerHTML = renderBeats(d);
    if (el.facts) el.facts.innerHTML = renderFacts(d);
    el.note.innerHTML = renderNote(d);

    if (cur.kind === 'node') {
      var html = '<p class="choices__label">What do you do?</p>';
      d.choices.forEach(function (c, idx) {
        html += '<button type="button" class="choice" data-pos="' + idx + '">'
          + '<span class="choice__key" aria-hidden="true">' + (idx === 0 ? 'A' : 'B') + '</span>'
          + '<span class="choice__glyph" aria-hidden="true">' + ic(c.icon || 'arrow') + '</span>'
          + '<span class="choice__body">'
          + '<span class="choice__label">' + esc(c.label) + '</span>'
          + '<span class="choice__hint">' + esc(c.hint) + '</span>'
          + '</span>'
          + '<span class="choice__tag">' + esc(c.tag) + '</span>'
          + '<span class="choice__arrow" aria-hidden="true">' + ic('arrow') + '</span>'
          + '</button>';
      });
      el.choices.innerHTML = html;
    } else {
      el.choices.innerHTML = renderEnding(d);
    }

    /* Meter */
    var max = S.maxKnowledge;
    var seg = '';
    for (var i = 0; i < max; i++) seg += '<i></i>';
    el.meterBar.innerHTML = seg;
    fillMeter(knowledge());

    /* Sound + narration for this scene */
    if (snd && typeof snd.setMood === 'function') snd.setMood(d.mood || 'ending');
    setNarrationTrack(d);

    /* Staggered entrance */
    window.clearTimeout(enterTimer);
    el.story.classList.remove('is-enter');
    if (entering) {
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

    if (cur.kind === 'ending') {
      requestAnimationFrame(function () {
        requestAnimationFrame(function () {
          $$('.bar__fill', el.choices).forEach(function (f) {
            f.style.width = (f.getAttribute('data-w') || '0') + '%';
          });
        });
      });
    }
  }

  /* ---------------------------------------------------------------------
     Timeline rail
     --------------------------------------------------------------------- */
  function renderRail() {
    var step = Math.min(stepCount(), S.nodes.length);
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
     Map state
     --------------------------------------------------------------------- */
  function renderMap() {
    if (!el.mapSvg) return;
    var k = knowledge();
    var cur = currentNode();
    var reached = {};
    var ripple = false;

    state.choices.forEach(function (c) {
      (c.routes || []).forEach(function (r) { reached[r] = true; });
      if (c.ripple) ripple = true;
    });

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
      g.classList.toggle('is-on', g.getAttribute('data-realm') === cur.data.year);
    });

    if (el.mapRipple) el.mapRipple.classList.toggle('is-on', ripple);
    if (el.mapYear) el.mapYear.textContent = cur.data.year;

    /* Reset region pick when the scene changes */
    $$('.region.is-picked', el.mapSvg).forEach(function (r) { r.classList.remove('is-picked'); });
    if (el.mapHint) el.mapHint.textContent = mapHintDefault;
  }

  function selectRegion(region) {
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

  /* ---------------------------------------------------------------------
     Who held Alexandria strip
     --------------------------------------------------------------------- */
  function renderRealmStrip() {
    if (!el.realmStrip) return;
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
  }

  /* ---------------------------------------------------------------------
     Branching tree
     --------------------------------------------------------------------- */
  var T = { stepW: 172, startX: 86, rootX: 34, midY: 160, upY: 88, downY: 232, h: 320 };

  function renderTree(entering) {
    var n = S.nodes.length;
    var choices = state.choices;
    var width = T.startX + n * T.stepW + 122;
    var svg = el.treeSvg;

    /* Empty state: a short note instead of an empty chart */
    if (!choices.length) {
      svg.setAttribute('viewBox', '0 0 640 96');
      svg.setAttribute('width', 640);
      svg.setAttribute('height', 96);
      svg.setAttribute('aria-label', 'Your branching tree is empty. Make a decision to draw the first line.');
      svg.innerHTML = '<text class="tnode__year" x="24" y="52" style="font-size:13px;letter-spacing:.14em">YOUR THREAD STARTS AT 48 BC.</text>'
        + '<text class="tnode__tag" x="24" y="74" style="font-size:12px;letter-spacing:.02em;fill:#7a6d5b">Make a decision and the first line will be drawn here.</text>';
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

      /* Ghost branch: the path not taken */
      out.push('<path class="tlink tlink--ghost' + linkCls + '"' + newAttr + ' pathLength="1" d="' + curve(parent, g) + '"/>');
      out.push('<g class="tnode tnode--ghost' + newCls + '" data-step="' + i + '" aria-hidden="true">'
        + '<circle class="tnode__ring" cx="' + g.x + '" cy="' + g.y + '" r="12"/>'
        + '<text class="tnode__tag" x="' + g.x + '" y="' + (g.y + 32) + '" text-anchor="middle">' + esc(String(ghost.tag).toUpperCase()) + '</text>'
        + '</g>');

      /* Chosen branch */
      out.push('<path class="tlink tlink--chosen' + linkCls + '"' + newAttr + ' pathLength="1" d="' + curve(parent, p) + '"/>');
      out.push('<g class="tnode tnode--chosen' + newCls + '" data-step="' + i + '" role="button" tabindex="0"'
        + ' aria-label="Decision ' + (i + 1) + ': ' + esc(c.label) + '. Take it again.">'
        + '<circle class="tnode__halo" cx="' + p.x + '" cy="' + p.y + '" r="23"/>'
        + '<circle class="tnode__dot" cx="' + p.x + '" cy="' + p.y + '" r="15"/>'
        + '<text class="tnode__num" x="' + p.x + '" y="' + (p.y + 5) + '" text-anchor="middle">' + (ROMAN[i] || String(i + 1)) + '</text>'
        + '<text class="tnode__year" x="' + p.x + '" y="' + (p.y - 24) + '" text-anchor="middle">' + esc(node.yearShort) + '</text>'
        + '<text class="tnode__tag" x="' + p.x + '" y="' + (p.y + 33) + '" text-anchor="middle">' + esc(String(c.tag).toUpperCase()) + '</text>'
        + '</g>');
    }

    /* Ending node once the last decision is made */
    if (choices.length >= n) {
      var end = endingFor(knowledge());
      var from = pt(choices.length - 1);
      var e = { x: T.startX + choices.length * T.stepW, y: T.midY };
      var eNew = entering && lastNew === choices.length - 1;
      out.push('<path class="tlink tlink--chosen' + (eNew ? '' : ' is-drawn') + '"' + (eNew ? ' data-new="1"' : '') + ' pathLength="1" d="' + curve(from, e) + '"/>');
      out.push('<g class="tnode tnode--ending' + (eNew ? ' is-new' : '') + '" aria-hidden="true">'
        + '<circle class="tnode__halo tnode__halo--ending" cx="' + e.x + '" cy="' + e.y + '" r="25"/>'
        + '<circle class="tnode__dot" cx="' + e.x + '" cy="' + e.y + '" r="18"/>'
        + '<path class="tnode__glyph" transform="translate(' + e.x + ' ' + e.y + ') scale(1.15)" d="M0,-7 L2,-2 L7,-2 L3,1.5 L4.5,7 L0,3.5 L-4.5,7 L-3,1.5 L-7,-2 L-2,-2 Z"/>'
        + '<text class="tnode__tag tnode__tag--ending" x="' + e.x + '" y="' + (e.y + 40) + '" text-anchor="middle">' + esc(end.title) + '</text>'
        + '</g>');
    }

    svg.setAttribute('viewBox', '0 0 ' + width + ' ' + T.h);
    svg.setAttribute('width', width);
    svg.setAttribute('height', T.h);
    svg.setAttribute('aria-label', 'Branching tree of your decisions: ' + (state.choices.map(function (c) { return c.tag; }).join(' to ') || 'no decisions yet'));
    svg.innerHTML = out.join('');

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
     Full render
     --------------------------------------------------------------------- */
  function renderAll(entering) {
    renderStory(entering);
    renderRail();
    renderMap();
    renderRealmStrip();
    renderTree(entering);
    saveState();
    syncRemote();
  }

  /* ---------------------------------------------------------------------
     Cinematic transition
     --------------------------------------------------------------------- */
  function clearTimers() {
    timers.forEach(function (t) { window.clearTimeout(t); });
    timers = [];
  }

  function runTransition(opts) {
    clearTimers();
    busy = true;
    sound('shift');

    var swap = opts.swap || function () {};
    var done = opts.done || function () {};
    var ox = typeof opts.ox === 'number' ? opts.ox : window.innerWidth / 2;
    var oy = typeof opts.oy === 'number' ? opts.oy : window.innerHeight * 0.5;

    el.cineEyebrow.textContent = opts.eyebrow || 'The thread shifts';
    el.cineYear.textContent = opts.year || '';
    el.cineCaption.textContent = opts.caption || '';

    if (reduceMotion.matches) {
      swap();
      window.setTimeout(function () { busy = false; done(); }, 0);
      return;
    }

    el.cine.style.setProperty('--ox', ox + 'px');
    el.cine.style.setProperty('--oy', oy + 'px');
    el.cine.classList.remove('is-open', 'is-closing');
    el.cine.setAttribute('aria-hidden', 'false');
    document.body.classList.add('is-shifting');
    void el.cine.offsetWidth;
    el.cine.classList.add('is-active');

    requestAnimationFrame(function () {
      requestAnimationFrame(function () { el.cine.classList.add('is-open'); });
    });

    /* 1. veil grows from the chosen button and covers the page
       2. page content swaps behind the veil
       3. veil closes to the centre and shows the new scene        */
    timers.push(window.setTimeout(function () { swap(); }, 780));
    timers.push(window.setTimeout(function () { el.cine.classList.add('is-closing'); }, 1320));
    timers.push(window.setTimeout(function () {
      el.cine.classList.remove('is-active', 'is-open', 'is-closing');
      el.cine.setAttribute('aria-hidden', 'true');
      document.body.classList.remove('is-shifting');
      busy = false;
      done();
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
    var cur = currentNode();
    if (cur.kind !== 'node') return;

    var picked = cur.data.choices[pos];
    if (!picked) return;

    var rect = btn.getBoundingClientRect();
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
    var nextK = knowledge() + picked.knowledge;
    var bigYear;
    if (nextIdx < S.nodes.length) {
      bigYear = S.nodes[nextIdx].yearShort;
    } else {
      bigYear = 'The present';
      void endingFor(nextK);
    }

    runTransition({
      eyebrow: 'The thread shifts',
      year: bigYear,
      caption: picked.outcome,
      ox: ox,
      oy: oy,
      swap: function () {
        state.choices.push(makeRecord(cur.index, pos));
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
    if (index < 0 || index >= state.choices.length || !S.nodes[index]) return;

    stopNarration();
    sound('back');

    runTransition({
      eyebrow: 'The thread rewinds',
      year: S.nodes[index].yearShort,
      caption: 'Choose again — the line will bend from here',
      ox: window.innerWidth / 2,
      oy: window.innerHeight * 0.55,
      swap: function () {
        state.choices = state.choices.slice(0, index);
        renderAll(true);
      },
      done: afterSwap
    });
  }

  function replay() {
    if (busy) return;

    stopNarration();
    sound('back');

    runTransition({
      eyebrow: 'A new thread',
      year: '48 BC',
      caption: 'The pen is back in your hand',
      swap: function () {
        state.choices = [];
        renderAll(true);
      },
      done: afterSwap
    });
  }

  /* ---------------------------------------------------------------------
     Map zoom and pan
     --------------------------------------------------------------------- */
  var MAP_W = 900;
  var MAP_H = 753;
  var MIN_K = 1;
  var MAX_K = 4;
  var view = { k: 1, x: 0, y: 0 };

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

  function initMap() {
    if (!el.mapSvg || !el.mapViewport) return;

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
      if (reg) selectRegion(reg);
    });

    el.mapSvg.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter' && e.key !== ' ') return;
      var target = e.target;
      if (!target || !target.classList || !target.classList.contains('region')) return;
      e.preventDefault();
      selectRegion(target);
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
     Bindings
     --------------------------------------------------------------------- */
  function bindEvents() {
    el.choices.addEventListener('click', function (e) {
      var target = e.target;
      if (!target || !target.closest) return;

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
        if (was) return;
        btn.classList.add('is-selected');
        sound('tick');
        if (el.realmInfo) {
          var years = $('.period__years', btn);
          el.realmInfo.textContent = btn.getAttribute('data-name') + ' (' + (years ? years.textContent : '') + ') — ' + btn.getAttribute('data-note');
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

    initNarration();
    initMap();
    bindEvents();
    renderAll(false);

    if (!saved) restoreFromRemote();
  }

  init();
})();
