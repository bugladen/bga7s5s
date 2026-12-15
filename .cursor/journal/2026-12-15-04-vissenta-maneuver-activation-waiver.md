# Vissenta Maneuver Activation-Cost Waiver

## Why

Carlo with Finesse < 3 could not see Quick Reflexes' Maneuver, so Vissenta's
"Ignore all costs" Reaction never offered — chicken-and-egg. WealthCost discount
alone was insufficient: Quick Reflexes is WealthCost 0 and the Finesse gate lived
in `isAvailableToPlayer`.

Rulebook: left of • = costs. That Finesse gate is an activation cost, not a trait
ability gate.

## Approach chosen

1. `Maneuver::meetsActivationCosts` — default true; Bullet-If gates go here.
2. `IManeuverActivationCostWaiver` + Theah `canWaive` / `areWaived` scans of in-play
   Reactions (same shape as other Theah ability scans).
3. Optimistic availability: unmet costs still available if `canWaive`.
4. Cooper41 offers on WealthCost > 0 **or** unmet activation costs; `IsActive`
   waives both Wealth (existing discount) and activation costs.
5. Pay-time guard in `actDuelPayForManeuverFromCombatCard` rejects if still unmet
   and not waived (player Pass / no Vissenta).

## Why not alternatives

- Waiving inside `isAvailableToPlayer` per-card without an interface: no shared
  pay-time enforcement; every Bullet-If Maneuver would reinvent Cooper coupling.
- Making Cooper fire earlier (before Maneuver select): wrong rules timing —
  "would activate a Maneuver" is EnteringPayState.
- Auto-waiving without optimistic show: Maneuver stays grey → Reaction never
  reachable.

## Migrated first

Only `Maneuver_02059` (Quick Reflexes). Pattern D / 104b document the pattern for
other Bullet-If Maneuvers as touched.

## Unfinished / watch

Other Maneuvers that still gate left-of-• in `isAvailableToPlayer` will not be
waivable until migrated to `meetsActivationCosts`.
