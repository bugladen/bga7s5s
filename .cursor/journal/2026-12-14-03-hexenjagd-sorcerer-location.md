# Hexenjagd (Reaction_01053) — "that location" is the Sorcerer performer's location

## Report & Ruling
Hexenjagd canceled Pull (`_01172`) illegally when Maxime (`_01069`) performed Pull alone at a location targeting an opposing character at another location.

Official ruling: in *"Reaction: When a Sorcerer ability targets a card • Wound your performer at that location and cancel the effects"*, **"that location"** refers to **the location where the Sorcerer ability was performed** (the sorcerer performer's location), NOT the target card's location. Thus the Hexenjagd performer must be at Maxime's location.

## Root Cause
`Reaction_01053` checked `$target->Location` in all three places:
1. `handleEvent(EventSorcererAbilityStart)`
2. `handleEvent(EventCharacterTargeted)`
3. `getReactionButtonProperties()`

This worked incidentally when target and performer were co-located (Pull the Strand, Sibella, etc.), but broke for cross-location Sorcerer abilities: Pull (`_01172`), Porté Travel (`_01085`), Andriana (`_02001`), and `_02008` (which can target from another city site or Home). It also wrongly blocked Hexenjagd when Pull targeted a character at Home while the sorcerer was in the City with an opposing character.

## Fix
1. **`EventCharacterTargeted` + `EventFactory::createCharacterTargetedEvent`**: added optional `public int $performerId = 0;` (default `0`, backward-compatible with serialized events and callers).
   - **WHY add `performerId` to `EventCharacterTargeted` instead of only reading `Game::CHOSEN_PERFORMER`?** `RiskReaction` Sorcerer abilities (`Reaction_04058` Shield Rite, `Reaction_05Teapot`) fire during an outer action where `Game::CHOSEN_PERFORMER` can still point to an unrelated character at another location. Passing `$performer->Id` directly on `EventCharacterTargeted` from all 9 `ISorcererAbility` emitters (`Action_01172`, `Action_01030`, `Action_01012`, `Action_02008`, `Action_02051`, `Action_04008`, `Reaction_02001`, `Reaction_04058`, `Reaction_05Teapot`) avoids reading stale globals.
2. **`Reaction_01053`**:
   - Added `private string $PerformerLocation = '';` (stashed on offer, cleared on resolution or decline; NOT cleared in `performReaction` cancel so Back-from-pay still renders the right buttons).
   - Added `resolveSorcererPerformerLocation()` — uses `$event->performerId` first, with safe fallbacks (`$source instanceof Character`, `$source instanceof Attachment`, `RequiresPerformerSelected` -> `CHOSEN_PERFORMER`, `$ability->performerId`) for legacy/test events that omit `performerId`.
   - Gated both `EventSorcererAbilityStart` and `EventCharacterTargeted` offers on `$event->theah->locationInCity($performerLocation)` and `getCharactersAtLocationbyPlayerId($performerLocation, $owner->ControllerId)`.
     - **WHY `locationInCity($performerLocation)` instead of `$target->Location != LOCATION_PLAYER_HOME`?** Target at Home is legal to cancel if the sorcerer performed the ability from a City location where you have a character (e.g., Pull from Home). Conversely, a sorcerer performing from Home (`LOCATION_PLAYER_HOME` is shared across players) can never have an opponent's performer at their Home.
   - `getReactionButtonProperties()` uses `$this->PerformerLocation` (with a backward-compatible fallback to `$target->Location` only if `$PerformerLocation === ''` for any in-flight serialized BGA game already mid-prompt at deploy time).

## Tests
Updated `tests/regression/core/Reaction_01053_Test.php` and added 5 cases:
- Pull with lone Maxime at Forum targeting character at Docks -> no offer on `EventCharacterTargeted` or `EventSorcererAbilityStart`.
- Pull with Maxime + opposing `ForumBuddy` at Forum targeting `Mine` at Docks -> offers ONLY `ForumBuddy`, wounds `ForumBuddy`, cancels Pull move on `Mine`.
- Pull from Docks targeting character at Home -> offers character at Docks.
- Sorcerer at Home targeting character in City -> no offer.
- `RiskReaction` (`Reaction_04058`) `EventCharacterTargeted` uses `performerId` over stale `CHOSEN_PERFORMER`.

Full suite (`php tests/run.php`): **6520 passed, 0 failed, 0 errors**.
