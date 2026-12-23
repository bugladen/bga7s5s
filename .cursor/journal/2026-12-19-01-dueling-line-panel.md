# Dynamic Dueling Line Overlay Panel (Preference 130)

## Context & Goal

User wanted to redesign the duel table into a dynamic tabletop-style **dueling line** per character that builds round-by-round, gated behind a `gamepreferences.json` opt-in preference, and modeled after the floating collapsible shootout panel in the sibling `dt` (Doomtown) project.

## Design Decisions & WHY

1. **Preference 130 (`Duel Display Style`)**:
   - `1` = `Classic Table` (default), `2` = `Dueling Line`, `needReload: true`.
   - WHY default `1` + `needReload: true`: Strictly opt-in; existing players keep the classic ledger, and switching mid-duel cleanly rebuilds the DOM on reload via `Setup.js`.
2. **Floating Overlay over `#city-wrapper` (Doomtown shootout panel pattern)**:
   - Added `position: relative` to `#city-wrapper` and mounted `#duel_wrapper._7sfs-dl-overlay` (`position: absolute; top: 0; left: 0; right: 0; z-index: 40; pointer-events: none;`) inside `#city-wrapper`, with `pointer-events: auto` on `#duel_line_panel`.
   - WHY `z-index: 40`: Sits above `#city` (1–21) and below floating hand (`100`) and modals/tippy (`10000`).
   - WHY top-right collapsed chip (`_7sfs-dl-overlay-collapsed` + `_7sfs-dl-panel-collapsed`): Clicking `▴`/`▾` collapses the panel into a compact wood header bar parked top-right so players can inspect/click City locations and characters underneath at any time without tearing down DOM or losing state.
   - WHY `placeFactionHandForDuel()` keeps `factionHand-placeholder` before `#city-wrapper` in dynamic mode: `#duel_wrapper` lives inside `#city-wrapper` (which is a flex container); placing the hand adjacent to `#duel_wrapper` would have put it beside `#city`.
3. **Preserved Critical DOM IDs**:
   - Kept `duel_wrapper`, `duel_stat_value`, `duel_participants`, `duel-christmas-scenery`, `duel_round_${round}_combat_card_${id}`, `duel_round_${round}_combat/maneuver/technique[_riposte/_parry/_thrust]`, `duel_round_${round}_ending_challenger/defender_threat`, and `duel_round_${round}_wounds`.
   - WHY: `OnEnteringState.js` / `OnLeavingState.js` attach `_7sfs-selected` and wealth-cost chips to `duel_round_${round}_combat_card_${id}` during maneuver payment; `notif_duelStatChanged`, `notif_duelEnd`, and `Holiday.js` Christmas chase all work without special-case hacks.
