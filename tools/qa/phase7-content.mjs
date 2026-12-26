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
  const isFin = !!(PACK.finale && s.eraId === PACK.finale.id);
  check('scene era is declared: ' + s.id, PACK.eras.some(e => e.id === s.eraId) || isFin);
  if (isFin) check('finale scene note starts Fiction: ' + s.id, /^Fiction:/.test(s.note || ''));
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
    if (isFin) {
      check('finale card has a closing line: ' + s.id, !!(s.card && typeof s.card.closing === 'string' && s.card.closing.length > 20));
      check('finale card asks for no Continue: ' + s.id, !(s.card && (s.card.next || s.card.lead || s.card.final)));
      const rf = s.condition && s.condition.fact;
      check('finale card is the last scene of its route: ' + s.id, PACK.scenes.filter(x => x.eraId === s.eraId && x.condition && x.condition.fact === rf).slice(-1)[0].id === s.id);
    } else {
      check('chapter-end card has a next line: ' + s.id, !!(s.card && /^Next, you will see/.test(s.card.next || '')));
      check('chapter-end card names an open lead: ' + s.id, !!(s.card && s.card.lead));
      check('chapter-end is the last scene of its era: ' + s.id,
        PACK.scenes.filter(x => x.eraId === s.eraId).slice(-1)[0].id === s.id);
    }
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
    if (isFin) {
      check('finale turning point pays off a lead: ' + s.id, (s.choices || []).length >= 2 && (s.choices || []).every(c => (((c.effects || {}).leads || {}).resolve || []).length > 0));
    } else {
      const opened = ((eff.leads && eff.leads.open) || []).length > 0 || (s.choices || []).every(c => ((c.effects || {}).leads || {}).open && ((c.effects || {}).leads.open || []).length);
      check('turning point opens a lead: ' + s.id, opened);
    }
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
const cardEvents = [];
const deadEnds = [];
const seenEnds = new Set();
const seenCards = new Set();
const memo = new Map();

/* Only facts and leads that some LATER scene or option actually reads can
   change the rest of the run, so the search key projects onto the suffix.
   That keeps the search small without changing what it proves. */
const suffixFacts = [], suffixLeads = [];
{
  /* Index in the full scene order; includes the chapter and the end card. */
  const order = PACK.scenes;
  const readAt = order.map(sc => {
    const facts = new Set(), leads = new Set();
    const scan = (x) => {
      if (!x) return;
      const w = JSON.stringify(x);
      for (const m of w.matchAll(/"fact":"([^"]+)"/g)) facts.add(m[1]);
      for (const m of w.matchAll(/"(?:lead|leadResolved)":"([^"]+)"/g)) leads.add(m[1]);
    };
    if (!sc.chapter) {
      scan(sc.condition);
      for (const c of sc.choices || []) scan(c.when);
    }
    return { facts, leads };
  });
  let f = new Set(), l = new Set();
  for (let i = order.length - 1; i >= 0; i--) {
    /* Reads at this scene too: its own choice gates depend on them, so two
       states that differ in a fact read here are not the same state. */
    for (const x of readAt[i].facts) f.add(x);
    for (const x of readAt[i].leads) l.add(x);
    suffixFacts[i] = new Set(f); suffixLeads[i] = new Set(l);
  }
}
const orderIndex = {};
PACK.scenes.forEach((s, i) => { orderIndex[s.id] = i; });
function stateKey(sc, t) {
  const i = orderIndex[sc.id];
  const fs = suffixFacts[i] || new Set(), ls = suffixLeads[i] || new Set();
  const f = Object.keys(t.facts).filter(k => t.facts[k] && fs.has(k)).sort().join(',');
  const l = Object.keys(t.leads || {}).filter(k => ls.has(k)).sort().map(k => k + ':' + t.leads[k].status).join(',');
  return sc.id + '|' + f + '|' + l;
}

/* Memoised search: returns the smallest and largest number of authored scenes
   a run can see from this state. Every distinct terminal state is recorded. */
