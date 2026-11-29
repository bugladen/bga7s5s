# Technique_02054 co-located adversary gate

## Ask
Eddie: Technique_02054 should only be available if the adversary is co-located.

## Why
Card text wounds "your adversary." Rulebook Absent Adversary: participants must share a location to affect each other in a duel. Prior `isAvailableToPlayer` only checked `IN_DUEL`, so after a flee the wound/Parry choice still showed — and the regression scene even put them at different locations while asserting available.

## Change
`Technique_02054::isAvailableToPlayer` — after duel check, require owning character and `getDuelRoundOpponent()` share `Location`.

## Tests
`Technique_02054_Test` scene defaults to co-located (Docks). Availability case also asserts Forum adversary → unavailable.

## Not changed
Resolve/wound path itself — only the offer gate. RangedAbilityPlayed still fires as before when chosen.
