# Technique_05Cooper text change → move wound +1 Riposte

## Ask
Eddie: Technique_05Cooper text changed; update the technique to match.

## Old vs new
- **Old (implemented):** Wound your Red Hand at this location • +2 Riposte
- **New (`$this->Text` already):** Move a wound from Vissenta to your Red Hand at this location • +1 [Riposte]

## Why this shape
- Still a destination picker (02006 Confirm shape) — wound target is chosen, so heal+wound in `actFromTechniqueWithId`, not at Resolve / not Daniella fixed-self.
- Move = heal Owner then wound Red Hand (Action_02010 / Cesca 03001 recipe). Friendly destination → no CharacterTargeted / canBeWoundedByOpponentAbilities.
- Availability now also needs `$owner->Wounds > 0`. Destinations exclude Owner (source is fixed as Vissenta).
- Riposte +1 (was +2). Name / state prompt updated to "move a wound to".
- Kept createTechniqueTransitionEvent HIGHEST_PRIORITY so picker finishes before Calculate reads Riposte.

## Skill docs
Was the canonical "Wound chosen ally • +N" exemplar. That pattern now points at Technique_02006 only. Added "Move a wound from Owner to Trait • +N" with Cooper as reference (SKILL / pattern-e / checklist 105b / references).

## Tests
`tests/regression/cad/Technique_05Cooper_Test.php` — 10 pass.
