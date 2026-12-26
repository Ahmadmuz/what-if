/* WHAT IF? — Phase 7 Stage 5 content checks (Node, no browser, no database).
 *
 *   PHP_BIN=/tmp/tools/php node tools/qa/phase7-content.mjs
 *
 * Uses the real content pack and the real engine. Plays every path through
 * the authored eras with a depth-first search and checks:
 *   - per-era counts: scenes, turning points, discoveries, choices, leads
 *   - data validity: ids, declared facts and vars, registered images, labels
 *   - every turning point opens a lead; most leads are resolved in the era
 *   - a lead pays off (changes text or options) and can carry across an era
 *   - every era end card shows an open lead and a "next, you will see" line
 *   - branch-specific scenes exist and no single run sees every scene
 *   - no dead ends: every reached scene has an action and every run ends cleanly
 */
import { execFileSync } from 'node:child_process';
import { createRequire } from 'node:module';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const require = createRequire(import.meta.url);
const TL = require(path.join(root, 'assets/js/timeline.js'));
const PHP = process.env.PHP_BIN || 'php';
const php = (code) => JSON.parse(String(execFileSync(PHP, ['-r', code], { cwd: root, maxBuffer: 32 * 1024 * 1024 })));
const PACK = php('require "includes/bootstrap.php"; require "includes/timeline.php"; echo json_encode(whatif_timeline_pack());');
const REG = php('require "includes/bootstrap.php"; require "includes/timeline.php"; echo json_encode(array_keys(whatif_image_register()["images"]));');

let pass = 0, fail = 0;
function check(name, ok, detail) {
  if (ok) pass++;
  else { fail++; console.log('FAIL ' + name + (detail !== undefined ? ' :: ' + detail : '')); }
}

const byId = {};
PACK.scenes.forEach(s => { byId[s.id] = s; });
const authored = PACK.scenes.filter(s => !s.chapter);
const authoredEras = [...new Set(authored.map(s => s.eraId))];

