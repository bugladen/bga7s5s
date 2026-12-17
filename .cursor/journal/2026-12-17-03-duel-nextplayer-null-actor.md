# stDuelNextPlayer null actor Id fatal (prod 261215-0354)

## Crash
```
Attempt to read property "Id" on null in StatesTrait.php (~2218 on that release)
```
Stack: `actDuelDoneRound` → Resolve Threat → EndOfRound → runEvents → `stDuelNextPlayer`.

## Cause
`stDuelNextPlayer` did:
```php
$this->theah->buildCity();
$actor = $this->theah->getDuelRoundActor();
$actorId = $actor->Id;
```

After leftover Resolve Threat wounds / EndOfRound movers, the round's actor can be destroyed (Locker). `buildCity` deliberately omits `Locker-*`. Even with `getCardById` DB fallback, production still hit null here — and this state only needs the id to decide whose turn is next.

Prior "actor died" regression kept `duelActor` non-null in the harness, so it never caught `$actor === null`.

## Fix
Use `(int) $values['actor_id']` from the `duel_round` row already loaded for pool checks. Drop the Character lookup / buildCity in this state.

WHY not "fix getDuelRoundActor to always find locker cards": NextPlayer does not need the object; other callers that need a live Character already null-check or use last-known. Widening buildCity to include Locker would re-fire locker card events in runEvents (documented WHY).

## Test
`stDuelNextPlayer continues when getDuelRoundActor is null but round actor_id remains` — sets `duelActor = null`, expects `newRound` + defending player active.
