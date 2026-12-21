# Aldo Bussotti (`Action_01007`) City Action Missing `cardInCity` Check

## Root Cause
`Action_01007` (`_01007`, Aldo Bussotti — **City Action:** "Move a Renown from a location you control to this one.") did not check `$theah->cardInCity($owner)` in `isAvailableToPlayer()`. Because `Action_01007` extends `CharacterAction` (which doesn't enforce city presence), Aldo could activate his City Action while at `Player Home`.

When the player picked a controlled city location to move Renown from, `actFromActionWithIds()` queued `EventRenownAddedToLocation` with `$owner->Location` (`"Player Home"`). `EventHub.php:1284` then executed `$this->cityLocations[$event->location]->Renown += $event->amount`, throwing `Undefined array key "Player Home"`.

## Fix & Why
1. **`Action_01007::isAvailableToPlayer()`**: Added `if (! $theah->cardInCity($owner)) return false;` so Aldo's City Action is never offered while at Home.
2. **`Action_01007::handleEvent()`**: Added `if (! $event->theah->cardInCity($owner))` guard that queues `EventActionResolved` and skips the transition if Aldo leaves the City before the trigger resolves.
3. **`Action_01007::actFromActionWithIds()`**: Added `if (! $game->theah->cardInCity($owner))` guard that logs a message, queues `EventActionResolved`, and calls `nextState("locationChosen")` instead of throwing `UserException`.
   - **WHY not `UserException`?** `highDramaPhase01007` has no back/pass button (`OnUpdateActionButtons.7s5s.js:201`), and the BGA table that hit this crash rolled back into `highDramaPhase01007` with Aldo still at Home. Throwing `UserException` would permanently softlock that live table (and any edge case where Aldo leaves the City mid-action). Resolving cleanly with no Renown moved unsticks the live table and matches safe mid-action fizzle semantics.
4. **`tests/regression/core/Action_01007_Test.php`**: Added 3 regression tests covering `isAvailableToPlayer`, `handleEvent`, and `actFromActionWithIds` when Aldo is at `Player Home`.
