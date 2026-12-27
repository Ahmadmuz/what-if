/* WHAT IF? — Phase 5 browser checks (QA workstream).
   Needs Playwright with Chromium. Not loaded by the site.

   Usage:
     BASE=http://127.0.0.1:8099 OUT=/tmp/shots node tools/qa/phase5-browser.mjs
   Checks: all 16 decision branches against a reference ending rule, the
   documented/imagined note, the thread-reaction line, map camera focus,
   mobile menu, narration/sound controls, layout overflow and console errors.
*/
import { chromium } from 'playwright';
import fs from 'node:fs';

const BASE = process.env.BASE || 'http://127.0.0.1:8099';
const OUT = process.env.OUT || '/tmp/shots5';
const STATIC = process.env.STATIC === '1';           /* set for the built _site export */
const PAGE_URL = STATIC ? BASE + '/scenario.html' : BASE + '/scenario.php?slug=alexandria';
/* Optional projection spot-check: the SVG's data-bbox/data-merc-top must agree
   with where a known city dot sits (Alexandria at 31.20 N, 29.92 E). */
fs.mkdirSync(OUT, { recursive: true });
const browser = await chromium.launch({ args: ['--no-sandbox', '--disable-gpu', '--disable-dev-shm-usage'] });
const results = [];
function check(name, ok, detail) { results.push({ name, ok: !!ok, detail: detail === undefined ? '' : String(detail) }); }

async function open(vp, opts = {}) {
  const ctx = await browser.newContext({ viewport: vp, reducedMotion: opts.reduced ? 'reduce' : 'no-preference' });
  const page = await ctx.newPage();
  const errors = [];
  page.on('console', m => { if (m.type() === 'error') errors.push('console: ' + m.text()); });
  page.on('pageerror', e => errors.push('pageerror: ' + e.message));
  page.on('response', r => { if (r.status() >= 400 && !/timeline\.php/.test(r.url())) errors.push('http ' + r.status() + ' ' + r.url()); });
  return { ctx, page, errors };
}
async function waitIdle(page) {
  await page.waitForFunction(() => window.WhatifCine && !window.WhatifCine.isBusy(), null, { timeout: 9000 });
  await page.waitForTimeout(140);
}

async function clippedLabels(page) {
  return page.evaluate(() => {
    const svg = document.getElementById('mapSvg'), sr = svg.getBoundingClientRect(), out = [];
    for (const g of document.querySelectorAll('#mapViewport .city, #mapViewport .map__realm, #mapViewport .place')) {
      if (getComputedStyle(g).display === 'none') continue;
      if (g.classList.contains('map__realm') && !g.classList.contains('is-on')) continue;
      if (g.classList.contains('place') && !svg.classList.contains('is-zoomed')) continue;
      for (const t of g.querySelectorAll('text')) {
        const r = t.getBoundingClientRect(); if (!r.width) continue;
        const overlaps = r.right > sr.left + 0.5 && r.left < sr.right - 0.5 && r.bottom > sr.top + 0.5 && r.top < sr.bottom - 0.5;
        if (!overlaps) continue;
        if (r.left < sr.left - 0.5 || r.right > sr.right + 0.5 || r.top < sr.top - 0.5 || r.bottom > sr.bottom + 0.5) out.push((g.getAttribute('data-city') || g.getAttribute('data-realm') || g.getAttribute('data-place') || '?') + ':' + t.textContent.trim());
      }
    }
    return out;
  });
}

/* Reference ending rule (mirrors scenario.js) */
const SCORE = { open: 2, seal: -1, guard: 1, harbour: 0, trade: 2, hide: 0, spread: 2, keep: 0 };
const ENDINGS = [
  { id: 'city-of-mind', min: 5, requires: ['open', 'spread'] },
  { id: 'fortress-of-scrolls', min: 0, requires: ['harbour', 'hide', 'keep'] },
  { id: 'quiet-workshop', min: 2, requires: ['keep'] },
  { id: 'long-ember', min: 2 },
  { id: 'silent-archive', min: -99 },
];
function refEnding(ids) {
  const k = ids.reduce((a, i) => a + SCORE[i], 0);
  for (const e of ENDINGS) {
    if (e.requires) {
      if (e.requires.every(r => ids.includes(r)) && k >= e.min) return { id: e.id, k };
      continue;
    }
    if (k >= e.min) return { id: e.id, k };
  }
  return { id: 'silent-archive', k };
}

