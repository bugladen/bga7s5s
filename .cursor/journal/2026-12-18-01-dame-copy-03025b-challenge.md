# Dame of Swords copying Technique_03025b on a Challenge

## Bug (prod 261215-0354)
`This transition (03025b) is impossible at this state (4550)`
Stack: `State_highDramaChallengeActionResolveTechnique02055::actFromCardWithIds` → `Technique_02055::actFromTechniqueWithIds` → `stRunEvents` → `Theah::runEvents`.

## Cause
1. Dame of Swords (`Technique_02055`) copies effects without calling `isAvailableToPlayer()` (so source prerequisites like Gambling don't block copying). Thus Angeline's `Technique_03025b` ("Move both participants to any City location") is offered during a Challenge.
2. On prod `261215-0354`, Dame's copy picker ran on `4550` (`HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_EVENTS`); after Dec 15 (`2026-12-15-02-dame-challenge-copy-timing.md`), Dame's picker moved to `4580` (`HIGH_DRAMA_CHALLENGE_ACTION_GENERATE_THREAT_EVENTS`), so the same crash would fire at `4580` instead.
3. `Technique_03025b::handleEvent()` queued `EventTransition("03025b")` unconditionally on `EventResolveTechnique` (ignoring `$event->inDuel`), transition `"03025b"` was only registered on `DUEL_CHOOSE_TECHNIQUE_EVENTS`, and `actFromTechniqueWithIds()` assumed an active duel round (`getDuelRoundActor()` / `getDuelOpponentId()`).

## Fix
Wired `Technique_03025b` for post-Accept Challenge resolution (same `GENERATE_THREAT_EVENTS` shape as `01010`/`02026`/`02054`/`04017`):
- `Technique_03025b::handleEvent`:
  - `EventResolveTechnique`: only queue `"03025b"` when `$event->inDuel`.
  - `EventGenerateChallengeThreat`: when `!$event->preview && CHALLENGE_ACCEPTED` and both owner + `CHOSEN_TARGET` exist and adversary isn't in discard/locker, queue `"03025b"` and `setUsed(true)`.
- `Technique_03025b::getArgsFromTechnique` & `actFromTechniqueWithIds`: accept both `DUEL_CHOOSE_TECHNIQUE_03025B` and `HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_03025B`. On challenge state, resolve actor via `getOwningCharacter()` and adversary via `CHOSEN_TARGET`.
- `States.php`: added `HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_03025B = 45503025`.
- `states.inc.php`: mapped `"03025b" => States::HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_03025B` on `HIGH_DRAMA_CHALLENGE_ACTION_GENERATE_THREAT_EVENTS`.
- New state class `modules/php/States/faf/State_highDramaChallengeActionResolveTechnique_03025b.php` with `actFromCardWithLocations(string $locations)` (city-location picker submits via `onCityLocationsSelected -> actFromCardWithLocations`, NOT `actFromCardWithIds`), returning to `HIGH_DRAMA_CHALLENGE_ACTION_GENERATE_THREAT_EVENTS`.
- JS (`OnEnteringState.faf.js`, `OnUpdateActionButtons.faf.js`, `OnLeavingState.faf.js`): mirrored `duelChooseTechnique_03025b` for `highDramaChallengeActionResolveTechnique_03025b`.

WHY wire challenge support rather than hiding `03025b` from Dame on Challenge: Dame copies effects without source costs/Gambling prerequisites; moving both participants on an accepted Challenge is a valid effect and `stHighDramaChallengeActionResolution` starts the duel cleanly after the move.

## Verification
- `php -l` clean on all modified/added PHP files.
- `php tests/run.php`: full suite passed, including new `Technique_03025b_Test` case for challenge copy deferral and `CHOSEN_TARGET` batch move.
