# Henry / Thomas Duelist Maneuver swap

## Ask
Eddie: Maneuver_05Henry has changed → update from card Text.
Follow-up: Conversely Maneuver_05Thomas has also changed → same.

## What / Why
Printed effects swapped between the two Recruit Brutes:

| Card | Name | Maneuver |
|---|---|---|
| `_05Henry` | Carlo | **+1 [Parry]. Put Carlo into play…** |
| `_05Thomas` | Danno (was Bruno) | **Wound the adversary. Put Danno into play…** |

`Maneuver_05Henry` was still wounding; flipped to Thomas/PlusOneParry shape (Calculate +1 Parry + Resolve muster).

`Maneuver_05Thomas` was still +1 Parry / Bruno; flipped to former Henry wound+muster shape, Name/comments → Danno. Also fixed leftover `Bruno cannot…` UserExceptions / WHY on `_05Thomas`.

Skill docs (`pattern-e`, SKILL shape table, checklist 108, references) updated so agents don't re-swap them.

## Not touched
Test comments still say "Bruno" in Reaction_01014 etc. — variable/comment fiction only, no Name assertion. Stats/Traits already matched Text on both cards.

## Unfinished
No dedicated Maneuver_05Henry / Maneuver_05Thomas regression suites.