/* ---------- A. all 16 branches (reduced motion) ---------- */
{
  const { ctx, page, errors } = await open({ width: 1440, height: 1000 }, { reduced: true });
  await page.goto(PAGE_URL, { waitUntil: 'load' });
  await page.waitForFunction(() => window.WhatifGame && window.WhatifMap);
  const mods = await page.evaluate(() => ({
    api: window.WHATIF_API === undefined ? 'undefined' : window.WHATIF_API,
    game: window.WhatifGame.version, cine: window.WhatifCine.ready(),
    voices: window.WhatifNarrator.voices().length, narrNote: document.querySelector('#narrNote').textContent,
    realityFirst: document.querySelectorAll('#storyBody .reality').length,
    realityCols: document.querySelectorAll('#storyBody .reality__col').length,
    becauseFirst: document.querySelectorAll('#storyBody .because').length,
    scaleSegs: document.querySelectorAll('#realmScale .realm-scale__seg').length,
    scaleCurrent: [...document.querySelectorAll('#realmScale .is-current')].map(e => e.getAttribute('data-start')),
    mapFocusBtn: !!document.querySelector('#mapFocus'),
    railLabel: (() => { const el = document.querySelector('.exp__rail-label'); return el ? { clipped: el.scrollWidth > el.clientWidth + 1, display: getComputedStyle(el).display } : null; })(),
  }));
  check('modules loaded (game v3, cine ready)', mods.game === 3 && mods.cine, JSON.stringify({ game: mods.game, cine: mods.cine }));
  if (STATIC) check('static export: WHATIF_API is null (no PHP endpoint is called)', mods.api === null, JSON.stringify(mods.api));
  else check('PHP mode: WHATIF_API points at api/timeline.php', typeof mods.api === 'string' && mods.api.includes('api/timeline.php'), JSON.stringify(mods.api));
  check('scene 1: reality note with 2 columns, no because line', mods.realityFirst === 1 && mods.realityCols === 2 && mods.becauseFirst === 0);
  check('realm scale: 14 segments, Ptolemaic (-305) current at 48 BC', mods.scaleSegs === 14 && mods.scaleCurrent.join(',') === '-305', mods.scaleCurrent.join(','));
  check('mapFocus button present', mods.mapFocusBtn);
  check('rail label not clipped at 1440', mods.railLabel && mods.railLabel.display !== 'none' && !mods.railLabel.clipped, JSON.stringify(mods.railLabel));
  check('narration message when zero voices are installed', mods.voices > 0 || /no installed speech voices/i.test(mods.narrNote), 'voices=' + mods.voices);
  await page.waitForTimeout(250);
  const f0 = await page.evaluate(() => window.WhatifMap.state());
  check('map camera focuses on Alexandria (k 1.8) at 48 BC', Math.abs(f0.k - 1.8) < 0.01 && f0.focus === '31.4,29.92,1.8', JSON.stringify(f0));
  const proj = await page.evaluate(() => {
    const svg = document.querySelector('#mapSvg');
    const dot = svg.querySelector('.city--alexandria .city__dot');
    const bb = svg.getAttribute('data-bbox').split(',').map(Number);
    const mercTop = parseFloat(svg.getAttribute('data-merc-top'));
    const scale = 900 / (bb[2] - bb[0]);
    const merc = (lat) => Math.log(Math.tan(Math.PI / 4 + lat * Math.PI / 360)) * 180 / Math.PI;
    return { dx: Math.abs(parseFloat(dot.getAttribute('cx')) - (29.92 - bb[0]) * scale), dy: Math.abs(parseFloat(dot.getAttribute('cy')) - (mercTop - merc(31.20)) * scale) };
  });
  check('map projection constants agree with the Alexandria city dot (< 0.6 map units)', proj.dx < 0.6 && proj.dy < 0.6, JSON.stringify(proj));
  await page.screenshot({ path: OUT + '/chapter-scene1.png', fullPage: false });

  const rows = [];
  for (let mask = 0; mask < 16; mask++) {
    await page.evaluate(() => { try { localStorage.clear(); } catch (e) {} });
    await page.reload({ waitUntil: 'load' });
    await page.waitForFunction(() => window.WhatifGame);
    const ids = [];
    let becauseOk = true, realityOk = true, becauseText = [];
    for (let i = 0; i < 4; i++) {
      if (i > 0) {
        const info = await page.evaluate(() => ({
          reality: document.querySelectorAll('#storyBody .reality').length,
          because: document.querySelectorAll('#storyBody .because').length,
          becauseText: document.querySelector('#storyBody .because .because__t')?.textContent || ''
        }));
        becauseText.push(info.becauseText);
        if (info.reality !== 1) realityOk = false;
        if (info.because !== 1) becauseOk = false;
      }
      const pos = (mask >> i) & 1;
      await page.locator('.choice').nth(pos).click();
      await waitIdle(page);
      const id = await page.evaluate(() => { const s = window.WhatifGame.state(); return s.choices[s.choices.length - 1]?.id; });
      ids.push(id);
    }
    const end = await page.evaluate(() => {
      const s = window.WhatifGame.state();
      return {
        id: s.endingId, k: s.knowledge,
        reality: document.querySelectorAll('#storyBody .reality').length,
        because: document.querySelectorAll('#storyBody .because').length,
        echoes: document.querySelectorAll('.echo').length, dlog: document.querySelectorAll('.dlog__item').length,
        tree: document.querySelectorAll('.tnode--chosen').length, meter: document.querySelector('#meterVal').textContent,
        endingNodes: document.querySelectorAll('.tnode--ending').length,
        scaleCurrent: [...document.querySelectorAll('#realmScale .is-current')].map(e => e.getAttribute('data-start')).join(','),
        kicker: document.querySelector('.ending__kicker')?.textContent || '',
        text: (document.querySelector('#storyTitle')?.textContent || '') + ' | ' + (document.querySelector('#choices .ending')?.innerText.replace(/\s+/g, ' ').slice(0, 120) || ''),
        focus: window.WhatifMap.state(),
      };
    });
    const ref = refEnding(ids);
    const pv = await page.evaluate((ids) => window.WhatifGame.preview(ids), ids);
    rows.push({ mask, ids, game: end.id, ref: ref.id, k: end.k, refK: ref.k, pv: pv.endingId, becauseOk, realityOk, becauseText, end });
  }
  check('all 16 branches match the reference ending rule (UI, state, preview)', rows.every(r => r.game === r.ref && r.k === r.refK && r.pv === r.ref), rows.filter(r => r.game !== r.ref).map(r => r.mask).join(','));
  check('every branch: 4 echoes, 4 log rows, 4 tree nodes, 1 ending node', rows.every(r => r.end.echoes === 4 && r.end.dlog === 4 && r.end.tree === 4 && r.end.endingNodes === 1));
  check('every scene 2-4 shows exactly one because line and one reality note', rows.every(r => r.becauseOk && r.realityOk));
  check('every ending: reality note shown, no because line, camera back at overview, Modern Egypt (1914) current', rows.every(r => r.end.reality === 1 && r.end.because === 0 && Math.abs(r.end.focus.k - 1) < 0.001 && r.end.scaleCurrent === '1914'), JSON.stringify(rows[0].end.focus));
  const counts = {};
  rows.forEach(r => { counts[r.game] = (counts[r.game] || 0) + 1; });
  check('five endings reachable', Object.keys(counts).length === 5, JSON.stringify(counts));
  const m8 = rows.find(r => r.mask === 8);
  check('mask 8 (open>guard>trade>keep) -> The Quiet Workshop (old contradiction fixed)', m8.game === 'quiet-workshop' && /^The Quiet Workshop/.test(m8.end.text), m8.end.text);
  const m14 = rows.find(r => r.mask === 14);
  check('mask 14 (open>harbour>hide>keep) -> The Fortress of the Scrolls', m14.game === 'fortress-of-scrolls' && /^The Fortress of the Scrolls/.test(m14.end.text), m14.end.text);
  const m0 = rows.find(r => r.mask === 0);
  check('mask 0 (open>guard>trade>spread) -> The City of the Mind', m0.game === 'city-of-mind' && /^The City of the Mind/.test(m0.end.text), m0.end.text);
  check('zero console errors across branches', errors.length === 0, errors.slice(0, 3).join(' | '));
  fs.writeFileSync('/tmp/phase5-branches.json', JSON.stringify(rows, null, 1));
  console.log('ENDING COUNTS', JSON.stringify(counts));
  await ctx.close();
}

