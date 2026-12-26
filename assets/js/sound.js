/* ==========================================================================
   WHAT IF? — cinematic sound engine (no audio files, no libraries)
   Everything is synthesised live with the Web Audio API: sea wash, wind,
   fire crackle, soft pads, and short one-shot effects for choices and cuts.
   - Nothing sounds before a user gesture.
   - Music and ambience/effects have separate volume controls; one master mute.
   - Music and ambience drop while narration speaks (ducking).
   - Small screens get fewer oscillators and noise layers; the tab being
     hidden stops the generators and suspends the audio context; turning
     sound off fades out, stops every node and suspends the context.
   - All preferences are remembered in localStorage (whatif.sound.v1).
   Public API: window.WhatifSound (see docs/standards.md §4).
   ========================================================================== */
(function () {
  'use strict';

  var AC = window.AudioContext || window.webkitAudioContext;
  var supported = !!AC;
  var STORE = 'whatif.sound.v1';
  var SMALL = false;
  if (window.matchMedia) {
    var smallMq = window.matchMedia('(max-width: 720px)');
    SMALL = !!smallMq.matches;
    var onSmallChange = function (e) { SMALL = !!e.matches; };
    if (smallMq.addEventListener) smallMq.addEventListener('change', onSmallChange);
    else if (smallMq.addListener) smallMq.addListener(onSmallChange);
  }

  var ctx = null;
  var master = null;
  var musicBus = null;
  var sfxBus = null;
  var noiseBuf = null;
  var nodes = [];
  var timers = [];
  var gen = 0;
  var enabled = false;
  var wantOn = false;
  var hiddenStop = false;
  var mood = 'home';
  var ducked = false;
  var prefs = { music: 50, sfx: 65 };
  var dom = {};
  var gestureBound = false;
  var suspendToken = 0;
  var moodToken = 0;
  var hideTimer = 0;
  var gestureAt = 0;   /* when the first-gesture start turned sound on: ignore that same click on the dock */

  function clamp(v, a, b) { return Math.max(a, Math.min(b, v)); }
  function now() { return ctx ? ctx.currentTime : 0; }

  function loadPrefs() {
    try {
      var d = JSON.parse(window.localStorage.getItem(STORE) || '{}');
      if (d && typeof d === 'object') {
        prefs.music = typeof d.music === 'number' ? clamp(d.music, 0, 100) : 50;
        prefs.sfx = typeof d.sfx === 'number' ? clamp(d.sfx, 0, 100) : 65;
        wantOn = !!d.on;
      }
    } catch (err) { /* defaults are fine */ }
  }

  function savePrefs() {
    try {
      window.localStorage.setItem(STORE, JSON.stringify({ music: prefs.music, sfx: prefs.sfx, on: wantOn }));
    } catch (err) { /* ignore */ }
  }

  /* Quiet by design: the pads sit well under the voice. */
  function musicLevel() {
    var v = Math.pow(prefs.music / 100, 1.5) * 0.42;
    return v * (ducked ? 0.22 : 1);
  }

  function sfxLevel() {
    var v = Math.pow(prefs.sfx / 100, 1.5) * 0.68;
    return v * (ducked ? 0.55 : 1);
  }

  function ensure() {
    if (ctx || !supported) return !!ctx;
    try {
      ctx = new AC();
      master = ctx.createGain();
      master.gain.value = 0;
      master.connect(ctx.destination);
      musicBus = ctx.createGain();
      musicBus.gain.value = musicLevel();
      musicBus.connect(master);
      sfxBus = ctx.createGain();
      sfxBus.gain.value = sfxLevel();
      sfxBus.connect(master);

      var seconds = SMALL ? 1.8 : 2.6;
      var len = Math.floor(ctx.sampleRate * seconds);
      noiseBuf = ctx.createBuffer(1, len, ctx.sampleRate);
      var data = noiseBuf.getChannelData(0);
      for (var i = 0; i < len; i++) data[i] = Math.random() * 2 - 1;
    } catch (err) {
      ctx = null;
      supported = false;
    }
    return !!ctx;
  }

  function applyLevels() {
    if (!ctx) return;
    var t = now();
    master.gain.setTargetAtTime(enabled && !hiddenStop ? 0.78 : 0, t, 0.12);
    musicBus.gain.setTargetAtTime(musicLevel(), t, 0.25);
    sfxBus.gain.setTargetAtTime(sfxLevel(), t, 0.25);
  }

  /* ---------------- Generators ---------------- */
  function noiseLoop() {
    var src = ctx.createBufferSource();
    src.buffer = noiseBuf;
    src.loop = true;
    return src;
  }

  function addLfo(param, freq, depth, base) {
    var osc = ctx.createOscillator();
    var g = ctx.createGain();
    osc.frequency.value = freq;
    g.gain.value = depth;
    param.value = base;
    osc.connect(g);
    g.connect(param);
    osc.start();
    return osc;
  }

  function stopNode(list) {
    return function () {
      list.forEach(function (n) {
        try { n.stop(); } catch (err) { /* already stopped */ }
      });
    };
  }

  /* Sea wash: filtered noise breathing slowly. */
  function sea(dest, level, freq) {
    var src = noiseLoop();
    var bp = ctx.createBiquadFilter();
    bp.type = 'bandpass';
    bp.frequency.value = freq;
    bp.Q.value = 0.7;
    var g = ctx.createGain();
    var base = level * 0.46;
    g.gain.value = base;
    src.connect(bp);
    bp.connect(g);
    g.connect(dest);
    var lfo = addLfo(g.gain, 0.085, base * 0.55, base);
    src.start();
    return stopNode([src, lfo]);
  }

  /* Wind: lower band noise with a slower breath. */
  function wind(dest, level, freq) {
    var src = noiseLoop();
    var bp = ctx.createBiquadFilter();
    bp.type = 'bandpass';
    bp.frequency.value = freq;
    bp.Q.value = 0.45;
    var g = ctx.createGain();
    var base = level * 0.5;
    g.gain.value = base;
    src.connect(bp);
    bp.connect(g);
    g.connect(dest);
    var lfo = addLfo(g.gain, 0.06, base * 0.6, base);
    src.start();
    return stopNode([src, lfo]);
  }

  /* Warm drone: a small chord through a low-pass. On small screens: one
     oscillator per note and at most three notes (fewer nodes, less CPU). */
  function pad(freqs, level, cutoff) {
    var notes = SMALL ? freqs.slice(0, 3) : freqs;
    var filter = ctx.createBiquadFilter();
    filter.type = 'lowpass';
    filter.frequency.value = cutoff || 600;
    filter.Q.value = 0.4;
    var g = ctx.createGain();
    g.gain.value = level;
    filter.connect(g);
    g.connect(musicBus);
    var oscs = [];
    notes.forEach(function (f, i) {
      var osc = ctx.createOscillator();
      osc.type = 'triangle';
      osc.frequency.value = f;
      osc.detune.value = -3;
      var og = ctx.createGain();
      og.gain.value = 0.62 * (i === 0 ? 1 : 0.7);
      osc.connect(og);
      og.connect(filter);
      osc.start();
      oscs.push(osc);
      if (!SMALL) {
        var osc2 = ctx.createOscillator();
        osc2.type = 'sine';
        osc2.frequency.value = f;
        osc2.detune.value = 5;
        var og2 = ctx.createGain();
        og2.gain.value = 0.34 * (i === 0 ? 1 : 0.7);
        osc2.connect(og2);
        og2.connect(filter);
        osc2.start();
        oscs.push(osc2);
      }
    });
    var lfo = addLfo(g.gain, 0.045, level * 0.28, level);
    oscs.push(lfo);
    return stopNode(oscs);
  }

  /* Fire: short filtered noise pops at irregular moments, routed to ambience. */
  function crackle(level) {
    var my = gen;
    var id = window.setInterval(function () {
      if (my !== gen || !ctx || !enabled || hiddenStop) return;
      if (Math.random() > (SMALL ? 0.42 : 0.5)) return;
      var t = now();
      var dur = 0.018 + Math.random() * 0.05;
      var src = ctx.createBufferSource();
      src.buffer = noiseBuf;
      var bp = ctx.createBiquadFilter();
      bp.type = 'bandpass';
      bp.frequency.value = 1100 + Math.random() * 2200;
      bp.Q.value = 1.3;
      var g = ctx.createGain();
      g.gain.setValueAtTime(0.0001, t);
      g.gain.exponentialRampToValueAtTime(level * (0.3 + Math.random() * 0.6), t + 0.008);
      g.gain.exponentialRampToValueAtTime(0.0001, t + dur);
      src.connect(bp); bp.connect(g); g.connect(sfxBus);
      src.start(t, Math.random() * 1.2, dur + 0.02);
    }, SMALL ? 230 : 130);
    timers.push(id);
  }

  /* Print-shop press: a soft low thump at a steady rhythm. */
  function pressBeat(level, period) {
    var my = gen;
    var id = window.setInterval(function () {
      if (my !== gen || !ctx || !enabled || hiddenStop) return;
      var t = now();
      var src = ctx.createBufferSource();
      src.buffer = noiseBuf;
      var lp = ctx.createBiquadFilter();
      lp.type = 'lowpass';
      lp.frequency.value = 165;
      var g = ctx.createGain();
      g.gain.setValueAtTime(0.0001, t);
      g.gain.exponentialRampToValueAtTime(level, t + 0.02);
      g.gain.exponentialRampToValueAtTime(0.0001, t + 0.28);
      src.connect(lp); lp.connect(g); g.connect(sfxBus);
      src.start(t, 0.2, 0.32);
    }, period || (SMALL ? 2300 : 1750));
    timers.push(id);
  }

  function stopAll() {
    gen++;
    timers.forEach(function (id) { window.clearInterval(id); });
    timers = [];
    nodes.forEach(function (stop) { try { stop(); } catch (err) { /* ignore */ } });
    nodes = [];
  }

  function buildMood(name) {
    stopAll();
    if (!ctx || !enabled || hiddenStop) return;
    switch (name) {
      case 'fire':
        nodes.push(sea(sfxBus, 0.22, 430));
        if (!SMALL) nodes.push(wind(sfxBus, 0.09, 540));
        nodes.push(pad([73.42, 110, 146.83, 174.61], 0.075, 540));
        crackle(0.16);
        break;
      case 'crowd':
        nodes.push(wind(sfxBus, 0.14, 360));
        if (!SMALL) nodes.push(sea(sfxBus, 0.07, 260));
        nodes.push(pad([98, 146.83, 196, 233.08], 0.072, 520));
        break;
      case 'treaty':
        nodes.push(wind(sfxBus, 0.16, 520));
        nodes.push(pad([73.42, 110, 146.83, 220], 0.08, 480));
        break;
      case 'press':
        if (!SMALL) nodes.push(wind(sfxBus, 0.06, 600));
        nodes.push(sea(sfxBus, 0.06, 340));
        nodes.push(pad([130.81, 196, 261.63, 329.63, 392], 0.065, 740));
        pressBeat(0.085);
        break;
      case 'ending':
        nodes.push(sea(sfxBus, 0.17, 400));
        nodes.push(pad([146.83, 220, 293.66, 369.99, 440], 0.075, 700));
        break;
      default: /* home */
        nodes.push(sea(sfxBus, 0.2, 400));
        if (!SMALL) nodes.push(wind(sfxBus, 0.06, 480));
        nodes.push(pad([73.42, 110, 146.83, 174.61, 220], 0.07, 520));
        break;
    }
  }

  /* ---------------- One-shot effects: short and soft ---------------- */
  function tone(freq, t, dur, level, type, slideTo) {
    var osc = ctx.createOscillator();
    var g = ctx.createGain();
    osc.type = type || 'sine';
    osc.frequency.setValueAtTime(freq, t);
    if (slideTo) osc.frequency.exponentialRampToValueAtTime(slideTo, t + dur);
    g.gain.setValueAtTime(0.0001, t);
    g.gain.exponentialRampToValueAtTime(level, t + 0.018);
    g.gain.exponentialRampToValueAtTime(0.0001, t + dur);
    osc.connect(g);
    g.connect(sfxBus);
    osc.start(t);
    osc.stop(t + dur + 0.05);
  }

  function noiseHit(t, dur, freq, q, level) {
    var src = ctx.createBufferSource();
    src.buffer = noiseBuf;
    var bp = ctx.createBiquadFilter();
    bp.type = 'bandpass';
    bp.frequency.setValueAtTime(freq, t);
    bp.Q.value = q || 1;
    var g = ctx.createGain();
    g.gain.setValueAtTime(0.0001, t);
    g.gain.exponentialRampToValueAtTime(level, t + 0.015);
    g.gain.exponentialRampToValueAtTime(0.0001, t + dur);
    src.connect(bp); bp.connect(g); g.connect(sfxBus);
    src.start(t, Math.random() * 1.2, dur + 0.05);
  }

  function ready() { return ctx && enabled && !hiddenStop; }

  function sfxChoice() {
    if (!ready()) return;
    var t = now();
    tone(587.33, t, 0.34, 0.12, 'sine');
    tone(880, t + 0.055, 0.4, 0.065, 'sine');
    noiseHit(t, 0.07, 2200, 0.9, 0.045);
  }

  function sfxShift() {
    if (!ready()) return;
    var t = now();
    var src = ctx.createBufferSource();
    src.buffer = noiseBuf;
    src.loop = true;
    var bp = ctx.createBiquadFilter();
    bp.type = 'bandpass';
    bp.Q.value = 0.8;
    bp.frequency.setValueAtTime(220, t);
    bp.frequency.exponentialRampToValueAtTime(1400, t + 0.4);
    bp.frequency.exponentialRampToValueAtTime(420, t + 0.95);
    var g = ctx.createGain();
    g.gain.setValueAtTime(0.0001, t);
    g.gain.exponentialRampToValueAtTime(0.15, t + 0.2);
    g.gain.exponentialRampToValueAtTime(0.0001, t + 1.0);
    src.connect(bp); bp.connect(g); g.connect(sfxBus);
    src.start(t);
    src.stop(t + 1.05);
    tone(73.42, t, 0.85, 0.11, 'sine', 55);
  }

  function sfxBack() {
    if (!ready()) return;
    var t = now();
    tone(392, t, 0.24, 0.085, 'sine');
    tone(261.63, t + 0.09, 0.34, 0.085, 'sine');
  }

  function sfxTick() {
    if (!ready()) return;
    tone(1174.66, now(), 0.06, 0.038, 'sine');
  }

  function sfxChime() {
    if (!ready()) return;
    var t = now();
    tone(587.33, t, 0.7, 0.075, 'sine');
    tone(880, t + 0.11, 0.8, 0.06, 'sine');
    tone(1174.66, t + 0.22, 0.9, 0.04, 'sine');
  }

  /* ---------------- On / off and lifecycle ---------------- */
  function fadeOutAndSuspend() {
    if (!ctx) return;
    var token = ++suspendToken;
    var t = now();
    master.gain.setTargetAtTime(0, t, 0.07);
    window.setTimeout(function () {
      if (token !== suspendToken || enabled) return;
      stopAll();
      if (ctx && ctx.state === 'running' && ctx.suspend) {
        try { ctx.suspend(); } catch (err) { /* ignore */ }
      }
    }, 300);
  }

  function enable() {
    if (!supported) { updateUI(); return false; }
    if (!ensure()) return false;
    suspendToken++;
    moodToken++;
    hiddenStop = false;
    /* "interrupted" (iOS) and "suspended" both need a resume inside the gesture. */
    if (ctx.state !== 'running' && ctx.resume) {
      try {
        var pr = ctx.resume();
        if (pr && typeof pr.catch === 'function') pr.catch(function () { /* ignore */ });
      } catch (err) { /* ignore */ }
    }
    enabled = true;
    wantOn = true;
    savePrefs();
    buildMood(mood);
    applyLevels();
    updateUI();
    return true;
  }

  function disable() {
    enabled = false;
    wantOn = false;
    moodToken++;
    savePrefs();
    updateUI();
    /* Fade the master bus first, then stop the generators and suspend. */
    fadeOutAndSuspend();
  }

  function toggle() { return enabled ? (disable(), false) : enable(); }

  /* Scene change: let the old mood fall quiet for a moment, swap the
     generators, then bring the new mood up. No click, no hard cut. */
  function setMood(name) {
    name = name || 'home';
    if (mood === name) return;
    mood = name;
    if (!enabled || !ctx || hiddenStop) return;
    var token = ++moodToken;
    var t = now();
    musicBus.gain.setTargetAtTime(0.0001, t, 0.09);
    sfxBus.gain.setTargetAtTime(0.0001, t, 0.09);
    window.setTimeout(function () {
      if (token !== moodToken || !enabled || !ctx || hiddenStop) return;
      stopAll();
      buildMood(mood);
      applyLevels();
    }, 300);
  }

  function setDuck(on) {
    on = !!on;
    if (ducked === on) return;
    ducked = on;
    applyLevels();
  }

  function onVisibility() {
    if (!ctx) return;
    if (document.hidden) {
      if (!enabled) return;
      hiddenStop = true;
      stopAll();
      var t = now();
      master.gain.setTargetAtTime(0, t, 0.08);
      if (hideTimer) window.clearTimeout(hideTimer);
      hideTimer = window.setTimeout(function () {
        hideTimer = 0;
        if (document.hidden && enabled && ctx && ctx.state === 'running' && ctx.suspend) {
          try { ctx.suspend(); } catch (err) { /* ignore */ }
        }
      }, 220);
    } else {
      if (hideTimer) { window.clearTimeout(hideTimer); hideTimer = 0; }
      if (!enabled || !hiddenStop) return;
      hiddenStop = false;
      try {
        var pr = ctx.resume();
        if (pr && typeof pr.catch === 'function') pr.catch(function () { /* ignore */ });
      } catch (err) { /* ignore */ }
      buildMood(mood);
      applyLevels();
    }
  }

  /* Some browsers suspend the context on their own (tab switch, phone call,
     interruptions). A real tap or key press is the safe moment to resume. */
  function resumeIfNeeded() {
    if (!enabled || hiddenStop || !ctx || ctx.state === 'running') return;
    try {
      var pr = ctx.resume();
      if (pr && typeof pr.catch === 'function') pr.catch(function () { /* ignore */ });
    } catch (err) { /* ignore */ }
  }

  /* ---------------- Interface ---------------- */
  function updateUI() {
    if (dom.dock) dom.dock.classList.toggle('is-on', enabled);
    if (dom.toggle) {
      dom.toggle.setAttribute('aria-pressed', enabled ? 'true' : 'false');
      dom.toggle.setAttribute('aria-label', enabled ? 'Turn sound off' : (supported ? 'Turn sound on' : 'Sound is not available in this browser'));
    }
    if (dom.label) dom.label.textContent = enabled ? 'Sound on' : (supported ? 'Sound off' : 'No audio');
    if (dom.mute) dom.mute.textContent = enabled ? 'Mute all sound' : 'Turn sound on';
    if (dom.music) { dom.music.value = String(prefs.music); dom.music.setAttribute('aria-valuetext', prefs.music + ' percent'); }
    if (dom.musicOut) dom.musicOut.textContent = String(prefs.music);
    if (dom.sfx) { dom.sfx.value = String(prefs.sfx); dom.sfx.setAttribute('aria-valuetext', prefs.sfx + ' percent'); }
    if (dom.sfxOut) dom.sfxOut.textContent = String(prefs.sfx);
  }

  function closePanel() {
    if (!dom.panel || dom.panel.hidden) return;
    dom.panel.hidden = true;
    if (dom.mix) dom.mix.setAttribute('aria-expanded', 'false');
  }

  function bindUI() {
    dom.dock = document.getElementById('soundDock');
    dom.toggle = document.getElementById('soundToggle');
    dom.label = document.getElementById('soundLabel');
    dom.mix = document.getElementById('soundMix');
    dom.panel = document.getElementById('soundPanel');
    dom.mute = document.getElementById('soundMute');
    dom.music = document.getElementById('sndMusic');
    dom.musicOut = document.getElementById('sndMusicOut');
    dom.sfx = document.getElementById('sndSfx');
    dom.sfxOut = document.getElementById('sndSfxOut');

    if (dom.toggle) {
      dom.toggle.addEventListener('click', function () {
        if (Date.now() - gestureAt < 400) return;
        if (!enabled) enable(); else disable();
      });
    }
    if (dom.mix && dom.panel) {
      dom.mix.addEventListener('click', function (e) {
        e.stopPropagation();
        var open = dom.panel.hidden;
        dom.panel.hidden = !open;
        dom.mix.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
      dom.panel.addEventListener('click', function (e) { e.stopPropagation(); });
      document.addEventListener('click', closePanel);
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closePanel();
      });
    }
    if (dom.mute) {
      dom.mute.addEventListener('click', function () {
        if (Date.now() - gestureAt < 400) return;
        if (enabled) disable(); else enable();
      });
    }
    if (dom.music) {
      dom.music.addEventListener('input', function () {
        prefs.music = clamp(Number(dom.music.value) || 0, 0, 100);
        savePrefs();
        applyLevels();
        updateUI();
      });
    }
    if (dom.sfx) {
      dom.sfx.addEventListener('input', function () {
        prefs.sfx = clamp(Number(dom.sfx.value) || 0, 0, 100);
        savePrefs();
        applyLevels();
        updateUI();
      });
    }
  }

  /* Start a saved "on" preference only after the visitor interacts with the page. */
  function bindFirstGesture() {
    if (gestureBound || !wantOn) return;
    gestureBound = true;
    var fire = function () {
      document.removeEventListener('pointerdown', fire, true);
      document.removeEventListener('keydown', fire, true);
      if (wantOn && !enabled) { enable(); gestureAt = Date.now(); }
    };
    document.addEventListener('pointerdown', fire, true);
    document.addEventListener('keydown', fire, true);
  }

  function init() {
    loadPrefs();
    bindUI();
    updateUI();
    if (wantOn) bindFirstGesture();
    document.addEventListener('visibilitychange', onVisibility);
    document.addEventListener('pointerdown', resumeIfNeeded, true);
    document.addEventListener('keydown', resumeIfNeeded, true);
  }

  window.WhatifSound = {
    supported: supported,
    init: init,
    enable: enable,
    disable: disable,
    toggle: toggle,
    setMood: setMood,
    setDuck: setDuck,
    isOn: function () { return enabled; },
    contextState: function () { return ctx ? ctx.state : 'none'; },
    /* Read-only snapshot of the audio graph, used by docs and the QA suite. */
    levels: function () {
      return {
        master: master ? master.gain.value : null,
        music: musicBus ? musicBus.gain.value : null,
        sfx: sfxBus ? sfxBus.gain.value : null,
        mood: mood,
        ducked: ducked,
        nodes: nodes.length,
        timers: timers.length
      };
    },
    choice: sfxChoice,
    shift: sfxShift,
    back: sfxBack,
    tick: sfxTick,
    chime: sfxChime
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
