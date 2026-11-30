# Well-Equipped (01061) Eleanor fiction tests

## Ask
Eddie: two regression tests failing.

## Cause
Yesterday's Eleanor (_05Sniper) v4 drop of `countsAsEquippedWithRangedWeapon` left stale positive fiction assertions in Well-Equipped suites:

- `Action_01061` — available / trigger engarde with bare Eleanor
- `Maneuver_01061` — draw with bare Eleanor as participant

Card_05Sniper_Test was updated; these cross-card suites were not.

## Fix
Inverted the three Eleanor cases to assert fiction is gone (still keep Eleanor as the subject — regression guard if someone reinstates the override). Generic unequipped / no-Weapon cases already covered the gate itself.

Full suite: 6298 passed.

## Reverted (same day)
`_05Sniper` restored to fiction-on; these inversions were checked back to HEAD when the v4.3 work moved to `_05Sniper43`. See `2026-11-30-04-sniper43-clone.md`.
