# Christmas city turrets + wall lights (CITY_CHRISTMAS)

## Ask
Eddie: like Halloween, add a Christmas setting. When set, lighted Christmas trees on the four city turrets.

Follow-up: When CITY_CHRISTMAS is active, string outdoor holiday lights along all 4 walls of the city.

Follow-up: Add patches of snow on the walls.

## What / Why
Same client-only seasonal flag pattern as Halloween — no game option / gamedatas.

- `window.CITY_CHRISTMAS` in `Holiday.js` (alongside `CITY_HALLOWEEN`)
- `setupHolidayClasses()` adds `_7sfs-city-christmas` on `#city` (+ `_7sfs-christmas` on body for future home-row swaps)
- CSS mirrors Halloween turret chrome: hide SVG, 33×33 circle, black rim + inset city-color ring, `cover` background
- Asset: `img/holiday/christmas/christmas-tree.jpg` (generated, trim+extent like jackolantern). `background-position: center 35%` so the star/crown stays in the 33px crop (tree is taller than a pumpkin)

WHY Christmas wins if both flags are 1: stacking holiday classes would fight over the same tower slots. `isHolidayHalloween()` returns false when Christmas is on.

Tower DOM ids unchanged — Notifications still FLIP city-deck cards from `#city-ul-tower`.

## Toggle
```js
window.CITY_CHRISTMAS = 1; // on (currently)
window.CITY_CHRISTMAS = 0; // normal SVG towers
window.CITY_HALLOWEEN = 0; // leave off while Christmas is on
```

## Outdoor wall lights
Eddie asked for C9-style outdoor strings along all 4 city walls (the black `#city` border between corner towers).

### Approach
- Templates.js: empty `#city-christmas-lights` with four strand shells (top/right/bottom/left) — same "shell in template, seed in Holiday.js" pattern as Halloween chase
- `setupHolidayFeatures()` now calls `setupChristmasLights()` when Christmas is on (was an early return with no features)
- JS measures strand length via offsetWidth/Height (BGA zoom lesson from Halloween chase — not GBR), places ~14px-spaced bulbs, SVG wire with quadratic sag
- WHY sagSign per wall: hang must read as outdoor / exterior. Left wall sags left (negative); others sag toward the outside of the strand box
- WHY CORNER_INSET 20px: towers are 33px @ -11px; inset keeps bulbs from painting over the tree discs. Towers z-index 2 over lights z-index 1
- Colors cycle red/green/gold/blue/orange (white dropped — washes out on snow); soft matching box-shadow glow; staggered opacity/brightness twinkle
- Pure CSS repeating gradients were considered — rejected because fixed bulb counts don't adapt to player-count city widths, and sag per wall is awkward without per-bulb positions

## Snow drifts
Eddie: wall patches → heavier → buried top icons → revert z-index, gaps between locations only → then "also restore snow on the city walls".

### Approach (current)
- Both: `#city-christmas-snow` wall layer (heavy radial blobs on padding band) AND `::before` gap drifts between locations
- Stacking: snow 0 < lights 1 < tabs 2 < towers 3. Tabs clear of snow and lights (Eddie asked for lights behind the panels)
- WHY `~` not `+` for gaps: spacer `<div></div>`s between locations break adjacent-sibling

## Home-row snow drifts
Eddie: add snow drifts to home locations when Christmas flag is set.

