# Cesca Reaction_03001 incorrectly targets

## Bug report
Cesca City Reaction wounded Vittoria after Cesca's Sorcery → Vittoria's intervene reaction opened. User: reaction does not "target", so Vittoria should not fire.

## Verdict
Yes — Reaction_03001 is wrongly coded as a targeted ability.

Printed `_03001` Text:
- **City Reaction:** "Wound an opposing character." — no "target"
- **City Action:** "Target an opposing non-Leader • …" — does say target

Rulebook (Target glossary): a card only targets if it specifically uses the word "target."

Code today:
- `Reaction_03001 implements IAbilityThatTargetsCharacters`
- `performReaction` emits `EventCharacterTargeted`
- wound only on survive hook
- tests assert `IAbilityThatTargetsCharacters`

That is exactly what Vittoria (`Reaction_01014`) listens for.

## WHY it got this way
CharTargeted sweep journal `2026-11-27-02` lumped Reaction_03001 with Action_03001 / Cloud Bottle cancel wiring. Emitter-side for cancel (UL/Maryam/Cloud Bottle) without checking printed "target" wording. Action_03001 is correctly targeting; Reaction is not.

Correct precedent: Sniper Eleanor reaction — "No IAbilityThatTargetsCharacters (text says wound, not target)."

## Fix done
- Dropped `IAbilityThatTargetsCharacters` + CharacterTargeted survive hook
- `performReaction` wounds immediately (Sniper seat) after `isValidWoundCandidate`
- WHY rename away from `isValidTargetForAbility`: checklist / pattern-c — that name implies the targeting interface
- Tests: assert NOT instanceof targets; pick emits wound, zero CharacterTargeted
- Action_03001 untouched (printed "Target" — correctly targeting)
- Suites green: Reaction_03001, Action_03001, Card_03001

## Landmine
`create-character/references.md` + `pattern-d.md` still list Reaction_03001 as targeting. Checklist #34 is the real rule. Don't "restore" the interface from those stale refs.
