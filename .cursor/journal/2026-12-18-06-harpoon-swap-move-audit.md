# Harpoon (`_03064`) — Swap & Move Card Pool Audit

Audited every card in the pool that can swap a duel participant or move a character during a duel against `Game::HARPOON_CONDITION` ("cannot be swapped, and cannot move for the remainder of the duel").

## Already Correct
- **Central gates:** `Theah::swapParticipantsInDuel` (throws before DB mutate), `Character::eventCheckCore` (throws on `EventCardMoving` unless `unstoppable`).
- **Swap cards (all 4):** `Technique_01063Swap` (Bastien), `Technique_03013` (Daniella), `Maneuver_03069a`/`Maneuver_03069b` (Hop on Board — `b` skips swap & keeps +1 Riposte), `Reaction_05BoyBand` (hidden + pre-pay check).
- **Single-target duel move Techniques/Maneuvers (4):** `Technique_01036`, `Maneuver_01033`, `Maneuver_01059`, `Maneuver_01164` (all have activate-time Harpoon + Shackles `eventCheck`).
- **Other duel-reachable move cards:** `_01085` (Porté Travel — wounds Sorcerer & discards threat under "do as much as possible"; move dropped by `queueEvent` without false log), `Reaction_01037` (Edeline — fires on `EventDuelEnd` after Harpoon clears), `Reaction_01173` (Sea Legs — requires the character to have already moved), `Reaction_05Teapot` (already probes `EventCardMoving` via `eventCheck` before pay).

## Critical Bugs Found & Fixed
1. **`Technique_03025b`** (`_03025` Angeline Dèmone — "Move both participants to any City location")
   - **WHY critical:** No activate-time gate. `actFromTechniqueWithIds` queued `$moveAdversary` and `$moveActor` separately; `Theah::queueEvent` catches `UserException` per-event, so it dropped only the Harpooned participant's move while moving the un-Harpooned participant — splitting the duel across two locations!
   - **Fix:** Added activate-time `eventCheck` on `EventTechniqueActivated` checking BOTH actor and adversary for `HARPOON_CONDITION` / `SHACKLES_CONDITION`, plus `eventCheck` on both `EventCardMoving` objects before queueing either.
2. **`Maneuver_01133`** (`_01133` Matushka's Efficiency — "Move both participants to an adjacent location")
   - **WHY critical:** Exact same duel-splitting bug as `Technique_03025b`.
   - **Fix:** Added activate-time `eventCheck` on `EventManeuverActivated` checking BOTH actor and adversary for `HARPOON_CONDITION` / `SHACKLES_CONDITION`, plus `eventCheck` on both moves before queueing Sorcerer/move events.

## Pure-Move Reaction Bugs Found & Fixed
3. **`Reaction_01066`** (Horatio), **`Reaction_03016b`** (Ise), **`Reaction_03040`** (Soline), **`Reaction_05Volk`** (Volk)
   - **WHY:** Pure-move reactions triggered on `EventCardMoved` during a duel (e.g. when the adversary flees) still offered moving a Harpooned/Shackled character, logged a false move message, and consumed `setUsed(true)` before `queueEvent` dropped the move.
   - **Fix:** Filtered Harpooned/Shackled characters out of the trigger/eligible-movers gate AND added `$game->theah->eventCheck($moveEvent)` in `performReaction` before notifying/`setUsed(true)`.
4. **`Reaction_01014`** (Vittoria)
   - **WHY:** After redirecting to a Thug, `beginMoveHomePhase()` offered a dead Move Home prompt when Vittoria was Harpooned/Shackled. Nested inside `if ($thugWasTargeted)` (note: `Reaction_01014_Test` asserts `if ($thugWasTargeted)` literally in source).

## Multi-Effect / Forced Log Accuracy Fixes ("Do as much as possible")
5. **`Technique_03039`** (Íñigo), **`_01053`** (Hexenjagd), **`_01169`** (Not Today), **`Reaction_03019`** (Kaiser Schnurrbart), **`Reaction_01137`** (Predatory Pursuit)
   - **WHY:** Non-move effects (discard/En Garde, wound, engage opponent, wound enemy) must still resolve per Comprehensive Rulebook p. 21 ("Do as much as possible"), and the move was already blocked by `Character::eventCheckCore` — but these 5 logged misleading `"moved Home"` / `"moves ..."` / `"follows ..."` notifications right before `queueEvent` dropped the move. Checked `HARPOON_CONDITION` / `SHACKLES_CONDITION` so the log accurately reflects that the move did not happen while preserving all other effects.

## Guardrails Added for Future Cards
- Created `.cursor/rules/harpoon-swap-move-compatibility.mdc` (`globs: ["**/cards/**/*.php"]`) matching `sorcerer-cesca-compatibility.mdc` and `ranged-katain-compatibility.mdc`.
- Added concise cross-references in `.claude/skills/create-character/wiring.md`, `.claude/skills/create-risk/wiring.md`, and `.claude/skills/create-faction-attachment/wiring.md`.
