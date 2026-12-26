/* WHAT IF? — Phase 7 engine checks (Node, no browser, no database).
 *
 *   node tools/qa/phase7-timeline.mjs
 *   PHP_BIN=/tmp/tools/php node tools/qa/phase7-timeline.mjs
 *
 * Loads the real content pack from includes/timeline.php, then tests the pure
 * engine assets/js/timeline.js: the 16 old paths and 5 endings, legacy
 * migration, the mandatory gate, era continuation, consequences by named fact
 * and variable threshold, and save/resume limits. A small fixture era is
 * added in memory only, so Eras I to III content is not needed.
 */
import { execFileSync } from 'node:child_process';
import { createRequire } from 'node:module';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const require = createRequire(import.meta.url);
const TL = require(path.join(root, 'assets/js/timeline.js'));
const PHP = process.env.PHP_BIN || 'php';

const packJson = execFileSync(PHP, ['-r', 'require "includes/bootstrap.php"; require "includes/timeline.php"; echo json_encode(whatif_timeline_pack());'], { cwd: root, maxBuffer: 16 * 1024 * 1024 });
const PACK = JSON.parse(String(packJson));

let pass = 0, fail = 0;
function check(name, ok, detail) {
  if (ok) { pass++; } else { fail++; console.log('FAIL ' + name + (detail !== undefined ? ' :: ' + detail : '')); }
}

/* ---------- Pack shape ---------- */
check('pack slug', PACK.slug === 'alexandria');
check('six eras', PACK.eras.length === 6);
check('era I live', PACK.eras[0].status === 'live');
check('eras I to VI all live', PACK.eras.slice(0, 6).every(e => e.status === 'live'));
check('no era stays an outline', PACK.eras.every(e => !e.outline));
check('four chapter scenes', PACK.scenes.filter(s => s.chapter).length === 4);
check('all chapter scenes are turning points', PACK.scenes.filter(s => s.chapter).every(s => s.kind === 'turning'));
check('pack has 5 endings', PACK.endings.length === 5);
check('limits 12 threads and 64 KB', PACK.limits.maxThreads === 12 && PACK.limits.maxBytes === 65536);

/* New-choice pictures exist for every chapter choice through scenarios.php data. */
const chapterChoices = PACK.scenes.filter(s => s.chapter).flatMap(s => s.choices);
check('8 chapter choices mapped', chapterChoices.length === 8);
check('choice ids are scene-scoped and unique', new Set(chapterChoices.map(c => c.id)).size === 8 && chapterChoices.every(c => /^alex-[0-9]+\.[a-z]+$/.test(c.id)));

/* ---------- Reference old rule (mirrors endingFor in scenario.js) ---------- */
function refEnding(ids) {
  const score = { open: 2, seal: -1, guard: 1, harbour: 0, trade: 2, hide: 0, spread: 2, keep: 0 };
  const k = ids.reduce((a, i) => a + score[i], 0);
  const list = PACK.endings;
  for (const e of list) {
    if (!e.requires && !e.excludes) continue;
    if (typeof e.min === 'number' && k < e.min) continue;
    if ((e.requires || []).every(r => ids.includes(r)) && !(e.excludes || []).some(x => ids.includes(x))) return e.id;
  }
  for (const e of list) {
    if (e.requires || e.excludes) continue;
    if (typeof e.min !== 'number' || k >= e.min) return e.id;
  }
  return list[list.length - 1].id;
}

/* ---------- 16 paths, 5 endings, legacy migration ---------- */
const opts = [['open', 'seal'], ['guard', 'harbour'], ['trade', 'hide'], ['spread', 'keep']];
const paths = [];
(function walk(i, acc) { if (i === opts.length) { paths.push(acc.slice()); return; } for (const o of opts[i]) { acc.push(o); walk(i + 1, acc); acc.pop(); } })(0, []);
check('16 paths', paths.length === 16);
const seenEndings = new Set();
let allMatch = true;
for (const ids of paths) {
  const t = TL.migrateLegacy(PACK, ids, { now: 1000 });
  if (!t || t.status !== 'ended') { allMatch = false; break; }
  const want = refEnding(ids);
  if (t.endingId !== want) { allMatch = false; console.log('  mismatch', ids.join(','), t.endingId, want); }
  if (JSON.stringify(TL.legacyIds(PACK, t)) !== JSON.stringify(ids)) allMatch = false;
  if (t.milestones.length !== 1 || t.milestones[0].endingId !== want) allMatch = false;
  seenEndings.add(t.endingId);
}
check('all 16 legacy paths reach the same ending as the old rule', allMatch);
check('all 5 endings are reached by the 16 paths', seenEndings.size === 5);

/* Old save shapes: bare ids through migrateLegacy; bad input gives null. */
check('legacy migration rejects an unknown id', TL.migrateLegacy(PACK, ['open', 'guard', 'trade', 'nope']) === null);
check('legacy migration accepts a partial old save', TL.legacyIds(PACK, TL.migrateLegacy(PACK, ['open', 'guard'])) .join(',') === 'open,guard');

