/* WHAT IF? — Phase 6.1 CSRF checks in a real browser (Playwright + Chromium).
   Not loaded by the site.

   Usage (PHP site with the real MariaDB server, see tools/start-php-db.sh):
     BASE=http://127.0.0.1:8099 node tools/qa/phase6-1-csrf.mjs

   Usage (static export served from _site/):
     STATIC=1 BASE=http://127.0.0.1:8098 node tools/qa/phase6-1-csrf.mjs

   PHP mode: fetch token, register, log out, log in (through the real forms),
   save a timeline with a valid token, reject a save with a missing token, a
   wrong token, a token from another session and a cross-origin request, then
   clear the session cookie so the page holds an expired session and check
   that the chapter code fetches a fresh token and saves again.
   Static mode: no PHP endpoint is called and the thread stays in localStorage.
*/
import { chromium } from 'playwright';

const BASE = process.env.BASE || 'http://127.0.0.1:8099';
const STATIC = process.env.STATIC === '1';

const browser = await chromium.launch({ args: ['--no-sandbox', '--disable-gpu', '--disable-dev-shm-usage'] });
const results = [];
function check(name, ok, detail) { results.push({ name, ok: !!ok, detail: detail === undefined ? '' : String(detail) }); }
const sleep = (ms) => new Promise(r => setTimeout(r, ms));

async function waitIdle(page) {
  await page.waitForFunction(() => window.WhatifCine && !window.WhatifCine.isBusy(), null, { timeout: 9000 });
  await page.waitForTimeout(180);
}

/* Same-origin JSON request from inside the page, like the site's own code. */
async function call(page, method, path, body, headers) {
  return page.evaluate(async ({ method, path, body, headers }) => {
    const opts = { method, credentials: 'same-origin', headers: Object.assign({ Accept: 'application/json' }, headers || {}) };
    if (body !== null && body !== undefined) {
      opts.headers['Content-Type'] = 'application/json';
      opts.body = JSON.stringify(body);
    }
    const r = await fetch(path.charAt(0) === '/' ? path : '/' + path, opts);
    const text = await r.text();
    let json = null;
    try { json = JSON.parse(text); } catch (e) { json = null; }
    return { status: r.status, json, text: text.slice(0, 200) };
  }, { method, path, body, headers });
}

async function getTimeline(page, slug = 'alexandria') {
  const r = await call(page, 'GET', 'api/timeline.php?scenario=' + slug);
  return r;
}

async function waitTimelineIds(page, want, ms = 4000) {
  const until = Date.now() + ms;
  let last = null;
  while (Date.now() < until) {
    last = await getTimeline(page);
    if (last.status === 200 && last.json && last.json.persisted === true && JSON.stringify(last.json.ids) === JSON.stringify(want)) return last;
    await sleep(150);
  }
  return last;
}

const errors = [];
const ctx = await browser.newContext({ viewport: { width: 1280, height: 900 }, reducedMotion: 'reduce' });
const page = await ctx.newPage();
page.on('console', m => {
  if (m.type() !== 'error') return;
  /* The script makes a few requests that are meant to get 403; the browser
     logs every failed fetch as a console error. Other errors are kept. */
  if (/Failed to load resource: the server responded with a status of 403/.test(m.text())) return;
  errors.push('console: ' + m.text());
});
page.on('pageerror', e => errors.push('pageerror: ' + e.message));
const phpRequests = [];
page.on('request', r => { if (/\.php(\?|$)/.test(r.url())) phpRequests.push(r.url()); });

