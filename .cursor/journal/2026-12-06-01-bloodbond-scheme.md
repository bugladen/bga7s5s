# _05Bloodbond (Il Taglio che Lega) implementation

## Ask
Finish `_05Bloodbond` from Text. Test class — no `clienttranslate` / `$game->translate`.

## Printed text → patterns
1. **Resolve:** Forum Renown + another location → Pattern A fixed+another (`_04014` / `_05Hung`)
2. **Resolve:** Shuffle up to three Thugs from discard into deck → optional multi-select (`Action_04010` shape); Pass = zero; skip state when no Thugs
3. **Reaction:** At end of Dusk, hand ≤3 • Target loses Brute + Leader +1 Crew Cap (until EOD)

## Design notes / WHY

### Dusk Reaction while scheme is in Locker
Rulebook + code: schemes → locker in Cleanup, *before* discard and PhaseEnd. `buildCity` omits Locker; reaction transitions from Locker fail-closed (Great Game). Deal-with-the-Devil already documented this.

**Approach taken:**
1. On `EventResolveScheme`, stamp `BLOODBOND_ACTIVE` on Leader
2. `Theah::deliverDuskPhaseEndToBloodbondSchemes` pins locker Bloodbonds into world and delivers PhaseEnd
3. Fail-closed exception: allow Locker reaction iff card is `_05Bloodbond` AND Leader has `BLOODBOND_ACTIVE` (orphans lack the arming condition)
4. Cap clear + arming safety on `deliverDuskEndOfDayToBloodbondSchemes`

Rejected: moving scheme→locker after PhaseEnd (rules say cleanup includes send schemes); pure GameReaction (skill wants CardReaction on scheme).

### Cap before LostBrute
`Reaction_CrewCapLimit` listens on `EventCharacterLostBrute`. Apply `ModifiedCrewCap += 1` + condition *before* queueing LostBrute so the Cap check sees the buff. Clear Cap on EndOfDay.

### Sync discard→deck then shuffle
Queued `CardAddedToFactionDeck` inserts run later in `stRunEvents`. Immediate shuffle would miss the new cards. Sync `insertCardOnPlayerFactionDeckExtreme` + shuffle (notify remove manually).

### Traits
Added `Oath` to TraitNames (Conscription already existed). Art: Oath - Conscription, Init 29, Panache +1. Image file is `05BloodBond.jpg` (capital B).

### State ids
`2605006` / `26050062` free. Transition keys `"05Bloodbond"` / `"05Bloodbond_2"`.

## Shipped
- `_05Bloodbond` resolve + arm Leader
- `Reaction_05Bloodbond` dusk Reaction (Constanzo lose-Brute + Cap)
- States `State_planningPhaseResolveSchemes05Bloodbond{,_2}` + EVENTS keys + cad.js + EventHandlers
- `BLOODBOND_ACTIVE` / `BLOODBOND_CREW_CAP_CONDITION` in Game / FakeGame / JS + Notifications
- Theah PhaseEnd/EndOfDay delivery + Locker fail-closed exception
- Regression `Card_05Bloodbond_Test` — 8 pass

## Unfinished
None for this card.

## Follow-up 2026-12-06 — double Reaction in chooseNext
Eddie saw two Bloodbond buttons in First-Player reaction order UI.

**Cause:** `CardSentToLocker` does not unset from `$theah->cards`. When dusk Cleanup→Discard→PhaseEnd chains in one request, `cityBuilt` stays true so `buildCity()` is a no-op — lockered Bloodbond is still in the world map. Main foreach delivers PhaseEnd once; `deliverDuskPhaseEndToBloodbondSchemes` loaded a fresh copy from locker and delivered again → two reaction transitions.

**Fix:** deliver skips when `array_key_exists($card->Id, $this->cards)`; Reaction also bails if `areTransitionEventsOfTypeForPlayerQueued` already has this reaction Id.

## Follow-up 2026-12-06 — home Crew Cap chips
`bloodbondCrewCapConditionStarted/Ended` only updated Leader cardProperties/tooltip. Home (`{id}-crewcap`) and score (`{id}-score-crewcap`) chips are setup-time only (unlike `panacheModified`). Wired both notifs to update those DOM nodes + gamedatas.leader.modifiedCrewCap.

## Follow-up 2026-12-06 — Brute restored at End of Day
Eddie: Brute must restore at EOD. Rulebook Duration of Abilities — lasting effects outside a duel end at End of Day unless otherwise noted. Parenthetical covers both lose-Brute and +1 Cap.

**Earlier wrong read:** treated lose-Brute as permanent (Constanzo shape). Constanzo is "otherwise noted" permanent; Bloodbond is not.

**Timing WHY:** Reaction is End of Dusk; `stDuskEndOfDay` snapshots Brute discards *before* `EventDuskEndOfDay` drains. Strip at PhaseEnd → skip discard → restore on EndOfDay → Brute back for next Day. That is the whole point of the timing window.

**Impl:** `BLOODBOND_LOST_BRUTE_CONDITION` stamped on target; `Character::handleEvent(EventDuskEndOfDay)` restores Brute + clears condition. On Character (not locker scheme / Theah Cap path) so in-play targets always get EndOfDay. Cap clear stays in `deliverDuskEndOfDayToBloodbondSchemes`.
