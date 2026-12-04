# Christmas Santa landing villagers

## Context
Eddie: when Christmas is active, put a group of tiny villagers (like Halloween horseman chase) at Santa's landing spot. Look left waiting → hop hysterically when he lands → stop + look right when he leaves → look left again when he's gone.

## Approach
- Four standing SVGs under `img/holiday/christmas/villager-{1-4}.svg`. WHY standing not reuse Halloween running art: they're waiting/cheering, not fleeing; same flat peasant style + left-facing contract so `scaleX(-1)` looks right.
- Templates: `#city-christmas-villagers` shell (centers via `left:50%` + `translateX(-50%)`) + `#city-christmas-villagers-face` inner layer for facing. WHY split: centering translate and face scaleX must not fight on one transform.
- CSS: Christmas-only display; cheer class enables staggered `margin-top` hop (transform free for face). Stagger delays so they don't bounce in lockstep.
- Holiday.js inside `setupChristmasSleigh`: `villagersWait` / `Cheer` / `LookLeft` / `LookRight` wired into visit + meteorShoo.
  - visit start → wait left
  - after land moveTo → cheer on
  - before depart → cheer off + look right
  - after hidden → wait left
  - meteor: cheer off + look right → gone → wait left

## Why cheer only after land (not during approach)
Hopping while he's still flying in reads as panic at the wrong beat. User said "when Santa lands they will all hop" — park completion is the cue.

## Watch
- Live: top `-16px` / 64px cluster may need nudge if they sit under the tree lights or clip Santa's runners.
- Cached BGA template without the new DOM: helpers no-op if villagers nodes missing (sleigh still works).

## Follow-up: invisible villagers
Eddie: "I see no villagers."

### Cause
SVG comments had illegal `0x14` control bytes (corrupted em-dashes from the Write tool). XML 1.0 forbids those anywhere — including comments — so the browser refused to paint `background-image` and the 16px boxes looked empty. DOM/CSS were fine; art never rendered.

### Fix
Rewrote all four `villager-*.svg` with ASCII-only comments (no em-dashes). Verified zero control bytes. Re-upload the img files + hard refresh (BGA caches images).

## Follow-up: group around landing + z above sleigh
Eddie: group them around where the sleigh lands; z-index must beat the sleigh.

- Width 64 → 160, spread lefts ~8/48/96/136 so they ring the 200px park footprint (still `left:50%` + translateX(-50%) = same center as sleigh).
- `top: -16` → `-6` so they sit on the wall under the runners (land Y -48 + h 53 ≈ 5).
- `z-index: 3` → `21` (sleigh is 20) so the crowd stays in front while he's parked.

## Follow-up: sled-only cluster (not reindeer)
Eddie: don't spread across sleigh + reindeer, just the sleigh.

Parked sprite always scaleX(-1): native sled on right (~22%), flip puts sled in LEFT ~0-44px of 200px shell. Shell left = 50% - 100px; sled mid ~+22 -> left: calc(50% - 78px). Crowd width 52px with lefts 0/12/26/38.

## Follow-up: raise to sleigh land height
Eddie screenshot: crowd buried below the black city border; sleigh runners above it. top -6 -> -40 so feet sit on the top wall beside the runners.

## Follow-up: level plane
Eddie: sit on a level plane at the lowest villager, not the highest. Removed per-sprite top/height variance; all share top:5px and 16x20 box with background-position bottom.

## Follow-up: larger crowd (2026-12-04)
Eddie: crowd around Santa should be larger.

Scaled sprites 2× (16×20 → 32×40), cluster width 52 → 104, lefts 0/12/26/38 → 0/24/52/76. Container top -20 → -40 so feetY stays +5 (top+5+height). Cheer hop -7 → -14 to match taller sprites. Still sled-only cluster centered via left:calc(50%-78px)+translateX(-50%); width change alone doesn't move the center.
