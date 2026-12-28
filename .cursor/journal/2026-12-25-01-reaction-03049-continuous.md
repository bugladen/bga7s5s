# Is Reaction_03049 continuous?

User asked. Short session after Dec 23 Press the Advantage / Tomoe journals — those were bugfixes, unrelated.

## Answer
Yes. `Reaction_03049` is a Continuous Reaction.

Evidence:
- Printed text is unlabelled "After Ekaterina's location is claimed, she may move to a different City location." Unlabelled After…may → no once-per-day cap.
- `handleEvent` checks `isAvailable()` then queues on any `EventLocationClaimed` at her location.
- `performReaction` never calls `$this->setUsed(true)` on a successful move. Comment says so explicitly for the pre-commit grep.
- Pass also does not spend.
- Regression `Reaction_03049_Test.php` asserts `Used` stays false after pass and after a successful move.
- Create-character Pattern D lists this file as the canonical "after location claimed → move self" Continuous Reaction. Contrast opponent-only daily `Reaction_01117`.

No code change. No tests run — question only.
