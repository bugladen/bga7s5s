# Tomas Reaction_04013 multi-discard softlock

## Bug
Terrell died at Tomas's location with Smuggled Long Rifle + two Unsavory Salves. Weapon-loss + destroy queued several attachment discards. Player accepted rifle salvage, declined a salve offer, then stuck on:

`Tomas E Spielen > Reaction: You may equip the discarded attachment...`

with **no buttons**.

## Why
`trySalvageDiscard` canceled every eligible discard and `stackEvent(reaction)` each time, overwriting `pending*` / `stage`. After Accept/Decline, `stage` was `''` but a leftover reaction transition still opened `playerReaction`. Buttons only render for `pick`/`pay` → prompt with empty button list.

Rifle cost 1 made it worse: pick → pay requeues at the **back** of the event queue, so salve discards drained **before** pay while `Used` was still false — mid-pay overwrite of pending onto a salve.

## Fix
- While `stage !== ''`, enqueue further discards in `$pendingQueue` (cancel, no extra transition).
- Decline: requeue current with `cancelDeclinedByCardIds`, then `offerNextFromQueue`.
- Accept/finalize: `releaseQueuedDiscards` + `deleteTransitionEvents` + `setUsed`.
- Safety: `stage === ''` still shows Decline so orphaned prompts are not buttonless.

## Tests
`Reaction_04013_Test`: multi-discard queue/decline/accept; empty-stage Decline button. All pass.

## UX follow-up
Pick description now names the attachment (+ "N more waiting" when queued). Equip buttons are `Equip %s to %s (cost %d)`. Pay already named the attachment.

## Live table
Stuck game needs this build uploaded; Decline on empty stage should unstick after deploy. Cannot repair serialized mid-flight pending overwrite without that.
