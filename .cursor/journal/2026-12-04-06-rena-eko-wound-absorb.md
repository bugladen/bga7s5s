# Rena reaction skipped on Eko leftover wounds

## Report
Duel Eko vs Ren: Eko took 3 leftover-threat wounds, died immediately, no Rena "Wound Rena instead" prompt. User theory: fatal wounds short-circuit "on wound" / BeingWounded reactions.

## Actual cause
Not a death short-circuit. Wound path is normal: `stDuelEndOfRound` → HIGH `EventCharacterBeingWounded` → reactions → hub queues `CharacterWounded` → Character applies wounds / may destroy.

`Reaction_05Gary` gated with `$victim->OwnerId != $owner->ControllerId`. Eko (`_01182`) is a CityCharacter. Recruit (`EventCharacterRecruited`) only writes `ControllerId`; city rows keep `OwnerId = 0`. So every recruited merc failed the gate — cancel never fired, wounds landed, lethal → destroy. From the table it looks like "death skipped the reaction."

## WHY ControllerId (revert of Oct 20 OwnerId gate)
Oct 20 journal (`2026-10-20-02-gary-wound-batch.md`) mapped an informal "characters you own" clarification onto `OwnerId` to exclude opponents and (deliberately) city mercs. Printed text is still "your character at this location." Same phrase elsewhere (Sawbones, Corncob, Bastion) means **control** via `getCharactersAtLocationByPlayerId` / `ControllerId`. OwnerId is the faction-deck / steal axis, not "your crew."

Fix: `ControllerId` match. Opponents still out. Recruited Eko offered. Faction characters you own but no longer control stay out (correct for "your").

## Not changed
Multi-wound accept still redirects only 1 onto Rena and re-queues remainder (Nov 24 singular "a wound"). Pass / stackEvent offer ordering unchanged.

## Tests
`Reaction_05Gary_Test`: replaced "control but OwnerId 0 → no offer" with "recruited city merc (Eko, OwnerId 0, 3 wounds) → held + offer". Opponent-at-location still no offer.
