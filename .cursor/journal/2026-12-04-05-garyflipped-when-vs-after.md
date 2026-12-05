# GaryFlipped When vs After wording

User asked: if Reaction_05GaryFlipped text changes from "When an opposing character is destroyed" to "After an opposing character is destroyed", would the code change?

## Verdict
Display text only. Logic already matches After.

## WHY
Rulebook (Comprehensive ~839–851): When interrupts mid-resolution; After fires after the trigger has occurred. Claim-on-destroy cannot usefully interrupt destroy — it needs the character already gone. Impl listens to `EventCharacterDestroyed` (post-destroy, `runEventHubAfterCards = true`) and queues a reaction transition — same shape as After-destroy cards (`Reaction_01015`, `_01013`, `_03017`) and the When-worded sibling `Reaction_04004`. No Before/When/After event fork for destroy in this codebase.

## Would touch
- `_05GaryFlipped::$this->Text` (and optionally `Reaction_05GaryFlipped::$this->Name`) for copy sync
- Not `handleEvent` / `performReaction`
