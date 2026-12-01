# Mysta Technique — intervene left BlockedAdversaryCharacterId on Mourad

## Report
Sanjay challenged Mourad with Mysta's Technique. Cesca intervened. Cesca
gambled her first duel round. Should have been blocked ("adversary cannot
gamble during their next round").

## Root cause
Same Syrneth Hand / Burnished Cuirass shape from `2026-11-26-05`:
Challenge Resolve stores original CHOSEN_TARGET as `BlockedAdversaryCharacterId`
(Mourad). Intervene replaces the defender via `EventCharacterIntervened` without
`EventChallengeAccepted`. Technique_02037 never listened — Cesca's NewRound
never matched Mourad, so `AwaitingAdversaryRound` stayed true and eventCheck
never armed; even if it had, actorId Cesca ≠ Mourad.

## Fix
Retarget on `EventCharacterIntervened` when armed and `Blocked == oldTargetId`
→ set to `newTargetId`. Same Hulk/01204/01193 pattern.

## Siblings (finished Syrneth follow-up list)
Journal `2026-11-26-05` called these out as same risk; fixed in this pass:
- `Technique_01186` (Maryam — no Maneuvers)
- `Technique_02017` (Panzerhand — no Techniques)
- `Technique_01096` (Ratón — steal at EndOfRound)

WHY all four now: identical challenge-arm + actorId match; Eddie hit Mysta
via intervene, the others would fail the same way.

## Tests
02037: retarget + intervener NewRound activates + gamble blocked; unrelated
intervene leaves id. 02017 / 01186: retarget + block. 01096: retarget id.