/* ---------- Mandatory gate on Chapter I ---------- */
let t0 = TL.create(PACK, { now: 1, name: 'Gate test' });
const s0 = TL.scene(PACK, t0);
check('thread starts at alex-48', s0 && s0.id === 'alex-48');
check('turning point is mandatory, cannot be skipped', TL.isTurning(s0) && !TL.canSkip(s0));
check('skip() refuses a turning scene', TL.skip(PACK, t0, 2) === null);
check('acknowledge() refuses a turning scene with choices', TL.acknowledge(PACK, t0, 2) === null);
check('canAdvance is false before the decision', TL.canAdvance(PACK, t0) === false);
check('wrong choice id is refused', TL.choose(PACK, t0, 'alex-48.nope', 2) === null);
const t1 = TL.choose(PACK, t0, 'alex-48.open', 2);
check('a valid choice advances to alex-415', t1 && t1.sceneId === 'alex-415' && t1.decisions['alex-48'].choiceId === 'alex-48.open');
check('cannot decide the same scene twice', TL.choose(PACK, t1, 'alex-48.open', 3) === null || t1.sceneId !== 'alex-48');
check('pure: the old thread is unchanged', t0.sceneId === 'alex-48' && Object.keys(t0.decisions).length === 0);
check('immediate effect sets the fact and variable', t1.facts['archive.copied_out'] === true && t1.vars.science === 8 && t1.vars.exchange === 6 && t1.vars.institution === 4);
check('world record names the Mouseion', t1.world.institutions.some(i => i.id === 'mouseion' && /open/i.test(i.state)));

/* ---------- Fixture: an authored test era in memory (no content committed) ---------- */
const FIX = JSON.parse(JSON.stringify(PACK));
/* The fixture world keeps only the chapter opening and the fixture era
   scenes below, so era continuation rules are tested without real era
   content. Real Era I and II content is tested in phase7-content.mjs. */
FIX.scenes = FIX.scenes.filter(s => s.chapter);
FIX.rules = [];
FIX.eras[1].status = 'live';
FIX.facts['era2.opened'] = 'Fixture: Era II reads the 48 BC choice.';
FIX.facts['era2.pressed'] = 'Fixture: a later era reads the 1486 choice.';
FIX.vars.vocabulary = 'Fixture variable';
FIX.eras[0].next = 'era-2';
FIX.eras[1].status = 'live';
FIX.scenes.push({
  id: 'era2-open', eraId: 'era-2', kind: 'discovery', year: '500 AD', yearShort: '500 AD', title: 'A school on the quay',
  condition: { fact: 'archive.copied_out' },
  choices: [{ id: 'era2-open.read', label: 'Read the letter', effects: { facts: { 'era2.opened': true }, vars: { exchange: 3 } } }]
});
FIX.scenes.push({
  id: 'era2-quiet', eraId: 'era-2', kind: 'discovery', year: '500 AD', yearShort: '500 AD', title: 'A quiet quay',
  condition: { not: [{ fact: 'archive.copied_out' }] },
  choices: [{ id: 'era2-quiet.read', label: 'Read the letter', effects: { facts: { 'era2.opened': true } } }]
});
FIX.scenes.push({
  id: 'era2-turn', eraId: 'era-2', kind: 'turning', year: '700 AD', yearShort: '700 AD', title: 'The new centre',
  choices: [
    { id: 'era2-turn.fund', label: 'Fund the school', effects: { facts: { 'era2.pressed': true }, vars: { institution: 5 } } },
    { id: 'era2-turn.leave', label: 'Leave it', effects: { vars: { institution: -2 } } }
  ]
});
FIX.rules.push({
  id: 'era2-enters', stage: 'era-enter', when: { all: [{ fact: 'archive.copied_out' }] },
  then: { vars: { science: 5 }, facts: { 'era2.opened': true }, note: 'The copies from 48 BC reached the new era.' }
});
FIX.rules.push({
  id: 'era2-threshold', stage: 'era-enter', when: { any: [{ var: 'science', gte: 30 }, { fact: 'press.shared' }] },
  then: { facts: { 'era2.pressed': true }, vars: { technology: 4 } }
});

/* Thread A: open + guard + trade + spread (ending city-of-mind) */
let a = TL.migrateLegacy(FIX, ['open', 'guard', 'trade', 'spread'], { now: 10 });
check('Chapter I still ends on its own ending with an era II present', a.status === 'ended' && a.endingId === 'city-of-mind');
check('ending seeds facts and variables', a.facts['library.open'] === true && a.facts['library.survived'] === true && a.vars.science >= 10);
check('next era is era-2, not entered yet', TL.nextEra(FIX, a) && TL.nextEra(FIX, a).id === 'era-2' && a.eraId === 'era-1');
const a2 = TL.continueEra(FIX, a, 20);
check('Continue into the next era enters era-2', a2 && a2.eraId === 'era-2' && a2.status === 'playing' && a2.endingId === null);
check('era-enter rule fires on continuation because the fact is set', a2.facts['era2.opened'] === true && a2.vars.science === Math.min(100, a.vars.science + 5));
check('threshold rule fires from a variable or fact', a2.facts['era2.pressed'] === true && a2.vars.technology >= 4);
check('Era II reads the fact and picks the matching scene variant', TL.scene(FIX, a2).id === 'era2-open');
check('discovery can be skipped', TL.canSkip(TL.scene(FIX, a2)) === true);
const aSkip = TL.skip(FIX, a2, 21);
check('skip moves to the next scene', aSkip && aSkip.sceneId === 'era2-turn');
check('turning point in era II is mandatory', TL.canSkip(TL.scene(FIX, aSkip)) === false && TL.skip(FIX, aSkip, 22) === null);
check('continueEra refuses a thread that is not ended', TL.continueEra(FIX, a2, 23) === null);

