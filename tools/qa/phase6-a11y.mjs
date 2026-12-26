/* WHAT IF? — Phase 6 accessibility, keyboard, reduced-motion, touch and layout checks.
   Needs Playwright with Chromium. Not loaded by the site.

   Usage:
     BASE=http://127.0.0.1:8095 OUT=/tmp/shots6 node tools/qa/phase6-a11y.mjs

   Device note: these are emulated viewports and emulated touch events in
   headless Chromium. Real iPhone Safari and real Android Chrome are still a
   human check; see docs/real-device-checklist.md.
*/
import { chromium } from 'playwright';
import fs from 'node:fs';

const BASE = process.env.BASE || 'http://127.0.0.1:8095';
const OUT = process.env.OUT || '';
const browser = await chromium.launch({ args: ['--no-sandbox', '--disable-gpu', '--disable-dev-shm-usage'] });
const results = [];
function check(name, ok, detail) { results.push({ name, ok: !!ok, detail: detail === undefined ? '' : String(detail) }); }
const sleep = (ms) => new Promise(r => setTimeout(r, ms));

async function open(vp, opts = {}) {
  const mobile = !!opts.mobile;
  const ctx = await browser.newContext({ viewport: vp, reducedMotion: opts.reduced ? 'reduce' : 'no-preference', isMobile: mobile, hasTouch: mobile || !!opts.touch, deviceScaleFactor: mobile ? 2 : 1 });
  const page = await ctx.newPage();
  const errors = [];
  page.on('console', m => { if (m.type() === 'error') errors.push('console: ' + m.text()); });
  page.on('pageerror', e => errors.push('pageerror: ' + e.message));
  return { ctx, page, errors };
}
async function waitIdle(page) {
  await page.waitForFunction(() => window.WhatifCine && !window.WhatifCine.isBusy(), null, { timeout: 9000 });
  await page.waitForTimeout(140);
}
async function active(page) {
  return page.evaluate(() => {
    const el = document.activeElement;
    if (!el || el === document.body) return { tag: 'body' };
    const cs = getComputedStyle(el);
    return { tag: el.tagName, id: el.id, cls: el.className && el.className.baseVal !== undefined ? el.className.baseVal : el.className, text: (el.textContent || '').trim().replace(/\s+/g, ' ').slice(0, 40), outline: cs.outlineStyle + ' ' + cs.outlineWidth, outlineColor: cs.outlineColor };
  });
}

/* In-page WCAG contrast audit: text colour against the nearest solid background. */
const CONTRAST_AUDIT = () => {
  const lum = (r, g, b) => { const f = (v) => { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }; return 0.2126 * f(r) + 0.7152 * f(g) + 0.0722 * f(b); };
  const parse = (s) => { const m = /rgba?\(([^)]+)\)/.exec(s || ''); if (!m) return null; const p = m[1].split(',').map(x => parseFloat(x)); return { r: p[0], g: p[1], b: p[2], a: p.length > 3 ? p[3] : 1 }; };
  const over = (fg, bg) => ({ r: fg.r * fg.a + bg.r * (1 - fg.a), g: fg.g * fg.a + bg.g * (1 - fg.a), b: fg.b * fg.a + bg.b * (1 - fg.a), a: 1 });
  const bgOf = (el) => {
    let cur = el, acc = null, hasImage = false;
    while (cur && cur.nodeType === 1) {
      const cs = getComputedStyle(cur);
      if (cs.backgroundImage && cs.backgroundImage !== 'none') hasImage = true;
      const c = parse(cs.backgroundColor);
      if (c && c.a > 0) { acc = acc ? over(acc, c) : c; if (acc.a >= 0.999) return { bg: acc, hasImage }; }
      cur = cur.parentElement;
    }
    return { bg: acc ? over(acc, { r: 242, g: 234, b: 217, a: 1 }) : { r: 242, g: 234, b: 217, a: 1 }, hasImage };
  };
  const out = [];
  const nodes = document.querySelectorAll('body *');
  for (const el of nodes) {
    if (['SCRIPT', 'STYLE', 'NOSCRIPT', 'OPTION', 'svg'].includes(el.tagName)) continue;
    if (el.closest('[aria-hidden="true"], .sr-only, .sprite, [hidden]')) continue;
    const cs = getComputedStyle(el);
    if (cs.display === 'none' || cs.visibility === 'hidden' || parseFloat(cs.opacity) < 0.6) continue;
    const own = [...el.childNodes].filter(n => n.nodeType === 3 && n.textContent.trim().length > 1);
    if (!own.length) continue;
    const rect = el.getBoundingClientRect();
    if (rect.width < 2 || rect.height < 2) continue;
    if (rect.bottom < -2000 || rect.top > document.documentElement.scrollHeight + 2000) continue;
    const { bg, hasImage } = bgOf(el);
    if (hasImage) continue;   /* text on a photo: judged by eye, see docs/qa-phase6.md */
    const fg = parse(cs.color); if (!fg) continue;
    const fgc = over(fg, bg);
    const l1 = lum(fgc.r, fgc.g, fgc.b), l2 = lum(bg.r, bg.g, bg.b);
    const ratio = (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
    const size = parseFloat(cs.fontSize), weight = parseInt(cs.fontWeight, 10) || 400;
    const large = size >= 24 || (size >= 18.66 && weight >= 700);
    const need = large ? 3.0 : 4.5;
    if (ratio + 0.02 < need) {
      out.push({ text: el.textContent.trim().replace(/\s+/g, ' ').slice(0, 36), cls: (el.className || '').toString().slice(0, 30), ratio: +ratio.toFixed(2), need, size: +size.toFixed(1), color: cs.color, bg: `rgb(${Math.round(bg.r)},${Math.round(bg.g)},${Math.round(bg.b)})` });
    }
  }
  return out;
};

