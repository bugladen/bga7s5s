# Millstone Rhud (`_04cd14`) Pass Escape in `highDramaPhase04cd14`

## Problem
`highDramaPhase04cd14` (Millstone Rhud's post-recruit Forced opposing-character wound picker) could be entered with no opposing characters remaining at Millstone's location (e.g., if an intervening reaction moved or removed the opposing character after `EventCharacterRecruited` queued the `"04cd14"` transition). With no Pass button and no `actFromCardPass`, the table was softlocked.

## Fix & Why
1. **`modules/php/States/bas/State_highDramaPhase04cd14.php`**: Added `#[PossibleAction] public function actFromCardPass(): void` delegating to `$this->game->actFromCardPass()`. Kept the sole `""` transition so bare `nextState()` continues to work for both pick and pass.
2. **`modules/php/cards/bas/_04cd14.php`**: Added `actFromCardPass()`. If `getEligibleOpposingCharacters($game)` is non-empty, throws `UserException` (enforcing Forced). If empty, notifies that no opposing characters are at Millstone's location to wound and calls `$game->gamestate->nextState()`.
3. **`modules/js/OnUpdateActionButtons.bas.js`**: Added the `Pass` button (`actPass`) calling `actFromCardPass`, disabled via `dojo.addClass('actPass', 'disabled')` whenever `args.args && args.args.ids && args.args.ids.length > 0`.
4. **`tests/regression/bas/Card_04cd14_Test.php`**: Added regression test verifying `actFromCardPass` throws when an opposing character is present and transitions cleanly when none remain.

## Follow-up: Transition Priority vs `EventActionResolved` / Soline (`_01089`)
The reason Soline (`_01089`, `Reaction_01089` on `EventActionResolved`) was able to move away before Millstone's opposing-character wound was that `EventFactory::createTransitionEvent(..., "04cd14")` defaulted to `Event::TRANSITION_PRIORITY` (`9`). `EventActionResolved` runs at `ACTION_RESOLVED_PRIORITY` (`8`), and Soline's reaction runs at `REACTION_PRIORITY` (`6`), so both ran before `"04cd14"` (`9`).

### Fix
- **`modules/php/cards/bas/_04cd14.php`**: Set `$transition->priority = Event::MEDIUM_PRIORITY` (`3`) on the `"04cd14"` transition so Millstone's Forced opposing wound resolves right after his self-wound (same tier, ordered by `event_id`) and before any Reactions (`6`) or `EventActionResolved` (`8`).
- **`tests/regression/bas/Card_04cd14_Test.php`**: Asserted `$transition->priority === Event::MEDIUM_PRIORITY`.
- Kept the `Pass` escape from above as a safety net in case an earlier `HIGH_PRIORITY`/`MEDIUM_PRIORITY` effect ever removes the opposing character before the picker opens.
