## Boar's Guile (01125) Pass disabled

User report: "Pass is not enabled at state planningPhaseResolveSchemes_01125". No server error string matched in repo; the server side is fine (`actFromCardPass` is a PossibleAction on the state, and `_01125::actFromCardPass` always transitions "pass"). The culprit was JS in `OnUpdateActionButtons.7s5s.js`: Pass was greyed out when no city location had Renown.

WHY I removed it: card text is "You MAY add a Renown... If you do not, move a Renown". Declining step 1 is always legal; `_2` already enforces "must move if able" (server throws if any Renown exists; JS disables Pass there only when movable locations exist). The old check looked like a copy of the `_2` logic with the condition inverted. Guess at user intent — if they actually meant the `_4` Pass (disabled while enemies exist, by design), that's unchanged.

No PHP changed, so tests not run.
