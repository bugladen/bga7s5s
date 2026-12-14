# Fate's Silence (_04008) vs Astrid (_04cd04) — blanking audit

User asked whether `_04008` (Fate's Silence) text-box blanking works on `_04cd04` (Astrid de Martinez).

## Findings
- **`Action_04cd04` (Engage → uncontrol adjacent → move): WORKS.** `Action_04cd04 extends CharacterAction extends CardAction`; `CardAction::isAvailableToPlayer()` returns `false` when `$owner instanceof Character && $owner->abilitiesAreBlanked()`, and `Theah` / `Card` skip ability dispatch while blanked.
- **`En Garde — +1 Influence during opponent-initiated pressures`: BROKEN.** Implemented via `getInfluencePressureValue()` override on `_04cd04`. Fate's Silence only skips polymorphic `handleEvent` / `eventCheck` in `Theah` and gates ability objects (`CardAction`/`Maneuver`/`Technique`/`Card`). Neither `_04cd04::getInfluencePressureValue()` nor its callers in `UtilitiesTrait` (`pressureLocation` line 808 and city influence totals line 1496) check `$character->abilitiesAreBlanked()`. So Astrid still adds +1 Influence during opponent pressures while silenced.
- **`Negotiable`: N/A while equipped.** `Action_04008` only targets controlled opposing non-Leaders (`isNotControlledByPlayer`), so Astrid is already recruited before Silence can attach.

## Same gap elsewhere
The only other two `getInfluencePressureValue` overrides — `_01094` ('Padre' Aníbal) and `_01184` (Claude de la Roche) — also lack an `abilitiesAreBlanked()` guard. If we fix this later, guarding either in each override or centrally at the `UtilitiesTrait` pressure-value call sites (returning `$character->ModifiedInfluence` / `ModifiedCombat` / `ModifiedFinesse` when `$character->abilitiesAreBlanked()`) would cover all current and future pressure-value overrides in one place — though note `Card_04cd04_Test` calls `$astrid->getInfluencePressureValue(...)` directly, so guarding in the overrides (or both) is cleaner for unit tests.

## Resolution
User asked to add the guard to `_04cd04` and the other two cards (`_01094`, `_01184`).

Added `if ($this->abilitiesAreBlanked()) { return $value; }` right after `parent::getInfluencePressureValue(...)` in:
- `modules/php/cards/bas/_04cd04.php`
- `modules/php/cards/_7s5s/_01094.php`
- `modules/php/cards/_7s5s/_01184.php`

WHY in each override (instead of only in `UtilitiesTrait`): callers and unit tests call `$character->getInfluencePressureValue(...)` directly. Returning `$value` (from `parent::getInfluencePressureValue`) preserves `ModifiedInfluence` (including attachment modifiers) while suppressing only the printed text-box bonus.

Added Fate's Silence regression tests in `Card_04cd04_Test.php`, `Action_04cd04_Test.php`, `Card_01094_Test.php`, and `Card_01184_Test.php`. Ran full `php tests/run.php` — all passed.

## Full-codebase audit of remaining Fate's Silence gaps (non-Leader Characters)
User asked if other characters have passive abilities not interacting with Fate's Silence. Audited all ~140 Character/CityCharacter/Leader classes + all `instanceof _0*` framework hooks.

1. **Direct method overrides without `abilitiesAreBlanked()`:**
   - `_01010` Sarafina (`getNumberOfGambleCardsToReveal`)
   - `_02042` Ivy (`getNumberOfGambleCardsToReveal`)
   - `_01043` Uwe Zimmerman (`hasTrait`)
   - `_01092` Makepeace Botwighte (`getEquipDiscount`)
   - `_01180` Kaj Kousei (`getEquipDiscount`)
   - `_01197` Kalla Forsberg (`getEquipDiscount`)
   - `_04011` Hans Offenheim (`getParleyDiscount`)
   - `_03014` Kaspar Dietrich (`canBeWoundedByOpponentAbilities`)
   - `_03cd01` Penya (`canIntervene`)
   - `_01190` Sigurd Ulfsen (`canChallenge`, `addAttachment`/`removeAttachment` combat cap, + no `onAbilitiesBlanked`/`onAbilitiesUnblanked` to recalculate capped Combat)
   - `_01178` Carmella (`canChallenge`, `canIntervene` + `instanceof` in `ArgumentsTrait`, `FrameworkActionsTrait`, `Theah`, `Action_01036`)
   - `_01188` Vladislav (`canIntervene` + `instanceof` in `ArgumentsTrait`, `Theah`)

2. **External `instanceof` checks ignoring `abilitiesAreBlanked()`:**
   - `_01042` Terrell Brandt (`StatesTrait:2299` — attachments returned to hand at duel end)
   - `_01040` Rena Klingenhalter (`ArgumentsTrait:825`, `FrameworkActionsTrait:1771`, `Theah:2884` — engaged Weapon intervene + deferred self-engage; her +1 Combat aura IS blanked)
   - `_01186` Maryam Benu Pleroma (`StatesTrait:1101` — Defending Honor special-case cancel)
   - `_02003` Mourad (`Theah:2884` — engaged intervene validation)
   - `_02044` Solomonia & `_05Orel` Orel (`UtilitiesTrait:1462,1545` — UI standing Influence chips only; actual pressure resolution IS blanked)

3. **Stamped auras in `handleEvent` missing `onAbilitiesBlanked` / `onAbilitiesUnblanked`:**
   - `_01009` Cirilo Naucriparos (stamps `Brute` on Mercenaries)
   - `_04cd02` Jack Trades (stamps `CopiedTraits`)
   - `_04033` Iago Carlos de Soldano (stamps `Pirate`/`Scoundrel` in duel)

Intentionally not Silence-blankable: `canEnterApproachDeck()` on `_02032`, `_05Orel`, `_05Volk`, `_05Retainer`, `_05Steward`, `_05Timebomb` (structural deck rule).
Leaders (currently untargetable by `_04008`): `_01035`/`_01035v2` Kaspar, `_01062` Odette, `_01089` Soline, `_01006` Constanzo, `_05DabneyUS01` Valeri.

## Sweep implemented
User confirmed fixing all of them. Implemented:
- Direct overrides guarded with `abilitiesAreBlanked()`: `_01010`, `_02042`, `_01043`, `_01092`, `_01180`, `_01197`, `_04011`, `_03014`, `_03cd01`, `_01178`, `_01188`, `_01190`, `_01035`, `_01035v2`, plus `Card::getEquipDiscount` & `Card::getNumberOfGambleCardsToReveal`.
- Stamped auras (`onAbilitiesBlanked` / `onAbilitiesUnblanked` + defensive `handleEvent` guard):
  - `_01190` Sigurd: restores suppressed attachment Combat delta (`$uncapped - $capped`, preserving external debuffs/locks) on blank and re-caps to `$this->Combat` on unblank; `addAttachment`/`removeAttachment` skip capping while blanked.
  - `_01009` Cirilo: removes granted `Brute` (preserving printed `Brute` via `!in_array('Brute', $character->Traits, true)`) + queues `EventCharacterLostBrute` on blank; re-applies on unblank (skipping if `IsDying`).
  - `_04cd02` Jack Trades: clears `CopiedTraits` on blank; resyncs on unblank.
  - `_04033` Iago: clears `DuelTraitsApplied` traits on blank; restores on unblank if still `IN_DUEL` with challenger/defender marker.
  - `_01089` Soline: clears stamped `-1 Finesse` on blank.
- Framework `instanceof` hooks guarded with `!abilitiesAreBlanked()`:
  - `ArgumentsTrait` (`_01178`, `_01040`, `_01188`)
  - `FrameworkActionsTrait` (`_01178`, `_01062`, `_01040`)
  - `Theah` (`_01178`, `_02003`, `_01188`, `_01040`)
  - `StatesTrait` (`_01186` Defending Honor, `_01042` Terrell duel end)
  - `UtilitiesTrait` (`_02044`, `_01006`, `_05DabneyUS01`, `_05Orel` standing Influence labels)
- Added regression tests across 15 card suites + 4 framework suites. Full `php tests/run.php`: **6516 passed, 0 failed, 0 errors**.

## Future-card guidance added
User asked to make a note for future cards so passive abilities always support blanking:
- Created glob-scoped Cursor rule `.cursor/rules/passive-ability-blanking.mdc` (auto-loaded on `**/cards/**/*.php`, `**/modules/php/*.php`, `**/theah/Theah.php`) covering all 3 blanking surfaces (direct method overrides, stamped auras via `onAbilitiesBlanked`/`onAbilitiesUnblanked`, framework `instanceof` hooks), the `canEnterApproachDeck()` exception, and requiring a `FATES_SILENCE_CONDITION` regression test.
- Updated card-creation skills so scaffolds don't omit blanking:
  - `.claude/skills/create-character/pattern-a.md` & `checklist.md` (item 90)
  - `.claude/skills/create-city-character/pattern-f.md`, `pattern-g.md` (added `if ($this->abilitiesAreBlanked()) return $value;` to the exemplar snippet), & `checklist.md` (items 9 & 10)




