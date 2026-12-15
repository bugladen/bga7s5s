# Maneuver Cost Requirements — Research Notes

## Why This Research

Understanding the full flow of how duel Maneuver costs are calculated, discounted, and
gated, plus any existing "ignore all costs" / waive patterns. This knowledge is needed
for future card implementations that modify maneuver economics.

## Architecture Summary

### The Two-Layer System

Maneuver "costs" have two separate layers:

1. **Availability gates** — `isAvailableToPlayer()` on each `Maneuver` subclass. These
   are hard prerequisites (trait checks, board-state checks). If false, the Maneuver
   simply doesn't appear as an option. NOT waivable by discounts.

2. **Wealth cost** — `$card->WealthCost` on the **owning Risk/Card** (not on the
   Maneuver itself). This is the hand-card payment. Discountable via
   `getManeuverFromCombatCardDiscount()`.

### State Machine Flow

```
DUEL_CHOOSE_ACTION (hub) → argsDuelChooseAction
    ↓ (player clicks "Maneuver")
DUEL_USE_MANEUVER_FROM_COMBAT_CARD → argsDuelUseManeuverFromCombatCard
    ↓ actDuelUseManeuverFromCombatCard → stores CHOSEN_MANEUVER
DUEL_GET_MANEUVER_FROM_COMBAT_CARD_COST (game)
    ↓ stDuelGetManeuverFromCombatCardCost → sets CHOSEN_CARD_COST = card.WealthCost
      fires EventEnteringPayState(PAY_STATE_USE_MANEUVER_FROM_COMBAT_CARD)
    ↓ COST_EVENTS hub → reactions can fire here (Cooper41, etc.)
DUEL_PAY_FOR_MANEUVER_FROM_COMBAT_CARD (activeplayer)
    ↓ argsDuelPayForManeuverFromCombatCard → reads CHOSEN_CARD_COST, DISCOUNT
    ↓ actDuelPayForManeuverFromCombatCard → validates payment
DUEL_RESOLVE_MANEUVER (game)
    ↓ stResolveManeuverFromCombatCard → fires ManeuverActivated, ResolveManeuver,
      DuelCalculateManeuverValues events
```

### Key Globals

- `DUEL_PENDING_MANEUVER_CARD` — id of the combat card whose Maneuver is offered
- `CHOSEN_MANEUVER` — id of the specific Maneuver the player picked
- `DUEL_MANUEVER_ID` — committed maneuver id after payment
- `CHOSEN_CARD_COST` — the card's WealthCost, set in stDuelGetManeuverFromCombatCardCost
- `DISCOUNT` — calculated by calculateInHandPayDiscount → getManeuverFromCombatCardDiscount

### Discount Calculation Chain

```
Theah::calculateInHandPayDiscount(PAY_STATE_USE_MANEUVER_FROM_COMBAT_CARD)
  → Theah::getManeuverFromCombatCardDiscount($combatCard)
    → foreach card in $this->cards:
        Card::getManeuverFromCombatCardDiscount($theah, $combatCard, &$explanations)
          → sums from all Reactions on the card
          → sums from all Maneuvers on the card
```

Both Reactions and Maneuvers can contribute discounts through the same polymorphic method.

## Cards That Modify Maneuver Costs

### Self-Discounting Maneuvers (printed -1 cost conditions)

| Card | Maneuver Class | Condition | Discount |
|------|---------------|-----------|----------|
| _01079 | Maneuver_01079 | Participant has higher Finesse than adversary | -1 |
| _01054 | Maneuver_01054 | Participant equipped with Eisenfaust attachment | -1 |
| _01084 | Maneuver_01084 | Adversary is engaged | -1 |
| _01086 | Maneuver_01086 | Adversary is a Mercenary | -1 |
| _03036 | Maneuver_03036 | Participant has more Finesse than adversary | -1 |
| _03048 | Maneuver_03048 | Card was gambled | -1 |
| _04007a | Maneuver_04007a | Adversary has more wounds than participant | -1 |
| _04030 | Maneuver_04030 | Actor is Merchant or Scoundrel | -1 |
| _05Montoya | Maneuver_05Montoya | Not first player (Lorenzo override respected) | -1 |

### "Ignore All Costs" Reactions

| Card | Reaction Class | Mechanism |
|------|---------------|-----------|
| Cooper41 (_05Cooper41) | Reaction_05Cooper41 | Wound Vissenta → discounts full WealthCost of combat card. Uses EnteringPayState interrupt + getManeuverFromCombatCardDiscount returning card.getWealthCost() |

### Availability Gates (isAvailableToPlayer)

Common trait gates on Maneuver subclasses:
- **Duelist**: 01084, 03036, 04007a/b, 05Montoya
- **Sorcerer**: 01133, 04058
- **Scoundrel**: 03048
- **Pirate**: 01113, 01031
- **Academic**: 04038
- Board state: 01079 (adversary has Weapon), 01054 (Combat ≥ adversary OR has Eisenfaust),
  04058 (adversary is engaged), 05Glass51 (Brute-specific)

The base `Maneuver::isAvailableToPlayer` only checks for blanked abilities. All trait/
board-state checks are in subclass overrides.

### Technique That Blocks Maneuvers

_01186 (Maryam) has a Technique: "During the adversary's next round, they cannot use
Maneuvers." — not a cost mechanism but an availability blocker.

## Key Files

- `modules/php/cards/maneuvers/Maneuver.php` — base class
- `modules/php/cards/CardAbilityTrait.php` — shared Id/Used/setUsed
- `modules/php/cards/ManeuverTrait.php` — trait on cards that hold maneuvers
- `modules/php/cards/IHasManeuvers.php` — interface
- `modules/php/cards/Card.php` — `getManeuverFromCombatCardDiscount()`, `hasManeuversAvailableToPlayer()`
- `modules/php/theah/Theah.php:897` — `getManeuverFromCombatCardDiscount()` aggregator
- `modules/php/theah/Theah.php:2806` — `calculateInHandPayDiscount()` dispatcher
- `modules/php/StatesTrait.php:1682` — `stDuelGetManeuverFromCombatCardCost()`
- `modules/php/FrameworkActionsTrait.php:1969` — `actDuelPayForManeuverFromCombatCard()`
- `modules/php/ArgumentsTrait.php:1049` — `argsDuelPayForManeuverFromCombatCard()`
- `states.inc.php:3012-3107` — duel maneuver state machine block
