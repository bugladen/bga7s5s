# 02026 intervene-without-current-attachment?

## Ask
Can you activate Croc's engage/destroy techniques on challenge when the *current* target has no matching attachment, banking on Intervene bringing in someone who does?

## Answer: No (availability blocks it)

Both `Technique_02026a` and `Technique_02026b` gate `isAvailableToPlayer` on the **current** adversary (`CHOSEN_TARGET` outside duel) having a valid attachment:
- a: `adversaryHasUnengagedAttachment`
- b: `adversaryHasEngagedAttachment`

Challenge technique picker uses `getAvailableCharacterTechniques` → those return false → technique not offered.

## What DOES work (effect side only)

Effect is deferred to `EventGenerateChallengeThreat` + `CHALLENGE_ACCEPTED`. Intervene updates `CHOSEN_TARGET` before that, and `queueAttachmentChooser` re-checks the (possibly new) adversary. So:
- If you *could* activate with original target having a match, then Intervene swaps to someone without → chooser silently skipped (no-op).
- If original has no match → you never get to activate.

## Rules note
Rulebook: activate Technique at challenge issuance; resolve after Accept/Intervene. "Adversary" at resolve = participating enemy. Speculative activate against a future intervenor is a rules/design question — code currently requires a legal current adversary attachment at choose-time.

## Not changing unless asked
User asked "does code currently handle this?" — answer only.

## 2026-12-15 — Soft challenge availability (done)

User agreed: soft-gate attachment check on challenge only.

**Change:** `isAvailableToPlayer` on both a/b still requires Duelist. Attachment presence (`adversaryHasUn/engagedAttachment`) only when `IN_DUEL`. Outside duel → `true`.

**WHY keep duel gate:** adversary fixed; offering a no-target Technique is bad UX.
**WHY drop challenge gate:** activate before Accept/Intervene; final adversary attachments unknown; resolve already re-checks in `queueAttachmentChooser` and fizzles cleanly.

Tests added for challenge-available-without-match + GENERATE_THREAT fizzle when still no match. All 02026 suites green.