function playAuthored(start) {
  const sc = TL.scene(PACK, start);
  if (!sc) return null;
  reachable.add(sc.id);
  if (sc.kind === 'chapter-end') {
    /* The card is on screen before the era closes: record what it can show. */
    const ckey = stateKey(sc, start);
    if (!seenCards.has(ckey)) {
      seenCards.add(ckey);
      cardEvents.push({ eraId: sc.eraId, sceneId: sc.id, card: sc.card || {}, open: TL.openLeads(start).map(l => l.id), thread: start });
    }
    const tEnd = TL.acknowledge(PACK, start, 9);
    if (tEnd && tEnd.status === 'playing') {
      /* A later live era follows: keep playing through it. */
      const r = playAuthored(tEnd);
      return r ? { min: 1 + r.min, max: 1 + r.max } : null;
    }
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
const liveAuthored = PACK.eras.filter(e => PACK.scenes.some(s => s.eraId === e.id && !s.chapter)).map(e => e.id);
console.log('--- Live eras with authored scenes: ' + liveAuthored.join(', ') + ' ---');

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
check('every authored scene is reachable', authored.filter(s => !(PACK.finale && s.eraId === PACK.finale.id) && !reachable.has(s.id)).length === 0, authored.filter(s => !(PACK.finale && s.eraId === PACK.finale.id) && !reachable.has(s.id)).map(s => s.id).join(','));
check('there are no dead ends', deadEnds.length === 0, [...new Set(deadEnds)].join(','));
const totalAuthored = authored.length;
const minSeen = Math.min(...runSpans.map(r => r.min));
const maxSeen = Math.max(...runSpans.map(r => r.max));
const expectedAuthored = liveAuthored.reduce((n, id) => n + authored.filter(s => s.eraId === id).length, 0);
console.log(`--- ${runSpans.length} chapter endings searched; one run sees ${minSeen} to ${maxSeen} of ${expectedAuthored} authored scenes across the live eras ---`);
check('no single run sees every authored scene', maxSeen < expectedAuthored, `${maxSeen}/${expectedAuthored}`);
check('a full run through the live eras is deep', minSeen >= 93 && maxSeen >= 97, `${minSeen}..${maxSeen}`);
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

/* ---------------- Era end cards and carried leads ---------------- */
check('runs reach the end of the live eras', endStates.length > 0, String(endStates.length));
const cardsSeen = {};
for (const ev of cardEvents) {
  cardsSeen[ev.sceneId] = (cardsSeen[ev.sceneId] || 0) + 1;
  check('end card ' + ev.sceneId + ' has a next line', /^Next, you will see/.test(ev.card.next || ''), ev.card.next);
  check('end card ' + ev.sceneId + ' names a lead that is open on the thread', !!ev.card.lead && ev.open.includes(ev.card.lead), ev.card.lead + ' open: ' + ev.open.join(','));
  check('end card ' + ev.sceneId + ' shows at least one open lead', ev.open.length >= 1, ev.open.join(','));
}
const authoredCardIds = authored.filter(s => s.kind === 'chapter-end' && !(PACK.finale && s.eraId === PACK.finale.id)).map(s => s.id);
for (const id of authoredCardIds) check('end card ' + id + ' is reached by runs', (cardsSeen[id] || 0) > 0, String(cardsSeen[id] || 0));

let carryMax = 0, carryMin = 99;
for (const { t } of endStates) {
  if (!t || t.status !== 'ended' || t.endingId !== null) { check('era ends with status ended and no chapter ending', false, t && t.status); continue; }
  const open = TL.openLeads(t);
  carryMax = Math.max(carryMax, open.length); carryMin = Math.min(carryMin, open.length);
}
check('two or three leads stay open deliberately at the end of the last live era', carryMin >= 2 && carryMax <= 3, `${carryMin}..${carryMax}`);

/* Per era: how many leads opened there are answered there, and which ones move on. */
const resolvedViaRun = {};
for (const { t } of endStates) for (const l of TL.resolvedLeads(t)) (resolvedViaRun[l.resolvedEra] = resolvedViaRun[l.resolvedEra] || new Set()).add(l.id);
const carriedByEra = {};
for (const eraId of liveAuthored) {
  const opened = new Set();
  for (const s of PACK.scenes.filter(s => s.eraId === eraId && !s.chapter)) for (const o of ((s.effects || {}).leads || {}).open || []) opened.add(o.id);
  const answered = resolvedViaRun[eraId] || new Set();
  const carried = [...opened].filter(id => !answered.has(id));
  carriedByEra[eraId] = carried;
  console.log(`--- ${eraId} leads: ${opened.size} opened, ${answered.size} answered in a run, carried forward: ${carried.join(', ') || 'none'} ---`);
  if (opened.size) {
    const left = eraId === 'era-6' ? 3 : 2;
    check(eraId + ' resolves most of the leads opened in it', answered.size >= opened.size - left, answered.size + '/' + opened.size);
    check(eraId + ' carries at most ' + left + ' leads forward', carried.length <= left, carried.join(','));
    if (eraId === 'era-6') check('era-6 leaves 2 or 3 leads open on purpose for the saga endings', carried.length >= 2 && carried.length <= 3, carried.join(','));
  }
}

/* ---------------- Era I to Era II: the carried leads open Era II ---------------- */
{
  /* Close the Era I end card: with Era II live the thread moves straight on. */
  const ev1 = cardEvents.find(e => e.sceneId === 'e1-ledger');
  const before = ev1 && ev1.thread;
  const nxt = before ? TL.acknowledge(PACK, before, 10) : null;
  check('Era II can be entered from the end of Era I', !!nxt && nxt.eraId === 'era-2' && nxt.status === 'playing', nxt && nxt.sceneId);
  check('open leads are kept across the Era I to Era II boundary', !!nxt && !!nxt.leads && nxt.leads['teachers-students'] && nxt.leads['teachers-students'].status === 'open' && nxt.leads['teachers-students'].openedEra === 'era-1' && nxt.leads['eastern-crate'] && nxt.leads['eastern-crate'].status === 'open');
  check('Era II opens on the carried lead teachers-students', !!nxt && nxt.sceneId === 'e2-students', nxt && nxt.sceneId);
  check('resolved leads stay resolved across the era boundary', !!nxt && TL.resolvedLeads(nxt).every(l => l.status === 'resolved'));
  if (nxt) {
    const endT = TL.clone(before); endT.status = 'ended';
    const tA = TL.clone(endT); tA.leads['teachers-students'].status = 'resolved';
    check('with teachers-students answered, Era II opens on eastern-crate', TL.firstAuthored(PACK, 'era-2', tA).id === 'e2-crate', TL.firstAuthored(PACK, 'era-2', tA).id);
    const tB = TL.clone(tA); tB.leads['eastern-crate'].status = 'resolved';
    check('with both carried leads answered, Era II goes on to its first new scene', TL.firstAuthored(PACK, 'era-2', tB).id === 'e2-grammar', TL.firstAuthored(PACK, 'era-2', tB).id);
    /* Answering the carried leads opens later options and routes. */
    check('answering teachers-students sets a fact that a later Era II option reads', byId['e2-medicine'].condition.any.some(c => c.fact === 'e2.students_east') && byId['e2-medicine'].choices.some(c => c.id === 'e2-medicine.east' && c.when));
  }
  check('an era ended in Era VI stands at its last choice and offers the finale', endStates.length > 0 && endStates.every(e => e.t && e.t.eraId === 'era-6' && TL.nextStep(PACK, e.t) && TL.nextStep(PACK, e.t).finale === true));
  check('every era is live and has scenes; none stays an outline', PACK.eras.every(e => e.status === 'live' && !e.outline) && PACK.eras.every(e => PACK.scenes.some(s => s.eraId === e.id)));
  check('the last live era ends the thread cleanly', endStates.every(e => e.t && e.t.status === 'ended' && e.t.endingId === null && e.t.eraId === liveAuthored[liveAuthored.length - 1]));
}

/* ---------------- Era II branches and gated options ---------------- */
{
  const cond = (id, facts) => TL.testWhen(byId[id].condition, { facts, vars: {}, leads: {} });
  check('the three Era II council scenes exclude each other',
    cond('e2-chair', { 'e2.chalcedon': true }) && !cond('e2-desert', { 'e2.chalcedon': true }) && !cond('e2-bench', { 'e2.chalcedon': true })
    && cond('e2-desert', { 'e2.egyptian': true }) && !cond('e2-chair', { 'e2.egyptian': true })
    && cond('e2-bench', { 'e2.neutral': true }) && !cond('e2-desert', { 'e2.neutral': true }));
  const threadWith = (facts, leads) => ({ facts: Object.assign({}, facts), vars: {}, leads: Object.assign({}, leads), decisions: {} });
  const g1 = TL.choicesFor(PACK, threadWith({ 'e2.crate_kept': true }), byId['e2-grammar']).map(c => c.id);
  const g2 = TL.choicesFor(PACK, threadWith({}), byId['e2-grammar']).map(c => c.id);
  check('a kept crate changes the options in The Grammar Lesson', g1.includes('e2-grammar.east') && !g2.includes('e2-grammar.east'), g1 + ' / ' + g2);
  const m1 = TL.choicesFor(PACK, threadWith({ 'e2.students_east': true }), byId['e2-medicine']).map(c => c.id);
  const m2 = TL.choicesFor(PACK, threadWith({}), byId['e2-medicine']).map(c => c.id);
  check('students left in the East change the options in The Doctor’s Handbook', m1.includes('e2-medicine.east') && !m2.includes('e2-medicine.east'), m1 + ' / ' + m2);
  const paperScenes = ['e2-paper-makers', 'e2-baghdad', 'e2-house'];
  check('Era II branch scenes cover the paper, Baghdad and council choices', paperScenes.every(id => !!byId[id]));
}

/* ---------------- Era II to Era III: the carried leads open Era III ---------------- */
{
  /* Close the Era II end card: with Era III live the thread moves straight on. */
  const ev2 = cardEvents.find(e => e.sceneId === 'e2-ledger');
  const before = ev2 && ev2.thread;
  const nxt = before ? TL.acknowledge(PACK, before, 11) : null;
  check('Era III can be entered from the end of Era II', !!nxt && nxt.eraId === 'era-3' && nxt.status === 'playing', nxt && nxt.sceneId);
  check('open leads are kept across the Era II to Era III boundary', !!nxt && !!nxt.leads && nxt.leads['cairo-vault'] && nxt.leads['cairo-vault'].status === 'open' && nxt.leads['cairo-vault'].openedEra === 'era-2' && nxt.leads['lost-book'] && nxt.leads['lost-book'].status === 'open' && nxt.leads['lost-book'].openedEra === 'era-2');
  check('Era III opens on the carried lead cairo-vault', !!nxt && nxt.sceneId === 'e3-vault', nxt && nxt.sceneId);
  check('resolved leads stay resolved across the Era II to Era III boundary', !!nxt && TL.resolvedLeads(nxt).every(l => l.status === 'resolved'));
  if (nxt) {
    const tA = TL.clone(nxt); tA.leads['cairo-vault'].status = 'resolved';
    check('with cairo-vault answered, Era III opens on lost-book', TL.firstAuthored(PACK, 'era-3', tA).id === 'e3-engines', TL.firstAuthored(PACK, 'era-3', tA).id);
    const tB = TL.clone(tA); tB.leads['lost-book'].status = 'resolved';
    check('with both carried leads answered, Era III goes on to its first new scene', TL.firstAuthored(PACK, 'era-3', tB).id === 'e3-knowledge', TL.firstAuthored(PACK, 'era-3', tB).id);
  }
  /* Era III branch scenes exclude each other. */
  const cond = (id, facts) => TL.testWhen(byId[id].condition, { facts, vars: {}, leads: {} });
  check('the three Era III sultan scenes exclude each other',
    cond('e3-madrasa', { 'e3.madrasa_kept': true }) && !cond('e3-hospital', { 'e3.madrasa_kept': true }) && !cond('e3-hall', { 'e3.madrasa_kept': true })
    && cond('e3-hospital', { 'e3.hospital_kept': true }) && !cond('e3-madrasa', { 'e3.hospital_kept': true }) && !cond('e3-hall', { 'e3.hospital_kept': true })
    && cond('e3-hall', { 'e3.free_kept': true }) && !cond('e3-madrasa', { 'e3.free_kept': true }) && !cond('e3-hospital', { 'e3.free_kept': true }));
  check('The Star Table appears only after the light test is shown or measured',
    !cond('e3-star', {}) && cond('e3-star', { 'e3.light_shown': true }) && cond('e3-star', { 'e3.light_tube': true }) && !cond('e3-star', { 'e3.light_written': true }));
  /* The answers to the carried leads and earlier facts change the options offered later. */
  const threadWith = (facts, leads) => ({ facts: Object.assign({}, facts), vars: {}, leads: Object.assign({}, leads), decisions: {} });
  const k1 = TL.choicesFor(PACK, threadWith({ 'e3.vault_catalogued': true }), byId['e3-knowledge']).map(c => c.id);
  const k2 = TL.choicesFor(PACK, threadWith({}), byId['e3-knowledge']).map(c => c.id);
  check('the vault answer changes the options in The House of Knowledge', k1.includes('e3-knowledge.vault') && !k2.includes('e3-knowledge.vault'), k1 + ' / ' + k2);
  const l1 = TL.choicesFor(PACK, threadWith({ 'e3.engines_bought': true }), byId['e3-light']).map(c => c.id);
  const l2 = TL.choicesFor(PACK, threadWith({}), byId['e3-light']).map(c => c.id);
  check('the book of engines changes the options in The Dark Room', l1.includes('e3-light.tube') && !l2.includes('e3-light.tube'), l1 + ' / ' + l2);
  const f1 = TL.choicesFor(PACK, threadWith({ 'e3.flood_survey': true, 'e3.engines_copied': true }), byId['e3-flood']).map(c => c.id);
  const f2 = TL.choicesFor(PACK, threadWith({ 'e3.flood_survey': true }), byId['e3-flood']).map(c => c.id);
  check('the book of engines changes the options in The Flooded Fields', f1.includes('e3-flood.engine') && !f2.includes('e3-flood.engine'), f1 + ' / ' + f2);
  const p1 = TL.choicesFor(PACK, threadWith({ 'e3.ward_open': true }), byId['e3-plague']).map(c => c.id);
  const p2 = TL.choicesFor(PACK, threadWith({}), byId['e3-plague']).map(c => c.id);
  check('a hospital tradition changes the options in The Plague at the Harbour', p1.includes('e3-plague.cairo') && !p2.includes('e3-plague.cairo'), p1 + ' / ' + p2);
  check('Era VI has its own era rules and they read the later eras', PACK.rules.some(r => r.id === 'e6-enter-open' && JSON.stringify(r.when).includes('e5.records_open')) && PACK.rules.some(r => r.id === 'e6-enter-machine' && JSON.stringify(r.when).includes('e5.net_lab')) && PACK.rules.some(r => r.id === 'e6-end-school' && JSON.stringify(r.when).includes('e6.keeper_open')) && PACK.rules.filter(r => /^e6-/.test(r.id || '')).length === 3);
}

/* ---------------- Era III to Era IV: the carried leads open Era IV ---------------- */
{
  const ev3 = cardEvents.find(e => e.sceneId === 'e3-ledger');
  const before = ev3 && ev3.thread;
  const nxt = before ? TL.acknowledge(PACK, before, 12) : null;
  check('Era IV can be entered from the end of Era III', !!nxt && nxt.eraId === 'era-4' && nxt.status === 'playing', nxt && nxt.sceneId);
  check('open leads are kept across the Era III to Era IV boundary', !!nxt && !!nxt.leads && nxt.leads['press-letter'] && nxt.leads['press-letter'].status === 'open' && nxt.leads['press-letter'].openedEra === 'era-3' && nxt.leads['sea-road'] && nxt.leads['sea-road'].status === 'open' && nxt.leads['sea-road'].openedEra === 'era-3');
  check('Era IV opens on the carried lead press-letter', !!nxt && nxt.sceneId === 'e4-press', nxt && nxt.sceneId);
  check('resolved leads stay resolved across the Era III to Era IV boundary', !!nxt && TL.resolvedLeads(nxt).every(l => l.status === 'resolved'));
  if (nxt) {
    const tA = TL.clone(nxt); tA.leads['press-letter'].status = 'resolved';
    check('with press-letter answered, Era IV opens on sea-road', TL.firstAuthored(PACK, 'era-4', tA).id === 'e4-sea', TL.firstAuthored(PACK, 'era-4', tA).id);
    const tB = TL.clone(tA); tB.leads['sea-road'].status = 'resolved';
    check('with both carried leads answered, Era IV goes on to its first new scene', TL.firstAuthored(PACK, 'era-4', tB).id === 'e4-printed', TL.firstAuthored(PACK, 'era-4', tB).id);
  }
  /* Era IV branch scenes exclude each other. */
  const cond = (id, facts) => TL.testWhen(byId[id].condition, { facts, vars: {}, leads: {} });
  check('the three Era IV commission scenes exclude each other',
    cond('e4-scholars', { 'e4.institut_joined': true }) && !cond('e4-cellar', { 'e4.institut_joined': true }) && !cond('e4-gazette', { 'e4.institut_joined': true })
    && cond('e4-cellar', { 'e4.institut_hidden': true }) && !cond('e4-scholars', { 'e4.institut_hidden': true }) && !cond('e4-gazette', { 'e4.institut_hidden': true })
    && cond('e4-gazette', { 'e4.institut_press': true }) && !cond('e4-scholars', { 'e4.institut_press': true }) && !cond('e4-cellar', { 'e4.institut_press': true }));
  check('The Printed Atlas appears only after a printing choice is made',
    !cond('e4-atlas', {}) && !cond('e4-atlas', { 'e4.press_share': true }) && cond('e4-atlas', { 'e4.print_venice': true }) && cond('e4-atlas', { 'e4.print_arabic': true }) && cond('e4-atlas', { 'e4.print_reprint': true }));
  /* Each answer to a carried lead changes the options offered later. */
  const threadWith = (facts, leads) => ({ facts: Object.assign({}, facts), vars: {}, leads: Object.assign({}, leads), decisions: {} });
  const p1 = TL.choicesFor(PACK, threadWith({ 'e4.press_texts': true }), byId['e4-printed']).map(c => c.id);
  const p2 = TL.choicesFor(PACK, threadWith({ 'e4.press_share': true }), byId['e4-printed']).map(c => c.id);
  check('the answer to press-letter changes the options in The Printed Page', p1.includes('e4-printed.reprint') && !p2.includes('e4-printed.reprint'), p1 + ' / ' + p2);
  const s1 = TL.choicesFor(PACK, threadWith({ 'e4.sea_learner': true }), byId['e4-cape']).map(c => c.id);
  const s2 = TL.choicesFor(PACK, threadWith({ 'e4.sea_kept': true }), byId['e4-cape']).map(c => c.id);
  check('the answer to sea-road changes the options in The Cape Route', s1.includes('e4-cape.south') && !s2.includes('e4-cape.south'), s1 + ' / ' + s2);
  const n1 = TL.choicesFor(PACK, threadWith({ 'e4.charts_copied': true }), byId['e4-north']).map(c => c.id);
  const n2 = TL.choicesFor(PACK, threadWith({ 'e4.sea_kept': true }), byId['e4-north']).map(c => c.id);
  const n3 = TL.choicesFor(PACK, threadWith({ 'e4.customs_only': true }), byId['e4-north']).map(c => c.id);
  check('earlier chart work changes the options in The Merchants of the North', n1.includes('e4-north.charts') && n2.includes('e4-north.charts') && !n3.includes('e4-north.charts'), n1 + ' / ' + n3);
  const y1 = TL.choicesFor(PACK, threadWith({ 'e4.print_arabic': true }), byId['e4-type']).map(c => c.id);
  const y2 = TL.choicesFor(PACK, threadWith({ 'e4.press_share': true }), byId['e4-type']).map(c => c.id);
  check('an earlier printing choice changes the options in The Press in the Capital', y1.includes('e4-type.own') && !y2.includes('e4-type.own'), y1 + ' / ' + y2);
  const b1 = TL.choicesFor(PACK, threadWith({ 'e4.gazette_kept': true }), byId['e4-bulaq']).map(c => c.id);
  const b2 = TL.choicesFor(PACK, threadWith({ 'e4.bulaq_handed': true }), byId['e4-bulaq']).map(c => c.id);
  check('keeping the news sheet changes the options in The Press at Bulaq', b1.includes('e4-bulaq.printers') && !b2.includes('e4-bulaq.printers'), b1 + ' / ' + b2);
  const b3 = TL.choicesFor(PACK, threadWith({ 'e4.type_own': true }), byId['e4-bulaq']).map(c => c.id);
  check('the school press also opens Bulaq’s third route', b3.includes('e4-bulaq.printers'));
  /* Four eras fit the caps. */
  const sizes = [...endStates.map(e => JSON.stringify(e.t).length), ...cardEvents.map(e => JSON.stringify(e.thread).length)];
  const widest = Math.max(...sizes);
  check('every end-of-era thread fits well under the 64 KB save cap', !!PACK.limits && PACK.limits.maxBytes === 65536 && widest < 32768, String(widest));
  check('the declared facts fit the server fact cap of 360', Object.keys(PACK.facts || {}).length <= 360, String(Object.keys(PACK.facts || {}).length));
}

/* ---------------- Era IV to Era V: the carried leads open Era V ---------------- */
{
  const ev4 = cardEvents.find(e => e.sceneId === 'e4-ledger');
  const before = ev4 && ev4.thread;
  const nxt = before ? TL.acknowledge(PACK, before, 13) : null;
  check('Era V can be entered from the end of Era IV', !!nxt && nxt.eraId === 'era-5' && nxt.status === 'playing', nxt && nxt.sceneId);
  check('open leads are kept across the Era IV to Era V boundary', !!nxt && !!nxt.leads && nxt.leads['steam-road'] && nxt.leads['steam-road'].status === 'open' && nxt.leads['steam-road'].openedEra === 'era-4' && nxt.leads['school-charter'] && nxt.leads['school-charter'].status === 'open' && nxt.leads['school-charter'].openedEra === 'era-4');
  check('Era V opens on the carried lead steam-road', !!nxt && nxt.sceneId === 'e5-road', nxt && nxt.sceneId);
  check('resolved leads stay resolved across the Era IV to Era V boundary', !!nxt && TL.resolvedLeads(nxt).every(l => l.status === 'resolved'));
  if (nxt) {
    const tA = TL.clone(nxt); tA.leads['steam-road'].status = 'resolved';
    check('with steam-road answered, Era V opens on school-charter', TL.firstAuthored(PACK, 'era-5', tA).id === 'e5-list', TL.firstAuthored(PACK, 'era-5', tA).id);
    const tB = TL.clone(tA); tB.leads['school-charter'].status = 'resolved';
    check('with both carried leads answered, Era V goes on to its first new scene', TL.firstAuthored(PACK, 'era-5', tB).id === 'e5-wire', TL.firstAuthored(PACK, 'era-5', tB).id);
  }
  /* Era V branch scenes exclude each other. */
  const cond = (id, facts) => TL.testWhen(byId[id].condition, { facts, vars: {}, leads: {} });
  check('the three Era V network scenes exclude each other',
    cond('e5-catalogue', { 'e5.net_students': true }) && !cond('e5-lectures', { 'e5.net_students': true }) && !cond('e5-market', { 'e5.net_students': true })
    && cond('e5-lectures', { 'e5.net_lab': true }) && !cond('e5-catalogue', { 'e5.net_lab': true }) && !cond('e5-market', { 'e5.net_lab': true })
    && cond('e5-market', { 'e5.net_firm': true }) && !cond('e5-catalogue', { 'e5.net_firm': true }) && !cond('e5-lectures', { 'e5.net_firm': true }));
  check('The Polytechnic appears only after a school, exam or wire choice',
    !cond('e5-polytechnic', {}) && !cond('e5-polytechnic', { 'e5.road_rail': true }) && cond('e5-polytechnic', { 'e5.lamp_school': true }) && cond('e5-polytechnic', { 'e5.canal_locks': true }) && cond('e5-polytechnic', { 'e5.list_exam': true }) && cond('e5-polytechnic', { 'e5.wire_school': true }));
  /* Each answer to a carried lead changes the options offered later. */
  const threadWith = (facts, leads) => ({ facts: Object.assign({}, facts), vars: {}, leads: Object.assign({}, leads), decisions: {} });
  const p1 = TL.choicesFor(PACK, threadWith({ 'e5.road_rail': true }), byId['e5-canal']).map(c => c.id);
  const p2 = TL.choicesFor(PACK, threadWith({ 'e5.road_public': true }), byId['e5-canal']).map(c => c.id);
  check('the answer to steam-road changes the options in The Canal at the Isthmus', p1.includes('e5-canal.locks') && !p2.includes('e5-canal.locks'), p1 + ' / ' + p2);
  const l1 = TL.choicesFor(PACK, threadWith({ 'e5.list_exam': true }), byId['e5-charter']).map(c => c.id);
  const l2 = TL.choicesFor(PACK, threadWith({ 'e5.list_guild': true }), byId['e5-charter']).map(c => c.id);
  check('the answer to school-charter changes the options in The Right to Learn', l1.includes('e5-charter.free') && !l2.includes('e5-charter.free') && l2.includes('e5-charter.work') && !l1.includes('e5-charter.work'), l1 + ' / ' + l2);
  const w1 = TL.choicesFor(PACK, threadWith({ 'e5.wire_school': true }), byId['e5-lamp']).map(c => c.id);
  const w2 = TL.choicesFor(PACK, threadWith({ 'e5.wire_leased': true }), byId['e5-lamp']).map(c => c.id);
  check('teaching operators changes the options in The City of Lamps', w1.includes('e5-lamp.school') && !w2.includes('e5-lamp.school'), w1 + ' / ' + w2);
  const h1 = TL.choicesFor(PACK, threadWith({ 'e5.poly_lab': true }), byId['e5-war']).map(c => c.id);
  const h2 = TL.choicesFor(PACK, threadWith({}), byId['e5-war']).map(c => c.id);
  check('the laboratories change the options in The Year of the Blockade', h1.includes('e5-war.hostel') && !h2.includes('e5-war.hostel'), h1 + ' / ' + h2);
  const m1 = TL.choicesFor(PACK, threadWith({ 'e5.poly_evening': true }), byId['e5-machine']).map(c => c.id);
  const m2 = TL.choicesFor(PACK, threadWith({}), byId['e5-machine']).map(c => c.id);
  check('an evening school changes the options in The Thinking Machine', m1.includes('e5-machine.lab') && !m2.includes('e5-machine.lab'), m1 + ' / ' + m2);
  const n1 = TL.choicesFor(PACK, threadWith({ 'e5.machine_lab': true }), byId['e5-net']).map(c => c.id);
  const n2 = TL.choicesFor(PACK, threadWith({ 'e5.machine_registry': true }), byId['e5-net']).map(c => c.id);
  check('the research lab changes the options in The Open Network', n1.includes('e5-net.lab') && !n2.includes('e5-net.lab'), n1 + ' / ' + n2);
  /* Era V and Era VI name no real country: they are invented futures. */
  const countryRe = /\b(Egypt|Britain|England|France|Germany|Italy|Spain|Portugal|Russia|Turkey|Greece|Iran|Iraq|India|China|Japan|America|United States|Canada|Australia|Brazil|Mexico|Algeria|Libya|Sudan|Syria|Lebanon|Israel|Palestine|Jordan|Saudi|Yemen|Ethiopia|Ghana|Kenya|Nigeria|Netherlands|Belgium|Sweden|Norway|Poland|Austria|Hungary|Switzerland|Argentina|Chile|Peru)\b/;
  const eraText = (id) => JSON.stringify(PACK.scenes.filter(s => s.eraId === id).map(s => [s.title, s.place, s.realm, s.beats, s.note, s.deeper, (s.choices || []).map(c => [c.label, c.hint, c.outcome, c.echo]), (s.effects && s.effects.leads ? s.effects.leads.open : []), s.card || '']));
  const e56Text = eraText('era-5') + eraText('era-6') + eraText('finale') + JSON.stringify(PACK.eras[5].blurb) + JSON.stringify(PACK.finale) + JSON.stringify(PACK.rules.filter(r => /^e6-/.test(r.id || '')));
  check('Eras V, VI and the finale name no real country (invented future, owner rule)', !countryRe.test(e56Text));
  /* Five eras fit the caps. */
  const sizes = [...endStates.map(e => JSON.stringify(e.t).length), ...cardEvents.map(e => JSON.stringify(e.thread).length)];
  const widest = Math.max(...sizes);
  check('every end-of-era thread fits well under the 64 KB save cap with six eras', !!PACK.limits && PACK.limits.maxBytes === 65536 && widest < 49152, String(widest));
  check('the declared facts fit the server fact cap of 360', Object.keys(PACK.facts || {}).length <= 360, String(Object.keys(PACK.facts || {}).length));
}

/* ---------------- Era V to Era VI: the carried leads open Era VI ---------------- */
{
  const ev5 = cardEvents.find(e => e.sceneId === 'e5-ledger');
  const before = ev5 && ev5.thread;
  const nxt = before ? TL.acknowledge(PACK, before, 14) : null;
  check('Era VI can be entered from the end of Era V', !!nxt && nxt.eraId === 'era-6' && nxt.status === 'playing', nxt && nxt.sceneId);
  check('Continue names Era VI after the Era V end card', !!nxt && TL.nextEra(PACK, before) && TL.nextEra(PACK, before).id === 'era-6' && TL.nextEra(PACK, before).numeral === 'VI', TL.nextEra(PACK, before) && TL.nextEra(PACK, before).numeral);
  check('open leads are kept across the Era V to Era VI boundary', !!nxt && !!nxt.leads && nxt.leads['machine-keeper'] && nxt.leads['machine-keeper'].status === 'open' && nxt.leads['machine-keeper'].openedEra === 'era-5' && nxt.leads['open-ledger'] && nxt.leads['open-ledger'].status === 'open' && nxt.leads['open-ledger'].openedEra === 'era-5');
  check('Era VI opens on the carried lead machine-keeper', !!nxt && nxt.sceneId === 'e6-keeper', nxt && nxt.sceneId);
  check('resolved leads stay resolved across the Era V to Era VI boundary', !!nxt && TL.resolvedLeads(nxt).every(l => l.status === 'resolved'));
  if (nxt) {
    const tA = TL.clone(nxt); tA.leads['machine-keeper'].status = 'resolved';
    check('with machine-keeper answered, Era VI opens on open-ledger', TL.firstAuthored(PACK, 'era-6', tA).id === 'e6-open', TL.firstAuthored(PACK, 'era-6', tA).id);
    const tB = TL.clone(tA); tB.leads['open-ledger'].status = 'resolved';
    check('with both carried leads answered, Era VI goes on to its first new scene', TL.firstAuthored(PACK, 'era-6', tB).id === 'e6-light', TL.firstAuthored(PACK, 'era-6', tB).id);
  }
  /* Both answers to the carried leads are paid off in Era VI and change later options. */
  check('every answer to machine-keeper and open-ledger is set by a choice', ['e6-keeper.school', 'e6-keeper.office', 'e6-keeper.open', 'e6-open.witness', 'e6-open.stamp', 'e6-open.copy'].every(id => Object.values(byId).some(s => (s.choices || []).some(c => c.id === id))));
  check('each carried lead is resolved with a different outcome per choice', ['machine-keeper', 'open-ledger'].every(l => leadOutcomes[l] && leadOutcomes[l].size >= 3), JSON.stringify({ mk: leadOutcomes['machine-keeper'] && leadOutcomes['machine-keeper'].size, ol: leadOutcomes['open-ledger'] && leadOutcomes['open-ledger'].size }));
  /* Era VI branch scenes exclude each other. */
  const cond = (id, facts) => TL.testWhen(byId[id].condition, { facts, vars: {}, leads: {} });
  check('the three Era VI archive scenes exclude each other',
    cond('e6-readers', { 'e6.memory_oath': true }) && !cond('e6-trustees', { 'e6.memory_oath': true }) && !cond('e6-openhall', { 'e6.memory_oath': true })
    && cond('e6-trustees', { 'e6.memory_trust': true }) && !cond('e6-readers', { 'e6.memory_trust': true }) && !cond('e6-openhall', { 'e6.memory_trust': true })
    && cond('e6-openhall', { 'e6.memory_open': true }) && !cond('e6-readers', { 'e6.memory_open': true }) && !cond('e6-trustees', { 'e6.memory_open': true })
    && !cond('e6-readers', {}) && !cond('e6-trustees', {}) && !cond('e6-openhall', {}));
  /* Each answer to a carried lead changes the options offered later. */
  const threadWith = (facts, leads) => ({ facts: Object.assign({}, facts), vars: {}, leads: Object.assign({}, leads), decisions: {} });
  const l1 = TL.choicesFor(PACK, threadWith({ 'e6.open_witness': true }), byId['e6-light']).map(c => c.id);
  const l2 = TL.choicesFor(PACK, threadWith({ 'e6.keeper_school': true }), byId['e6-light']).map(c => c.id);
  check('the answer to open-ledger changes the options in The Light That Never Burns Out', l1.includes('e6-light.school') && !l2.includes('e6-light.school'), l1 + ' / ' + l2);
  const m1 = TL.choicesFor(PACK, threadWith({ 'e6.keeper_open': true }), byId['e6-mind']).map(c => c.id);
  const m2 = TL.choicesFor(PACK, threadWith({ 'e6.open_witness': true }), byId['e6-mind']).map(c => c.id);
  check('the answer to machine-keeper changes the options in The Machine That Writes Back', m1.includes('e6-mind.readers') && !m2.includes('e6-mind.readers'), m1 + ' / ' + m2);
  const d1 = TL.choicesFor(PACK, threadWith({ 'e6.cure_open': true }), byId['e6-drought']).map(c => c.id);
  const d2 = TL.choicesFor(PACK, threadWith({ 'e6.cure_market': true }), byId['e6-drought']).map(c => c.id);
  check('the cure choice changes the options in The Long Dry Years', d1.includes('e6-drought.desalt') && !d2.includes('e6-drought.desalt'), d1 + ' / ' + d2);
  const s1 = TL.choicesFor(PACK, threadWith({ 'e6.open_copy': true }), byId['e6-stars']).map(c => c.id);
  const s2 = TL.choicesFor(PACK, threadWith({ 'e6.open_stamp': true }), byId['e6-stars']).map(c => c.id);
  check('an open ledger opens the lottery in The First Settlement Off the Planet', s1.includes('e6-stars.lottery') && !s2.includes('e6-stars.lottery'), s1 + ' / ' + s2);
  const r1 = TL.choicesFor(PACK, threadWith({ 'e6.mind_readers': true }), byId['e6-memory']).map(c => c.id);
  const r2 = TL.choicesFor(PACK, threadWith({ 'e6.mind_charter': true }), byId['e6-memory']).map(c => c.id);
  check('machine readers open the public trust in The Long Memory', r1.includes('e6-memory.trust') && !r2.includes('e6-memory.trust'), r1 + ' / ' + r2);
  const e1 = TL.choicesFor(PACK, threadWith({ 'e6.edit_school': true }), byId['e6-threshold']).map(c => c.id);
  const e2 = TL.choicesFor(PACK, threadWith({}), byId['e6-threshold']).map(c => c.id);
  check('the book of edits opens the all-night school at The Last Reading', e1.includes('e6-threshold.school') && !e2.includes('e6-threshold.school'), e1 + ' / ' + e2);
  /* The last card of the run: open leads, last choice, three endings named plainly, not built. */
  check('only the last end card has a final line', authored.filter(s => s.kind === 'chapter-end').every(s => (s.id === 'e6-ledger') === (!!(s.card && s.card.final))));
  const fin = byId['e6-ledger'].card || {};
  check('the last card names the three endings and the finale, and no longer says they are not built', /last choice/i.test(fin.final || '') && /good outcome/i.test(fin.final || '') && /middle outcome/i.test(fin.final || '') && /bad outcome/i.test(fin.final || '') && /humanity ends/i.test(fin.final || '') && /finale/i.test(fin.final || '') && !/not built/i.test(fin.final || ''), fin.final);
  const endedAt6 = nxt ? Object.assign(TL.clone(nxt), { status: 'ended', endingId: null }) : null;
  const finNext = endedAt6 ? TL.nextStep(PACK, endedAt6) : null;
  check('the last card now offers Continue into the finale, named plainly: The Last Choice', !!finNext && finNext.finale === true && finNext.id === 'finale' && finNext.title === 'The Last Choice' && /^Continue into the finale/.test('Continue into the finale: ' + finNext.title), JSON.stringify(finNext));
  const lastEnds = endStates.filter(e => e.t && e.t.eraId === 'era-6');
  check('every run ends Era VI with exactly three open leads: last-choice, human-thread, machine-limit', lastEnds.length > 0 && lastEnds.every(e => { const ids = TL.openLeads(e.t).map(l => l.id).sort().join(','); return ids === 'human-thread,last-choice,machine-limit'; }), lastEnds.length + ' runs');
  check('all three final leads are opened at The Last Reading', ['last-choice', 'human-thread', 'machine-limit'].every(id => (byId['e6-threshold'].effects.leads.open || []).some(o => o.id === id)));
  check('the last card ties its next line to the human-thread lead', /^Next, you will see/.test(fin.next || '') && fin.lead === 'human-thread' && /keep the thread/i.test(fin.next || ''), fin.next);
  check('the five Alexandria endings are unchanged and the finale has exactly three routes: good, middle, bad', Array.isArray(PACK.endings) && PACK.endings.length === 5 && !!PACK.finale && PACK.finale.routes.length === 3 && PACK.finale.routes.map(r => r.outcome).sort().join(',') === 'bad,good,middle', PACK.finale && PACK.finale.routes.map(r => r.id).join(','));
  /* Six eras fit the caps: measured, no cap raised. */
  const sizes = [...endStates.map(e => JSON.stringify(e.t).length), ...cardEvents.map(e => JSON.stringify(e.thread).length)];
  const widest = Math.max(...sizes);
  console.log(`--- widest thread with six eras: ${widest} bytes of the 65536 save cap; declared facts: ${Object.keys(PACK.facts).length} of 360 ---`);
  check('every end-of-era thread fits well under the 64 KB save cap with six eras', !!PACK.limits && PACK.limits.maxBytes === 65536 && widest < 49152, String(widest));
  check('the declared facts fit the server fact cap with six eras', Object.keys(PACK.facts || {}).length <= 360, String(Object.keys(PACK.facts || {}).length));
}

/* ---------------- The finale: three saga endings ---------------- */
{
  const FIN = PACK.finale;
  const finScenes = PACK.scenes.filter(s => s.eraId === FIN.id);
  const finAuthored = authored.filter(s => s.eraId === FIN.id);
  check('the finale has three routes, one per ending', FIN.routes.length === 3 && FIN.routes.every(r => r.id && r.title && r.label && r.summary && r.tagline && r.when && r.facts && Object.keys(r.facts).length === 1));
  check('the three routes are the good, the middle and the bad outcome', FIN.routes.map(r => r.outcome).join(',') === 'good,bad,middle' && FIN.routes.map(r => r.title).join(',') === 'The Open Thread,The Closed Record,The Kept Thread');
  for (const r of FIN.routes) {
    const list = finScenes.filter(s => s.condition && s.condition.fact && r.facts[s.condition.fact]);
    check('route ' + r.id + ' has 4 authored scenes: 3 playable and its own end card', list.length === 4 && list.filter(s => s.kind !== 'chapter-end').length === 3 && list.filter(s => s.kind === 'chapter-end').length === 1, list.map(s => s.id).join(','));
    check('route ' + r.id + ' has 3 choices in every playable scene', list.filter(s => s.kind !== 'chapter-end').every(s => s.choices.length === 3), list.map(s => (s.choices || []).length).join(','));
    check('route ' + r.id + ' ends on its own card with a closing line', list.slice(-1)[0].card && list.slice(-1)[0].card.closing.length > 20);
  }
  /* The rule reads the thread: facts from Eras IV, V and VI, variables, and the leads. */
  const gw = JSON.stringify(FIN.routes[0].when), bw = JSON.stringify(FIN.routes[1].when), mw = JSON.stringify(FIN.routes[2].when);
  check('the good rule reads Era IV, Era V and Era VI facts, variables and the last-choice lead', /e4\./.test(gw) && /e5\./.test(gw) && /e6\./.test(gw) && /"var":"technology"/.test(gw) && /"var":"stability"/.test(gw) && /"lead":"last-choice"/.test(gw));
  check('the bad rule reads Era VI facts, the trade variable and the human-thread lead', /e6\./.test(bw) && /"var":"trade"/.test(bw) && /"lead":"human-thread"/.test(bw));
  check('the middle rule is its own rule: neither the good nor the bad rule, with machine-limit still open', /"lead":"machine-limit"/.test(mw) && /"not"/.test(mw) && new Set([gw, bw, mw]).size === 3);
  const th = (facts, vars, leads) => ({ facts: facts || {}, vars: vars || {}, leads: leads || {}, decisions: {} });
  const OPEN = { 'last-choice': { status: 'open' }, 'human-thread': { status: 'open' }, 'machine-limit': { status: 'open' } };
  const goodFacts = { 'e6.keeper_open': true, 'e6.open_witness': true, 'e6.memory_open': true, 'e6.water_household': true, 'e6.charter_code': true, 'e5.records_open': true, 'e4.press_texts': true };
  const badFacts = { 'e6.memory_oath': true, 'e6.readers_school': true, 'e6.charter_keep': true };
  const routeOf = (facts, vars, leads) => { const r = TL.finaleRoute(PACK, th(facts, vars, leads)); return r && r.id; };
  check('a thread that cared through Eras IV, V and VI takes the good route', routeOf(goodFacts, { technology: 50, stability: 50, trade: 50 }, OPEN) === 'finale-good');
  check('a thread that kept the record in a few hands takes the bad route', routeOf(badFacts, { trade: 30 }, OPEN) === 'finale-bad');
  check('a thread that matches neither rule takes the middle route', routeOf({ 'e6.keeper_school': true, 'e6.light_plant': true }, { technology: 40, stability: 40, trade: 50 }, OPEN) === 'finale-middle');
  check('a middle thread does not silently get the good route: good facts without the care variables stay middle', routeOf(goodFacts, { technology: 10, stability: 10, trade: 50 }, OPEN) === 'finale-middle' && routeOf(goodFacts, { technology: 50, stability: 10, trade: 50 }, OPEN) === 'finale-middle' && routeOf(Object.assign({}, goodFacts, { 'e5.records_open': false, 'e4.press_texts': false }), { technology: 50, stability: 50 }, OPEN) === 'finale-middle');
  check('the routes exclude each other away from the tie: good fails bad and middle, bad fails good and middle, middle fails both', TL.testWhen(FIN.routes[1].when, th(goodFacts, { technology: 50, stability: 50, trade: 50 }, OPEN)) === false && TL.testWhen(FIN.routes[2].when, th(goodFacts, { technology: 50, stability: 50, trade: 50 }, OPEN)) === false && TL.testWhen(FIN.routes[0].when, th(badFacts, { trade: 30 }, OPEN)) === false && TL.testWhen(FIN.routes[2].when, th(badFacts, { trade: 30 }, OPEN)) === false && TL.testWhen(FIN.routes[0].when, th({}, {}, OPEN)) === false && TL.testWhen(FIN.routes[1].when, th({}, {}, OPEN)) === false);
  /* Tie-break: both rules match; the thread with fewer answered leads takes the bad route, the one with more answered leads takes the good route. */
  const tieFacts = Object.assign({}, goodFacts, badFacts);
  const withAnswered = (n) => { const l = Object.assign({}, OPEN); for (let i = 0; i < n; i++) l['lead-' + i] = { status: 'resolved' }; return l; };
  check('when the good and bad rules are both close, the thread with fewer answered leads takes the bad route', routeOf(tieFacts, { technology: 50, stability: 50, trade: 30 }, withAnswered(10)) === 'finale-bad', routeOf(tieFacts, { technology: 50, stability: 50, trade: 30 }, withAnswered(10)));
  check('when both rules are close, the thread with 44 or more answered leads takes the good route (care is rewarded)', routeOf(tieFacts, { technology: 50, stability: 50, trade: 30 }, withAnswered(FIN.tieBreak.answered)) === 'finale-good', routeOf(tieFacts, { technology: 50, stability: 50, trade: 30 }, withAnswered(FIN.tieBreak.answered)));
  check('the tie-break threshold matches the content: 44 is the number of leads every full thread has answered by the last card', FIN.tieBreak.answered === 44 && FIN.tieBreak.preferMore === 'finale-good' && FIN.tieBreak.preferFewer === 'finale-bad');
  /* Gated options in the finale read earlier facts. */
  const fo = TL.choicesFor(PACK, th({ 'e6.keeper_open': true }, {}, {}), byId['fn-good-cost']).map(c => c.id);
  const fx = TL.choicesFor(PACK, th({}, {}, {}), byId['fn-good-cost']).map(c => c.id);
  check('finale options appear only on some threads (fn-good-cost.slow, fn-good-thread.ship, fn-mid-thread.open)', fo.includes('fn-good-cost.slow') && !fx.includes('fn-good-cost.slow') && TL.choicesFor(PACK, th({ 'e6.stars_compact': true }, {}, {}), byId['fn-good-thread']).map(c => c.id).includes('fn-good-thread.ship') && !TL.choicesFor(PACK, th({}, {}, {}), byId['fn-good-thread']).map(c => c.id).includes('fn-good-thread.ship') && TL.choicesFor(PACK, th({ 'e6.memory_open': true }, {}, {}), byId['fn-mid-thread']).map(c => c.id).includes('fn-mid-thread.open') && !TL.choicesFor(PACK, th({}, {}, {}), byId['fn-mid-thread']).map(c => c.id).includes('fn-mid-thread.open'));
  /* Play full runs (deterministic pseudo-random walk, fixed seed) from Chapter I
     to the last card, then enter and play the finale from each one. The era
     search above proves every era scene is reachable; this proves that every
     ending is reachable by its own rule, that the middle ending is the most
     likely one, and that no finale route is dead. */
  let seed = 20261226;
  const rnd = () => { seed = (seed * 1103515245 + 12345) & 0x7fffffff; return seed / 0x7fffffff; };
  const toEra6End = (t) => {
    for (let n = 0; n < 400; n++) {
      if (t.eraId === 'era-6' && t.status === 'ended') return t;
      if (t.status === 'ended') { t = TL.continueEra(PACK, t, 15); if (!t) return null; continue; }
      const sc = TL.scene(PACK, t);
      if (!sc) return null;
      const opts = TL.choicesFor(PACK, t, sc);
      if (!opts.length) {
        if (sc.kind === 'chapter-end') { t = TL.acknowledge(PACK, t, 15); continue; }
        if (sc.kind === 'discovery') { t = TL.skip(PACK, t, 15); continue; }
        return null;
      }
      t = TL.choose(PACK, t, opts[Math.floor(rnd() * opts.length)].id, 15);
    }
    return null;
  };
  const finReach = new Set(), finDead = [], finSeenEndings = {}, finBad = []; let finWidest = { bytes: 0, id: '' };
  const finLeadOutcomes = { 'last-choice': new Set(), 'human-thread': new Set(), 'machine-limit': new Set() };
  let finRuns = 0;
  const playFinale = (start) => {
    const sc = TL.scene(PACK, start);
    if (!sc) { finBad.push('no scene at ' + start.sceneId); return; }
    finReach.add(sc.id);
    if (sc.kind === 'chapter-end') {
      const tEnd = TL.acknowledge(PACK, start, 16);
      finRuns++;
      const route = TL.finaleEnding(PACK, start);
      const open = TL.openLeads(tEnd);
      if (!route || tEnd.status !== 'ended' || tEnd.endingId !== route.id) finBad.push('end mismatch ' + start.sceneId + ' ' + (route && route.id) + ' ' + tEnd.endingId);
      else finSeenEndings[route.id] = (finSeenEndings[route.id] || 0) + 1;
      if (TL.nextStep(PACK, tEnd) !== null) finBad.push('Continue after finale ' + start.sceneId);
      if (open.length !== 0) finBad.push('open leads at finale end: ' + open.map(l => l.id).join(','));
      for (const id of ['last-choice', 'human-thread', 'machine-limit']) {
        const l = tEnd.leads[id];
        if (!l || l.status !== 'resolved' || l.resolvedEra !== FIN.id || (l.outcome || '').length < 20) finBad.push('lead not paid off ' + id + ' at ' + start.sceneId);
        else finLeadOutcomes[id].add(l.outcome);
      }
      const tSerial = TL.serialize(tEnd);
      if (tSerial.length > finWidest.bytes) { finWidest = { bytes: tSerial.length, id: start.sceneId }; }
      const back = TL.parse(PACK, tSerial);
      if (!back || !TL.validate(PACK, back)) finBad.push('save round trip failed at ' + start.sceneId);
      return;
    }
    const opts = TL.choicesFor(PACK, start, sc);
    if (!opts.length) { finDead.push(sc.id); return; }
    for (const c of opts) { const t2 = TL.choose(PACK, start, c.id, 16); if (t2) playFinale(t2); }
    if (sc.kind === 'discovery') { const t2 = TL.skip(PACK, start, 16); if (t2) playFinale(t2); }
  };
  const SAMPLES = 240;
  const routeCount = {}, enteredScene = {};
  const oneEndPerRoute = {};
  let sampleEnds = 0, answeredMin = 99, answeredMax = 0;
  for (let i = 0; i < SAMPLES; i++) {
    let t = TL.create(PACK, { id: 't-fin-sample' + String(i).padStart(3, '0'), now: 1 });
    while (t.status === 'playing') { const sc = TL.scene(PACK, t); const opts = TL.choicesFor(PACK, t, sc); t = TL.choose(PACK, t, opts[Math.floor(rnd() * opts.length)].id, 15); }
    t = toEra6End(t);
    if (!t || t.eraId !== 'era-6' || t.status !== 'ended' || t.endingId !== null) { finBad.push('sample run did not reach the last card'); continue; }
    sampleEnds++;
    const ans = TL.resolvedLeads(t).length;
    answeredMin = Math.min(answeredMin, ans); answeredMax = Math.max(answeredMax, ans);
    const r = TL.finaleRoute(PACK, t);
    const rid = r ? r.id : 'none';
    routeCount[rid] = (routeCount[rid] || 0) + 1;
    const tIn = TL.continueEra(PACK, t, 16);
    if (!tIn || tIn.eraId !== FIN.id || tIn.status !== 'playing' || !/^fn-/.test(tIn.sceneId)) { finBad.push('enter failed from sample ' + i); continue; }
    const rr = TL.finaleEnding(PACK, tIn);
    if (!rr || rr.id !== rid) finBad.push('route fact mismatch ' + (rr && rr.id) + ' ' + rid);
    enteredScene[rid] = tIn.sceneId;
    if (!oneEndPerRoute[rid]) oneEndPerRoute[rid] = tIn;
  }
  for (const rid of Object.keys(oneEndPerRoute)) playFinale(oneEndPerRoute[rid]);
  console.log(`--- finale: ${sampleEnds} full sampled runs reached the last card; routes by rule: ${JSON.stringify(routeCount)}; finale runs played: ${finRuns}; endings reached: ${JSON.stringify(finSeenEndings)}; answered leads per end: ${answeredMin}..${answeredMax}; widest save with finale: ${finWidest.bytes} bytes ---`);
  check('every sampled run from Chapter I reaches the last card and enters the finale the rule picked', finBad.filter(x => /sample run|enter failed|route fact mismatch/.test(x)).length === 0 && sampleEnds === SAMPLES, finBad.slice(0, 3).join(' | '));
  check('every full run has answered 44 leads by the last card (the tie-break threshold)', answeredMin === 44 && answeredMax === 44, answeredMin + '..' + answeredMax);
  check('each ending is reachable by its own rule', ['finale-good', 'finale-middle', 'finale-bad'].every(id => (routeCount[id] || 0) > 0), JSON.stringify(routeCount));
  check('the middle ending is the most likely one', (routeCount['finale-middle'] || 0) > (routeCount['finale-good'] || 0) && (routeCount['finale-middle'] || 0) > (routeCount['finale-bad'] || 0) && (routeCount['finale-middle'] || 0) > SAMPLES / 2, JSON.stringify(routeCount));
  check('the good and bad endings are possible, not the common case', (routeCount['finale-good'] || 0) < SAMPLES / 2 && (routeCount['finale-bad'] || 0) < SAMPLES / 2, JSON.stringify(routeCount));
  check('every finale scene is reachable from the Era VI ends', finAuthored.every(s => finReach.has(s.id)), finAuthored.filter(s => !finReach.has(s.id)).map(s => s.id).join(','));
  check('the finale has no dead ends and no bad endings', finDead.length === 0 && finBad.length === 0, finDead.concat(finBad).slice(0, 4).join(' | '));
  check('the ending reached always matches the route the rule picked', finRuns > 0 && finBad.filter(x => /mismatch/.test(x)).length === 0, String(finRuns) + ' runs');
  check('the three final leads pay off in the finale with different outcomes on different routes', ['last-choice', 'human-thread', 'machine-limit'].every(id => finLeadOutcomes[id].size >= 3), JSON.stringify({ a: finLeadOutcomes['last-choice'].size, b: finLeadOutcomes['human-thread'].size, c: finLeadOutcomes['machine-limit'].size }));
  check('a full six-era run plus its finale fits well under the 64 KB save cap', finWidest.bytes > 0 && finWidest.bytes < 49152, finWidest.bytes + ' bytes at ' + finWidest.id);
  check('returning from the finale: Continue into the finale works and the last card no longer dead-ends', sampleEnds > 0 && TL.nextStep(PACK, Object.assign(TL.clone(endStates[0].t), { status: 'ended', endingId: null })).finale === true && TL.continueEra(PACK, endStates[0].t, 15).eraId === FIN.id);
  check('the finale opens no new lead and adds its own facts only', FIN.routes.every(r => Object.keys(r.facts).every(f => !!PACK.facts[f])) && finAuthored.every(s => !((s.effects || {}).leads && ((s.effects || {}).leads.open || []).length)));
  const widestAll = Math.max(...[...endStates.map(e => JSON.stringify(e.t).length), finWidest.bytes]);
  console.log(`--- widest thread with six eras and the finale: ${widestAll} bytes of the 65536 save cap; declared facts: ${Object.keys(PACK.facts).length} of 360 ---`);
  check('the declared facts fit the server fact cap with the finale added', Object.keys(PACK.facts || {}).length <= 360, String(Object.keys(PACK.facts || {}).length));
}

console.log(`Phase 7 content checks: ${pass} passed, ${fail} failed.`);
process.exit(fail ? 1 : 0);