/* ---------- B. desktop interactions ---------- */
{
  const { ctx, page, errors } = await open({ width: 1440, height: 1000 });
  await page.goto(PAGE_URL, { waitUntil: 'load' });
  await page.waitForFunction(() => window.WhatifGame && window.WhatifMap);
  await page.locator('#soundToggle').click();
  await page.waitForTimeout(500);
  const s1 = await page.evaluate(() => ({ on: window.WhatifSound.isOn(), st: window.WhatifSound.contextState() }));
  check('sound turns on after a click (context running)', s1.on && s1.st === 'running', JSON.stringify(s1));
  await page.locator('.choice').first().click();
  await waitIdle(page);
  await page.waitForTimeout(750);
  const scene2 = await page.evaluate(() => ({
    because: document.querySelector('.because__t')?.textContent || '',
    reality: document.querySelectorAll('.reality').length,
    map: window.WhatifMap.state(),
    sound: { on: window.WhatifSound.isOn(), st: window.WhatifSound.contextState() },
    periodCurrent: [...document.querySelectorAll('.period.is-current')].map(e => e.getAttribute('data-start')).join(','),
  }));
  check('scene 2 reacts to "open" with a because line', /opened the gates in 48 BC/.test(scene2.because), scene2.because);
  check('map focus follows scene 2 (Alexandria, k 1.8)', Math.abs(scene2.map.k - 1.8) < 0.01, JSON.stringify(scene2.map));
  check('sound still on and running after the mood crossfade', scene2.sound.on && scene2.sound.st === 'running', JSON.stringify(scene2.sound));
  check('map 415 AD at 1440: no partially cut city, realm or place label', (await clippedLabels(page)).length === 0, (await clippedLabels(page)).join(' | '));
  check('period strip marks Eastern Roman (395) at 415 AD', scene2.periodCurrent === '395', scene2.periodCurrent);
  await page.screenshot({ path: OUT + '/chapter-scene2-because.png', fullPage: false });
  await page.screenshot({ path: OUT + '/chapter-scene2-because-full.png', fullPage: true });
  await page.locator('#mapFocus').click();
  await page.waitForTimeout(700);
  const f = await page.evaluate(() => window.WhatifMap.state());
  check('Alexandria focus button zooms to k 3.2', Math.abs(f.k - 3.2) < 0.02, JSON.stringify(f));
  await page.screenshot({ path: OUT + '/chapter-map-focus.png', fullPage: false });
  await page.locator('#zoomReset').click();
  const r = await page.evaluate(() => window.WhatifMap.state());
  check('map reset returns to k 1', Math.abs(r.k - 1) < 0.001, JSON.stringify(r));
  await page.locator('.period').nth(11).click();
  const sel = await page.evaluate(() => ({ info: document.querySelector('#realmInfo').textContent.slice(0, 30), seg: document.querySelector('#realmScale .is-selected')?.getAttribute('data-start') || '' }));
  check('selecting a period highlights its to-scale segment and prints its note', sel.seg === '1250' && /Mamluk/.test(sel.info), JSON.stringify(sel));
  await page.locator('#narrOn').check({ force: true });
  await page.waitForTimeout(900);
  const n = await page.evaluate(() => ({ on: window.WhatifNarrator.enabled(), controls: !document.querySelector('#narrControls').hidden, note: document.querySelector('#narrNote').textContent }));
  check('narration switch shows controls and stores the preference', n.on && n.controls, JSON.stringify({ on: n.on }));
  check('narration note explains device voice or missing voices', /device|no installed speech voices/i.test(n.note), n.note.slice(0, 80));
  await page.locator('#narrOn').uncheck({ force: true });
  await page.locator('#soundToggle').click();
  await page.locator('.choice').first().click(); await waitIdle(page);
  await page.waitForTimeout(750);
  const m642 = await page.evaluate(() => window.WhatifMap.state());
  check('scene 3 map focus (642 AD, k 1.85)', Math.abs(m642.k - 1.85) < 0.01 && (m642.focus || '').startsWith('31.7,29.8'), JSON.stringify(m642));
  check('map 642 AD at 1440: no partially cut city, realm or place label (Cyrene, Athens included)', (await clippedLabels(page)).length === 0, (await clippedLabels(page)).join(' | '));
  await page.screenshot({ path: OUT + '/chapter-scene3.png', fullPage: false });
  await page.locator('.choice').first().click(); await waitIdle(page);
  await page.waitForTimeout(850);
  const m = await page.evaluate(() => window.WhatifMap.state());
  check('scene 4 map camera frames Venice and the Levant together (1486, k 1.3)', Math.abs(m.k - 1.3) < 0.01 && (m.focus || '').startsWith('37.6,25.4'), JSON.stringify(m));
  const cut1486 = await clippedLabels(page);
  const seen1486 = await page.evaluate(() => {
    const svg = document.getElementById('mapSvg'), sr = svg.getBoundingClientRect();
    const ids = ['antioch', 'damascus', 'jerusalem', 'venice', 'rome', 'athens', 'constantinople', 'alexandria'];
    const res = {};
    for (const id of ids) {
      const t = svg.querySelector('.city--' + id + ' text');
      if (!t) { res[id] = 'missing'; continue; }
      const r = t.getBoundingClientRect();
      res[id] = (getComputedStyle(t.closest('.city')).display === 'none') ? 'hidden' : (r.left >= sr.left && r.right <= sr.right && r.top >= sr.top && r.bottom <= sr.bottom);
    }
    return res;
  });
  check('map 1486 at 1440: Antioch, Damascus, Jerusalem, Venice, Rome, Athens, Constantinople, Alexandria labels all inside the frame', cut1486.length === 0 && Object.values(seen1486).every(v => v === true), JSON.stringify({ cut1486, seen1486 }));
  await page.screenshot({ path: OUT + '/chapter-scene4-venice.png', fullPage: false });
  await page.locator('.choice').first().click(); await waitIdle(page);
  await page.waitForTimeout(850);
  const e = await page.evaluate(() => ({ map: window.WhatifMap.state(), overflow: document.documentElement.scrollWidth - document.documentElement.clientWidth, kicker: document.querySelector('.ending__kicker')?.textContent || '', echoes: document.querySelectorAll('.echo').length, reality: document.querySelectorAll('.reality').length }));
  check('ending: overview camera, no overflow, echoes and reality note present', Math.abs(e.map.k - 1) < 0.001 && e.overflow === 0 && e.reality === 1 && /Ending I/.test(e.kicker), JSON.stringify(e));
  await page.screenshot({ path: OUT + '/ending-city-of-mind.png', fullPage: false });
  await page.screenshot({ path: OUT + '/ending-city-of-mind-full.png', fullPage: true });
  check('desktop console errors 0', errors.length === 0, errors.slice(0, 3).join(' | '));
  await ctx.close();
}

