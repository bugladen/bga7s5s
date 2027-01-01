# Can you basic-Claim a location you already control?

## Ask
User: per the rules, can a player who already controls a location perform Claim on it again?

## Rules
Comprehensive rulebook Claim Action (High Drama, f.):
`City Action: Engage your performer • Pressure their location with Influence. If successful, claim this location. Unlimited.`

Printed gates: city performer, engage, Influence pressure. No "uncontrolled" / "you do not control" / "another player controls". Unlimited, so it can be used any number of times per Day.

Glossary: Claim = attempt to take control. Control can change during a Day. Dusk uncontrols everything. None of that adds a "not already yours" restriction.

Contrast: Indomitable Will (`_01130`) prints alone + uncontrolled because that card wants it. Basic Claim does not.

Playtest 5.9.3 had "may initiate a pressure only if it would succeed with no interference" — dropped from the published book. Do not import that.

## Why yes
The action is legal if its printed costs and conditions are met. Current controller is not one of those conditions. A successful re-claim leaves you as controller (already yours). A failed pressure has no printed unclaim; existing control stays until someone else claims, a card uncontrols it, or Dusk.

Why someone would do it: engage the performer; open a pressure window; trigger "After you claim" reactions (`_03041`, `_01016`) even when control does not change.

## Implementation note (not asked)
`characterCanBasicClaim` / `playerCanBasicClaim` ignore controller — city, en garde, not dashed Influence. `canLocationBeClaimedBy` is CanBeClaimed only (Indomitable Will / Leshiye). Molotov tests explicitly cover "you already control and re-claim". Matches the printed action.

Did not change code. Rules Q&A only.
