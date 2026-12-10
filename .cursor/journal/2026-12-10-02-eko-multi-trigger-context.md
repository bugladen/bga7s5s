# Eko (01182) multiple triggers had no target context

## Report
Dusk, 3 enemy chars (Astrid, Cesca, Vittoria) leaving Eko's location -> 3 identical reaction buttons in the
First Player order screen, then prompts said Astrid, Astrid, Cesca; never Vittoria.

## Root cause
Eko queues one reaction transition per leaver, all with the same internalId (reaction Id). Nothing on the
transition said which enemy it was for. (1) `buildChooseNextReactionChoices` labels = player/card/ability only ->
identical buttons. (2) `getReactionDescription` + `performReaction` always used `TargetCharacterIds[0]`/array_shift, so
whichever trigger the FP picked, the front of the list was used. Same family as 01137 PendingMoves bug, but 01137's
queue only works if resolution order == queue order, which chooseNext breaks.

## Fix (generic plumbing, not Eko-only)
- `EventTransition::$contextId` (default 0 on declaration so old serialized rows unserialize fine) +
  `createReactionTransitionEvent(..., $contextId = 0)`.
- Theah.runEvents stores it in global `TRANSITION_CONTEXT_ID` next to TRANSITION_INTERNAL_ID (added to Game + FakeGame).
- `Reaction::getChooseNextLabelDetail(theah, contextId)` hook; ArgumentsTrait appends it to the choose-next label.
- Eko: contextId = leaving enemy id; description/button/wound/pass use context target (only if the global
  internal id == this reaction's Id, else fall back to front of list). Button now reads "Wound <name>".

## Notes
Other multi-trigger reactions (01137 Predatory Pursuit, 01015, Wardoga...) still have the shift-the-front pattern; could
adopt contextId. Not done - only Eko was reported. Tests: 2 new in Reaction_01182_Test, full suite 6489 pass.