/* ---------- C. mobile ---------- */
{
  const { ctx, page, errors } = await open({ width: 390, height: 844 });
  await page.goto(STATIC ? BASE + '/index.html' : BASE + '/', { waitUntil: 'load' });
  await page.waitForTimeout(400);
  const nav0 = await page.evaluate(() => ({ btn: getComputedStyle(document.querySelector('#navToggle')).display, nav: getComputedStyle(document.querySelector('#siteNav')).display }));
  await page.locator('#navToggle').click();
  await page.waitForTimeout(150);
  const nav1 = await page.evaluate(() => ({ nav: getComputedStyle(document.querySelector('#siteNav')).display, exp: document.querySelector('#navToggle').getAttribute('aria-expanded'), links: [...document.querySelectorAll('#siteNav a')].map(a => a.textContent.trim() + '|' + Math.round(a.getBoundingClientRect().height)), overflow: document.documentElement.scrollWidth - document.documentElement.clientWidth }));
  await page.screenshot({ path: OUT + '/home-mobile-menu.png', fullPage: false });
  await page.keyboard.press('Escape');
  const nav2 = await page.evaluate(() => ({ nav: getComputedStyle(document.querySelector('#siteNav')).display, exp: document.querySelector('#navToggle').getAttribute('aria-expanded') }));
  const navCount = STATIC ? 3 : 5;   /* full site adds Leaderboard and Account */
  check('mobile: menu opens with all links, Escape closes it', nav0.btn !== 'none' && nav0.nav === 'none' && nav1.nav === 'flex' && nav1.exp === 'true' && nav1.links.length === navCount && nav2.nav === 'none' && nav2.exp === 'false', JSON.stringify({ nav0, nav1: { nav: nav1.nav, links: nav1.links }, nav2 }));
  check('mobile menu causes no horizontal overflow', nav1.overflow === 0, 'overflow=' + nav1.overflow);
  await page.locator('#navToggle').click();
  await page.locator('#siteNav a[href^="credits."]').click();
  await page.waitForTimeout(400);
  check('mobile menu link opens the credits page', /credits\.(php|html)/.test(page.url()), page.url());

  await page.goto(PAGE_URL, { waitUntil: 'load' });
  await page.waitForFunction(() => window.WhatifGame && window.WhatifMap);
  await page.waitForTimeout(500);
  const mo = await page.evaluate(() => ({ overflow: document.documentElement.scrollWidth - document.documentElement.clientWidth, btn: getComputedStyle(document.querySelector('#navToggle')).display, focusBtn: document.querySelector('#mapFocus')?.getBoundingClientRect().width, scale: document.querySelector('#realmScale')?.getBoundingClientRect().width, cols: getComputedStyle(document.querySelector('.reality__cols')).gridTemplateColumns }));
  await page.screenshot({ path: OUT + '/chapter-mobile.png', fullPage: false });
  check('mobile chapter: no overflow, menu available, reality single column, map buttons 40px+', mo.overflow === 0 && mo.btn !== 'none' && mo.focusBtn >= 40 && !/ /.test(mo.cols.trim()), JSON.stringify(mo));
  await page.locator('.choice').first().click();
  await waitIdle(page);
  await page.waitForTimeout(750);
  const mo2 = await page.evaluate(() => ({ overflow: document.documentElement.scrollWidth - document.documentElement.clientWidth, because: !!document.querySelector('.because'), focus: window.WhatifMap.state() }));
  check('mobile scene 2: because line, map focus, no overflow', mo2.because && mo2.overflow === 0 && Math.abs(mo2.focus.k - 1.8) < 0.01, JSON.stringify(mo2));
  await page.evaluate(() => document.querySelector('.because')?.scrollIntoView({ block: 'center' }));
  await page.waitForTimeout(200);
  await page.screenshot({ path: OUT + '/chapter-mobile-because.png', fullPage: false });
  check('mobile console errors 0', errors.length === 0, errors.slice(0, 3).join(' | '));
  await ctx.close();
}

