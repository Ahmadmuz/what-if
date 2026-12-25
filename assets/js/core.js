/* ==========================================================================
   WHAT IF? — homepage interactions (no libraries)
   - header state on scroll
   - reveal on scroll (IntersectionObserver)
   - card spotlight (pointer position)
   - hero parallax on scroll
   - atmospheric particle canvas (pauses off-screen and on hidden tab)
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
    }, { rootMargin: '0px 0px -6% 0px', threshold: 0.12 });
    revealEls.forEach(function (el) { revealObserver.observe(el); });
  } else {
    revealEls.forEach(function (el) { el.classList.add('in'); });
  }

  /* ---------- 3. Card spotlight ---------- */
  if (window.matchMedia('(hover: hover)').matches) {
    Array.prototype.slice.call(doc.querySelectorAll('.card')).forEach(function (card) {
      var raf = 0;
      var mx = 50;
      var my = 50;
      card.addEventListener('pointermove', function (e) {
        var r = card.getBoundingClientRect();
        mx = ((e.clientX - r.left) / r.width) * 100;
        my = ((e.clientY - r.top) / r.height) * 100;
        if (raf) return;
        raf = requestAnimationFrame(function () {
          raf = 0;
          card.style.setProperty('--mx', mx.toFixed(1) + '%');
          card.style.setProperty('--my', my.toFixed(1) + '%');
        });
      });
    });
  }

  /* ---------- 4. Hero parallax + header (one scroll listener) ---------- */
  var hero = doc.querySelector('.hero');
  var heroContent = doc.getElementById('heroContent');
  var heroArt = doc.getElementById('heroArt');
  var ticking = false;

  function onScroll() {
    ticking = false;

    var on = window.scrollY > 40;
    if (head && on !== headOn) {
      headOn = on;
      head.classList.toggle('is-scrolled', on);
    }

    if (!hero || reduce.matches || !heroContent || !heroArt) return;
    var y = Math.min(window.scrollY, hero.offsetHeight);
    var p = hero.offsetHeight ? y / hero.offsetHeight : 0;
    heroContent.style.transform = 'translate3d(0,' + (y * 0.2).toFixed(1) + 'px,0)';
    heroContent.style.opacity = Math.max(0, 1 - p * 1.25).toFixed(3);
    heroArt.style.transform = 'translate3d(0,' + (y * 0.07).toFixed(1) + 'px,0)';
  }

  function requestScroll() {
    if (ticking) return;
    ticking = true;
    requestAnimationFrame(onScroll);
  }

  window.addEventListener('scroll', requestScroll, { passive: true });
  onScroll();

  /* ---------- 5. Atmospheric particles ---------- */
  function initParticles() {
    var canvas = doc.getElementById('particles');
    if (!canvas || reduce.matches) return;

    var ctx = canvas.getContext && canvas.getContext('2d');
    if (!ctx) return;

    var host = canvas.parentElement || canvas;
    var w = 0, h = 0, dpr = 1;
    var particles = [];
    var sprite = null;
    var rafId = 0;
    var lastT = 0;
    var inView = true;

    function makeSprite() {
      var s = doc.createElement('canvas');
      s.width = 48;
      s.height = 48;
      var c = s.getContext('2d');
      var g = c.createRadialGradient(24, 24, 0, 24, 24, 24);
      g.addColorStop(0, 'rgba(255, 226, 166, 0.95)');
      g.addColorStop(0.3, 'rgba(236, 184, 96, 0.5)');
      g.addColorStop(1, 'rgba(236, 184, 96, 0)');
      c.fillStyle = g;
      c.fillRect(0, 0, 48, 48);
      return s;
    }

    function spawn(anywhere) {
      return {
        x: Math.random() * w,
        y: anywhere ? Math.random() * h : h + 12,
        r: 2 + Math.random() * 4.5,                 // glow radius in CSS px
        vx: (Math.random() - 0.35) * 11,            // gentle sideways drift
        vy: -(3.5 + Math.random() * 10),            // slow rise
        a: 0.22 + Math.random() * 0.55,             // base alpha
        ph: Math.random() * Math.PI * 2,
        tw: 0.45 + Math.random() * 1.0              // twinkle speed
      };
    }

    function resize() {
      dpr = Math.min(window.devicePixelRatio || 1, 2);
      w = canvas.clientWidth;
      h = canvas.clientHeight;
      if (!w || !h) return;
      canvas.width = Math.round(w * dpr);
      canvas.height = Math.round(h * dpr);
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

      var target = Math.round(Math.min(64, Math.max(16, (w * h) / 22000)));
      if (particles.length > target) particles.length = target;
      while (particles.length < target) particles.push(spawn(true));
    }

    function frame(t) {
      rafId = 0;
      if (doc.hidden || !inView) return;

      var dt = Math.min(0.05, (t - lastT) / 1000 || 0.016);
      lastT = t;

      ctx.clearRect(0, 0, w, h);
      ctx.globalCompositeOperation = 'lighter';

      for (var i = 0; i < particles.length; i++) {
        var p = particles[i];
        p.x += p.vx * dt + Math.sin(t / 4200 + p.ph) * 4 * dt;
        p.y += p.vy * dt;

        if (p.y < -14) { particles[i] = spawn(false); continue; }
        if (p.x < -14) p.x = w + 12;
        else if (p.x > w + 14) p.x = -12;

        var alpha = p.a * (0.55 + 0.45 * Math.sin(t / 1000 * p.tw + p.ph));
        if (alpha < 0.02) continue;

        ctx.globalAlpha = alpha;
        ctx.drawImage(sprite, p.x - p.r, p.y - p.r, p.r * 2, p.r * 2);
      }

      ctx.globalAlpha = 1;
      ctx.globalCompositeOperation = 'source-over';
      rafId = requestAnimationFrame(frame);
    }

    function start() {
      if (rafId || doc.hidden || !inView) return;
      lastT = performance.now();
      rafId = requestAnimationFrame(frame);
    }

    function stop() {
      if (rafId) {
        cancelAnimationFrame(rafId);
        rafId = 0;
      }
    }

    sprite = makeSprite();
    resize();
    window.addEventListener('resize', resize, { passive: true });

    doc.addEventListener('visibilitychange', function () {
      if (doc.hidden) stop(); else start();
    });

    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) {
        inView = entries[0].isIntersecting;
        if (inView) start(); else stop();
      }, { threshold: 0 }).observe(host);
    }

    start();
  }

  initParticles();
})();
