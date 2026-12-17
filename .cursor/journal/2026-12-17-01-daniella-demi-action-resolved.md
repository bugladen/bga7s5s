# Daniella Action_03013 — demi-action must not ActionResolved

## Ask
Eddie: Daniella's Continuous ("demi") Action that grants Sorcerer to an opposing character was allowing reactions to trigger off it when they shouldn't.

## Root cause / WHY
`Action_03013::actFromActionWithId` queued `createActionResolvedEvent` after the grant. That is the hook Soline (`Reaction_01089`) and other After-Action reactions listen on.

Printed ability is Passive ("While using your abilities, characters opposing Daniella may be considered Sorcerers") — the Continuous Action is only a Passive opt-in UI that does not consume the HD action (`EXTRA_ACTIONS` + `setUsed(false)`). Emitting ActionResolved treated that opt-in as a finished High Drama Action.

## Precedent
- `Action_01090` Continuous shape: EXTRA_ACTIONS, never emits ActionResolved
- Duel hub path `actDuelConsiderAdversarySorcerer`: deliberately no ActionResolved (journal 2026-09-05)

## Fix
Drop the ActionResolved queue from the HD picker confirm. TraitAdded from `grantSorcerer` / `addTrait` still drains via `PLAYER_TURN_EVENTS` (Rosine Influence etc. stay correct).

## Tests
`Action_03013_Test` "confirm grants…" now asserts 0 ActionResolved (was 1).

## Not changed
ActionActivated still fires on announce (same as Action_01090 Continuous). If Eddie also wants "ability announced" reactions suppressed for this Passive opt-in, that is a separate change.
