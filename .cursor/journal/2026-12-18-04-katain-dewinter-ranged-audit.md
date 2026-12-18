# Katain DeWinter (`Reaction_02011`) — Full Ranged Card Pool Audit

Audited every card with the `Ranged` trait in `modules/php/cards/` (11 cards, 15 abilities) and confirmed no card dynamically adds the `Ranged` trait via `addTrait`.

## Card Pool Inventory (11 Ranged cards, 15 abilities)

### Missing from `Reaction_02011` (4 abilities across 3 cards)
None of these implement `IRangedAbility`, emit `EventRangedAbilityPlayed`, or appear in `Reaction_02011::performReaction`:
1. **`_02054` Concealed Flintlock — `Maneuver_02054`** (TAC)
   - Text: *"Maneuver: Equip this card to your participant from your dueling line. If they have 1[Combat] or less, draw a card."*
   - Note: `Technique_02054` IS wired, but `Maneuver_02054` is not. Copying the equip is a no-op (and `getOwningAttachment()` returns `null` when hosted on Katain, so a naive copy would crash!), but if Katain's Combat is ≤1, copying the draw-a-card effect IS meaningful. Needs `$this->IsEffectsOnlyCopy` guard to skip equip and still run the Combat ≤1 draw.
2. **`_03064` Harpoon — `Technique_03064`** (FAF)
   - Text: *"Gambling Technique: Engage this card • The adversary has -1[Finesse], cannot be swapped, and cannot move for the remainder of the duel."*
   - Note: `Technique_03064` already checks `!$this->IsEffectsOnlyCopy` for the Engage cost, so skipping cost is ready.
   - **Hidden trap:** `clearHarpoon()` checks `$character->hasCondition(Game::HARPOON_CONDITION)` and removes it on the first copy's `EventDuelEnd`, which would cause the second copy's `clearHarpoon()` to skip restoring the second `-1 Finesse` (permanently stranding `-1 Finesse` on the adversary)! Needs stack/count tracking or independent Finesse restoration per copy.
3. **`_05Wardog` Smuggled Long Rifle — `Reaction_05Wardoga`** (CAD)
   - Text: *"Covert Reaction: After an enemy moves to an adjacent City location • Wound them."*
   - Not wired. Needs `IRangedAbility`, `EventRangedAbilityPlayed` emission (with `performerId = $owningCharacter->Id`, `targetId = $enemy->Id`, `targetLocation = $enemy->Location`), and a copy path on `Reaction_02011` that wounds `$this->sourceTargetId` (checking the enemy wasn't already destroyed by the first wound).
4. **`_05Wardog` Smuggled Long Rifle — `Reaction_05Wardogb`** (CAD)
   - Text: *"Covert Reaction: When a pressure occurs at an adjacent City location • Add +1 to your total for that pressure."*
   - Not wired. **Hidden trap:** `UtilitiesTrait.php` (`pressureLocation()`) checks a single boolean flag `Game::WARDOG_PRESSURE_TYPE` + single `Game::WARDOG_PLAYER_ID` and adds `+1` once. Copying it will NOT stack to `+2` unless changed to a per-player bonus map/counter!

### Wired in `Reaction_02011` (11 abilities across 9 cards) — Bugs & Edge Cases Found
- **`_04020` Vantage Point (`Reaction_04020`)** — 3 bugs:
  1. **Pressure `-1` does not stack:** `UtilitiesTrait.php:903` checks a single boolean flag `Game::VANTAGE_POINT_PRESSURE_TYPE` + single `Game::VANTAGE_POINT_PLAYER_ID`. Copying Vantage Point onto the same opponent still only subtracts `-1` instead of `-2`, and targeting a different opponent in 3+ player overwrites the first opponent's `-1`.
  2. **Performer hardcoded to `$performers[0]`:** `Reaction_04020.php:127` sets `$this->performerId = $performers[0]->Id` without letting the player choose. If another En Garde Ranged-equipped character precedes Katain, `EventRangedAbilityPlayed` fires with the wrong `performerId` and Katain never gets his Reaction window.
  3. **Zero-target soft-lock on copy:** If the first Vantage Point destroys the only opposing character at the pressured location, `beginPostPayFlow()` enters `chooseOpponent` with 0 buttons.
- **Zero-target soft-locks on copied targeting Actions (`Action_01049`, `Action_01055`, `Action_01156`):**
  - `Reaction_02011::handleEvent` never checks whether valid targets still remain before offering the copy, and `State_highDramaPhase01049`, `State_highDramaPhase01055`, and `State_highDramaPhase01156_2` have no Pass/Cancel escape.
  - E.g. if `Action_01055` moves the only opposing character out of Katain's location, or `Action_01049`/`Action_01156` destroys the only valid target, accepting Katain's copy enters a character-picker with 0 valid targets and soft-locks.
- **Clean / working as expected:**
  - `Technique_01049` (Polished Flintlock Technique)
  - `Maneuver_01055` (Last Word Maneuver)
  - `Maneuver_01057` (Precision Maneuver)
  - `Technique_01157` (Throwing Knife Technique)
  - `Action_01191` (Duckfoot Pistol Action)
  - `Technique_02054` (Concealed Flintlock Technique — works on both Duel and Challenge)
  - `Technique_04017` (Jägerarmbrust Technique — works on Duel, Accepted Challenge, and Refused Challenge)

## Implementation Completed
- Wired all 4 missing abilities (`Maneuver_02054`, `Technique_03064`, `Reaction_05Wardoga`, `Reaction_05Wardogb`) with `IRangedAbility`, `EventRangedAbilityPlayed`, and `Reaction_02011` copy paths.
- Fixed `Technique_03064::clearHarpoon()` to restore `+1 Finesse` per active instance and only strip `HARPOON_CONDITION` once no other active `Technique_03064` targets that character (using `$theah->getAllCards()`).
- Added stackable `Game::VANTAGE_POINT_PENALTIES` and `Game::WARDOG_BONUSES` maps (retaining legacy single-player globals for compatibility), applied in `UtilitiesTrait::pressureLocation()` and cleared in `StatesTrait.php` (`stNextPlayer`).
- Updated `Reaction_04020` to prompt `choosePerformer` when >1 En Garde Ranged performers qualify (so Katain can be chosen instead of hardcoding `$performers[0]`) and guarded `beginOpponentChoice` / `beginCharacterChoice` against 0 targets.
- Added `Reaction_02011::canCopyAbility()` zero-target guards for `Action_01049`, `Action_01055`, `Action_01156`, `Reaction_04020`, and `Reaction_05Wardoga` to prevent empty-picker soft-locks.
- Added regression tests across `Reaction_02011_Test`, `Reaction_04020_Test`, `Maneuver_02054_Test`, `Technique_03064_Test`, `Card_05Wardog_Test`, and `UtilitiesTrait_Pressure_Test`.
- Full suite: **6580 passed, 0 failed, 0 errors**.

## Future-card documentation
- Added `.cursor/rules/ranged-katain-compatibility.mdc` (glob-scoped to `**/cards/**/*.php`) with the Katain DeWinter (`Reaction_02011`) `Ranged` card compatibility checklist (`IRangedAbility`, `EventRangedAbilityPlayed`, `Reaction_02011` allow-list + `canCopyAbility()`, `$IsEffectsOnlyCopy` cost skipping & `Character` owner safety, stackable pressure globals, multi-instance condition cleanup, and regression tests).
- Cross-referenced it in `.claude/skills/create-risk/wiring.md`, `.claude/skills/create-faction-attachment/wiring.md`, and `.claude/skills/create-city-attachment/wiring.md`.
