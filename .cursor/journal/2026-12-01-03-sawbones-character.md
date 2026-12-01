# _05Sawbones Dmitri Morozov finish

## Classification
Stub Text → two Pattern C Actions (split a/b):
1. **City Action:** Wound your character at this location and target another • heal two wounds
2. **Covert Action:** Send a character in your discard to The Locker • Draw

## WHY decisions
- **Wound is cost (left of •), heal is effect (right of •).** Mirror Dante/01026: queue wound unbatched in `actFromActionWithId`, fire CharacterTargeted alone; heal + ActionResolved only on survive. Cloud Bottle cancel must not refund the wound. Serenissima deliberately defers locker with the effect because cancel would permanently lose a discard card "for nothing" — opposite grammar from wound-as-cost.
- **Two pickers for City Action (Cesca 03001 shape):** step 1 = your characters at location (CHOSEN_CARD); step 2 = another character (IAbilityThatTargetsCharacters, no opposing gate — print says "another" not "opposing"). Back on both steps because cost is not paid until step 2 confirm.
- **Covert b is one-step chooseList** (Serenissima discard UX without second step). No "target" keyword → no CharacterTargeted. Locker + draw + resolved on pick. Characters only (attachments in discard excluded).
- **State ids 405231 / 4052312 / 405232** — CardNumber 23 collides with Vulture's 405023 (same Rum/Quack seat: natural id owned by sibling stub). Documented in States.php.
- **Prototype:** plain strings, no clienttranslate (user asked).

## Files
- `Action_05Sawbonesa.php` / `Action_05Sawbonesb.php`
- States + EVENTS keys `"05Sawbonesa"` / `"05Sawbonesb"` (a_2 local)
- JS cad entering/buttons/leaving
- Regression: `Action_05Sawbonesa_Test` / `Action_05Sawbonesb_Test` (10/10)

## Unfinished
None for this ask. Trait "Surgeon" already in TraitNames. Faction stub says Vodacce with Ussura trait — left as printed in stub.

## Skill update (same day, later)
Folded Sawbones into create-character:
- SKILL shape rows for wound-cost City Action + Covert discard-Character→Locker•Draw
- pattern-c sections + examples table (WHY: wound cost ≠ Cesca move-wound ≠ Quack heal→discard; one-step Covert ≠ Serenissima defer-locker)
- references + checklist 109e/109f + 124/125; CAD id list notes CardNumber 23 dual-HD collision (`405231` sit-past)
- regression coverage lists (rules + CLAUDE.md) add Sawbones
