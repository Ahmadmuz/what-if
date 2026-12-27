/* ==========================================================================
   WHAT IF? — narration engine
   Free, built-in speech (SpeechSynthesis API) with a clear swap point for
   recorded narration later. The interface always says the device voice is
   not a professional human recording.

   ▶ Replacing the voice with recorded audio
     Give a scene a `track.audio` object:
       audio: { src: "assets/audio/alexandria-48bc.mp3" }
     and, if the file holds several sentences, times per line (seconds):
       lines: [{ text: "...", start: 0, end: 3.2 }, ...]
     setTrack() then uses an <audio> element instead of the browser voice:
     the same line highlighting, play / pause / replay, speed control and
     ducking hooks keep working. Nothing else in the site needs to change.

   ▶ Reliability notes (device speech is uneven across browsers)
     - Voices load asynchronously; we listen for `voiceschanged` and poll a
       few times, then rank voices (Natural / Neural / Online / Google /
       Siri / Premium / Enhanced first, page language first).
     - Chrome sometimes drops an utterance queued right after cancel(), so
       we cancel, wait a tick, then speak. A reference to the utterance is
       kept so it is not garbage-collected mid-sentence.
     - A light watchdog resumes speech the browser silently paused, and
       restarts the current line if speech dies between lines.
     - Some mobile browsers cannot pause the synthesiser. When pause() is
       not honoured we cancel and remember the line, then speak it again on
       resume().
     - If a network voice fails (offline, blocked), the line is retried once
       with a voice stored on the device.
     - When the tab is hidden, speech pauses; it continues when the tab is
       visible again (unless the visitor paused it).

   Public API: window.WhatifNarrator (see docs/standards.md §4).
   ========================================================================== */
