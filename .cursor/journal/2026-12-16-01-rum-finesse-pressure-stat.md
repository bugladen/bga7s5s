# _05Rum Influence-vs-Finesse pressure bug

## Report
User: X Marks the Spot should Finesse-pressure for Unique equip; chat said Influence.

## Cause
`Action_05Rum` called `getPressureStats(..., STAT_FINESSE)` for `EventPressureOccuring` (announce) but never set `Game::PRESSURE_STAT`.

`stHighDramaPressureLocation` does:
```php
$pressureStat = $this->globals->get(Game::PRESSURE_STAT, Game::STAT_INFLUENCE);
```
So resolution (totals + chat) defaulted to Influence. Copied from `Action_02045`, which is Influence — default was fine there; Rum changed the announce arg to Finesse without the global.

## Fix
Set `PRESSURE_STAT = STAT_FINESSE` next to `PRESSURE_TYPE` (same pattern as Glass / Overcoat / 02035). Test now asserts the global.

## WHY leave the comment
Easy to re-break: announce path and resolve path look like they share a stat source but they don't.

## Tests
`php tests/run.php regression/cad/Card_05Rum_Test.php` — 14 pass.
