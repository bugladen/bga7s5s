# Clear Ability `Used` Flags on Discard Pile & Locker Entry

## Why This Was Needed

Previously, `Card::clearAbilityUsedFlags()` was only called on narrow recycle/play paths (`DeckTrait::shufflePlayerDiscardIntoPlayerFactionDeck`, `DeckTrait::shuffleCityDiscardIntoCityDeck`, Broken-Time / combat-card play). That left three gaps:

1. **Same-day retrieval from discard**: Non-character cards (Attachments, Risks, Schemes, City Events) discarded from hand or play kept `Used = true` until `EventDuskEndOfDay`, so salvaging or returning them to hand/play the same day left their abilities unusable.
2. **Locker & City Discard never see `EventDuskEndOfDay`**: `Theah::buildCity()` intentionally does not load `Locker-*` or `City Discard` into `$this->cards`, so any card entering the Locker (via `EventCardSentToLocker`, which also deliberately avoids recreating Characters so `Deal with the Devil` and other handlers can read `Conditions`) or City Discard kept `Used = true` even across days.
3. **Client `cardProperties` drift**: `notif_cardDiscardedFromPlay`, `notif_cardAddedToCityDiscardPile`, and `notif_cardSentToLocker` mutate existing `this.cardProperties[cardId]` rather than replacing it, so tooltips kept stale `available: false` unless `*Used(..., false)` notifications ran.

## Design Decisions

- **Extended `Card::clearAbilityUsedFlags(?Theah $theah = null): bool`**: Kept backward-compatible silent clear when `$theah === null` (deck recycles/combat card prep), and when `$theah` is passed, queues `EventActionUsed` / `EventReactionUsed` / `EventManeuverUsed` / `EventTechniqueUsed` with `used = false` for each ability that was actually `Used = true`.
  - WHY not call `$ability->setUsed($theah, false)`? `CardAbilityTrait::setUsed()` looks up `$theah->getCardById($this->OwnerId)` and persists that object; if a card is not in `$theah->cards` (e.g. milled directly from a faction deck), `getCardById()` returns a fresh DB copy, so `setUsed()` would persist the stale copy instead of the mutated `$card`. Mutating `$this` directly and queuing the `*Used` event avoids that bug and avoids redundant DB writes before `moveCard()` / `IsUpdated` flush.
- **Centralized in `DeckTrait::moveCard()`**: Added `isDiscardOrLockerLocation(string $location)` (`LOCATION_CITY_DISCARD`, `Discard-*`, `Locker-*`) and call `$card->clearAbilityUsedFlags($this->theah)` before persisting. This covers `EventCardDiscardedFromHand`, `EventCardSentToLocker`, `EventCardRemovedFromPlay` (when targeting discard/locker), and direct `$game->moveCard(...)` calls in card classes.
- **Covered `moveCardInDeck()` paths in `EventHub.php`**: `EventCardAddedToCityDiscardPile`, `EventCardDiscardedFromPlay`, and `EventCharacterDestroyed` use `moveCardInDeck()` because they may recreate Characters. Calling `$card->clearAbilityUsedFlags($theah)` right before the Character recreate ensures non-Characters clear `Used` and both Characters and non-Characters emit `*Used(..., false)` to keep client `cardProperties` in sync.
- **Kept `FakeGame::moveCard()` in sync** so EventHub unit tests match `DeckTrait::moveCard()`.

## Verification

- Extended `tests/regression/Card_ClearAbilityUsedFlags_Test.php` with tests for `EventCardDiscardedFromHand`, `EventCardDiscardedFromPlay`, `EventCardAddedToCityDiscardPile`, `EventCardSentToLocker`, and `DeckTrait::moveCard()` (discard/locker vs non-discard/locker destinations).
- Ran `php tests/run.php` — exit code 0 across all 1,037 suites.
