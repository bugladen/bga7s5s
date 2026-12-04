# Santa crowd: tree ↔ sleigh choreography

## Context
Eddie: crowd should start gathered around admiring the UR tree (right side of the wall), run to the sleigh when Santa lands and hop as before, then walk back to the tree when he takes off.

Continues `2026-12-01-13-santa-landing-villagers.md` (they used to camp the landing pad the whole time).

## Approach
- CSS default `left: calc(100% - 80px)` (cluster center via existing `translateX(-50%)`) — nests just left of the UR tree (~center at 5.5px from right). Sleigh target stays `calc(50% - 78px)`.
- Holiday.js helpers: `villagersSnapTo` / `villagersMoveTo(left, ms, easing)` / `villagersAtTree` (cheer off + face right + optional snap).
- Visit beat:
  1. snap at tree, face right (admiring)
  2. Santa lands
  3. face left, run (`ease-out`, 900ms) to sleigh
  4. cheer/hop
  5. on takeoff: cheer off, face right, walk home (`linear`, 4000ms) in parallel with DEPART_MS
  6. settle at tree for the between-visit wait
- Meteor: too fast to trek in parallel — walk home after he's hidden so it doesn't look like they predicted the click.

## Why these timings
- Run 900ms: snappy enough that park dwell doesn't feel empty before hopping starts; ease-out so they "arrive" into the sled cluster.
- Walk = DEPART_MS (4s): trek reads as part of the flyaway, not a separate coda after he's gone.
- Face right at tree / on walk-home (toward UR tree + stage-right exit). Face left only while running to the pad / cheering (toward landing / Santa).

## Watch
- Live: `100% - 36px` / 56px clump may need a nudge if they clip the tree crown or sit too far inboard on wide cities.
- Cached templates without villagers DOM: helpers still no-op; sleigh unaffected.

## Follow-up: tighter tree clump (same day)
Eddie: when by the tree, more clumped and closer to the tree.

- Tree left `100% - 80` → `100% - 36` (right edge kisses UR tree).
- Default width 104 → 56; sprite lefts 0/8/18/28 (overlap) vs sleigh 0/24/52/76.
- Class `_7sfs-christmas-villagers-at-sleigh` restores the wide ring. Applied at start of run-to-sleigh / cleared at start of walk-home so formation changes travel with them, not as a pop on arrival.
