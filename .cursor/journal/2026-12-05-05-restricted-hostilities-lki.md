# Restricted Hostilities used printed Finesse after destroy (Joern → Valeri)

## Report
Valeri took 2 wounds instead of 3 from leftover threat after Joern's Finesse duel round. Joern had ModifiedFinesse 3 from an attachment; RH capped at printed 2 because Joern was dead. User: Last Known Information should be 3.

## Root causes
1. **`getDuelRoundOpponent` LKI was fragile**: when opponent was in locker/discard it blindly took *previous round's* `actor_serialized` (no `actor_id` match). Wrong person / stale path; round-1 fell back to ChallengeIssued only.
2. **Corpse wound overwrote LKI**: `EventCharacterWounded` hub always rewrote `actor_serialized` when the wounded card was the round actor. Destroy recreates printed Modified* (attachments gone). Mid-round lethal wound → good serialize (Finesse 3) → destroy → leftover BeingWounded on the *corpse* → hub serialized Finesse 2 over the good row. Next round's RH then read 2.
3. **`stDuelEndOfRound` trusted `$adversary` alone** for the RH cap — no explicit LKI restore like refuse RH (`stHighDramaChallengeActionResolution`).

## Fixes
- `UtilitiesTrait::getLastKnownDuelCharacter($id)` — most recent `duel_round.actor_serialized` for that `actor_id`, else ChallengeIssued snapshot.
- `Theah::getDuelRoundOpponent` uses that helper instead of "previous round actor".
- `EventHub` CharacterWounded: **skip** `actor_serialized` update when character is already in discard/locker (preserve in-play LKI).
- `stDuelEndOfRound`: if live adversary is gone, RH stat from `getLastKnownDuelCharacter` (refuse RH shape).
- Regression: `StatesTrait_DuelEnd_Test` — dead adversary Finesse 2 + LKI Finesse 3 → cap 3.
- Harness: `StatesTraitGame::getLastKnownDuelCharacter` → `lastKnownCharacters`.

## WHY not only fix serialize
Even with a good `actor_serialized`, blind previous-round lookup can miss the dead opponent (they weren't last round's actor). Helper by id is the rulebook shape.

## Feel
Classic destroy-recreate + leftover-on-corpse trap. UI could still show attachment-era Finesse while RH read the overwritten/printed corpse. Fixing both the write and the read.
