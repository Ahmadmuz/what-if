/* ==========================================================================
   WHAT IF? — homepage interactions (no libraries)
   - header state on scroll
   - reveal on scroll (IntersectionObserver)
   Deliberately small: no particles, no spotlight, no parallax.
   ========================================================================== */
(function () {
  'use strict';

  var doc = document;
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)');

  /* ---------- 1. Header state ---------- */
  var head = doc.getElementById('siteHead');
  var headOn = false;

  /* ---------- 2. Reveal on scroll ---------- */
  var revealEls = Array.prototype.slice.call(doc.querySelectorAll('[data-reveal]'));
  if ('IntersectionObserver' in window && !reduce.matches) {
    var revealObserver = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('in');
          revealObserver.unobserve(entry.target);
        }
      });
    }, { rootMargin: '0px 0px -6% 0px', threshold: 0.1 });
    revealEls.forEach(function (el) { revealObserver.observe(el); });
  } else {
    revealEls.forEach(function (el) { el.classList.add('in'); });
  }

  /* ---------- 3. Header on scroll (one passive listener) ---------- */
  var ticking = false;

  function onScroll() {
    ticking = false;
    var on = window.scrollY > 24;
    if (head && on !== headOn) {
      headOn = on;
      head.classList.toggle('is-scrolled', on);
    }
  }

  window.addEventListener('scroll', function () {
    if (ticking) return;
    ticking = true;
    requestAnimationFrame(onScroll);
  }, { passive: true });
  onScroll();
})();
