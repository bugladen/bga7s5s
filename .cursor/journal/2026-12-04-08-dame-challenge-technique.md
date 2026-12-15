# Dame of Swords technique missing on challenge

## SUPERSEDED (timing only)
Challenge copy picker **before Accept** (plan step 3 / "Why not defer") was wrong vs rulebook. Fixed 2026-12-15-02 — defer to GENERATE_THREAT + CHALLENGE_ACCEPTED like 02026/04001; re-seed copy threat Katain-style. Challenge **availability** + dual-state wiring from this entry still stand.

## Context
User: Dame of Swords (`_02055` / `Technique_02055`) Technique not available when issuing a challenge.

## Diagnosis
Same class of bug as Rena Wrathful (`Technique_05GaryFlipped`, journal 2026-11-23-01): `isAvailableToPlayer` hard-requires `IN_DUEL`. Challenge TechniqueAvailable runs with `IN_DUEL=false`, so Dame never appears even when attached to the performer with copyable techniques.

`getAvailableTechniques` also assumes `getDuelRoundActor()` — null outside duel.

Resolve queues `createTechniqueTransitionEvent("02055")` which only exists under `DUEL_CHOOSE_TECHNIQUE_EVENTS`. No challenge hub entry / state / JS → activate-without-wiring would softlock.

## Plan
1. Availability: 04001/05GaryFlipped shape — only gate actor==host when IN_DUEL; challenge uses performer host via `getAvailableCharacterTechniques`.
2. `getParticipant()`: duel actor OR owning character (challenge).
3. Challenge Resolve picker **before Accept** (RESOLVE_TECHNIQUE_EVENTS hub, not GENERATE_THREAT). WHY: Accept UI dry-runs GenerateChallengeThreat with CHOSEN_TECHNIQUE — must already be the copy so +Thrust preview is right (04033 / Daniella swap shape). Sink-as-cost before Accept matches GaryFlipped destroy-cost timing.
4. Challenge act path: clone → set CHOSEN_TECHNIQUE to copy → Activate + Resolve(inDuel=false) — **no** DuelCalculateTechniqueValues (GENERATE_THREAT later reads the copy Id). Sink Dame. Return to RESOLVE_TECHNIQUE_EVENTS.
5. Base `Technique`: remove `IsTemporaryCopy` on `EventChallengeRejected` — Refuse never fires DuelEnd/NewRound, so challenge-time copies would stick on the performer.
6. Regression: flip the old "not a duel → false" assertion; cover challenge act path.

## Why not defer picker to GENERATE_THREAT (02026/04001)?
Those techniques do not replace CHOSEN_TECHNIQUE. Dame's whole point is the **copy** becomes the resolved technique for threat. Picker after GENERATE_THREAT would miss the copy's thrust entirely unless we re-seed threat (Katain Reaction_02011 shape — heavier, wrong for the pre-Accept activate flow).

## Done
All six. Suite `Technique_02055` + `Card_02055` green (11 pass).

Files:
- `Technique_02055.php` — challenge availability + getParticipant + dual-state act
- `Technique.php` — IsTemporaryCopy also clears on ChallengeRejected
- `States.php` / `states.inc.php` / `State_highDramaChallengeActionResolveTechnique02055.php`
- `OnUpdateActionButtons.tac.js` — challenge picker buttons
- `Technique_02055_Test.php` — flipped availability assertion + challenge act coverage

Not fixing Aimée `_04021a` / Yepikhodov `_03051` the same way unless asked — same IN_DUEL-only availability, duel-only copy pipelines.
