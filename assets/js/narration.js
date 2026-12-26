/* ==========================================================================
   WHAT IF? — narration engine
   Free, built-in speech (SpeechSynthesis API) with a clear swap point for
   recorded narration later.

   ▶ Replacing the voice with recorded audio
     Give a scene a `track.audio` object:
       audio: { src: "assets/audio/alexandria-48bc.mp3" }
     and, if the file holds several sentences, times per line (seconds):
       lines: [{ text: "...", start: 0, end: 3.2 }, ...]
     setTrack() then uses an <audio> element instead of the browser voice:
     the same line highlighting, play / pause / replay, speed control and
     ducking hooks keep working. Nothing else in the site needs to change.

   ▶ Browser speech is not a professional recording. The interface says so.
   ========================================================================== */
(function () {
  'use strict';

  var synth = window.speechSynthesis || null;
  var supported = !!(synth && typeof window.SpeechSynthesisUtterance === 'function');
  var STORE = 'whatif.narration.v1';

  /* Delivery styles per scene mood: rate and pitch offset, pause after a line. */
  var MOODS = {
    fire:    { rate: 1.05, pitch: 0.92, gap: 280 },
    crowd:   { rate: 0.92, pitch: 0.86, gap: 460 },
    treaty:  { rate: 0.88, pitch: 0.82, gap: 560 },
    press:   { rate: 1.00, pitch: 0.98, gap: 380 },
    ending:  { rate: 0.90, pitch: 0.90, gap: 620 },
    'default': { rate: 0.96, pitch: 0.90, gap: 420 }
  };

  /* Spoken-only respellings so names come out clearly. Captions keep the real spelling. */
  var LEXICON = [
    [/\bPtolemy\b/g, 'Tol-uh-mee'],
    [/\bPtolemies\b/g, 'Tol-uh-meez'],
    [/\bPtolemaic\b/g, 'Tol-uh-may-ik'],
    [/Hypatia(’s|'s)?/g, function (m, p) { return 'Hy-pay-shuh' + (p ? 'z' : ''); }],
    [/\bSerapeum\b/g, 'Ser-uh-pee-um'],
    [/\bPharos\b/g, 'Fair-oss'],
    [/\bAmr ibn al-As\b/g, 'Am-ruh ib-nul Aas'],
    [/\bFustat\b/g, 'Foos-tat'],
    [/\bQaitbay\b/g, 'Kite-bay'],
    [/\bErhard\b/g, 'Air-hart'],
    [/Ratdolt(’s|'s)?/g, function (m, p) { return 'Rat-dolt' + (p ? 's' : ''); }],
    [/\bOrestes\b/g, 'or-ess-teez'],
    [/\bTheophilus\b/g, 'thee-off-ih-luss'],
    [/\bTheodosius\b/g, 'thee-oh-doh-shuss'],
    [/\bMyos Hormos\b/g, 'My-oss Hor-moss'],
    [/\bPuteoli\b/g, 'poo-tay-oh-lee'],
    [/\bPneumatica\b/g, 'new-mat-ih-kuh'],
    [/\bEuclid\b/g, 'You-klid']
  ];

  var settings = { on: false, voice: '', rate: 1 };
  var status = 'idle';           /* idle | speaking | paused | ended | unsupported */
  var currentTrack = null;
  var mode = 'speech';
  var idx = -1;
  var playing = false;
  var paused = false;
  var pendingAdvance = false;
  var session = 0;
  var gapTimer = 0;
  var audio = null;              /* recorded provider */
  var preferLocal = false;       /* set after a network voice fails */
  var voices = [];
  var listeners = { state: [], line: [], voices: [] };

  function clamp(v, a, b) { return Math.max(a, Math.min(b, v)); }

  function loadSettings() {
    try {
      var d = JSON.parse(window.localStorage.getItem(STORE) || '{}');
      if (d && typeof d === 'object') {
        settings.on = !!d.on;
        settings.voice = typeof d.voice === 'string' ? d.voice : '';
        settings.rate = typeof d.rate === 'number' ? clamp(d.rate, 0.5, 2) : 1;
      }
    } catch (err) { /* storage can fail; defaults are fine */ }
  }

  function saveSettings() {
    try { window.localStorage.setItem(STORE, JSON.stringify(settings)); } catch (err) { /* ignore */ }
  }

  function emit(name, value) {
    (listeners[name] || []).forEach(function (fn) {
      try { fn(value); } catch (err) { /* listener errors must not stop speech */ }
    });
  }

  function setStatus(next) {
    if (status === next) return;
    status = next;
    emit('state', status);
  }

  /* ---------------- Voices ---------------- */
  function readVoices() {
    if (!supported) return [];
    try { return (synth.getVoices() || []).slice(); } catch (err) { return []; }
  }

  function isEnglish(v) { return /^en([-_]|$)/i.test(v.lang || ''); }

  function scoreVoice(v) {
    var n = (v.name || '') + ' ' + (v.lang || '');
    var s = 0;
    if (isEnglish(v)) s += 4;
    if (/en[-_]US/i.test(v.lang || '')) s += 1;
    if (/natural|neural|online|premium|enhanced|google|siri|wavenet/i.test(n)) s += 5;
    if (/samantha|serena|daniel|karen|moira|tessa|alex|ava|zoe|aria|guy|jenny|ryan|sonia|libby|allison|emily|kate|tom/i.test(n)) s += 2;
    if (v.localService === false) s += 1;
    if (v['default']) s += 1;
    return s;
  }

  function sortedVoices() {
    return voices.slice().sort(function (a, b) {
      var ea = isEnglish(a) ? 0 : 1;
      var eb = isEnglish(b) ? 0 : 1;
      if (ea !== eb) return ea - eb;
      return scoreVoice(b) - scoreVoice(a) || (a.name || '').localeCompare(b.name || '');
    });
  }

  function voiceKey(v) { return (v.name || '') + '|' + (v.lang || ''); }

  function bestVoice() {
    var list = sortedVoices();
    if (!list.length) return null;
    if (settings.voice) {
      for (var i = 0; i < list.length; i++) {
        if (voiceKey(list[i]) === settings.voice) return list[i];
      }
    }
    return list[0];
  }

  /* A voice stored on this device — used when a network voice cannot speak. */
  function bestLocalVoice() {
    var list = sortedVoices().filter(function (v) { return isEnglish(v) && v.localService === true; });
    return list.length ? list[0] : null;
  }

  function refreshVoices() {
    voices = readVoices();
    emit('voices', sortedVoices());
  }

  function pronounce(text) {
    var out = String(text || '');
    for (var i = 0; i < LEXICON.length; i++) {
      out = out.replace(LEXICON[i][0], LEXICON[i][1]);
    }
    return out;
  }

  /* ---------------- Speech provider ---------------- */
  function clearGap() {
    if (gapTimer) { window.clearTimeout(gapTimer); gapTimer = 0; }
  }

  function moodOf(track) {
    return MOODS[(track && track.mood) || 'default'] || MOODS['default'];
  }

  function gapFor(mood, text) {
    var extra = 0;
    var tail = String(text || '').trim().slice(-1);
    if (tail === '?' || tail === '!') extra = 180;
    else if (tail === '.' || tail === '…') extra = 80;
    if (String(text || '').length > 110) extra += 70;
    return mood.gap + extra;
  }

  function finish() {
    playing = false;
    paused = false;
    pendingAdvance = false;
    idx = -1;
    mode = mode === 'recorded' ? mode : mode;
    emit('line', -1);
    setStatus('ended');
  }

  function speakLine(i) {
    var track = currentTrack;
    if (!track || !track.lines[i]) { finish(); return; }
    if (!supported) { setStatus('unsupported'); return; }
    idx = i;
    emit('line', i);

    var line = track.lines[i];
    var text = pronounce(line.say || line.text || '').trim();
    if (!text) { advanceSoon(60); return; }

    var mood = moodOf(track);
    var u = new window.SpeechSynthesisUtterance(text);
    u.rate = clamp(settings.rate * mood.rate, 0.5, 2);
    u.pitch = clamp(mood.pitch, 0, 2);
    u.volume = 1;
    var v = preferLocal ? (bestLocalVoice() || bestVoice()) : bestVoice();
    if (v) { u.voice = v; u.lang = v.lang; } else { u.lang = 'en-US'; }

    var my = ++session;
    var ended = false;

    u.onstart = function () { if (my === session) setStatus('speaking'); };
    u.onend = function () {
      if (my !== session || ended) return;
      ended = true;
      clearGap();
      gapTimer = window.setTimeout(function () {
        if (my !== session) return;
        if (!playing) return;
        if (paused) { pendingAdvance = true; return; }
        advance();
      }, gapFor(mood, line.text));
    };
    u.onerror = function (e) {
      if (my !== session || ended) return;
      ended = true;
      var name = e && e.error;
      if (name === 'interrupted' || name === 'canceled') return;
      /* A network voice can fail (offline, blocked). Retry this line once with a
         voice stored on the device. If that also fails, skip to the next line. */
      if (!preferLocal && bestLocalVoice() && v && v.localService !== true) {
        preferLocal = true;
        var at = idx;
        var retrySession = ++session;
        clearGap();
        gapTimer = window.setTimeout(function () {
          if (retrySession !== session || !playing) return;
          if (paused) { pendingAdvance = true; return; }
          speakLine(at);
        }, 80);
        return;
      }
      advanceSoon(140, my);
    };

    try {
      synth.cancel();
      synth.speak(u);
    } catch (err) {
      advanceSoon(140, my);
    }
  }

  function advanceSoon(ms, my) {
    var token = my || session;
    clearGap();
    gapTimer = window.setTimeout(function () {
      if (token !== session || !playing) return;
      if (paused) { pendingAdvance = true; return; }
      advance();
    }, ms);
  }

  function advance() {
    var track = currentTrack;
    if (!track) return;
    if (idx + 1 < track.lines.length) speakLine(idx + 1);
    else finish();
  }

  /* ---------------- Recorded provider (future human narration) ---------------- */
  function buildAudio(src) {
    var a = new window.Audio();
    a.preload = 'auto';
    a.src = src;
    a.addEventListener('timeupdate', function () {
      var track = currentTrack;
      if (!track || !track.lines) return;
      var t = a.currentTime;
      var active = -1;
      for (var i = 0; i < track.lines.length; i++) {
        var ln = track.lines[i];
        if (typeof ln.start !== 'number') { active = i; break; }
        if (t >= ln.start && (typeof ln.end !== 'number' || t < ln.end)) { active = i; break; }
      }
      if (active !== idx) { idx = active; emit('line', idx); }
    });
    a.addEventListener('ended', finish);
    a.addEventListener('error', function () { setStatus('ended'); });
    return a;
  }

  /* ---------------- Public controls ---------------- */
  function stop() {
    session++;
    clearGap();
    playing = false;
    paused = false;
    pendingAdvance = false;
    idx = -1;
    if (audio) { try { audio.pause(); audio.currentTime = 0; } catch (err) { /* ignore */ } }
    if (supported) { try { synth.cancel(); } catch (err) { /* ignore */ } }
    emit('line', -1);
    setStatus('idle');
  }

  function play() {
    if (!currentTrack || !currentTrack.lines || !currentTrack.lines.length) return;
    if (mode === 'recorded' && audio) {
      try { audio.play(); } catch (err) { /* ignore */ }
      playing = true;
      paused = false;
      setStatus('speaking');
      return;
    }
    if (!supported) { setStatus('unsupported'); return; }
    if (paused) { resume(); return; }
    if (playing) return;
    session++;
    clearGap();
    playing = true;
    paused = false;
    pendingAdvance = false;
    setStatus('speaking');
    if (idx < 0 || idx >= currentTrack.lines.length) idx = 0;
    speakLine(idx);
  }

  function pause() {
    if (!playing || paused) return;
    if (mode === 'recorded' && audio) { try { audio.pause(); } catch (err) { /* ignore */ } }
    else if (supported) { try { synth.pause(); } catch (err) { /* ignore */ } }
    paused = true;
    clearGap();
    setStatus('paused');
  }

  function resume() {
    if (!paused) return;
    paused = false;
    if (mode === 'recorded' && audio) {
      try { audio.play(); } catch (err) { /* ignore */ }
      setStatus('speaking');
      return;
    }
    if (supported) { try { synth.resume(); } catch (err) { /* ignore */ } }
    setStatus('speaking');
    if (pendingAdvance) { pendingAdvance = false; advance(); }
  }

  function replay() {
    if (!currentTrack) return;
    stop();
    play();
  }

  function setTrack(track, autostart) {
    stop();
    preferLocal = false;
    currentTrack = track || null;
    if (currentTrack && currentTrack.audio && currentTrack.audio.src && window.Audio) {
      mode = 'recorded';
      if (audio) { try { audio.pause(); audio.src = ''; } catch (err) { /* ignore */ } }
      try { audio = buildAudio(currentTrack.audio.src); } catch (err) { audio = null; mode = 'speech'; }
    } else {
      mode = 'speech';
      if (audio) { try { audio.pause(); audio.src = ''; } catch (err) { /* ignore */ } audio = null; }
    }
    if (autostart && settings.on) play();
  }

  function setEnabled(on) {
    settings.on = !!on;
    saveSettings();
    if (!settings.on) stop();
  }

  function setRate(rate) {
    settings.rate = clamp(Number(rate) || 1, 0.5, 2);
    saveSettings();
    if (mode === 'recorded' && audio) audio.playbackRate = settings.rate;
    /* Apply the new speed at the next line: restart the current one if speaking. */
    if (playing && !paused && mode === 'speech' && idx >= 0) {
      var at = idx;
      session++;
      clearGap();
      speakLine(at);
    }
  }

  function setVoice(key) {
    settings.voice = key || '';
    preferLocal = false;
    saveSettings();
    if (playing && !paused && mode === 'speech' && idx >= 0) {
      var at = idx;
      session++;
      clearGap();
      speakLine(at);
    }
  }

  function init() {
    loadSettings();
    if (!supported) {
      status = 'unsupported';
      return;
    }
    refreshVoices();
    if (synth.addEventListener) synth.addEventListener('voiceschanged', refreshVoices);
    else synth.onvoiceschanged = refreshVoices;
    /* Some browsers fill the list a moment after load. */
    window.setTimeout(refreshVoices, 350);
    window.setTimeout(refreshVoices, 1400);
    document.addEventListener('visibilitychange', function () {
      if (!document.hidden && supported && playing && paused) {
        /* Keep paused state; browsers sometimes drop it. */
        try { synth.pause(); } catch (err) { /* ignore */ }
      }
    });
  }

  window.WhatifNarrator = {
    init: init,
    supported: supported,
    on: function (name, fn) { if (listeners[name]) listeners[name].push(fn); return this; },
    voices: sortedVoices,
    voiceKey: voiceKey,
    currentVoice: bestVoice,
    setTrack: setTrack,
    play: play,
    pause: pause,
    resume: resume,
    replay: replay,
    stop: stop,
    setEnabled: setEnabled,
    enabled: function () { return settings.on; },
    setRate: setRate,
    rate: function () { return settings.rate; },
    setVoice: setVoice,
    status: function () { return status; },
    moodFor: function (name) { return MOODS[name] || MOODS['default']; }
  };
})();
