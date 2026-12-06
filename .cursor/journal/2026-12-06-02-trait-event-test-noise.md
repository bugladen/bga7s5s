# Five “no offer” regressions from TraitAdded/Removed queue noise

## Context
Full suite: 6405 pass, 5 fail. Not Bloodbond — leftovers from Rosine commit `75b4cf0e` (Dec 4) that made `Card::addTrait` / `removeTrait` queue Theah events.

## Failures (all expected 0, got 1)
1. `Reaction_03005` — after `removeTrait('Red Hand')`
2. `Reaction_03018` — after `addTrait('Zealot', true)` then opponent controller
3. `Card_02033` — after `addTrait('Revelry', true)` on another actor’s combat card
4. `Reaction_02012` — after `removeTrait('Berserker')`
5. `Reaction_02042` — `sorcery()` helper `addTrait('Sorcery')` before “different location”

Happy-path asserts used `queuedOfType(EventTransition::…)` so they ignored the trait event. Negative asserts used `count(0, queuedEvents)` and ate the setup noise.

## Fix
Clear `$world->theah->queuedEvents = []` after trait setup (and inside `Reaction_02042::sorcery()`). WHY clear vs switch all asserts to `queuedOfType`: matches existing harness pattern; keeps “nothing queued by the ability under test” semantics once setup is drained.

## WHY this sat until now
Rosine journal noted empty-ModifiedTraits pitfall but not this. Full suite wasn’t re-run (or these five weren’t noticed) until Bloodbond work.

## Result
6410 passed, 0 failed after the five test patches.
