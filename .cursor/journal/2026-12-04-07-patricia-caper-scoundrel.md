# Patricia + Castillian Caper missing Scoundrel +1

## Report
Patricia (05Serenissima) pressuring with Castillian Caper did not get +1 for being a Scoundrel.

## Cause
Split call sites. `Action_02035::getEligiblePerformers` already passes `$owner` as `$queryCard` (Patricia can *perform* Caper). The mid-pressure bonus lives in `UtilitiesTrait::pressureLocation` under `CASTILLIAN_CAPER_PRESSURE_TYPE` and called `$character->hasTrait("Scoundrel")` with no queryCard — Patricia's fiction stays off, printed Scoundrels still counted.

## Fix
Pass the Caper scheme as queryCard via `TRANSITION_SOURCE_ID` (set when Action_02035 queues `pressureLocation` with `$owner->Id`). Same owner the Action already uses for eligibility. Null source keeps printed-trait behavior.

WHY not invent a new global: TRANSITION_SOURCE_ID is already the ability owner for the pressure result `abilityId` path; threading it avoids a second Caper-specific stash.

## Tests
`UtilitiesTrait_Pressure_Test`: Patricia (no printed Scoundrel) + scheme as TRANSITION_SOURCE_ID → Finesse 2 +1 fiction beats tied foe. Existing printed-Scoundrel Caper case unchanged.

## Not changed
Meeting of the Minds Academic count also omits queryCard — same fiction hole if Patricia ever cares; out of scope for this report.
