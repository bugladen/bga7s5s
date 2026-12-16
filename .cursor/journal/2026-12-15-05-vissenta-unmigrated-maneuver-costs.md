# Vissenta — unmigrated Maneuver activation costs

## Question

User asked how many cards with Maneuvers-with-a-cost still don't work with Vissenta after last session's waiver work.

## Answer: 19 cards

Last session migrated only Quick Reflexes (`Maneuver_02059`) to `meetsActivationCosts`. WealthCost already worked via Cooper41 discount. Unmigrated = printed left-of-• "If …" / wound-other gates still hard-coded in `isAvailableToPlayer`, so Maneuver stays grey when unmet → Reaction never offers.

Cards (unique):
`_04058`, `_05Glass`, `_05Glass51`, `_03008`, `_03011`, `_03024`, `_03033`, `_03035`, `_03060`, `_02038`, `_02049`, `_01033`, `_01054`, `_01055`, `_01088`, `_01107`, `_01115`, `_01136`, `_01142`

## Deliberately not counted

- `-N[Thrust/Parry]` costs (`_04007`, `_03009`): Maneuver still offered; waiver of combat-value costs not implemented (different hole).
- Self-wound costs always offered (`_02018`, `_03045`): same — resolve cost, not availability chicken-egg.
- Final Strike / timing / Target • / `-1cost` discount clauses.
- Trait ability gates (Duelist/Sorcerer heading without left-of-• condition) — Pattern D says not waiver-eligible.

## WHY this count

Matches last session unfinished note: migrate Bullet-If gates as touched; until then they don't participate in `canWaive` / optimistic availability.

## Scope of migrating all 19

Not major architecturally — waiver API / Cooper41 / pay-guard already landed. Each card is the same ~15-line reshape as `02059` (move If-gate into `meetsActivationCosts`, optimistic `canWaive` in availability). Volume is the only real cost; a few need care (trait heading vs cost on `02038`/`04058`, wound-other on `03035`). Bulk + regression tests for all 19 = sizable chore, not a redesign. Incremental "as touched" stays the intended path.

## Done — bulk migrate (same session)

User chose full update over as-touched. Migrated all 19 (+ helper `Maneuver::activationCostsMetOrWaivable`).

### Pattern
- Left-of-• → `meetsActivationCosts`
- Trait headings / Gambling / dead-adversary / no-attachment target gates stay in `isAvailableToPlayer`
- Optimistic: `activationCostsMetOrWaivable`

### Special: 03035 wound cost
Availability alone isn't enough — resolve still opened the wound chooser. When `areManeuverActivationCostsWaived` at `EventManeuverActivated`, skip to `03035_2` with `WoundTargetId = 0` and skip the wound event. WHY: "Ignore all costs" includes the wound-other cost, not just the gate.

### Not migrated (still different hole)
`-N[Thrust/Parry]` (`04007`, `03009`) and self-wound always-offered (`02018`, `03045`) — not availability chicken-egg; resolve-cost waiver still unimplemented.

### Tests
Existing Maneuver suites + Cooper41 still green without rewriting — unmet costs + no waiver still grey; trait gates unchanged.

## Follow-up Q — heading restrictions among the 19

User asked how many of the migrated 19 have restrictions *before* the Maneuver cost (e.g. "Duelist Maneuver").

**6 cards** have a non-plain heading:
- Trait-qualified: `_04058` (Sorcerer), `_02038` (Pirate + Duelist — two Maneuver abilities)
- Gambling: `_03008`, `_03011`, `_03033`, `_03060`

Other 13 are plain `<b>Maneuver:</b>` with only left-of-• costs (or wound cost on 03035).
WHY count cards not abilities: the "19" inventory was unique cards; 02038 still counts once even though both of its Maneuvers are trait-gated.

Heading gates were **kept** (not waived by Vissenta) — correct per Pattern D / rulebook qualified abilities.

## Future-agent note (user request)

Documented the Maneuver + Vissenta discipline into skill files so new Maneuvers don't hard-code left-of-• only in `isAvailableToPlayer`:

- create-risk `pattern-c.md` — new section "Vissenta / left-of-• activation costs"; scaffold + Engaged/stat tables updated
- create-risk `SKILL.md` shape rows + checklist **21c** (+ 21b/27 updates)
- create-risk `references.md` — Maneuver.php / IManeuverActivationCostWaiver / 02059 / Cooper41
- create-character Pattern E intro + SKILL Maneuver row + checklist **104c**

WHY skill docs not only journal: journal is private; create-risk Pattern C is what agents open when wiring Maneuvers.

## Pre-commit EventManeuverCanceled (same session)

Commit aborted on `01054`, `01088`, `01115`, `01136` — Vissenta migrate touched them without cancel coverage. All four have no deferred state (resolve queues effect/calc only), so added `// EventManeuverCanceled handler not needed` like `01055`. User still needs to re-stage and retry commit.
