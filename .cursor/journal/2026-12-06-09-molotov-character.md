# _05Molotov (Volya Morozov) character implementation

## Ask
Finish `_05Molotov` from Text via create-character skill. Test class — no `clienttranslate` / `$game->translate` / `_()`.

## Printed text → patterns
1. **City Reaction:** After you lose control of a location • En garde Volya → Pattern D (`Reaction_05Molotova`)
2. **Covert Reaction:** When you initiate a pressure at this location • You succeed even if tied → Pattern D (`Reaction_05Molotovb`)

## Design decisions / WHY

### previousControllerId on Uncontrolled / Claimed
Hub runs **before** cards on both events (`runEventHubAfterCards=false`), so Controller is already cleared / overwritten when Reactions `handleEvent`. Stamped `previousControllerId` in EventHub **before** the write.

WHY not `$event->playerId` on Uncontrolled: Glass / Glass51 pass the *pressuring* player as `playerId`, not the previous controller. Relying on playerId would miss opponent-forced losses and false-positive voluntary acts inconsistently.

WHY also Claimed: claiming a controlled location overwrites Controller without emitting Uncontrolled (basic pressure claim path). Opponent steal must still count as "you lose control."

Self-claim (`playerId == previousControllerId`) is not a loss.

Dusk cleanup zeros controllers without these events — Reaction correctly does not fire mid-cleanup.

### En Garde factory
Must use `createCardEngagedEvent` (Yevgeni `Reaction_01116a` / Stash). `createCardEngagedEvent` → `EventCardEngaged` → hub sets `Engaged=true` (engage). Easy to typo; Engaged/Engarded look identical in diffs.

Gate offer on `$owner->Engaged` — En Garde is a no-op when already ready (Pattern D valid-effect precondition).

### Covert win-ties Reaction
Minted `MOLOTOV_WIN_TIES_PRESSURE_TYPE = 16777216` — do **not** reuse `OREL_WIN_TIES` (Orel is passive + paired with +1 aura). OR into `pressureLocation` win-ties list. Covert uncontrolled + initiator + co-location. Covert recheck in `performReaction`.

### Split a/b
Two distinct Reactions → `Reaction_05Molotova` / `Reaction_05Molotovb` (Aurora dual-ClassId shape for unique Ids after `setOwnerId`).

### CardNumber
Scaffold CardNumber 14 kept. Shares numeric with FunkyCheese / Dandy — Reaction-only so no HD state id collision.

## Shipped
- `_05Molotov` + `Reaction_05Molotova` / `Reaction_05Molotovb`
- EventHub `previousControllerId` stamp on Uncontrolled/Claimed
- `MOLOTOV_WIN_TIES_PRESSURE_TYPE` in Game + FakeGame + `pressureLocation` win-ties
- `Card_05Molotov_Test` + UtilitiesTrait_Pressure win-ties case
- Skill: SKILL shape rows, pattern-d sections, references, checklist 110d/110e + CAD id list

## Unfinished
None for this card.