/* ---------- C2. map label clipping on phones and tablets, every scene ---------- */
{
  for (const vp of [{ width: 390, height: 844 }, { width: 360, height: 740 }, { width: 768, height: 1024 }]) {
    const { ctx, page, errors } = await open(vp, { reduced: true });
    await page.goto(PAGE_URL, { waitUntil: 'load' });
    await page.waitForFunction(() => window.WhatifGame && window.WhatifMap);
    const per = [];
    for (let i = 0; i < 5; i++) {
      await page.waitForTimeout(200);
      per.push(await clippedLabels(page));
      if (i < 4) { await page.locator('.choice').first().click(); await waitIdle(page); }
    }
    check('map ' + vp.width + 'px: no partially cut city, realm or place label on any of the 5 views', per.every(a => a.length === 0) && errors.length === 0, JSON.stringify({ per, errors: errors.slice(0, 2) }));
    if (vp.width === 390) {
      await page.evaluate(() => { try { localStorage.clear(); } catch (e) {} });
      await page.reload({ waitUntil: 'load' });
      await page.waitForFunction(() => window.WhatifGame && window.WhatifMap);
      for (let i = 0; i < 3; i++) { await page.locator('.choice').first().click(); await waitIdle(page); }
      await page.waitForTimeout(500);
      await page.screenshot({ path: OUT + '/chapter-scene4-mobile.png', fullPage: false });
      await page.evaluate(() => { window.scrollTo(0, 0); });
      await page.screenshot({ path: OUT + '/chapter-scene4-mobile-full.png', fullPage: true });
    }
    await ctx.close();
  }
}

