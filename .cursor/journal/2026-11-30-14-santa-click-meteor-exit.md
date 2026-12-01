# Santa click → meteor exit stage right

## Ask
Eddie: if Christmas is active, clicking Santa as he pulls in should skip and exit stage right like a meteor.

## Approach
In `setupChristmasSleigh` (`Holiday.js`):

- `fleeing` flag + `activeCancel` so click can abort the current `wait()` / `moveTo()` mid-visit.
- Cancel of a mid-flight `moveTo` **freezes** at the computed transform (`DOMMatrixReadOnly` / matrix parse fallback) — WHY: otherwise the next transition would start from the aborted tween's end target, not where he actually is.
- After abort, `meteorExit()`: linear `translate(exitX, METEOR_TOP=-160)` in `METEOR_MS=450` (~10× faster + higher than polite depart). Then same between-visit schedule.
- Click allowed anytime while visible (arrive / park / speech / even polite depart → turbo). Second click during meteor is a no-op (`fleeing` already true). Hidden between visits → no-op.

## CSS
Shell stays `pointer-events: none` so the 200px footprint doesn't block city UI. Sprite + balloon get `pointer-events: auto; cursor: pointer`. Listener on the shell — child hits bubble up.

## Why not only during ARRIVE_MS
"As he pulls in" is the motivating moment, but once the cancel plumbing exists, shooing him during park/speech is the same UX and costs nothing. Meteor from mid-arrive is the dramatic case.

## Regression: Santa vanished at Planning
Eddie: sitting at planningPhase, no Santa.

Likely causes stacked:
1. First flee implementation shared `activeCancel` across wait/move — fragile.
2. Rewrite that `clearTimeout` without resolving the awaited Promise → visit() hung forever after a click (Santa never returned). **This matches "clicked once to test meteor, then gone."**
3. Boot required two identical width readings with no timeout — layout thrash could spin forever; also polled while `#city.hidden` (pickDecks) at width 0.
4. `sleighBooted=1` set before the loop armed — a throw mid-setup blocked retries.
5. 10–30s first delay made "broken" vs "waiting" ambiguous.

### Fix (attempt 1 — still reported broken)
- Generation counter + explicit resolve(false) on flee (never leave await hanging).
- Boot: skip while city.hidden; after 2s of wide-but-unstable width, arm anyway; mark booted only when scheduling.
- First visit 2s after boot (was 10–30s).
- try/catch around visit with reschedule so a throw can't kill the loop.

### Fix (attempt 2 — full restore)
Eddie still: No santa. Threw away the cancel-plumbing rewrite.

Restored HEAD's simple `wait` / `moveTo` / `visit` loop (the one that worked before click-to-skip). Click-meteor is now a separate `meteorShoo()` that only bumps `runId` so the old visit drains and skips applying its end pose — no shared cancel callbacks, no hung awaits.

Kept: expanded SANTA_LINES, 2s first delay, hidden-city boot skip, width give-up, sprite pointer-events for click.

### Fix (attempt 3 — deploy/cache diagnosis)
Eddie still: No santa after restore. IDE open-file metadata still said 1006 lines while disk was 912 — strong hint the Studio upload may be a stale editor buffer, not the fixed disk file.

Added:
- `SANTA_BUILD=2026-11-30-c` header comment — searchable in Studio Sources
- `smokePark()` on boot: park center + red outline + balloon text with build id + `console.warn`
- 5s absolute `armVisit` failsafe if width/hidden polling never settles

If smoke never appears after upload, the file on BGA is not this one.

### Confirmed
Eddie: "Ok, see him now" — was stale Studio upload/cache. Removed smokePark (red outline + build balloon); kept failsafe arm + click meteorShoo + 2s first delay.
