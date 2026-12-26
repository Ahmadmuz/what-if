/* ==========================================================================
   WHAT IF? — cinematic sound engine (no audio files, no libraries)
   Everything is synthesised live with the Web Audio API: sea wash, wind,
   fire crackle, ambient pads, and one-shot effects for choices and transitions.
   - Nothing sounds before a user gesture.
   - Music and ambience/effects have separate volume controls; one master mute.
   - Music and ambience drop while narration speaks (ducking).
   - All preferences are remembered in localStorage.
   ========================================================================== */
(function () {
  'use strict';

  var AC = window.AudioContext || window.webkitAudioContext;
  var supported = !!AC;
  var STORE = 'whatif.sound.v1';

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
  var mood = 'home';
  var ducked = false;
  var prefs = { music: 50, sfx: 65 };
  var dom = {};
  var gestureBound = false;

  function clamp(v, a, b) { return Math.max(a, Math.min(b, v)); }
  function now() { return ctx ? ctx.currentTime : 0; }

  function loadPrefs() {
    try {
      var d = JSON.parse(window.localStorage.getItem(STORE) || '{}');
      if (d && typeof d === 'object') {
        prefs.music = clamp(Number(d.music) || 0, 0, 100);
        prefs.sfx = clamp(Number(d.sfx) || 0, 0, 100);
        if (typeof d.music !== 'number') prefs.music = 50;
        if (typeof d.sfx !== 'number') prefs.sfx = 65;
        wantOn = !!d.on;
      }
    } catch (err) { /* defaults are fine */ }
  }

  function savePrefs() {
    try {
      window.localStorage.setItem(STORE, JSON.stringify({ music: prefs.music, sfx: prefs.sfx, on: wantOn }));
    } catch (err) { /* ignore */ }
  }

  function musicLevel() {
    var v = Math.pow(prefs.music / 100, 1.4) * 0.5;
    return v * (ducked ? 0.25 : 1);
  }

  function sfxLevel() {
    var v = Math.pow(prefs.sfx / 100, 1.4) * 0.85;
    return v * (ducked ? 0.5 : 1);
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

      var len = Math.floor(ctx.sampleRate * 2.5);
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
    master.gain.setTargetAtTime(enabled ? 0.9 : 0, t, 0.12);
    musicBus.gain.setTargetAtTime(musicLevel(), t, 0.2);
    sfxBus.gain.setTargetAtTime(sfxLevel(), t, 0.2);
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
    g.gain.value = level * 0.55;
    src.connect(bp);
    bp.connect(g);
    g.connect(dest);
    var lfo = addLfo(g.gain, 0.085, level * 0.40, level * 0.55);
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
    g.gain.value = level * 0.6;
    src.connect(bp);
    bp.connect(g);
    g.connect(dest);
    var lfo = addLfo(g.gain, 0.06, level * 0.45, level * 0.6);
    src.start();
    return stopNode([src, lfo]);
  }

  /* Warm drone: a small chord of detuned triangles through a low-pass. */
  function pad(freqs, level, cutoff) {
    var filter = ctx.createBiquadFilter();
    filter.type = 'lowpass';
    filter.frequency.value = cutoff || 600;
    filter.Q.value = 0.4;
    var g = ctx.createGain();
    g.gain.value = level;
    filter.connect(g);
    g.connect(musicBus);
    var oscs = [];
    freqs.forEach(function (f, i) {
      [0, 1].forEach(function (k) {
        var osc = ctx.createOscillator();
        osc.type = k === 0 ? 'triangle' : 'sine';
        osc.frequency.value = f;
        osc.detune.value = k === 0 ? -4 : 5;
        var og = ctx.createGain();
        og.gain.value = (k === 0 ? 0.5 : 0.36) * (i === 0 ? 1 : 0.72);
        osc.connect(og);
        og.connect(filter);
        osc.start();
        oscs.push(osc);
      });
    });
    var lfo = addLfo(g.gain, 0.045, level * 0.32, level);
    oscs.push(lfo);
    return stopNode(oscs);
  }

  /* Fire: short filtered noise pops at irregular moments, routed to ambience. */
  function crackle(level) {
    var my = gen;
    var id = window.setInterval(function () {
      if (my !== gen || !ctx || !enabled) return;
      if (Math.random() > 0.55) return;
      var t = now();
      var dur = 0.02 + Math.random() * 0.07;
      var src = ctx.createBufferSource();
      src.buffer = noiseBuf;
      var bp = ctx.createBiquadFilter();
      bp.type = 'bandpass';
      bp.frequency.value = 1100 + Math.random() * 2400;
      bp.Q.value = 1.3;
      var g = ctx.createGain();
      g.gain.setValueAtTime(0.0001, t);
      g.gain.exponentialRampToValueAtTime(level * (0.35 + Math.random() * 0.65), t + 0.008);
      g.gain.exponentialRampToValueAtTime(0.0001, t + dur);
      src.connect(bp); bp.connect(g); g.connect(sfxBus);
      src.start(t, Math.random() * 1.8, dur + 0.02);
    }, 95);
    timers.push(id);
  }

  /* Print-shop press: a soft low thump at a steady rhythm. */
  function pressBeat(level, period) {
    var my = gen;
    var id = window.setInterval(function () {
      if (my !== gen || !ctx || !enabled) return;
      var t = now();
      var src = ctx.createBufferSource();
      src.buffer = noiseBuf;
      var lp = ctx.createBiquadFilter();
      lp.type = 'lowpass';
      lp.frequency.value = 170;
      var g = ctx.createGain();
      g.gain.setValueAtTime(0.0001, t);
      g.gain.exponentialRampToValueAtTime(level, t + 0.02);
      g.gain.exponentialRampToValueAtTime(0.0001, t + 0.32);
      src.connect(lp); lp.connect(g); g.connect(sfxBus);
      src.start(t, 0.2, 0.36);
    }, period || 1700);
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
    if (!ctx || !enabled) return;
    switch (name) {
      case 'fire':
        nodes.push(sea(sfxBus, 0.24, 430));
        nodes.push(wind(sfxBus, 0.11, 540));
        nodes.push(pad([73.42, 110, 146.83, 174.61], 0.10, 560));
        crackle(0.2);
        break;
      case 'crowd':
        nodes.push(wind(sfxBus, 0.15, 360));
        nodes.push(sea(sfxBus, 0.08, 260));
        nodes.push(pad([98, 146.83, 196, 233.08], 0.10, 520));
        break;
      case 'treaty':
        nodes.push(wind(sfxBus, 0.19, 520));
        nodes.push(pad([73.42, 110, 146.83, 220], 0.11, 470));
        break;
      case 'press':
        nodes.push(wind(sfxBus, 0.07, 600));
        nodes.push(sea(sfxBus, 0.06, 340));
        nodes.push(pad([130.81, 196, 261.63, 329.63, 392], 0.095, 760));
        pressBeat(0.11, 1600);
        break;
      case 'ending':
        nodes.push(sea(sfxBus, 0.18, 400));
        nodes.push(pad([146.83, 220, 293.66, 369.99, 440], 0.10, 720));
        break;
      default: /* home */
        nodes.push(sea(sfxBus, 0.22, 400));
        nodes.push(pad([73.42, 110, 146.83, 174.61, 220], 0.09, 520));
        break;
    }
  }

  /* ---------------- One-shot effects ---------------- */
  function tone(freq, t, dur, level, type, slideTo) {
    var osc = ctx.createOscillator();
    var g = ctx.createGain();
    osc.type = type || 'sine';
    osc.frequency.setValueAtTime(freq, t);
    if (slideTo) osc.frequency.exponentialRampToValueAtTime(slideTo, t + dur);
    g.gain.setValueAtTime(0.0001, t);
    g.gain.exponentialRampToValueAtTime(level, t + 0.015);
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
    src.start(t, Math.random() * 1.5, dur + 0.05);
  }

  function ready() { return ctx && enabled; }

  function sfxChoice() {
    if (!ready()) return;
    var t = now();
    tone(659.25, t, 0.55, 0.16, 'sine');
    tone(987.77, t + 0.05, 0.6, 0.09, 'sine');
    noiseHit(t, 0.09, 2400, 0.9, 0.07);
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
    bp.frequency.setValueAtTime(240, t);
    bp.frequency.exponentialRampToValueAtTime(1700, t + 0.45);
    bp.frequency.exponentialRampToValueAtTime(480, t + 1.1);
    var g = ctx.createGain();
    g.gain.setValueAtTime(0.0001, t);
    g.gain.exponentialRampToValueAtTime(0.22, t + 0.22);
    g.gain.exponentialRampToValueAtTime(0.0001, t + 1.15);
    src.connect(bp); bp.connect(g); g.connect(sfxBus);
    src.start(t);
    src.stop(t + 1.2);
    tone(73.42, t, 1.0, 0.14, 'sine', 49);
  }

  function sfxBack() {
    if (!ready()) return;
    var t = now();
    tone(440, t, 0.28, 0.11, 'sine');
    tone(293.66, t + 0.1, 0.42, 0.11, 'sine');
  }

  function sfxTick() {
    if (!ready()) return;
    tone(1174.66, now(), 0.07, 0.05, 'sine');
  }

  function sfxChime() {
    if (!ready()) return;
    var t = now();
    tone(587.33, t, 0.9, 0.10, 'sine');
    tone(880, t + 0.12, 1.0, 0.08, 'sine');
    tone(1174.66, t + 0.24, 1.1, 0.05, 'sine');
  }

  /* ---------------- On / off ---------------- */
  function enable() {
    if (!supported) { updateUI(); return false; }
    if (!ensure()) return false;
    if (ctx.state === 'suspended' && ctx.resume) {
      try { ctx.resume(); } catch (err) { /* ignore */ }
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
    savePrefs();
    stopAll();
    applyLevels();
    updateUI();
  }

  function toggle() { return enabled ? (disable(), false) : enable(); }

  function setMood(name) {
    name = name || 'home';
    if (mood === name) return;
    mood = name;
    if (enabled) buildMood(mood);
  }

  function setDuck(on) {
    on = !!on;
    if (ducked === on) return;
    ducked = on;
    applyLevels();
  }

  /* ---------------- Interface ---------------- */
  function updateUI() {
    if (dom.dock) dom.dock.classList.toggle('is-on', enabled);
    if (dom.toggle) {
      dom.toggle.setAttribute('aria-pressed', enabled ? 'true' : 'false');
      dom.toggle.setAttribute('aria-label', enabled ? 'Turn sound off' : 'Turn sound on');
    }
    if (dom.label) dom.label.textContent = enabled ? 'Sound on' : (supported ? 'Sound off' : 'No audio');
    if (dom.mute) dom.mute.textContent = enabled ? 'Mute all sound' : 'Turn sound on';
    if (dom.music) dom.music.value = String(prefs.music);
    if (dom.musicOut) dom.musicOut.textContent = String(prefs.music);
    if (dom.sfx) dom.sfx.value = String(prefs.sfx);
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
      dom.mute.addEventListener('click', function () { if (enabled) disable(); else enable(); });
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

  /* Start saved "on" preference only after the visitor interacts with the page. */
  function bindFirstGesture() {
    if (gestureBound || !wantOn) return;
    gestureBound = true;
    var fire = function () {
      document.removeEventListener('pointerdown', fire, true);
      document.removeEventListener('keydown', fire, true);
      if (wantOn && !enabled) enable();
    };
    document.addEventListener('pointerdown', fire, true);
    document.addEventListener('keydown', fire, true);
  }

  function init() {
    loadPrefs();
    bindUI();
    updateUI();
    if (wantOn) bindFirstGesture();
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
    choice: sfxChoice,
    shift: sfxShift,
    back: sfxBack,
    tick: sfxTick,
    chime: sfxChime
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
