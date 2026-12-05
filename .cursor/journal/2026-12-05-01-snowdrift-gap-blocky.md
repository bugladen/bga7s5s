# 4p city gap snow drifts looked blocky

## Ask
Eddie: for 4-player games the snowdrifts between locations in the city look blocky. Screenshot showed solid Stone-grey rectangular bars between the five location strips.

## Cause
Gap snow is `::before` on `._7sfs-city-location ~ ._7sfs-city-location`, originally `top: -10px; height: 16px` — sized for `#city`'s 5px `row-gap` only.

Locations also carry `margin-top: 10px` (Ole's Inn / Docks add `margin-bottom: 5px`). In grid those margins don't collapse with row-gap, so the bare chrome between border boxes is ~15–20px. The old ::before only frosted the bottom ~10px of that gutter → hard rectangular bar of uncovered city color above the drifts.

Why most obvious in 4p: all five locations → four repeated bars (Inn→Docks and Docks→Forum are the taller 20px gutters). Same math can show in 2–3p; 4p just stacks more of it.

## Fix attempt 1 (wrong diagnosis) — made it worse
Bumped `top: -22px; height: 28px` and taller ellipses. Eddie: still blocky, blocks bigger. The white bars were the ::before paint box itself, not bare Stone grey — packing opaque ry≈height blobs into a taller rect just made a bigger clipped slab.

## Fix attempt 2 (actual cause)
Solid white bars = overlapping ~0.98-opacity radial blobs whose fade sat at/outside the ::before bounds, so the rectangular clip edge read as a hard bar (inset 6px from the wall matched the screenshot gap to the lights).

CSS redo:
- Shorter ellipses (ry 7–11px), lower mid opacity (~0.4–0.5), staggered Y (38–70%) so drifts look lumpy not slabby
- Vertical `mask-image` fade on the paint box top/bottom — belt-and-suspenders so the rect never prints a hard edge
- Keep gutter coverage (~20px top / 26px height) from attempt 1; left/right inset 2px

WHY not remove location margins: predate Christmas; don't restyle the city grid for seasonal overlay.

## Follow-up: squared ends
Eddie closeup: drifts still terminate in hard vertical cuts at left/right.

### Fix
- Mask is now H∩V (`mask-composite: intersect` / `-webkit-mask-composite: source-in`) so left/right fade like top/bottom
- End blobs pulled inward + weaker (8%/96%, lower opacity) so snow tapers instead of meeting the clip edge full-strength
- left/right inset 0 — fade into wall chrome rather than a hard inset gap

## Follow-up: narrow-only soft drifts
Eddie: session soft/feathered look was for narrow cities (~1–2 cards); full spread-out cities look too sparse with it. Want session changes only on narrow.

### Approach
- Default (wide): restore pre-session dense gap snow
- `._7sfs-city-christmas._7sfs-city-narrow`: keep soft/mask/taller gutter variant
- Holiday.js lights `place()` toggles `_7sfs-city-narrow` from `city.offsetWidth` — enter `<520`, exit `≥580` hysteresis (card anim flicker)
- WHY not `@container` / `container-type: inline-size` on `#city`: size containment breaks `width: fit-content` (city sizes from cards)

## Watch
Tune 520/580 if empty strips still get dense bars or lightly-filled cities stay soft too long. Home-row snow untouched.
