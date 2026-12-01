# Pref 120 Disable Holiday Ambiance

## Ask
Eddie: Halloween/Christmas flags overridden if gamepreferences 120 is set to no.

## What landed
Pref 120 was already added in `gamepreferences.json` (uncommitted) as "Disable Holiday Ambiance" Yes(1)/No(2) default 2, but Holiday.js never read it.

Wired:
- `USER_PREFERENCES_DISABLE_HOLIDAY_AMBIANCE = 120` in `seventhseacityoffivesails.js`
- `isHolidayAmbianceDisabled()` in Holiday.js — true when pref == 1 (Yes)
- `isHolidayHalloween` / `isHolidayChristmas` early-return false when disabled

WHY gate the two `isHoliday*` helpers (not scatter checks): every setup path / duel chase / deck-picker banner already goes through them. Flipping the flags themselves would fight the seasonal deploy toggle.

## Semantics note
Preference name is **Disable** … so override is on **Yes(1)**, not No. Default No(2) = keep CITY_CHRISTMAS/HALLOWEEN. Eddie said "set to no" — if he meant No should kill ambiance, the pref should be renamed to positively-framed "Holiday Ambiance" and the check flipped to `== 2`. Implemented to match the Disable label as written.

## Unfinished
None for this ask. Reload required (`needReload: true`) after changing the pref in BGA UI.
