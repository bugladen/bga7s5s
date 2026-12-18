# Dame of Swords (`Technique_02055`) — Challenge copy gaps

## How Dame's copy actually runs on a Challenge (the model everything below depends on)
Dame clones the source technique onto the actor, sets `IsTemporaryCopy`, then:
1. `EventTechniqueActivated` (copied=true)
2. `EventResolveTechnique` with `inDuel = false`, queued at `4580` (post-Accept)
3. `EventGenerateChallengeThreat` for the copy Id, `skipBaseStatThreat = true`, seeded totals

It does NOT run `EventDuelCalculateTechniqueValues`. So a copy's Thrust/Lethal/wound effects
must live in a GenerateChallengeThreat branch, and any Resolve-time transition must be a hub
that exists at `4580`. A Resolve handler that is not `inDuel`-gated fires on the Challenge too.

Copies also skip `isAvailableToPlayer`. Costs before the • and prerequisites are not copied
(user-confirmed: "Dame copies only the effects"). Printed effect conditions ("if the adversary
is a Thug", "if the adversary is wounded") ARE effects, so they must be checked inside the handler.
Before this change, conditions lived only in `isAvailableToPlayer`, so copies ignored them
in duels too.

## Correction to the earlier "P1 complete" claim
The first pass missed four unguarded Resolve transitions (`01036`, `01093`, `02006`, `02043b`) and
`01063Swap` (guarded by a stale `checks_inDuel` regex hit). All are fixed now. The P1 scan
was regex-based, so don't trust its "duel=NO" flags. Read the handler body.

## Changes
### Resolve gates (crash prevention at 4580)
- `inDuel` guard on Resolve: `01013`, `01036`, `01093`, `02006`, `02011`, `02043a`, `02043b`, `03064`.
  WHY: these hubs only exist in the duel, so queuing them on a Challenge copy throws an impossible transition.
- `01063Swap`: guard is `(! IsTemporaryCopy || inDuel)`, NOT plain `inDuel`. WHY: a direct
  Challenge use of Bastien's 01063 runs with inDuel=false and needs its `4550` picker.
- `01039`: uses `$event->adversaryId` when not in a duel (was `getDuelOpponentId`, which has no duel on a Challenge).
- `01063Swap` threat: skipped for copies. WHY: the clone inherits a stale `swapId`.

### Challenge threat wiring (Priority 3)
**Rule note (user-confirmed):** Any technique that reduces Parry, Thrust, or Riposte as a cost (to the left of the `•`) **cannot be used on a Challenge** (e.g., `01050` `-1 Thrust • Wound`, `01093` `-1 Riposte • Discard`, `03039` `-2 Thrust • Discard/En Garde/Move Home`). Reverted `Technique_01050` Challenge wiring.

Thrust on a Challenge is `adversaryThreat` on GenerateChallengeThreat. Effects that wait for
Accept are gated on `CHALLENGE_ACCEPTED` and `!preview`, because Refuse also runs GenerateThreat.
- Thrust-as-threat: `01013` (copy only, takes +1 Thrust since Parry is useless on a Challenge),
  `01066`, `02023`, `03018`, `05Robin`, `05Bogeyman` (copy only;
  its wounded clause is a cost before the colon, so copies skip it).
- Accept-gated effects: `03002` Lethal (adversary wounded, owner is actor), `04031` Lethal (owner Engaged),
  `04cd29` wound (adversary lower Finesse).
- Conditions moved into the effect: `01066` (only enemy at location, also added to duel Calculate),
  `02023` (Thug/Mercenary), `03018` (Sorcerer), `03002` (wounded; duel Calculate too).
  The existing `03002` test set Wounds=0 and expected Lethal. That contradicted the printed text,
  so the test now sets a wounded adversary and adds an unwounded no-Lethal case.

### P2 (temporary copies on attachment techniques)
- `05Clap`: a copy skips the self-wound cost (user confirmed). Adversary wound is Accept-gated on threat.
- `05Pocketknife`: a copy skips the unequip-to-deck (Dame sinks herself). Discard picker still runs.

### P1 state routing (from the earlier pass, still valid)
- `01067`, `03013`, `04033`, `05GaryFlipped` are registered on `4580`. Their states return
  `"resolve"` (4550) or `"generateThreat"` (4580) based on `CHALLENGE_ACCEPTED`, so a post-Accept
  copy does not bounce back into pre-Accept CHECK_CANCELLED.

## Tests
- New `tests/regression/tac/Technique_02055_Copies_Test.php` (15 cases): Resolve gates, duel path still
  opens pickers, Mercenary wound uses event adversary, Clap/Pocketknife temp-copy paths, threat wiring,
  condition checks, Accept gating.
- `03002` test corrected (see above). `05GaryFlipped` and `03013` assertions now expect `'resolve'`.
- Full suite: 6565 passed, 0 failed.

## Completed follow-up: 02043b, 03064, 04013 + Dame Challenge Filtering
- **`Technique_02043b`** (Miyato and Ota — Flourish from discard to top of deck):
  - Removed `!$inDuel` gate so it is available directly on Challenges as well as Duels.
  - Added post-Accept `EventGenerateChallengeThreat` handler (`!preview && CHALLENGE_ACCEPTED`) + new Challenge state `HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_02043b` (`455020432`) registered on `4580` + JS buttons in `OnUpdateActionButtons.tac.js`.
  - Guarded both duel Resolve and challenge threat with `hasFlourishesInDiscard()` so a Dame copy with empty discard cannot soft-lock.
  - `Technique_02043a` stays duel-only (requires performing a Maneuver / combat card).
- **`Technique_03064`** (Harpoon — Gambling Technique):
  - Direct use stays duel-only + `DUEL_GAMBLED` (consistent with all Gambling Techniques).
  - Dame copy now works on both Challenge (post-Accept `EventGenerateChallengeThreat`) and Duel (skips Engage cost when `IsTemporaryCopy || IsEffectsOnlyCopy`, so it never engages the host Character).
  - WHY `EventDuelNewRound` early return when `$this->IsTemporaryCopy && $this->AffectedCharacterId > 0`: `Technique::handleEvent` normally strips temporary copies on the controller's `EventDuelNewRound`, which would strand `-1 Finesse` and `HARPOON_CONDITION` permanently before `EventDuelEnd` could call `clearHarpoon()`. Keeping the Used copy attached until `EventDuelEnd` lets `clearHarpoon()` clean up and then `parent::handleEvent` removes it.
- **`Technique_04013`** (Tomas E Spielen — Destroy an attachment • +2 Thrust):
  - Removed `!$inDuel` gate (`05GaryFlipped` shape) so it is available directly on Challenges.
  - Added Challenge state `HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_04013` (`45504013`) registered on `4550` + JS buttons in `OnUpdateActionButtons.bas.js`. Direct Challenge pays the destroy cost at `4550` pre-Accept and gets `+2 Threat`.
  - Dame/effects-only copies skip the destroy cost (left of `•`) on both Challenge and Duel while still adding `+2 Threat` / `+2 Thrust`.
- **`Technique_02055`** (Dame of Swords — Challenge filtering):
  - Added `CHALLENGE_EXCLUDED_TECHNIQUES` filter on `!IN_DUEL` covering:
    1. Cost reduces Parry, Thrust, or Riposte left of `•` (`01050`, `01093`, `01101`, `03039`).
    2. "At the end of your round", combat-card-only, or duel-only interactions (`01036`, `01063`, `01063Swap`, `01096`, `02003`, `02006`, `02012`, `02043a`, `03004`, `03043`, `03051`, `03052`, `04016`, `04021a`).
    3. Parry/Riposte-only (`PlusOneParry`, `PlusOneRiposte`, `01047`, `01196`, `02011`, `02021`, `02034`, `02056`, `03025a`, `03049`, `03050`, `04026`, `04054b`, `04055a`, `04055b`, `05Cooper`, `05Cooper41`, `05Corncob`, `05DabneyUS01`, `05Excalibur`).
  - Also hides `Technique_02043b` on Challenge when the player has no Flourish in discard so Dame isn't offered as a no-op sink.
  - Duel path (`IN_DUEL = true`) remains unfiltered (except Dame itself and temporary copies).
- Full regression suite: **6570 passed, 0 failed, 0 errors**.
- Pre-commit hook fixes: added `EventTechniqueCanceled` reset for `$UseThrust` in `Technique_01013` and `// EventTechniqueCanceled handler not needed` comments in `Technique_01039`, `Technique_02011`, and `Technique_02023`.

## Not verified
Runtime BGA behaviour. The PHP harness covers handlers and events but not the state machine,
JS pickers, or real hub routing. Needs an SFTP deploy and one Dame-on-Challenge playthrough
(e.g. copying `03025b`, `01067`, `02043b`, `03064`, `04013`).