4. **Separated Card-in-Play Combat Notes from Maneuvers/Techniques**:
   - `UtilitiesTrait::getDuelRows()` now selects `technique_id, technique_name` and `maneuver_id, maneuver_name` via `getObjectListFromDB()` and populates `combatNotes` (entries whose `*_id` starts with `note_`), `realManeuverNames`, and `realTechniqueNames`, while keeping `maneuverNames` and `techniqueNames` intact for the Classic Table.
   - Live `notif_duelRoundColumnNote` routes directly to the dedicated `Card Effects` callout box on the round card in dynamic mode, so passive combat-card modifiers (So It Begins, Unravel the Thread, Boar's Guile, etc.) stand out right next to the combat card instead of being buried in the Maneuver column.
5. **Two Horizontal Dueling Lanes**:
   - Challenger lane and Defender lane stacked vertically; each has a fixed left character anchor (role ribbon, character card + attachments + destroyed lethal skull, name, live Threat Pool) and a horizontally scrolling right track that appends each round card (`Round 1`, `Round 2`, ...) as the duel builds, auto-scrolling to the newest round.

## Verification

- `php tests/run.php` exited 0 (all regression suites passed).
- `node --check` passed on all modified JS files and `gamepreferences.json` parsed cleanly.

## Visual QA Fixes

- **Wound & Threat chip sprite clipping**: `._7sfs-threat-chip` and `._7sfs-duel-wound-chip` are `39px × 39px` circular sprites sliced from `img/boardResources.jpg` at `0.5` scale (`78px` source cells at `-134px` and `-212px`). Adding `padding` and overriding `height: 22px` on `._7sfs-dl-wound-chip`, `._7sfs-dl-threat-sm`, and `._7sfs-dl-threat-live` turned them into ovals and exposed the neighboring sprite. Removed padding on `._7sfs-dl-threat-live` (stays native `39px × 39px`) and scaled `._7sfs-dl-wound-chip` / `._7sfs-dl-threat-sm` to `26px × 26px` with matching `1/3` `background-size` and `calc(-212px / 3)` / `calc(-134px / 3)` `background-position`.

## Unfinished / Next Steps

- Live visual QA in BGA Studio with preference 130 set to `Dueling Line`: verify multi-round duels, gambled card tilt, maneuver payment wealth-cost chips, passive combat notes, actor swaps, collapse/expand over City, and mobile layout.

## Follow-up: Footer Role Labels
- Replaced cryptic `C:` / `D:` abbreviations in the round card footer with full `Challenger` and `Defender` color-coded pills reusing `_7sfs-dl-role-challenger` (crimson) and `_7sfs-dl-role-defender` (navy) so the per-round ending threat readout is self-explanatory.
- Stacked **Start** Threat above **End** Threat in the round card footer (`duel_round_${round}_starting_challenger_threat` / `starting_defender_threat` over `ending_*`) so players can verify Riposte/Parry/Thrust calculations per round, and `notif_updateRoundThreats` automatically keeps both rows in sync.

## Follow-up: Single-Line Header
- Merged the two-line `Duel` + `A Duel betwixt ...` header in `jstpl_duel_line_board` into a single `._7sfs-dl-title` element (`id="duel_participants"`) using the larger `PirataOne-Regular` 22px font with `white-space: nowrap; overflow: hidden; text-overflow: ellipsis;` (falling back to `_('Duel')` if participant names are empty) and removed the unused `._7sfs-dl-subtitle` rules.

## Follow-up: Sword Icons for Maneuver & Technique R/P/T
- Replaced the `R:`/`P:`/`T:` letter abbreviations in `jstpl_duel_line_round`'s Maneuver and Technique headers with the same `._7sfs-combat-chip` (`_7sfs-riposte-chip`, `_7sfs-parry-chip`, `_7sfs-thrust-chip`) sword icon chips used under the combat card, preserving all `duel_round_${round}_{maneuver|technique}_{riposte|parry|thrust}` IDs and `title` tooltips.
- WHY `._7sfs-dl-mini-chip` at `zoom: 0.62` (vs `0.72` on `._7sfs-dl-chip`): 3 chips at `0.62` are ~84px wide, fitting on a single line alongside the `MANEUVER`/`TECHNIQUE` label inside the 160px section header on desktop, with `flex-wrap: wrap` on `._7sfs-dl-section-head` so narrower mobile cards wrap cleanly instead of clipping. Also set `background-color: transparent` on `._7sfs-dl-mini-rpt._7sfs-ability-not-chosen` so the global `._7sfs-ability-not-chosen` tan background doesn't box the dimmed icons.

## Follow-up: Centered Engaged (Gambled) Combat Card
- Scoped `margin-left: 0; padding-left: 0;` to `._7sfs-dl-combat-cards ._7sfs-duel-row-combat-card._7sfs-engaged` and widened `._7sfs-dl-card-col` from `96px` to `100px`.
- WHY: Global `._7sfs-engaged` adds `margin-left: 15px` (for city/home cards) and `._7sfs-duel-row-combat-card-gambled` adds `padding-left: 5px` (for the classic table), which shifted the rotated `98px`-wide card off-center inside the flex-centered `._7sfs-dl-combat-cards` container and tiled a 5px strip of `background-image`.

## Follow-up: Separator Between Multiple Maneuver/Technique/Note Entries
- Added `._7sfs-dl-ability-list > * + *, ._7sfs-dl-notes-list > * + *` with `margin-top: 4px; padding-top: 4px; border-top: 1px solid rgba(139, 109, 75, 0.38);` in `seventhseacityoffivesails.css`.
- WHY `> * + *`: Initial/reload rendering wraps each entry in `<div>` (`formatDuelAbilityNameMarkup`) while live notifications append `<p>` (`notif_duelRoundUpdated`, `notif_duelRoundAbilityCanceled`). Matching any adjacent sibling covers pure-`<div>`, pure-`<p>`, and mixed reload+live lists across Maneuver, Technique, and Card Effects boxes without touching JS/HTML.

## Follow-up: Single-Line Maneuver & Technique Section Headers
- Changed `._7sfs-dl-section-head` to `flex-wrap: nowrap`, reduced `._7sfs-dl-mini-chip` `zoom` from `0.62` to `0.55`, tightened `._7sfs-dl-section-label` `letter-spacing` to `0.03em`, and widened `._7sfs-dl-round` from `296px` to `304px`.
- WHY: Inside `296px` round cards, `._7sfs-dl-section` had only `154px` inner width; `MANEUVER`/`TECHNIQUE` (~70–74px) + 3 chips at `0.62` (84px) + 4px gap exceeded `154px` and wrapped the chips onto a second line. At `304px` (`162px` inner width) with `0.55` zoom (~74px for all 3 chips), both headers stay on one line with room to spare.

## Follow-up: Dynamic Label Clearance for Engaged Duel Participants & Attachments
- Added `updateDuelLineActorSpacing(side, options)`, `syncDuelLineCardEngaged(cardId, engaged)`, and `syncDuelLineActorIfPresent(character)` in `modules/js/Utilities.js`, plus `transition: margin-top 0.35s ease` on `._7sfs-dl-actor-slot` in `seventhseacityoffivesails.css`.
- WHY: When a character or attached card has `._7sfs-engaged` (`transform: rotate(90deg)` around its `110px × 110px` center), its negative-left badges (`._7sfs-card-resolve` at `-15px`, `._7sfs-card-stat-box` at `-10px`, `._7sfs-silver-spine-ability-used-chip` at `-10px`) swing upward above `#dl_actor_{side}` and overlap the `Challenger`/`Defender` role badge (which only has the anchor's `5px` flex gap).
- WHY hybrid floor + DOM measurement: Pure `getBoundingClientRect()` fails when the panel is collapsed (`display: none`) or at `t=0ms` when `notif_cardEngaged`/`notif_cardEngarded` toggles `._7sfs-engaged` (because `._7sfs-card` has a `0.5s` transform transition). Computing an engaged-state floor from `getComputedStyle(child)` negative `marginLeft`/`left` on direct children of every `._7sfs-card._7sfs-engaged` (character + attachments) reserves clearance immediately, while live `getBoundingClientRect()` measurement (on render, panel expand, and `transitionend`) catches any other upward protrusion.
- Also fixed `renderDuelLineActor` to initialize `actorCopy.attachedCards = []` and clone from `characterObj.attachedCards` (falling back to `actorCopy.attachments`) so re-rendering a duel actor from `cardProperties` never mutates or duplicates the live `attachedCards` array.
- Wired `notif_cardEngaged`, `notif_cardEngarded`, `notif_attachmentEquipped`, and `notif_attachmentUnequipped` in `modules/js/Notifications.js` to keep the dueling line anchor cards and their dynamic top clearance live mid-duel.

## Follow-up: Viewer's Participant Lane on Top
- Added `shouldDisplayDefenderLaneOnTop(options)` in `modules/js/Utilities.js` and, in `displayDuelLineBoard`, moved `#dl_lane_defender` before `#dl_lane_challenger` (`dojo.place('dl_lane_defender', 'dl_lane_challenger', 'before')`) when the viewing player is the defending player (and not a spectator).
- WHY DOM reorder instead of CSS `flex-direction: column-reverse`: Keeps DOM/accessibility/tab order aligned with visual order while preserving every existing `dl_*` element ID (`dl_lane_challenger`, `dl_lane_defender`, `dl_actor_*`, `dl_track_*`, etc.) so all live notifications and spacing helpers work untouched.
- Spectators, uninvolved players, and the challenging player keep Challenger on top and Defender on bottom.

## Follow-up: Live & Refresh En Garde/Engaged Sync on Dueling Line Actors
- Fixed two bugs reported when Valiant Spirit Maneuver en garded a duel participant:
  1. `syncDuelLineCardEngaged` and `syncDuelLineActorIfPresent` in `modules/js/Utilities.js` checked `this.isDuelLineEnabled()` (which does not exist; the real helper is `this.isDynamicDuelDisplay()`), so both returned early on every live `notif_cardEngaged`, `notif_cardEngarded`, `notif_attachmentEquipped`, and `notif_attachmentUnequipped`.
  2. `displayDuelLineRound` unconditionally passed `row.actor` to `renderDuelLineActor`. On page refresh, `Setup.js` renders live anchors via `displayDuelLineBoard` and then replays `gamedatas.duelRounds` whose `row.actor` comes from `duel_round.actor_serialized` (a round-start snapshot), overwriting the live en garde state with the stale engaged snapshot.
- WHY `(!this.isCharacterDestroyedOutOfPlay(row.actor.id) && this.cardProperties[row.actor.id]) || row.actor`: Characters still in play use live `cardProperties` (so mid-round engage/en garde/attachments/stats survive refresh), while destroyed characters (which are not mirrored into `cardProperties` on refresh) still fall back to `row.actor` + `row.attachments` and get the lethal skull overlay.
- Also wired `notif_cardMoved` in `modules/js/Notifications.js` to call `syncDuelLineCardEngaged` whenever `!!args.engage !== wasEngaged`.

## Follow-up: Mobile Single-Line Lane with Locked Participant Anchor & Integrated Scrollbar
- Removed the `@media (max-width: 780px)` vertical stacking (`flex-direction: column` on `._7sfs-dl-lane` and `flex-direction: row; flex-wrap: wrap;` on `._7sfs-dl-anchor`) in `seventhseacityoffivesails.css` so mobile keeps the participant anchor locked on the left and round cards scrolling horizontally in `._7sfs-dl-track` just like desktop.
- Added parchment/wood-themed horizontal scrollbar styling (`scrollbar-width: thin`, `scrollbar-color`, `-webkit-overflow-scrolling: touch`, and `::-webkit-scrollbar` rules) on `._7sfs-dl-track` for both mobile and desktop.
- WHY: User explicitly wants the participant panels locked in view while scrolling on both mobile and desktop.

## Follow-up: Live Wound & Resolve Sync on Dueling Line Participant Anchors (2026-12-23)
- Added `syncDuelLineActorWounds(character)` in `modules/js/Utilities.js` and wired it into `notif_characterWounded`, `notif_characterHealed`, and `notif_characterResolveModified` in `modules/js/Notifications.js`.
- WHY in-place update over `syncDuelLineActorIfPresent`: Rebuilding the full actor card + attachments on every wound/heal would flicker and tear down tooltips/overlays; updating `dl_actor_{side}_{id}_wounds` and `dl_actor_{side}_{id}_resolve_value` in place preserves attachments, engaged state, and any lethal skull while pulsing the wound chip and resolve value on the visible overlay.
- WHY called before the city card's `await` animations: In dueling line mode the city board sits behind `#duel_wrapper`, so syncing immediately avoids a 300–600ms lag while the hidden city card animates. Wound chip destruction on heal-to-0 is synchronous to avoid racing with a subsequent `characterWounded` notif.
