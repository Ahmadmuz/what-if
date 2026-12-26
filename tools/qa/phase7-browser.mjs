/* WHAT IF? — Phase 7 browser checks: visuals, turning-point marker, threads,
   save and resume, legacy migration, mobile layout, static mode.
 *
 *   BASE=http://127.0.0.1:8095 node tools/qa/phase7-browser.mjs        (PHP, no DB)
 *   STATIC=1 BASE=http://127.0.0.1:8098 node tools/qa/phase7-browser.mjs (_site export)
 *
 * Run from a folder that has Playwright installed. Not loaded by the site.
 */
import { chromium } from 'playwright';

const BASE = process.env.BASE || 'http://127.0.0.1:8095';
const STATIC = process.env.STATIC === '1';
const URL = STATIC ? BASE + '/scenario.html' : BASE + '/scenario.php?slug=alexandria';
const results = [];
function check(name, ok, detail) { results.push({ name, ok: !!ok, detail: detail === undefined ? '' : String(detail) }); }

const browser = await chromium.launch({ args: ['--no-sandbox', '--disable-gpu', '--disable-dev-shm-usage'] });

async function open(vp, opts = {}) {
  const ctx = await browser.newContext({ viewport: vp, reducedMotion: opts.reduced ? 'reduce' : 'no-preference', isMobile: !!opts.isMobile, hasTouch: !!opts.hasTouch });
  const page = await ctx.newPage();
  const errors = [];
  const phpCalls = [];
  page.on('console', m => { if (m.type() === 'error') errors.push('console: ' + m.text()); });
  page.on('pageerror', e => errors.push('pageerror: ' + e.message));
  page.on('request', r => { if (/\.php(\?|$)/.test(r.url())) phpCalls.push(r.url().replace(BASE, '')); });
  page.on('response', r => { if (r.status() >= 400) errors.push('http ' + r.status() + ' ' + r.url().replace(BASE, '')); });
  return { ctx, page, errors, phpCalls };
}
async function idle(page) {
  await page.waitForFunction(() => window.WhatifCine && !window.WhatifCine.isBusy(), null, { timeout: 9000 });
  await page.waitForTimeout(150);
}
async function pick(page, pos) {
  await page.locator('.choice').nth(pos).click();
  await idle(page);
}
async function fresh(page) {
  await page.goto(URL, { waitUntil: 'load' });
  await page.waitForFunction(() => window.WhatifGame && window.WhatifTimeline);
  await page.evaluate(() => { try { localStorage.clear(); } catch (e) {} });
  await page.reload({ waitUntil: 'load' });
  await page.waitForFunction(() => window.WhatifGame && window.WhatifTimeline);
  await page.waitForTimeout(200);
}

