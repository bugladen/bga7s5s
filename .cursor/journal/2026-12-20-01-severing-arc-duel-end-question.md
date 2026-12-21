# Severing Arc (_04050) + duel ending after adversary destroyed mid-round

User report: Severing Arc in my dueling line. Opponent played a combat card, then activated a Technique in his round. Severing Arc wounded him to death and the duel ended immediately. Was that correct?

Findings (no code changed):
- Wound timing is right. Clause 1 fires on EventResolveTechnique (technique "performed"), which is during the actor's round before combat values commit. So the wound lands mid-round by design.
- Rulebook p.24-27: duel ends ONLY when no threat remains in any pool. A destroyed character does not end the duel by itself (Final Strike section). Destruction happens after combat cards resolve, so the dead actor's combat values (Thrust/Riposte bounce) still apply.
- stDuelResolveThreat (StatesTrait.php ~1930-2030): the actor's leftover pool is converted to wounds on the actor and discarded during his round, so his own leftover threat does NOT keep the duel alive. The both-dead clear only fires when both are dead; here the user is alive so nothing is zeroed on the user side.
- stDuelNextPlayer ends the duel only when both ending_* threat values are 0 and no pending threat. So: the duel ending is correct iff the opponent's combat card (plus any Technique Thrust) sent no threat to my pool. If it sent threat, the duel should have continued and that would be a bug.

Open: need the opponent's combat card Thrust value (after Riposte/Parry) to confirm which case happened. Not yet verified against a live replay.

## Follow-up: Legendary Reputation + Absent Adversary
Combat card was Legendary Reputation (`_01083`: R1/P1/T2).
- `stDuelResolveThreat` commits Combat Values via `rebuildDuelRoundEndingThreats()` → `DB::updateRoundWithCombatStats()` (`DB.php:584-590`).
- Because Severing Arc destroyed the actor during the Technique step (before Combat Values), `$actor` was already in the Locker (`$actor === null || $actor->Location !== $adversary->Location`), so `$adversaryAbsent = true` discarded Legendary Reputation's Riposte bounce and Thrust 2.
- Per Comprehensive Rulebook:
  - Round order (p.24-25): Technique/Maneuver → Combat Values (R/P/T) → Resolve Threat.
  - Wounds destroy immediately (p.9), so the actor is in the Locker before Combat Values.
  - Absent Adversary (p.27): "Participants in a duel must be at the same location together to 'send' threat to each other."
  - Final Strike (p.26) only keeps the duel going when destruction happens *after* Combat Values (during Resolve Threat).
- Conclusion: The behavior IS correct per the rulebook and our commit-at-Resolve-Threat bugfix.

WHY I did not change anything: the code matches the rulebook's "threat stays with the character; duel only ends on empty pools" model. Don't "fix" stDuelNextPlayer to end on destruction; the comment there explicitly records that as a previous wrong fix (Sept 2026).
