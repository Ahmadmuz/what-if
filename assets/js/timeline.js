/* ==========================================================================
   WHAT IF? — The Living History Project: timeline engine (Phase 7).

   Pure functions only: no DOM, no storage, no network. Every call takes the
   content pack (window.WHATIF_TIMELINE, built by includes/timeline.php) and a
   thread document, and returns a new thread document. That makes the engine
   testable in Node and keeps persistence and UI separate.

   Thread document (v2):
     { v:2, id, slug, name, eraId, sceneId, status:'playing'|'ended',
       endingId:null|string, decisions:{sceneId:{choiceId,at}}, facts:{id:bool},
       vars:{name:0..100}, world:{institutions:[],dynasties:[],cities:[]},
       ack:{sceneId:true}, milestones:[{eraId,endingId,at}],
       leads:{leadId:{id, question, openedIn, openedEra, status:'open'|'resolved',
                      resolvedIn, resolvedEra, outcome}}, createdAt, updatedAt }

   Leads are open questions that pull the player forward. A turning point or
   era end opens them; a later scene or choice resolves them. A condition or
   a choice can ask for a lead, so resolving a lead changes text or options.

   Rules:
   - A 'turning' scene is mandatory: it cannot be skipped. If it has choices,
     one must be made; a scene without choices must be acknowledged.
   - A 'discovery' scene is optional: canSkip() is true, and the UI may offer
     "Read it" or "Leave it".
   - A choice applies its effects at once (vars, facts, world). Era files may
     add rules that run when a scene is entered or an era ends, so a decision
     reaches a later era through named facts, not through a raw score.
   - Chapter I (the four old decisions) keeps its old ending rule and 16 paths.
     See data/timeline/alexandria/legacy.php.
   ========================================================================== */
