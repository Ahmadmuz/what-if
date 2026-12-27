/* ==========================================================================
   WHAT IF? — cinematic sound engine (no audio files, no libraries)
   Everything is synthesised live with the Web Audio API: layered sea wash,
   wind, fire crackle, a soft crowd murmur, warm string-like pads, and short
   acoustic-inspired effects for choices and cuts. A generated room impulse
   gives the sound a shared stone-room ambience, and a gentle compressor keeps
   layered scenes soft instead of harsh.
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
  var reverb = null;
  var reverbGain = null;
  var musicWet = null;
  var sfxWet = null;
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

  /* A short stereo room impulse built from decaying noise. It is generated
     once when sound starts and gives every synthesised layer a shared space. */
  function makeImpulse(seconds, decay) {
    var rate = ctx.sampleRate;
    var len = Math.max(1, Math.floor(rate * seconds));
    var buf = ctx.createBuffer(2, len, rate);
    var preDelay = Math.floor(rate * 0.012);
    for (var ch = 0; ch < 2; ch++) {
      var data = buf.getChannelData(ch);
      var lp = 0;
      for (var i = 0; i < len; i++) {
        if (i < preDelay) { data[i] = 0; continue; }
        var t = (i - preDelay) / (len - preDelay);
        var white = Math.random() * 2 - 1;
        /* One-pole low-pass darkens the tail, like plaster walls. */
        lp = lp * 0.62 + white * 0.38;
        data[i] = lp * Math.pow(1 - t, decay);
      }
    }
    return buf;
  }

  function makePan(value) {
    if (!ctx.createStereoPanner) return null;
    var p = ctx.createStereoPanner();
    p.pan.value = value || 0;
    return p;
  }

  function ensure() {
    if (ctx || !supported) return !!ctx;
    try {
      ctx = new AC();
      master = ctx.createGain();
      master.gain.value = 0;

      /* Gentle bus compressor: keeps the layered scene warm and even. */
      if (ctx.createDynamicsCompressor) {
        var comp = ctx.createDynamicsCompressor();
        comp.threshold.value = -18;
        comp.knee.value = 20;
        comp.ratio.value = 2.4;
        comp.attack.value = 0.012;
        comp.release.value = 0.28;
        master.connect(comp);
        comp.connect(ctx.destination);
      } else {
        master.connect(ctx.destination);
      }

      musicBus = ctx.createGain();
      musicBus.gain.value = musicLevel();
      musicBus.connect(master);
      sfxBus = ctx.createGain();
      sfxBus.gain.value = sfxLevel();
      sfxBus.connect(master);

      /* Shared room reverb, with separate sends from music and effects. */
      if (ctx.createConvolver && ctx.createBuffer) {
        reverb = ctx.createConvolver();
        reverb.buffer = makeImpulse(SMALL ? 1.5 : 2.6, SMALL ? 2.3 : 2.9);
        var roomTone = ctx.createBiquadFilter();
        roomTone.type = 'lowpass';
        roomTone.frequency.value = SMALL ? 2600 : 3400;
        roomTone.Q.value = 0.3;
        reverbGain = ctx.createGain();
        reverbGain.gain.value = 0.42;
        reverb.connect(roomTone);
        roomTone.connect(reverbGain);
        reverbGain.connect(master);
        musicWet = ctx.createGain();
        musicWet.gain.value = 0.55;
        musicBus.connect(musicWet);
        musicWet.connect(reverb);
        sfxWet = ctx.createGain();
        sfxWet.gain.value = 0.42;
        sfxBus.connect(sfxWet);
        sfxWet.connect(reverb);
      }

      var seconds = SMALL ? 2.0 : 3.1;
      var len = Math.floor(ctx.sampleRate * seconds);
      noiseBuf = ctx.createBuffer(2, len, ctx.sampleRate);
      for (var ch = 0; ch < 2; ch++) {
        var data = noiseBuf.getChannelData(ch);
        for (var i = 0; i < len; i++) data[i] = Math.random() * 2 - 1;
      }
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
  function noiseLoop(rate) {
    var src = ctx.createBufferSource();
    src.buffer = noiseBuf;
    src.loop = true;
    try { src.playbackRate.value = rate || 1; } catch (err) { /* ignore */ }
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

  /* Sea wash: two filtered noise layers (low swell + high hiss) breathing on
     separate slow cycles, with a slow left-right drift. */
  function sea(dest, level, freq) {
    var base = level * 0.4;
    var stops = [];

    var src = noiseLoop(0.92 + Math.random() * 0.14);
    var lp = ctx.createBiquadFilter();
    lp.type = 'lowpass';
    lp.frequency.value = Math.max(700, freq * 2.4);
    lp.Q.value = 0.35;
    var bp = ctx.createBiquadFilter();
    bp.type = 'bandpass';
    bp.frequency.value = freq;
    bp.Q.value = 0.5;
    var g = ctx.createGain();
    g.gain.value = base;
    src.connect(lp);
    lp.connect(bp);
    bp.connect(g);

    var out = makePan(0);
    if (out) {
      g.connect(out);
      out.connect(dest);
    } else {
      g.connect(dest);
    }
    src.start();
    stops.push(src);
    stops.push(addLfo(g.gain, 0.065 + Math.random() * 0.025, base * 0.52, base));
    stops.push(addLfo(g.gain, 0.21, base * 0.14, base));
    if (out) stops.push(addLfo(out.pan, 0.05, 0.3, 0));

    /* Airy hiss layer: small breakers and foam. */
    var hiss = noiseLoop(1.06 + Math.random() * 0.1);
    var hp = ctx.createBiquadFilter();
    hp.type = 'highpass';
    hp.frequency.value = freq * 1.9;
    hp.Q.value = 0.4;
    var bp2 = ctx.createBiquadFilter();
    bp2.type = 'bandpass';
    bp2.frequency.value = Math.min(5200, freq * 4.1);
    bp2.Q.value = 0.55;
    var hg = ctx.createGain();
    hg.gain.value = base * 0.2;
    hiss.connect(hp);
    hp.connect(bp2);
    bp2.connect(hg);
    if (out) hg.connect(out); else hg.connect(dest);
    hiss.start();
    stops.push(hiss);
    stops.push(addLfo(hg.gain, 0.12, base * 0.1, base * 0.2));
    return stopNode(stops);
  }

  /* Wind: two moving band-passed noise streams with slow filter drift. */
  function wind(dest, level, freq) {
    var base = level * 0.44;
    var stops = [];
    var src = noiseLoop(0.86 + Math.random() * 0.12);
    var out = makePan(0);
    var main = ctx.createGain();
    main.gain.value = base;

    var bp = ctx.createBiquadFilter();
    bp.type = 'bandpass';
    bp.frequency.value = freq;
    bp.Q.value = 0.42;
    src.connect(bp);
    bp.connect(main);

    /* A lower, wider layer keeps the wind from sounding like a hiss. */
    if (!SMALL) {
      var lp = ctx.createBiquadFilter();
      lp.type = 'lowpass';
      lp.frequency.value = freq * 0.85;
      lp.Q.value = 0.3;
      var lg = ctx.createGain();
      lg.gain.value = 0.55;
      src.connect(lp);
      lp.connect(lg);
      lg.connect(main);
    }

    if (out) {
      main.connect(out);
      out.connect(dest);
      stops.push(addLfo(out.pan, 0.047, 0.26, 0));
    } else {
      main.connect(dest);
    }
    src.start();
    stops.push(src);
    stops.push(addLfo(main.gain, 0.055 + Math.random() * 0.02, base * 0.58, base));
    stops.push(addLfo(bp.frequency, 0.043, freq * 0.28, freq));
    return stopNode(stops);
  }

  /* Warm string-like pad: triangle fundamental, quiet octave and a filtered
     saw for body, with gentle filter and loudness drift. */
  function pad(freqs, level, cutoff) {
    var notes = SMALL ? freqs.slice(0, 3) : freqs;
    var filter = ctx.createBiquadFilter();
    filter.type = 'lowpass';
    filter.frequency.value = cutoff || 600;
    filter.Q.value = 0.35;
    var g = ctx.createGain();
    g.gain.value = level;
    filter.connect(g);
    g.connect(musicBus);
    var oscs = [];
    notes.forEach(function (f, i) {
      var weight = 0.5 * (i === 0 ? 1 : 0.64);
      var osc = ctx.createOscillator();
      osc.type = 'triangle';
      osc.frequency.value = f;
      osc.detune.value = -4 + i * 1.6;
      var og = ctx.createGain();
      og.gain.value = weight;
      osc.connect(og); og.connect(filter); osc.start();
      oscs.push(osc);

      var oct = ctx.createOscillator();
      oct.type = 'sine';
      oct.frequency.value = f * 2;
      oct.detune.value = 4;
      var og2 = ctx.createGain();
      og2.gain.value = weight * 0.16;
      oct.connect(og2); og2.connect(filter); oct.start();
      oscs.push(oct);

      if (!SMALL) {
        var saw = ctx.createOscillator();
        saw.type = 'sawtooth';
        saw.frequency.value = f;
        saw.detune.value = 6;
        var og3 = ctx.createGain();
        og3.gain.value = weight * 0.13;
        saw.connect(og3); og3.connect(filter); saw.start();
        oscs.push(saw);
      }
    });
    oscs.push(addLfo(filter.frequency, 0.031, (cutoff || 600) * 0.2, cutoff || 600));
    oscs.push(addLfo(g.gain, 0.047, level * 0.26, level));
    if (!SMALL) oscs.push(addLfo(g.gain, 0.127, level * 0.08, level));
    return stopNode(oscs);
  }

  /* A soft distant crowd murmur: overlapping formant-like noise bands that
     swell at different rates instead of one flat wind sound. */
  function murmur(level) {
    var stops = [];
    var src = noiseLoop(0.95 + Math.random() * 0.1);
    var out = ctx.createGain();
    out.gain.value = level * 0.42;
    var pan = makePan(-0.08);
    if (pan) { out.connect(pan); pan.connect(sfxBus); stops.push(addLfo(pan.pan, 0.037, 0.3, -0.08)); }
    else out.connect(sfxBus);

    var bands = [
      { f: 330, q: 1.15, g: 0.5, rate: 0.11 },
      { f: 560, q: 1.3, g: 0.4, rate: 0.17 },
      { f: 860, q: 1.5, g: 0.24, rate: 0.23 },
      { f: 1250, q: 1.4, g: 0.12, rate: 0.29 }
    ];
    if (SMALL) bands = bands.slice(0, 2);
    bands.forEach(function (b) {
      var bp = ctx.createBiquadFilter();
      bp.type = 'bandpass';
      bp.frequency.value = b.f;
      bp.Q.value = b.q;
      var bg = ctx.createGain();
      bg.gain.value = b.g;
      src.connect(bp);
      bp.connect(bg);
      bg.connect(out);
      stops.push(addLfo(bg.gain, b.rate, b.g * 0.62, b.g));
      stops.push(addLfo(bp.frequency, b.rate * 0.6, b.f * 0.13, b.f));
    });
    src.start();
    stops.push(src);
    return stopNode(stops);
  }

  /* Fire: irregular crackle and pops with occasional deeper thumps. */
  function crackle(level) {
    var my = gen;
    var id = window.setInterval(function () {
      if (my !== gen || !ctx || !enabled || hiddenStop) return;
      if (Math.random() > (SMALL ? 0.46 : 0.58)) return;
      var t = now();
      var pops = Math.random() < 0.16 ? 2 : 1;
      for (var k = 0; k < pops; k++) {
        var at = t + k * (0.018 + Math.random() * 0.04);
        var dur = 0.014 + Math.random() * 0.06;
        var src = ctx.createBufferSource();
        src.buffer = noiseBuf;
        var bp = ctx.createBiquadFilter();
        bp.type = 'bandpass';
        bp.frequency.value = 750 + Math.random() * 2600;
        bp.Q.value = 0.8 + Math.random() * 1.3;
        var g = ctx.createGain();
        g.gain.setValueAtTime(0.0001, at);
        g.gain.exponentialRampToValueAtTime(level * (0.22 + Math.random() * 0.5), at + 0.006);
        g.gain.exponentialRampToValueAtTime(0.0001, at + dur);
        src.connect(bp); bp.connect(g); g.connect(sfxBus);
        src.start(at, Math.random() * 1.8, dur + 0.03);
      }
      if (!SMALL && Math.random() < 0.14) {
        /* A short low thump as sap or a log settles. */
        var osc = ctx.createOscillator();
        var og = ctx.createGain();
        osc.type = 'sine';
        osc.frequency.setValueAtTime(78 + Math.random() * 34, t);
        osc.frequency.exponentialRampToValueAtTime(48, t + 0.12);
        og.gain.setValueAtTime(0.0001, t);
        og.gain.exponentialRampToValueAtTime(level * 0.34, t + 0.01);
        og.gain.exponentialRampToValueAtTime(0.0001, t + 0.16);
        osc.connect(og); og.connect(sfxBus);
        osc.start(t); osc.stop(t + 0.2);
      }
    }, SMALL ? 190 : 105);
    timers.push(id);
  }

  /* Print-shop press: a wooden thunk with a soft press hiss and high knock. */
  function pressBeat(level, period) {
    var my = gen;
    var id = window.setInterval(function () {
      if (my !== gen || !ctx || !enabled || hiddenStop) return;
      var t = now();
      var src = ctx.createBufferSource();
      src.buffer = noiseBuf;
      var lp = ctx.createBiquadFilter();
      lp.type = 'lowpass';
      lp.frequency.value = 170;
      lp.Q.value = 0.6;
      var g = ctx.createGain();
      g.gain.setValueAtTime(0.0001, t);
      g.gain.exponentialRampToValueAtTime(level, t + 0.022);
      g.gain.exponentialRampToValueAtTime(0.0001, t + 0.3);
      src.connect(lp); lp.connect(g); g.connect(sfxBus);
      src.start(t, Math.random() * 1.6, 0.34);

      var thump = ctx.createOscillator();
      var tg = ctx.createGain();
      thump.type = 'sine';
      thump.frequency.setValueAtTime(82, t);
      thump.frequency.exponentialRampToValueAtTime(50, t + 0.16);
      tg.gain.setValueAtTime(0.0001, t);
      tg.gain.exponentialRampToValueAtTime(level * 0.75, t + 0.018);
      tg.gain.exponentialRampToValueAtTime(0.0001, t + 0.24);
      thump.connect(tg); tg.connect(sfxBus);
      thump.start(t); thump.stop(t + 0.28);

      /* Small metal/wood knock just after the press lands. */
      var click = ctx.createBufferSource();
      click.buffer = noiseBuf;
      var bp = ctx.createBiquadFilter();
      bp.type = 'bandpass';
      bp.frequency.value = 1450;
      bp.Q.value = 2.2;
      var cg = ctx.createGain();
      cg.gain.setValueAtTime(0.0001, t + 0.03);
      cg.gain.exponentialRampToValueAtTime(level * 0.22, t + 0.038);
      cg.gain.exponentialRampToValueAtTime(0.0001, t + 0.09);
      click.connect(bp); bp.connect(cg); cg.connect(sfxBus);
      click.start(t + 0.03, Math.random() * 1.5, 0.08);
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
        nodes.push(sea(sfxBus, 0.2, 360));
        if (!SMALL) {
          nodes.push(sea(sfxBus, 0.1, 165));
          nodes.push(wind(sfxBus, 0.07, 500));
        }
        nodes.push(pad([73.42, 110, 146.83, 174.61], 0.075, 560));
        crackle(0.16);
        break;
      case 'crowd':
        nodes.push(wind(sfxBus, 0.1, 400));
        nodes.push(murmur(0.16));
        if (!SMALL) nodes.push(sea(sfxBus, 0.055, 280));
        nodes.push(pad([98, 146.83, 196, 233.08], 0.072, 540));
        break;
      case 'treaty':
        nodes.push(wind(sfxBus, 0.14, 500));
        if (!SMALL) nodes.push(sea(sfxBus, 0.065, 270));
        nodes.push(pad([73.42, 110, 146.83, 220], 0.08, 500));
        break;
      case 'press':
        if (!SMALL) nodes.push(wind(sfxBus, 0.05, 580));
        nodes.push(sea(sfxBus, 0.05, 330));
        nodes.push(pad([130.81, 196, 261.63, 329.63, 392], 0.065, 760));
        pressBeat(0.085);
        break;
      case 'ending':
        nodes.push(sea(sfxBus, 0.16, 380));
        if (!SMALL) nodes.push(wind(sfxBus, 0.045, 470));
        nodes.push(pad([146.83, 220, 293.66, 369.99, 440], 0.075, 720));
        break;
      default: /* home */
        nodes.push(sea(sfxBus, 0.19, 390));
        if (!SMALL) nodes.push(wind(sfxBus, 0.055, 490));
        nodes.push(pad([73.42, 110, 146.83, 174.61, 220], 0.07, 560));
        break;
    }
  }

  /* ---------------- One-shot effects: acoustic-inspired, short and soft ---------------- */
  function ready() { return ctx && enabled && !hiddenStop; }

  /* A struck bell-like tone built from a few inharmonic partials. */
  function struck(freq, t, dur, level, partials) {
    var ratios = partials || [[1, 1], [2.01, 0.34], [2.98, 0.2], [4.15, 0.1], [5.43, 0.055]];
    ratios.forEach(function (p, i) {
      var osc = ctx.createOscillator();
      var g = ctx.createGain();
      osc.type = i === 0 ? 'triangle' : 'sine';
      osc.frequency.setValueAtTime(freq * p[0], t);
      g.gain.setValueAtTime(0.0001, t);
      g.gain.exponentialRampToValueAtTime(Math.max(0.0002, level * p[1]), t + 0.014 + i * 0.004);
      g.gain.exponentialRampToValueAtTime(0.0001, t + dur * (1 - i * 0.11));
      osc.connect(g);
      g.connect(sfxBus);
      osc.start(t);
      osc.stop(t + dur + 0.08);
    });
  }

  /* A filtered-noise sweep: paper, cloth, wind or a nib across a page. */
  function swish(t, dur, f1, f2, level, q) {
    var src = ctx.createBufferSource();
    src.buffer = noiseBuf;
    src.loop = true;
    var bp = ctx.createBiquadFilter();
    bp.type = 'bandpass';
    bp.Q.value = q || 0.9;
    bp.frequency.setValueAtTime(Math.max(40, f1), t);
    bp.frequency.exponentialRampToValueAtTime(Math.max(40, f2), t + dur);
    var g = ctx.createGain();
    g.gain.setValueAtTime(0.0001, t);
    g.gain.exponentialRampToValueAtTime(level, t + dur * 0.28);
    g.gain.exponentialRampToValueAtTime(0.0001, t + dur);
    src.connect(bp);
    bp.connect(g);
    g.connect(sfxBus);
    src.start(t, Math.random() * 1.8);
    src.stop(t + dur + 0.04);
  }

  /* A short woody tap: low body plus a fixed band of filtered noise. */
  function tap(t, freq, dur, level) {
    var osc = ctx.createOscillator();
    var g = ctx.createGain();
    osc.type = 'triangle';
    osc.frequency.setValueAtTime(freq, t);
    osc.frequency.exponentialRampToValueAtTime(freq * 0.72, t + dur);
    g.gain.setValueAtTime(0.0001, t);
    g.gain.exponentialRampToValueAtTime(level, t + 0.006);
    g.gain.exponentialRampToValueAtTime(0.0001, t + dur);
    osc.connect(g);
    g.connect(sfxBus);
    osc.start(t);
    osc.stop(t + dur + 0.04);

    var src = ctx.createBufferSource();
    src.buffer = noiseBuf;
    var bp = ctx.createBiquadFilter();
    bp.type = 'bandpass';
    bp.frequency.value = freq * 4.6;
    bp.Q.value = 2.4;
    var ng = ctx.createGain();
    ng.gain.setValueAtTime(0.0001, t);
    ng.gain.exponentialRampToValueAtTime(level * 0.5, t + 0.004);
    ng.gain.exponentialRampToValueAtTime(0.0001, t + dur * 0.7);
    src.connect(bp); bp.connect(ng); ng.connect(sfxBus);
    src.start(t, Math.random() * 1.6, dur);
  }

  function stringSwell(freq, t, dur, level) {
    [1, 2, 3, 4].forEach(function (h) {
      var osc = ctx.createOscillator();
      osc.type = h === 1 ? 'triangle' : 'sine';
      osc.frequency.value = freq * h * (1 + (h - 1) * 0.0015);
      var g = ctx.createGain();
      g.gain.setValueAtTime(0.0001, t);
      g.gain.exponentialRampToValueAtTime(level / Math.pow(h, 1.7), t + dur * 0.3);
      g.gain.exponentialRampToValueAtTime(0.0001, t + dur);
      osc.connect(g);
      g.connect(sfxBus);
      osc.start(t);
      osc.stop(t + dur + 0.06);
    });
  }

  function sfxChoice() {
    if (!ready()) return;
    var t = now();
    swish(t, 0.18, 900, 2500, 0.085, 0.8);        /* paper turn */
    struck(587.33, t + 0.015, 0.62, 0.08);         /* warm D5 */
    struck(880, t + 0.07, 0.72, 0.04);             /* faint A5 on top */
  }

  function sfxShift() {
    if (!ready()) return;
    var t = now();
    swish(t, 0.95, 170, 1500, 0.13, 0.65);
    swish(t + 0.12, 0.7, 2100, 650, 0.055, 1.2);
    stringSwell(73.42, t, 1.05, 0.085);
    struck(146.83, t + 0.08, 0.9, 0.035);
  }

  function sfxBack() {
    if (!ready()) return;
    var t = now();
    swish(t, 0.19, 2400, 800, 0.075, 0.9);
    tap(t + 0.02, 170, 0.11, 0.075);
    struck(392, t + 0.09, 0.36, 0.055);
  }

  function sfxTick() {
    if (!ready()) return;
    var t = now();
    tap(t, 310, 0.055, 0.045);
    swish(t, 0.055, 2200, 1400, 0.035, 1.8);
  }

  function sfxChime() {
    if (!ready()) return;
    var t = now();
    struck(587.33, t, 1.35, 0.055);
    struck(880, t + 0.11, 1.45, 0.042);
    struck(1174.66, t + 0.22, 1.55, 0.028);
    swish(t + 0.05, 0.7, 2400, 4200, 0.025, 1.6);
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
