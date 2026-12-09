# Duel continue after adversary to Locker (rules Q)

User: at end of a combat round, if adversary took wounds → Locker, does the duel go another round? Compare rules, code, past sessions.

## Verdict
**Yes — if any threat remains in either pool.** Destroy / Locker does not end the duel.

## Rules (Comprehensive Rulebook)
- p.24–25 (~959–960, 1014–1016): duel ends **only** when neither pool has threat; EoR check is empty pools.
- p.26 Ending a Duel / Final Strike (~1022–1034): "entirely possible for a character to be destroyed during a duel and have the duel continue." Surviving side with leftover pool continues as normal.
- Last Known Information (~1163–1167): explicit example of destroy mid-duel then adversary still at risk next round (RH still applies).

Nuance on "end of round": leftover-threat wounds hit the **actor**, not the adversary. Adversary → Locker usually from mid-round Technique/Maneuver wounds (or they were actor on their prior round). Either way Final Strike applies.

## Code (matches)
- `stDuelNextPlayer`: only `endOfDuel` when both ending pools empty (+ no pending). Explicit WHY comment cites Final Strike / Hexenjagd; location/locker must NOT abort.
- `stDuelEndOfRound`: dead actor keeps adversary pool; only nullifies adversary pool on living split-location or both-dead. Actor leftover → wounds (HIGH) before EndOfRound movers.
- Tests in `StatesTrait_DuelEnd_Test`: continue when adversary left play / actor in locker / Hexenjagd Home / split city.

## Past sessions
- `2026-12-01-14-duel-continue-after-destroy`: Yevgeni Revision → Eko locker, Round 3 still ran — **valid**.
- `2026-11-29-03-hexenjagd-duel-end-threat`: fixed Sept-2 "flee/gone ends duel" bug; empty pools only gate.
- `2026-11-29-01-duel-ending-threat-wounds`: Ending Threat 0 after leftover convert is intentional so empty-pool detection works.

No code change requested — clarification only.

## Follow-up: exact wording (Locker vs location)

User asked if the book specifically says continue when adversary is **in the Locker**, and what it says about **different location**.

**Locker:** Ending a Duel / Final Strike never say “Locker.” They say **destroyed** + continue. Elsewhere destroyed characters are sent to The Locker, so Locker is the consequence of destroy, not a separately named duel-end exception. No sentence like “if the adversary is in The Locker, the duel continues.”

**Different location (p.27):**
- **Absent Adversary:** not same location when threat is *added* → discard that new threat. Must be same location to “send” threat.
- **Moving During a Duel:** pool is tied to the character; move takes the pool. Cannot escape threat already in pool — mitigate or take as wounds. Kaspar/Soline examples: flee after round → opponent’s Riposte/Thrust discarded; rejoin before combat values → threat lands.
- Duel end condition unchanged: empty pools only. Split location does not end the duel.

## Follow-up: "EoR + adversary in Locker → not co-located to receive?"

User's inference: adversary in Locker at end of round ⇒ not co-located ⇒ cannot receive threat.

**Half right on location, wrong on when Absent Adversary applies.**

- Locker ≠ city seat → not same location. For **Riposte/Thrust adds**, Absent Adversary discards *new* threat (code: `adversaryAbsent` includes discard/locker).
- End of round does **not** add threat to the adversary. Resolve Threat converts the **actor's** leftover pool → wounds on the actor. Co-location is irrelevant to that step.
- Existing pool threat is not discarded by Absent Adversary ("cannot escape threat already in their pool" / Final Strike continue).

Code caveat (known): `stDuelEndOfRound` nullifies *existing* adversary ending pool when living actor Location != adversary (locker counts). That is stricter than Absent Adversary wording; Hexenjagd journal already flagged it as possible book divergence.

## Follow-up: when does code send threat?

User: "Currently we send threat as it occurs — combat card, then maneuver, then technique — correct?"

**Yes (hub order, not a single Combat Values step).**

- `duelChooseAction` lets the player pick combat card / technique / maneuver in any order.
- Each piece immediately calls `DB::updateRoundWithCombatStats` via:
  - combat → `EventDuelCalculateCombatCardStats` (`stApplyCombatCardStats`) — **incremental** on current `ending_*`
  - technique → after `ResolveTechnique`, `EventDuelCalculateTechniqueValues` — **rebuild** from `starting_*` + sum combat/maneuver/technique RPT
  - maneuver → after `ResolveManeuver`, `EventDuelCalculateManeuverValues` — same rebuild
- `adversaryAbsent` is checked **at each** of those writes. So if combat card lands first, then a Maneuver wounds adversary to Locker, the combat-card Riposte/Thrust already stuck. Book order is Technique/Maneuver *then* Combat Values as one RPT pass — destroy-before-values would discard the send. This is the likely "sending incorrectly" issue.
