# Bastien (_01063) TypeError on city-event CardMoved

## Ask
Production fatal: `removeSwapTechnique(Character)` got `_03cd20` (Early Morning Arrangements, CityEventCard). Stack: EventCardMoved → Bastien handleEvent line 171.

## Cause
Ally arrive/leave branches used `getCardById` + `ControllerId == Bastien's controller`, then called Character-typed add/remove helpers. City events can be controlled and sit at city locations (03cd20 City Action: pressure → put card in Home). Leaving Bastien's location fired the leave branch with a non-Character.

Recruit/muster paths already used `getCharacterById`. Jean `_01067` / Stranahan `_02022` dodge via Musketeer+IHasTechniques gates. Yepikhodov/Cooper already `instanceof Character`. Bastien was the unprotected one.

## Fix
Switch those two branches to `getCharacterById` + null check. Same semantics as recruit/muster in this file.

## Test
`Card_01063_Test`: fire CardMoved for controlled `_03cd20` leave+arrive at Bastien location — must not TypeError.

## Not changing
Jean/Stranahan — Musketeer trait gate already skips city events. Could harden later for consistency; not this crash.
