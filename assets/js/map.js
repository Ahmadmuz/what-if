/* ==========================================================================
   WHAT IF? — interactive map (window.WhatifMap)
   Zoom, pan, pinch, region notes and scene state for the SVG map.

   API (see docs/standards.md):
     WhatifMap.init({ svg, viewport, hint, onPick })  -> boolean
     WhatifMap.setScene({ year, knowledge, routes, ripple, focus? })
                                  focus = { lat, lon, k }: camera target for the scene
                                  (glides there when it differs from the last focus)
     WhatifMap.reset()            back to the full view and clear a picked zone
     WhatifMap.focusAlexandria()  fly to Alexandria (shows attested places)
     WhatifMap.clearPick()
     WhatifMap.state()            { k, x, y } (for tests and debugging)

   No libraries. Only transform updates on #mapViewport. No timers when idle.
   ========================================================================== */
(function () {
  'use strict';

  var MIN_K = 1;
  var MAX_K = 5;
  var FOCUS_K = 3.2;           /* zoom for the Alexandria focus button */
  var ZOOM_CLASS_K = 1.8;      /* from this zoom on, attested places are shown (scene city views sit at 1.8) */
  var reduce = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : { matches: false };

  var map = null;

  function clamp(v, a, b) { return Math.max(a, Math.min(b, v)); }
  function each(sel, root, fn) {
    var list = (root || document).querySelectorAll(sel);
    for (var i = 0; i < list.length; i++) fn(list[i], i);
  }

  /* ---------- view ---------- */
  function stopAnim() {
    if (map && map.raf) {
      window.cancelAnimationFrame(map.raf);
      map.raf = 0;
    }
  }

  function clampView() {
    var v = map.view;
    v.k = clamp(v.k, MIN_K, MAX_K);
    if (v.k <= 1.0001) { v.k = 1; v.x = 0; v.y = 0; return; }
    v.x = clamp(v.x, map.W - map.W * v.k, 0);
    v.y = clamp(v.y, map.H - map.H * v.k, 0);
  }

  function apply() {
    if (!map) return;
    var v = map.view;
    map.viewport.setAttribute('transform',
      'translate(' + v.x.toFixed(2) + ' ' + v.y.toFixed(2) + ') scale(' + v.k.toFixed(3) + ')');
    map.svg.classList.toggle('is-zoomed', v.k >= ZOOM_CLASS_K);
    map.svg.classList.toggle('is-panned', v.k > 1.0001);
  }

  function zoomAt(px, py, factor) {
    var v = map.view;
    var k = clamp(v.k * factor, MIN_K, MAX_K);
    if (Math.abs(k - v.k) < 0.0001) return;
    var ratio = k / v.k;
    v.x = px - (px - v.x) * ratio;
    v.y = py - (py - v.y) * ratio;
    v.k = k;
    clampView();
    apply();
  }

  /* Same Mercator projection as includes/geo.php; the SVG carries the extent. */
  function project(lat, lon) {
    var g = map.geo;
    var merc = Math.log(Math.tan(Math.PI / 4 + lat * Math.PI / 360)) * 180 / Math.PI;
    return { x: (lon - g.lonMin) * g.scale, y: (g.mercTop - merc) * g.scale };
  }

  /* Glide the camera to a {lat, lon, k} target. k = 1 means the full overview. */
  function focusOn(f, ms) {
    if (!map || !f) return;
    var k = clamp(Number(f.k) || 1, MIN_K, MAX_K);
    var target = { k: k, x: 0, y: 0 };
    if (k > 1.0001) {
      var p = project(Number(f.lat), Number(f.lon));
      target.x = map.W / 2 - p.x * k;
      target.y = map.H / 2 - p.y * k;
    }
    target.x = clamp(target.x, map.W - map.W * k, 0);
    target.y = clamp(target.y, map.H - map.H * k, 0);
    animateTo(target, typeof ms === 'number' ? ms : 520);
  }

  function toSvg(clientX, clientY) {
    var r = map.svg.getBoundingClientRect();
    return {
      x: (clientX - r.left) * (map.W / (r.width || 1)),
      y: (clientY - r.top) * (map.H / (r.height || 1))
    };
  }

  function animateTo(target, ms) {
    stopAnim();
    var from = { k: map.view.k, x: map.view.x, y: map.view.y };
    if (reduce.matches || !window.requestAnimationFrame) {
      map.view.k = target.k; map.view.x = target.x; map.view.y = target.y;
      clampView(); apply();
      return;
    }
    var t0 = (window.performance && performance.now ? performance.now() : Date.now());
    function step(now) {
      var t = clamp((now - t0) / ms, 0, 1);
      var e = 1 - Math.pow(1 - t, 3);
      map.view.k = from.k + (target.k - from.k) * e;
      map.view.x = from.x + (target.x - from.x) * e;
      map.view.y = from.y + (target.y - from.y) * e;
      clampView();
      apply();
      if (t < 1) map.raf = window.requestAnimationFrame(step);
      else map.raf = 0;
    }
    map.raf = window.requestAnimationFrame(step);
  }

  /* ---------- region notes ---------- */
  function regionHint(reg) {
    var label = reg.getAttribute('data-label') || '';
    var note = reg.getAttribute('data-note') || '';
    if (!note) return label;
    return note.indexOf(label) === 0 ? note : (label ? label + ' — ' + note : note);
  }

  function clearPick(quiet) {
    if (!map) return;
    if (map.picked) {
      map.picked.classList.remove('is-picked');
      map.picked.setAttribute('aria-pressed', 'false');
      map.picked = null;
    }
    if (!quiet) {
      if (map.hint) map.hint.textContent = map.hintDefault;
      if (map.onPick) { try { map.onPick(null); } catch (err) { /* never break the map */ } }
    }
  }

  function toggleRegion(reg) {
    if (!map || !reg) return;
    if (map.picked === reg) { clearPick(); return; }
    clearPick(true);
    map.picked = reg;
    reg.classList.add('is-picked');
    reg.setAttribute('aria-pressed', 'true');
    if (map.hint) map.hint.textContent = regionHint(reg);
    var snd = window.WhatifSound;
    if (snd && typeof snd.tick === 'function') { try { snd.tick(); } catch (err) { /* sound is optional */ } }
    if (map.onPick) { try { map.onPick(reg); } catch (err) { /* ignore */ } }
  }

  /* ---------- scene state ---------- */
  function setScene(sc) {
    if (!map) return;
    sc = sc || {};
    map.lastScene = sc;
    var k = Number(sc.knowledge) || 0;
    var routes = sc.routes || [];
    var reached = {};
    for (var i = 0; i < routes.length; i++) reached[routes[i]] = true;

    each('.region', map.svg, function (region) {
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
    each('.route', map.svg, function (path) {
      var on = !!reached[path.getAttribute('data-to')];
      path.classList.toggle('is-on', on);
      if (on) {
        var city = path.getAttribute('data-city');
        if (city) litCities[city] = true;
      }
    });

    each('.city', map.svg, function (city) {
      city.classList.toggle('is-on', !!litCities[city.getAttribute('data-city')]);
    });

    each('.map__realm', map.svg, function (g) {
      g.classList.toggle('is-on', g.getAttribute('data-realm') === String(sc.year));
    });

    var ripple = document.getElementById('mapRipple');
    if (ripple) ripple.classList.toggle('is-on', !!sc.ripple);

    var year = document.getElementById('mapYear');
    if (year && sc.year) year.textContent = sc.year;

    /* The camera follows the story: glide to the scene's place when it changes. */
    if (sc.focus && typeof sc.focus.lat === 'number' && typeof sc.focus.lon === 'number') {
      var key = sc.focus.lat + ',' + sc.focus.lon + ',' + (Number(sc.focus.k) || 1);
      if (key !== map.lastFocusKey) {
        map.lastFocusKey = key;
        focusOn(sc.focus, 560);
      }
    }

    clearPick();
  }

  /* ---------- focus ---------- */
  function focusAlexandria() {
    if (!map) return;
    /* Alexandria sits near the bottom-right corner: clamping keeps the coast in frame. */
    map.lastFocusKey = null;
    focusOn({ lat: 31.2, lon: 29.92, k: FOCUS_K }, 460);
  }

  function reset() {
    if (!map) return;
    stopAnim();
    map.view.k = 1;
    map.view.x = 0;
    map.view.y = 0;
    apply();
    clearPick();
  }

  /* ---------- events ---------- */
  function bind() {
    var svg = map.svg;
    var pointers = map.pointers;
    var drag = null;
    var pinch = null;
    var down = null;
    var lastDrag = 0;
    var tapTarget = null;

    map.onPointerDown = function (e) {
      if (e.pointerType === 'mouse' && e.button !== 0) return;
      stopAnim();
      pointers.set(e.pointerId, { x: e.clientX, y: e.clientY });
      down = { x: e.clientX, y: e.clientY, target: e.target, moved: false };
      tapTarget = e.target;
      try { svg.setPointerCapture(e.pointerId); } catch (err) { /* ignore */ }
      svg.classList.add('is-grabbing');
      if (pointers.size === 1) {
        drag = { sx: e.clientX, sy: e.clientY, vx: map.view.x, vy: map.view.y };
        pinch = null;
      } else if (pointers.size === 2) {
        drag = null;
        pinch = pinchInfo();
        if (down) down.moved = true;
      }
    };

    function pinchInfo() {
      var pts = [];
      pointers.forEach(function (p) { pts.push(p); });
      return {
        dist: Math.hypot(pts[0].x - pts[1].x, pts[0].y - pts[1].y),
        mx: (pts[0].x + pts[1].x) / 2,
        my: (pts[0].y + pts[1].y) / 2
      };
    }

    svg.addEventListener('pointerdown', map.onPointerDown);

    svg.addEventListener('pointermove', function (e) {
      if (!pointers.has(e.pointerId)) return;
      pointers.set(e.pointerId, { x: e.clientX, y: e.clientY });
      if (down && Math.hypot(e.clientX - down.x, e.clientY - down.y) > 5) down.moved = true;

      if (pointers.size >= 2) {
        var now = pinchInfo();
        if (pinch && now.dist > 0 && pinch.dist > 0) {
          var mid = toSvg(now.mx, now.my);
          var prev = toSvg(pinch.mx, pinch.my);
          map.view.x += mid.x - prev.x;
          map.view.y += mid.y - prev.y;
          clampView();
          zoomAt(mid.x, mid.y, now.dist / pinch.dist);
        }
        pinch = now;
        return;
      }

      if (!drag) return;
      var r = svg.getBoundingClientRect();
      if (!r.width || !r.height) return;
      map.view.x = drag.vx + (e.clientX - drag.sx) * (map.W / r.width);
      map.view.y = drag.vy + (e.clientY - drag.sy) * (map.H / r.height);
      clampView();
      apply();
    });

    function endPointer(e) {
      if (!pointers.has(e.pointerId)) return;
      pointers.delete(e.pointerId);
      try { svg.releasePointerCapture(e.pointerId); } catch (err) { /* ignore */ }
      if (pointers.size === 1) {
        var rest = null;
        pointers.forEach(function (p) { rest = p; });
        drag = { sx: rest.x, sy: rest.y, vx: map.view.x, vy: map.view.y };
        pinch = null;
      } else if (pointers.size === 0) {
        drag = null;
        pinch = null;
        svg.classList.remove('is-grabbing');
      }
    }

    svg.addEventListener('pointerup', function (e) {
      if (down && down.moved) lastDrag = Date.now();
      endPointer(e);
      down = null;
    });
    svg.addEventListener('pointercancel', function (e) {
      if (down && down.moved) lastDrag = Date.now();
      endPointer(e);
      down = null;
    });

    /* Click a zone to read its note. Pointer capture retargets click to the svg,
       so the real target saved on pointerdown is used. A drag never counts. */
    svg.addEventListener('click', function (e) {
      var target = tapTarget || e.target;
      tapTarget = null;
      if (Date.now() - lastDrag < 280) return;
      if (!target || !target.closest) return;
      var reg = target.closest('.region');
      if (reg) toggleRegion(reg);
    });

    /* Keyboard: Enter or Space on a focused zone; Escape clears the pick. */
    svg.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { clearPick(); return; }
      if (e.key !== 'Enter' && e.key !== ' ') return;
      var t = e.target;
      if (!t || !t.classList || !t.classList.contains('region')) return;
      e.preventDefault();
      toggleRegion(t);
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && map && map.picked) clearPick();
    });

    svg.addEventListener('wheel', function (e) {
      /* At the resting zoom, a downward scroll lets the page move. */
      if (map.view.k <= 1.001 && e.deltaY > 0) return;
      e.preventDefault();
      var pt = toSvg(e.clientX, e.clientY);
      var factor = clamp(Math.exp(-e.deltaY * 0.0016), 0.75, 1.35);
      stopAnim();
      zoomAt(pt.x, pt.y, factor);
    }, { passive: false });

    svg.addEventListener('dblclick', function (e) {
      var pt = toSvg(e.clientX, e.clientY);
      stopAnim();
      zoomAt(pt.x, pt.y, 1.7);
    });

    var zIn = document.getElementById('zoomIn');
    var zOut = document.getElementById('zoomOut');
    var zReset = document.getElementById('zoomReset');
    var zFocus = document.getElementById('mapFocus');
    if (zIn) zIn.addEventListener('click', function () { stopAnim(); zoomAt(map.W / 2, map.H / 2, 1.32); });
    if (zOut) zOut.addEventListener('click', function () { stopAnim(); zoomAt(map.W / 2, map.H / 2, 1 / 1.32); });
    if (zReset) zReset.addEventListener('click', reset);
    if (zFocus) zFocus.addEventListener('click', focusAlexandria);
  }

  /* ---------- public ---------- */
  function init(opts) {
    opts = opts || {};
    var svg = document.querySelector(opts.svg || '#mapSvg');
    if (!svg) return false;
    if (map && map.svg === svg) return true;   /* already initialised */
    var viewport = document.querySelector(opts.viewport || '#mapViewport');
    if (!viewport) return false;
    var hint = opts.hint ? document.querySelector(opts.hint) : document.getElementById('mapHint');

    map = {
      svg: svg,
      viewport: viewport,
      hint: hint,
      hintDefault: hint ? hint.textContent : '',
      onPick: typeof opts.onPick === 'function' ? opts.onPick : null,
      W: 900,
      H: 753,
      view: { k: 1, x: 0, y: 0 },
      picked: null,
      lastScene: null,
      lastFocusKey: null,
      raf: 0,
      pointers: new Map()
    };

    var vb = svg.viewBox && svg.viewBox.baseVal;
    if (vb && vb.width && vb.height) { map.W = vb.width; map.H = vb.height; }

    /* data-bbox is [lonMin, latMin, lonMax, latMax] (same order as geo_base());
       the y formula below mirrors geo_xy() in includes/geo.php. */
    var bb = (svg.getAttribute('data-bbox') || '8,22,44,46.5').split(',').map(Number);
    map.geo = {
      lonMin: bb[0],
      mercTop: parseFloat(svg.getAttribute('data-merc-top') || '0'),
      scale: map.W / ((bb[2] - bb[0]) || 36)
    };

    bind();
    apply();
    return true;
  }

  window.WhatifMap = {
    init: init,
    setScene: setScene,
    reset: reset,
    focusAlexandria: focusAlexandria,
    clearPick: function () { clearPick(); },
    state: function () { return map ? { k: map.view.k, x: map.view.x, y: map.view.y, focus: map.lastFocusKey, picked: map.picked ? (map.picked.getAttribute('data-region') || '?') : null } : null; }
  };
})();