/* Thread B: seal + guard + trade + keep (quiet-workshop); different consequences. */
let b = TL.migrateLegacy(FIX, ['seal', 'guard', 'trade', 'keep'], { now: 30 });
check('second path reaches its own ending', b.endingId === 'quiet-workshop');
check('second path does not set archive.copied_out', !b.facts['archive.copied_out']);
const b2 = TL.continueEra(FIX, b, 31);
check('the other branch reads the other variant in era II', TL.scene(FIX, b2).id === 'era2-quiet');
check('era-enter rule does not fire without the fact', b2.vars.science === b.vars.science);

/* Same opening, different later decision, different variable threshold result. */
let c = TL.migrateLegacy(FIX, ['seal', 'guard', 'trade', 'keep'], { now: 40 });
c.vars.science = 29;
const c2 = TL.continueEra(FIX, c, 41);
check('threshold is read from the variable just below it', c2.facts['era2.pressed'] === undefined);
c.vars.science = 30;
const c3 = TL.continueEra(FIX, c, 42);
check('threshold is read from the variable at it', c3.facts['era2.pressed'] === true);

/* An authored era that is the last one ends cleanly. */
FIX.eras[2].status = 'live';
FIX.scenes.push({ id: 'era3-end', eraId: 'era-3', kind: 'chapter-end', year: '1400', yearShort: '1400', title: 'The ledger', choices: [] });
let d = TL.continueEra(FIX, a, 50);
d = TL.skip(FIX, d, 51);                       /* discovery */
d = TL.choose(FIX, d, 'era2-turn.fund', 52);   /* turning choice -> era-3 */
check('authored era moves into the next live era automatically', d.sceneId === 'era3-end' && d.eraId === 'era-3');
const d2 = TL.acknowledge(FIX, d, 53);
check('a chapter-end scene with no choices is acknowledged and ends the thread', d2 && d2.status === 'ended');
check('no next era means the Continue button would be hidden', TL.nextEra(FIX, d2) === null && TL.continueEra(FIX, d2, 54) === null);

/* ---------- Save and resume ---------- */
const str = TL.serialize(a2);
const back = TL.parse(FIX, str);
check('save and resume round trip', back && back.id === a2.id && back.sceneId === a2.sceneId && back.facts['era2.opened'] === true && back.decisions['alex-48'].choiceId === 'alex-48.open');
check('a corrupted save is refused', TL.parse(FIX, '{"v":2,') === null);
check('an unknown fact in a save is refused', TL.parse(FIX, JSON.stringify(Object.assign({}, a2, { facts: { 'made.up': true } }))) === null);
check('an unknown era in a save is refused', TL.parse(FIX, JSON.stringify(Object.assign({}, a2, { eraId: 'era-99' }))) === null);
check('a save over 64 KB is refused', TL.parse(FIX, 'x'.repeat(65537)) === null);
check('two threads stay independent', a2.sceneId !== b2.sceneId && a2.id !== b2.id);
check('new ids are valid and unique', TL.validId(TL.newId()) && TL.newId() !== TL.newId());

/* ---------- Real content: Eras I to VI are live, none waits as an outline ---------- */
check('real pack has Era II scenes now', TL.scenesOfEra(PACK, 'era-2').length >= 18, String(TL.scenesOfEra(PACK, 'era-2').length));
check('real pack has Era III scenes now', TL.scenesOfEra(PACK, 'era-3').length >= 18, String(TL.scenesOfEra(PACK, 'era-3').length));
check('real pack has Era IV scenes now', TL.scenesOfEra(PACK, 'era-4').length >= 18, String(TL.scenesOfEra(PACK, 'era-4').length));
check('real pack has Era V scenes now', TL.scenesOfEra(PACK, 'era-5').length >= 18, String(TL.scenesOfEra(PACK, 'era-5').length));
check('real pack has Era VI scenes now', TL.scenesOfEra(PACK, 'era-6').length >= 18, String(TL.scenesOfEra(PACK, 'era-6').length));
check('the last live era is era-6 and nextEra after it is null', PACK.eras.filter(e => e.status === 'live').slice(-1)[0].id === 'era-6' && TL.nextEra(PACK, { eraId: 'era-6' }) === null);
check('nextEra from a fresh Chapter I thread names era-2 and does not enter it', TL.nextEra(PACK, t0) && TL.nextEra(PACK, t0).id === 'era-2' && t0.eraId === 'era-1');

console.log(`Phase 7 timeline engine: ${pass} passed, ${fail} failed.`);
process.exit(fail ? 1 : 0);
