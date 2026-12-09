# DUEL_RESOLVE_THREAT — visual vs committed threat

## Ask
Separate mid-round duel-table threat (visual) from rules commit (Absent Adversary), without breaking in-flight BGA tables. Prefer a dedicated Resolve Threat game state.

## Done
- `States::DUEL_RESOLVE_THREAT = 5285` (new id, not renumber of 529)
- `doneWithRound` → RESOLVE_THREAT → END_OF_ROUND
- `stDuelResolveThreat`: rebuildDuelRoundEndingThreats (live Absent) → both-dead clear only → commit notify if projection differs → leftover→wounds (HIGH)
- `stDuelEndOfRound`: EventDuelEndOfRound + per-round globals only
- Harness: duel_round JOIN + `col = col + N` DbQuery for rebuild
- Tests updated/added in StatesTrait_DuelEnd_Test; full suite 6487 green

## WHY this shape
Mid-round incremental ending_* stays for UX. Book wants Combat Values after Tech/Maneuver with Absent checked when adding threat. Destroy can race after Calculate; old EoR used last-known Location so locker often missed — combat Riposte/Thrust carried. Commit at Resolve Threat with live absent fixes carry without forcing hub order.

## WHY not wipe living split / locker adversary pools
Absent only discards *new* Riposte/Thrust. Wiping would clear starting_* carry vs Final Strike / “cannot escape.” Both-dead still clears adversary pool so empty-pool end can fire.

## WHY commit notify uses mode combat + statsAddedToExistingCombatCard
Existing client handler updates ending chips; 0 RPT deltas; no new notif name for old clients.
