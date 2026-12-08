# Reaction_05Sniper43b → Covert

## Ask
Eddie: 05Sniper text changed; update Reaction_05Sniper43b.

## What changed on the print
`_05Sniper43` Text already says **Covert Reaction** (challenge here/adjacent → wound challenger or challenged). Card art PTv0.4.3 reminder: Covert Abilities only at uncontrolled City locations. Reaction_05Sniper43b still behaved like a normal Reaction (offered from Home, no uncontrolled gate).

## Plan
Gate like Molotovb / Quack / Seadog: `cardInCity` + `!getCityLocation()->isControlled()` on offer and again on resolve. Drop the Home-in-range offer path from tests (Covert can't fire from Home). Adjacent challenge range stays; Covert gates Eleanor's seat, not the challenge site.

## Done
- `Reaction_05Sniper43b`: `isCovertSite()` offer + resolve; Name prefixed `Covert:`; Home-range WHY comment rewritten (Covert keeps her in City).
- `Card_05Sniper43_Test`: Home no longer offers; claimed seat denied; explicit `setLocationController(..., 0)` on happy paths.
- Suite 8/8 green.

## WHY resolve recheck
Same as Molotovb — claim can flip mid-reaction; finishing the wound after the site becomes controlled would cheat Covert.

## Not touched
`_05Sniper` (v4 fiction print) stays non-Covert. `_05Sniper43` Text already said Covert Reaction.
