# Blood Like Winter (_02048) Endless Decline Loop with Two Copies in Hand

## Root Cause
When a player held two copies of Blood Like Winter (`_02048`) in hand and an opponent's targeting Risk fired:
1. Copy A intercepted the effect event, cloned it, canceled it, and queued its reaction transition.
2. Pressing **Decline** on Copy A set `A.skipNextEvent = true`, re-emitted the cloned event, and transitioned `done`.
3. During `runEvents()` on the re-emitted event, Copy A saw `skipNextEvent = true`, reset `A.skipNextEvent = false`, and returned — then **Copy B** saw the uncanceled event, intercepted it, and prompted the user again.
4. Pressing **Decline** on Copy B re-emitted the event back to Copy A (whose `skipNextEvent` was now `false`), causing an infinite A → B → A → B loop with identical prompt text.

Secondary issue: `performReaction` only set `$owner->IsUpdated = true` without calling `$game->updateCardObjectInDb($owner)`. Because `performReaction` runs outside `runEvents`' `IsUpdated` flush, if `chooseNext` intercepted before any event drained, the flag/cleared clones would be lost on reload.

## Fix (`modules/php/cards/tac/reactions/Reaction_02048.php`)
- Added `private int $declinedRiskSourceId = 0;` (kept `skipNextEvent` property + handler for backward compatibility with already-serialized live games).
- In `isFromOpponentRiskThatTargetsCharacters`, reject any event where `$sourceId == $this->declinedRiskSourceId`.
- On **Decline**:
  - Record `$this->declinedRiskSourceId = $declinedSourceId` and flush `$game->updateCardObjectInDb($owner)`.
  - Propagate `declinedRiskSourceId` to all sibling `Reaction_02048` cards in `$owner->ControllerId`'s hand via `markSiblingHandCopiesDeclined`.
  - **WHY `getCardById` inside `markSiblingHandCopiesDeclined`**: `Theah::getCardObjectsAtLocation` returns fresh DB instances, not the live objects in `Theah::$cards`. Resolving through `getCardById` updates both the live in-memory card (used by the same-request `stRunEvents` drain) and the DB row via `updateCardObjectInDb`.
- Clear `declinedRiskSourceId` on `EventRiskPlayed` (for the same `$riskId`, in case the exact same card is recurred and replayed) and on `EventPlayerTurnEnd`.
- Live-game recovery: any game currently stuck in `REACTIONS` already has `$this->RiskSourceId` serialized, so the very next Decline click will unstick it immediately.

## Tests
Updated `tests/regression/tac/Reaction_02048_Test.php` with coverage for:
- Declining suppresses re-offer for the same risk while still offering for a different risk.
- Two copies in hand: declining Copy A does not ping-pong with Copy B.
- `EventPlayerTurnEnd` and `EventRiskPlayed` clear the declined risk marker.
Full suite `php tests/run.php` passed (exit 0).
