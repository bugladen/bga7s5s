# Press the Advantage (`Action_01058`) + Blood in the Water (`_04cd19`) on Already-Engaged Character

## Report
Press the Advantage (`_01058`) was used to move an already-engaged character Home. Blood in the Water (`_04cd19`) was at the location and still wounded the moving character even though they were already engaged.

## Root Cause
Two compounding gaps:
1. When `Action_01058` (Press the Advantage), `Action_01104` (Amour), and `Action_01205` (Giacinto) were refactored to split `EventCardEngaged` out of `EventCardMoving(..., engage=true)` (the Lodestone-safe pattern), they dropped the `! $card->Engaged` guard that `EventHub` previously ran inside `EventCardMoved` (`if ($event->engage && ! $card->Engaged)`). As a result, they unconditionally queued `EventCardEngaged` even when the target was already engaged.
2. `_04cd19` (Blood in the Water) listens for `EventCardEngaged` ("After a character at this location **becomes engaged** • Wound them") without checking `$character->Engaged`. Because `EventCardEngaged` sets `$this->runEventHubAfterCards = true`, `$character->Engaged` is still its pre-event value (`true` if already engaged, `false` if genuinely becoming engaged) when `_04cd19::handleEvent()` executes.

## Fix & Why
- Guarded `createCardEngagedEvent` with `if (! $character->Engaged)` (or `if (! $victim->Engaged)`) in `Action_01058`, `Action_01104`, and `Action_01205`. WHY: Prevents bogus `EventCardEngaged` events from logging `"X Engages Y"` and falsely triggering any `EventCardEngaged` listener (Blood in the Water, Aimée `Reaction_04021`, etc.) when the target is already engaged.
- Added `|| $character->Engaged` to the early-return guard in `_04cd19::handleEvent()`. WHY: Defense in depth — even if another card emits `EventCardEngaged` for an already-engaged character (or if an intervening effect engages the character between queueing and resolution), Blood in the Water will only wound characters that actually *become* engaged.

## Verification
- Added `'surviving CharacterTargeted on already-engaged target skips engage and still moves Home'` to `tests/regression/core/Action_01058_Test.php`.
- Added `'already-engaged character at this location is not wounded'` to `tests/regression/bas/Card_04cd19_Test.php`.
- Ran `php tests/run.php` — passed (exit code 0).
