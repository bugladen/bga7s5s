# Hexenjagd Forced Home incorrectly ended duel with threat remaining

## Report
Player plays Hexenjagd as combat card → Forced moves participant Home engaged at EndOfRound → adversary still has threat in pool → duel ended anyway.

## Root cause
`stDuelNextPlayer` (added 2026-09-02, journal `2026-09-02-01-duel-adversary-not-present.md`) ended the duel when a living actor was no longer co-located with the adversary (or adversary gone), even when pool threat remained.

That contradicts Comprehensive Rulebook p.24–27 (confirmed yesterday in `2026-11-29-02-rulebook-reference.md`):
- Duel ends **only** when neither pool has threat
- Moving During a Duel takes the pool with the character; cannot escape existing threat
- Absent Adversary only discards *new* threat being sent
- Final Strike: destroyed adversary + remaining pool → continue

Hexenjagd Forced (`_01053` on `EventDuelEndOfRound`) is exactly the Kaspar/Soline shape: resolve leftover → move → other side still has threat → duel continues.

## Fix
1. **`StatesTrait::stDuelNextPlayer`** — removed location / adversary-gone early `endOfDuel`. Empty pools (+ no pending) is the only end gate.
2. **`DB::updateRoundWithCombatStats`** — `adversaryAbsent` now includes different Location (not just discard/locker), so next-round Riposte/Thrust to a Home-fled adversary is discarded per Absent Adversary.

WHY both: continuing alone without location-absent would let the next actor thrust onto the Hexenjagd Home character.

## Intentionally not changed
`stDuelEndOfRound` mid-round flee nullify of *existing* adversary pool — separate from Hexenjagd (Forced runs after location commit while still co-located). Nullifying existing pool on mid-round leave may also be wrong vs book ("cannot escape threat already in pool") but out of scope for this report; leave until someone hits Maneuver_01033-style mid-round flee with leftover adversary threat.

## Tests
`StatesTrait_DuelEnd_Test`: replaced flee/gone → end assertions with continue cases (Hexenjagd Home, split city, adversary left play). 30/30 green.

## Feel
Sept 2 "flee ends duel, leftover discarded with cleanup" was a design guess that fought Eddie's July Daniella "threat should remain" note and the printed rules. Book is clearer now that we have it as the rules source.