### Approach
- Gate on `body._7sfs-christmas` (already set by Holiday.js) — homes are outside `#city`
- Edge-clinging radial blobs as `background-image` on `._7sfs-home-container`
- WHY background-image not a snow layer/::before: faction color stays as `background-color`; image layers sit above it and under all content without a z-index fight. A z-index:0 snow sibling would paint over in-flow panel/characters (same stacking lesson as city — city snow is a sibling of positioned locations; home children aren't). Scheme absolute tops stay relative to the home container.
- `nth-child(even)` variant so stacked homes don't look stamp-cloned
- No Templates.js / Holiday.js change — pure CSS

### Lights resize re-seed
Eddie: do lights adjust when walls grow/shrink? Answered no → asked for ResizeObserver. `setupChristmasLights` observes `#city`; rAF-debounced re-`place()` when w/h actually change so ~14px spacing holds. `placeGen` abandons stale strand retries. Stored on `this._christmasLightsResizeObserver`, disconnected on re-enter.

## Duel stats-row snow
Eddie asked for snow on `._7sfs-duel-stats-row`, then removed it. No duel-table snow currently.

### Unfinished / watch
- Body class `_7sfs-christmas` used for home snow / locker / panache; still free for map tint / hand-count / discard swaps / duel decor.
- Gap snow may lightly frost location strip borders; cards should stay clear.
- Home snow only hugs edges — if Eddie wants heavier burial or gap drifts between home rows, bump blob sizes / add hanging ::before like city gaps.

## Follow-up: contrast (trees)
Eddie: tree doesn't stand out against black. First asset was dark forest green + dull green lights — mud at 33px (same lesson as dark horseman). Regenerated: bright lime/medium evergreen, chunky yellow/white/red/orange lights, gold star. Same black bg + trim/extent path. Overwrote `img/holiday/christmas/christmas-tree.jpg`.

## Follow-up: bigger trees, tops in the sky
Eddie: trees can be bigger — tops stick out of turrets into the sky.

WHY not just enlarge the host / cover crop: that would grow the circular chrome and still clip with overflow:hidden. Instead:
- Host stays 33×33 circular disc (`overflow: visible`, dark fill, same rim) — FLIP origins unchanged
- Tree moved to `::after` at 44×58, bottom-anchored, so ~25px of crown sticks above the disc
- Keyed JPG black → transparent PNG (`christmas-tree.png`) — otherwise the overflow would be a black rectangle in the sky

JPG deleted — CSS only references the PNG; JPG was unused after the transparent overflow change.

## Follow-up: locker → Christmas present
Eddie: like Halloween, when Christmas is active replace locker icons in player homes and the city with a Christmas present.

### Approach
- Same CSS swap as Halloween skull — gate on `body._7sfs-christmas` (already set)
- Asset: `img/holiday/christmas/home-locker.png` — AI gen red gift + gold bow on green chroma, GDI+ G-dominant → alpha (same path as Halloween locker journal; JPEG greens aren't pure #00FF00). Base kept as `home-locker-base.jpg`.
- Rules: `._7sfs-christmas ._7sfs-home-locker` (transparent over faction) + `._7sfs-christmas #city-locker` (present + city-color dual-layer). No Holiday.js change.
- WHY only lockers for now: Eddie asked only for lockers; hand-count / discard / panache still free if he wants more Christmas icon swaps later.

### Contrast fix
Eddie: yellow bow hard to see on colored backgrounds. Regenerated: white ribbon/bow + heavy black outlines (same readability lesson as solid skull sockets). Overwrote `home-locker.png` + base jpg.

## Follow-up: panache → Santa hat
Eddie: like Halloween, when Christmas is active replace panache icons in player homes and player panels with a Santa hat.

### Approach
- Same CSS swap as Halloween witch hat — gate on `body._7sfs-christmas`
- Targets: `._7sfs-home-panache` + `._7sfs-score-panache` (home row + player panel score chip)
- Asset: `img/holiday/christmas/home-panache.png` — AI gen red Santa hat + white trim/pompon + heavy black outlines on green chroma, GDI+ G-dominant → alpha, tight crop (~1.5% margin). Base kept as `home-panache-base.jpg`.
- WHY heavy black outlines: same readability lesson as present/skull — needs to read at 40×25 on faction colors
- WHY no home-only margin-left yet: Halloween needed -10px because witch hat reads emptier on the left than the plume; Santa silhouette may need a similar nudge after Eddie sees it in-game — wait for feedback rather than guessing
- No Holiday.js / Templates.js change — pure CSS; body class already set

### Unfinished / watch
- Visual check in BGA at home + score chip sizes; may need margin nudge or outline thicken if white trim washes out on light faction colors

## Follow-up: crew-cap → figures in elf hats
Eddie: when Christmas is active, add elf hats to the figures in the crew cap icon.

### Approach
- Same CSS swap as panache/locker — gate on `body._7sfs-christmas`
- Target: `._7sfs-crew-cap` (covers both `_7sfs-home-crew-cap` and `_7sfs-score-crew-cap`)
- Asset: `img/holiday/christmas/home-crew-cap.png` — AI gen three dark silhouette busts (center large + two flankers, matching boardResources crew glyph) each wearing a red pointed hat + white trim/pompon + heavy black outlines on green chroma. GDI+ G-dominant → alpha, tight crop (~1.5% margin). Base kept as `home-crew-cap-base.jpg`.
- WHY red hats not green: first gen used green elf hats on #00FF00 chroma — G-dominant key would eat the hats. Red reads as Christmas at 27×27 and survives the key pipeline used for present/Santa assets.
- WHY keep the three-person silhouette (vs just hats): Eddie said "add elf hats to the figures" — preserve the crew-cap read, decorate it. Dark torsos still carry the white crew-cap number.
- No Holiday.js / Templates.js change — pure CSS; body class already set.

### Unfinished / watch
- Visual check at 27×27 home + score; hats may need thicker outlines or a slight vertical nudge if pompons clip under `contain`

## Follow-up: duel stats-row Bumble chase
Eddie: like Halloween, add the Abominable Snowman chasing tiny Rudolph, Hermey, and Yukon Cornelius back and forth across `_7sfs-duel-stats-row`.

### Approach
- Same pack-chase contract as `#city-halloween-chase`: one `left` transition on the chase group (= Bumble); flee-ers are children with ahead offsets; staggered individual turnarounds at each end (Yukon lead → Hermey → Rudolph → Bumble); native art faces left, per-sprite `scaleX` on turn.
- Shell in `jstpl_duel_table` stats row (not city template) — duel DOM is created on demand.
- Boot from `displayDuelTable` via `setupChristmasChase()` — cannot seed in `setupHolidayFeatures` (no duel yet). Setup refresh path also goes through `displayDuelTable`.
- Gate CSS on `body._7sfs-christmas` (duel outside `#city`).
- Assets: hand-drawn SVGs under `img/holiday/christmas/` — `abominable-snowman.svg`, `rudolph.svg`, `hermey.svg`, `yukon.svg`. WHY SVG not AI PNG: matches Halloween villager pattern, transparent by default, readable at 16–34px with heavy strokes; no chroma-key pipeline.
- Text spans `z-index:1` so Georgia copy stays above sprites; chase `z-index:0` over the snow background-image.
- Tippy on Bumble: "Merry Christmas!"
- `dataset.chaseBooted` + `document.body.contains` guards so mid-chase destroy (duel end) / accidental double-boot don't loop forever.

### Unfinished / watch
- Visual check in a live duel — pack may need size/offset tweaks if Bumble crowds the stat chip or participants text. Flee-ahead offsets (`38/56/74`) assume ~34px Bumble; if row is narrow on mobile, right endpoint uses `width - BUMBLE - PAD` so they can clip off the right briefly (same "better than cutting short" trade as Halloween villagers vs tower).

## Follow-up: Bumble likeness
Eddie: abominable-snowman needs to look more like the actual Rankin/Bass character.

### Approach
- Hand SVG was a generic yeti — swapped to AI PNG like the horseman/locker path.
- First gen: white face, athletic yeti — not Bumble. Second gen locked Rankin/Bass cues: powder-blue face/muzzle, blue palms/pads, pear-shaped white body, curved horns, bug eyes, blunt teeth, left-facing chase.
- Pipeline: green chroma → GDI+ G-dominant key → tight crop (~1.5% margin) → `abominable-snowman.png` (750×833). Base kept as `abominable-snowman-base.jpg`. Deleted the SVG.
- CSS url → `.png`. Flee SVGs unchanged.
- WHY G-key still safe with blue face: blue is B-dominant, not G-dominant, so chroma pass doesn't eat the muzzle.

## Follow-up: Rudolph / Hermey / Yukon likeness
Eddie: the other characters should look like the Rankin/Bass characters too.

### Approach
- Same AI PNG path as Bumble; deleted the hand SVGs.
- Rudolph: young brown fawn, glowing red nose, left-facing run, green chroma → G-key → `rudolph.png`
- Yukon: bushy orange beard, blue striped tuque + pompon, blue/purple coat yellow trim, pickaxe. First gens faced right (FlipX) and one had the axe handle drawn through his eye/face — Eddie caught it. Regenerated with pickaxe clearly over the back shoulder behind the head; left-facing so no FlipX. `yukon.png`
- Hermey: first green-chroma gens either wrong (black tunic) or would be eaten by G-key. Final: forest-green Rankin/Bass tunic on **magenta** chroma (`#FF00FF`), M-dominant key. WHY magenta: same lesson as crew-cap green hats — G-dominant key destroys green costume. `hermey.png`
- CSS urls → `.png` for all three. Bases kept as `*-base.jpg`.

## Follow-up: Yukon arm / axe fix
Eddie: yukon.png weird arm bent behind his back, axe going the wrong way over his shoulder.

### Approach
- Regenerated with explicit lumberjack over-shoulder carry: near (right) hand grips shaft UP at the right shoulder in front of the body; pickaxe HEAD behind the back; far (left) fist swings forward in the stride. Left-facing, same Rankin/Bass cues (orange beard, striped tuque, purple coat + yellow trim).
- WHY not keep the first re-gen (hand-at-waist behind-shoulder): still read as a twisted arm / handle clipping the torso. Shoulder-grip is the classic "tool over shoulder" silhouette and stays clearer at 16–34px chase size.
- Pipeline: green chroma → GDI+ G-dominant key → fringe strip → tight crop (~1.5% margin) → `yukon.png` (821×992). Base overwritten as `yukon-base.jpg`.

## Follow-up: chase on top of duel + distant mountains
Eddie: move the Christmas chase from inside the duel table to on top of it; add snowy mountains in the background, small/distant so vertical usage stays minimal.

### Approach
- New `#duel-christmas-scenery` strip as a sibling immediately before `#duel` (after `#duel_scroll_top` so it sits flush on the ledger, not above the sync scrollbar). Shell holds `#duel-christmas-mountains` + `#duel-christmas-chase`.
- Removed chase from `._7sfs-duel-stats-row` — also dropped the row's `position:relative` / text `z-index` hacks that only existed to keep Georgia copy above sprites.
- Strip height **36px** with 28px mountain layer — intentional low profile. Soft winter sky gradient on the strip; mountains are a stretched SVG (`img/holiday/christmas/duel-mountains.svg`) with three ridge layers + tiny snow caps so they read as distant rather than a tall panorama.
- WHY SVG not AI PNG: needs to stretch full duel-wrapper width without looking pixelated; layered paths scale cleanly with `preserveAspectRatio="none"`.
- Chrome: scenery owns top border-radius + wood border; Christmas CSS drops `#duel_table` top border/radius so sky + ledger read as one block (expand-visible zeros radius entirely).
- `setupChristmasChase` measures `#duel-christmas-scenery` width (visible wrapper), not the scrolled table — same offsetWidth lesson as before.
- Pack animation / tippy / assets unchanged.

### Unfinished / watch
- Live duel visual: mountains may need slightly darker mid-ridge or lower opacity if they overpower the parchment; chase feet sit on foothills — if Bumble clips the sky strip oddly, nudge strip to 40px or shrink sprites a hair.
- Scenery is wrapper-width while `#duel` scrolls horizontally — chase doesn't track scrolled table content (same ambient-decor trade as Halloween on city).

## Follow-up: chase too fast
Eddie: sometimes they go too fast across the screen.

### Fix
Crossing duration was `3000 + random*9000` (3–12s). Floor felt zippy on full duel-wrapper width. Bumped to `7000 + random*9000` (7–16s). WHY raise floor not shrink random span: still want occasional leisurely passes; the complaint was the short end.

## Follow-up: chase running off table edge
Eddie: Christmas chase characters run off the edge of the table.

### Cause
`endpoints()` stopped Bumble at `width - BUMBLE - PAD` / `PAD` — same Halloween trade ("villagers may briefly overlap the tower"). On the scenery strip there is no tower to absorb the overhang; Yukon lead sits at +74/−58 with ~17px width, so the pack painted past the wood chrome (`overflow: visible`).

### Fix
- Reserve Yukon's ahead overhang in endpoints: `leftX = PAD + YUKON_AHEAD_LEFT`, `rightX = width - (YUKON_AHEAD_RIGHT + YUKON_W) - PAD`. Constants shared with `aheadOf` so offset drift can't reintroduce the bug.
- WHY not shrink the ahead gaps instead: the staggered pack read is intentional; shortening the travel range keeps formation.
- Scenery `overflow: hidden` as belt-and-suspenders (clip if a future offset misses).

## Follow-up: Santa sleigh flyby on city top wall
Eddie: when Christmas is active, Santa + full reindeer team enter stage left, land center of top wall, speech balloon after 3s ("Still naughty!" from a string array), then after 3s more take off and exit stage right. Later: appear immediately on load; 1 minute before next visit. Also noted padding above city may be needed for the sleigh.

### Approach
- Shell in Templates.js: `#city-christmas-sleigh` with sprite + balloon children. WHY sprite is a child: native art faces left; `scaleX(-1)` for rightward travel must not mirror the speech text.
- Asset: AI gen on green chroma → GDI+ G-dominant key + fringe + tight ~1.5% crop → `santa-sleigh.png` (1260×336). Base kept as `santa-sleigh-base.jpg`. Nine reindeer single-file (Rudolph lead) + Santa waving — wide aspect reads at ~200×53 on the wall.
- `setupChristmasSleigh()` from `setupHolidayFeatures`. Sequence: snap off-stage left at fly height → ease to center/land → park 3s → random line from `SANTA_LINES` → speech 3s → hide balloon → ease off stage right at fly height → wait 60s → repeat.
- WHY immediate first `visit()` (no boot delay): Eddie wants Santa on screen load. WHY fixed 60s between visits (not random 18–35s): treat, not airshow.
- `SANTA_LINES = [_('Still naughty!')]` — push more strings anytime; `pickLine()` is random each visit.
- CSS: `._7sfs-city-christmas { margin-top: 78px }` — default 20px only cleared tree crowns; sleigh (~53px) + balloon need sky above the wall. z-index 4 above towers/lights.
- Speech balloon: classic white bubble with ::before/::after tail; toggled via `_7sfs-christmas-sleigh-balloon-visible`.

### Unfinished / watch
- Live visual: land top (-48) / fly top (-72) / 200px width may need nudge once Eddie sees it on BGA; margin-top 78 may be tight or generous depending on balloon height.

### Follow-up: first refresh flyby broken, 1-min revisit OK
Eddie screenshot: on refresh sleigh hugs stage left / doesn't center or exit cleanly; after the 60s wait the next visit lands correctly.

### Cause
`visit()` ran immediately while `#city` still had a stub layout width. `centerX` / `exitX` collapsed near 0 — short hop from off-left to left edge, exit barely moved. Second visit worked because the city was fully laid out.

### Fix
- Boot polls until `cityWidth >= SLEIGH_W * 2` and two consecutive 50ms readings match, then `visit()`. Still feels immediate (usually <300ms), no fixed delay.
- Enter at `-SLEIGH_W`; exit at `width + SLEIGH_W` so the whole team clears the right wall.
- `transitionend` only resolves on `left` (not also `top`) to avoid double-finish.

### Follow-up: enter/exit still invisible after width fix
Eddie: after width boot fix, center landing works but still doesn't start off stage left (x < 0) or exit stage right — pops at center.

### Cause
`left`/`top` CSS transitions were jumping to the end pose on refresh (enter + exit invisible; only the parked center read). Exact browser quirk unclear — Halloween chase only tweens `left` while already on-stage and uses a 50ms post-snap gap; Santa snapped off-stage and immediately tweened both `left` and `top` in the same tick.

### Fix
- Anchor shell at `left:0; top:0`; drive pose with `transform: translate(x, y)`. Sprite still owns `scaleX(-1)` facing.
- 50ms wait after off-stage snap before enabling the transform transition (Halloween boot pattern).
- `visibility: hidden` until posed off-stage left / again after exit — no pre-boot flash at city origin, no mid-wait flash.
- Enter x = `-SLEIGH_W` (< 0); exit x = `cityWidth + SLEIGH_W` (past stage right).

### Follow-up: Christmas top margin bumps did nothing
Eddie: no noticeable difference after 78 → 120 → 160px margin-top.

### Cause
Rule was `._7sfs-city-christmas { margin-top: Npx }`. `#city { margin: 20px 0 ... }` (ID) beats a bare class, so the shorthand kept margin-top at 20px the whole time.

### Fix
`#city._7sfs-city-christmas { margin-top: 160px; }` — ID+class wins. WHY comment in CSS so nobody "simplifies" it back to a bare class.

### Follow-up: stage left/right = browser edges
Eddie: stage left/right means browser 0 and width, not the framework/#city edges.

### Fix
- Keep sleigh absolute under `#city` (transform pose).
- Convert viewport X → city-local via `getBoundingClientRectIgnoreZoom(city).left` (fallback native GBR). `enterX = -cityLeft - SLEIGH_W`, `exitX = viewWidthLayout - cityLeft`. Landing still `(cityWidth - SLEIGH_W) / 2`.
- `viewWidthLayout = innerWidth * (ignoreZoomWidth / nativeWidth)` so mobile autoscale keeps the exit on the real browser right edge.
- z-index 20 so he paints over player panels while crossing the viewport.

## Follow-up: lights behind city stat panels
Eddie: Christmas lights were covering discard/locker/day/phase tabs — put them behind.

### Fix
Reordered stack only (CSS): snow 0 < lights 1 < tabs 2 < towers 3. Was snow 0 < tabs 1 < lights 2 < towers 3 (Eddie had earlier OK'd lights crossing icons). Comments in CSS + Templates.js updated to match.