/* ---------- D. home, credits, account, 404 ---------- */
{
  const { ctx, page, errors } = await open({ width: 1440, height: 1000 });
  const pages = STATIC
    ? [['/index.html', 'Five timelines', 200], ['/credits.html', 'Phase 5', 200], ['/404.html', 'scriptorium', 200]]
    : [['/', 'Five timelines', 200], ['/credits.php', 'Phase 5', 200], ['/account.php', 'database', 200], ['/scenario.php?slug=nope', 'scriptorium', 404]];
  for (const [p, expect, code] of pages) {
    const before = errors.length;
    const resp = await page.goto(BASE + p, { waitUntil: 'load' });
    const html = await page.content();
    check('page ' + p + ' loads with expected content', resp.status() === code && html.includes(expect), 'status=' + resp.status());
    if (code === 404) errors.splice(before);   /* a 404 page logs its own status by design */
  }
  check('page console errors 0', errors.length === 0, errors.slice(0, 3).join(' | '));
  await ctx.close();
}

const failed = results.filter(r => !r.ok);
for (const r of results) console.log((r.ok ? 'PASS ' : 'FAIL ') + r.name + (r.ok ? '' : '  -> ' + r.detail));
console.log(`\nSUMMARY ${results.length - failed.length}/${results.length} passed`);
fs.writeFileSync(process.env.RESULTS || '/tmp/phase5-results.json', JSON.stringify(results, null, 1));
await browser.close();
process.exit(failed.length ? 1 : 0);
