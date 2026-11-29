# Comprehensive rulebook as rules source

User asked to note: when referencing game rules, use `misc/Assets/7S5S-Comprehensive-Rulebook.pdf`.

## What I did
Added always-apply Cursor rule `.cursor/rules/comprehensive-rulebook.mdc` so future sessions pull that PDF as the rules source of truth.

Extracted `misc/Assets/7S5S-Comprehensive-Rulebook.txt`; user then asked to delete the PDF and point the rule at the txt only. PDF removed.

WHY always-apply (not globs): rules questions come up while implementing cards, fixing duels, answering bugs — not tied to a file type. Journal alone wouldn't inject into every chat; a rule will.

## Rules Q: Home + leftover threat at round end (p.24–27)

User asked: round ends, one participant moved Home, still has threat — duel continue? leftover?

Per Comprehensive Rulebook:
- Duel ends **only** when neither pool has threat (p.24/26). Location/Home doesn't end it.
- Threat is tied to the character; move takes the pool with them. "Cannot escape threat already in their pool — mitigate or take as wounds" (Moving During a Duel, p.27).
- Resolve Threat (before Round Ends): unmitigated → wounds (RH cap), excess discarded (p.25). So after *their* Resolve Threat step the mover's pool should be empty.
- Absent Adversary (p.27): new threat added while not co-located is discarded. Home is a location adversary can't enter → going Home = absent for *sending* new threat; existing pool still wounds on that character's resolve.
- Kaspar/Soline examples: resolve own leftover as wounds, then move; later thrust to absent adversary discarded.
