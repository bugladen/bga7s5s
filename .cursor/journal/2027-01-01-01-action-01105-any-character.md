# Action_01105 Drinking Games targeting

User asked whether Action_01105 can target any character at the performer's location or only opposing, and if only opposing, change it to any.

## What I found
Printed text: "If successful, engage target character there." No "opposing."

Mismatch in code:
- `isValidTargetForAbility` already allows any character at the performer's location (location match + not already engaged). Own crew and even the performer would pass a raw `actFromActionWithId`.
- `getArgsFromAction` used `getOpposingCharactersAtLocation`, so the UI only highlighted opposing characters. That's the real player-facing restriction.
- State prompt said "opposing character."

So the answer to the question is: only opposing in the picker, even though server validation was already wider.

Sibling "target character at location" cards (`Action_01152b`) list `getCharactersAtLocation`. Using that.

## Plan
Switch args to all characters at the performer's location, drop "opposing" from the prompt, extend the 01105 suite so own-crew targets are listed and accepted.

WHY not filter engaged from args: existing opposing picker also listed engaged foes and let `isValidTargetForAbility` refuse them. Keep that behavior; this change is about controller, not engage status.

WHY not exclude the performer: the card says target character there, and 01152b includes the performer. Same wording.

## Done
Changed `getArgsFromAction` to `getCharactersAtLocation`. Prompt now says "a character" instead of "an opposing character". Tests cover listing performer/ally/foe, validating own crew, engaging an ally, and still refusing a different location.

`php tests/run.php`: Action_01105 all green. Suite ended 6614 passed, 1 failed — unrelated `Card_05Snek` construct assertion (`parry expected -1, got 1`). `_05Snek::$Parry` is currently 1; test still wants printed −1. Left it alone.

UI: this is BGA Studio PHP, no local browser pass. Frontend just highlights `args.ids`, so widening that array is enough for the picker.

Still true after the change: already-engaged characters can still be highlighted and then rejected on confirm, same as before for opposing targets. Not part of this ask.
