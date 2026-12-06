# _05Cornered (Nowhere to Run) Risk

## Context

User: finish Class 05Cornered via create-risk; no translation wrappers (CAD test). Prior: `_05Gasp` City Action move wounded Home.

## Text → pattern

`<b>Action:</b> Move target wounded enemy to your <b>Duelist</b> or <b>Thug's</b> <b>City</b> Location.`
`<b>Reaction:</b> When the adversary would move during a duel • Cancel the movement and wound the adversary.`

### Action

- Pattern B `RiskAction` (plain Action, not City) + Cesca (`IRiskThatTargetsCharacters` / `IAbilityThatTargetsCharacters`)
- No "performer" in print → no `RequiresPerformerSelected` (rulebook: only when text says performer)
- "enemy" = opponent-controlled (not same-location "opposing" — rulebook Opposing = enemy at same location)
- Destinations = City locations where you control a Duelist or Thug; exclude target's current location
- Flow: character chooser → location chooser with Back (04028 / 02023 seat). CharacterTargeted only at final confirm so Back does not leave stale targeting
- State ids: natural CardNumber 12 → `405012` / `4050122` (Glass/Volk share CardNumber 12 but need no HD states)

### Reaction

- Stubborn `Reaction_01140` cancel-speed on `EventCardMoving` + wound on post-pay Triggered
- Gate: `IN_DUEL` + moving card is duel adversary of Risk owner (challenger/defender by ControllerId, BoyBand seat) + hand + !unstoppable
- `ICancelReaction` + cancel-in-place + Decline re-queue with `cancelDeclinedByCardIds` + `revertCancellation`
- Wound only on `EventRiskReactionTriggered` (after pay) — cancel itself happens at offer time

## WHY

- Not City Action: heading is Action only; home performers irrelevant because no performer.
- Not B.5/B.8: destination is "your Duelist/Thug's City Location", not adjacent-to-enemy / claim-control / Leader-present.
- Reaction is Stubborn shape (EventCardMoving cancel) not D.3 Renown batch delete — character move is in-place `$event->canceled = true`.

## Done

- `_05Cornered` + `Action_05Cornered` + `Reaction_05Cornered` + states `405012`/`4050122` + cad JS trio + tests (16 green)
- Skill references.md row
- CAD plain strings everywhere

## Bug: Technique_03025b dual move vs Cornered

User: not cancelling both; then after deferral, first move happened *before* Nowhere to Run UI. User: batch delete should have worked.

### Root cause

`deleteEventBatch` on **Cancel click** is too late. By then a sibling `EventCardMoving` can already have become `CardMoved` and moved the board. Batch delete belongs at **intercept** (UL `Reaction_01032` seat), while both halves are still queued Moving rows.

Deferring Angeline until adversary `EventCardMoved` was the wrong fix — if Cornered missed/lost the race on Moving, the first CardMoved applied before the reaction UI.

### Fix (v3)

1. **Technique_03025b** — back to dual-queue, shared `batchId`, adversary first.
2. **Reaction_05Cornered** — at intercept: `canceled=true` + `extractEventBatch` (hold siblings) + `stackEvent` reaction. Decline/revert re-queue held + siblings. Cancel keeps hold until Triggered (NoD revert).
3. **DB/Theah/TestTheah** — new `extractEventBatch`.
4. Keep EventHub Moving→Moved `batchId` copy.

### WHY extract not delete-only

Eager dual-queue (03025b) does not re-emit from CharacterTargeted. Delete-only at intercept would lose the actor move on Decline.

## Pre-commit RiskReaction hand check

Commit aborted: hook greps for literal `Location == Game::LOCATION_HAND`. Had `!=` which is equivalent but fails the string match. Flipped to `! (... == ...)` like BoyBand/Stash.
