# Duel Riposte/Parry/Thrust vs Technique/Maneuver wound ordering audit

Deep investigation into whether the code correctly handles Absent Adversary
semantics when a Technique or Maneuver destroys the adversary mid-round.

## Rulebook order (p.26–27)
1. Play Combat Card
2. Activate and resolve up to one Technique and/or one Maneuver (any order)
3. **Combat Values** — Riposte → Parry → Thrust (single pass)
4. Resolve Threat

The book says Combat Values is a single step AFTER technique/maneuver resolve.
So if technique destroy the adversary, the subsequent Combat Values step would
see the adversary absent and discard Riposte/Thrust sends.

## Code order (what actually happens)
Hub enforces combat card FIRST (`argsChooseDuelAction` requires combatCardsCount > 0
for technique/maneuver — ArgumentsTrait.php:981). Then player picks technique
and/or maneuver from hub in any order.

Each piece queues: Activate → Resolve → Calculate.

Three modes in `DB::updateRoundWithCombatStats` (DB.php:561):
- `combat`: **incremental** — reads current `ending_*`, applies event R/P/T
- `technique`: **rebuild** — starts from `starting_*`, sums ALL columns (combat+maneuver+technique+event)
- `maneuver`: **rebuild** — same rebuild pattern

ALL three modes re-check `adversaryAbsent` live (DB.php:587–590):
```php
$adversaryAbsent = $adversary === null
    || $this->game->characterIsInDiscardOrLocker($adversary)
    || $actor === null
    || $actor->Location !== $adversary->Location;
```

## WHY the rebuild is the saving grace

Scenario: Combat card played (R=2 sent to adversary), then Technique wounds
adversary to Locker.

1. `stApplyCombatCardStats` → mode="combat" incremental → adversary present →
   `ending_defender += 2`. **Temporarily incorrect.**
2. `actDuelTechniqueChosen` → Activate → Resolve (adversary to Locker) →
   DuelCalculateTechniqueValues → mode="technique" rebuild:
   - Starts from `starting_*` (not current ending_*)
   - Sums `combat_riposte(2) + technique_riposte(0) = 2`
   - Checks `adversaryAbsent` → **TRUE** (locker)
   - Riposte reduces actor pool by 2 but does NOT send to adversary
   - **Final ending_defender = starting_defender + 0 (not +2)**

The rebuild recalculates everything from scratch with the CURRENT adversary
location. This matches the rulebook's intended behavior: Combat Values are
effectively recalculated after the destroy.

## All scenarios verified

| Order | Scenario | Result |
|-------|----------|--------|
| CC → Technique (wound) | Technique rebuild corrects CC application | ✓ |
| CC → Maneuver (wound) | Maneuver rebuild corrects CC application | ✓ |
| CC → Technique (wound) → Maneuver | Last rebuild wins (maneuver), all correct | ✓ |
| CC → no T/M → Done | Combat incremental stands. stDuelEndOfRound nullifies adversary pool if split-location (StatesTrait.php:1954) | ✓ |
| CC → reaction wounds adversary → no T/M | Same: stDuelEndOfRound safety net | ✓ |
| CC played LAST | Cannot happen (hub requires CC first for T/M) | N/A |

## stDuelEndOfRound safety net (StatesTrait.php:1954)
Even without rebuild, end-of-round nullifies adversary pool when
`actor->Location != adversary->Location && !$actorIsDead`. Since Locker ≠
city seat, this catches any residual incorrect threat.

## Gap: intermediate UI notifications
Combat card stats notification says "Defender threat goes from 0 to 2".
Then technique rebuild notification says "Starting threat: 0 → ending: 0".
Both reach the client. The final DB state is correct but the player sees
contradictory messages. This is cosmetic, not a game state bug.

## No existing tests cover this interaction
- `StatesTrait_DuelEnd_Test`: tests adversary-in-locker during stDuelEndOfRound
- `EventDuelCalculateCombatCardStats_Test`: tests remove* debt arithmetic
- `FrameworkActions_Duel_Test`: tests technique/maneuver event queuing
- **Missing**: adversary destroyed by technique/maneuver → rebuild discards R/P/T

## Verdict
**Not a game-state bug.** The rebuild mechanism already implements correct
Absent Adversary semantics. The code order differs from the rulebook
(combat values applied first, then corrected by rebuild) but the **final DB
state** matches what a single-pass "Combat Values after resolve" would produce.

The only improvement would be:
1. Add test coverage for the rebuild correction scenario
2. Optionally suppress the intermediate combat card notification's threat
   projection if a rebuild will follow (cosmetic)