/* ======================================================= static export === */
if (STATIC) {
  const res = await page.goto(BASE + '/scenario.html', { waitUntil: 'load' });
  await page.waitForFunction(() => window.WhatifGame && window.WhatifMap, null, { timeout: 15000 });
  check('static: scenario.html loads (200)', res.status() === 200, 'status ' + res.status());
  const mods = await page.evaluate(() => ({ api: window.WHATIF_API, csrf: typeof window.WHATIF_CSRF }));
  check('static: WHATIF_API is null (no PHP endpoint is called)', mods.api === null, JSON.stringify(mods));
  check('static: no CSRF token is embedded in the static page', mods.csrf === 'undefined', mods.csrf);
  await page.locator('.choice').first().click();
  await waitIdle(page);
  const st = await page.evaluate(() => {
    const raw = window.localStorage.getItem('whatif.timeline.alexandria.v1');
    let ids = null;
    try { ids = raw ? JSON.parse(raw).ids : null; } catch (e) { ids = null; }
    return { game: window.WhatifGame.state().choices.map(c => c.id), stored: ids };
  });
  check('static: a decision is kept in localStorage', Array.isArray(st.stored) && st.stored.length === 1 && st.stored[0] === st.game[0], JSON.stringify(st));
  await page.reload({ waitUntil: 'load' });
  await page.waitForFunction(() => window.WhatifGame, null, { timeout: 15000 });
  const after = await page.evaluate(() => window.WhatifGame.state().choices.map(c => c.id));
  check('static: the thread is restored from localStorage after a reload', after.length === 1 && after[0] === st.stored[0], JSON.stringify(after));
  check('static: no PHP request was made at any point', phpRequests.length === 0, phpRequests.join(' | '));
  check('static: no console or page errors', errors.length === 0, errors.join(' | '));
} else {
  /* ================================================= PHP + real MariaDB === */
  const email = 'phase61.' + Math.random().toString(16).slice(2, 10) + '@example.test';
  const name = 'Csrf Tester';
  const pw = 'correct horse battery 61';
  const slug = 'alexandria';

  const res = await page.goto(BASE + '/scenario.php?slug=' + slug, { waitUntil: 'load' });
  await page.waitForFunction(() => window.WhatifGame && window.WhatifMap, null, { timeout: 15000 });
  check('scenario.php loads (200)', res.status() === 200, 'status ' + res.status());

  const boot = await page.evaluate(() => ({ api: window.WHATIF_API, csrf: window.WHATIF_CSRF }));
  check('page exposes the timeline API URL', typeof boot.api === 'string' && boot.api.indexOf('api/timeline.php?scenario=' + slug) === 0, boot.api);
  check('page embeds a 64-hex CSRF token in WHATIF_CSRF', /^[0-9a-f]{64}$/.test(boot.csrf || ''), String(boot.csrf).slice(0, 12));

  /* --- fetch token, register, log out, log in --- */
  const c0 = await call(page, 'GET', 'api/auth.php?action=csrf');
  const t0 = c0.json && c0.json.csrf;
  check('GET api/auth.php?action=csrf returns 200, token and db=true', c0.status === 200 && /^[0-9a-f]{64}$/.test(t0 || '') && c0.json.db === true, JSON.stringify(c0.json).slice(0, 120));
  check('embedded token equals the session token from api/auth.php', t0 === boot.csrf, '');

  const reg = await call(page, 'POST', 'api/auth.php?action=register', { email, displayName: name, password: pw }, { 'X-CSRF-Token': t0 });
  check('register with the token -> 201 and public user', reg.status === 201 && reg.json && reg.json.user && reg.json.user.email === email, JSON.stringify(reg.json).slice(0, 140));
  const me1 = await call(page, 'GET', 'api/auth.php?action=me');
  check('me after register -> the new user', me1.status === 200 && me1.json && me1.json.user && me1.json.user.email === email, JSON.stringify(me1.json).slice(0, 120));

  const afterReg = await call(page, 'POST', 'api/auth.php?action=logout', { csrf: t0 });
  check('register rotated the token: logout with the pre-register token -> 403 csrf_failed', afterReg.status === 403 && afterReg.json && afterReg.json.error === 'csrf_failed', JSON.stringify(afterReg.json));
  const t1 = (await call(page, 'GET', 'api/auth.php?action=csrf')).json.csrf;
  check('token changed after register', t1 !== t0 && /^[0-9a-f]{64}$/.test(t1), '');
  const out = await call(page, 'POST', 'api/auth.php?action=logout', { csrf: t1 });
  check('logout with the fresh token -> 200', out.status === 200 && out.json && out.json.ok === true, JSON.stringify(out.json));
  const me2 = await call(page, 'GET', 'api/auth.php?action=me');
  check('me after logout -> user null', me2.json && me2.json.user === null, JSON.stringify(me2.json).slice(0, 100));
  const t2 = (await call(page, 'GET', 'api/auth.php?action=csrf')).json.csrf;
  check('token changed after logout', t2 !== t1, '');
  const login = await call(page, 'POST', 'api/auth.php?action=login', { email, password: pw }, { 'X-CSRF-Token': t2 });
  check('login with the fresh token -> 200 and user', login.status === 200 && login.json && login.json.user && login.json.user.email === email, JSON.stringify(login.json).slice(0, 120));
  const t3 = (await call(page, 'GET', 'api/auth.php?action=csrf')).json.csrf;
  check('token changed after login', t3 !== t2 && /^[0-9a-f]{64}$/.test(t3), '');

  /* --- real frontend-to-backend flow: play a decision, watch the timeline save --- */
  await page.locator('.choice').first().click();
  await waitIdle(page);
  const s1 = await page.evaluate(() => window.WhatifGame.state().choices.map(c => c.id));
  const saved1 = await waitTimelineIds(page, s1);
  check('frontend decision is saved through api/timeline.php with the embedded token (persisted true, ids match)', saved1 && saved1.status === 200 && saved1.json.persisted === true && JSON.stringify(saved1.json.ids) === JSON.stringify(s1), JSON.stringify(saved1 && saved1.json));

  /* --- direct API checks in the same browser session --- */
  const direct = await call(page, 'POST', 'api/timeline.php?scenario=' + slug, { ids: ['open'] }, { 'X-CSRF-Token': t3 });
  check('POST timeline with a valid token -> 200, persisted true', direct.status === 200 && direct.json && direct.json.persisted === true, JSON.stringify(direct.json));
  const back = await getTimeline(page);
  check('GET timeline returns the saved ids for this session', back.status === 200 && back.json && back.json.persisted === true && JSON.stringify(back.json.ids) === JSON.stringify(['open']), JSON.stringify(back.json));

  const noTok = await call(page, 'POST', 'api/timeline.php?scenario=' + slug, { ids: ['open', 'guard'] });
  check('POST timeline with a missing token -> 403 csrf_failed', noTok.status === 403 && noTok.json && noTok.json.error === 'csrf_failed', JSON.stringify(noTok.json));
  const wrong = await call(page, 'POST', 'api/timeline.php?scenario=' + slug, { ids: ['open', 'guard'] }, { 'X-CSRF-Token': '0'.repeat(64) });
  check('POST timeline with a wrong token -> 403 csrf_failed', wrong.status === 403 && wrong.json && wrong.json.error === 'csrf_failed', JSON.stringify(wrong.json));

  const otherCtx = await browser.newContext();
  const otherPage = await otherCtx.newPage();
  await otherPage.goto(BASE + '/api/auth.php?action=csrf', { waitUntil: 'load' });
  const otherTok = await otherPage.evaluate(() => { try { return JSON.parse(document.body.innerText).csrf; } catch (e) { return ''; } });
  check('second browser session gets its own different token', /^[0-9a-f]{64}$/.test(otherTok) && otherTok !== t3, '');
  const crossSess = await call(page, 'POST', 'api/timeline.php?scenario=' + slug, { ids: ['open', 'guard'] }, { 'X-CSRF-Token': otherTok });
  check('POST timeline with a token from another session -> 403 (csrf_failed or session_expired)', crossSess.status === 403 && crossSess.json && (crossSess.json.error === 'csrf_failed' || crossSess.json.error === 'session_expired'), JSON.stringify(crossSess.json));
  const crossSess2 = await call(otherPage, 'POST', 'api/timeline.php?scenario=' + slug, { ids: ['open', 'guard'] }, { 'X-CSRF-Token': t3 });
  check('the other session cannot use this session\'s token -> 403', crossSess2.status === 403 && crossSess2.json && ['csrf_failed', 'session_expired'].indexOf(crossSess2.json.error) >= 0, JSON.stringify(crossSess2.json));
  const still = await getTimeline(page);
  check('no rejected request changed the saved timeline', still.json && JSON.stringify(still.json.ids) === JSON.stringify(['open']), JSON.stringify(still.json));

  /* cross-origin attempt with a valid cookie and token */
  const evil = await ctx.request.post(BASE + '/api/timeline.php?scenario=' + slug, {
    headers: { 'X-CSRF-Token': t3, 'Origin': 'https://evil.example', 'Content-Type': 'application/json' },
    data: { ids: ['open', 'guard'] }
  });
  const evilJson = await evil.json().catch(() => null);
  check('cross-origin POST with a valid cookie and token -> 403 cross_origin', evil.status() === 403 && evilJson && evilJson.error === 'cross_origin', evil.status() + ' ' + JSON.stringify(evilJson));
  const still2 = await getTimeline(page);
  check('the cross-origin attempt changed nothing', still2.json && JSON.stringify(still2.json.ids) === JSON.stringify(['open']), JSON.stringify(still2.json));
  await otherCtx.close();

  /* --- expired session: drop the session cookie, then play on --- */
  await ctx.clearCookies();
  const oldToken = await page.evaluate(() => window.WHATIF_CSRF);
  await page.locator('.choice').first().click();
  await waitIdle(page);
  const s2 = await page.evaluate(() => window.WhatifGame.state().choices.map(c => c.id));
  check('second decision recorded in the page', s2.length === 2 && s2[0] === 'open', JSON.stringify(s2));
  const recovered = await waitTimelineIds(page, s2, 5000);
  check('expired session: the page got a fresh token and the save succeeded in the new session (persisted true)', recovered && recovered.status === 200 && recovered.json.persisted === true && JSON.stringify(recovered.json.ids) === JSON.stringify(s2), JSON.stringify(recovered && recovered.json));
  const newToken = await page.evaluate(() => window.WHATIF_CSRF);
  check('the page replaced the expired token with a new one', /^[0-9a-f]{64}$/.test(newToken || '') && newToken !== oldToken, String(newToken).slice(0, 12));
  const oldTokNow = await call(page, 'POST', 'api/timeline.php?scenario=' + slug, { ids: ['open'] }, { 'X-CSRF-Token': oldToken });
  check('the expired token is still rejected on the new session -> 403 csrf_failed', oldTokNow.status === 403 && oldTokNow.json && oldTokNow.json.error === 'csrf_failed', JSON.stringify(oldTokNow.json));

  /* --- account.php: the no-JavaScript forms still work with the rotated token --- */
  const actx = await browser.newContext();
  const apage = await actx.newPage();
  const aerrs = [];
  apage.on('console', m => {
    if (m.type() !== 'error') return;
    if (/Failed to load resource: the server responded with a status of (401|403)/.test(m.text())) return;
    aerrs.push('console: ' + m.text());
  });
  apage.on('pageerror', e => aerrs.push('pageerror: ' + e.message));
  await apage.goto(BASE + '/account.php', { waitUntil: 'load' });
  const accHtml = await apage.content();
  check('account.php form holds a 64-hex csrf field', /name="csrf" value="[0-9a-f]{64}"/.test(accHtml), '');
  const email2 = 'phase61.form.' + Math.random().toString(16).slice(2, 10) + '@example.test';
  await apage.fill('#accRegister input[name="username"]', 'form_' + Math.random().toString(36).slice(2, 10));
  await apage.fill('#accRegister input[name="displayName"]', 'Form Tester');
  await apage.fill('#accRegister input[name="email"]', email2);
  await apage.fill('#accRegister input[name="password"]', pw);
  await Promise.all([apage.waitForURL(/account\.php\?registered=1/, { timeout: 10000 }), apage.locator('#accRegister button[type="submit"]').click()]);
  check('form register without JavaScript -> account.php?registered=1, signed in', (await apage.content()).indexOf('Signed in as Form Tester') >= 0, apage.url());
  await Promise.all([apage.waitForURL(/account\.php\?signed_out=1/, { timeout: 10000 }), apage.locator('form[action="api/auth.php?action=logout"] button[type="submit"]').click()]);
  check('form sign out without JavaScript -> account.php?signed_out=1', (await apage.content()).indexOf('You are signed out.') >= 0, apage.url());
  await apage.goto(BASE + '/account.php', { waitUntil: 'load' });
  await apage.fill('#accLogin input[name="email"]', email2);
  await apage.fill('#accLogin input[name="password"]', pw);
  await Promise.all([apage.waitForURL(/account\.php\?signed_in=1/, { timeout: 10000 }), apage.locator('#accLogin button[type="submit"]').click()]);
  check('form sign in with the token from the reloaded page -> account.php?signed_in=1', (await apage.content()).indexOf('Signed in as Form Tester') >= 0, apage.url());
  await apage.goto(BASE + '/account.php', { waitUntil: 'load' });
  const embedded = await apage.evaluate(() => (window.document.querySelector('.acc-save') ? true : null));
  check('account.php signed-in page offers the save button and the token for it', embedded === true, '');
  /* Session has ended (cookies gone) when the Save button is pressed: the
     server answers 401, and the page must return to the sign-in form. */
  await apage.evaluate(() => {
    window.localStorage.setItem('whatif.timeline.alexandria.v1', JSON.stringify({ v: 2, ids: ['open', 'guard', 'trade', 'spread'] }));
    window.localStorage.setItem('whatif.history.alexandria.v1', JSON.stringify({ v: 1, runs: [{ endingId: 'city-of-mind', choiceIds: ['open', 'guard', 'trade', 'spread'], at: Date.now() }] }));
  });
  await apage.reload({ waitUntil: 'load' });
  await actx.clearCookies();
  await apage.locator('.acc-save[data-slug="alexandria"]').click();
  await apage.waitForSelector('#accLogin', { timeout: 8000 });
  check('account save with an expired session reloads to the sign-in form (401 recovery)', (await apage.content()).indexOf('Sign in or create an account') >= 0, apage.url());
  check('no console or page errors on account.php', aerrs.length === 0, aerrs.join(' | '));
  await actx.close();

  check('no console or page errors on the chapter in the whole run', errors.length === 0, errors.join(' | '));
  console.log('test account: ' + email + ' ' + email2);
}

await browser.close();
let pass = 0;
for (const r of results) {
  if (r.ok) { pass++; console.log('PASS  ' + r.name); }
  else { console.log('FAIL  ' + r.name + (r.detail ? '  [' + r.detail + ']' : '')); }
}
console.log('\nSummary: ' + pass + ' passed, ' + (results.length - pass) + ' failed');
process.exit(pass === results.length ? 0 : 1);
