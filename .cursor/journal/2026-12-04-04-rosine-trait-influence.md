# Rosine (_01041 / _01041v2) Influence vs Action_03013 Sorcerer grant

## Bug
Rosine's +1 Influence while opposing a Sorcerer only listened to move / muster / destroy / recruit. Daniella `Action_03013` (and Reaction_03013a / Wilhelm / equip grants) call `addTrait`/`removeTrait` in place — client `traitAdded` notify only, no Theah event — so the aura never turned on/off.

## Fix
1. **`EventCharacterTraitAdded` / `EventCharacterTraitRemoved`** — LostBrute-style observer events (no EventHub case; cards handleEvent only).
2. **`Card::addTrait` / `removeTrait`** queue them. TraitAdded only when the trait was not already present (addTrait does not dedupe — without this, re-grants would double-fire auras). TraitRemoved only when an entry was actually unset.
3. **`_01041` / `_01041v2`** listen for Sorcerer trait events at their city location; count==1 / ==0 same as muster/recruit branches.
4. **`Action_03013::actDuelConsiderAdversarySorcerer`** calls `runEvents(skipTransitions=true)` after grant. WHY: duel hub self-loop never drained the queue, so TraitAdded + Rosine InfluenceModified would sit until some later drain.

## WHY not only wire Action_03013 → Rosine
A one-off callback couples them. Central trait events also fix Reaction_03013a, Wilhelm `Action_02013`, and Sorcerer-granting attachments when the host is already co-located with Rosine.

## Pitfall for tests
Do not `removeTrait('Sorcerer')` on a GenericCharacter whose `Traits` is only `['Sorcerer']`. Empty `ModifiedTraits` makes `hasTrait()` re-copy from `Traits` and restore the printed trait. Temporary grants (add then remove on a non-Sorcerer base) are the right fixture.

Also: any test that `addTrait`/`removeTrait`s as setup, then asserts `count(0, queuedEvents)`, must clear the queue first — TraitAdded/Removed stay queued. See `2026-12-06-02-trait-event-test-noise.md` (five suites patched).

## Tests
Card_01041 / Card_01041v2 trait add/remove/no-double; Action_03013 asserts TraitAdded queued + duel runEvents.
