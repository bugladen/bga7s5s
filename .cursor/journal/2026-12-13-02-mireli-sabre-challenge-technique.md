# Mireli Sabre challenge technique

## Ask
User: Does Mireli Saber offer its technique for challenges? Then: Fix it to allow the +1 Thrust on a Challenge. The Parry is not relevant.

## Before
`Technique_01128` hard-returned false when `!IN_DUEL`. No `EventGenerateChallengeThreat` handler. Regression asserted unavailable outside duel.

## Fix
1. **Availability**
   - In duel: Finesse ≥ 2 OR Combat ≥ 3 (unchanged), via duel actor.
   - Outside duel: only Combat ≥ 3 on equipped host. WHY: Parry does nothing for challenge threat; Finesse-only must stay off the challenge picker.
2. **Resolve**: `EventGenerateChallengeThreat` → +1 adversary threat when Combat ≥ 3. Ownership shape matches `Technique_PlusOneThrust` (null host after Stiletto falls back to actorId for Combat re-check). Parry stays duel-calc only.

## Tests
Flipped/replaced `'unavailable outside a duel'`; added challenge offer gates + threat assert/deny. `Technique_01128` + `Card_01128` 17 pass.

## Not done / watch
None for this ask. Live smoke: challenge with Combat ≥ 3 host wearing Sabre → technique listed → Accept threat +1.
