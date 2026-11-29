# Duel Ending Threat + wounds_taken (investigation)

User bug report: Round 1 duel table Ending Threat for Prima Rosa shows 0 with Wounds 1; log projected 4→1 then "1 Threat was left over" wound. Ask: should Ending be 1?

Also: Syrneth Hand mid-round wound on Prima (equipped performer) + leftover threat wound.

## Verdict
**Not a bug.** Ending Threat **0** is correct. Wounds column **1** is correct for leftover projection.

## Round 1 reconstruction (from log + table)
- Actor = Prima Rosa (gregfilip / defending character); adversary = Cesca
- Start: Cesca 0, Prima 4
- Proper Drama Riposte 2 + Maneuver +1 Riposte → Cesca 3, Prima 1 (matches log "4 to 1")
- Syrneth Hand Technique: wound equipped performer (Prima) — board wound, **not** `wounds_taken`
- End of round: leftover 1 → wound Prima; actor pool zeroed → Ending Prima **0**, Cesca **3** carries
- Round 2 start Cesca 3 / Prima 0 matches

## Findings (canonical DB behavior)

### Ending Threat after stDuelEndOfRound
`stDuelEndOfRound` (StatesTrait ~1990) **intentionally zeros** the actor's `ending_*_threat` (and lethal flag) **before** queuing leftover→wounds. Test asserts `pool reset` → 0. Adversary pool left alone (unless location-nullified).

WHY 0: `stDuelNextPlayer` ends the duel when both ending pools are empty. Leaving leftover as 1 would keep the duel alive after conversion.

Live UI caveat: that zero is a bare `DbQuery` — **no** `updateRoundThreats` notify. Clients keep the last combat-stats chip until reload/rebuild. Canonical persisted value is still 0.

### wounds_taken is leftover-threat projection, not wound ledger
`DB::updateRoundWithCombatStats` sets `wounds_taken = actor's ending threat` after R/P/T. Mid-round technique wounds land on `Character::$Wounds` only — EventHub CharacterWounded does **not** bump `wounds_taken`.

So: Ending 0 + Wounds 1 = leftover converted. Character chip can be 2 (Hand + leftover).

### Technique_01204 / Syrneth Hand
Card text: "Wound the equipped performer • … -2 Parry". Wounds host, not adversary. Deferred -2 shows on Round 2 technique column ("Syrneth Hand: -2 Parry to combat card") — matches table.

## Why not "fix" Ending to 1
Would break empty-pool duel-end detection. Mid-round wounds into `wounds_taken` would change Maneuver_01107 / Second Wind / UI semantics.

## Unrelated observation (not this report)
Image description said Round 1 Actor portrait = Cesca; numbers+log say Prima acted. Worth a glance at actor-chip rendering if reporter also confused who acted — but threat math is consistent with Prima as actor.