(function (root, factory) {
  if (typeof module === 'object' && module.exports) {
    module.exports = factory();
  } else {
    root.WhatifTimeline = factory();
  }
})(typeof self !== 'undefined' ? self : this, function () {
  'use strict';

  var VERSION = 2;
  var MAX_THREADS = 12;
  var MAX_BYTES = 65536;
  var ID_REGEX = /^[a-z0-9][a-z0-9-]{7,39}$/;

  function clone(o) { return JSON.parse(JSON.stringify(o)); }
  function clamp(n, a, b) { return Math.max(a, Math.min(b, n)); }
  function now(opt) { return typeof opt === 'number' && isFinite(opt) ? Math.floor(opt) : Date.now(); }

  function newId() {
    var rnd = '';
    try {
      if (typeof crypto !== 'undefined' && crypto.getRandomValues) {
        var a = new Uint8Array(6);
        crypto.getRandomValues(a);
        for (var i = 0; i < a.length; i++) rnd += ('0' + a[i].toString(16)).slice(-2);
      }
    } catch (err) { rnd = ''; }
    if (!rnd) rnd = Math.random().toString(16).slice(2, 14);
    return 't-' + Date.now().toString(36) + '-' + rnd;
  }

  function validId(id) { return typeof id === 'string' && ID_REGEX.test(id); }

  function index(pack) {
    var byId = {}, order = {};
    (pack.scenes || []).forEach(function (s, i) {
      byId[s.id] = s;
      order[s.id] = i;
    });
    return { byId: byId, order: order };
  }

  function eraById(pack, eraId) {
    var list = pack.eras || [];
    for (var i = 0; i < list.length; i++) if (list[i].id === eraId) return list[i];
    /* The finale (the three saga endings) is not one of the six eras. */
    if (pack.finale && eraId === pack.finale.id) return pack.finale;
    return null;
  }

  /** The finale block, when the pack has routes and finale scenes. */
  function finaleOf(pack) {
    var f = pack && pack.finale;
    if (!f || !(f.routes || []).length) return null;
    if (!scenesOfEra(pack, f.id || 'finale').length) return null;
    return f;
  }

  function scenesOfEra(pack, eraId) {
    return (pack.scenes || []).filter(function (s) { return s.eraId === eraId; });
  }

  /** First scene of an era whose condition passes for this thread. */
  function firstScene(pack, eraId, thread) {
    var list = scenesOfEra(pack, eraId);
    for (var i = 0; i < list.length; i++) {
      if (testCondition(list[i].condition, thread || { facts: {}, vars: {} })) return list[i];
    }
    return null;
  }

  function zeroVars(pack) {
    var v = {};
    (pack.vars || []).forEach(function (k) { v[k] = 0; });
    return v;
  }

  function testCondition(cond, thread) {
    if (!cond || typeof cond !== 'object') return true;
    if (Array.isArray(cond.all) || Array.isArray(cond.any) || Array.isArray(cond.not)) return testWhen(cond, thread);
    if (typeof cond.fact === 'string' && !thread.facts[cond.fact]) return false;
    if (typeof cond.lead === 'string' && !leadOpen(thread, cond.lead)) return false;
    if (typeof cond.leadResolved === 'string' && !leadResolved(thread, cond.leadResolved)) return false;
    if (typeof cond.var === 'string') {
      var n = thread.vars[cond.var] || 0;
      if (typeof cond.gte === 'number' && n < cond.gte) return false;
      if (typeof cond.gt === 'number' && n <= cond.gt) return false;
      if (typeof cond.lte === 'number' && n > cond.lte) return false;
      if (typeof cond.lt === 'number' && n >= cond.lt) return false;
    }
    return true;
  }

  /** Rule = {all:[cond], any:[cond], not:[cond]} against facts and variables. */
  function testWhen(when, thread) {
    if (!when || typeof when !== 'object') return true;
    /* A bare condition such as {fact:'x'}, {lead:'id'} or {var:'x',gte:5}. */
    if (!Array.isArray(when.all) && !Array.isArray(when.any) && !Array.isArray(when.not)) return testCondition(when, thread);
    var i;
    if (Array.isArray(when.all)) {
      for (i = 0; i < when.all.length; i++) if (!testCondition(when.all[i], thread)) return false;
    }
    if (Array.isArray(when.any) && when.any.length) {
      var ok = false;
      for (i = 0; i < when.any.length; i++) if (testCondition(when.any[i], thread)) { ok = true; break; }
      if (!ok) return false;
    }
    if (Array.isArray(when.not)) {
      for (i = 0; i < when.not.length; i++) if (testCondition(when.not[i], thread)) return false;
    }
    return true;
  }

  var LEAD_REGEX = /^[a-z0-9][a-z0-9-]{2,39}$/;

  function leadOpen(thread, id) {
    var l = thread && thread.leads ? thread.leads[id] : null;
    return !!(l && l.status === 'open');
  }

  function leadResolved(thread, id) {
    var l = thread && thread.leads ? thread.leads[id] : null;
    return !!(l && l.status === 'resolved');
  }

  /** Open leads in the order they were opened. Optionally filter by era. */
  function openLeads(thread, eraId) {
    var out = [], k, l, list = (thread && thread.leads) || {};
    for (k in list) {
      if (!Object.prototype.hasOwnProperty.call(list, k)) continue;
      l = list[k];
      if (l && l.status === 'open' && (!eraId || l.openedEra === eraId)) out.push(l);
    }
    return out;
  }

  /** Resolved leads in the order they were opened. Optionally filter by era. */
  function resolvedLeads(thread, eraId) {
    var out = [], k, l, list = (thread && thread.leads) || {};
    for (k in list) {
      if (!Object.prototype.hasOwnProperty.call(list, k)) continue;
      l = list[k];
      if (l && l.status === 'resolved' && (!eraId || l.openedEra === eraId)) out.push(l);
    }
    return out;
  }

  function applyEffects(thread, effects) {
    if (!effects) return thread;
    var k;
    if (effects.leads) {
      if (!thread.leads || typeof thread.leads !== 'object') thread.leads = {};
      (effects.leads.open || []).forEach(function (o) {
        if (!o || typeof o.id !== 'string' || !LEAD_REGEX.test(o.id)) return;
        if (thread.leads[o.id]) return;
        thread.leads[o.id] = {
          id: o.id,
          question: String(o.question || '').slice(0, 160),
          openedIn: thread.sceneId || '',
          openedEra: thread.eraId || '',
          status: 'open',
          resolvedIn: null,
          resolvedEra: null,
          outcome: ''
        };
      });
      (effects.leads.resolve || []).forEach(function (r) {
        var id = typeof r === 'string' ? r : (r && r.id);
        var l = id && thread.leads ? thread.leads[id] : null;
        if (!l || l.status !== 'open') return;
        l.status = 'resolved';
        l.resolvedIn = thread.sceneId || '';
        l.resolvedEra = thread.eraId || '';
        l.outcome = String((r && r.outcome) || '').slice(0, 160);
      });
    }
    if (effects.facts) {
      for (k in effects.facts) {
        if (Object.prototype.hasOwnProperty.call(effects.facts, k)) thread.facts[k] = !!effects.facts[k];
      }
    }
    if (effects.vars) {
      for (k in effects.vars) {
        if (Object.prototype.hasOwnProperty.call(effects.vars, k) && typeof thread.vars[k] === 'number') {
          thread.vars[k] = clamp(thread.vars[k] + (Number(effects.vars[k]) || 0), 0, 100);
        }
      }
    }
    if (Array.isArray(effects.world)) {
      effects.world.forEach(function (w) {
        if (!w || typeof w.id !== 'string') return;
        var list = thread.world.institutions;
        for (var i = 0; i < list.length; i++) {
          if (list[i].id === w.id) {
            list[i].name = String(w.name || list[i].name);
            list[i].state = String(w.state || '');
            return;
          }
        }
        list.push({ id: w.id, name: String(w.name || w.id), state: String(w.state || '') });
      });
    }
    return thread;
  }

  /** Run rules whose `when` matches. Each rule may be limited to a stage. */
  function resolveRules(pack, thread, stage) {
    var t = clone(thread), applied = [];
    (pack.rules || []).forEach(function (rule) {
      if (!rule || !rule.then) return;
      if (stage && rule.stage && rule.stage !== stage) return;
      if (!testWhen(rule.when, t)) return;
      applyEffects(t, rule.then);
      if (rule.then.note) applied.push(String(rule.then.note));
    });
    return { thread: t, applied: applied };
  }

  function create(pack, opts) {
    opts = opts || {};
    var eraId = opts.eraId;
    if (!eraId) {
      for (var i = 0; i < (pack.eras || []).length; i++) {
        if (pack.eras[i].status === 'live' && scenesOfEra(pack, pack.eras[i].id).length) { eraId = pack.eras[i].id; break; }
      }
    }
    var first = eraId ? firstScene(pack, eraId, { facts: {}, vars: {} }) : null;
    var ts = now(opts.now);
    return {
      v: VERSION,
      id: validId(opts.id) ? opts.id : newId(),
      slug: pack.slug,
      name: String(opts.name || 'Thread').slice(0, 60),
      eraId: eraId || '',
      sceneId: first ? first.id : '',
      status: 'playing',
      endingId: null,
      decisions: {},
      facts: {},
      vars: zeroVars(pack),
      world: { institutions: [], dynasties: [], cities: [] },
      ack: {},
      milestones: [],
      leads: {},
      createdAt: ts,
      updatedAt: ts
    };
  }

  /** The scene the thread is on now, or null when the chapter or era has ended. */
  function scene(pack, thread) {
    if (!thread || thread.status !== 'playing') return null;
    return index(pack).byId[thread.sceneId] || null;
  }

  function currentEra(pack, thread) { return eraById(pack, thread.eraId); }

  function isTurning(sc) { return !!sc && sc.kind === 'turning'; }
  function isDiscovery(sc) { return !!sc && sc.kind === 'discovery'; }

  /** A turning scene is mandatory; a discovery may be left unread. */
  function canSkip(sc) { return isDiscovery(sc); }

  function nextScene(pack, thread, afterId) {
    var ix = index(pack);
    var start = ix.order[afterId];
    if (typeof start !== 'number') return null;
    /* Chapter I is a closed chapter: its last choice goes to an ending, not
       straight into the next era. continueEra() opens Era II on request. */
    var inChapter = !!pack.scenes[start].chapter;
    for (var i = start + 1; i < pack.scenes.length; i++) {
      var s = pack.scenes[i];
      if (inChapter && !s.chapter) break;
      if (!testCondition(s.condition, thread)) continue;
      return s;
    }
    return null;
  }

  /** The old ending rule from assets/js/scenario.js, kept for the 16 old paths. */
  function endingMatches(e, ids) {
    var i;
    if (Array.isArray(e.requires) && e.requires.length) {
      for (i = 0; i < e.requires.length; i++) if (ids.indexOf(e.requires[i]) < 0) return false;
    }
    if (Array.isArray(e.excludes) && e.excludes.length) {
      for (i = 0; i < e.excludes.length; i++) if (ids.indexOf(e.excludes[i]) >= 0) return false;
    }
    return true;
  }

  function endingFor(pack, knowledge, ids) {
    var list = pack.endings || [];
    if (!list.length) return null;
    var i, e;
    for (i = 0; i < list.length; i++) {
      e = list[i];
      if (!e.requires && !e.excludes) continue;
      if (typeof e.min === 'number' && knowledge < e.min) continue;
      if (endingMatches(e, ids)) return e;
    }
    for (i = 0; i < list.length; i++) {
      e = list[i];
      if (e.requires || e.excludes) continue;
      if (typeof e.min !== 'number' || knowledge >= e.min) return e;
    }
    return list[list.length - 1];
  }

  /** Old bare choice ids in node order, rebuilt from the scene decisions. */
  function legacyIds(pack, thread) {
    var out = [];
    (pack.scenes || []).forEach(function (s) {
      if (!s.chapter) return;
      var d = thread.decisions[s.id];
      if (!d) return;
      for (var i = 0; i < (s.choices || []).length; i++) {
        if (s.choices[i].id === d.choiceId) { out.push(s.choices[i].oldId); break; }
      }
    });
    return out;
  }

  function choiceOf(sc, choiceId) {
    var list = (sc && sc.choices) || [];
    for (var i = 0; i < list.length; i++) if (list[i].id === choiceId) return list[i];
    return null;
  }

  /** Move to the next scene, finish the era, or finish the whole thread. */
  function advanceFrom(pack, thread, afterId, ts) {
    var nx = nextScene(pack, thread, afterId);
    if (nx) {
      thread.sceneId = nx.id;
      thread.eraId = nx.eraId;
      thread.status = 'playing';
      return thread;
    }
    /* No later scene in the pack: the chapter/era is over. */
    return endCurrent(pack, thread, ts, index(pack).byId[afterId]);
  }

  function endCurrent(pack, thread, ts, finished) {
    var era = eraById(pack, thread.eraId);
    var isChapter = finished ? !!finished.chapter : false;
    if (!finished) {
      (pack.scenes || []).forEach(function (s) {
        if (s.chapter && s.eraId === thread.eraId) isChapter = true;
      });
    }

    /* Chapter I keeps its old ending rule. The reached ending is recorded as a
       milestone and seeds Era II. The player then decides when to continue. */
    if (isChapter) {
      var ids = legacyIds(pack, thread);
      var k = 0;
      (pack.scenes || []).forEach(function (s) {
        if (!s.chapter) return;
        var d = thread.decisions[s.id];
        if (!d) return;
        (s.choices || []).forEach(function (c) { if (c.id === d.choiceId) k += (c.knowledge || 0); });
      });
      var e = endingFor(pack, k, ids);
      if (e) {
        applyEffects(thread, { facts: e.facts, vars: e.vars, world: e.world });
        thread.endingId = e.id;
        thread.milestones.push({ eraId: thread.eraId, endingId: e.id, at: ts });
      }
      thread.status = 'ended';
      return resolveRules(pack, thread, 'era-end').thread;
    }

    /* The finale: record the ending its route reached and end the thread.
       No era rule runs here; the finale has its own three rules. */
    if (pack.finale && thread.eraId === pack.finale.id) {
      var fin = finaleEnding(pack, thread);
      thread.endingId = fin ? fin.id : null;
      thread.status = 'ended';
      return thread;
    }

    /* An authored era: run its end rules. If a later live era has scenes,
       move into it; otherwise the thread ends here. */
    var res = resolveRules(pack, thread, 'era-end');
    thread = res.thread;
    var eras = pack.eras || [];
    var ix = -1;
    for (var i = 0; i < eras.length; i++) if (eras[i].id === thread.eraId) ix = i;
    for (var j = ix + 1; j < eras.length; j++) {
      var next = eras[j];
      if (next.status === 'live') {
        var first = firstScene(pack, next.id, thread);
        if (first) {
          thread.eraId = next.id;
          thread.sceneId = first.id;
          thread.status = 'playing';
          return resolveRules(pack, thread, 'era-enter').thread;
        }
      }
    }
    thread.status = 'ended';
    return thread;
  }

  /** Make a decision on the current scene. Returns a new thread, or null. */
  function choose(pack, thread, choiceId, optNow) {
    if (!thread || thread.status !== 'playing') return null;
    var sc = scene(pack, thread);
    if (!sc) return null;
    if (thread.decisions[sc.id]) return null;
    var ch = choiceOf(sc, choiceId);
    if (!ch) return null;
    if (!testWhen(ch.when, thread)) return null;
    var ts = now(optNow);
    var t = clone(thread);
    t.decisions[sc.id] = { choiceId: ch.id, at: ts };
    applyEffects(t, ch.effects);
    applyEffects(t, sc.effects);
    t.updatedAt = ts;
    t = advanceFrom(pack, t, sc.id, ts);
    return t;
  }

  /**
   * Acknowledge a scene that has no choices (an "examine" scene or a turning
   * point that is read only). A turning scene with choices cannot be skipped
   * this way: it needs choose().
   */
  function acknowledge(pack, thread, optNow) {
    if (!thread || thread.status !== 'playing') return null;
    var sc = scene(pack, thread);
    if (!sc || (sc.choices && sc.choices.length)) return null;
    var ts = now(optNow);
    var t = clone(thread);
    t.ack[sc.id] = true;
    applyEffects(t, sc.effects);
    t.updatedAt = ts;
    return advanceFrom(pack, t, sc.id, ts);
  }

  /** Skip an optional discovery. Returns null for a turning scene. */
  function skip(pack, thread, optNow) {
    if (!thread || thread.status !== 'playing') return null;
    var sc = scene(pack, thread);
    if (!sc || !canSkip(sc)) return null;
    var ts = now(optNow);
    var t = clone(thread);
    t.ack[sc.id] = true;
    /* Leaving a discovery also applies its scene effects: a lead set up on
       the scene is answered by the default resolution when the player walks by. */
    applyEffects(t, sc.effects);
    t.updatedAt = ts;
    return advanceFrom(pack, t, sc.id, ts);
  }

  /** True when the current scene has been resolved (nothing left to do on it). */
  function canAdvance(pack, thread) {
    if (!thread || thread.status !== 'playing') return true;
    var sc = scene(pack, thread);
    if (!sc) return true;
    if (sc.choices && sc.choices.length) return !!thread.decisions[sc.id];
    return !!thread.ack[sc.id];
  }

  /** True when an era has authored scenes outside Chapter I. */
  function hasAuthored(pack, eraId) {
    return scenesOfEra(pack, eraId).some(function (s) { return !s.chapter; });
  }

  /**
   * The finale rule: returns the route (one per ending) for this thread, or
   * null. Routes are tested in pack order (good, bad, middle). When a thread
   * matches more than one route, the answered-lead count decides: at or above
   * tieBreak.answered the thread takes preferMore (the good route), below it
   * preferFewer (the bad route), so care is rewarded.
   */
  function finaleRoute(pack, thread) {
    var f = finaleOf(pack);
    if (!f || !thread) return null;
    var matched = [], i;
    for (i = 0; i < f.routes.length; i++) {
      if (testWhen(f.routes[i].when, thread)) matched.push(f.routes[i]);
    }
    if (!matched.length) return null;
    if (matched.length === 1) return matched[0];
    var tb = f.tieBreak || {};
    var answered = resolvedLeads(thread).length;
    var pref = (typeof tb.answered === 'number' && answered < tb.answered) ? tb.preferFewer : tb.preferMore;
    for (i = 0; i < matched.length; i++) if (matched[i].id === pref) return matched[i];
    return matched[0];
  }

  /** The route a thread is in, read from the fact set when the finale began. */
  function finaleEnding(pack, thread) {
    var f = finaleOf(pack);
    if (!f || !thread || !thread.facts) return null;
    for (var i = 0; i < f.routes.length; i++) {
      var fs = f.routes[i].facts || {}, k;
      for (k in fs) {
        if (Object.prototype.hasOwnProperty.call(fs, k) && thread.facts[k]) return f.routes[i];
      }
    }
    return null;
  }

  /** The finale is open to a thread that ended at the last live era's card. */
  function finaleAvailable(pack, thread) {
    var f = finaleOf(pack);
    if (!f || !thread || thread.status !== 'ended' || thread.endingId !== null) return null;
    if (thread.eraId === f.id) return null;
    var eras = pack.eras || [], last = null, i;
    for (i = 0; i < eras.length; i++) {
      if (eras[i].status === 'live' && scenesOfEra(pack, eras[i].id).length) last = eras[i];
    }
    if (!last || thread.eraId !== last.id) return null;
    return f;
  }

  /** Continue an ended thread into the finale: pick the route by rule, set its fact, open its first scene. */
  function enterFinale(pack, thread, optNow) {
    var f = finaleAvailable(pack, thread);
    if (!f) return null;
    var route = finaleRoute(pack, thread);
    if (!route) return null;
    var t = clone(thread);
    applyEffects(t, { facts: route.facts || {} });
    var first = firstScene(pack, f.id, t);
    if (!first) return null;
    t.eraId = f.id;
    t.sceneId = first.id;
    t.status = 'playing';
    t.endingId = null;
    t.updatedAt = now(optNow);
    return t;
  }

  /** First authored (non-chapter) scene of an era whose condition passes. */
  function firstAuthored(pack, eraId, thread) {
    var list = scenesOfEra(pack, eraId);
    for (var i = 0; i < list.length; i++) {
      if (list[i].chapter) continue;
      if (testCondition(list[i].condition, thread || { facts: {}, vars: {} })) return list[i];
    }
    return null;
  }

  /**
   * The next later live era that has scenes, or null. Used by tests and by
   * nextStep(). After a chapter ending, Era I itself is the next step.
   */
  function nextEra(pack, thread) {
    if (pack.finale && thread && thread.eraId === pack.finale.id) return null;
    var eras = pack.eras || [];
    var ix = -1;
    for (var i = 0; i < eras.length; i++) if (eras[i].id === thread.eraId) ix = i;
    for (var j = ix + 1; j < eras.length; j++) {
      if (eras[j].status === 'live' && scenesOfEra(pack, eras[j].id).length) return eras[j];
    }
    return null;
  }

  /**
   * The era "Continue" moves into, or null. After a chapter ending that is
   * still the same era when the era has its own scenes (Era I holds Chapter I
   * as its opening, then its authored scenes). Otherwise it is the next era.
   */
  function nextStep(pack, thread) {
    if (!thread) return null;
    var f = pack.finale;
    if (f && thread.eraId === f.id) return null;
    var cur = eraById(pack, thread.eraId);
    if (cur && cur.status === 'live' && thread.endingId && hasAuthored(pack, cur.id)) return cur;
    var ne = nextEra(pack, thread);
    if (ne) return ne;
    /* The last card of the last era opens the finale. */
    if (finaleAvailable(pack, thread)) {
      return { id: f.id, numeral: 'Finale', title: f.title, span: f.span || '', blurb: f.blurb || '', status: 'finale', finale: true, next: null };
    }
    return null;
  }

  /** Continue an ended thread into the next live era, or into the finale. Returns a new thread or null. */
  function continueEra(pack, thread, optNow) {
    if (!thread || thread.status !== 'ended') return null;
    var next = nextStep(pack, thread);
    if (!next) return null;
    if (next.finale) return enterFinale(pack, thread, optNow);
    var t = clone(thread);
    /* Pass the whole thread: an opening scene may read carried leads too. */
    var first = firstAuthored(pack, next.id, t);
    if (!first) return null;
    var ts = now(optNow);
    t.eraId = next.id;
    t.sceneId = first.id;
    t.status = 'playing';
    t.endingId = null;
    t.updatedAt = ts;
    var res = resolveRules(pack, t, 'era-enter');
    res.thread.updatedAt = ts;
    return res.thread;
  }

  /** Rebuild a v2 thread from an old v1 save: a list of bare choice ids in node order. */
  function migrateLegacy(pack, oldIds, opts) {
    opts = opts || {};
    var t = create(pack, { id: opts.id, name: opts.name || 'Chapter I thread', now: opts.now });
    var chapters = (pack.scenes || []).filter(function (s) { return s.chapter; });
    (oldIds || []).forEach(function (oldId, i) {
      var sc = chapters[i];
      if (!sc || !t) return;
      if (t.status !== 'playing') return;
      var found = null;
      (sc.choices || []).forEach(function (c) { if (c.oldId === oldId) found = c; });
      if (!found) { t = null; return; }
      if (t.sceneId !== sc.id) t = null;
      if (!t) return;
      t = choose(pack, t, found.id, opts.now);
    });
    return t;
  }

  /** Choices the player may pick on a scene for this thread (respects `when`). */
  function choicesFor(pack, thread, sc) {
    sc = sc || scene(pack, thread);
    if (!sc) return [];
    var out = (sc.choices || []).filter(function (c) {
      if (thread.decisions[sc.id]) return c.id === thread.decisions[sc.id].choiceId;
      return testWhen(c.when, thread);
    });
    return out;
  }

  /** Shape check with no PHP: used before saving in the browser. */
  function validate(pack, thread) {
    if (!thread || typeof thread !== 'object') return false;
    if (thread.v !== VERSION || !validId(thread.id)) return false;
    if (thread.slug !== pack.slug) return false;
    if (thread.status !== 'playing' && thread.status !== 'ended') return false;
    if (!eraById(pack, thread.eraId)) return false;
    var ix = index(pack);
    if (!ix.byId[thread.sceneId]) return false;
    var k;
    for (k in thread.decisions) {
      if (!Object.prototype.hasOwnProperty.call(thread.decisions, k)) continue;
      var sc = ix.byId[k], d = thread.decisions[k];
      if (!sc || !d || !choiceOf(sc, d.choiceId)) return false;
    }
    for (k in thread.facts) {
      if (Object.prototype.hasOwnProperty.call(thread.facts, k) && !pack.facts[k]) return false;
    }
    var names = pack.vars || [];
    for (var i = 0; i < names.length; i++) {
      var n = thread.vars ? thread.vars[names[i]] : null;
      if (typeof n !== 'number' || n < 0 || n > 100) return false;
    }
    if (thread.leads !== undefined) {
      if (!thread.leads || typeof thread.leads !== 'object' || Array.isArray(thread.leads)) return false;
      var count = 0;
      for (k in thread.leads) {
        if (!Object.prototype.hasOwnProperty.call(thread.leads, k)) continue;
        if (++count > 60) return false;
        var ld = thread.leads[k];
        if (!ld || typeof ld !== 'object' || ld.id !== k || !LEAD_REGEX.test(k)) return false;
        if (typeof ld.question !== 'string' || ld.question.length > 160) return false;
        if (ld.status !== 'open' && ld.status !== 'resolved') return false;
        if (typeof ld.openedIn !== 'string' || typeof ld.openedEra !== 'string') return false;
        if (ld.status === 'resolved' && (typeof ld.resolvedIn !== 'string' || typeof ld.resolvedEra !== 'string')) return false;
        if (typeof ld.outcome !== 'string' || ld.outcome.length > 160) return false;
      }
    }
    return true;
  }

  function serialize(thread) { return JSON.stringify(thread); }

  function parse(pack, str) {
    if (typeof str !== 'string' || !str) return null;
    if (str.length > (pack.limits && pack.limits.maxBytes ? pack.limits.maxBytes : MAX_BYTES)) return null;
    try {
      var t = JSON.parse(str);
      return validate(pack, t) ? t : null;
    } catch (err) { return null; }
  }

  return {
    version: VERSION,
    MAX_THREADS: MAX_THREADS,
    MAX_BYTES: MAX_BYTES,
    newId: newId,
    validId: validId,
    create: create,
    scene: scene,
    currentEra: currentEra,
    scenesOfEra: scenesOfEra,
    isTurning: isTurning,
    isDiscovery: isDiscovery,
    canSkip: canSkip,
    canAdvance: canAdvance,
    choicesFor: choicesFor,
    hasAuthored: hasAuthored,
    firstAuthored: firstAuthored,
    testWhen: testWhen,
    openLeads: openLeads,
    resolvedLeads: resolvedLeads,
    leadOpen: leadOpen,
    leadResolved: leadResolved,
    applyEffects: applyEffects,
    resolveRules: resolveRules,
    choose: choose,
    acknowledge: acknowledge,
    skip: skip,
    endingFor: endingFor,
    endingMatches: endingMatches,
    legacyIds: legacyIds,
    nextEra: nextEra,
    nextStep: nextStep,
    continueEra: continueEra,
    finaleRoute: finaleRoute,
    finaleEnding: finaleEnding,
    finaleAvailable: finaleAvailable,
    enterFinale: enterFinale,
    migrateLegacy: migrateLegacy,
    validate: validate,
    serialize: serialize,
    parse: parse,
    clone: clone,
    zeroVars: zeroVars
  };
});
