# Predatory Pursuit (01137) reacting twice on multi-move

## Report
"Had the opportunity to play twice the same reaction with the same character for no reason after 2 opposing characters moved to an adjacent location."

## Root cause
Each enemy `EventCardMoved` queued its own reaction transition while `isAvailable()` stayed true. Hand-reaction batches get `releaseHandReactionsFromOnePlayer` → both transitions marked `runImmediately`, so the second prompt opened **before pay** on the first Follow.

Compounding bugs:
1. **Never called `setUsed`** — framework skip of used reactions (`Theah` EventTransition gate) never tripped; Sea Legs (01173) sets Used at Follow.
2. **Single `TargetCharacterId` / From / To overwritten** by the second mover — same class of bug as Eko 01182 (journal 2026-04-23-01). First prompt would wound the wrong foe.

Pass on first then Follow on second was also at risk of wrong sticky state.

## Fix
`Reaction_01137`:
- `PendingMoves[]` queue of `{from,to,targetId}` (Eko-style)
- Follow: shift current pending into sticky Target/To/FollowCharacterId, clear rest, **`setUsed(true)`**, **`deleteTransitionEvents($this->Id)`**, then queue pay
- Pass: shift only (card stays in hand for later leave / second copy)

WHY setUsed at Follow (not only on EventRiskReactionTriggered): sibling runImmediately prompt races pay. Used must flip before the event loop drains the next reaction transition.

WHY delete before queueing pay: `deleteTransitionEvents` matches any EventTransition with that internalId, including pay — pay must be queued after the sweep (same ordering trap as other Risk pays).

WHY keep pending array: rules allow Pass on leave #1 and still react to leave #2 with the same hand copy; overwrite would make leave #2 wound leave #1's target incorrectly after a Pass shift… actually Pass+overwrite already pointed at #2. The overwrite bug hurts Follow-on-first after both were queued.

## Tests
`Reaction_01137_Test` — multi-pending, Follow Used+delete siblings, Pass shift, wound first foe not second.
16 passed with Card_01137.
