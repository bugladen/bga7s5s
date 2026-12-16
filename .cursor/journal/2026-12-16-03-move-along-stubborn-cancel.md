# Move Along (01056) + Stubborn — false challenge cancel

## Bug (live report)
Move Along issued → defender chose Move Home → Stubborn cancelled the move (stayed en garde in city) → challenge/duel still cancelled.

## WHY it was wrong
Card text: "They may move Home engaged. **If they do**, cancel the challenge."

`Action_01056` stamped `CHALLENGE_CANCELLED=true` on the *choice* (id=1), before `EventCardMoving` ran. Stubborn cancels Moving in-place → no CardMoved → character stays — but the flag was already set, so `stChallengeActionCheckCancelled` killed the challenge.

Same structural class as Andriana `02001` (don't proceed on assumed move success; location after the batch is truth).

## Fix
1. Choice id=1 sets `MOVE_ALONG_HOME_CHOSEN` only (not `CHALLENGE_CANCELLED`), still queues move + `01056_4`.
2. `stChallengeActionCheckCancelled`: if home-chosen, consume flag; set cancel **only** when target `Location == PLAYER_HOME`.
3. If home-chosen but still in city → `notCancelled` (Accept). Must not fall into the MOVE_ALONG branch that re-offers `moveAlongChoice` (Continue path already skips via `01056_5`; this is the blocked-move sibling).

WHY location check at the gate (not EventCardMoved on the Risk): Risk is in Purgatory by then; gate already runs after the move/reaction batch flushes — same rationale as Andriana's `shouldIssueChallenge` hook.

## Tests
- `Action_01056_Test`: choice asserts home-chosen, not cancelled-yet.
- `StatesTrait_Challenge_Test`: blocked Home → Accept; landed Home → cancelled.

## Unfinished
None. Lodestone / other Home-blocks get the same fix for free via location.
