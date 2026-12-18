# Cesca del Rosso (`Reaction_01008`) — Full Sorcerer Card Pool Audit

Audited every `ISorcererAbility` implementation and every card with `Sorcerer` ability text across the card pool against `Reaction_01008` ("After Cesca performed a Sorcerer Ability, or one targeted a character at this location • Wound her. Cesca performs a copy of it, paying all costs.").

## Gaps Found & Fixed

1. **`Maneuver_01133`** (`_01133` Matushka's Efficiency — Core)
   - Missing from `isCopyable()` and `performReaction()`. Wired via `$copyManeuver = true` (same pattern as `Maneuver_04058`).
2. **`Action_01154`** (`_01154` — Core Attachment)
   - Bug: `stateFromAction()` emitted `EventSorcererAbilityPlayed` without `$performer->Id` (`performerId = 0`). Fixed to pass `$this->getOwningCharacter($game->theah)->Id`.
   - Excluded from `isCopyable()` because `Action_01154` engages Cesca as a cost before `EventSorcererAbilityPlayed` fires, so she cannot pay its Engage cost on the copy.
3. **`Action_02045`** (`_02045` — TAC Scheme)
   - Missing from `isCopyable()` and `performReaction()`. Added `public string $CopiedChosenLocation = ''` so hosting `Action_02045` on Cesca preserves the source scheme's `ChosenLocation`, and set `Game::CHOSEN_PERFORMER` in `Reaction_01008`'s `$copyAction` block.
4. **`Action_03029`** (`_03029` Hour of Blood — FAF Scheme)
   - Missing from `isCopyable()` and `performReaction()`. Added `public bool $IsCopy = false` so hosting on Cesca in the City bypasses `SchemeAction`'s `LOCATION_PLAYER_HOME` check.
5. **`Action_03032`** (`_03032` Bloody Entrance — FAF Risk)
   - Missing from `isCopyable()` and `performReaction()`. Wired via standard `$cardCopied = true` (`copyCard("03032")`).
6. **`Action_03060`** (`_03060` Matushka's Song — FAF Risk)
   - Missing from `isCopyable()` and `performReaction()`. Wired via standard `$cardCopied = true` (`copyCard("03060")`).
7. **`Reaction_04010`** (`_04010` Unravel the Thread — BAS Risk)
   - Missing from `isCopyable()` and `performReaction()`, AND `Game::UNRAVEL_THE_THREAD_CONTROLLER_ID` was a single player ID so copying did not stack `+1 Parry` to `+2 Parry`.
   - Added `Game::UNRAVEL_THE_THREAD_BONUSES` per-player count map in `Game.php`, `FakeGame.php`, `EventHub.php`, `StatesTrait.php`, and `Reaction_04010.php`. Added `Reaction_04010::beginCopy()` and wired `Reaction_01008` to invoke it.
8. **`Reaction_05Teapot`** (`_05Teapot` Tempest — CAD Risk)
   - Missing from `isCopyable()` and `performReaction()`. Reachable via BOTH Cesca-as-performer and target-at-Cesca's-location. Added `Reaction_05Teapot::beginCopy()` and wired `Reaction_01008` (validating Cesca is En Garde and opposing characters exist at her location).

## Explicitly Excluded / Unreachable (Documented)
- **Cannot be copied (card text):** `Action_01025` (Fate's Burden), `Action_01161` (Boon), `Action_04008` (Fate's Silence).
- **Pure no-op:** `Reaction_03012` (Subtle — changing an already-Influence challenge to Influence would wound Cesca for no effect).
- **Unreachable for Cesca:** Character-owned abilities that neither Cesca performs nor target a character (`Action_01069`, `Action_01124`, `Action_01201`, `Action_02002`, `Technique_02002`, `Reaction_02042`) and `Reaction_05SnowWhite` (`performerId = 0`, no target).
