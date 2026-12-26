/* WHAT IF? — Phase 6 audio checks.
   Needs Playwright with Chromium. Not loaded by the site.

   What this can and cannot prove: a headless browser has no speakers and no
   installed speech voices. These checks therefore verify everything that is
   machine-checkable: the Web Audio graph and gain values, volume mapping,
   fade and crossfade timing, ducking, mute/suspend, first-gesture start and
   persistence, plus the narration state machine, line highlighting,
   pronunciation respellings and pause fallback against a scripted speech
   engine. "Sounds good by ear" still needs a human listener; see
   docs/audio-listening-checklist.md.

   Usage (from a folder where "playwright" is installed):
     BASE=http://127.0.0.1:8099 node tools/qa/phase6-audio.mjs
*/
import { chromium } from 'playwright';
import fs from 'node:fs';

const BASE = process.env.BASE || 'http://127.0.0.1:8099';
const PAGE_URL = BASE + '/scenario.php?slug=alexandria';
const SCREENSHOT_DIR = process.env.OUT || '';
const browser = await chromium.launch({ args: ['--no-sandbox', '--disable-gpu', '--disable-dev-shm-usage'] });
const results = [];
function check(name, ok, detail) { results.push({ name, ok: !!ok, detail: detail === undefined ? '' : String(detail) }); }
const near = (a, b, tol) => typeof a === 'number' && Math.abs(a - b) <= tol;
const sleep = (ms) => new Promise(r => setTimeout(r, ms));

