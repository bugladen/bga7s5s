# Cesca (`Reaction_01008`) Copying Risk on Opponent's Turn — `argsHighDramaInHandActionPay` Null Fatal

## Report
Eszter195 (turn player) played Matushka's Efficiency (`_01133`). Pampam121 reacted with Cesca del Rosso (`Reaction_01008`) to copy `Action_01133`, which wounded Cesca and triggered Sorte Deck (`Reaction_01181`). Clicking either `Heal 1 Wound` or `Pass` on Sorte Deck threw:
`Fatal error: Uncaught Error: Call to a member function getOwningCard() on null in modules/php/ArgumentsTrait.php:615` (`argsHighDramaInHandActionPay()`).

## Root Cause
`Reaction_01008::performReaction()` copies the Risk into `$cesca->ControllerId`'s hand (Pampam121) and queues `EventTransition($cesca->ControllerId, $cesca->Id, "inHandActionPay", $ability->Id)`. When Sorte Deck finishes, `EventTransition` sets active player to Pampam121 and transitions to `HIGH_DRAMA_IN_HAND_ACTION_PAY`.

`argsHighDramaInHandActionPay()` had a belt-and-suspenders guard added for the `Reaction_02030a` Pass stale-active bug that unconditionally overrode `$playerId` with `Game::CURRENT_PLAYER` (Eszter195) and called `changeActivePlayer($playerId)`. It then searched Eszter195's hand for the copied `_01133` card (which is in Pampam121's hand), got `null`, and fatal'd on `$action->getOwningCard($this->theah)`.

## Fix & Why
In `modules/php/ArgumentsTrait.php` (`argsHighDramaInHandActionPay()`):
- Call `$this->theah->buildCity()` and look up `$action = $this->theah->getInHandActionById($actionId, $activePlayerId)` in the active player's hand first.
- Only if `$action === null` and `CURRENT_PLAYER !== $activePlayerId`, re-seat to `CURRENT_PLAYER` and look up `$action` in `CURRENT_PLAYER`'s hand.

WHY this over gating on `ABNORMAL_FLOW`: Every card has a unique ID so `$actionId` (`{$card->Id}_Action_...`) only exists in the hand of the player who actually holds it. Checking active player first cleanly preserves both legitimate non-turn-player pay flows (Cesca copies) and stale-active recovery (`Reaction_02030a` Pass).

## Verification
- Added `'argsHighDramaInHandActionPay keeps activePlayer when copied Risk is in their hand'` to `tests/regression/framework/ArgumentsTrait_HighDrama_Test.php`.
- `php tests/run.php` passes.
