/* ==========================================================================
   WHAT IF? — scenario engine (no libraries)
   - story rendering from window.WHATIF_SCENARIO
   - decision state (localStorage + optional MySQL sync)
   - cinematic transition overlay
   - SVG map: region highlights, routes, zoom and pan
   - branching decision tree with drawn connections and revisit
   ========================================================================== */
(function () {
  'use strict';

  var S = window.WHATIF_SCENARIO;
  if (!S) return;

  var ROMAN = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII'];
  /* Knowledge needed before each region lights up (derived from choices). */
  var REGION_RULES = {
    aegyptvs: 0, graecia: 2, crete: 2, italia: 3, asia: 4, cyprus: 4,
    levant: 5, cyrenaica: 6, africa: 7, arabia: 7
  };
  var STORE_KEY = 'whatif.timeline.' + S.slug + '.v1';
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

  function $(sel, root) { return (root || document).querySelector(sel); }
  function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
  function clamp(v, a, b) { return Math.max(a, Math.min(b, v)); }
  function esc(s) {
    return String(s).replace(/[&<>"]/g, function (ch) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[ch];
    });
  }

  var el = {
    story: $('.story'),
    head: $('#storyHead'),
    year: $('#storyYear'),
    place: $('#storyPlace'),
    chapter: $('#storyChapter'),
    title: $('#storyTitle'),
    body: $('#storyBody'),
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
    zoomIn: $('#zoomIn'),
    zoomOut: $('#zoomOut'),
    zoomReset: $('#zoomReset'),
    treeSvg: $('#treeSvg'),
    treePanel: $('#treePanel'),
    treeToggle: $('#treeToggle'),
    cine: $('#cine'),
    cineYear: $('#cineYear'),
    cineCaption: $('#cineCaption'),
    cineEyebrow: $('#cineEyebrow')
  };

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
      window.localStorage.setItem(STORE_KEY, JSON.stringify({ v: 1, ids: ids }));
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
     Story rendering
     --------------------------------------------------------------------- */
  function fillMeter(k) {
    var segs = $$('i', el.meterBar);
    var on = clamp(Math.round(k), 0, segs.length);
    segs.forEach(function (s, i) { s.classList.toggle('is-on', i < on); });
    el.meterVal.textContent = (k > 0 ? '+' : '') + k;
  }

  function renderStory(entering) {
    var cur = currentNode();
    var d = cur.data;

    el.year.textContent = d.year;
    el.place.textContent = d.place;
    el.chapter.textContent = cur.chapter;
    el.title.textContent = d.title;

    var paras = String(d.text).split(/\n+/).filter(function (p) { return p.trim().length; });
    el.body.innerHTML = paras.map(function (p) { return '<p>' + esc(p.trim()) + '</p>'; }).join('');

    el.note.innerHTML = d.note
      ? '<details class="note"><summary>What really happened</summary><p>' + esc(d.note) + '</p></details>'
      : '';

    if (cur.kind === 'node') {
      var html = '<p class="choices__label">What do you do?</p>';
      d.choices.forEach(function (c, idx) {
        html += '<button type="button" class="choice" data-pos="' + idx + '">'
          + '<span class="choice__key" aria-hidden="true">' + (idx === 0 ? 'A' : 'B') + '</span>'
          + '<span class="choice__body">'
          + '<span class="choice__label">' + esc(c.label) + '</span>'
          + '<span class="choice__hint">' + esc(c.hint) + '</span>'
          + '</span>'
          + '<svg class="choice__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h15M13 6l6 6-6 6"/></svg>'
          + '</button>';
      });
      el.choices.innerHTML = html;
    } else {
      var thread = state.choices.map(function (c) { return '<b>' + esc(c.tag) + '</b>'; }).join('<i>→</i>');
      el.choices.innerHTML = '<div class="ending">'
        + '<span class="ending__stamp"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l2.4 6.1L21 9.6l-4.8 4.2L17.6 21 12 17.7 6.4 21l1.4-7.2L3 9.6l6.6-.5z"/></svg>Ending unlocked</span>'
        + '<p class="ending__thread"><span>Your thread</span>' + (thread || '<b>No choices</b>') + '</p>'
        + '<div class="ending__actions">'
        + '<button type="button" class="btn btn--gold btn--sm" data-action="replay"><span>Replay this thread</span></button>'
        + '<a class="btn btn--ghost btn--sm" href="index.html#scenarios"><span>All scenarios</span></a>'
        + '</div>'
        + '</div>';
    }

    /* Meter */
    var max = S.maxKnowledge;
    var seg = '';
    for (var i = 0; i < max; i++) seg += '<i></i>';
    el.meterBar.innerHTML = seg;
    fillMeter(knowledge());

    /* Staggered entrance */
    window.clearTimeout(enterTimer);
    el.story.classList.remove('is-enter');
    if (entering) {
      var risers = [el.head, el.meter].concat($$('p', el.body)).concat([el.note]);
      if (el.choices.firstElementChild) risers.push(el.choices.firstElementChild);
      if (cur.kind === 'node') risers = risers.concat($$('.choice', el.choices));
      risers.forEach(function (node, idx) {
        node.setAttribute('data-rise', '');
        node.style.setProperty('--i', idx);
      });
      void el.story.offsetWidth;
      el.story.classList.add('is-enter');
      enterTimer = window.setTimeout(function () {
        el.story.classList.remove('is-enter');
      }, 1600);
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
    var k = knowledge();
    var cur = currentNode();
    var reached = {};
    var ripple = false;

    state.choices.forEach(function (c) {
      (c.routes || []).forEach(function (r) { reached[r] = true; });
      if (c.ripple) ripple = true;
    });

    $$('.region', el.mapSvg).forEach(function (region) {
      var key = region.getAttribute('data-region');
      var rule = REGION_RULES[key];
      var lvl = 0;
      if (rule !== undefined) {
        if (k >= rule) lvl = 1;
        if (k >= rule + 2) lvl = 2;
      }
      region.classList.toggle('is-lit', lvl >= 1);
      region.classList.toggle('is-strong', lvl >= 2);
    });

    $$('.route', el.mapSvg).forEach(function (path) {
      path.classList.toggle('is-on', !!reached[path.getAttribute('data-to')]);
    });

    $$('.city', el.mapSvg).forEach(function (city) {
      var id = city.getAttribute('data-city');
      if (id === 'alexandria') { city.classList.add('is-on'); return; }
      city.classList.toggle('is-on', !!reached[id]);
    });

    el.mapRipple.classList.toggle('is-on', ripple);
    el.mapYear.textContent = cur.data.year;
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
    var lastNew = entering ? choices.length - 1 : -1;
    var out = [];

    out.push('<defs><linearGradient id="tGold" x1="0" y1="0" x2="1" y2="0">'
      + '<stop offset="0" stop-color="#8a6627"/><stop offset=".5" stop-color="#f0c878"/><stop offset="1" stop-color="#d9a94e"/>'
      + '</linearGradient></defs>');

    /* Root */
    out.push('<g class="tnode tnode--root" aria-hidden="true">'
      + '<circle cx="' + T.rootX + '" cy="' + T.midY + '" r="6" fill="#0d0b09" stroke="#d9a94e" stroke-width="1.4"/>'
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
      done: focusStory
    });
  }

  function revisit(index) {
    if (busy) return;
    if (index < 0 || index >= state.choices.length || !S.nodes[index]) return;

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
      done: focusStory
    });
  }

  function replay() {
    if (busy) return;

    runTransition({
      eyebrow: 'A new thread',
      year: '48 BC',
      caption: 'The pen is back in your hand',
      swap: function () {
        state.choices = [];
        renderAll(true);
      },
      done: focusStory
    });
  }

  /* ---------------------------------------------------------------------
     Map zoom and pan
     --------------------------------------------------------------------- */
  var MAP_W = 900;
  var MAP_H = 560;
  var MIN_K = 1;
  var MAX_K = 4;
  var view = { k: 1, x: 0, y: 0 };

  function applyMap() {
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

    var pointers = new Map();
    var drag = null;
    var pinch = null;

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
      try { el.mapSvg.setPointerCapture(e.pointerId); } catch (err) { /* ignore */ }
      el.mapSvg.classList.add('is-grabbing');

      if (pointers.size === 1) {
        drag = { sx: e.clientX, sy: e.clientY, vx: view.x, vy: view.y };
        pinch = null;
      } else if (pointers.size === 2) {
        drag = null;
        pinch = pinchInfo();
      }
    });

    el.mapSvg.addEventListener('pointermove', function (e) {
      if (!pointers.has(e.pointerId)) return;
      pointers.set(e.pointerId, { x: e.clientX, y: e.clientY });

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

    el.mapSvg.addEventListener('pointerup', endPointer);
    el.mapSvg.addEventListener('pointercancel', endPointer);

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

    initMap();
    bindEvents();
    renderAll(false);

    if (!saved) restoreFromRemote();
  }

  init();
})();
