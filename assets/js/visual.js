/* ==========================================================================
   WHAT IF? — visual layer
   Loading screen, scroll progress, scene atmosphere and gentle plate motion.
   Plain JavaScript, no libraries. Decoration only: no story content changes.
   All motion respects prefers-reduced-motion.
   ========================================================================== */
(function () {
  'use strict';

  var doc = document;
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
  var now = function () {
    return (window.performance && window.performance.now) ? window.performance.now() : Date.now();
  };

  /* ---------- 1. Loading screen ---------- */
  var loader = doc.getElementById('pageLoader');
  if (loader) {
    var started = now();
    var loaderDone = false;
    var finishLoader = function () {
      if (loaderDone) return;
      loaderDone = true;
      var wait = reduce.matches ? 0 : Math.max(0, 900 - (now() - started));
      window.setTimeout(function () {
        loader.classList.add('is-done');
        window.setTimeout(function () { loader.classList.add('is-gone'); }, 700);
      }, wait);
    };
    if (doc.readyState === 'complete') finishLoader();
    else window.addEventListener('load', finishLoader, { once: true });
    window.setTimeout(finishLoader, 4200);
  }

  /* ---------- 2. Scroll progress and header state ---------- */
  var bar = doc.getElementById('scrollProgress');
  var head = doc.getElementById('siteHead');
  var scrollTick = false;
  var headOn = null;

  function paintScroll() {
    scrollTick = false;
    var y = window.scrollY || window.pageYOffset || 0;
    var max = Math.max(1, doc.documentElement.scrollHeight - window.innerHeight);
    if (bar) {
      var p = Math.min(1, Math.max(0, y / max));
      bar.style.transform = 'scaleX(' + p.toFixed(4) + ')';
    }
    if (head) {
      var on = y > 24;
      if (on !== headOn) {
        headOn = on;
        head.classList.toggle('is-scrolled', on);
      }
    }
    if (!reduce.matches) {
      doc.documentElement.style.setProperty('--hero-scroll', Math.min(y, 1400).toFixed(1) + 'px');
    }
  }
  function askScroll() {
    if (scrollTick) return;
    scrollTick = true;
    window.requestAnimationFrame(paintScroll);
  }
  window.addEventListener('scroll', askScroll, { passive: true });
  window.addEventListener('resize', askScroll, { passive: true });
  paintScroll();

  /* ---------- 3. Scene atmosphere: the current plate sits behind the page ---------- */
  var storyBody = doc.getElementById('storyBody');
  if (doc.body.classList.contains('page-scenario') && storyBody) {
    var amb = doc.createElement('div');
    amb.className = 'scene-ambient';
    amb.setAttribute('aria-hidden', 'true');
    var layerA = doc.createElement('div');
    var layerB = doc.createElement('div');
    layerA.className = 'scene-ambient__art';
    layerB.className = 'scene-ambient__art';
    amb.appendChild(layerA);
    amb.appendChild(layerB);
    var host = doc.querySelector('main') || doc.body;
    host.parentNode.insertBefore(amb, host);

    var currentArt = '';
    var front = layerA;
    function setArt(url) {
      if (!url || url === currentArt) return;
      currentArt = url;
      var next = front === layerA ? layerB : layerA;
      next.style.backgroundImage = 'url("' + String(url).replace(/"/g, '%22') + '")';
      next.classList.add('is-on');
      front.classList.remove('is-on');
      front = next;
    }
    function pickArt() {
      var img = storyBody.querySelector('.plate__frame img');
      if (img) setArt(img.getAttribute('src') || img.currentSrc || '');
    }
    if ('MutationObserver' in window) {
      new MutationObserver(pickArt).observe(storyBody, {
        childList: true,
        subtree: true,
        attributes: true,
        attributeFilter: ['src']
      });
    }
    pickArt();
  }

  /* ---------- 4. Gentle plate tilt on pointer devices ---------- */
  var tiltSelector = '.toc__plate, .masthead__plate .frame, .band__frame, .plate__frame';
  var tiltActive = null;

  function clearTilt(el) {
    if (!el) return;
    el.classList.remove('is-tilting');
    el.style.removeProperty('--tilt-x');
    el.style.removeProperty('--tilt-y');
  }

  if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
    doc.addEventListener('pointermove', function (e) {
      if (reduce.matches) return;
      var el = e.target && e.target.closest ? e.target.closest(tiltSelector) : null;
      if (el !== tiltActive) {
        clearTilt(tiltActive);
        tiltActive = el;
        if (tiltActive) tiltActive.classList.add('is-tilting');
      }
      if (!tiltActive) return;
      var r = tiltActive.getBoundingClientRect();
      if (!r.width || !r.height) return;
      var px = (e.clientX - r.left) / r.width - 0.5;
      var py = (e.clientY - r.top) / r.height - 0.5;
      tiltActive.style.setProperty('--tilt-y', (px * 4.5).toFixed(2) + 'deg');
      tiltActive.style.setProperty('--tilt-x', (-py * 4.5).toFixed(2) + 'deg');
    }, { passive: true });
    doc.addEventListener('mouseleave', function () {
      clearTilt(tiltActive);
      tiltActive = null;
    });
    window.addEventListener('blur', function () {
      clearTilt(tiltActive);
      tiltActive = null;
    });
    window.addEventListener('scroll', function () {
      clearTilt(tiltActive);
      tiltActive = null;
    }, { passive: true });
  }

  /* ---------- 5. Floating paper motes and light ---------- */
  if (!reduce.matches) {
    var ambient = doc.querySelector('.ambient');
    if (ambient) {
      var motes = doc.createElement('span');
      motes.className = 'ambient__motes';
      motes.setAttribute('aria-hidden', 'true');
      var count = window.innerWidth < 720 ? 8 : 16;
      var colors = ['rgba(168, 62, 39, .55)', 'rgba(133, 87, 26, .5)', 'rgba(31, 26, 21, .32)'];
      for (var mi = 0; mi < count; mi++) {
        var mote = doc.createElement('i');
        mote.style.setProperty('--x', (4 + Math.random() * 92).toFixed(2) + '%');
        mote.style.setProperty('--y', (8 + Math.random() * 88).toFixed(2) + '%');
        mote.style.setProperty('--s', (2 + Math.random() * 4.5).toFixed(2) + 'px');
        mote.style.setProperty('--dur', (18 + Math.random() * 22).toFixed(1) + 's');
        mote.style.setProperty('--delay', (-Math.random() * 30).toFixed(1) + 's');
        mote.style.setProperty('--dx', ((Math.random() - 0.5) * 90).toFixed(0) + 'px');
        mote.style.setProperty('--dy', (-40 - Math.random() * 80).toFixed(0) + 'px');
        mote.style.setProperty('--c', colors[mi % colors.length]);
        motes.appendChild(mote);
      }
      ambient.appendChild(motes);
    }
  }

  /* ---------- 6. More sections rise as they enter the viewport ---------- */
  if (!reduce.matches && 'IntersectionObserver' in window) {
    var moreSel = '.map-panel, .realm-strip, .era-panel, .tree-panel, .story__facts, .story__note, .acc-stat, .lb-box, .threads__list > li';
    var moreEls = Array.prototype.slice.call(doc.querySelectorAll(moreSel));
    if (moreEls.length) {
      moreEls.forEach(function (el, i) {
        el.classList.add('reveal-more');
        if (i % 4) el.style.setProperty('--rd', (i % 4) * 60 + 'ms');
      });
      var moreObs = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            moreObs.unobserve(entry.target);
          }
        });
      }, { rootMargin: '0px 0px -5% 0px', threshold: 0.06 });
      moreEls.forEach(function (el) { moreObs.observe(el); });
      /* Safety net for sections taller than the viewport or hidden panels. */
      window.setTimeout(function () {
        moreEls.forEach(function (el) {
          var r = el.getBoundingClientRect();
          if (r.top < window.innerHeight && r.bottom > 0) el.classList.add('is-visible');
        });
      }, 2600);
    }
  }

  /* ---------- 7. Spotlight follows the pointer on cards ---------- */
  if (!reduce.matches && window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
    var glowSel = '.toc__row, .method__item, .acc-form, .lb-box, .credit';
    var glowActive = null;
    doc.addEventListener('pointermove', function (e) {
      var el = e.target && e.target.closest ? e.target.closest(glowSel) : null;
      if (el !== glowActive) {
        if (glowActive) glowActive.classList.remove('is-glow');
        glowActive = el;
        if (glowActive) glowActive.classList.add('is-glow');
      }
      if (!glowActive) return;
      var r = glowActive.getBoundingClientRect();
      if (!r.width || !r.height) return;
      glowActive.style.setProperty('--mx', (((e.clientX - r.left) / r.width) * 100).toFixed(1) + '%');
      glowActive.style.setProperty('--my', (((e.clientY - r.top) / r.height) * 100).toFixed(1) + '%');
    }, { passive: true });
  }

  /* ---------- 8. Ink ripple on buttons, choices and map controls ---------- */
  if (!reduce.matches) {
    var rippleSel = '.btn, .choice, .map-btn, .period, .narr__play, .toc__cta, .rail-step, .sound__toggle';
    doc.addEventListener('pointerdown', function (e) {
      var el = e.target && e.target.closest ? e.target.closest(rippleSel) : null;
      if (!el || el.disabled) return;
      var r = el.getBoundingClientRect();
      if (!r.width || !r.height) return;
      var size = Math.max(r.width, r.height) * 2.1;
      var ink = doc.createElement('span');
      ink.className = 'ink-ripple';
      ink.setAttribute('aria-hidden', 'true');
      ink.style.width = size.toFixed(0) + 'px';
      ink.style.height = size.toFixed(0) + 'px';
      ink.style.left = (e.clientX - r.left - size / 2).toFixed(0) + 'px';
      ink.style.top = (e.clientY - r.top - size / 2).toFixed(0) + 'px';
      el.appendChild(ink);
      window.setTimeout(function () { if (ink.parentNode) ink.parentNode.removeChild(ink); }, 760);
    }, { passive: true });
  }

  /* ---------- 9. Soft fade when moving to another page ---------- */
  if (!reduce.matches) {
    doc.addEventListener('click', function (e) {
      if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      var a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
      if (!a || a.hasAttribute('download')) return;
      if (a.target && a.target !== '_self') return;
      var href = a.getAttribute('href') || '';
      if (!href || href.charAt(0) === '#' || /^(mailto:|tel:|javascript:)/i.test(href)) return;
      var url;
      try { url = new URL(a.href, window.location.href); } catch (err) { return; }
      if (url.origin !== window.location.origin) return;
      if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return;
      doc.documentElement.classList.add('is-leaving');
    });
    window.addEventListener('pageshow', function () {
      doc.documentElement.classList.remove('is-leaving');
    });
  }
})();
