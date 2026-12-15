# Kalla and Adelheide (`Reaction_03cd18`) — move not gated on destroy

## Report
User recruited `_03cd18` and only got "search deck for an attachment". They wanted the move branch even with no opposing attachment to destroy. Ruling: effects after `•` resolve left-to-right and are not gated by other parts of the effect (rulebook p.23 "Do as much as possible").

## Root cause
Original implementation (2026-05-11 journal) deliberately gated Option B on `hasMoveAndDestroyTarget` — destinations only where an opposing equipped attachment already existed. That treated the destroy half as a prerequisite for the whole branch. Wrong under L→R / complete-as-much-as-possible.

## Fix
1. **Choose stage:** Option B offered whenever `getValidDestinations` is non-empty (always, in city).
2. **Destinations:** any other city site + Home (Maya / `Action_03029` "any location"), exclude current. Not filtered by destroy targets.
3. **After move:** if destination has opposing city attachments → `destroyB` picker; else spend reaction (move-only). Same shape as Yepikhodov `Action_03051`.
4. **`getOpposingAttachmentsAt` / `resolveDestroy`:** `locationInCity` guard — `LOCATION_PLAYER_HOME` is a shared string; Home moves never destroy.

## WHY not keep destroy as a choose-stage gate
Printed text is one Choose-one branch: "move … and destroy …". Conjunction is sequential effects, not "only if both can succeed." Gating availability on the later half denied legal move-only uses.

## Tests
`tests/regression/faf/Reaction_03cd18_Test.php` — both options with deck attachment; move-only offer with empty deck; destinations include Home; move without destroy spends; existing destroy path still passes.

## Follow-up: board location pick — REVERTED
Tried Maya/Penya board location GameState. User reverted: this is a **Reaction** that can fire from whatever events hub is current (recruit today; future abilities could recruit/trigger elsewhere). A dedicated HD state needs `"03cd18"` on **every** possible hub — brittle. `playerReaction` + message-bar `moveB-<location>` buttons work from any hub via `createReactionTransitionEvent`.

Removed: `State_highDramaPhase03cd18`, States const, hub key, faf JS enter/leave/buttons.

## Follow-up: current location is a legal destination
User: "Move to any location should also include the current location."

`getValidDestinations` no longer excludes `$owner->Location`. Stay-put is legal so destroy can hit attachments already at Kalla's recruit site without a relocate.