/* ---------------- Data validity ---------------- */
const ids = new Set();
for (const s of PACK.scenes) {
  check('scene id unique: ' + s.id, !ids.has(s.id)); ids.add(s.id);
  if (s.chapter) continue;
  check('scene era is declared: ' + s.id, PACK.eras.some(e => e.id === s.eraId));
  check('scene year is present: ' + s.id, !!s.year && !!s.yearShort);
  check('scene title is present: ' + s.id, !!s.title);
  check('scene beats present: ' + s.id, Array.isArray(s.beats) && s.beats.length >= 2);
  check('scene says what is documented and what is fiction: ' + s.id, typeof s.note === 'string' && /Documented|Fiction/i.test(s.note));
  check('scene has deeper reading: ' + s.id, Array.isArray(s.deeper) && s.deeper.length >= 1);
  check('scene has sources: ' + s.id, Array.isArray(s.sources) && s.sources.length >= 1 && s.sources.every(x => /^https:\/\//.test(x.u)));
  check('scene plate is registered: ' + s.id, !!s.plate && REG.includes(s.plate), s.plate);
  check('scene kind is known: ' + s.id, ['turning', 'discovery', 'chapter-end'].includes(s.kind));
  const eff = s.effects || {};
  if (s.kind === 'chapter-end') {
    check('chapter-end has no choices: ' + s.id, !s.choices || s.choices.length === 0);
    check('chapter-end card has a next line: ' + s.id, !!(s.card && /^Next, you will see/.test(s.card.next || '')));
    check('chapter-end card names an open lead: ' + s.id, !!(s.card && s.card.lead));
    check('chapter-end is the last scene of its era: ' + s.id,
      PACK.scenes.filter(x => x.eraId === s.eraId).slice(-1)[0].id === s.id);
    continue;
  }
  check('playable scene has 2 or 3 choices: ' + s.id, Array.isArray(s.choices) && s.choices.length >= 2 && s.choices.length <= 3, s.choices && s.choices.length);
  const cids = new Set();
  let setsSomething = false;
  for (const c of s.choices || []) {
    check('choice id scoped to scene: ' + c.id, c.id.startsWith(s.id + '.') && !cids.has(c.id), c.id);
    cids.add(c.id);
    check('choice label and hint: ' + c.id, !!c.label && !!c.hint);
    check('choice image is registered: ' + c.id, !!c.image && REG.includes(c.image), c.image);
    check('choice has an outcome line: ' + c.id, !!c.outcome);
    const e = c.effects || {};
    const setsFact = Object.keys(e.facts || {}).length > 0;
    const setsVar = Object.keys(e.vars || {}).length > 0;
    const setsLead = !!(e.leads && ((e.leads.open || []).length || (e.leads.resolve || []).length));
    check('choice sets or pays off a fact, variable or lead: ' + c.id, setsFact || setsVar || setsLead);
    if (setsFact || setsLead) setsSomething = true;
    for (const f of Object.keys(e.facts || {})) check('fact declared: ' + f + ' (' + c.id + ')', !!PACK.facts[f], f);
    for (const v of Object.keys(e.vars || {})) check('var declared: ' + v + ' (' + c.id + ')', PACK.vars.includes(v), v);
    for (const r of (e.leads && e.leads.resolve) || []) {
      const lr = typeof r === 'string' ? { id: r } : r;
      check('resolved lead has an outcome: ' + lr.id + ' (' + c.id + ')', typeof lr.outcome === 'string' && lr.outcome.length > 10);
    }
  }
  check('playable scene sets a fact or a lead: ' + s.id, setsSomething);
  if (s.kind === 'turning') {
    const opened = ((eff.leads && eff.leads.open) || []).length > 0 || (s.choices || []).every(c => ((c.effects || {}).leads || {}).open && ((c.effects || {}).leads.open || []).length);
    check('turning point opens a lead: ' + s.id, opened);
    check('turning point has choices: ' + s.id, (s.choices || []).length >= 2);
  }
  const scan = (x, where) => {
    if (!x) return;
    const w = JSON.stringify(x);
    for (const m of w.matchAll(/"fact":"([^"]+)"/g)) check('fact declared: ' + m[1] + ' (' + where + ')', !!PACK.facts[m[1]], m[1]);
    for (const m of w.matchAll(/"var":"([^"]+)"/g)) check('var declared: ' + m[1] + ' (' + where + ')', PACK.vars.includes(m[1]), m[1]);
  };
  scan(s.condition, s.id);
  (s.choices || []).forEach(c => scan(c.when, c.id));
}

/* ---------------- Play every path through the authored eras ---------------- */
const legacyScenes = PACK.scenes.filter(s => s.chapter);
function chapterPaths() {
  let list = [TL.create(PACK, { id: 't-content-0001', now: 1 })];
  for (const sc of legacyScenes) {
    const next = [];
    for (const t of list) {
      for (const c of sc.choices) {
        const t2 = TL.choose(PACK, t, c.id, 2);
        if (t2) next.push(t2);
      }
    }
    list = next;
  }
  return list;
}
const chapterEnds = chapterPaths();
check('16 chapter paths reach an ending', chapterEnds.length === 16 && chapterEnds.every(t => t.status === 'ended' && t.endingId));

const reachable = new Set();
const leadOutcomes = {};
const endStates = [];
const deadEnds = [];
const seenEnds = new Set();
const memo = new Map();

/* Only facts and leads that some later scene or option actually reads can
   change the rest of the run, so the search key projects onto them. */
const relFacts = new Set();
for (const s of authored) {
  for (const m of JSON.stringify(s.condition || null).matchAll(/"fact":"([^"]+)"/g)) relFacts.add(m[1]);
  for (const c of s.choices || []) for (const m of JSON.stringify(c.when || null).matchAll(/"fact":"([^"]+)"/g)) relFacts.add(m[1]);
}
function stateKey(sc, t) {
  const f = Object.keys(t.facts).filter(k => t.facts[k] && relFacts.has(k)).sort().join(',');
  const l = Object.keys(t.leads || {}).sort().map(k => k + ':' + t.leads[k].status).join(',');
  return sc.id + '|' + f + '|' + l;
}

/* Memoised search: returns the smallest and largest number of authored scenes
   a run can see from this state. Every distinct terminal state is recorded. */
function playAuthored(start) {
  const sc = TL.scene(PACK, start);
  if (!sc) return null;
  reachable.add(sc.id);
  if (sc.kind === 'chapter-end') {
    const tEnd = TL.acknowledge(PACK, start, 9);
    const key = stateKey(sc, start);
    if (!seenEnds.has(key)) { seenEnds.add(key); endStates.push({ t: tEnd || start, cardScene: sc }); }
    return { min: 1, max: 1 };
  }
  const key = stateKey(sc, start);
  if (memo.has(key)) return memo.get(key);
  const opts = TL.choicesFor(PACK, start, sc);
  if (!opts.length) { deadEnds.push(sc.id); memo.set(key, null); return null; }
  let min = Infinity, max = 0;
  const step = (t2, c) => {
    if (!t2) return;
    if (c) {
      for (const r of ((c.effects || {}).leads || {}).resolve || []) {
        const lr = typeof r === 'string' ? { id: r, outcome: '' } : r;
        (leadOutcomes[lr.id] = leadOutcomes[lr.id] || new Set()).add(lr.outcome);
      }
    }
    const r = playAuthored(t2);
    if (r) { min = Math.min(min, 1 + r.min); max = Math.max(max, 1 + r.max); }
  };
  for (const c of opts) step(TL.choose(PACK, start, c.id, 9), c);
  if (sc.kind === 'discovery') step(TL.skip(PACK, start, 9), null);
  const res = isFinite(min) ? { min, max } : null;
  memo.set(key, res);
  return res;
}

const runSpans = [];
for (const t of chapterEnds) {
  const entered = TL.continueEra(PACK, t, 3);
  check('Continue from a chapter ending enters Era I authored scenes', !!entered && entered.eraId === 'era-1' && entered.status === 'playing' && byId[entered.sceneId] && !byId[entered.sceneId].chapter, entered && entered.sceneId);
  if (!entered) continue;
  const r = playAuthored(entered);
  if (r) runSpans.push(r);
}

/* ---------------- Counts per era ---------------- */
console.log('--- Era content counts ---');
for (const era of PACK.eras) {
  const list = PACK.scenes.filter(s => s.eraId === era.id);
  if (!list.length) { console.log(`Era ${era.numeral}: no scenes yet (${era.status})`); continue; }
  const turns = list.filter(s => s.kind === 'turning').length;
  const discs = list.filter(s => s.kind === 'discovery').length;
  const choices = list.reduce((n, s) => n + (s.choices || []).length, 0);
  const opened = [], resolved = [];
  for (const s of list) {
    for (const o of ((s.effects || {}).leads || {}).open || []) opened.push(o.id);
    for (const c of s.choices || []) for (const r of ((c.effects || {}).leads || {}).resolve || []) resolved.push(typeof r === 'string' ? r : r.id);
  }
  console.log(`Era ${era.numeral} (${era.span}): ${list.length} scenes (${list.filter(s => s.chapter).length} chapter opening + ${list.filter(s => !s.chapter).length} authored), ${turns} turning points, ${discs} discoveries, ${choices} choices, ${new Set(opened).size} leads opened, ${new Set(resolved).size} leads resolved`);
  if (!list.some(s => !s.chapter)) continue;
  check(`era ${era.numeral} has 18 to 25 scenes`, list.length >= 18 && list.length <= 25, list.length);
  check(`era ${era.numeral} has 5 or more turning points`, turns >= 5, turns);
  check(`era ${era.numeral} has 6 or more discoveries`, discs >= 6, discs);
  check(`era ${era.numeral} has 3 or more big event turning points beyond Chapter I`, list.filter(s => s.kind === 'turning' && !s.chapter).length >= 3, list.filter(s => s.kind === 'turning' && !s.chapter).length);
}

/* ---------------- Reachability, branches, dead ends ---------------- */
check('every authored scene is reachable', authored.filter(s => !reachable.has(s.id)).length === 0, authored.filter(s => !reachable.has(s.id)).map(s => s.id).join(','));
check('there are no dead ends', deadEnds.length === 0, [...new Set(deadEnds)].join(','));
const totalAuthored = authored.length;
const minSeen = Math.min(...runSpans.map(r => r.min));
const maxSeen = Math.max(...runSpans.map(r => r.max));
console.log(`--- ${runSpans.length} chapter endings searched; one run sees ${minSeen} to ${maxSeen} of ${totalAuthored} authored scenes ---`);
check('no single run sees every authored scene', maxSeen < totalAuthored, `${maxSeen}/${totalAuthored}`);
check('a full run through Era I is long enough to be deep', minSeen >= 12 && maxSeen >= 13, `${minSeen}..${maxSeen}`);
{
  const cond = (id, facts) => TL.testWhen(byId[id].condition, { facts, vars: {}, leads: {} });
  check('a reading-room thread sees the copy market and never the scholar’s heir',
    cond('e1-market', { 'e1.rebuilt_public': true }) && !cond('e1-heir', { 'e1.rebuilt_public': true, 'e1.school_independent': true }));
  check('a harbour thread sees the lighthouse yard and never the copy market',
    cond('e1-harbour-works', { 'e1.harbour_funded': true }) && !cond('e1-market', { 'e1.harbour_funded': true }));
  check('a harbour thread that kept the school independent sees the scholar’s heir',
    cond('e1-heir', { 'e1.harbour_funded': true, 'e1.school_independent': true }));
}
const conditional = authored.filter(s => s.condition);
check('authored scenes with conditions exist', conditional.length >= 2, conditional.length);
const gatedChoices = authored.flatMap(s => (s.choices || []).filter(c => c.when).map(c => c.id));
check('some options appear only on some threads', gatedChoices.length >= 2, gatedChoices.join(','));

/* A lead pays off and changes text or options. */
for (const leadId of ['missing-manifest', 'serapeum-room', 'rival-school']) {
  check('lead ' + leadId + ' pays off with different outcomes on different choices', leadOutcomes[leadId] && leadOutcomes[leadId].size >= 2, leadOutcomes[leadId] && [...leadOutcomes[leadId]].join(' | '));
}
check('a resolved lead unlocks a new option later (e1-letter.east needs sealed-room)',
  gatedChoices.includes('e1-letter.east') && JSON.stringify(byId['e1-letter'].choices.find(c => c.id === 'e1-letter.east').when).includes('sealed-room'));
{
  /* Options differ with and without the fact that gates them. */
  const base = TL.continueEra(PACK, chapterEnds[0], 4);
  const fakeA = TL.clone(base);
  const fakeB = TL.clone(base);
  fakeA.facts['e1.instruments_built'] = true;
  const a = TL.choicesFor(PACK, fakeA, byId['e1-caravan']).map(c => c.id);
  const b = TL.choicesFor(PACK, fakeB, byId['e1-caravan']).map(c => c.id);
  check('a fact from an earlier scene changes the options offered later', a.includes('e1-caravan.diagrams') && !b.includes('e1-caravan.diagrams'), a.join(',') + ' / ' + b.join(','));
  check('choosing a gated option is refused without its fact', TL.choose(PACK, JSON.parse(JSON.stringify(Object.assign(fakeB, { sceneId: 'e1-caravan', eraId: 'era-1' }))), 'e1-caravan.diagrams', 5) === null);
}

/* ---------------- Leads at era end ---------------- */
check('runs reach the end of Era I', endStates.length > 0, String(endStates.length));
let carryMax = 0, carryMin = 99;
const resolvedInEraViaRun = new Set();
for (const { t, cardScene } of endStates) {
  if (!t || t.status !== 'ended' || t.endingId !== null) { check('era ends with status ended and no chapter ending', false, t && t.status); continue; }
  const open = TL.openLeads(t);
  carryMax = Math.max(carryMax, open.length); carryMin = Math.min(carryMin, open.length);
  check('era end card was reached with the card data', !!cardScene && cardScene.card && /^Next, you will see/.test(cardScene.card.next));
  if (!cardScene || !cardScene.card) continue;
  check('the lead on the end card is open on this thread', open.some(l => l.id === cardScene.card.lead), cardScene.card.lead + ' open: ' + open.map(l => l.id).join(','));
  check('the end card shows at least one open lead', open.length >= 1);
  check('the end card shows the question text of its lead', /^Next, you will see/.test(cardScene.card.next) && open.some(l => l.id === cardScene.card.lead && l.question.length > 20));
  TL.resolvedLeads(t).forEach(l => { if (l.resolvedEra === 'era-1') resolvedInEraViaRun.add(l.id); });
}
check('one or two leads stay open deliberately at the end of Era I', carryMin >= 1 && carryMax <= 2, `${carryMin}..${carryMax}`);
const openedInEra1 = new Set();
for (const s of PACK.scenes.filter(s => s.eraId === 'era-1')) for (const o of ((s.effects || {}).leads || {}).open || []) openedInEra1.add(o.id);
const carried = [...openedInEra1].filter(id => !resolvedInEraViaRun.has(id));
console.log(`--- Era I leads: ${openedInEra1.size} opened, ${resolvedInEraViaRun.size} resolved in a run, carried to Era II: ${carried.join(', ')} ---`);
check('most leads opened in Era I are resolved within it', resolvedInEraViaRun.size >= openedInEra1.size - 2, resolvedInEraViaRun.size + '/' + openedInEra1.size);

/* ---------------- A lead carries across an era boundary ---------------- */
{
  const CARRY = TL.clone(PACK);
  CARRY.eras[1].status = 'live';
  CARRY.facts['era2.fixture'] = 'Fixture fact for the carry test.';
  CARRY.scenes.push({
    id: 'era2-carry-check', eraId: 'era-2', kind: 'discovery', year: '450 AD', yearShort: '450 AD', title: 'The teacher’s students',
    condition: { lead: 'teachers-students' },
    choices: [{ id: 'era2-carry-check.read', label: 'Read the letter', effects: { facts: { 'era2.fixture': true } } }]
  });
  CARRY.scenes.push({
    id: 'era2-carry-quiet', eraId: 'era-2', kind: 'discovery', year: '450 AD', yearShort: '450 AD', title: 'A quiet year',
    condition: { not: [{ lead: 'teachers-students' }] },
    choices: [{ id: 'era2-carry-quiet.read', label: 'Read the letter', effects: { facts: { 'era2.fixture': true } } }]
  });
  CARRY.scenes.push({ id: 'era2-carry-end', eraId: 'era-2', kind: 'chapter-end', year: '500 AD', yearShort: '500 AD', title: 'Era II ledger', beats: ['The end.'], card: { next: 'Next, you will see: fixture.', lead: 'teachers-students' }, choices: [] });
  const endT = endStates[0] && endStates[0].t;
  const nxt = endT ? TL.continueEra(CARRY, endT, 10) : null;
  check('Era II can be entered from the end of Era I', !!nxt && nxt.eraId === 'era-2' && nxt.status === 'playing', nxt && nxt.sceneId);
  check('an open lead is kept across the era boundary', !!nxt && !!nxt.leads && nxt.leads['teachers-students'] && nxt.leads['teachers-students'].status === 'open' && nxt.leads['teachers-students'].openedEra === 'era-1');
  check('Era II opening scene reads the carried lead', !!nxt && nxt.sceneId === 'era2-carry-check', nxt && nxt.sceneId);
  check('resolved leads stay resolved across the era boundary', !!nxt && TL.resolvedLeads(nxt).every(l => l.status === 'resolved'));
  check('a thread ended in Era I does not offer the Chapter I Continue rule again', endT && TL.nextStep(PACK, endT) === null && TL.nextStep(CARRY, endT) && TL.nextStep(CARRY, endT).id === 'era-2');
}

console.log(`Phase 7 content checks: ${pass} passed, ${fail} failed.`);
process.exit(fail ? 1 : 0);
