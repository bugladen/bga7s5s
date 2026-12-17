# Angeline (03025) — Taunt then Sea Legs double wound?

## Question
User: Angeline pulled via Taunt, then Sea Legs moved her back to original location. Does she wound at each location?

## Answer
Yes — ability is continuous, no once-per-use lockout.

Card: "After Angeline moves to a City location, wound an engaged character opposing her."

`Reaction_03025`:
- fires on `EventCardMoved` when Angeline herself moves TO a city location
- needs ≥1 engaged opposing character at `$event->toLocation`
- intentionally does NOT `setUsed(true)` (comment: continuous, every city move)

So Taunt arrival → wound opportunity; Sea Legs second move → wound opportunity again. Each needs its own engaged opposing character at the arrival location.

## Follow-up: Sea Legs as reaction to the Taunt move
Same EventCardMoved queues both Angeline wound + Sea Legs → chooseNext (Angeline is in-play CardReaction, Sea Legs is hand RiskReaction, so not auto-released).

Rules: yes, window at each arrival — Taunt move and Sea Legs move are separate "after moves to City" triggers. FP picks order for the simultaneous first-move responses.

Code footgun if Sea Legs chosen first: deferred Angeline reaction uses `$owner->Location` (current), not stashed `toLocation` from the Taunt arrival — so the first offer can slide to the Sea Legs destination and the Taunt-location wound is lost. Clean path: wound at Taunt destination first, then Sea Legs, then wound again.

## Live report (2026-12-17): Sea Legs yes, wound never offered
Taunt pulled Angeline; Sea Legs in hand; only Sea Legs prompt; Decline; no wound.

Most likely NOT the Sea Legs-first footgun — that needs both queued then chooseNext. Only Sea Legs showing ⇒ Angeline never queued.

WHY: `Reaction_03025` gates on ≥1 *engaged* opposing at `toLocation`. Taunt (`Action_01115`) does not engage the performer (no Engage cost on the Risk; framework doesn't auto-engage City Risk plays). Performer often still en garde when she arrives → Sea Legs yes, wound no. Matches tests (`unengaged neighbor` → 0 offers).

If there *was* an already-engaged opposing character at the arrival site and still no wound → real bug, dig further.

## User ask (2026-12-17): Continuous Reaction before other Reactions
Yes — feasible without killing FP chooseNext among true Reactions.

Mechanism: queue Angeline's `createReactionTransitionEvent` at a tier *above* `REACTION_PRIORITY` (6), e.g. `Event::LOWEST_PRIORITY` (5). `runEvents` drains highest tier first (`MIN(priority)`). Alone at 5 → no chooseNext; then Sea Legs / true Reactions at 6 still share chooseNext for FP.

Precedent: Continuous prompts already bump priority elsewhere (`Reaction_03013a` stackEvent, `Reaction_05Snek`/`Reaction_03006` HIGH_PRIORITY). LOWEST(5) is the tightest "just before reaction window" slot without leaping MEDIUM game effects.

Does not fix the "no engaged foe after Taunt" case — only ordering when both would have queued.

## Implemented (2026-12-17): LOWEST_PRIORITY bump
`Reaction_03025` sets `$transition->priority = Event::LOWEST_PRIORITY` after `createReactionTransitionEvent`. Test asserts priority. Suite `Reaction_03025` green.

## Unfinished
Optional: stash arrival location if another Continuous at same pre-reaction tier races her / Sea Legs-first location slide.