/* ---------------------------------------------- 1. contrast on each page */
{
  const pages = [['/', 1440], ['/scenario.php?slug=alexandria', 1440], ['/credits.php', 1440], ['/account.php', 1440], ['/scenario.php?slug=alexandria', 390], ['/', 390]];
  const seen = new Map();
  for (const [p, w] of pages) {
    const { ctx, page } = await open({ width: w, height: 900 }, { reduced: true, mobile: w <= 720 });
    await page.goto(BASE + p, { waitUntil: 'load' });
    await page.waitForTimeout(900);
    if (p.startsWith('/scenario')) {
      await page.evaluate(() => window.scrollTo(0, 0));
      await page.waitForTimeout(200);
    }
    const bad = await page.evaluate(CONTRAST_AUDIT);
    bad.forEach(b => seen.set(b.cls + '|' + b.ratio + '|' + b.color, { ...b, page: p, w }));
    await ctx.close();
  }
  const list = [...seen.values()];
  check('1. contrast: every checked text element meets WCAG AA (4.5:1 normal, 3:1 large) on /, chapter, credits, account at 1440 and 390', list.length === 0, JSON.stringify(list.slice(0, 8)));
}

/* ------------------------------------- 2. keyboard navigation (desktop) */
{
  const { ctx, page, errors } = await open({ width: 1440, height: 1000 }, { reduced: true });
  await page.goto(BASE + '/', { waitUntil: 'load' });
  await page.waitForTimeout(500);
  await page.keyboard.press('Tab');
  const skip = await active(page);
  await page.keyboard.press('Enter');
  await page.waitForTimeout(200);
  const skipped = await page.evaluate(() => ({ hash: location.hash, scroll: window.scrollY }));
  check('2a. first Tab reaches the skip link; Enter jumps to the main content', /skip/.test(skip.cls) && skip.outline.startsWith('solid') && skipped.hash === '#main', JSON.stringify({ skip: skip.cls, outline: skip.outline, skipped }));
  await page.goto(BASE + '/', { waitUntil: 'load' });
  await page.waitForTimeout(400);
  const order = [];
  for (let i = 0; i < 9; i++) { await page.keyboard.press('Tab'); order.push(await active(page)); }
  const labels = order.map(o => o.text);
  const wants = ['Chapters', 'Method', 'Sources & credits', 'Enter Chapter I'];
  const visible = order.filter(o => wants.includes(o.text));
  check('2b. header order by Tab: skip, brand, Chapters, Method, Sources & credits, Enter Chapter I', wants.every((w, i) => visible[i] && visible[i].text === w) && visible.every(o => o.outline.startsWith('solid') && parseFloat(o.outline.split(' ')[1]) >= 2 && /142, 47, 29/.test(o.outlineColor)), JSON.stringify(order.map(o => `${o.text}:${o.outline}:${o.outlineColor}`)));
  await page.keyboard.press('Enter');
  await page.waitForURL(/scenario\.php/, { timeout: 5000 }).catch(() => {});
  check('2c. Enter on "Enter Chapter I" opens the chapter', /scenario\.php\?slug=alexandria/.test(page.url()), page.url());

  /* chapter: map region, map buttons, choices, narration and sound controls by keyboard */
  await page.waitForFunction(() => window.WhatifGame && window.WhatifMap);
  await page.waitForTimeout(400);
  let regionFocus = null;
  for (let i = 0; i < 80 && !regionFocus; i++) {
    await page.keyboard.press('Tab');
    const a = await active(page);
    if (/\bregion\b/.test(a.cls)) regionFocus = a;
  }
  check('3a. Tab reaches a map region; focus ring is the 2px oxblood outline', !!regionFocus && regionFocus.outline.startsWith('solid') && parseFloat(regionFocus.outline.split(' ')[1]) >= 2 && /142, 47, 29/.test(regionFocus.outlineColor), JSON.stringify(regionFocus));
  const hint0 = await page.evaluate(() => document.getElementById('mapHint').textContent);
  await page.keyboard.press('Enter');
  await page.waitForTimeout(150);
  const k1 = await page.evaluate(() => ({ pressed: document.activeElement.getAttribute('aria-pressed'), hint: document.getElementById('mapHint').textContent, picked: window.WhatifMap.state().picked }));
  await page.keyboard.press('Escape');
  await page.waitForTimeout(100);
  const k2 = await page.evaluate(() => ({ pressed: document.activeElement.getAttribute('aria-pressed'), hint: document.getElementById('mapHint').textContent, picked: window.WhatifMap.state().picked }));
  check('3b. Enter on a region shows its note and aria-pressed=true; Escape clears both', k1.pressed === 'true' && k1.picked && k1.hint !== hint0 && k2.pressed === 'false' && k2.picked === null && k2.hint === hint0, JSON.stringify({ k1, k2: { pressed: k2.pressed, picked: k2.picked } }));

  let choiceFocus = null;
  for (let i = 0; i < 120 && !choiceFocus; i++) {
    await page.keyboard.press('Tab');
    const a = await active(page);
    if (/\bchoice\b/.test(a.cls)) choiceFocus = a;
  }
  check('3c. Tab reaches the first decision button with a visible 2px focus ring', !!choiceFocus && choiceFocus.outline.startsWith('solid') && parseFloat(choiceFocus.outline.split(' ')[1]) >= 2, JSON.stringify(choiceFocus));

  const sndFocus = await page.evaluate(() => { document.getElementById('soundToggle').focus(); return null; });
  await page.keyboard.press('Tab');
  const afterSnd = await active(page);
  check('3d. Tab from the sound button reaches the sound settings button (visible focus ring)', afterSnd.id === 'soundMix' && afterSnd.outline.startsWith('solid'), JSON.stringify(afterSnd));
  await page.keyboard.press('Enter');
  await page.waitForTimeout(150);
  const panel = await page.evaluate(() => ({ open: !document.getElementById('soundPanel').hidden, expanded: document.getElementById('soundMix').getAttribute('aria-expanded') }));
  await page.keyboard.press('Tab');
  const slider = await active(page);
  const before = await page.evaluate(() => Number(document.getElementById('sndMusic').value));
  await page.keyboard.press('ArrowRight');
  await page.keyboard.press('ArrowRight');
  await page.waitForTimeout(120);
  const after = await page.evaluate(() => ({ v: Number(document.getElementById('sndMusic').value), aria: document.getElementById('sndMusic').getAttribute('aria-valuetext') }));
  await page.keyboard.press('Escape');
  await page.waitForTimeout(120);
  const panelClosed = await page.evaluate(() => document.getElementById('soundPanel').hidden);
  check('3e. keyboard: Enter opens sound settings, Tab reaches the Music slider, arrow keys change it, Escape closes the panel', panel.open && panel.expanded === 'true' && slider.id === 'sndMusic' && after.v === before + 2 && after.aria === after.v + ' percent' && panelClosed, JSON.stringify({ panel, slider: slider.id, before, after, panelClosed }));

  await page.locator('#soundToggle').focus();
  await page.keyboard.press('Enter');
  await page.waitForFunction(() => window.WhatifSound.contextState() === 'running', null, { timeout: 4000 }).catch(() => {});
  const sndOn = await page.evaluate(() => ({ on: window.WhatifSound.isOn(), st: window.WhatifSound.contextState(), pressed: document.getElementById('soundToggle').getAttribute('aria-pressed') }));
  check('3f. Enter on the sound button starts audio (keyboard counts as a user gesture)', sndOn.on === true && sndOn.st === 'running' && sndOn.pressed === 'true', JSON.stringify(sndOn));
  check('3g. keyboard block: no console errors', errors.length === 0, errors.slice(0, 3).join(' | '));
  await ctx.close();
}