try {
  /* ---------------- Desktop: visuals and mandatory marker ---------------- */
  const d = await open({ width: 1280, height: 900 });
  const page = d.page;
  await fresh(page);

  const era = await page.evaluate(() => [...document.querySelectorAll('#eraRuler .era')].map(li => ({
    num: li.querySelector('.era__num').textContent.trim(),
    title: li.querySelector('.era__title').textContent.trim(),
    span: li.querySelector('.era__span').textContent.trim(),
    state: li.querySelector('.era__state').textContent.trim(),
    current: li.classList.contains('is-current')
  })));
  check('era ruler shows 6 eras and the finale', era.length === 7 && era[6].num === 'Finale', era.map(e => e.num).join(','));
  check('era I is current and live', era[0].current && era[0].state === 'Live');
  check('all six eras are live', era.slice(0, 6).every(e => e.state === 'Live'), era.map(e => e.num + ':' + e.state).join(' | '));
  check('the finale is live in the ruler and names its three endings', era[6] && era[6].state === 'Live' && /three endings/i.test(era[6].span) && /Last Choice/.test(era[6].title), JSON.stringify(era[6]));
  check('no era is outlined for a later phase', era.every(e => !/Outlined|preparation/i.test(e.state)));
  const eraIText = await page.locator('#eraRuler .era').first().innerText();
  check('era I shows its span 48 BC to 400 AD', /48 BC\s*–\s*400 AD/.test(eraIText), eraIText.replace(/\n/g, ' | '));

  check('turning point badge is shown on a chapter decision', await page.locator('#storyTurning').isVisible() && (await page.locator('#storyTurning').textContent()).trim() === 'Turning point');
  check('turning point note is shown', await page.locator('#turningNote').isVisible() && /cannot be skipped|Make a choice to continue/i.test(await page.locator('#turningNote').textContent()));

  /* Every one of the 8 decisions has its own picture, loaded and sized. */
  const seen = new Set();
  const choiceInfo = [];
  for (let i = 0; i < 4; i++) {
    const info = await page.evaluate(async () => {
      const out = [];
      for (const b of document.querySelectorAll('.choice')) {
        const im = b.querySelector('.choice__img');
        if (!im) { out.push({ ok: false }); continue; }
        if (!im.complete) await new Promise(r => { im.onload = r; im.onerror = r; setTimeout(r, 3000); });
        const r = im.getBoundingClientRect();
        out.push({
          ok: im.naturalWidth > 0, src: im.getAttribute('src'), srcset: im.getAttribute('srcset') || '',
          alt: im.getAttribute('alt') || '', w: im.getAttribute('width'), h: im.getAttribute('height'),
          shownW: Math.round(r.width), shownH: Math.round(r.height),
          cap: (b.querySelector('.choice__cap')?.textContent || '').trim(),
          visualClass: b.classList.contains('choice--visual'),
          label: b.querySelector('.choice__label')?.textContent.trim() || ''
        });
      }
      return out;
    });
    choiceInfo.push(...info);
    await pick(page, i === 3 ? 0 : (i % 2));
  }
  check('each decision shows two choice pictures', choiceInfo.length === 8 && choiceInfo.every(c => c.ok), JSON.stringify(choiceInfo.map(c => [c.ok, c.src])));
  check('all 8 choice pictures are different', new Set(choiceInfo.map(c => c.src)).size === 8, choiceInfo.map(c => c.src).join(' | '));
  check('choice pictures carry srcset, alt, width and height', choiceInfo.every(c => c.ok && c.srcset.length > 10 && (/480w/.test(c.srcset) || /\.svg$/.test(c.src)) && c.alt.length > 10 && Number(c.w) > 0 && Number(c.h) > 0), JSON.stringify(choiceInfo.map(c => [c.src, c.srcset.slice(0, 40)])));
  check('choice pictures are visible on desktop', choiceInfo.every(c => c.shownW >= 100 && c.shownH >= 70), JSON.stringify(choiceInfo.map(c => [c.shownW, c.shownH])));
  check('custom diagrams are captioned as diagrams', choiceInfo.filter(c => /Diagram/.test(c.cap) && !/Byzantine|Roman cistern|printed|Venice|Ratdolt/i.test(c.cap)).length >= 4, choiceInfo.map(c => c.cap).join(' | '));
  check('real paintings state their date or maker', choiceInfo.some(c => /1648/.test(c.cap)) && choiceInfo.some(c => /1509/.test(c.cap)) && choiceInfo.some(c => /1768/.test(c.cap)) && choiceInfo.some(c => /1482/.test(c.cap)));

  /* ---------------- Threads, endings, replay, resume ---------------- */
  const st = await page.evaluate(() => ({
    state: window.WhatifGame.state(), thread: window.WhatifGame.thread(), threads: window.WhatifGame.threads().length,
    turningHidden: document.getElementById('storyTurning').hidden,
    contHidden: document.getElementById('threadContinue').hidden,
    contText: document.getElementById('threadContinue').textContent.trim(),
    note: document.getElementById('threadsNote').textContent,
    panelHidden: document.getElementById('threadsPanel').hidden,
    listCount: document.querySelectorAll('#threadsList .thread').length,
    eraNow: document.querySelector('#eraRuler .era.is-current .era__num')?.textContent.trim()
  }));
  check('finishing Chapter I ends the thread on the same ending as the old flow', st.thread && st.thread.status === 'ended' && st.thread.endingId === st.state.endingId, JSON.stringify([st.thread && st.thread.endingId, st.state.endingId]));
  check('ending seeds Era II facts in the thread', st.thread && Object.keys(st.thread.facts).some(k => k.startsWith('library.')));
  check('turning marker is hidden on the ending screen', st.turningHidden === true);
  check('saved threads panel appears with one thread', st.panelHidden === false && st.listCount === 1 && st.threads === 1);
  check('Continue button is shown after Chapter I because Era I has authored scenes', st.contHidden === false && /Era I/.test(st.contText) && /The Ancient World/.test(st.contText), st.contText);
  check('thread note says the thread is saved in this browser', /Saved in this browser/i.test(st.note), st.note);

  /* Replay starts a new thread and keeps the finished one. */
  await page.locator('[data-action="replay"]').click();
  await idle(page);
  const afterReplay = await page.evaluate(() => ({ threads: window.WhatifGame.threads(), state: window.WhatifGame.state(), list: document.querySelectorAll('#threadsList .thread').length }));
  check('Replay keeps the old thread and starts a second one', afterReplay.threads.length === 2 && afterReplay.list === 2 && afterReplay.state.choices.length === 0);
  const endedId = st.thread.id;
  check('the finished thread still holds its ending', afterReplay.threads.some(t => t.id === endedId && t.status === 'ended'));

  await pick(page, 0);
  await pick(page, 1);
  check('the new thread saves after two decisions', await page.evaluate(() => window.WhatifGame.thread().decisions['alex-48'] && window.WhatifGame.thread().decisions['alex-415']));

  /* Reload: the active thread resumes. */
  await page.reload({ waitUntil: 'load' });
  await page.waitForFunction(() => window.WhatifGame && window.WhatifTimeline);
  await page.waitForTimeout(250);
  const resumed = await page.evaluate(() => ({
    st: window.WhatifGame.state(), t: window.WhatifGame.thread(), v1: JSON.parse(localStorage.getItem('whatif.timeline.alexandria.v1') || 'null'),
    threads: window.WhatifGame.threads().length
  }));
  check('reload resumes the active thread at the same scene', resumed.st.choices.length === 2 && resumed.t && resumed.t.sceneId === 'alex-642' && resumed.st.endingId === null);
  check('the old v1 key is still written', resumed.v1 && resumed.v1.v === 2 && Array.isArray(resumed.v1.ids) && resumed.v1.ids.length === 2);
  check('both threads are still listed after reload', resumed.threads === 2);

  /* Resume the finished thread from the list. */
  await page.locator('#threadsList .thread').filter({ hasText: 'The City of the Mind' }).first().click();
  await idle(page);
  const backToOld = await page.evaluate(() => ({ st: window.WhatifGame.state(), t: window.WhatifGame.thread() }));
  check('selecting a saved thread restores its ending and choices', backToOld.t.id === endedId && backToOld.st.choices.length === 4 && backToOld.st.endingId === 'city-of-mind');

  /* Delete the other (non-active) thread. */
  const beforeDel = await page.evaluate(() => ({ n: window.WhatifGame.threads().length, active: window.WhatifGame.thread().id }));
  await page.locator('#threadsList .thread__del').first().click();
  await page.waitForTimeout(150);
  const afterDel = await page.evaluate(() => ({ n: window.WhatifGame.threads().length, active: window.WhatifGame.thread().id }));
  check('a non-active thread can be deleted without touching the active one', afterDel.n === beforeDel.n - 1 && afterDel.active === beforeDel.active, JSON.stringify([beforeDel, afterDel]));
  check('no console or page errors on the main flow', d.errors.length === 0, d.errors.slice(0, 3).join(' | '));
  const apiCalls = d.phpCalls.filter(u => u.startsWith('/api/'));
  check('no thread API request went out while signed out', apiCalls.every(u => u.startsWith('/api/timeline.php') || u.startsWith('/api/auth.php')), apiCalls.join(','));
  await d.ctx.close();

  /* ---------------- Old save migrated on load ---------------- */
  const m = await open({ width: 1280, height: 900 }, { reduced: true });
  await m.page.goto(URL, { waitUntil: 'load' });
  await m.page.waitForFunction(() => window.WhatifGame && window.WhatifTimeline);
  await m.page.evaluate(() => {
    localStorage.clear();
    localStorage.setItem('whatif.timeline.alexandria.v1', JSON.stringify({ v: 2, ids: ['open', 'guard', 'trade', 'spread'] }));
  });
  await m.page.reload({ waitUntil: 'load' });
  await m.page.waitForFunction(() => window.WhatifGame && window.WhatifTimeline);
  await m.page.waitForTimeout(250);
  const mig = await m.page.evaluate(() => ({ st: window.WhatifGame.state(), t: window.WhatifGame.thread(), threads: window.WhatifGame.threads().length }));
  check('an old v1 save loads with no loss', mig.st.choices.length === 4 && mig.st.endingId === 'city-of-mind' && mig.st.knowledge === 7, JSON.stringify(mig.st));
  check('an old v1 save creates one migrated thread with the same ending', mig.threads === 1 && mig.t && mig.t.status === 'ended' && mig.t.endingId === 'city-of-mind');
  await m.ctx.close();

  /* ---------------- Corrupt save and the 12-thread cap ---------------- */
  const c = await open({ width: 1280, height: 900 }, { reduced: true });
  await c.page.goto(URL, { waitUntil: 'load' });
  await c.page.waitForFunction(() => window.WhatifGame && window.WhatifTimeline);
  await c.page.evaluate(() => {
    localStorage.clear();
    localStorage.setItem('whatif.threads.v1', JSON.stringify({ v: 1, active: 't-broken-0001', ids: ['t-broken-0001'] }));
    localStorage.setItem('whatif.thread.t-broken-0001', '{"v":2,"id":"t-broken-0001","facts":{"made.up":true}}');
  });
  await c.page.reload({ waitUntil: 'load' });
  await c.page.waitForFunction(() => window.WhatifGame && window.WhatifTimeline);
  await c.page.waitForTimeout(200);
  check('a corrupt saved thread is ignored and the page still works', await c.page.locator('.choice').count() === 2 && c.errors.length === 0, c.errors.join(' | '));
  await c.page.evaluate(() => {
    const TL = window.WhatifTimeline, P = window.WHATIF_TIMELINE;
    localStorage.clear();
    const ids = [];
    for (let i = 0; i < 12; i++) {
      const t = TL.create(P, { name: 'Cap ' + i, id: 't-cap-' + String(100000 + i) });
      localStorage.setItem('whatif.thread.' + t.id, TL.serialize(t));
      ids.push(t.id);
    }
    localStorage.setItem('whatif.threads.v1', JSON.stringify({ v: 1, active: ids[0], ids }));
  });
  await c.page.reload({ waitUntil: 'load' });
  await c.page.waitForFunction(() => window.WhatifGame && window.WhatifTimeline);
  await c.page.waitForTimeout(200);
  check('12 saved threads are listed', await c.page.locator('#threadsList .thread').count() === 12);
  await c.page.locator('#threadNew').click();
  await c.page.waitForTimeout(600);
  check('a 13th thread is refused in the browser with a clear note', await c.page.evaluate(() => window.WhatifGame.threads().length === 12) && /You have 12 saved threads/.test(await c.page.locator('#threadsNote').innerText()), await c.page.locator('#threadsNote').innerText());
  await c.ctx.close();

  /* ---------------- Mobile: visuals fit and nothing overflows ---------------- */
  const mob = await open({ width: 390, height: 844, isMobile: true, hasTouch: true }, { reduced: true });
  await fresh(mob.page);
  const mInfo = await mob.page.evaluate(async () => {
    const imgs = [...document.querySelectorAll('.choice__img')];
    for (const im of imgs) if (!im.complete) await new Promise(r => { im.onload = r; im.onerror = r; setTimeout(r, 3000); });
    return {
      overflow: document.documentElement.scrollWidth - window.innerWidth,
      imgs: imgs.map(im => { const r = im.getBoundingClientRect(); return [Math.round(r.width), Math.round(r.height), im.naturalWidth]; }),
      eraOverflow: document.getElementById('eraRuler').scrollWidth - document.getElementById('eraRuler').clientWidth,
      labelSize: parseFloat(getComputedStyle(document.querySelector('.choice__label')).fontSize),
      srcs: imgs.map(im => im.currentSrc || im.src)
    };
  });
  check('phone: no horizontal overflow with choice pictures', mInfo.overflow <= 1, mInfo.overflow);
  check('phone: the era ruler fits', mInfo.eraOverflow <= 1, mInfo.eraOverflow);
  check('phone: choice pictures are full width and loaded', mInfo.imgs.length === 2 && mInfo.imgs.every(i => i[0] >= 240 && i[1] >= 120 && i[2] > 0), JSON.stringify(mInfo.imgs));
  check('phone: choice text stays readable', mInfo.labelSize >= 20, mInfo.labelSize);
  check('phone: the 480 px copy is used for bitmap choice cards', mInfo.srcs.some(s => /-480\.jpg/.test(s)) && mInfo.srcs.filter(s => !/\.svg/.test(s)).every(s => /-480\.jpg/.test(s)), mInfo.srcs.join(' | '));
  check('phone: no console or page errors', mob.errors.length === 0, mob.errors.slice(0, 2).join(' | '));
  await mob.ctx.close();

  /* ---------------- Era I: play from the chapter ending to the era end card ---------------- */
  const e = await open({ width: 1280, height: 900 }, { reduced: true });
  await fresh(e.page);
  await pick(e.page, 0); await pick(e.page, 1); await pick(e.page, 0); await pick(e.page, 0);
  check('era flow: Chapter I ends with the Continue button ready', await e.page.locator('#threadContinue').isVisible());
  await e.page.locator('#threadContinue').click(); await idle(e.page);
  const firstEra = await e.page.evaluate(() => ({
    title: document.getElementById('storyTitle').textContent,
    chapter: document.getElementById('storyChapter').textContent,
    turning: !document.getElementById('storyTurning').hidden,
    note: document.getElementById('turningNote').textContent,
    choices: document.querySelectorAll('#choices .choice[data-era-pos]').length,
    imgs: document.querySelectorAll('#choices .choice[data-era-pos] .choice__img').length,
    ledger: !!document.querySelector('.era-ledger'),
    t: window.WhatifGame.thread()
  }));
  check('era I opens on the first authored scene', firstEra.t.sceneId === 'e1-aftermath' && firstEra.t.status === 'playing' && /The Morning After the Fire/.test(firstEra.title), firstEra.title);
  check('era I scene is labelled as Era I', /Era I/.test(firstEra.chapter), firstEra.chapter);
  check('era I turning point shows the mandatory marker and note', firstEra.turning && /cannot be skipped/i.test(firstEra.note));
  check('era I offers three pictured choices', firstEra.choices === 3 && firstEra.imgs === 3, firstEra.choices + '/' + firstEra.imgs);
  check('era ledger is shown in the story', firstEra.ledger);
  await e.page.locator('.choice[data-era-pos="0"]').click(); await idle(e.page);
  const leadOpened = await e.page.evaluate(() => Object.values(window.WhatifGame.thread().leads || {}).map(l => l.id + ':' + l.status));
  check('the turning point opened a lead in the thread', leadOpened.includes('missing-manifest:open'), leadOpened.join(','));
  const secondEra = await e.page.evaluate(() => ({ title: document.getElementById('storyTitle').textContent, skip: !!document.querySelector('[data-era-skip]'), t: window.WhatifGame.thread() }));
  check('the open lead pulls to the next scene: Crates on the Quay', secondEra.title === 'Crates on the Quay' && secondEra.t.sceneId === 'e1-quay', secondEra.title);
  check('a discovery offers a leave-it-for-now button', secondEra.skip);
  await e.page.locator('.choice[data-era-pos="0"]').click(); await idle(e.page);
  const paid = await e.page.evaluate(() => { const t = window.WhatifGame.thread(); return { lead: t.leads['missing-manifest'], text: document.getElementById('storyNote').innerText }; });
  check('the lead is resolved in the thread with an outcome', paid.lead && paid.lead.status === 'resolved' && paid.lead.resolvedIn === 'e1-quay' && paid.lead.outcome.length > 20, JSON.stringify(paid.lead));
  check('the ledger shows the answered lead', /Leads answered/i.test(paid.text) && /Crates of scrolls/i.test(paid.text));
  let guard = 0;
  while (guard++ < 40) {
    const title = await e.page.evaluate(() => document.getElementById('storyTitle').textContent);
    if (title === 'The Ledger of the Ancient World') break;
    const skipBtn = e.page.locator('.era-skip');
    if (await skipBtn.count()) await skipBtn.click();
    else await e.page.locator('.choice[data-era-pos="0"]').click();
    await idle(e.page);
  }
  const card = await e.page.evaluate(() => ({
    title: document.getElementById('storyTitle').textContent,
    open: [...document.querySelectorAll('.era-end__leads .era-end__list li b')].map(b => b.textContent),
    next: document.querySelector('.era-end__next')?.textContent || '',
    pull: document.querySelector('.era-end__pull')?.textContent || '',
    ack: !!document.querySelector('[data-era-ack]'),
    t: window.WhatifGame.thread()
  }));
  check('a full Era I run reaches the era end card', card.title === 'The Ledger of the Ancient World' && card.ack, card.title);
  check('era end card lists the open leads from the thread', card.open.length === 2 && card.open.some(x => /students/.test(x)) && card.open.some(x => /crate/i.test(x)), card.open.join(' | '));
  check('era end card ends with a next, you will see line tied to an open lead', /^Next, you will see/.test(card.next) && /Open lead/.test(card.pull), card.next);
  check('the thread carries two open leads into Era II', Object.values(card.t.leads).filter(l => l.status === 'open').length === 2);
  /* Closing the Era I card moves straight into Era II, led by the carried leads. */
  await e.page.locator('[data-era-ack]').click(); await idle(e.page);
  const into2 = await e.page.evaluate(() => ({
    title: document.getElementById('storyTitle').textContent,
    t: window.WhatifGame.thread(),
    leads: Object.values(window.WhatifGame.thread().leads || {}).map(l => l.id + ':' + l.status + ':' + l.openedEra)
  }));
  check('closing Era I moves into Era II on the carried lead teachers-students', into2.t.status === 'playing' && into2.t.eraId === 'era-2' && into2.t.sceneId === 'e2-students' && /Teacher’s Students/.test(into2.title), into2.title + ' / ' + into2.t.sceneId);
  check('both Era I leads arrive open at the Era II opening', into2.leads.includes('teachers-students:open:era-1') && into2.leads.includes('eastern-crate:open:era-1'), into2.leads.join(' | '));
  await e.page.locator('.choice[data-era-pos="0"]').click(); await idle(e.page);
  const afterStudents = await e.page.evaluate(() => ({ title: document.getElementById('storyTitle').textContent, t: window.WhatifGame.thread() }));
  check('answering teachers-students opens the next carried lead: The Crate from the East', afterStudents.title === 'The Crate from the East' && afterStudents.t.sceneId === 'e2-crate', afterStudents.title);
  check('teachers-students is resolved in Era II with an outcome', afterStudents.t.leads['teachers-students'].status === 'resolved' && afterStudents.t.leads['teachers-students'].resolvedEra === 'era-2' && afterStudents.t.leads['teachers-students'].outcome.length > 20);
  await e.page.locator('.choice[data-era-pos="0"]').click(); await idle(e.page);
  const afterCrate = await e.page.evaluate(() => ({ t: window.WhatifGame.thread() }));
  check('eastern-crate is resolved in Era II and the story goes on to a new scene', afterCrate.t.leads['eastern-crate'].status === 'resolved' && afterCrate.t.sceneId === 'e2-grammar', afterCrate.t.sceneId);
  /* Play the rest of Era II, first option each time. */
  guard = 0;
  while (guard++ < 40) {
    const title = await e.page.evaluate(() => document.getElementById('storyTitle').textContent);
    if (title === 'The Ledger of the Middle Sea') break;
    const skipBtn = e.page.locator('.era-skip');
    if (await skipBtn.count()) await skipBtn.click();
    else await e.page.locator('.choice[data-era-pos="0"]').click();
    await idle(e.page);
  }
  const card2 = await e.page.evaluate(() => ({
    title: document.getElementById('storyTitle').textContent,
    open: [...document.querySelectorAll('.era-end__leads .era-end__list li b')].map(b => b.textContent),
    next: document.querySelector('.era-end__next')?.textContent || '',
    pull: document.querySelector('.era-end__pull')?.textContent || '',
    ack: !!document.querySelector('[data-era-ack]'),
    chapter: document.getElementById('storyChapter').textContent,
    t: window.WhatifGame.thread()
  }));
  check('a full Era II run reaches its end card', card2.title === 'The Ledger of the Middle Sea' && card2.ack && /Era II/.test(card2.chapter), card2.title + ' / ' + card2.chapter);
  check('the Era II end card lists the open leads from the thread', card2.open.length === 2 && card2.open.some(x => /Cairo/i.test(x) && /door/i.test(x)) && card2.open.some(x => /engines/i.test(x)), card2.open.join(' | '));
  check('the Era II end card ends with a next, you will see line tied to a carried lead', /^Next, you will see/.test(card2.next) && /Open lead/.test(card2.pull) && /Cairo/.test(card2.pull), card2.next);
  check('the thread carries two new leads out of Era II', Object.values(card2.t.leads).filter(l => l.status === 'open' && l.openedEra === 'era-2').length === 2, JSON.stringify(Object.values(card2.t.leads).filter(l => l.status === 'open')));
  /* Closing the Era II card moves straight into Era III, led by the carried leads. */
  await e.page.locator('[data-era-ack]').click(); await idle(e.page);
  const into3 = await e.page.evaluate(() => ({
    title: document.getElementById('storyTitle').textContent,
    t: window.WhatifGame.thread(),
    leads: Object.values(window.WhatifGame.thread().leads || {}).map(l => l.id + ':' + l.status + ':' + l.openedEra)
  }));
  check('closing Era II moves into Era III on the carried lead cairo-vault', into3.t.status === 'playing' && into3.t.eraId === 'era-3' && into3.t.sceneId === 'e3-vault' && /Room With No Door/.test(into3.title), into3.title + ' / ' + into3.t.sceneId);
  check('both Era II leads arrive open at the Era III opening', into3.leads.includes('cairo-vault:open:era-2') && into3.leads.includes('lost-book:open:era-2'), into3.leads.join(' | '));
  await e.page.locator('.choice[data-era-pos="0"]').click(); await idle(e.page);
  const afterVault = await e.page.evaluate(() => ({ title: document.getElementById('storyTitle').textContent, t: window.WhatifGame.thread() }));
  check('answering cairo-vault opens the next carried lead: The Book of Engines', afterVault.title === 'The Book of Engines' && afterVault.t.sceneId === 'e3-engines', afterVault.title);
  check('cairo-vault is resolved in Era III with an outcome', afterVault.t.leads['cairo-vault'].status === 'resolved' && afterVault.t.leads['cairo-vault'].resolvedEra === 'era-3' && afterVault.t.leads['cairo-vault'].outcome.length > 20);
  await e.page.locator('.choice[data-era-pos="0"]').click(); await idle(e.page);
  const afterEngines = await e.page.evaluate(() => ({ t: window.WhatifGame.thread() }));
  check('lost-book is resolved in Era III and the story goes on to a new scene', afterEngines.t.leads['lost-book'].status === 'resolved' && afterEngines.t.sceneId === 'e3-knowledge', afterEngines.t.sceneId);
  /* Play the rest of Era III, first option each time. */
  guard = 0;
  while (guard++ < 40) {
    const title = await e.page.evaluate(() => document.getElementById('storyTitle').textContent);
    if (title === 'The Ledger of Two Shores') break;
    const skipBtn = e.page.locator('.era-skip');
    if (await skipBtn.count()) await skipBtn.click();
    else await e.page.locator('.choice[data-era-pos="0"]').click();
    await idle(e.page);
  }
  const card3 = await e.page.evaluate(() => ({
    title: document.getElementById('storyTitle').textContent,
    open: [...document.querySelectorAll('.era-end__leads .era-end__list li b')].map(b => b.textContent),
    next: document.querySelector('.era-end__next')?.textContent || '',
    pull: document.querySelector('.era-end__pull')?.textContent || '',
    ack: !!document.querySelector('[data-era-ack]'),
    chapter: document.getElementById('storyChapter').textContent,
    t: window.WhatifGame.thread()
  }));
  check('a full Era III run reaches its end card', card3.title === 'The Ledger of Two Shores' && card3.ack && /Era III/.test(card3.chapter), card3.title + ' / ' + card3.chapter);
  check('the Era III end card lists the open leads from the thread', card3.open.length === 2 && card3.open.some(x => /print/i.test(x)) && card3.open.some(x => /sea road|open sea/i.test(x)), card3.open.join(' | '));
  check('the Era III end card ends with a next, you will see line tied to a carried lead', /^Next, you will see/.test(card3.next) && /Open lead/.test(card3.pull) && /Venice|print/i.test(card3.pull), card3.next);
  check('the thread carries two new leads out of Era III', Object.values(card3.t.leads).filter(l => l.status === 'open' && l.openedEra === 'era-3').length === 2, JSON.stringify(Object.values(card3.t.leads).filter(l => l.status === 'open').map(l => l.id)));
  /* Closing the Era III card moves straight into Era IV, led by the carried leads. */
  await e.page.locator('[data-era-ack]').click(); await idle(e.page);
  const into4 = await e.page.evaluate(() => ({
    title: document.getElementById('storyTitle').textContent,
    t: window.WhatifGame.thread(),
    leads: Object.values(window.WhatifGame.thread().leads || {}).map(l => l.id + ':' + l.status + ':' + l.openedEra)
  }));
  check('closing Era III moves into Era IV on the carried lead press-letter', into4.t.status === 'playing' && into4.t.eraId === 'era-4' && into4.t.sceneId === 'e4-press' && /Letter from the Printer/.test(into4.title), into4.title + ' / ' + into4.t.sceneId);
  check('both Era III leads arrive open at the Era IV opening', into4.leads.includes('press-letter:open:era-3') && into4.leads.includes('sea-road:open:era-3'), into4.leads.join(' | '));
  await e.page.locator('.choice[data-era-pos="0"]').click(); await idle(e.page);
  const afterPress = await e.page.evaluate(() => ({ title: document.getElementById('storyTitle').textContent, t: window.WhatifGame.thread() }));
  check('answering press-letter opens the next carried lead: The Pilot’s Request', afterPress.title === 'The Pilot’s Request' && afterPress.t.sceneId === 'e4-sea', afterPress.title);
  check('press-letter is resolved in Era IV with an outcome', afterPress.t.leads['press-letter'].status === 'resolved' && afterPress.t.leads['press-letter'].resolvedEra === 'era-4' && afterPress.t.leads['press-letter'].outcome.length > 20);
  await e.page.locator('.choice[data-era-pos="0"]').click(); await idle(e.page);
  const afterSea = await e.page.evaluate(() => ({ title: document.getElementById('storyTitle').textContent, t: window.WhatifGame.thread() }));
  check('sea-road is resolved in Era IV and the story goes on to The Printed Page', afterSea.t.leads['sea-road'].status === 'resolved' && afterSea.t.sceneId === 'e4-printed' && /Printed Page/.test(afterSea.title), afterSea.t.sceneId);
  /* Play the rest of Era IV, first option each time. */
  guard = 0;
  while (guard++ < 40) {
    const title = await e.page.evaluate(() => document.getElementById('storyTitle').textContent);
    if (title === 'The Ledger of Steam and Print') break;
    const skipBtn = e.page.locator('.era-skip');
    if (await skipBtn.count()) await skipBtn.click();
    else await e.page.locator('.choice[data-era-pos="0"]').click();
    await idle(e.page);
  }
  const card4 = await e.page.evaluate(() => ({
    title: document.getElementById('storyTitle').textContent,
    open: [...document.querySelectorAll('.era-end__leads .era-end__list li b')].map(b => b.textContent),
    next: document.querySelector('.era-end__next')?.textContent || '',
    pull: document.querySelector('.era-end__pull')?.textContent || '',
    ack: !!document.querySelector('[data-era-ack]'),
    chapter: document.getElementById('storyChapter').textContent,
    t: window.WhatifGame.thread()
  }));
  check('a full Era IV run reaches its end card', card4.title === 'The Ledger of Steam and Print' && card4.ack && /Era IV/.test(card4.chapter), card4.title + ' / ' + card4.chapter);
  check('the Era IV end card lists the open leads from the thread', card4.open.length === 2 && card4.open.some(x => /steam engine/i.test(x)) && card4.open.some(x => /who will write that list/i.test(x)), card4.open.join(' | '));
  check('the Era IV end card ends with a next, you will see line tied to a carried lead', /^Next, you will see/.test(card4.next) && /Open lead/.test(card4.pull) && /steam engine/i.test(card4.pull), card4.next);
  check('the thread carries two new leads out of Era IV', Object.values(card4.t.leads).filter(l => l.status === 'open' && l.openedEra === 'era-4').length === 2, JSON.stringify(Object.values(card4.t.leads).filter(l => l.status === 'open').map(l => l.id)));
  /* Closing the Era IV card moves straight into Era V, led by the carried leads. */
  await e.page.locator('[data-era-ack]').click(); await idle(e.page);
  const into5 = await e.page.evaluate(() => ({
    title: document.getElementById('storyTitle').textContent,
    t: window.WhatifGame.thread(),
    leads: Object.values(window.WhatifGame.thread().leads || {}).map(l => l.id + ':' + l.status + ':' + l.openedEra)
  }));
  check('closing Era IV moves into Era V on the carried lead steam-road', into5.t.status === 'playing' && into5.t.eraId === 'era-5' && into5.t.sceneId === 'e5-road' && /Engine on the Quay/.test(into5.title), into5.title + ' / ' + into5.t.sceneId);
  check('both Era IV leads arrive open at the Era V opening', into5.leads.includes('steam-road:open:era-4') && into5.leads.includes('school-charter:open:era-4'), into5.leads.join(' | '));
  await e.page.locator('.choice[data-era-pos="0"]').click(); await idle(e.page);
  const afterRoad = await e.page.evaluate(() => ({ title: document.getElementById('storyTitle').textContent, t: window.WhatifGame.thread() }));
  check('answering steam-road opens the next carried lead: The List of Names', afterRoad.title === 'The List of Names' && afterRoad.t.sceneId === 'e5-list', afterRoad.title);
  check('steam-road is resolved in Era V with an outcome', afterRoad.t.leads['steam-road'].status === 'resolved' && afterRoad.t.leads['steam-road'].resolvedEra === 'era-5' && afterRoad.t.leads['steam-road'].outcome.length > 20);
  await e.page.locator('.choice[data-era-pos="0"]').click(); await idle(e.page);
  const afterList = await e.page.evaluate(() => ({ title: document.getElementById('storyTitle').textContent, t: window.WhatifGame.thread() }));
  check('school-charter is resolved in Era V and the story goes on to The Wire to the Harbour', afterList.t.leads['school-charter'].status === 'resolved' && afterList.t.sceneId === 'e5-wire' && /Wire to the Harbour/.test(afterList.title), afterList.t.sceneId);
  /* Play the rest of Era V, first option each time. */
  guard = 0;
  while (guard++ < 50) {
    const title = await e.page.evaluate(() => document.getElementById('storyTitle').textContent);
    if (title === 'The Ledger of Wires and Networks') break;
    const skipBtn = e.page.locator('.era-skip');
    if (await skipBtn.count()) await skipBtn.click();
    else await e.page.locator('.choice[data-era-pos="0"]').click();
    await idle(e.page);
  }
  const card5 = await e.page.evaluate(() => ({
    title: document.getElementById('storyTitle').textContent,
    open: [...document.querySelectorAll('.era-end__leads .era-end__list li b')].map(b => b.textContent),
    next: document.querySelector('.era-end__next')?.textContent || '',
    pull: document.querySelector('.era-end__pull')?.textContent || '',
    ack: !!document.querySelector('[data-era-ack]'),
    chapter: document.getElementById('storyChapter').textContent,
    t: window.WhatifGame.thread()
  }));
  check('a full Era V run reaches its end card', card5.title === 'The Ledger of Wires and Networks' && card5.ack && /Era V/.test(card5.chapter), card5.title + ' / ' + card5.chapter);
  check('the Era V end card lists the open leads from the thread', card5.open.length === 2 && card5.open.some(x => /machine .*remembers|machine now writes/i.test(x)) && card5.open.some(x => /open ledger/i.test(x) || /keep it true/i.test(x)), card5.open.join(' | '));
  check('the Era V end card ends with a next, you will see line tied to a carried lead', /^Next, you will see/.test(card5.next) && /Open lead/.test(card5.pull) && /what it keeps/i.test(card5.pull), card5.next);
  check('the thread carries two new leads out of Era V', Object.values(card5.t.leads).filter(l => l.status === 'open' && l.openedEra === 'era-5').length === 2, JSON.stringify(Object.values(card5.t.leads).filter(l => l.status === 'open').map(l => l.id)));
  /* Closing the Era V card moves straight into Era VI, led by the carried leads. */
  await e.page.locator('[data-era-ack]').click(); await idle(e.page);
  const into6 = await e.page.evaluate(() => ({
    title: document.getElementById('storyTitle').textContent,
    t: window.WhatifGame.thread(),
    leads: Object.values(window.WhatifGame.thread().leads || {}).map(l => l.id + ':' + l.status + ':' + l.openedEra)
  }));
  check('closing Era V moves into Era VI on the carried lead machine-keeper', into6.t.status === 'playing' && into6.t.eraId === 'era-6' && into6.t.sceneId === 'e6-keeper' && /Keeper/.test(into6.title), into6.title + ' / ' + into6.t.sceneId);
  check('both Era V leads arrive open at the Era VI opening', into6.leads.includes('machine-keeper:open:era-5') && into6.leads.includes('open-ledger:open:era-5'), into6.leads.join(' | '));
  await e.page.locator('.choice[data-era-pos="0"]').click(); await idle(e.page);
  const afterKeeper = await e.page.evaluate(() => ({ title: document.getElementById('storyTitle').textContent, t: window.WhatifGame.thread() }));
  check('answering machine-keeper opens the next carried lead: The Open Ledger', afterKeeper.title === 'The Open Ledger' && afterKeeper.t.sceneId === 'e6-open', afterKeeper.title);
  check('machine-keeper is resolved in Era VI with an outcome', afterKeeper.t.leads['machine-keeper'].status === 'resolved' && afterKeeper.t.leads['machine-keeper'].resolvedEra === 'era-6' && afterKeeper.t.leads['machine-keeper'].outcome.length > 20);
  await e.page.locator('.choice[data-era-pos="0"]').click(); await idle(e.page);
  const afterOpen = await e.page.evaluate(() => ({ title: document.getElementById('storyTitle').textContent, t: window.WhatifGame.thread() }));
  check('open-ledger is resolved in Era VI and the story goes on to The Light That Never Burns Out', afterOpen.t.leads['open-ledger'].status === 'resolved' && afterOpen.t.sceneId === 'e6-light' && /Light That Never Burns Out/.test(afterOpen.title), afterOpen.t.sceneId);
  /* Play the rest of Era VI, first option each time. */
  guard = 0;
  while (guard++ < 50) {
    const title = await e.page.evaluate(() => document.getElementById('storyTitle').textContent);
    if (title === 'The Ledger of the Distant Future') break;
    const skipBtn = e.page.locator('.era-skip');
    if (await skipBtn.count()) await skipBtn.click();
    else await e.page.locator('.choice[data-era-pos="0"]').click();
    await idle(e.page);
  }
  const card6 = await e.page.evaluate(() => ({
    title: document.getElementById('storyTitle').textContent,
    open: [...document.querySelectorAll('.era-end__leads .era-end__list li b')].map(b => b.textContent),
    next: document.querySelector('.era-end__next')?.textContent || '',
    pull: document.querySelector('.era-end__pull')?.textContent || '',
    ack: !!document.querySelector('[data-era-ack]'),
    chapter: document.getElementById('storyChapter').textContent,
    t: window.WhatifGame.thread()
  }));
  check('a full Era VI run reaches its end card', card6.title === 'The Ledger of the Distant Future' && card6.ack && /Era VI/.test(card6.chapter), card6.title + ' / ' + card6.chapter);
  check('the Era VI end card lists the three open leads left for the saga endings', card6.open.length === 3 && card6.open.some(x => /what will the city do with what it knows/i.test(x)) && card6.open.some(x => /keep the thread, change it, or end it/i.test(x)) && card6.open.some(x => /what will the living still decide/i.test(x)), card6.open.join(' | '));
  check('the Era VI end card ends with a next, you will see line tied to a carried lead', /^Next, you will see/.test(card6.next) && /Open lead/.test(card6.pull) && /keep the thread/i.test(card6.pull), card6.next);
  check('the thread carries three leads out of Era VI on purpose', Object.values(card6.t.leads).filter(l => l.status === 'open' && l.openedEra === 'era-6').length === 3, JSON.stringify(Object.values(card6.t.leads).filter(l => l.status === 'open').map(l => l.id)));
  await e.page.locator('[data-era-ack]').click(); await idle(e.page);
  const over = await e.page.evaluate(() => ({
    t: window.WhatifGame.thread(), contHidden: document.getElementById('threadContinue').hidden,
    contText: document.getElementById('threadContinue').textContent.trim(),
    note: document.getElementById('threadsNote').textContent, stillCard: !!document.querySelector('.era-end'),
    soon: document.querySelector('.era-end__soon')?.textContent || '', next: document.querySelector('.era-end__next')?.textContent || '',
    open: [...document.querySelectorAll('.era-end__leads .era-end__list li b')].map(b => b.textContent),
    nextBtn: !!document.querySelector('[data-era-next]'), nextText: document.querySelector('[data-era-next]')?.textContent.trim() || ''
  }));
  check('closing Era VI ends the era without a chapter ending and stops at the last card', over.t.status === 'ended' && over.t.endingId === null && over.t.eraId === 'era-6');
  check('the Era VI end card stays on screen after closing, with all three open leads', over.stillCard && /^Next, you will see/.test(over.next) && over.open.length === 3);
  check('the last card says the story stands at its last choice and names the finale plainly, with no claim that endings are not built', /stands at its last choice/i.test(over.soon) && /Continue into the finale/i.test(over.soon) && /good outcome/i.test(over.soon) && /middle outcome/i.test(over.soon) && /bad outcome where humanity ends/i.test(over.soon) && !/not built/i.test(over.soon) && !/Eras .*outline/i.test(over.soon), over.soon);
  check('the last card offers a Continue button that names the finale: The Last Choice', over.nextBtn === true && /^Continue into the finale: The Last Choice$/.test(over.nextText), over.nextText);
  check('the thread Continue button shows the same finale label', over.contHidden === false && /^Continue into the finale: The Last Choice$/.test(over.contText), over.contText);
  check('thread note says the thread is saved and invites the finale', /This thread is saved\. Continue into the finale: The Last Choice\./.test(over.note), over.note);
  await e.page.reload({ waitUntil: 'load' });
  await e.page.waitForFunction(() => window.WhatifGame && window.WhatifTimeline);
  await e.page.waitForTimeout(250);
  const back = await e.page.evaluate(() => ({ title: document.getElementById('storyTitle').textContent, card: !!document.querySelector('.era-end'), open: document.querySelectorAll('.era-end__leads .era-end__list li').length, t: window.WhatifGame.thread(), nextBtn: !!document.querySelector('[data-era-next]') }));
  check('reload keeps the thread on the Era VI end card, with the finale Continue button still there', back.card && back.title === 'The Ledger of the Distant Future' && back.t.status === 'ended' && back.t.endingId === null && back.open === 3 && back.nextBtn === true, back.title);
  await e.page.locator('#threadContinue').click(); await idle(e.page);
  const fin = await e.page.evaluate(() => ({
    t: window.WhatifGame.thread(), title: document.getElementById('storyTitle').textContent,
    chapter: document.getElementById('storyChapter').textContent,
    choices: [...document.querySelectorAll('.choice')].map(c => c.textContent.trim()),
    nextBtn: !!document.querySelector('[data-era-next]')
  }));
  const ROUTES = {
    good: { label: 'The good outcome', ending: 'finale-good', title: 'The Open Thread', first: 'The Morning After the Reading', end: 'fn-good-end' },
    middle: { label: 'The middle outcome', ending: 'finale-middle', title: 'The Kept Thread', first: 'What Was Kept', end: 'fn-mid-end' },
    bad: { label: 'The bad outcome', ending: 'finale-bad', title: 'The Closed Record', first: 'The Quiet Hall', end: 'fn-bad-end' }
  };
  const routeKey = ['good', 'middle', 'bad'].filter(k => fin.t.facts && fin.t.facts['fn.route_' + k])[0];
  const route = ROUTES[routeKey];
  check('Continue into the finale enters the finale on the route the rule picked', !!route && fin.t.eraId === 'finale' && fin.t.status === 'playing' && /^fn-/.test(fin.t.sceneId) && fin.title === route.first && /Finale/.test(fin.chapter) && fin.choices.length >= 2, (routeKey || 'none') + ' / ' + fin.t.sceneId + ' / ' + fin.title + ' / ' + fin.chapter);
  check('the finale offers real choices, not a wall of text', fin.choices.length >= 2 && fin.nextBtn === false);
  /* Play the finale to its end card, first option each time. */
  guard = 0;
  while (guard++ < 30) {
    if (await e.page.locator('.finale-card').count()) break;
    const skipBtn = e.page.locator('.era-skip');
    if (await skipBtn.count()) await skipBtn.click();
    else await e.page.locator('.choice[data-era-pos="0"]').click();
    await idle(e.page);
  }
  const fcard = await e.page.evaluate(() => ({
    card: !!document.querySelector('.finale-card'), t: window.WhatifGame.thread(),
    stamp: document.querySelector('.finale-card .ending__stamp')?.textContent.trim() || '',
    kicker: document.querySelector('.finale-card .ending__kicker')?.textContent.trim() || '',
    closing: document.querySelector('.finale-card .ending__epilogue')?.textContent.trim() || '',
    tagline: document.querySelector('.finale-card .finale-card__tagline')?.textContent.trim() || '',
    routeLine: document.querySelector('.finale-card .finale-summary__route')?.textContent.trim() || '',
    picks: [...document.querySelectorAll('.finale-card .era-end__list')][0]?.querySelectorAll('li').length || 0,
    answers: [...document.querySelectorAll('.finale-card .era-end__list')].slice(-1)[0]?.querySelectorAll('li b').length || 0,
    outcomes: [...document.querySelectorAll('.finale-card .era-end__list')].slice(-1)[0]?.querySelectorAll('li span').length || 0,
    count: document.querySelector('.finale-card .era-end__count')?.textContent.trim() || '',
    text: document.querySelector('.finale-card')?.textContent || '',
    ack: document.querySelector('.finale-card [data-era-ack]')?.textContent.trim() || '',
    replay: !!document.querySelector('.finale-card [data-action="replay"]'),
    timeline: !!document.querySelector('.finale-card a[href="#eraPanel"]'),
    nextBtn: !!document.querySelector('.finale-card [data-era-next]'),
    contHidden: document.getElementById('threadContinue').hidden,
    note: document.getElementById('threadsNote').textContent
  }));
  check('the finale ends on its own card, not a chapter card', fcard.card && fcard.t.sceneId === route.end && fcard.t.status === 'playing' && fcard.t.endingId === null, fcard.t.sceneId + ' / ' + fcard.t.status);
  check('the finale card carries the stamp, title and closing line of its ending', /^The (good|middle|bad) outcome$/.test(fcard.stamp) && fcard.kicker === route.title && fcard.closing.length > 30 && fcard.tagline.length > 10, fcard.stamp + ' / ' + fcard.kicker + ' / ' + fcard.closing.slice(0, 40));
  check('the finale card shows the thread summary: the route line, the choices made and the three last questions with outcomes', fcard.routeLine.length > 30 && fcard.picks >= 2 && fcard.answers === 3 && fcard.outcomes === 3 && /\d+ leads answered on this thread\. 1 left open\./.test(fcard.count), fcard.picks + ' / ' + fcard.answers + ' / ' + fcard.count);
  check('the finale card never asks the player to continue', !fcard.replay && !fcard.timeline && !/Continue into|Continue to the next|Read the next/i.test(fcard.text) && fcard.ack === 'Close the finale and read the record');
  await e.page.locator('.finale-card [data-era-ack]').click(); await idle(e.page);
  const fdone = await e.page.evaluate(() => ({
    t: window.WhatifGame.thread(), card: !!document.querySelector('.finale-card'),
    replayText: document.querySelector('.finale-card [data-action="replay"]')?.textContent.trim() || '',
    timelineText: document.querySelector('.finale-card a[href="#eraPanel"]')?.textContent.trim() || '',
    timelineVisible: !!document.querySelector('.finale-card a[href="#eraPanel"]')?.offsetParent,
    nextBtn: !!document.querySelector('[data-era-next]'), contHidden: document.getElementById('threadContinue').hidden,
    note: document.getElementById('threadsNote').textContent
  }));
  check('closing the finale ends the thread with its ending recorded and all three last leads answered', fdone.t.status === 'ended' && fdone.t.endingId === route.ending && fdone.t.eraId === 'finale' && ['last-choice', 'human-thread', 'machine-limit'].every(id => fdone.t.leads[id].status === 'resolved' && fdone.t.leads[id].resolvedEra === 'finale' && fdone.t.leads[id].outcome.length > 20), fdone.t.endingId + ' ' + JSON.stringify(['last-choice', 'human-thread', 'machine-limit'].map(id => fdone.t.leads[id].status)));
  check('the finished finale card gives a way back to the start and to the timeline, and no Continue', fdone.card && fdone.replayText === 'Begin a new thread at Chapter I' && fdone.timelineText === 'Back to the timeline' && fdone.timelineVisible && fdone.nextBtn === false && fdone.contHidden === true, fdone.replayText + ' / ' + fdone.timelineText);
  check('thread note names the finale that was reached', /This thread is complete and saved\. Its finale: The (good|middle|bad) outcome, /.test(fdone.note), fdone.note);
  await e.page.reload({ waitUntil: 'load' });
  await e.page.waitForFunction(() => window.WhatifGame && window.WhatifTimeline);
  await e.page.waitForTimeout(250);
  const fload = await e.page.evaluate(() => ({
    t: window.WhatifGame.thread(), card: !!document.querySelector('.finale-card'),
    replay: !!document.querySelector('.finale-card [data-action="replay"]'),
    timeline: !!document.querySelector('.finale-card a[href="#eraPanel"]'),
    nextBtn: !!document.querySelector('[data-era-next]'), contHidden: document.getElementById('threadContinue').hidden,
    kicker: document.querySelector('.finale-card .ending__kicker')?.textContent.trim() || ''
  }));
  check('reload keeps the finished finale card with its ending and both ways out', fload.card && fload.t.endingId === route.ending && fload.kicker === route.title && fload.replay && fload.timeline && fload.nextBtn === false && fload.contHidden === true, fload.kicker);
  await e.page.locator('.finale-card [data-action="replay"]').click(); await idle(e.page);
  const again = await e.page.evaluate(() => ({ t: window.WhatifGame.thread(), title: document.getElementById('storyTitle').textContent }));
  check('Begin a new thread at Chapter I starts a fresh playing thread', again.t && again.t.status === 'playing' && again.t.endingId === null && again.t.eraId === 'era-1' && Object.keys(again.t.decisions || {}).length === 0 && again.title.length > 0, again.title + ' / ' + (again.t && again.t.eraId));
  const afterCard = await e.page.evaluate(() => window.WhatifGame.thread());
  check('the finished finale leaves no open lead once its card is closed', ['last-choice', 'human-thread', 'machine-limit'].every(id => fdone.t.leads[id].status === 'resolved'));
  void afterCard;
  check('era flow: no console or page errors', e.errors.length === 0, e.errors.slice(0, 3).join(' | '));
  await e.ctx.close();

  /* ---------------- Static export ---------------- */
  if (STATIC) {
    const s = await open({ width: 1280, height: 900 }, { reduced: true });
    await fresh(s.page);
    const api = await s.page.evaluate(() => ({ api: window.WHATIF_API, threads: window.WHATIF_API_THREADS, signed: window.WHATIF_SIGNED_IN, csrf: typeof window.WHATIF_CSRF }));
    check('static: WHATIF_API is null and threads API is null', api.api === null && api.threads === null && api.signed === false);
    await pick(s.page, 0);
    await pick(s.page, 1);
    const midNote = await s.page.locator('#threadsNote').innerText();
    check('static: note says browser only while the thread is in progress', /browser only/i.test(midNote), midNote);
    await pick(s.page, 0);
    await pick(s.page, 1);
    const end = await s.page.evaluate(() => ({ t: window.WhatifGame.thread() }));
    check('static: threads are saved in the browser and reach an ending', end.t && end.t.status === 'ended' && end.t.milestones.length === 1, JSON.stringify(end.t));
    check('static: zero PHP requests', s.phpCalls.length === 0, s.phpCalls.join(',') + ' ' + s.errors.join(' | '));
    await s.ctx.close();
  }
} catch (err) {
  check('script completed', false, err && err.message ? err.message : String(err));
}

await browser.close();
let failed = 0;
for (const r of results) {
  if (!r.ok) { failed++; console.log('FAIL ' + r.name + (r.detail ? ' :: ' + r.detail : '')); }
  else console.log('ok   ' + r.name);
}
console.log(`\nPhase 7 browser (${STATIC ? 'static' : 'PHP'}): ${results.length - failed}/${results.length} passed`);
process.exit(failed ? 1 : 0);
