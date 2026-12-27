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

  /* ---------- 4. More sections rise as they enter the viewport ---------- */
  if (!reduce.matches && 'IntersectionObserver' in window) {
    var moreSel = '.acc-stat, .lb-box';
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

  /* ---------- 5. Soft fade when moving to another page ---------- */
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
