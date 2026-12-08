# Penya Action_04cd01 available at Home

## Ask
Action_04cd01 should be available while equipped character is at home.

## Context from prior sessions
Yesterday: Bastien city-event TypeError on CardMoved. Older Penya notes from Jul 23.

## Cause
`isAvailableToPlayer` gated with `cardInCity($owner)`. Card text is move to an *adjacent City location*; rulebook says Home is adjacent to all City locations. Destination already excluded Home via `getAdjacentCityLocations(..., includeHome=false)`. Origin-at-Home was the only bug.

## Fix
Allow owner at Home or in city. Updated availability assertion and added home args/move coverage.

## WHY not drop the location gate entirely
Still reject weird locations (hand/deck/purgatory ghosts). Home + city is the legal set for this move.

## Test
`php tests/run.php tests/regression/bas/Action_04cd01_Test.php`
