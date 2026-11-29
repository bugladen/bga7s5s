# Reaction_05Cooper text change → Maneuver cost ignore

## Ask
Eddie: Reaction_05Cooper text changed; update the reaction to match.

## Old vs new
- **Old (implemented):** When an opponent's ability wounds Vissenta • Ignore that wound (cancel-first BeingWounded)
- **New (printed / `$this->Text` already):** When your participant at this location would activate a Maneuver, wound Vissenta • Ignore all costs

## Why this shape
- **"Would activate"** = pre-pay → `EventEnteringPayState` + `PAY_STATE_USE_MANEUVER_FROM_COMBAT_CARD` (stDuelGetManeuverFromCombatCardCost). **Not** `EventManeuverActivated` — that fires after pay.
- **Cost left of •** = wound Vissenta; **effect** = ignore all costs = full combat-card WealthCost via `getManeuverFromCombatCardDiscount` (01133 WillEngage shape, not Yevgeni's -1).
- **Offer gates:** your duel actor co-located with Vissenta; WealthCost > 0; stackEvent like Yevgeni so the prompt interrupts before pay UI.
- **Clear** IsActive on DuelEndOfRound only (Maneuver-scoped; no turn-end / ActionResolved — those are HD pay paths).
- Pass does not setUsed.

## Skill docs
Cooper was the canonical Character no-cost ignore-wound exemplar. Moved that pattern's refs to Cascade/Spaulders; added "Wound Owner • Ignore Maneuver costs" with Cooper as reference (SKILL / pattern-d / checklist 104b / references).

## Not touched (image may differ)
Card art PTv0.4.1 also shows Technique "Move a wound from Vissenta to your Red Hand • +1 [Parry?]" and Resolve/Influence that don't match PHP Text/stats. User asked only for the Reaction — left Technique + stats alone.

## Tests
`tests/regression/cad/Reaction_05Cooper_Test.php` — 11 pass.
