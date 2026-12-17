# Mysta Reaction_02037 — location gate

## Ask
Eddie: challenge at The Forums; character with Mysta equipped at the Bazaar; Mysta's Reaction offered incorrectly.

## Root cause / WHY
`Reaction_02037` listened to any opposing `EventChallengeIssued` and built eligible hosts from **`$challenger->Location`**. Printed text is "Equip this card to your character **at this location**" — "this location" is Mysta's site (attachment Location synced with host), not a citywide teleport to wherever a challenge happens.

Scenario that false-fired: Mysta on host at Bazaar + ally at Forums + opposing challenge at Forums → ally looked eligible → offer queued.

## Fix
- Gate offer: `$challenger->Location !== $mysta->Location` → no transition.
- Buttons / perform validate against `$mysta->Location` (same site as the challenge once gated).
- Regression: `does not offer when the challenge is at a different location` (Bazaar host / Forums ally+challenger).

## Not changed
Same-location re-equip among other friendly characters still works. Hand / unattached gates unchanged (2026-08-31 / 2026-12-12).
