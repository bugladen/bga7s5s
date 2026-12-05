# Daniella Reaction_03013a — Seek Each Devil destination

## Ask
Daniella as Seek Each Devil (`_04018`) performer: Continuous Sorcerer grant offered opposing characters at the location she was **leaving**, not the location she was **moving to**. Should use destination.

## Root cause / WHY
`EventCardMoved` has `runEventHubAfterCards = true`, so during card `handleEvent`, `$owner->Location` is still FROM. Same footgun as Angeline `Reaction_03025` / Julius `Reaction_03cd10`.

Seek Each Devil stamps `abilityId` on the move with `sourceId = Risk` (not Daniella). Broad `sourceId == Daniella` gate never saw that move. Fix is a dedicated ability-caused **self-move** path: on `EventCardMoved` where `cardId == Daniella` and `abilityId !== ''`, queue the grant using **`$event->toLocation`** for eligibility.

## Also
- Block `EventCardMoving` / non-ability `EventCardMoved` of self from the sourceId gate so a Daniella-sourced self-move cannot prompt at FROM.
- When sourceId/maneuver path fires and a self-move is already queued (Cesca Case B), prefer `getQueuedCardMoveDestination`.
- Basic HD Move leaves `abilityId` empty / `sourceId` 0 — historically never triggered this Continuous Reaction; keep that.

## Tests
`Reaction_03013a_Test`: destination-only foe scene must queue; framework move must not.

## Follow-up (same day) — Seek Each Devil never saw the grant

Eddie: with destination grant fixed, Seek Each Devil's discard still never treated the opposing character as a Sorcerer.

**WHY:** `Action_04018` baked `PlayersToDiscard` inside `resolveTargetedCharacter` (CharacterTargeted time) — before move, before Reaction_03013a. Transition `"04018_2"` was only queued when that early list was non-empty, so a post-move grant could never open the discard step.

**Fix:** Stash `DiscardCheckLocation`; always queue `"04018_2"` after move+ActionResolved (priority 9, after reaction priority 6). `State_04018_2::onEnteringState` calls `refreshPlayersToDiscard` then activates; empty → notify + multipleOk.

Order now: move → Daniella grant at TO → ActionResolved → 04018_2 refresh sees Sorcerer → discard.

## Unfinished
Risk-performer `ActionTriggered` (no move) still does not fire Continuous Reaction via `performerId` — out of scope.