(function () {
  'use strict';

  var synth = window.speechSynthesis || null;
  var supported = !!(synth && typeof window.SpeechSynthesisUtterance === 'function');
  var STORE = 'whatif.narration.v1';

  /* Delivery styles per scene mood: rate and pitch offset, pause after a line. */
  var MOODS = {
    fire:    { rate: 1.04, pitch: 0.92, gap: 260 },
    crowd:   { rate: 0.92, pitch: 0.86, gap: 440 },
    treaty:  { rate: 0.89, pitch: 0.82, gap: 520 },
    press:   { rate: 1.00, pitch: 0.96, gap: 360 },
    ending:  { rate: 0.90, pitch: 0.90, gap: 580 },
    'default': { rate: 0.96, pitch: 0.90, gap: 400 }
  };

  /* Spoken-only respellings so names come out clearly. Captions keep the real
     spelling; a line may also give its own `say` text. Longer phrases first. */
  var LEXICON = [
    [/\bMyos Hormos\b/g, 'My-oss Hor-moss'],
    [/\bAmr ibn al-As\b/g, 'Am-ruh ib-nul Aas'],
    [/\bAmr\b/g, 'Am-ruh'],
    [/\bCaesar(’s|'s)?/g, function (m, p) { return 'See-zer' + (p ? 'z' : ''); }],
    [/\bCleopatra\b/g, 'Klee-oh-pat-rah'],
    [/\bOctavian\b/g, 'Ok-tay-vee-un'],
    [/\bUmar\b/g, 'Oo-mar'],
    [/\bRashidun\b/g, 'Rah-shee-doon'],
    [/\bMamluks\b/g, 'Mam-looks'],
    [/\bMamluk\b/g, 'Mam-look'],
    [/\bSassanid\b/g, 'Sass-uh-nid'],
    [/\bErhard\b/g, 'Air-hart'],
    [/Ratdolt(’s|'s)?/g, function (m, p) { return 'Rat-dolt' + (p ? 's' : ''); }],
    [/\bPtolemy\b/g, 'Tol-uh-mee'],
    [/\bPtolemies\b/g, 'Tol-uh-meez'],
    [/\bPtolemaic\b/g, 'Tol-uh-may-ik'],
    [/Hypatia(’s|'s)?/g, function (m, p) { return 'Hy-pay-shuh' + (p ? 'z' : ''); }],
    [/\bSerapeum\b/g, 'Ser-uh-pee-um'],
    [/\bPharos\b/g, 'Fair-oss'],
    [/\bBrucheion\b/g, 'Broo-kay-on'],
    [/\bRhakotis\b/g, 'Rak-oh-tiss'],
    [/\bEunostos\b/g, 'Yoo-noss-toss'],
    [/\bHeptastadion\b/g, 'Hep-tah-stay-dee-on'],
    [/\bEratosthenes\b/g, 'Air-uh-toss-thuh-neez'],
    [/\bCallimachus\b/g, 'Kuh-lim-uh-kuss'],
    [/\bMuseion\b/g, 'Moo-say-on'],
    [/\bMouseion\b/g, 'Moo-say-on'],
    [/\bOxyrhynchus\b/g, 'Ox-ee-rin-kuss'],
    [/\bTheon\b/g, 'Thay-on'],
    [/\bCyril(’s|'s)?/g, function (m, p) { return 'Sih-rill' + (p ? 'z' : ''); }],
    [/\bOrestes\b/g, 'or-ess-teez'],
    [/\bTheophilus\b/g, 'thee-off-ih-luss'],
    [/\bTheodosius\b/g, 'thee-oh-doh-shuss'],
    [/\bFustat\b/g, 'Foos-tat'],
    [/\bQaitbay\b/g, 'Kite-bay'],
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
  var paused = false;            /* paused by the visitor */
  var hiddenPaused = false;      /* paused because the tab is hidden */
  var restartLine = false;       /* browser cannot pause; restart this line on resume */
  var pendingAdvance = false;
  var session = 0;
  var gapTimer = 0;
  var speakTimer = 0;
  var pauseProbe = 0;
  var lineStart = 0;
  var stallTicks = 0;
  var ticker = 0;
  var activeUtterance = null;    /* keep alive: Chrome GC bug on long speech */
  var audio = null;              /* recorded provider */
  var preferLocal = false;       /* set after a network voice fails */
  var voices = [];
  var lastVoiceSig = '';
  var inited = false;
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

  /* ---------------- Voices: read, rank, watch for late loading ---------------- */
  function pageLang() {
    var l = (document.documentElement.getAttribute('lang') || 'en').toLowerCase();
    return l.split('-')[0];
  }

  function readVoices() {
    if (!supported) return [];
    try { return (synth.getVoices() || []).slice(); } catch (err) { return []; }
  }

  function normLang(v) { return String((v && v.lang) || '').replace('_', '-').toLowerCase(); }

  function isPageLang(v) { return normLang(v).split('-')[0] === pageLang(); }

  function scoreVoice(v) {
    var name = (v && v.name) || '';
    var lang = normLang(v);
    var s = 0;

    /* Language: the page language first, then English, then everything else. */
    if (isPageLang(v)) s += 8;
    else if (/^en/.test(lang)) s += 3;
    if (lang === 'en-us') s += 1;
    else if (lang === 'en-gb') s += 0.5;

    /* Natural-sounding families across Chrome, Edge, Safari and Android.
       Strong preference: these are the voices that sound like a person, not a
       machine reading letters. */
    if (/natural|neural/i.test(name)) s += 18;
    if (/online|network/i.test(name)) s += 9;
    if (/google|siri/i.test(name)) s += 7;
    if (/premium|enhanced/i.test(name)) s += 8;
    if (/wavenet|journey|studio|multilingual/i.test(name)) s += 6;
    if (/samantha|serena|daniel|karen|moira|tessa|alex|ava|zoe|aria|guy|jenny|ryan|sonia|libby|allison|emily|kate|tom|mark|hazel|susan|nicky|aaron|andrew|brian|emma|nathan|evan|noelle|maisie|thomas|charlotte|eleanor|oliver|joanna|matthew|stephen|amy|brian|arthur/i.test(name)) s += 5;
    if (/google us english|google uk english/i.test(name)) s += 7;

    /* Network voices usually sound better than the old local ones. */
    if (v.localService === false) s += 3;
    if (v['default']) s += 1;

    /* Known robotic legacy engines and old desktop voices: still usable when
       they are the only choice, but never picked ahead of a natural voice. */
    if (/espeak|festival|compact|robot|speakjet|pyttsx|sam\b/i.test(name)) s -= 28;
    if (/desktop/i.test(name)) s -= 6;
    if (/microsoft (david|zira|mark|hazel) - english/i.test(name)) s -= 3;
    return s;
  }

  function sortedVoices() {
    return voices.slice().sort(function (a, b) {
      var la = isPageLang(a) ? 0 : (/^en/.test(normLang(a)) ? 1 : 2);
      var lb = isPageLang(b) ? 0 : (/^en/.test(normLang(b)) ? 1 : 2);
      if (la !== lb) return la - lb;
      return scoreVoice(b) - scoreVoice(a) || String(a.name || '').localeCompare(String(b.name || ''));
    });
  }

  function voiceKey(v) { return (v && v.name ? v.name : '') + '|' + (v && v.lang ? v.lang : ''); }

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
    var list = sortedVoices().filter(function (v) { return isPageLang(v) && v.localService === true; });
    if (!list.length) list = sortedVoices().filter(function (v) { return v.localService === true; });
    return list.length ? list[0] : null;
  }

  function refreshVoices(force) {
    var next = readVoices();
    var sig = next.map(voiceKey).join('~');
    voices = next;
    if (force || sig !== lastVoiceSig) {
      lastVoiceSig = sig;
      emit('voices', sortedVoices());
    }
  }

  function pronounce(text) {
    var out = String(text || '');
    for (var i = 0; i < LEXICON.length; i++) {
      out = out.replace(LEXICON[i][0], LEXICON[i][1]);
    }
    return out;
  }

  /* ---------------- Timers helpers ---------------- */
  function clearGap() {
    if (gapTimer) { window.clearTimeout(gapTimer); gapTimer = 0; }
  }
  function clearSpeak() {
    if (speakTimer) { window.clearTimeout(speakTimer); speakTimer = 0; }
  }
  function clearPauseProbe() {
    if (pauseProbe) { window.clearTimeout(pauseProbe); pauseProbe = 0; }
  }

  function moodOf(track) {
    return MOODS[(track && track.mood) || 'default'] || MOODS['default'];
  }

  function gapFor(mood, text) {
    var extra = 0;
    var tail = String(text || '').trim().slice(-1);
    if (tail === '?' || tail === '!') extra = 160;
    else if (tail === '.' || tail === '…') extra = 70;
    if (String(text || '').length > 110) extra += 60;
    return mood.gap + extra;
  }

  /* ---------------- Speech provider ---------------- */
  function finish() {
    clearGap();
    clearSpeak();
    playing = false;
    paused = false;
    hiddenPaused = false;
    restartLine = false;
    pendingAdvance = false;
    idx = -1;
    lineStart = 0;
    activeUtterance = null;
    emit('line', -1);
    setStatus('ended');
  }

  function advance() {
    var track = currentTrack;
    if (!track) return;
    if (idx + 1 < track.lines.length) speakLine(idx + 1);
    else finish();
  }

  function advanceSoon(ms, my) {
    var token = my || session;
    clearGap();
    gapTimer = window.setTimeout(function () {
      gapTimer = 0;
      if (token !== session || !playing) return;
      if (paused) { pendingAdvance = true; return; }
      advance();
    }, ms);
  }

  function speakLine(i) {
    var track = currentTrack;
    if (!track || !track.lines[i]) { finish(); return; }
    if (!supported) { setStatus('unsupported'); return; }
    idx = i;
    emit('line', i);

    var line = track.lines[i];
    var text = pronounce(line.say || line.text || '').trim();
    lineStart = Date.now();
    stallTicks = 0;

    if (!text) { advanceSoon(60, ++session); return; }

    var mood = moodOf(track);
    var u = new window.SpeechSynthesisUtterance(text);
    u.rate = clamp(settings.rate * mood.rate, 0.5, 2);
    u.pitch = clamp(mood.pitch, 0, 2);
    u.volume = 1;
    var v = preferLocal ? (bestLocalVoice() || bestVoice()) : bestVoice();
    if (v) { u.voice = v; u.lang = v.lang; } else { u.lang = 'en-US'; }

    var my = ++session;
    var ended = false;
    activeUtterance = u;

    u.onstart = function () {
      if (my !== session) return;
      lineStart = Date.now();
      stallTicks = 0;
      if (!paused) setStatus('speaking');
    };
    u.onend = function () {
      if (my !== session || ended) return;
      ended = true;
      clearGap();
      gapTimer = window.setTimeout(function () {
        gapTimer = 0;
        if (my !== session || !playing) return;
        if (paused) { pendingAdvance = true; return; }
        advance();
      }, gapFor(mood, line.text));
    };
    u.onerror = function (e) {
      if (my !== session || ended) return;
      ended = true;
      var name = (e && e.error) || '';
      if (name === 'interrupted' || name === 'canceled') return;

      /* The browser refused to start speech (normally: no user gesture yet).
         Stop quietly; the visitor can press Listen again. */
      if (name === 'not-allowed') {
        playing = false;
        paused = false;
        emit('line', -1);
        setStatus('idle');
        return;
      }

      /* A network voice can fail (offline, blocked, voice gone). Retry this
         line once with a voice stored on the device. */
      if (!preferLocal && bestLocalVoice() && v && v.localService !== true) {
        preferLocal = true;
        var at = idx;
        var retrySession = ++session;
        clearGap();
        gapTimer = window.setTimeout(function () {
          gapTimer = 0;
          if (retrySession !== session || !playing) return;
          if (paused) { pendingAdvance = true; return; }
          speakLine(at);
        }, 80);
        return;
      }
      advanceSoon(140, my);
    };

    /* Chrome quirk: speaking straight after cancel() can be dropped. Cancel,
       wait one short tick, then speak. The guards stop a stale timer. */
    clearSpeak();
    try { synth.cancel(); } catch (err) { /* ignore */ }
    speakTimer = window.setTimeout(function () {
      speakTimer = 0;
      if (my !== session || !playing || paused || restartLine) return;
      try {
        if (synth.paused) synth.resume();
        synth.speak(u);
      } catch (err) {
        advanceSoon(140, my);
      }
    }, 40);
  }

  /* ---------------- Watchdog: keep speech alive ---------------- */
  function tick() {
    if (!supported || !playing || paused || hiddenPaused || mode !== 'speech') { stallTicks = 0; return; }
    if (gapTimer || speakTimer) { stallTicks = 0; return; }
    var speaking = false, pending = false, wasPaused = false;
    try {
      speaking = !!synth.speaking;
      pending = !!synth.pending;
      wasPaused = !!synth.paused;
      /* Some browsers pause the synthesiser when the tab loses focus. */
      if (wasPaused && speaking) synth.resume();
    } catch (err) { return; }
    if (speaking || pending) { stallTicks = 0; return; }
    if (!lineStart || Date.now() - lineStart < 1400) { stallTicks = 0; return; }
    stallTicks++;
    if (stallTicks >= 2 && idx >= 0) {
      stallTicks = 0;
      session++;
      speakLine(idx);
    }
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
    a.addEventListener('ended', function () {
      if (mode === 'recorded' && audio === a) finish();
    });
    a.addEventListener('error', function () {
      if (mode === 'recorded' && audio === a) { emit('line', -1); setStatus('ended'); }
    });
    return a;
  }

  function stopRecorded() {
    if (audio) {
      try { audio.pause(); audio.currentTime = 0; } catch (err) { /* ignore */ }
    }
  }

  /* ---------------- Public controls ---------------- */
  function stop() {
    session++;
    clearGap();
    clearSpeak();
    clearPauseProbe();
    playing = false;
    paused = false;
    hiddenPaused = false;
    restartLine = false;
    pendingAdvance = false;
    idx = -1;
    lineStart = 0;
    stallTicks = 0;
    activeUtterance = null;
    stopRecorded();
    if (supported) { try { synth.cancel(); } catch (err) { /* ignore */ } }
    emit('line', -1);
    setStatus('idle');
  }

  function play() {
    if (!currentTrack || !currentTrack.lines || !currentTrack.lines.length) return;
    if (mode === 'recorded' && audio) {
      if (paused) { resume(); return; }
      if (playing) return;
      playing = true;
      paused = false;
      setStatus('speaking');
      audio.playbackRate = clamp(settings.rate, 0.5, 2);
      try {
        var pr = audio.play();
        if (pr && typeof pr.catch === 'function') {
          pr.catch(function () { if (mode === 'recorded') { playing = false; emit('line', -1); setStatus('idle'); } });
        }
      } catch (err) { playing = false; emit('line', -1); setStatus('idle'); }
      return;
    }
    if (!supported) { setStatus('unsupported'); return; }
    if (paused || restartLine) { resume(); return; }
    if (playing) return;
    session++;
    clearGap();
    clearSpeak();
    clearPauseProbe();
    hiddenPaused = false;
    restartLine = false;
    playing = true;
    paused = false;
    pendingAdvance = false;
    stallTicks = 0;
    setStatus('speaking');
    if (idx < 0 || idx >= currentTrack.lines.length) idx = 0;
    speakLine(idx);
  }

  function pause() {
    if (!playing || paused) return;
    paused = true;
    clearGap();
    clearSpeak();
    if (mode === 'recorded' && audio) {
      try { audio.pause(); } catch (err) { /* ignore */ }
    } else if (supported) {
      try { synth.pause(); } catch (err) { /* ignore */ }
      /* Some mobile browsers ignore pause(). If speech keeps running after a
         moment, cancel it and speak the current line again on resume(). */
      clearPauseProbe();
      pauseProbe = window.setTimeout(function () {
        pauseProbe = 0;
        if (!playing || !paused || mode !== 'speech') return;
        try {
          if (synth.speaking && !synth.paused) {
            restartLine = true;
            synth.cancel();
          }
        } catch (err) { /* ignore */ }
      }, 140);
    }
    setStatus('paused');
  }

  function resume() {
    if (!paused && !restartLine) return;
    paused = false;
    clearPauseProbe();
    if (mode === 'recorded' && audio) {
      setStatus('speaking');
      try {
        var pr = audio.play();
        if (pr && typeof pr.catch === 'function') pr.catch(function () { /* ignore */ });
      } catch (err) { /* ignore */ }
      return;
    }
    if (restartLine) {
      restartLine = false;
      setStatus('speaking');
      if (playing && idx >= 0) { session++; speakLine(idx); }
      return;
    }
    if (!playing) { setStatus('idle'); return; }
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
    if (mode === 'recorded' && audio) audio.playbackRate = clamp(settings.rate, 0.5, 2);
    /* Apply the new speed from the current line: restart it if speaking. */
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

  function onVisibility() {
    if (!supported) return;
    if (document.hidden) {
      if (mode === 'speech' && playing && !paused && !restartLine) {
        try {
          if (synth.speaking && !synth.paused) { synth.pause(); hiddenPaused = true; }
        } catch (err) { /* ignore */ }
      }
    } else if (hiddenPaused) {
      hiddenPaused = false;
      if (!playing || paused) return;
      try {
        if (synth.paused) synth.resume();
        else if (!synth.speaking && !synth.pending && !gapTimer && !speakTimer && idx >= 0) {
          session++;
          speakLine(idx);
        }
      } catch (err) { /* ignore */ }
    }
  }

  function init() {
    if (!inited) { loadSettings(); inited = true; }
    if (!supported) {
      status = 'unsupported';
      return;
    }
    refreshVoices(true);
    if (synth.addEventListener) {
      if (!init._vc) { synth.addEventListener('voiceschanged', refreshVoices); init._vc = true; }
    } else if (!init._vc) {
      synth.onvoiceschanged = refreshVoices;
      init._vc = true;
    }
    if (!init._bound) {
      init._bound = true;
      /* Some browsers fill the voice list late; check a few times. */
      window.setTimeout(refreshVoices, 300);
      window.setTimeout(refreshVoices, 1000);
      window.setTimeout(refreshVoices, 2200);
      document.addEventListener('visibilitychange', onVisibility);
      window.addEventListener('focus', function () { refreshVoices(false); });
      ticker = window.setInterval(tick, 2400);
    }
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
