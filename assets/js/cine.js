/* ==========================================================================
   WHAT IF? — scene transition ("the ink veil")
   A film-like cut between scenes: an ink curtain opens from the element you
   chose, the next scene is swapped in behind it, then the veil closes on the
   new scene. Styles live in assets/css/cine.css.

   API (docs/standards.md §4):
     window.WhatifCine.play({ eyebrow, year, caption, ox, oy, swap, done })
       eyebrow : small label above the year
       year    : large year (e.g. "415 AD")
       caption : one italic line (the outcome)
       ox, oy  : origin of the veil in CSS pixels (the clicked row)
       swap    : called once while the page is covered
       done    : called once when the veil has fully closed
     Returns true when the transition started. A second call while one is
     running is ignored (single flight). With prefers-reduced-motion: reduce
     it calls swap() and done() at once, with no animation.

     window.WhatifCine.isBusy()  -> true while a transition runs
     window.WhatifCine.ready()   -> true when the .cine markup exists

   Elements (all optional; missing pieces are skipped gracefully):
     #cine, #cineEyebrow, #cineYear, #cineCaption, .cine__veil, .cine__rule
   Classes: .cine, .is-active, .is-open, .is-closing, body.is-shifting.
   ========================================================================== */
(function () {
  'use strict';

  var OPEN_MS  = 620;    /* veil covers the page */
  var SWAP_MS  = 760;    /* scene swap, while fully covered */
  var CLOSE_MS = 1330;   /* veil starts to close on the new scene */
  var END_MS   = 2040;   /* veil fully closed; clean up and call done */

  var busy = false;
  var timers = [];
  var reduceMq = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;

  function $(sel) { return document.querySelector(sel); }
  function reduced() { return !!(reduceMq && reduceMq.matches); }

  function clearTimers() {
    timers.forEach(function (t) { window.clearTimeout(t); });
    timers = [];
  }

  function root() { return document.getElementById('cine'); }

  function ready() {
    var r = root();
    return !!(r && r.querySelector('.cine__veil'));
  }

  function cleanup(el) {
    el.classList.remove('is-active', 'is-open', 'is-closing');
    el.setAttribute('aria-hidden', 'true');
    el.style.removeProperty('--ox');
    el.style.removeProperty('--oy');
    document.body.classList.remove('is-shifting');
  }

  function play(opts) {
    opts = opts || {};
    var swap = typeof opts.swap === 'function' ? opts.swap : function () {};
    var done = typeof opts.done === 'function' ? opts.done : function () {};

    if (busy) return false;

    /* Reduced motion, or no markup: cut straight to the new scene. */
    if (reduced() || !ready()) {
      busy = true;
      swap();
      window.setTimeout(function () { busy = false; done(); }, 0);
      return true;
    }

    var el = root();
    var eyebrow = document.getElementById('cineEyebrow');
    var year = document.getElementById('cineYear');
    var caption = document.getElementById('cineCaption');
    if (eyebrow) eyebrow.textContent = opts.eyebrow || 'The thread shifts';
    if (year) year.textContent = opts.year || '';
    if (caption) caption.textContent = opts.caption || '';

    var ox = typeof opts.ox === 'number' ? opts.ox : window.innerWidth / 2;
    var oy = typeof opts.oy === 'number' ? opts.oy : window.innerHeight * 0.5;
    el.style.setProperty('--ox', Math.round(ox) + 'px');
    el.style.setProperty('--oy', Math.round(oy) + 'px');

    busy = true;
    clearTimers();

    /* Reset, then open on the next frame so the transition always runs. */
    el.classList.remove('is-active', 'is-open', 'is-closing');
    el.setAttribute('aria-hidden', 'false');
    document.body.classList.add('is-shifting');
    void el.offsetWidth;
    el.classList.add('is-active');

    requestAnimationFrame(function () {
      requestAnimationFrame(function () {
        if (busy) el.classList.add('is-open');
      });
    });

    /* 1. veil opens from the chosen row and covers the page
       2. scene is swapped behind the veil
       3. veil closes on the new scene and everything is cleaned up */
    timers.push(window.setTimeout(function () {
      swap();
    }, SWAP_MS));
    timers.push(window.setTimeout(function () {
      el.classList.add('is-closing');
    }, CLOSE_MS));
    timers.push(window.setTimeout(function () {
      clearTimers();
      cleanup(el);
      busy = false;
      done();
    }, END_MS));

    return true;
  }

  /* Cancel a running transition without calling done() (used only if the
     engine needs to bail out; normal flow always ends with done()). */
  function cancel() {
    if (!busy) return;
    clearTimers();
    var el = root();
    if (el) cleanup(el);
    busy = false;
  }

  window.WhatifCine = {
    play: play,
    cancel: cancel,
    isBusy: function () { return busy; },
    ready: ready
  };
})();
