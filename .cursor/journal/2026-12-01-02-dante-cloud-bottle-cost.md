# Dante destroy cost survived Cloud Bottle cancel

## Report
Dante City Action: Cloud Bottle cancelled the target → Dante was **not** destroyed. User: destroy is the cost, should still happen.

## Root cause
CharTargeted sweep (seat of Action_01015 / 01019) gated **Destroy Dante + move + ActionResolved** on surviving `EventCharacterTargeted`. Comment literally said "a canceled targeting must not leave Dante destroyed for nothing." That is wrong for printed costs.

Rulebook (Playing a Card): cards with `•` have additional costs that **must be paid before effects can resolve**. Cloud Bottle: destroy this card • **Cancel the effects.** Costs stay paid.

Printed: `Destroy Dante • Move target character to that location.` Destroy = cost; move = effect.

Same wrong seat on Alcee `_01017`, Buratino `_01019`, Great Game `_01015` (Destroy performer • Wound…). `Action_01026` already had the correct pattern (destroy in act, effect on survive).

## Fix
Match Action_01026:
1. `actFromActionWithId`: unEquip + queue destroy **unbatched** (cost), then CharacterTargeted with batchId
2. `handleEvent` survive: effect + ActionResolved only
3. Dante only: stash `CHOSEN_LOCATION` before destroy — destroy is queued ahead of the hook, so owner->Location would be discard by the time the move emits

WHY unbatched destroy: Cloud Bottle `deleteEventBatch` would strip a batched destroy if Action_01020 ran before Terraria in the same dispatch.

WHY not refund cost on cancel: rulebook + Cloud Bottle wording; "destroyed for nothing" was a design fiction from the sweep.

## Tests
Updated Action_01020 / 01017 / 01019 / 01015 suites. 41/41 with Action_01026 sibling.

## Unfinished
None for this ask. Other "Destroy X • …" abilities that still gate the destroy behind CharacterTargeted should be fixed the same way if found — did not audit the full set beyond these four + 01026 already correct.
