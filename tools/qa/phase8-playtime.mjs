/* WHAT IF? — Phase 8 play time rules (Node, no browser, no database).
 *
 *   node tools/qa/phase8-playtime.mjs
 *
 * Checks the pure counter in assets/js/playtime.js: the 30 second heartbeat,
 * the 2 minute idle cap, the hidden-tab rule and progress flushing.
 */
import { createRequire } from 'node:module';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const require = createRequire(import.meta.url);
const PT = require(path.join(root, 'assets/js/playtime.js'));

let pass = 0, fail = 0;
function check(name, ok, detail) {
  if (ok) pass++;
  else { fail++; console.log('FAIL ' + name + (detail !== undefined ? ' :: ' + detail : '')); }
}

function make() {
  const beats = [];
  const pt = PT.create({ onHeartbeat: (delta, total, at) => beats.push({ delta, total, at }) });
  return { pt, beats };
}

/* Heartbeat every 30 seconds of active play */
{
  const { pt, beats } = make();
  pt.start(0);
  for (let t = 1000; t < 30000; t += 1000) pt.tick(t);
  check('no heartbeat before 30 seconds', beats.length === 0, JSON.stringify(beats));
  pt.tick(30000);
  check('heartbeat at 30 seconds sends 30 seconds', beats.length === 1 && beats[0].delta === 30 && beats[0].total === 30, JSON.stringify(beats));
  for (let t = 31000; t < 60000; t += 1000) pt.tick(t);
  pt.tick(60000);
  check('second heartbeat at 60 seconds sends another 30', beats.length === 2 && beats[1].delta === 30 && beats[1].total === 60, JSON.stringify(beats));
  pt.tick(61000);
  check('tick after a heartbeat does not resend', beats.length === 2, JSON.stringify(beats));
}

/* Idle cap: no counting after 2 minutes without an action */
{
  const { pt, beats } = make();
  pt.start(0);
  pt.tick(10000);
  pt.tick(120000);
  pt.tick(600000);           /* 8 more minutes with no action */
  check('idle cap stops counting at 120 seconds without an action', pt.countedSeconds === 120, String(pt.countedSeconds));
  check('the first heartbeat is capped at 45 seconds and idle time sends 0',
    beats.length === 2 && beats[0].delta === 45 && beats[1].delta === 0, JSON.stringify(beats));
  pt.action(600000);
  pt.tick(610000);
  check('an action resumes counting from that moment', pt.countedSeconds === 130, String(pt.countedSeconds));
  pt.tick(630000);
  check('after resuming, the next 30 s heartbeat sends 30', pt.countedSeconds === 150 && beats[beats.length - 1].delta === 30, JSON.stringify(beats));
}

/* A long gap before the next heartbeat is never counted */
{
  const { pt, beats } = make();
  pt.start(0);
  pt.tick(5000);
  pt.tick(300000);           /* five minutes pass with no call to tick */
  check('one late tick counts only the 120 s idle cap', pt.countedSeconds === 120, String(pt.countedSeconds));
  pt.action(305000);
  pt.tick(335000);
  check('after a long gap the next 30 s heartbeat sends 30', beats.length === 2 && beats[1].delta === 30, JSON.stringify(beats));
}

/* Hidden tab rule: no time counted while the tab is hidden */
{
  const { pt, beats } = make();
  pt.start(0);
  pt.tick(20000);
  pt.setHidden(true, 20000);
  for (let t = 21000; t <= 320000; t += 1000) pt.tick(t);
  check('hidden tab: nothing counted while hidden', pt.countedSeconds === 20, String(pt.countedSeconds));
  pt.setHidden(false, 320000);
  for (let t = 321000; t <= 380000; t += 1000) pt.tick(t);
  check('hidden tab: returning is not an action, idle cap still applies', pt.countedSeconds === 20, String(pt.countedSeconds));
  pt.action(380000);
  pt.tick(390000);
  check('hidden tab: counting resumes on the next action', pt.countedSeconds === 30, String(pt.countedSeconds));
  check('hidden tab: no heartbeat is sent while hidden', beats.every(b => !(b.at > 20000 && b.at <= 320000)), JSON.stringify(beats));
}

/* Flush and max delta */
{
  const { pt, beats } = make();
  pt.start(0);
  pt.tick(20000);
  pt.flush(40000);
  check('flush sends the pending 40 seconds', beats.length === 1 && beats[0].delta === 40, JSON.stringify(beats));
  pt.tick(80000);
  check('flush does not double count the same span', pt.countedSeconds === 80 && beats.length === 2 && beats[1].delta === 40, pt.countedSeconds + ' ' + JSON.stringify(beats));
  pt.action(95000);
  check('action sends progress after 5+ seconds of pending time', beats.length === 3 && beats[2].delta === 15, JSON.stringify(beats));
}

/* Constants match the server rule */
check('client limits match the server: 30 s heartbeat, 2 min idle, 45 s max delta',
  PT.MAX_DELTA_S === 45 && PT.HEARTBEAT_MS === 30000 && PT.IDLE_MS === 120000);

console.log(`Playtime checks: ${pass} passed, ${fail} failed`);
process.exit(fail === 0 ? 0 : 1);
