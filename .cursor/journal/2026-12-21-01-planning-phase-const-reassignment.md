# Planning Phase `onApproachCardClicked` `const` Reassignment & `selectedType` Scope Bug

## Root Cause
In `modules/js/EventHandlers.js` inside `onApproachCardClicked` → `'planningPhase'`:
1. Line 46 reassigned `card = this.cardProperties[item.id]`, but `card` was declared `const` on line 25 (`TypeError: Assignment to constant variable`).
2. Line 59 referenced `selectedType`, which was declared `const` inside `if (card) { ... }` on line 28 and out of scope in the third `forEach` (would have thrown `ReferenceError: selectedType is not defined` once line 46 was fixed). That unselect check was also redundant with lines 29–38.

## Fix
- Scoped the loop variables as `const itemCard = this.cardProperties[item.id]` with null guards in both `forEach` loops.
- Removed the redundant out-of-scope `selectedType` unselect check from the third `forEach`.
