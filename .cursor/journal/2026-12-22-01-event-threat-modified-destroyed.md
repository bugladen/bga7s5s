# EventThreatModified: discard positive threat to destroyed participant

## Bug
In Round #3, Defender was destroyed (to The Locker) while 3 threat went to Challenger, so the duel continued to Round #4 (valid per Final Strike, rulebook p.26). In Round #4, Challenger gambled and Defender played *Raise the Stakes* (`Reaction_02039`), which queues `EventFactory::createThreatModifiedEvent(1, 1)`.

`EventHub.php` (`EventThreatModified`) applied both deltas straight to `DB::updateRoundThreats()` without checking whether a participant was already destroyed. That put `ending_defender_threat = 1` on the dead Defender, so after Challenger resolved their 2 threat (→ 0), `stDuelNextPlayer()` saw `0` vs `1` and started Round #5 for a destroyed character.

## Fix & Why
- In `modules/php/theah/EventHub.php` (`EventThreatModified`), zero out positive threat deltas (`$challengerDelta > 0` / `$defenderDelta > 0`) when the corresponding participant is `null` or `characterIsInDiscardOrLocker()`.
- WHY only positive deltas: negative deltas (removing threat) and lethal flags shouldn't be blocked.
- WHY in `EventHub` rather than only `Reaction_02039`: all cards that add threat directly via `EventThreatModified` (Raise the Stakes, BoyBand, Technique_04016, etc.) share the same Absent Adversary / destroyed-participant rule (rulebook p.27).
- Notification args (`challenger_modification`, `defender_modification`) now report the effective deltas (`$challengerDelta`, `$defenderDelta`).
- Added `updateRoundThreats` / `getRoundThreats` to `TestTheah::getDBObject()` and two regression tests in `tests/regression/framework/EventHub_Lifecycle_Test.php`.