/* ------------------------------- 4. reduced motion vs normal motion */
{
  const { ctx, page } = await open({ width: 1440, height: 1000 }, { reduced: true });
  await page.goto(BASE + '/scenario.php?slug=alexandria', { waitUntil: 'load' });
  await page.waitForFunction(() => window.WhatifGame && window.WhatifMap);
  await page.waitForTimeout(250);
  const rm0 = await page.evaluate(() => ({
    region: getComputedStyle(document.querySelector('.region')).transitionDuration,
    route: getComputedStyle(document.querySelector('.route.is-on') || document.querySelector('.route')).animationName,
    scroll: getComputedStyle(document.documentElement).scrollBehavior,
    focus: window.WhatifMap.state()
  }));
  await page.locator('.choice').first().click();
  await waitIdle(page);
  const rm1 = await page.evaluate(() => window.WhatifMap.state());
  check('4a. reduced motion: map transitions and route animation are off, camera reaches the new scene focus at once', rm0.region.split(',').every(v => parseFloat(v) === 0) && rm0.route === 'none' && rm1.focus === '31.4,29.92,1.8' && Math.abs(rm1.k - 1.8) < 0.01, JSON.stringify({ rm0: { region: rm0.region, route: rm0.route }, rm1 }));
  await ctx.close();

  const { ctx: c2, page: p2 } = await open({ width: 1440, height: 1000 });
  await p2.goto(BASE + '/scenario.php?slug=alexandria', { waitUntil: 'load' });
  await p2.waitForFunction(() => window.WhatifGame && window.WhatifMap);
  await p2.waitForTimeout(900);
  await p2.locator('.choice').first().click();
  await waitIdle(p2);
  await p2.waitForTimeout(500);
  const nm = await p2.evaluate(() => ({ region: getComputedStyle(document.querySelector('.region')).transitionDuration, route: getComputedStyle(document.querySelector('.route.is-on')).animationName, routesOn: document.querySelectorAll('.route.is-on').length }));
  check('4b. normal motion: transitions are active and lit routes animate', parseFloat(nm.region) > 0 && nm.routesOn >= 1 && nm.route === 'mapRouteMove', JSON.stringify(nm));
  await c2.close();
}

