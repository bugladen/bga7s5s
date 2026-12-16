# Odette + Réputation Méritée while Engaged?

User rules question: can Odette initiate Reputation Meritee (`_01072`) while already Engaged?

## Rules answer
**No.** Card text: "Engage your performer • Pressure…". Rulebook Engaged: a card that must engage as a cost cannot if already engaged.

## Bug confirmed + fixed
`RequiresPerformerSelected` path filtered Leader + `canPressure(INFLUENCE)` only — **no `!$Engaged`**. Legacy branch had the gate; performer-select path lost it. Confirm uses `getPerformersForAction`, so both availability and that list needed the gate.

Fixed like `Action_01030`: `!$leader->Engaged` in `isAvailableToPlayer` + `getPerformersForAction`. Tests: unavailable when Engaged; performers exclude Engaged Leader.

WHY not also throw in handleEvent: framework already rejects performers outside the list; availability hides the action. Matching sibling engage-cost Actions.
