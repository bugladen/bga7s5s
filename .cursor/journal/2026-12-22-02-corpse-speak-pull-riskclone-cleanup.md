# Corpse Speak (01154) + Pull (01172) — RiskClone pay-time hide dropped target resolution

## Report
Corpse Speak equipped to Daniella at the Forums; player played Pull from discard targeting Angeline at the Bazaar. Costs were paid, target was chosen, log said Angeline was chosen to move, but Angeline stayed at the Bazaar.

## Root Cause
Same pay-time hide hole previously fixed on `_01106_RiskClone` (`2026-11-13-07-improvising-01058-move.md`) and `_04cd01_RiskClone` (`2026-11-24-03-penya-move-along-01056-loop.md`):
- Paying for the cloned Risk discards `_01154_RiskClone` from hand (`EventCardDiscardedFromHand`).
- `_01154_RiskClone::handleEvent` immediately queued `EventCardRemovedFromPlayerDiscardPile(..., permanentlyHide: true)`, moving the clone to `LOCATION_PERMANENTLY_HIDDEN`.
- `Action_01172::actFromActionWithId` still ran via `getCardById` DB fallback and logged `"chosen to move..."`, then queued `EventCharacterTargeted`.
- Next `stRunEvents` rebuilt `Theah` (`buildCity` omits `LOCATION_PERMANENTLY_HIDDEN`), so `EventCharacterTargeted` never reached cloned `Action_01172::handleEvent` → `resolveTargetedCharacter` never ran (no wound, no move, no `EventActionResolved`).

`_01124_RiskClone` (Ved'ma) had the exact same pay-time hide bug.

## Fix & Why
Ported the `PendingCleanup` + `EventActionResolved` pattern from `_01106_RiskClone` / `_04cd01_RiskClone` to both `_01154_RiskClone` and `_01124_RiskClone`:
- On `EventCardDiscardedFromHand` for `$this->Id`: set `$this->PendingCleanup = true; $this->IsUpdated = true;` and return. The clone stays in Discard so `buildCity()` includes it through all multi-step / `EventCharacterTargeted` / cancel windows.
- On `EventActionResolved` for `$this->ControllerId` when `$this->PendingCleanup` and `CHOSEN_ACTION` starts with `{$this->Id}_`:
  - `_01154_RiskClone`: permanently hide clone, restore original Risk to discard pile, unequip (if still attached) and send Corpse Speak to The Locker (if not already there).
  - `_01124_RiskClone`: permanently hide clone (`messageHidden = true` preserved per `2026-05-12-02`), send original Sorcery to The Locker.
- Removed the duplicate `createActionResolvedEvent` from both RiskClones — the cloned Risk's action (or cancel / `actHighDramaInHandActionCancelNoPerformer`) already emits `EventActionResolved`.

All four temporary RiskClone shells (`_01106_RiskClone`, `_01124_RiskClone`, `_01154_RiskClone`, `_04cd01_RiskClone`) now use the same `PendingCleanup` lifecycle.

## Tests
- `tests/regression/core/Action_01154_Test.php`: updated RiskClone tests for `PendingCleanup` / `EventActionResolved` / wrong `CHOSEN_ACTION`, plus added a Corpse Speak + Pull (`_01172`) regression test verifying wound + move (Bazaar → Forum) + cleanup.
- `tests/regression/core/Action_01124_Test.php`: added `_01124_RiskClone` `PendingCleanup` + `EventActionResolved` test.
- Full `php tests/run.php` passes.
