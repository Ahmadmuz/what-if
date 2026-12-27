/* ==========================================================================
   WHAT IF? — play time counter (Phase 8).

   Pure logic, no DOM and no network, so it can be tested in Node. The page
   passes the clock and a "hidden" flag and receives heartbeat ticks.

   Rules (docs/phase8-accounts.md):
   - Time counts from the start of a scene to the last action.
   - Counting pauses after IDLE_MS (2 minutes) without a player action.
   - Time with the tab hidden is never counted.
   - A heartbeat is sent every HEARTBEAT_MS (30 seconds) with the active
     seconds since the last one. The server credits at most 45 seconds.
   ========================================================================== */
(function (root, factory) {
  if (typeof module === 'object' && module.exports) {
    module.exports = factory();
  } else {
    root.WhatifPlayTime = factory();
  }
})(typeof self !== 'undefined' ? self : this, function () {
  'use strict';

  var HEARTBEAT_MS = 30000;
  var IDLE_MS = 120000;
  var MIN_SEND_MS = 5000;   /* do not send faster than this (action bursts) */
  var MAX_DELTA_S = 45;

  function num(v, fallback) { return typeof v === 'number' && isFinite(v) ? v : fallback; }

  function create(opts) {
    opts = opts || {};
    var heartbeatMs = num(opts.heartbeatMs, HEARTBEAT_MS);
    var idleMs = num(opts.idleMs, IDLE_MS);
    var minSendMs = num(opts.minSendMs, MIN_SEND_MS);
    var onHeartbeat = typeof opts.onHeartbeat === 'function' ? opts.onHeartbeat : function () {};

    var started = false;
    var countedMs = 0;      /* total counted in this run */
    var pendingMs = 0;      /* counted but not yet sent */
    var lastTick = 0;
    var lastAction = 0;
    var lastSent = 0;
    var hidden = false;

    /** Count the span from lastTick to t, stopping at lastAction + idleMs. */
    function accrue(t) {
      if (!started) return 0;
      if (t < lastTick) { lastTick = t; return 0; }
      if (hidden) { lastTick = t; return 0; }
      var end = Math.min(t, lastAction + idleMs);
      var d = end > lastTick ? end - lastTick : 0;
      if (d > 0) {
        countedMs += d;
        pendingMs += d;
      }
      lastTick = t;
      return d;
    }

    function send(t, force) {
      var delta = Math.floor(pendingMs / 1000);
      if (delta > MAX_DELTA_S) { delta = MAX_DELTA_S; pendingMs = 0; }
      else if (delta > 0) { pendingMs = pendingMs % 1000; }
      if (!force && delta <= 0) return 0;
      lastSent = t;
      onHeartbeat(delta, Math.floor(countedMs / 1000), t);
      return delta;
    }

    return {
      start: function (now) {
        started = true;
        countedMs = 0; pendingMs = 0;
        lastTick = now; lastAction = now; lastSent = now;
        hidden = false;
      },
      /** A player action (a choice, acknowledge, skip, new thread or resume). */
      action: function (now) {
        if (!started) return 0;
        accrue(now);
        lastAction = now;
        /* Send progress after an action when at least a few seconds are pending. */
        if (!hidden && now - lastSent >= minSendMs && pendingMs >= 1000) {
          return send(now, false);
        }
        return 0;
      },
      /** Periodic call (every second is fine). Sends a heartbeat every 30 s. */
      tick: function (now) {
        if (!started) return 0;
        accrue(now);
        if (!hidden && now - lastSent >= heartbeatMs) {
          return send(now, true);
        }
        return 0;
      },
      /** Tab visibility changed. Hidden time is not counted. */
      setHidden: function (isHidden, now) {
        if (!started) { hidden = !!isHidden; return 0; }
        if (isHidden) {
          accrue(now);
          hidden = true;
          /* Flush what is counted so far before the tab goes away. */
          return pendingMs >= 1000 ? send(now, false) : 0;
        }
        hidden = false;
        lastTick = now;
        /* Coming back is not an action: the idle cap still applies until the
           player does something. */
        return 0;
      },
      /** Flush on page hide / unload. */
      flush: function (now) {
        if (!started || hidden) return 0;
        accrue(now);
        return send(now, true);
      },
      get countedSeconds() { return Math.floor(countedMs / 1000); },
      get pendingSeconds() { return Math.floor(pendingMs / 1000); },
      get isStarted() { return started; }
    };
  }

  return {
    HEARTBEAT_MS: HEARTBEAT_MS,
    IDLE_MS: IDLE_MS,
    MAX_DELTA_S: MAX_DELTA_S,
    create: create
  };
});
