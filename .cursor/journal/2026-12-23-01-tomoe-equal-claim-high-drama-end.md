# Tomoe Sango (`Reaction_04043`) + Equal Claim (`_03cd12`) at High Drama End

## Report
Tomoe Sango and Odette were at the Bazaar with Equal Claim (`_03cd12`). Odette claimed the location, both players passed, Equal Claim triggered and made the Bazaar uncontrolled, but Tomoe Sango was not given the opportunity to use her Reaction to claim it.

## Root Cause
Both `Equal Claim` (`_03cd12::handleEvent()`) and `Tomoe Sango` (`Reaction_04043::handleEvent()`) listen to `EventHighDramaPhaseEnd` in `States::HIGH_DRAMA_END_EVENTS`.
- `Equal Claim` queues `EventLocationBecomesUncontrolled`, which does not execute until after `EventHighDramaPhaseEnd` finishes dispatching to all cards.
- During the same `EventHighDramaPhaseEnd` dispatch, `Reaction_04043` checked `$event->theah->game->getControllerForLocation($owner->Location) != 0` — which was still Odette's controller — and returned early.
- When `EventLocationBecomesUncontrolled` subsequently ran in `States::HIGH_DRAMA_END_EVENTS`, `EventHub` cleared the location's controller to `0`, but `Reaction_04043` did not listen for it.

## Fix & Why
In `modules/php/cards/bas/reactions/Reaction_04043.php`:
- Also trigger `Reaction_04043::handleEvent()` on `EventLocationBecomesUncontrolled` when `$event->theah->game->gamestate->getCurrentMainStateId() == States::HIGH_DRAMA_END_EVENTS` and `$event->location == $owner->Location`.
- Guard with `if ($this->location != '') { return; }` so if `EventHighDramaPhaseEnd` already offered the reaction, a subsequent uncontrolled event in the same window won't double-queue it.

WHY this over re-ordering Forced vs Reactions in `EventHub`: `EventHighDramaPhaseEnd` is a single event broadcast to all cards; `Equal Claim` queues `EventLocationBecomesUncontrolled` asynchronously onto the event queue, so even if `Equal Claim` ran before `Reaction_04043` during `EventHighDramaPhaseEnd`, the location's controller still wouldn't be `0` until `EventLocationBecomesUncontrolled` is dequeued and processed by `EventHub`. Listening for `EventLocationBecomesUncontrolled` in `States::HIGH_DRAMA_END_EVENTS` cleanly catches Equal Claim (and any other High-Drama-end effect that makes Sango's location uncontrolled) right after `EventHub` clears the controller.

## Verification
- Added `'offers reaction when location becomes uncontrolled during high drama end'` to `tests/regression/bas/Reaction_04043_Test.php`.
- `php tests/run.php` passes (exit code 0).
