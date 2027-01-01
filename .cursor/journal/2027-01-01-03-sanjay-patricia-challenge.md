# Action_03037 soft-lock against Patricia (_01095)

Player stuck in highDramaPhase03037 with only Patricia highlighted. She vetoes in eventCheck on EventChallengeIssued (Docks + en garde), which only runs later in stIssueChallenge. Sanjay's getEligibleTargets and isValidTargetForAbility only check opponent/location/hand size. The state has no Back transition.

Answer: Theah::challengeCanBeIssued($challengerId, $defenderId, Game::STAT_INFLUENCE). Action_05Bogeyman and Action_05DabneyUS01 use it in both the filter and isValidTargetForAbility.

WHY pass STAT_INFLUENCE explicitly: null reuses whatever CHALLENGE_STAT is left over, and Character's dashed-Combat veto reads it.

Filtering getEligibleTargets covers both availability and the picker. Adding it to isValidTargetForAbility also covers redirects. Existing stuck games would get an empty list with no way out, so a recovery path is worth considering.

Question only; no code changed. Offered to wire it up.

## Implemented
User said add all. Wired both checks, three tests, and an actFromCardPass exit.

WHY a button and not auto-skip in onEnteringState: onEnteringState won't rerun for a table already parked in the state. The button appears on refresh. Server refuses pass if any target exists, so it can't be used to back out. It queues ActionResolved because the challenge flow normally does that. The action stays spent; refunding seemed like overkill for a rare case.

Left stTechniqueAvailable alone. Redirects on CharacterTargeted go through isValidTargetForAbility, so a third guard felt unnecessary. If Sanjay has a technique and was already stuck on ActivateTechnique, this doesn't rescue that table.

Suite: 6617 passed, same pre-existing Card_05Snek failure. Button logic checked in node only.
