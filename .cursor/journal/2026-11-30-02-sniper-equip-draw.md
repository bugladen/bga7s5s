# Eleanor (_05Sniper) drops Ranged fiction → equip draw Reaction

## Ask
Eddie: 05Sniper loses its always-on ability and gets a new reaction. Check card Text and update.

## Printed Text (already on card)
1. **Reaction:** After Eleanor equips a Ranged Weapon • Draw a card.  ← NEW
2. **Reaction:** When a challenge is issued at this location or an adjacent one • Wound the challenger or the challenged character.  ← kept
3. **Technique:** Gain Lethal.  ← kept

Always-on that went away: "While using your abilities, you may consider Eleanor equipped with a Ranged Weapon."

## What / Why
- Removed `_05Sniper::countsAsEquippedWithRangedWeapon` override. Character hook stays for a future fiction; Long Shot / Well-Equipped / Vantage Point still call the method (real guns only for Eleanor now).
- Added `Reaction_05Snipera` (Philip self-equip + Térence Draw/Pass + Weapon**and**Ranged gate like `countsAsEquippedWithRangedWeapon`).
- Renamed challenge wound `Reaction_05Sniper` → `Reaction_05Sniperb` (Wardog a/b dual-reaction naming; text order = a then b).
- Stale Eleanor-as-fiction WHYs cleaned on Character / Long Shot / Well-Equipped / Vantage Point.
- Skill docs + create-faction-attachment Excalibur ref updated so agents don't reinstate the fiction.

## Tests
`Card_05Sniper_Test` rewritten: fiction gone + Long Shot unavailable without gun; equip draw / melee / fake / other host; challenge wound + Gain Lethal unchanged. 8/8 pass.

## Follow-up rename (reverted)
Eddie asked bare/`a` then reverted: back to `Reaction_05Snipera` (equip draw) + `Reaction_05Sniperb` (challenge wound). Deleted bare `Reaction_05Sniper.php`.

## Follow-up (same day)
Well-Equipped `Action_01061` / `Maneuver_01061` still asserted Eleanor fiction — inverted in `2026-11-30-03-well-equipped-eleanor-fiction-tests.md`.

## Unfinished
None for this ask.

## Superseded (same day)
Eddie asked to spawn the uncommitted v4.3 work onto `_05Sniper43` and restore original `_05Sniper`. See `2026-11-30-04-sniper43-clone.md`. Transient `Reaction_05Snipera`/`b` became `Reaction_05Sniper43a`/`b`.