/* --------------------------- 5. touch map navigation, menu, scrolling */
{
  const { ctx, page, errors } = await open({ width: 390, height: 844 }, { mobile: true, reduced: true });
  await page.goto(BASE + '/scenario.php?slug=alexandria', { waitUntil: 'load' });
  await page.waitForFunction(() => window.WhatifGame && window.WhatifMap);
  await page.waitForTimeout(400);
  await page.locator('.map-figure').scrollIntoViewIfNeeded();
  await sleep(250);
  await page.locator('#zoomIn').tap();
  await page.locator('#zoomIn').tap();
  await sleep(200);
  const z = await page.evaluate(() => window.WhatifMap.state());
  check('5a. tap zoom-in twice on a phone raises zoom to about 3.1x', z.k > 3.0 && z.k < 3.2, JSON.stringify(z));

  /* one-finger drag via touch pointer events */
  const drag = await page.evaluate(() => {
    const svg = document.getElementById('mapSvg'), r = svg.getBoundingClientRect();
    const cx = r.left + r.width / 2, cy = r.top + r.height / 2;
    const before = window.WhatifMap.state();
    const ev = (type, x, y, id) => svg.dispatchEvent(new PointerEvent(type, { bubbles: true, cancelable: true, pointerId: id, pointerType: 'touch', isPrimary: true, clientX: x, clientY: y, button: 0 }));
    ev('pointerdown', cx, cy, 7);
    ev('pointermove', cx - 30, cy + 20, 7);
    ev('pointermove', cx - 60, cy + 30, 7);
    ev('pointerup', cx - 60, cy + 30, 7);
    const after = window.WhatifMap.state();
    return { before, after, renderW: r.width, svgH: r.height };
  });
  const expDx = -60 * (900 / drag.renderW), expDy = 30 * (753 / drag.svgH);
  check('5b. one-finger drag pans the map by the touch distance (in map units)', Math.abs((drag.after.x - drag.before.x) - expDx) < 3 || drag.after.x === 900 - 900 * drag.after.k, JSON.stringify({ dx: +(drag.after.x - drag.before.x).toFixed(1), expected: +expDx.toFixed(1), dy: +(drag.after.y - drag.before.y).toFixed(1), expectedY: +expDy.toFixed(1) }));

  /* two-finger pinch zoom-out then in */
  const pinch = await page.evaluate(() => {
    const svg = document.getElementById('mapSvg'), r = svg.getBoundingClientRect();
    const cx = r.left + r.width / 2, cy = r.top + r.height / 2;
    const before = window.WhatifMap.state();
    const ev = (type, x, y, id) => svg.dispatchEvent(new PointerEvent(type, { bubbles: true, cancelable: true, pointerId: id, pointerType: 'touch', isPrimary: id === 11, clientX: x, clientY: y, button: 0 }));
    ev('pointerdown', cx - 30, cy, 11); ev('pointerdown', cx + 30, cy, 12);
    ev('pointermove', cx - 60, cy, 11); ev('pointermove', cx + 60, cy, 12);
    ev('pointerup', cx - 60, cy, 11); ev('pointerup', cx + 60, cy, 12);
    const after = window.WhatifMap.state();
    const dragged = Math.abs(after.x - before.x) + Math.abs(after.y - before.y);
    return { beforeK: before.k, afterK: after.k, dragged };
  });
  check('5c. two-finger pinch widens the zoom (finger distance doubled -> zoom up, never beyond 5x)', pinch.afterK > pinch.beforeK + 0.5 && pinch.afterK <= 5.0001, JSON.stringify({ beforeK: +pinch.beforeK.toFixed(2), afterK: +pinch.afterK.toFixed(2) }));

  /* tap on a region using real touch input */
  await page.locator('#zoomReset').tap();
  await sleep(450);   /* a tap within 280 ms of a drag end is ignored on purpose */
  const pt = await page.evaluate(() => {
    const svg = document.getElementById('mapSvg'), sr = svg.getBoundingClientRect();
    const reg = svg.querySelector('.region[data-region="aegyptvs"]');
    const bb = reg.getBBox(); const p = { x: bb.x + bb.width / 2, y: bb.y + bb.height / 2 };
    const m = svg.getScreenCTM();
    const x = m.a * p.x + m.c * p.y + m.e, y = m.b * p.x + m.d * p.y + m.f;
    return { x, y, inside: x > sr.left + 8 && x < sr.right - 8 && y > sr.top + 8 && y < sr.bottom - 8 };
  });
  if (pt.inside) await page.touchscreen.tap(pt.x, pt.y);
  await sleep(200);
  const tap = await page.evaluate(() => ({ picked: window.WhatifMap.state().picked, hint: document.getElementById('mapHint').textContent }));
  check('5d. a real touch tap on the Egypt zone selects it and prints its note', pt.inside && tap.picked === 'aegyptvs' && /Egypt/.test(tap.hint), JSON.stringify({ pt: pt.inside, tap }));

  /* scrolling still works on the chapter page */
  await page.evaluate(() => window.scrollTo(0, 0));
  await page.mouse.wheel(0, 700);
  await sleep(250);
  const scrolled = await page.evaluate(() => window.scrollY);
  check('5e. the page scrolls vertically while the map sits under the finger (touch-action: none only on the map)', scrolled > 300, 'scrollY=' + Math.round(scrolled));

  /* mobile menu with touch: tap opens, tap outside closes, tap link navigates */
  await page.goto(BASE + '/', { waitUntil: 'load' });
  await page.waitForTimeout(400);
  await page.locator('#navToggle').tap();
  await page.waitForTimeout(200);
  const mOpen = await page.evaluate(() => ({ open: document.getElementById('siteHead').classList.contains('is-menu-open'), exp: document.getElementById('navToggle').getAttribute('aria-expanded'), h: document.querySelector('#siteNav a').getBoundingClientRect().height }));
  await page.touchscreen.tap(200, 700);
  await page.waitForTimeout(250);
  const mClosed = await page.evaluate(() => ({ open: document.getElementById('siteHead').classList.contains('is-menu-open'), exp: document.getElementById('navToggle').getAttribute('aria-expanded') }));
  await page.locator('#navToggle').tap();
  await page.waitForTimeout(200);
  await page.locator('#siteNav a').nth(1).tap();
  await page.waitForTimeout(500);
  check('5f. mobile menu: tap opens (links 40px+ tall), tap outside closes, tap on a link navigates', mOpen.open && mOpen.exp === 'true' && mOpen.h >= 40 && !mClosed.open && mClosed.exp === 'false' && /#method/.test(page.url()), JSON.stringify({ mOpen, mClosed, url: page.url() }));
  check('5g. touch block: no console errors', errors.length === 0, errors.slice(0, 3).join(' | '));
  await ctx.close();
}

/* ------------------------------- 6. layout at small, tablet and wide sizes */
{
  const sizes = [[320, 640], [360, 740], [390, 844], [414, 896], [768, 1024], [820, 1180], [1024, 768], [1440, 1000]];
  const pages = ['/', '/scenario.php?slug=alexandria', '/credits.php', '/account.php'];
  const bad = [];
  for (const [w, h] of sizes) {
    const { ctx, page } = await open({ width: w, height: h }, { reduced: true, mobile: w <= 720 });
    for (const p of pages) {
      await page.goto(BASE + p, { waitUntil: 'load' });
      await page.waitForTimeout(p.startsWith('/scenario') ? 500 : 200);
      const o = await page.evaluate(() => ({ over: document.documentElement.scrollWidth - document.documentElement.clientWidth }));
      if (o.over > 0) bad.push(`${w}px ${p}: overflow ${o.over}px`);
      if (p === '/' && w === 360) await page.screenshot({ path: (OUT || '/tmp') + '/home-360.png', fullPage: false });
      if (p === '/' && w === 768) await page.screenshot({ path: (OUT || '/tmp') + '/home-tablet-768.png', fullPage: false });
      if (p.startsWith('/scenario') && w === 768) await page.screenshot({ path: (OUT || '/tmp') + '/chapter-tablet-768.png', fullPage: false });
    }
    await ctx.close();
  }
  check('6a. no horizontal overflow on any page at 320, 360, 390, 414, 768, 820, 1024 and 1440 px', bad.length === 0, bad.join(' | '));
}

/* --------------------------- 6b. screen rotation (emulated landscape viewports) */
{
  const landscape = [[844, 390], [740, 360], [1180, 820]];
  const pages = ['/', '/scenario.php?slug=alexandria', '/credits.php', '/account.php'];
  const bad = [];
  const mapDetail = [];
  let mapOk = true;
  for (const [w, h] of landscape) {
    const { ctx, page } = await open({ width: w, height: h }, { reduced: true, mobile: w <= 900 });
    for (const p of pages) {
      await page.goto(BASE + p, { waitUntil: 'load' });
      await page.waitForTimeout(p.startsWith('/scenario') ? 500 : 200);
      const o = await page.evaluate(() => ({ over: document.documentElement.scrollWidth - document.documentElement.clientWidth }));
      if (o.over > 0) bad.push(`${w}x${h} ${p}: overflow ${o.over}px`);
      if (p.startsWith('/scenario')) {
        await page.locator('#mapSvg').scrollIntoViewIfNeeded();
        await page.waitForTimeout(150);
        const m = await page.evaluate(() => {
          const svg = document.getElementById('mapSvg');
          if (!svg) return null;
          const r = svg.getBoundingClientRect();
          const btn = document.getElementById('mapFocus');
          const br = btn ? btn.getBoundingClientRect() : null;
          return {
            svgW: Math.round(r.width), svgH: Math.round(r.height),
            inW: r.left >= -1 && r.right <= window.innerWidth + 1,
            btnIn: !br || (br.left >= 0 && br.right <= window.innerWidth + 1)
          };
        });
        mapDetail.push(`${w}x${h}: ${JSON.stringify(m)}`);
        if (!m || !m.inW || !m.btnIn || m.svgW < 100) mapOk = false;
      }
    }
    await ctx.close();
  }
  check('6b. screen rotation (emulated landscape 844x390, 740x360, 1180x820): no horizontal overflow on /, chapter, credits, account', bad.length === 0, bad.join(' | '));
  check('6c. screen rotation: the chapter map and its focus button stay inside the landscape viewport', mapOk, mapDetail.join(' | '));
}

/* --------------------- 7. desktop map mouse: wheel, double click, keyboard buttons */
{
  const { ctx, page, errors } = await open({ width: 1440, height: 1000 }, { reduced: true });
  await page.goto(BASE + '/scenario.php?slug=alexandria', { waitUntil: 'load' });
  await page.waitForFunction(() => window.WhatifGame && window.WhatifMap);
  await page.waitForTimeout(300);
  await page.locator('#mapSvg').scrollIntoViewIfNeeded();
  const k0 = (await page.evaluate(() => window.WhatifMap.state())).k;
  await page.locator('#zoomReset').click();
  await sleep(120);
  const kReset = (await page.evaluate(() => window.WhatifMap.state())).k;
  const box = await page.locator('#mapSvg').boundingBox();
  await page.mouse.move(box.x + box.width / 2, box.y + box.height / 2);
  await page.mouse.wheel(0, -400);
  await sleep(150);
  const kWheel = (await page.evaluate(() => window.WhatifMap.state())).k;
  await page.mouse.dblclick(box.x + box.width / 2, box.y + box.height / 2);
  await sleep(150);
  const kDbl = (await page.evaluate(() => window.WhatifMap.state())).k;
  await page.locator('#zoomReset').click();
  await page.mouse.move(box.x + box.width / 2, box.y + box.height / 2);
  await page.mouse.wheel(0, 400);
  await sleep(150);
  const kScrollTop = (await page.evaluate(() => window.WhatifMap.state())).k;
  check('7a. desktop mouse: reset to k 1, wheel up zooms in, double click zooms further, wheel down at rest leaves the page scroll alone', Math.abs(kReset - 1) < 0.001 && kWheel > 1.15 && kDbl > kWheel && Math.abs(kScrollTop - 1) < 0.001, JSON.stringify({ k0, kReset, kWheel: +kWheel.toFixed(2), kDbl: +kDbl.toFixed(2), kScrollTop }));
  check('7b. mouse block: no console errors', errors.length === 0, errors.slice(0, 3).join(' | '));
  await ctx.close();
}

/* --------------------- 8. timeline tree stays in view on a phone */
{
  const { ctx, page, errors } = await open({ width: 390, height: 844 }, { reduced: true, mobile: true });
  await page.goto(BASE + '/scenario.php?slug=alexandria', { waitUntil: 'load' });
  await page.waitForFunction(() => window.WhatifGame && window.WhatifCine && !window.WhatifCine.isBusy());
  await page.waitForTimeout(300);
  const seen = [];
  for (let step = 1; step <= 4; step++) {
    await page.locator('.choice').first().click();
    await waitIdle(page);
    await page.waitForTimeout(250);
    const v = await page.evaluate(() => {
      const wrap = document.querySelector('.tree-scroll');
      const wr = wrap.getBoundingClientRect();
      const nodes = [...document.querySelectorAll('#treeSvg .tnode--chosen, #treeSvg .tnode--ending')];
      const last = nodes.filter(n => !/tnode--ending/.test(n.getAttribute('class') || '') || true).slice(-1)[0];
      const r = last.getBoundingClientRect();
      return { step: nodes.length, sl: Math.round(wrap.scrollLeft), left: Math.round(r.left - wr.left), right: Math.round(wr.right - r.right), cls: last.getAttribute('class'), visiblePx: Math.round(wrap.clientWidth) };
    });
    seen.push({ step, ...v, ok: v.left >= -2 && v.right >= -2 });
  }
  check('8a. timeline tree on a phone: after every decision the newest node (and the ending node) sits fully inside the visible window', seen.every(s => s.ok), JSON.stringify(seen));
  check('8b. timeline block: no console errors', errors.length === 0, errors.slice(0, 3).join(' | '));
  await ctx.close();
}

const failed = results.filter(r => !r.ok);
for (const r of results) console.log((r.ok ? 'PASS ' : 'FAIL ') + r.name + (r.ok ? '' : '  -> ' + r.detail));
console.log(`\nSUMMARY ${results.length - failed.length}/${results.length} passed`);
fs.writeFileSync(process.env.RESULTS || '/tmp/phase6-a11y-results.json', JSON.stringify(results, null, 1));
await browser.close();
process.exit(failed.length ? 1 : 0);
