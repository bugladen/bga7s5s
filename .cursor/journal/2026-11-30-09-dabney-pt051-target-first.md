# CAD Valeri PTv0.5.1 — restore target-first City Action

## Ask
Action_05DabneyUS01 text changed; update the card to match.

## Print (05DabneyUS01.v5.1.jpg / PTv0.5.1)
**City Action:** Target an enemy non-Leader at an adjacent City location • Move Valeri there. Then he issues them a [Combat] challenge.

## WHY this reverts Nov 24 location-first
`2026-11-24-04-valeri-cad-move-then-challenge.md` rebuilt for PTv0.5:
"Move Valeri to an adjacent City location. He issues a Combat challenge to target opposing non-Leader."
— no `•`, first clause was the move → L→R fail-forward (location picker + `_3` bridge + `_4` challenge pick).

PTv0.5.1 puts the target **left of `•`** = cost. Availability must require a challengeable opposing non-Leader at an adjacent City. Character-first again (pre-`c100eace` shape).

## What changed
- `Action_05DabneyUS01` — restore Come Hither/Amour: pick target → CharacterTargeted → move engage=false → CardMoved queues `05DabneyUS01_2`. Availability gates on target cost + Envoy/Combat legality + canChallenge. Dropped location/`stateFromAction`/`actFromActionWithIds`.
- State `highDramaPhase05DabneyUS01` back to character Confirm; deleted `_3`/`_4` GameState files + constants + hub key `05DabneyUS01_3`.
- JS OnEntering/OnUpdate/OnLeaving — character select, not city location.
- `_05DabneyUS01` Text: drop period before `•`; Covert parenthetical "City locations"; Lethal Restricted Hostilities reminder. Image already `v5.1.jpg`.
- Tests restored to target-first expectations (Leader/Envoy-only = unavailable).
- Skills: pattern-f / references / grammar examples across create-* SKILL.md + pattern-c — stop citing Dabney as location-first L→R.

## Kept (still load-bearing)
Trichotomy (c) never engages; VALERI_CHALLENGE_TYPE Back-lock + refuse; shouldIssueChallenge Soline/Envoy; CharacterTargeted for Vittoria; deleteQueuedTransitionsNamed on CardMoved.

## Unfinished
None for this ask. Full suite not required beyond Action_05DabneyUS01 (ran by path).