async function open(vp, opts = {}) {
  const ctx = await browser.newContext({ viewport: vp, reducedMotion: 'reduce', hasTouch: !!opts.touch, isMobile: !!opts.mobile });
  if (opts.init) await ctx.addInitScript(opts.init);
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
async function setRange(page, id, value) {
  await page.evaluate(([sel, v]) => {
    const el = document.getElementById(sel);
    el.value = String(v);
    el.dispatchEvent(new Event('input', { bubbles: true }));
  }, [id, value]);
}

/* ================================================================ A. sound */
{
  const { ctx, page, errors } = await open({ width: 390, height: 844 }, { touch: true, mobile: true });
  await page.goto(PAGE_URL, { waitUntil: 'load' });
  await page.waitForFunction(() => window.WhatifGame && window.WhatifSound);
  const s0 = await page.evaluate(() => ({ on: window.WhatifSound.isOn(), st: window.WhatifSound.contextState(), label: document.getElementById('soundLabel').textContent, pressed: document.getElementById('soundToggle').getAttribute('aria-pressed') }));
  check('A1. before any tap: sound off, no AudioContext created, label "Sound off"', s0.on === false && s0.st === 'none' && s0.label === 'Sound off' && s0.pressed === 'false', JSON.stringify(s0));

  await page.locator('#soundToggle').tap();
  await page.waitForFunction(() => window.WhatifSound.contextState() === 'running', null, { timeout: 4000 });
  await sleep(950);
  const s1 = await page.evaluate(() => ({ on: window.WhatifSound.isOn(), st: window.WhatifSound.contextState(), lv: window.WhatifSound.levels(), label: document.getElementById('soundLabel').textContent }));
  check('A2. touch tap turns sound on and the AudioContext runs', s1.on === true && s1.st === 'running' && s1.label === 'Sound on', JSON.stringify({ on: s1.on, st: s1.st, label: s1.label }));
  check('A3. master bus settles at 0.78 after fade-in', near(s1.lv.master, 0.78, 0.02), 'master=' + s1.lv.master);
  check('A4. default volumes map to bus gains (music 50 -> 0.148, sfx 65 -> 0.356)', near(s1.lv.music, 0.1485, 0.02) && near(s1.lv.sfx, 0.3563, 0.03), JSON.stringify(s1.lv));
  check('A5. scene 1 mood "fire" builds generators (noise, pad, crackle timer)', s1.lv.mood === 'fire' && s1.lv.nodes >= 2 && s1.lv.timers >= 1, JSON.stringify({ mood: s1.lv.mood, nodes: s1.lv.nodes, timers: s1.lv.timers }));

  /* Volume sliders */
  await page.locator('#soundMix').tap();
  const panelOpen = await page.evaluate(() => !document.getElementById('soundPanel').hidden);
  check('A6. sound settings panel opens', panelOpen);
  await setRange(page, 'sndMusic', 100);
  await sleep(900);
  let lv = await page.evaluate(() => ({ lv: window.WhatifSound.levels(), txt: document.getElementById('sndMusicOut').textContent, aria: document.getElementById('sndMusic').getAttribute('aria-valuetext') }));
  check('A7. music slider at 100 -> music bus 0.42, output text and aria-valuetext updated', near(lv.lv.music, 0.42, 0.03) && lv.txt === '100' && lv.aria === '100 percent', JSON.stringify(lv));
  await setRange(page, 'sndMusic', 0);
  await sleep(1700);
  lv = await page.evaluate(() => ({ lv: window.WhatifSound.levels(), txt: document.getElementById('sndMusicOut').textContent, aria: document.getElementById('sndMusic').getAttribute('aria-valuetext') }));
  check('A8. music slider at 0 -> music bus silent (<= 0.003 after 1.7 s fade, factor 0.0001 target)', lv.lv.music <= 0.003 && lv.txt === '0' && lv.aria === '0 percent', JSON.stringify(lv));
  await setRange(page, 'sndSfx', 100);
  await sleep(900);
  lv = await page.evaluate(() => window.WhatifSound.levels());
  check('A9. effects slider at 100 -> sfx bus 0.68', near(lv.sfx, 0.68, 0.03), 'sfx=' + lv.sfx);
  await setRange(page, 'sndMusic', 40);
  await setRange(page, 'sndSfx', 60);
  await sleep(900);
  lv = await page.evaluate(() => window.WhatifSound.levels());
  check('A10. sliders at music 40 / sfx 60 -> 0.106 / 0.316', near(lv.music, 0.1062, 0.02) && near(lv.sfx, 0.3161, 0.025), JSON.stringify({ music: lv.music, sfx: lv.sfx }));

  /* One-shot effects on cue: no exceptions, context keeps running */
  const fx = await page.evaluate(() => {
    try { window.WhatifSound.choice(); window.WhatifSound.shift(); window.WhatifSound.tick(); window.WhatifSound.chime(); window.WhatifSound.back(); return { err: '', st: window.WhatifSound.contextState() }; }
    catch (e) { return { err: String(e && e.message || e), st: window.WhatifSound.contextState() }; }
  });
  check('A11. choice, shift, tick, chime and back effects fire without error', fx.err === '' && fx.st === 'running', JSON.stringify(fx));

  /* Mute: master fades to 0, generators stop, context suspends */
  await page.locator('#soundMute').tap();
  await sleep(650);
  const m1 = await page.evaluate(() => ({ on: window.WhatifSound.isOn(), st: window.WhatifSound.contextState(), lv: window.WhatifSound.levels(), label: document.getElementById('soundLabel').textContent }));
  check('A12. mute button fades master to 0, stops all generators and suspends the context', m1.on === false && m1.label === 'Sound off' && m1.lv.master <= 0.02 && m1.lv.nodes === 0 && m1.lv.timers === 0 && m1.st === 'suspended', JSON.stringify({ on: m1.on, st: m1.st, master: m1.lv.master, nodes: m1.lv.nodes, timers: m1.lv.timers }));
  await page.locator('#soundToggle').tap();
  await page.waitForFunction(() => window.WhatifSound.contextState() === 'running', null, { timeout: 4000 }).catch(() => {});
  await sleep(400);
  const m2 = await page.evaluate(() => ({ on: window.WhatifSound.isOn(), st: window.WhatifSound.contextState(), lv: window.WhatifSound.levels() }));
  check('A13. turning sound on again after mute resumes the same context', m2.on === true && m2.st === 'running' && m2.lv.nodes >= 2, JSON.stringify({ on: m2.on, st: m2.st, nodes: m2.lv.nodes }));

  /* Scene transition: 300 ms fade-down, swap generators, fade-up to the new mood */
  await page.locator('#soundPanel').evaluate(el => { el.hidden = true; });
  await page.locator('.choice').first().click();
  await waitIdle(page);
  const samples = [];
  for (let i = 0; i < 24; i++) {
    samples.push(await page.evaluate(() => { const l = window.WhatifSound.levels(); return { music: l.music, sfx: l.sfx, mood: l.mood, nodes: l.nodes }; }));
    await sleep(45);
  }
  const minMusic = Math.min(...samples.map(s => s.music));
  const last = samples[samples.length - 1];
  check('A14. scene change crossfades: buses dip toward silence, then rise to the new mood level', minMusic < 0.06 && last.mood === 'crowd' && near(last.music, 0.1062, 0.03) && near(last.sfx, 0.3161, 0.03) && samples.some(s => s.nodes >= 1), JSON.stringify({ minMusic: +minMusic.toFixed(4), last: { music: +last.music.toFixed(4), sfx: +last.sfx.toFixed(4), mood: last.mood, nodes: last.nodes } }));

  /* Persistence: settings survive a reload; sound still waits for a gesture */
  await page.reload({ waitUntil: 'load' });
  await page.waitForFunction(() => window.WhatifGame && window.WhatifSound);
  const p0 = await page.evaluate(() => ({ on: window.WhatifSound.isOn(), st: window.WhatifSound.contextState(), music: document.getElementById('sndMusic').value, sfx: document.getElementById('sndSfx').value }));
  check('A15. after reload with saved "on": still off and no AudioContext until a gesture; slider values restored', p0.on === false && p0.st === 'none' && p0.music === '40' && p0.sfx === '60', JSON.stringify(p0));
  await page.locator('#soundToggle').tap();
  await page.waitForFunction(() => window.WhatifSound.contextState() === 'running', null, { timeout: 4000 });
  await sleep(900);
  const p1 = await page.evaluate(() => ({ on: window.WhatifSound.isOn(), st: window.WhatifSound.contextState(), lv: window.WhatifSound.levels() }));
  check('A16. first tap starts the saved sound once (it does not toggle straight back off) and uses the saved volumes', p1.on === true && p1.st === 'running' && near(p1.lv.music, 0.1062, 0.03) && near(p1.lv.sfx, 0.3161, 0.03), JSON.stringify({ on: p1.on, st: p1.st, music: p1.lv.music, sfx: p1.lv.sfx }));
  check('A17. sound block: no console errors', errors.length === 0, errors.slice(0, 3).join(' | '));
  await ctx.close();
}

/* ====================================== B. narration against a mock voice */
const MOCK_SPEECH = (voiceCount) => `
(() => {
  const M = { spoken: [], dur: 110, ignorePause: false, synthPaused: false, speaking: false, current: null };
  const voices = (${voiceCount} === 2)
    ? [{ name: 'Mock Natural', lang: 'en-US', localService: false, default: true }, { name: 'Mock Local', lang: 'en-GB', localService: true, default: false }]
    : [];
  let cur = null, timer = null, endTimer = null, endAt = 0, remaining = 0;
  /* Like a real browser, pause() freezes the current line and resume()
     finishes the time that was left. */
  function finishLine() {
    if (!cur) return;
    const u = cur; cur = null; remaining = 0; endTimer = null;
    M.speaking = false; synth._speaking = false;
    u.onend && u.onend({});
  }
  function armEnd(ms) {
    clearTimeout(endTimer);
    endAt = Date.now() + ms;
    endTimer = setTimeout(finishLine, ms);
  }
  class Utt { constructor(t) { this.text = t; this.rate = 1; this.pitch = 1; this.volume = 1; this.lang = ''; this.voice = null; } }
  const synth = {
    getVoices() { return voices; },
    speak(u) {
      M.spoken.push(u.text); M.current = u; cur = u;
      if (!voices.length) { M.speaking = true; synth._speaking = true; setTimeout(() => { synth._speaking = false; M.speaking = false; u.onerror && u.onerror({ error: 'synthesis-unavailable' }); }, 20); return; }
      M.speaking = true; synth._speaking = true; M.synthPaused = false;
      clearTimeout(timer); clearTimeout(endTimer);
      timer = setTimeout(() => { if (cur === u) u.onstart && u.onstart({}); }, 5);
      remaining = M.dur;
      armEnd(M.dur);
    },
    pause() {
      if (M.ignorePause) return;
      if (!M.synthPaused && cur && endTimer) { clearTimeout(endTimer); endTimer = null; remaining = Math.max(20, endAt - Date.now()); }
      M.synthPaused = true;
    },
    resume() {
      if (!M.synthPaused) return;
      M.synthPaused = false;
      if (cur && !endTimer && remaining > 0) armEnd(remaining);
    },
    cancel() { clearTimeout(timer); clearTimeout(endTimer); cur = null; remaining = 0; M.speaking = false; synth._speaking = false; M.synthPaused = false; },
    get speaking() { return !!synth._speaking && !M.synthPaused; },
    get pending() { return false; },
    get paused() { return M.synthPaused; },
    addEventListener() {}, removeEventListener() {}
  };
  Object.defineProperty(window, 'speechSynthesis', { value: synth, configurable: true });
  window.SpeechSynthesisUtterance = Utt;
  window.__mock = M;
})();`;

{
  const { ctx, page, errors } = await open({ width: 1440, height: 1000 }, { init: MOCK_SPEECH(2) });
  await page.goto(PAGE_URL, { waitUntil: 'load' });
  await page.waitForFunction(() => window.WhatifGame && window.WhatifNarrator && window.__mock);
  await page.waitForTimeout(400);
  await page.evaluate(() => { window.__mock.dur = 500; });
  const v0 = await page.evaluate(() => ({ status: window.WhatifNarrator.status(), supported: window.WhatifNarrator.supported, voices: window.WhatifNarrator.voices().length, options: [...document.querySelectorAll('#narrVoice option')].map(o => o.textContent), current: (window.WhatifNarrator.currentVoice() || {}).name, note: document.getElementById('narrNote').textContent }));
  check('B1. mock speech engine is detected; voices are ranked (Natural/online first) and listed', v0.supported === true && v0.voices === 2 && v0.options.length === 2 && v0.current === 'Mock Natural' && /Mock Natural/.test(v0.options[0]) && !/no installed speech voices/i.test(v0.note), JSON.stringify(v0));

  /* Enable sound first so ducking can be measured */
  await page.locator('#soundToggle').click();
  await page.waitForFunction(() => window.WhatifSound.contextState() === 'running', null, { timeout: 4000 });
  await sleep(700);
  const preDuck = await page.evaluate(() => window.WhatifSound.levels());

  await page.locator('#narrOn').check({ force: true });
  await page.waitForFunction(() => window.__mock.spoken.length >= 1 && window.WhatifNarrator.status() === 'speaking', null, { timeout: 4000 });
  await sleep(160);
  const early = await page.evaluate(() => ({ hl: [...document.querySelectorAll('#storyBody .beat')].findIndex(b => b.classList.contains('is-speaking')), aria: document.querySelector('#storyBody .beat')?.getAttribute('aria-current'), spoken0: window.__mock.spoken[0] }));
  await sleep(600);
  const n1 = await page.evaluate(() => {
    const beats = [...document.querySelectorAll('#storyBody .beat')];
    return {
      status: window.WhatifNarrator.status(), controls: !document.getElementById('narrControls').hidden,
      hl: beats.findIndex(b => b.classList.contains('is-speaking')), aria: beats[0] && beats[0].getAttribute('aria-current'),
      spoken: window.__mock.spoken.slice(), lv: window.WhatifSound.levels(), label: document.getElementById('narrPlayLabel').textContent,
      rate: window.__mock.current ? window.__mock.current.rate : null, pitch: window.__mock.current ? window.__mock.current.pitch : null,
      voice: window.__mock.current && window.__mock.current.voice ? window.__mock.current.voice.name : null
    };
  });
  check('B2. narration switch starts speech: status speaking, controls shown, first beat highlighted first', n1.status === 'speaking' && n1.controls && early.hl === 0 && early.aria === 'true' && n1.label === 'Pause', JSON.stringify({ status: n1.status, earlyHl: early.hl, label: n1.label }));
  check('B3. pronunciations: "Caesar\'s" is spoken "See-zerz", the raw name is not sent', /^See-zerz fleet is burning/.test(n1.spoken[0]) && !/Caesar/.test(n1.spoken[0]), n1.spoken[0]);
  check('B4. delivery: fire mood rate 1.04, pitch 0.92, ranked voice used', near(n1.rate, 1.04, 0.01) && near(n1.pitch, 0.92, 0.01) && n1.voice === 'Mock Natural', JSON.stringify({ rate: n1.rate, pitch: n1.pitch, voice: n1.voice }));
  check('B5. ducking while speaking: music drops to 0.22x and effects to 0.55x', n1.lv.ducked === true && near(n1.lv.music, preDuck.music * 0.22, 0.012) && near(n1.lv.sfx, preDuck.sfx * 0.55, 0.02), JSON.stringify({ ducked: n1.lv.ducked, music: n1.lv.music, expected: preDuck.music * 0.22, sfx: n1.lv.sfx, sfxExpected: preDuck.sfx * 0.55 }));

  /* Pause and resume. Wait for the next line to begin so the pause lands
     inside a line, not in the silent gap between two lines. */
  await page.waitForFunction(() => window.__mock.spoken.length >= 2, null, { timeout: 4000 });
  await page.locator('#narrPlay').click();
  await sleep(80);
  const pa = await page.evaluate(() => ({ status: window.WhatifNarrator.status(), label: document.getElementById('narrPlayLabel').textContent, lv: window.WhatifSound.levels(), hl: [...document.querySelectorAll('#storyBody .beat')].findIndex(b => b.classList.contains('is-speaking')) }));
  /* the highlighted beat can be any of the four lines at this moment; remember it */
  const pausedBeat = pa.hl;
  await sleep(700);
  const pa2 = await page.evaluate(() => ({ lv: window.WhatifSound.levels(), status: window.WhatifNarrator.status() }));
  check('B6. pause: status paused, button reads Resume, highlight stays on the paused line, music ducking releases', pa.status === 'paused' && pa.label === 'Resume' && pausedBeat >= 0 && pa.lv.ducked === false && pa2.status === 'paused' && near(pa2.lv.music, preDuck.music, 0.025), JSON.stringify({ status: pa2.status, label: pa.label, hl: pa.hl, music: pa2.lv.music, expected: preDuck.music }));
  await page.locator('#narrPlay').click();
  await page.waitForFunction(() => window.WhatifNarrator.status() === 'speaking', null, { timeout: 3000 });
  await sleep(150);
  const re = await page.evaluate((pb) => ({ status: window.WhatifNarrator.status(), lv: window.WhatifSound.levels(), label: document.getElementById('narrPlayLabel').textContent, hl: [...document.querySelectorAll('#storyBody .beat')].findIndex(b => b.classList.contains('is-speaking')), pb }), pausedBeat);
  check('B7. resume: speaking again, ducking back on, button reads Pause, same line still highlighted', re.status === 'speaking' && re.lv.ducked === true && re.label === 'Pause' && re.hl === pausedBeat, JSON.stringify({ status: re.status, ducked: re.lv.ducked, label: re.label, hl: re.hl, pb: pausedBeat }));

  /* Let scene 1 finish: 4 lines to 'ended' */
  await page.waitForFunction(() => window.WhatifNarrator.status() === 'ended', null, { timeout: 14000 });
  await sleep(800);
  const end = await page.evaluate(() => ({ status: window.WhatifNarrator.status(), label: document.getElementById('narrPlayLabel').textContent, hl: document.querySelectorAll('#storyBody .beat.is-speaking').length, lv: window.WhatifSound.levels(), spoken: window.__mock.spoken.slice() }));
  /* Scene 1 has three beats; with a faithful pause the line is not spoken twice. */
  check('B8. natural end: status ended, button "Listen again", highlight cleared, all 3 lines spoken once each', end.status === 'ended' && end.label === 'Listen again' && end.hl === 0 && end.spoken.length === 3, JSON.stringify({ status: end.status, label: end.label, hl: end.hl, lines: end.spoken.length }));
  check('B9. ducking releases after the last line (music back to full level)', end.lv.ducked === false && near(end.lv.music, preDuck.music, 0.025), JSON.stringify({ ducked: end.lv.ducked, music: end.lv.music, expected: preDuck.music }));

  /* Speed control */
  await page.evaluate(() => { const el = document.getElementById('narrRate'); el.value = '1.3'; el.dispatchEvent(new Event('change', { bubbles: true })); });
  const rt = await page.evaluate(() => window.WhatifNarrator.rate());
  check('B10. speed control stores 1.3x', rt === 1.3, 'rate=' + rt);

  /* Scene change: narration restarts on the new scene, new lines, pronunciation, speed applied */
  await page.locator('.choice').first().click();
  await waitIdle(page);
  await page.waitForFunction(() => window.__mock.spoken.length >= 4, null, { timeout: 5000 });
  await sleep(60);
  const s2 = await page.evaluate(() => ({ spoken: window.__mock.spoken.slice(3), status: window.WhatifNarrator.status(), rate: window.__mock.current ? window.__mock.current.rate : null, hl: [...document.querySelectorAll('#storyBody .beat')].findIndex(b => b.classList.contains('is-speaking')) }));
  check('B11. new scene with narration on starts reading the new beats; "Hypatia" is spoken "Hy-pay-shuh"', s2.status === 'speaking' && s2.hl === 0 && /^Hy-pay-shuh teaches/.test(s2.spoken[0]) && !/Hypatia/.test(s2.spoken[0]), s2.spoken[0]);
  check('B12. speed multiplies the scene mood rate (1.3 x 0.92 crowd = 1.196)', near(s2.rate, 1.196, 0.01), 'rate=' + s2.rate);

  /* Pause that the browser ignores: cancel and restart the line on resume */
  await page.evaluate(() => { window.__mock.ignorePause = true; });
  await page.locator('#narrPlay').click();
  await sleep(260);
  const np1 = await page.evaluate(() => ({ status: window.WhatifNarrator.status(), synthPaused: window.__mock.synthPaused, n: window.__mock.spoken.length, hl: [...document.querySelectorAll('#storyBody .beat')].findIndex(b => b.classList.contains('is-speaking')) }));
  await page.locator('#narrPlay').click();
  await page.waitForFunction((n) => window.__mock.spoken.length > n, np1.n, { timeout: 3000 }).catch(() => {});
  await sleep(200);
  const np2 = await page.evaluate(() => ({ status: window.WhatifNarrator.status(), synthPaused: window.__mock.synthPaused, n: window.__mock.spoken.length, hl: [...document.querySelectorAll('#storyBody .beat')].findIndex(b => b.classList.contains('is-speaking')) }));
  check('B13. browser ignores pause(): narrator cancels and restarts the same line on resume', np1.status === 'paused' && np2.status === 'speaking' && np2.n > np1.n && np1.hl >= 0 && np2.hl === np1.hl, JSON.stringify({ paused: np1.status, after: np2.status, before: np1.n, afterN: np2.n, hl: np2.hl, was: np1.hl }));
  await page.evaluate(() => { window.__mock.ignorePause = false; });

  /* Walk to scene 3 (642) and scene 4 (1486) for more names */
  await page.locator('.choice').first().click(); await waitIdle(page);
  await page.waitForFunction(() => window.__mock.spoken.some(t => /Am-ruh/.test(t)), null, { timeout: 6000 }).catch(() => {});
  const s3 = await page.evaluate(() => window.__mock.spoken.filter(t => /Am-ruh|Byzantine/.test(t)));
  check('B14. 642 AD: "Amr ibn al-As" line is read "Am-ruh ib-nul Aas ..." (phonetic line text)', s3.length >= 1 && !s3.some(t => /\bAmr\b/.test(t)), s3[0] || '(none)');
  await page.locator('.choice').first().click(); await waitIdle(page);
  await page.waitForFunction(() => window.__mock.spoken.some(t => /Air-hart|You-klid/.test(t)), null, { timeout: 6000 }).catch(() => {});
  const s4 = await page.evaluate(() => window.__mock.spoken.filter(t => /Air-hart|You-klid/.test(t)));
  check('B15. 1486: "Air-hart Rat-dolt" and "You-klid" are what the voice receives', s4.some(t => /Air-hart Rat-dolt/.test(t)) && s4.some(t => /You-klid/.test(t)), s4[0] || '(none)');

  /* Turn narration off: stops at once, clears highlight, releases ducking */
  await page.locator('#narrOn').uncheck({ force: true });
  await sleep(350);
  const off = await page.evaluate(() => ({ status: window.WhatifNarrator.status(), controls: document.getElementById('narrControls').hidden, hl: document.querySelectorAll('#storyBody .beat.is-speaking').length, lv: window.WhatifSound.levels(), state: document.getElementById('narrState').textContent }));
  check('B16. switching narration off: status idle, controls hidden, highlight cleared, ducking released', off.status === 'idle' && off.controls === true && off.hl === 0 && off.lv.ducked === false && off.state === 'Off', JSON.stringify({ status: off.status, hl: off.hl, ducked: off.lv.ducked, state: off.state }));

  /* Ending: "Mouseion" respelling */
  await page.locator('.choice').first().click(); await waitIdle(page);
  await page.locator('#narrOn').check({ force: true });
  await page.waitForFunction(() => window.__mock.spoken.some(t => /Moo-say-on/.test(t)), null, { timeout: 8000 }).catch(() => {});
  const fin = await page.evaluate(() => window.__mock.spoken.filter(t => /Mouseion|Moo-say-on|Hypatia|Hy-pay-shuh/.test(t)).slice(-2));
  check('B17. ending: "Mouseion" is spoken "Moo-say-on" and "Hypatia\'s" becomes "Hy-pay-shuh\'z"', fin.some(t => /Moo-say-on/.test(t)) && fin.some(t => /Hy-pay-shuh/.test(t)), fin.join(' || '));
  if (SCREENSHOT_DIR) { try { await page.screenshot({ path: SCREENSHOT_DIR + '/audio-narration-playing.png', fullPage: false }); } catch (e) {} }
  check('B18. narration block: no console errors', errors.length === 0, errors.slice(0, 3).join(' | '));
  await ctx.close();
}

/* ==================================== C. device with zero speech voices */
{
  const { ctx, page, errors } = await open({ width: 1440, height: 1000 }, { init: MOCK_SPEECH(0) });
  await page.goto(PAGE_URL, { waitUntil: 'load' });
  await page.waitForFunction(() => window.WhatifGame && window.WhatifNarrator && window.__mock);
  await page.waitForTimeout(400);
  const z0 = await page.evaluate(() => ({ voices: window.WhatifNarrator.voices().length, note: document.getElementById('narrNote').textContent, option: document.querySelector('#narrVoice option') && document.querySelector('#narrVoice option').textContent }));
  check('C1. zero voices: note says no installed speech voices, list shows "No voices installed"', z0.voices === 0 && /no installed speech voices/i.test(z0.note) && /No voices installed/.test(z0.option || ''), JSON.stringify(z0));
  await page.locator('#narrOn').check({ force: true });
  await sleep(1400);
  const z1 = await page.evaluate(() => ({ status: window.WhatifNarrator.status(), spoken: window.__mock.spoken.length, hl: document.querySelectorAll('#storyBody .beat.is-speaking').length }));
  check('C2. zero voices: turning narration on ends quietly without a stuck highlight or error', ['ended', 'idle'].includes(z1.status) && z1.hl === 0 && errors.length === 0, JSON.stringify({ z1, errors: errors.slice(0, 2) }));
  await ctx.close();
}

const failed = results.filter(r => !r.ok);
for (const r of results) console.log((r.ok ? 'PASS ' : 'FAIL ') + r.name + (r.ok ? '' : '  -> ' + r.detail));
console.log(`\nSUMMARY ${results.length - failed.length}/${results.length} passed`);
fs.writeFileSync(process.env.RESULTS || '/tmp/phase6-audio-results.json', JSON.stringify(results, null, 1));
await browser.close();
process.exit(failed.length ? 1 : 0);
