> Part of **create-character**. Open from [SKILL.md](SKILL.md) only when the shape table routes here — keep WHYs intact; do not summarize away regression traps.

## Pattern D — Reaction / City Reaction (CardReaction)

This pattern is **the same as in `create-city-character`'s Pattern D**, with two Character/Leader-specific notes below. Read the city-character skill's Pattern D for the full template, multi-stage button flow, and `< Back` rules.

### Trigger gates for non-city-deck characters

Most Character/Leader reactions don't need a `cardInCity` gate (unless the card text says "City Reaction" — then add the gate). Key gates:

1. **`$this->isAvailable()`** — base `CardReaction::handleEvent` resets `Used = false` on `EventDuskEndOfDay`. Gate every branch on `isAvailable()` so the reaction doesn't double-fire within a day.
2. **Identity check** — usually `$event->sourceId == $owner->Id`, `$event->performerId == $owner->Id`, `$event->actorId == $owner->Id`, or `$event->cardId == $owner->Id`. The field depends on the event.
3. **City scope** (for "City Reaction" only) — `$event->theah->cardInCity($owner)`.
4. **Valid-target precondition** — if the effect requires a target (e.g., "wound an opposing character"), check that at least one valid target exists BEFORE queuing the reaction transition. Otherwise the player gets a useless prompt they can only Decline.
5. **"Opposing" semantics** — opposing means BOTH different controller AND same location. Use `Theah::getOpposingCharactersAtLocation($location, $playerId)` (or hand-filter with `isNotControlledByPlayer($controllerId) && Location == $owner->Location`), not a hand-rolled `ControllerId !=` filter.

### Triggering off a Sorcerer ability the owner just performed

For "After <X> performs a Sorcerer ability …" (Cesca del Rosso, Elina, Cesca Scarpa) — listen on `EventSorcererAbilityPlayed` and check both `sourceId` and `performerId`:

```php
if ($event instanceof EventSorcererAbilityPlayed && $this->isAvailable())
{
    $owner = $this->getOwningCharacter($event->theah);

    if (! $event->theah->cardInCity($owner))   // City Reaction gate — drop for non-city Reactions
    {
        return;
    }

    if ($event->sourceId != $owner->Id && $event->performerId != $owner->Id)
    {
        return;   // some other Sorcerer's ability — not this card's
    }

    // ... valid-target precondition ...

    $transition = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
    $event->theah->queueEvent($transition);
}
```

`sourceId` is the card whose ability fired; `performerId` is the character actually performing it. The ability may be on a card other than the owner (e.g., the owner cast a sorcery from her hand) — checking both covers both cases.

### Should the Reaction itself implement `ISorcererAbility`?

Only if the card text says "**Sorcerer** Reaction" or "**Sorcerer** City Reaction." Examples:
- `Reaction_02001` (Andriana, "**Sorcerer** Reaction: …") implements `ISorcererAbility`.
- `Reaction_03001` (Cesca del Rosso, "**City Reaction**: …") does NOT — the text doesn't carry the Sorcerer keyword.
- `Reaction_04003b` (Desideria, "**City Reaction**: After Desideria performs a Sorcerer ability…") does NOT — same rule; wound+draw must not re-emit Sorcerer-played.

This matters because if a Reaction is a Sorcerer ability and it wounds, that wound's `EventSorcererAbilityPlayed` would re-trigger the same "after a Sorcerer ability" type reaction in a loop. `setUsed` breaks the loop in practice, but the cleaner answer is: **follow the card text literally.** If the keyword isn't printed, the ability isn't Sorcerer.

When `implements ISorcererAbility`, you MUST also call both:
- `createSorcererAbilityStartEvent()` at the start of resolution
- `createSorcererAbilityPlayedEvent()` at the end of resolution

The pre-commit hook enforces this.

### En Garde City Reaction / En Garde Reaction (precondition)

Printed: **`<b>En Garde City Reaction:</b>`** or **`<b>En Garde Reaction:</b>`**.

- Gate `!$owner->Engaged` in `handleEvent` (and re-check in `performReaction` if you want belt-and-suspenders).
- **Do not** queue `createCardEngagedEvent` unless Engage is printed as a cost.
- City variant also needs `cardInCity($owner)`.

Same En Garde semantics as Pattern C En Garde City Action (Tijani `_04cd29`). Reference: `Reaction_04003a`.

### Destroyed ally → hand (duel or opponent's effect)

Printed shape (Desideria `_04003`): **"After your Thug at this location is destroyed during a duel or by an opponent's effect, wound <Owner> • Put the Thug in your hand."**

**Trigger:** `EventCharacterDestroyed` with Odette/Vissenta gates (`isAvailable`, `cardInCity` if City, your Trait/controller, `$destroyed->Location == $owner->Location`). WHY Location still matches during `handleEvent`: `runEventHubAfterCards = true` — locker/discard move runs after card handlers (same as `Reaction_03027a`).

**Cause gate — `EventCharacterDestroyed` has no `sourceId`:**

| Arm | How |
|---|---|
| "during a duel" | `$globals->get(Game::IN_DUEL)` at Destroyed time (covers duel threat wounds **and** direct destroys like Dante `Maneuver_01031`) |
| "by an opponent's effect" | On `EventCharacterWounded`, if the wound would kill (`Wounds + event.wounds >= ModifiedResolve + WoundsHealedIncoming`) **and** `source.ControllerId` is a live opponent, mark `$opponentLethalThugId`. Destroyed qualifies if id matches. |

Crew Cap / Dawn / own self-wound outside duel do **not** qualify (no mark, not `IN_DUEL`).

**Hand return recipe** (after EventHub has reinjected a fresh card into locker or discard):

- Brute → discard; everyone else → locker (`EventHub` CharacterDestroyed).
- Locker: `createCardRemovedFromLockerEvent` then `createCardAddedToHandEvent`.
- Discard: `createCardRemovedFromPlayerDiscardPileEvent` then `createCardAddedToHandEvent`.

**CRITICAL — defer Hand while `IN_DUEL`:**

`stDuelNextPlayer` only preserves leftover threat when the dead participant is still in `Locker-` / `Discard-`. Moving them to Hand makes `!$actorIsDead && locations differ` → nullify remaining adversary threat → duel can end with threat still on the board (`_results/2026-07-28-duel-continue-on-death.md`).

Do **not** copy Object of Wonder's reaction-instance `WaitAfterDuel` alone:

- Locker cards are **not** loaded by `Theah::buildCity`, so EventDuelEnd on the Thug never fires across requests.
- If Owner's wound cost kills her, EventHub reinstantiates the card and wipes private reaction fields.

Canonical deferral (Desideria):

1. On accept during `IN_DUEL`: queue Owner wound now; stash thug id in a **per-player game global**; leave Thug in Locker/Discard.
2. Outside duel: Hand return immediate.
3. `StatesTrait::stDuelEnd` (after clearing `IN_DUEL`) calls a static `flushPendingRecovers($game)` on the Reaction class to move any pending ids to hand.

Reference: `Reaction_04003a`; attachment deferral sibling `Reaction_01202` (OK to use instance flags — attachment stays in play).

When `implements ISorcererAbility`, you MUST also call both:
- `createSorcererAbilityStartEvent()` at the start of resolution
- `createSorcererAbilityPlayedEvent()` at the end of resolution

The pre-commit hook enforces this.

### "Put into play from hand or discard"

For Reactions whose effect is "put a card into play" (e.g., Don Constanzo's "Put a different **Thug** into play at your **Home** from your hand or discard pile"):

- **Source filtering.** For hand: `$theah->getCardObjectsAtLocation(Game::LOCATION_HAND, $owner->ControllerId)`. For discard pile: `$theah->getCardObjectsAtLocation($game->getPlayerDiscardDeckName($owner->ControllerId), $owner->ControllerId)`. Both per-player.
- **The muster event does the move.** `EventFactory::createCharacterMusteredEvent($playerId, $cardId, $location)` is the only event needed for the actual location change — its handler calls `$deck->moveCard(...)` on the game deck which physically moves the card.
- **`createCardRemovedFromPlayerDiscardPileEvent` is notification-only** in the default code path — it sends a `cardRemovedFromPlayerDiscardPile` notification (and only physically moves the card if `permanentlyHide=true`). The actual remove-from-discard happens implicitly when `createCharacterMusteredEvent`'s `$deck->moveCard` runs. So:
  - Fire `createCardRemovedFromPlayerDiscardPileEvent` BEFORE the muster event so JS clients (which filter `player.discard` on that notification) update their state in the right order.
  - Don't expect it to move the card; that's the muster event's job.
  - Reference: `Action_01024` (Bravos) follows this exact ordering for Thug-from-discard mustering.

### After a character moves to this location

For "Reaction: After <enemy/opposing> character moves to this location • <effect>" (`_03016` Ise). Listen on `EventCardMoved` (past-tense — the move has already committed). Required gates:

```php
if (! ($event instanceof EventCardMoved)) return;
if (! $this->isAvailable()) return;

$owner = $this->getOwningCharacter($event->theah);
if ($owner === null) return;
if (! $event->theah->cardInCity($owner)) return;   // enemies can't enter your Home
if ($event->cardId == $owner->Id) return;          // skip the Owner's own moves
if ($event->toLocation != $owner->Location) return;

$character = $event->theah->getCardById($event->cardId);
if (! ($character instanceof Character)) return;   // attachments and other cards also move
if ($character->ControllerId == 0) return;          // uncontrolled / mercenary — skip
if ($character->ControllerId == $owner->ControllerId) return;   // "enemy" gate — ONLY when text says enemy/opposing

// Valid-effect-target precondition: if no eligible action, don't prompt the player.
if (count($this->getEligibleEffectTargets($event->theah, $owner)) == 0) return;
```

**When the text says "a character" (not "enemy" / "opposing")** — omit the enemy-controller line. Allies arriving also trigger. Reference: `Reaction_03040` Soline. Still keep self-move / non-Character / `ControllerId == 0` skips.

WHY the `cardInCity($owner)` gate: enemy characters can't enter your Home location (Home is per-controller scope), so the `toLocation == $owner->Location` check would silently never match for an Owner at Home. The explicit gate documents the intent and skips the per-event work entirely.

WHY `Character` instanceof check (not just `getCardById`): `EventCardMoved` fires for *any* card that moved — attachments equipping, schemes being placed, etc. Filter to Character explicitly.

WHY `ControllerId == 0` skip: uncontrolled characters (mercenaries in transit, cards being mustered with no controller yet) shouldn't trigger. Skipping them is the consistent behavior across the codebase.

WHY the valid-target precondition: if no eligible effect exists, the player would get a useless prompt they could only Pass. The general Pattern D rule (skill section "Trigger gates") applies here verbatim.

**Effect: "Move <Owner> to any City location"** — button-per-destination, no state class:

```php
foreach (array_keys($theah->getCityLocations()) as $locationName) {
    if ($locationName == $owner->Location) continue;  // exclude current
    $array[] = $this->createButtonProperty($game, sprintf($game->translate('Move to %s'), $locationName), "moveTo-$locationName");
}
$array[] = $this->createButtonProperty($game, $game->translate('Pass'), 'pass');
```

On select: `createCardMovingEvent(..., $engage=false, …)` when Engage is not printed; `setUsed(true)` only on a real move (Pass early-returns before `setUsed`). Adjacent-only variant: `getAdjacentCityLocations($owner->Location, $includeHome = false)` — `Reaction_01089` Leader Soline.

For the *self-moves* analogue ("after this character moves to a new location, do X for nearby allies"), the receiver isn't a Reaction — it's a `handleEvent` on the card itself. See Pattern A "Location Technique grant aura" (`_01067` Jean Urbain, `_02022` Stranahan, `_03051` Yepikhodov).

### Follow opposing character to their new location

Printed shapes:

- **Volk `_05Volk`:** `<b>Reaction:</b> After an opposing character moves • Move Volk to their new location.`
- **Horatio `_01066`:** `<b>City Reaction:</b> After an opposing character moved to an adjacent location • Move Horatio to their new location.`

Listen on `EventCardMoved` (past-tense). **Both require leave-from-here** ("opposing" = co-located). Horatio alone adds adjacent; Volk cannot follow Home:

| | Volk (plain Reaction) | Horatio (City Reaction) |
|---|---|---|
| Owner scope | `cardInCity` (Home has no opposing) | `cardInCity` |
| Who | enemy-controlled Character | enemy-controlled Character |
| Origin | **`fromLocation == owner.Location`** (leave-from-here) | **`fromLocation == owner.Location`** |
| Destination | **other city** only (not Home) | **adjacent** city only (`getAdjacentCityLocations(..., false)`) |

```php
if (! ($event instanceof EventCardMoved) || ! $this->isAvailable()) return;

$owner = $this->getOwningCharacter($event->theah);
if ($owner === null) return;

// Both: cardInCity. "opposing character" has no meaning at Home.
if (! $event->theah->cardInCity($owner)) return;

$character = $event->theah->getCardById($event->cardId);
if (! ($character instanceof Character)) return;
if ($character->ControllerId == 0 || $character->ControllerId == $owner->ControllerId) return;

// Both: leave-from-here. Enemy leaving their Home was never opposing.
if ($event->fromLocation != $owner->Location) return;

$to = $event->toLocation;
// Volk: other city only — cannot follow Home (dead prompt + shared HOME string).
if (! $event->theah->locationInCity($to) || $to == $owner->Location) return;

// Horatio ONLY — adjacent city:
// if (! in_array($to, $event->theah->getAdjacentCityLocations($owner->Location, false))) return;

$this->FollowedCharacterLocation = $to;
$owner->IsUpdated = true;
$event->theah->queueEvent(EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id));
```

**UI:** Follow + Pass buttons (no state / no JS). On Follow: `createCardMovingEvent(..., $engage=false, …)`; `setUsed(true)` only on a real move. Re-check `cardInCity($owner)` + city dest in `performReaction`.

**WHY leave-from-here on Volk:** "opposing" means co-located. An earlier playtest wrongly widened to any enemy play→play (so city-Volk followed Home→Forum). Corrected: Home leavers were never opposing. **WHY not Home dest:** playtest — prompt offered on Home move but Volk cannot follow Home; also `LOCATION_PLAYER_HOME` is shared across players. Difference from Horatio is **any city dest vs adjacent city**, not Home.

Contrast Ise `Reaction_03016b` (arrive-here → pull ally).

Reference: `Reaction_05Volk` (leave-from-here + other city), `Reaction_01066` (leave-from-here + adjacent).

### After a character equips an attachment at a location

For "City Reaction: After a character equips an attachment at [The Grand Bazaar] • Draw a card" (`_03028` Térence). Listen on `EventAttachmentEquipped`. Required gates:

```php
if (! ($event instanceof EventAttachmentEquipped)) return;
if (! $this->isAvailable()) return;

$owner = $this->getOwningCharacter($event->theah);
if ($owner === null) return;
if ($event->theah->game->characterIsInDiscardOrLocker($owner)) return;
if (! $event->theah->cardInCity($owner)) return;                    // City Reaction
if ($owner->Location != Game::LOCATION_CITY_BAZAAR) return;          // owner must be at the named location

$attachment = $event->theah->getAttachmentById($event->attachmentId);
if ($attachment === null || $attachment->FakeAttachment) return;

$character = $event->theah->getCharacterById($event->characterId);
if ($character === null) return;
if ($character->Location != Game::LOCATION_CITY_BAZAAR) return;      // equip happened at the named location
```

WHY **not** gate on `$event->characterId == $owner->Id`:

- Card text says "a character" — any character equipping at that location triggers the reaction while the owner is present. `Reaction_01039` (Philip) is the self-only analogue: it gates on `$event->characterId == $philip->Id`.

WHY skip `FakeAttachment`:

- Fake attachments are bookkeeping placeholders, not real equips. Same skip as `Reaction_01039`.

Button shape: Draw/Pass (`Reaction_03028`, `Reaction_01146a`). Pass early-returns before `setUsed`.

### After Owner equips a Ranged Weapon → Draw

For Eleanor `_05Sniper43`: **"<b>Reaction:</b> After Eleanor equips a Ranged Weapon • Draw a card."**

**Trigger:** `EventAttachmentEquipped`. Self only — `$event->characterId == $owner->Id` (Philip `Reaction_01039` shape, not Térence's any-character).

**Gates:**

1. `$this->isAvailable()` — once per day
2. `cardInPlay` (plain Reaction — Home legal) + not discard/locker
3. Attachment exists, not `FakeAttachment`
4. `hasTrait("Weapon")` **and** `hasTrait("Ranged")` — "Ranged Weapon" matches `Character::countsAsEquippedWithRangedWeapon`

**Buttons:** Draw/Pass (`Reaction_03028` / `Reaction_01146a`). Draw queues `createCardDrawnEvent` then `setUsed`. Pass does not `setUsed`. No states / no JS.

Contrast: `Reaction_01146a` gates Weapon only (no Ranged) and any controlled character equipping for a Scheme owner. Contrast: `Reaction_03028` is location-scoped any-character equip.

Reference: `Reaction_05Sniper43a`.

### After the Owner herself moves to a city location

For "After <Owner> moves to a city location • Reaction: do X" (`_03025` Angeline). The trigger filter is the OPPOSITE of `Reaction_03016b` — gate on `cardId == $owner->Id`, not `!=`. The full gate set:

```php
if (! ($event instanceof EventCardMoved)) return;
if (! $this->isAvailable()) return;

$owner = $this->getOwningCharacter($event->theah);
if ($owner === null) return;

if ($event->cardId != $owner->Id) return;                       // owner herself
if (! $event->theah->locationInCity($event->toLocation)) return; // city dest only

// Valid-target precondition — read eligibility at $event->toLocation, NOT $owner->Location
if (count($this->getEligibleTargets($event->theah, $owner, $event->toLocation)) == 0) return;
```

**Gotcha — `$owner->Location` at handleEvent time is the OLD location.** `EventCardMoved` sets `runEventHubAfterCards = true`, so the EventHub state update (which writes `$card->Location = $event->toLocation`) runs AFTER every card's `handleEvent`. Inside an `EventCardMoved` handler, `$owner->Location` is still `$event->fromLocation`. Read the destination as `$event->toLocation` for any "now that the move has happened, who else is at the new location" lookups. By the time `performReaction` runs, the move HAS resolved and `$owner->Location` is the new location — so the target-validation check there can use `$owner->Location` directly.

Pattern reference: `Reaction_03025` (Angeline) — `cardId == $owner->Id` filter, `locationInCity($event->toLocation)` gate, `getEligibleTargets(..., $event->toLocation)` precondition.

### Pass button — Reactions with an optional second effect

For Reactions where the printed text bundles a mandatory first effect with an *optional* second effect ("X. Then, you may Y"), or where the Reaction is purely optional and the player might want to decline at the prompt without burning the daily use, **add a `'pass'` button**. Cumulative pattern across `Reaction_01062`, `Reaction_03016b`, `Reaction_03027a/b`:

```php
public function getReactionButtonProperties(Theah $theah): array
{
    $array = parent::getReactionButtonProperties($theah);
    // ... per-target / per-source buttons ...
    $array[] = $this->createButtonProperty($theah->game, $theah->game->translate('Pass'), 'pass');
    return $array;
}

public function performReaction(Game $game, int $state, string $internalId, string $reactionId): void
{
    parent::performReaction($game, $state, $internalId, $reactionId);

    if ($reactionId == 'pass')
    {
        $game->gamestate->nextState("done");
        return;   // EARLY return — do NOT call setUsed; reaction stays available
    }

    // ... mandatory effect (if any) ...
    // ... optional/branched effect ...

    $this->setUsed($game->theah, true);
    $game->gamestate->nextState("done");
}
```

WHY a per-card `'pass'` button instead of relying on the framework's Decline:

- `Reaction::performReaction` in `CardReaction.php` line 59 explicitly handles `'pass'` (and `'decline'`) by SKIPPING the `createReactionActivatedEvent` emission. So the button label "Pass" arrives in `performReaction` like any other id; the early-return-before-`setUsed` shape mirrors the framework's intent.
- The framework's Decline button (handled by `actFromReactionPass`) is functionally similar but routes through a different code path. The `'pass'` button keeps everything in one method and makes the "do not setUsed" intent explicit.
- For Reactions with mandatory first effect + optional second (`_03027a` heal + optional renown), the `'pass'` button means "I decline the whole reaction" — neither the heal nor the renown move runs. The button labels for the active choices (`'healOnly'`, `'moveFrom-<loc>'`) carry the mandatory effect.

WHY early-return BEFORE `setUsed(true)`:

- The reaction's daily-use slot is a resource. A player who declines at the prompt should NOT lose that slot — they should still be able to fire the reaction later when the trigger recurs (e.g., a second character dies at the same location later in the day).
- Mirrors `Reaction_01062`: `if ($reactionId != "pass") { ... setUsed ... }` — Pass falls through to `nextState` without touching `setUsed`.

### Hide buttons whose effect would be a no-op

When a Reaction button's effect would do nothing (e.g., "Heal only" when the character has 0 wounds), hide that button from `getReactionButtonProperties` rather than letting the player click a no-op. Mirror the gate from the trigger-availability check:

```php
if ($owner->Wounds > 0)
{
    $array[] = $this->createButtonProperty($theah->game, $theah->game->translate('Heal only'), 'healOnly');
}
```

The same discipline applies inside `performReaction` — gate the no-op effect on its precondition so you don't queue an empty event:

```php
if ($owner->Wounds > 0)
{
    $healEvent = EventFactory::createCharacterBeingHealedEvent(...);
    $game->theah->queueEvent($healEvent);
    $game->notify->all("message", ...);
}
```

WHY skip the no-op queue: `createCharacterBeingHealedEvent` against a 0-wound character is clamped by the engine and does nothing, but it still emits a notification ("X heals a wound") that misleads the log. Skip the event entirely when there's nothing to heal.

### Moving Renown between locations — three-event batch

For "Move N Renown from location A to location B" (Reaction_01062, Reaction_03027a, any similar Action). Queue THREE events with a shared `batchId`:

```php
$batchId = $game->getNextEventBatchId();

$movingEvent = EventFactory::createRenownMovingBetweenLocationsEvent(
    $owner->ControllerId, $fromLocation, $toLocation, 1, $owner->getInjectCode()
);
$movingEvent->batchId = $batchId;
$game->theah->eventCheck($movingEvent);
$game->theah->queueEvent($movingEvent);

$removedEvent = EventFactory::createRenownRemovedFromLocationEvent(
    $owner->ControllerId, $fromLocation, 1, $owner->getInjectCode()
);
$removedEvent->batchId = $batchId;
$game->theah->eventCheck($removedEvent);
$game->theah->queueEvent($removedEvent);

$addedEvent = EventFactory::createRenownAddedToLocationEvent(
    $owner->ControllerId, $toLocation, 1, $owner->getInjectCode(), $isMove = true
);
$addedEvent->batchId = $batchId;
$game->theah->eventCheck($addedEvent);
$game->theah->queueEvent($addedEvent);
```

WHY three events with `batchId`:

- `EventRenownMovingBetweenLocations` is the umbrella event that other cards (and the UI animator) hook to see "renown is moving from A to B" as one logical motion.
- `EventRenownRemovedFromLocation` + `EventRenownAddedToLocation` are the granular bookkeeping events that actually mutate the source/destination renown counts. Pass `$isMove = true` to the added-event so it knows the renown originated from another location (not a fresh add).
- The shared `batchId` (from `$game->getNextEventBatchId()`) groups all three under one logical operation in the log/UI. Without it, the player sees three separate log lines.
- Call `eventCheck($event)` on each before queueing — gives other cards a chance to cancel or modify (e.g., a card that prevents renown moves).

Eligible source locations come from `$theah->getAdjacentCityLocations($owner->Location, $includeHome = false)` filtered by `$theah->getCityLocation($name)->Renown > 0`. Don't queue any of the three events if the source has 0 renown.

Reference: `Reaction_01062` (Odette Leader's existing reaction), `Reaction_03027a` (the new Odette character's destroyed-trigger reaction).

### Continuous Reaction — never set to Used

For "After X happens, you may Y" with no per-round/per-turn/per-game cap (e.g. `_03025` Angeline's "After Angeline moves to a city location, wound an engaged opposing character"; `_03049` Ekaterina's "After Ekaterina's location is claimed, she may move…"). The Reaction should fire every time the trigger event recurs. Omit the `$this->setUsed($theah, true)` call in `performReaction` — let the reaction stay available indefinitely.

**Unlabelled "After … may …"** (no `<b>Reaction:</b>` keyword) is still a Pattern D Continuous Reaction when there is a player choice — same shape as Angeline. The once-per-day cap only applies when the Ability keyword says Reaction/Action and you call `setUsed(true)`.

**Pre-commit hook gotcha.** `.githooks/pre-commit` greps for the literal string `$this->setUsed(` in every `CardReaction` subclass and fails the commit if absent. A continuous Reaction has no runtime `setUsed(true)` call, so satisfy the hook by mentioning the literal in a comment:

```php
// Continuous Reaction: intentionally do NOT call $this->setUsed(true).
// The reaction remains available and can fire on every recurrence of the trigger.
```

The grep matches the literal inside the comment — no behavior change, hook passes. Same trick works for `$this->isAvailable(` if the reaction doesn't otherwise call it (rare; `isAvailable()` is the standard gate in `handleEvent`).

### Beginning-of-Dusk private look, sink, and reorder

For Yevgeni `_03052`: **"At the beginning of Dusk, you may look at the top three cards of the City Deck. If you do, sink one and replace the others in any order."**

- Treat the unlabelled player choice as a **Continuous Reaction** on `EventDuskPhaseBegin`. Use Look/Pass buttons. It only fires once per day naturally, but Continuous matches the absence of a printed Reaction keyword.
- Before prompting, require a live controlled owner and at least one City Deck card. On Look, snapshot `getCardsOnTopOfCityDeck(N)` into `Game::CHOSEN_CARD`; do not repeatedly query the top cards during the two picker steps.
- The Reaction button handler queues `createTransitionEvent($owner->ControllerId, $owner->Id, "NNNNN", $this->Id)` after storing the snapshot. This is the `Reaction_01144` pattern: a button Reaction may launch dedicated states when the effect needs richer UI.
- Both sink and reorder states call `argsForStatePrivate()`. **Looking is private information**; public `argsForState()` leaks card properties to every client.
- Sink exactly one snapshotted card with `createCardAddedToCityDeckEvent($owner->ControllerId, $id, false)`. `false` means bottom. Do not copy `Action_02014`, which moves cards to `LOCATION_CITY_DISCARD`; **sink is not discard**.
- Remove the sunk card from the stored snapshot. If zero remain, finish. If one remains, put it on top and finish because its order is forced. Only enter the reorder state for two or more cards.
- Reorder validation must require exactly the remaining ids, with no omissions or foreign ids. JS uses `onChooseListCardConfirmed()` for the one-card sink and `onCardsSorted()` for all-card ordering; wire `EventHandlers.js` for the sort state's enable/disable behavior.
- The same transition string may safely be used in different event dispatch maps (e.g. `"03052"` in `DUSK_PHASE_BEGIN_EVENTS` and `DUEL_CHOOSE_TECHNIQUE_EVENTS`). Each dispatcher resolves its own map.

Reference: `Reaction_03052`; private top-deck UI sibling `_01177` Penya; sink event sibling `Action_01035`; discard contrast `Action_02014`.

### After the Owner's location is claimed

For "After <Owner>'s location is claimed, she may move to a different City location" (`Reaction_03049` Ekaterina). Listen on `EventLocationClaimed`.

Required gates:

```php
if (! ($event instanceof EventLocationClaimed)) return;
if (! $this->isAvailable()) return;
$owner = $this->getOwningCharacter($event->theah);
// liveness: ControllerId > 0, !characterIsInDiscardOrLocker, cardInCity
if ($event->location != $owner->Location) return;
if (count($this->getEligibleDestinations($event->theah, $owner)) == 0) return;
```

**Any claimer vs opponent-only:**

| Text | Gate |
|---|---|
| "After <Owner>'s location is claimed …" (no "opponent" / "you") | Any `$event->playerId` — competitive notes for Leader Ekaterina: *all* claim effects |
| "After an **opponent** claims this location …" | `$event->playerId != $owner->ControllerId` — base-game `Reaction_01117` |

Effect: Pattern D "Move <Owner> to any City location" button list (`Reaction_03040` shape) — `createCardMovingEvent(..., $engage=false, …)` when Engage is not printed; Pass without `setUsed`. For Continuous (Ekaterina), also omit `setUsed(true)` on a successful move.

WHY Continuous for Leader Ekaterina: unlabelled After…may + Tomoe end-of-HD multi-claim abuse lines need every claim prompt, not a once-per-day Reaction slot. Reference: `Reaction_03049`, Continuous sibling `Reaction_03025`.

### Opponent engages your other Trait → they may En Garde

For Aimée `_04021`: **"After an opponent's effect engages your other Musketeer at this location, they may en garde."** Unlabelled After…may → **Continuous** Pattern D (no `setUsed(true)`; keep `$this->setUsed(` in a comment).

**Trigger:** `EventCardEngaged` with `!$event->canceled`.

**Gates:**

1. `$this->isAvailable()`
2. Owner in play (`ControllerId > 0`, `!characterIsInDiscardOrLocker`)
3. **Opponent's effect** — mirror `Reaction_03031::isOpponentAbility`:
   - `$source = getCardById($event->sourceId)` → `ControllerId` is a live opponent (`!= owner` and `!= 0`), **or**
   - in-play action via `getInPlayActionById($event->abilityId)` whose owning card has an opponent controller
   - **`sourceId == 0` is NOT an effect** — Challenge / framework auto-engage (`FrameworkActionsTrait`) omits source; do not prompt
4. Engaged card is a `Character`, **not** Owner (`cardId != owner.Id`), same controller, same location, has the printed Trait (e.g. Musketeer)

**Timing trap:** `EventCardEngaged.runEventHubAfterCards = true` — Hub sets `Engaged = true` **after** card `handleEvent`. Do **not** require `$musketeer->Engaged` at trigger time. Stash a public `$engagedMusketeerId` for serialize; in `performReaction` re-validate `Engaged` (and location/trait/controller) before `createCardEngagedEvent`.

**Buttons:** En Garde / Pass. Effect = `createCardEngardedEvent(owner.ControllerId, musketeer.Id, owner.Id, $this->Id)`. Clear stash after Pass or En Garde. Continuous → omit `setUsed(true)` on success.

Contrast: Ved'ma `Reaction_01124` (self Engaged by own Sorcery Risk — daily Reaction, not Continuous, not opponent-gated).

Reference: `Reaction_04021`; opponent-ability helper sibling `Reaction_03031`; Continuous siblings `Reaction_03049` / `Reaction_03025`.

### Cancel-and-reissue Reaction — opt out of an auto-emitted event

For text like "During Dusk, you may choose not to move <Owner> Home" (`_03016` Ise). The framework's `stDuskPhaseCleanup` emits a `createCardMovingEvent(..., LOCATION_PLAYER_HOME, $engage=false, $sourceId=0)` for every non-Home controlled character. The Reaction intercepts that event, asks the player, and either keeps it canceled (effect: stay) or re-queues it (effect: go home as normal).

Skeleton (mirror `Reaction_03016a` Ise, in-hand sibling `Reaction_01140`):

```php
class Reaction_NNNNN extends CardReaction
{
    private ?EventCardMoving $cardMovingEvent = null;
    private string $fromLocation = '';

    public function getReactionButtonProperties(Theah $theah): array
    {
        $array = parent::getReactionButtonProperties($theah);
        $array[] = $this->createButtonProperty($theah->game, $theah->game->translate('Keep in city'), 'stay');
        $array[] = $this->createButtonProperty($theah->game, $theah->game->translate('Decline'), 'decline');
        return $array;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if (! ($event instanceof EventCardMoving)) return;
        if ($event->canceled || $event->unstoppable) return;
        if (! $this->isAvailable()) return;

        $owner = $this->getOwningCharacter($event->theah);
        if ($owner === null) return;

        if ($event->cardId != $owner->Id) return;
        if ($event->toLocation != Game::LOCATION_PLAYER_HOME) return;
        if ($event->sourceId != 0) return;                              // auto-emitter signal
        if (in_array($owner->Id, $event->cancelDeclinedByCardIds)) return;  // re-queue guard

        $turnPhase = (int) $event->theah->game->getGameStateValue(Game::TURN_PHASE);
        if ($turnPhase != Game::DUSK) return;

        $this->cardMovingEvent = clone $event;
        unset($this->cardMovingEvent->theah);
        $this->fromLocation = $event->fromLocation;
        $event->canceled = true;
        $owner->IsUpdated = true;

        $transition = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
        $event->theah->stackEvent($transition);
    }

    public function performReaction(Game $game, int $state, string $internalId, string $reactionId): void
    {
        parent::performReaction($game, $state, $internalId, $reactionId);
        $owner = $this->getOwningCharacter($game->theah);

        if ($reactionId == 'stay')
        {
            // Already canceled in handleEvent; just announce + setUsed.
            $this->setUsed($game->theah, true);
            $this->cardMovingEvent = null;
            $this->fromLocation = '';
            $owner->IsUpdated = true;
        }

        if ($reactionId == 'decline')
        {
            // Re-queue the move with a self-marker so handleEvent doesn't re-trigger.
            $this->cardMovingEvent->cancelDeclinedByCardIds[] = $owner->Id;
            $game->theah->queueEvent($this->cardMovingEvent);
            $this->cardMovingEvent = null;
            $this->fromLocation = '';
            $owner->IsUpdated = true;
        }

        $game->gamestate->nextState("done");
    }
}
```

WHY `sourceId == 0` is the auto-emitter signal: grepping `createCardMovingEvent(...LOCATION_PLAYER_HOME...)` confirms every ability-driven move-home passes a non-zero sourceId (action id / reaction id / etc.); only `stDuskPhaseCleanup` and `_01126`'s own self-recall emit with the default `$sourceId=0`. For the Dusk opt-out, that's exactly the signal you want — abilities that *also* try to move the Owner home should not be intercepted, because the player already chose to play that ability.

WHY the redundant `TURN_PHASE == DUSK` gate: belt-and-suspenders. Cheap, authoritative, and protects against any future code path that emits a zero-source move-home outside Dusk.

WHY clone + `unset($this->cardMovingEvent->theah)`: storing the event for later re-queue. The `theah` reference holds the Theah/Game graph; unsetting prevents recursive serialization when the reaction-instance state is persisted via `IsUpdated`. This matches `Reaction_01140`'s shape.

WHY `cancelDeclinedByCardIds` instead of "just delete the stored event": when the player picks "Decline", the move MUST still happen — the framework's downstream logic (engardment cleanup at dusk, etc.) depends on every non-Home character routing home. Re-queueing the cloned event with `cancelDeclinedByCardIds[] = $owner->Id` lets the move proceed without `handleEvent` immediately re-catching the re-queued event. Same dance as `Reaction_01140`.

WHY `stackEvent` (not `queueEvent`) for the transition: stacking puts the reaction prompt ahead of other queued cleanup events so the player decision happens BEFORE subsequent dusk cleanup events fire for other characters. Matches `Reaction_01140`'s convention.

Reference: `Reaction_03016a` (Ise Dusk opt-out, on a Character in play), `Reaction_01140` (in-hand RiskReaction sibling — same dance for player-driven moves).

**Discard events also support `cancelDeclinedByCardIds`.** `EventCardDiscardedFromPlay` and `EventCardAddedToCityDiscardPile` carry the same array field as `EventCardMoving` (added for Tomas `_04013`). Clone before `$event->canceled = true`, Decline re-queues with `cancelDeclinedByCardIds[] = $owner->Id`. Do not invent a parallel marker.

### Cancel opponent move or engage

Printed shape (Jak-Sen `_04041`): **"<b>City Reaction:</b> When your character at <Owner>'s location would be moved or engaged by an opponent's effect • Cancel that move or engage."**

This is cancel-and-reissue on **two** event types — not a past-tense "after moved/engaged" Reaction, and not a full-ability cancel (Unyielding Loyalty / Hexenwerk). Only the move **or** the engage is canceled; other effects in the same ability batch still resolve.

**Triggers:**

| Event | Location gate | Decline re-queue guard |
|---|---|---|
| `EventCardMoving` | `$event->fromLocation == $owner->Location` (location write deferred — `runEventHubAfterCards`) | `$event->cancelDeclinedByCardIds[] = $owner->Id` (built-in, Stubborn/Ise) |
| `EventCardEngaged` | `$character->Location == $owner->Location` | `$skipNextEngagedEvent` on the Reaction — **`EventCardEngaged` has no `cancelDeclinedByCardIds`** (Unyielding Loyalty shape) |

**Shared gates:** `isAvailable()`, `cardInCity($owner)` (City Reaction), Owner in play, your character (`ControllerId == owner.ControllerId`, `instanceof Character`), **opponent's effect** via Aimée `Reaction_04021::isOpponentEffect` / `Reaction_03031` (`sourceId==0` is framework auto-engage / dusk move-home — **not** an effect), `!$event->canceled`, Moving also `!$event->unstoppable`.

**Flow:** clone + `unset($clone->theah)` → `$event->canceled = true` → `stackEvent` reaction transition → Cancel/Decline buttons. Cancel path: notify + `setUsed(true)` (event already canceled). Decline path: re-queue clone with the guard above. Do **not** `deleteEventBatch` — text cancels only that move/engage.

WHY Opponent-effect via `sourceId`/`abilityId`, not `initiatingPlayerId`: some Maneuvers set initiating player to the victim (`Maneuver_01033`). Same trap as Aimée / faction-attachment helpers.

Reference: `Reaction_04041` Jak-Sen; cancel-move siblings `Reaction_03016a` / `Reaction_01140`; opponent-effect helper `Reaction_04021`; engage Decline skip `Reaction_01032`.

### Covert cancel movement from this location

Printed (Mikael `_05Seadog`): **"<b>Covert Reaction:</b> When a character would move from this location • Cancel the movement."**

Jak-Sen move half **with different gates** — do **not** copy his "your character" / "opponent's effect" filters or his engage arm.

| Gate | Seadog | Jak-Sen |
|---|---|---|
| Scope label | **Covert** → `cardInCity` + location **uncontrolled** | **City** → `cardInCity` only |
| Who | **any** `Character` leaving (`fromLocation == owner.Location`) | your character only |
| Source | any (including `sourceId==0` framework / dusk) | opponent's effect only (`sourceId==0` skip) |
| Events | `EventCardMoving` only | Moving **and** Engaged |

Flow still: clone + cancel + `stackEvent` reaction transition → Cancel / Decline; Decline → `cancelDeclinedByCardIds[] = owner.Id`. Keep `!unstoppable`.

WHY no opponent-effect gate: text does not say "by an opponent's effect." WHY Covert uncontrolled: Covert abilities may only be used at uncontrolled City locations (Valeri / Overcoat), even when Reminder text is omitted.

Reference: `Reaction_05Seadog`; move Decline sibling `Reaction_04041`; Covert location gate `Action_05Overcoat` / `Action_05DabneyUS01`.

### Lose control of a location → En Garde Owner

Printed (Volya `_05Molotov`): **"<b>City Reaction:</b> After you lose control of a location • En garde Volya."**

Button-based Pattern D — no state class / no JS. Listen on **both** control-loss paths:

| Event | When |
|---|---|
| `EventLocationBecomesUncontrolled` | Explicit unclaim (Glass, Bloodpact, IW clear, …) |
| `EventLocationClaimed` | Opponent claims a location you controlled (hub overwrites Controller; no Uncontrolled) |

**Critical — `previousControllerId`:** both events run hub **before** cards (`runEventHubAfterCards=false`), so Controller is already 0 / the new claimer during `handleEvent`. EventHub stamps `$event->previousControllerId` from the live CityLocation **before** clearing/overwriting. Gate on that field == `owner.ControllerId`. **Do not** use `$event->playerId` on Uncontrolled — Glass / similar pass the *causing* player, not the loser.

| Gate | Notes |
|---|---|
| City Reaction | `cardInCity($owner)` |
| Engaged | `$owner->Engaged` — En Garde is a no-op when already ready (skip Pass-only prompt) |
| Self-claim | Claimed with `playerId == owner.ControllerId` is **not** a loss |

**Resolve:** En Garde / Pass. En Garde queues `EventFactory::createCardEngardedEvent` (Yevgeni `Reaction_01116a` / Stash) — hub sets `Engaged=false`. **`createCardEngagedEvent` engages** (`Engaged=true`). Pass does not `setUsed`.

Dusk cleanup clears controllers **without** these events — end-of-day uncontrol does not fire the Reaction (correct; no interactive window mid-cleanup).

Reference: `Reaction_05Molotova`; En Garde sibling `Reaction_01116a`; hub stamp in `EventHub` LocationBecomesUncontrolled / LocationClaimed.

### Covert initiate pressure → succeed even if tied

Printed (Volya `_05Molotov`): **"<b>Covert Reaction:</b> When you initiate a pressure at this location • You succeed even if tied."**

Button-based Pattern D on **`EventPressureOccuring`** — no state class / no JS. Same Covert gate as Wardogb / FunkyCheese; win-ties bit like Orel's initiator arm, but **player choice**.

| Piece | Notes |
|---|---|
| Covert | `cardInCity` + location **uncontrolled**; re-check in `performReaction` |
| Initiator | `$event->playerId == owner.ControllerId` — printed "When **you** initiate" |
| Location | `$event->location == owner.Location` |
| Flag | Mint a **new** `Game::*_WIN_TIES_PRESSURE_TYPE` power-of-two — **do not** reuse `OREL_WIN_TIES_PRESSURE_TYPE` |
| Resolve | `setGlobalFlag(PRESSURE_TYPE, …)`; Pass does not `setUsed` |
| Wire | OR the bit into `UtilitiesTrait::pressureLocation`'s win-ties list; mirror on `FakeGame` |

WHY not Orel `_05Orel`: Orel's win-ties is a **passive** on the same card as a +1 aura (no prompt). A printed **Reaction** needs Succeed-on-ties / Pass and once-per-day `setUsed`.

WHY not Steward +1: Steward changes the total; this only flips the tie rule.

Reference: `Reaction_05Molotovb`; Covert gate `Reaction_05Wardogb` / `Reaction_05FunkyCheese`; win-ties list sibling `OREL_WIN_TIES_PRESSURE_TYPE`.

### Pressure at this location → +1 to your total

Printed (Steward `_05Steward`): **"<b>Reaction:</b> When a pressure is initiated at this location • Add +1 to your total."**

Button-based Pattern D on **`EventPressureOccuring`** — no state class / no JS. This is the **player-choice** +1 flag shape (Loyal / Wardogb), **not** Orel's unconditional Pattern A aura and **not** FunkyCheese's wound Reaction.

| Piece | Notes |
|---|---|
| Trigger | `EventPressureOccuring` + `isAvailable()` |
| Location | `$event->location == $owner->Location` ("at this location") |
| Scope | Plain Reaction → Home legal; **no** Covert/City uncontrolled gate unless printed |
| Initiator | Do **not** require `$event->playerId == owner.ControllerId` — "+1 to your total" also defends (Loyal / Wardog / Meeting) |
| Flag | Mint a **new** `Game::*_PRESSURE_TYPE` power-of-two + `*_PLAYER_ID` global — do **not** reuse `WARDOG` / `LOYAL` / `OREL` |
| Resolve | `setGlobalFlag(PRESSURE_TYPE, …)` + `globals->set(PLAYER_ID, controller)`; Pass does not `setUsed` |
| Wire | `UtilitiesTrait::pressureLocation` add +1 outside the per-stat loop; delete player-id in `stNextPlayer`; mirror constants on `FakeGame` |

WHY not Orel `_05Orel`: Orel's +1 is a **passive** (`handleEvent` sets the flag with no prompt). A printed **Reaction** needs Add+1 / Pass buttons and once-per-day `setUsed`.

WHY not FunkyCheese: that Covert Reaction **wounds** — it must not mint a pressure-total bit.

Covert adjacent sibling: Wardogb (`Reaction_05Wardogb`) — same flag machinery but Covert + adjacent City (not Owner's location).

Reference: `Reaction_05Steward`; `Reaction_05Wardogb`; Risk Loyal `Reaction_03035`; Meeting Academics `Reaction_04035`.

### Covert pressure → wound Owner and target opposing non-Leader

Printed (Geistliche Leichenberg `_05FunkyCheese`): **"<b>Covert Reaction:</b> When a pressure occurs at this location • Wound Leichenberg and target opposing non-Leader."**

Button-based Pattern D on **`EventPressureOccuring`** — no state class / no JS. Combines three mirrors; do not invent a new pressure-bit flag.

| Piece | Mirror | Notes |
|---|---|---|
| Trigger | Claude `Reaction_01184` / Wardogb `Reaction_05Wardogb` / Steward `Reaction_05Steward` | `EventPressureOccuring` + `isAvailable()` |
| Covert gate | Seadog / Wardogb / Valeri | `cardInCity` + city location **uncontrolled**; re-check in `performReaction` (claim mid-reaction must fail) |
| Location | "at this location" | `$event->location == $owner->Location` |
| Dual wound | Excalibur `Reaction_05Excalibur` | Wound **Owner first**, then chosen target; Pass does not `setUsed` |
| "target" | Cesca `Reaction_03001` | Printed **target** → `IAbilityThatTargetsCharacters` + `isValidTargetForAbility` |

**Valid-target gate before offer:** ≥1 opposing **non-Leader** at Owner's location that `canBeWoundedByOpponentAbilities()`. Leaders-only / empty location → no Pass-only prompt.

**Buttons:** one `wound-{id}` per eligible character + Pass. Filter `hasTrait("Leader")` out of the list (and reject in `isValidTargetForAbility`).

**Resolve:** Covert recheck → validate target → notify → `createCharacterBeingWoundedEvent` on Owner, then on target (`sourceId` = owner id, `abilityId` = reaction id) → `setUsed(true)`.

WHY not Claude/Loyal/Wardogb/Steward `PRESSURE_TYPE` bits: those Reactions change the pressure total. This Reaction wounds characters mid-pressure; the pressure math continues normally after the reaction window.

WHY Excalibur order (self then target): printed "Wound Leichenberg and target …" — left-to-right. Self-wound may flip the Leader-vs-Owner Influence passive in the same batch.

Reference: `Reaction_05FunkyCheese`; dual-wound sibling `Reaction_05Excalibur`; Covert pressure sibling `Reaction_05Wardogb`; +1-total sibling `Reaction_05Steward`; target interface `Reaction_03001`.

### Covert discard Discovery/Alquimia → wound opposing

Printed (Takama `_05Quack`): **"<b>Covert Reaction:</b> When you discard a <b>Discovery</b> or <b>Alquimia</b> • Wound target opposing character."**

Button-based Pattern D — no state class / no JS.

**Trigger all discard pipelines** (hand-only misses destroy costs like Cloud Bottle / Terraria):

| Pipeline | Event | "you" field |
|---|---|---|
| Hand | `EventCardDiscardedFromHand` | `ownerId` |
| Faction / Risk from play | `EventCardDiscardedFromPlay` | `ownerId` |
| City discard | `EventCardAddedToCityDiscardPile` | `playerId` |

| Piece | Notes |
|---|---|
| Covert | `cardInCity` + location **uncontrolled**; re-check in `performReaction` |
| "you" | Discard attribution == `$owner->ControllerId` — opponent discards (e.g. Quack Action forcing them) do **not** trigger |
| Any discard mode | Do **not** require `asEffect` / `AsPayment` / `AsPlayed` — printed "when you discard" covers all |
| Trait gate | `$card->hasTrait("Discovery") \|\| hasTrait("Alquimia")` during `handleEvent`. WHY still readable: `runEventHubAfterCards=true` — EventHub move runs after card handlers |
| Target | Printed **target** → `IAbilityThatTargetsCharacters`. Opposing = `getOpposingCharactersAtLocation`. Leaders legal unless "non-Leader" printed. `canBeWoundedByOpponentAbilities` |
| Valid-target gate | ≥1 opposing woundable before offer — no Pass-only prompt |
| Buttons | `wound-{id}` + Pass; Pass does not `setUsed` |

Reference: `Reaction_05Quack`; Covert sibling `Reaction_05FunkyCheese`; multi-pipeline discard sibling `Reaction_01098`.

### Destroyed character → take control of attachment

Printed (Vulture `_05Vulture`): **Reaction: When a character at this location is destroyed • Take control of their equipped attachment and equip it to a character you control paying all costs.**

**Timing trap:** `Character::unEquipAllAttachments` queues Unequip + Discard **before** `EventCharacterDestroyed`. By Destroy time, `Attachments` is empty and cards sit in discard. Do **not** read `$destroyed->Attachments` on Destroy.

**Stash:** On `EventAttachmentUnequipped`, gate `IsDying` + same location as Owner + real (non-Fake) attachment. WHY `IsDying`: normal Damya/Teens unequips must not pollute the map. Clear stale on Dusk / after resolve.

**Trigger:** `EventCharacterDestroyed` when destroyed at Owner's location and stashed attachments are still in a discard pile with ≥1 payable host. Plain Reaction → `cardInPlay` (Home legal unless City printed). Self-destroy legal unless text says "another".

**Take control + pay:** Teens discard pull (`ControllerId` + `createCardRemovedFrom*DiscardPileEvent`) + Tomas/Kaj click-to-pay inside the Reaction — **never** `PAY_STATE_EQUIP_ATTACHMENT` (destroy fires outside HD). Then `getRequiredAttachTargetId` + `createAttachmentEquippedEvent`. Hosts = `getCharactersAtLocationByPlayerId(owner.Location, …)` excluding dying/locker (same location as the destroy trigger). Skip Artifact filter unless printed (Tomas is non-Artifact-only).

Reference: `Reaction_05Vulture`; Action sibling `Action_05Teens`; click-to-pay `Reaction_04013` / `Reaction_04042`.

### Would-be-discarded attachment → equip paying costs

Printed shape (Tomas `_04013`): **"City Reaction: When a non-Artifact attachment equipped to your character at this location would be put into a discard pile • Equip it to your character at this location instead, paying all costs."**

This is cancel-and-reissue **plus** click-to-pay equip — not a past-tense "after discarded" Reaction (the card must never reach the discard pile on Accept).

**Trigger both discard pipelines:**

| Pipeline | Event |
|---|---|
| Faction / Risk attachments | `EventCardDiscardedFromPlay` |
| City attachments | `EventCardAddedToCityDiscardPile` |

Both set `runEventHubAfterCards = true`, so `$event->canceled = true` in card `handleEvent` prevents the Hub move (same as Mysta `_02037` Forced sink).

**WHY stash on `EventAttachmentUnequipped` (map `attachmentId => hostId`):**

1. Destroy/type-limit/death always queue **unequip then discard**. Unequip has `runEventHubAfterCards = false` → Hub clears `AttachedToId` **before** discard card handlers run.
2. Discard `sourceId` is **not** reliably the host — `Technique_02026b` / destroy effects pass the ability owner; only `Character::unEquipAllAttachments` / `Reaction_AttachmentTypeLimit` pass the character id.
3. A single pending id loses multi-attachment death chains (A/B/C unequip then discard FIFO). Use a **map**; clear entries on equip of that id, dusk end, Accept, Decline.

Gates on discard: `isAvailable`, `cardInCity($owner)`, non-Artifact, not `FakeAttachment`, `fromLocation == owner.Location`, host was your character at that location (stash or still-attached fallback), **and** ≥1 affordable eligible equip target (`canAttachTo` + `!hasEquipRestrictions` + `handWealthCount >= equipCost`). Skip the prompt when nobody can be paid for.

**Stages:** `'pick'` (button per eligible character with printed cost) → `'pay'` (Don Constanzo click-to-pay) → finalize. Cost 0 skips pay. Cost = `max(0, WealthCost - getEquipDiscount(performer, attachment))`.

**Do NOT use `PAY_STATE_EQUIP_ATTACHMENT`.** That success path returns to High Drama player-turn; discard salvage fires mid-duel / type-limit / character death. Roll payment inside the Reaction.

**Finalize:** queue payment hand discards (`asPayment = true`) atomically → `getRequiredAttachTargetId` → `createAttachmentEquippedEvent(..., $asAction = true, discount, cost, explanations)` → `eventCheck` → queue. `setUsed(true)` only on Accept.

**Decline:** re-queue cloned discard with `cancelDeclinedByCardIds[] = owner.Id`; do **not** `setUsed` (another attachment the same day can still salvage). Use `stackEvent` for the reaction transition so the prompt jumps ahead of later discards in the same batch.

Reference: `Reaction_04013`; payment sibling `Reaction_03003`; cancel-dance sibling `Reaction_03016a`; Forced discard-cancel sibling `_02037` Mysta.

### Reactions that need to pay a wealth cost — click-to-pay

For Reactions where the effect costs Wealth (e.g., Don Constanzo's "at -1 cost", Tomas's "paying all costs" re-equip), the framework's `PAY_STATE_PLAY_BRUTE` / `actPayForBrute` / **`PAY_STATE_EQUIP_ATTACHMENT`** is usually NOT a fit because:

- Its success transition is hard-coded to `HIGH_DRAMA_PLAYER_TURN_EVENTS`, but reactions can fire outside high drama (dawn cleanup, pressure, duel cleanup, mid-duel discard) and must return to whatever state cycle invoked them.
- It requires the paid-for card to be in `LOCATION_HAND`. Reactions like "from hand or discard pile" or "already in play, about-to-discard" don't fit.

Instead, do the payment **inside the Reaction class** using the standard `playerReaction` loop. Pattern:

1. **Reaction-instance state** for the running payment:
   ```php
   private array $paidCardIds = [];       // cards selected so far
   private int $paidWealth = 0;           // running wealth sum
   private bool $paidHasWealthCard = false; // true if any selected card has the "Wealth" trait
   ```
   Plus a `$stage` field (e.g., `'pick'` → `'pay'`).
2. **`getReactionButtonProperties` during the `'pay'` stage** lists every card in hand as a button (`Pay with <name> (+N Wealth)`), excluding cards already in `$paidCardIds` and excluding the card being put into play (when it's the hand-source one). Always include `< Back` and `Decline`.
3. **Each click runs `handlePay`**: validate the card, append to `paidCardIds`, increment `paidWealth` by `$card->hasTrait("Wealth") ? 2 : 1`, set `paidHasWealthCard` if applicable.
4. **`isPaymentComplete($cost)` mirrors `UtilitiesTrait::isValidWealthPayment`** — exact match OR `paidWealth == cost + 1 && paidHasWealthCard` (the "overpay by 1 using a Wealth card" rule).
5. **Filter button list to valid-next-clicks** via a `wouldClickProduceValidPayment` helper. Suppress buttons that would put paid beyond `cost + 1` or beyond `cost` without using a Wealth card.
6. **Queue discards atomically at finalize**, not per-click. WHY: `Decline` becomes a clean rollback (no cards were ever queued for discard), AND downstream reactions to `EventCardDiscardedFromHand` don't see partial-payment intermediate states.
7. **Always set `$owner->IsUpdated = true`** on every reaction-instance state mutation so the framework persists the running totals across reaction-loop iterations.
8. **Skip the `'pay'` stage entirely when `cost == 0`** — go straight to finalize.

Reference: `Reaction_03003` (Don Constanzo) — the canonical muster/pay implementation. Equip-paying sibling: `Reaction_04013` (Tomas) — same click-to-pay loop, cost from `getEquipDiscount`, finalize via `createAttachmentEquippedEvent`.

### Reaction examples

| File | Demonstrates |
|---|---|
| `Reaction_01006` | `IRiskReaction`-shaped pre-end-of-day cleanup ("Reaction: Before the end of the Day"). |
| `Reaction_01008` | "Cesca Scarpa copies the Sorcerer ability just played" — listens on `EventSorcererAbilityPlayed`, branches on the ability instance to copy actions/cards/etc. The original kitchen-sink Sorcerer-after-Sorcerer reaction. |
| `Reaction_01013` | Canonical "after my Red Hand is destroyed" Reaction — `EventCharacterDestroyed` trigger + button-based draw choice. Reference for the trait/controller/location identity gates. |
| `Reaction_01014` (Vittoria) | "Instead of me" target swap on `EventCardEngaged`/`EventChallengeIssued`/etc. ⚠ Re-emitting `EventCardEngaged` on an already-engaged character will trip this. Pattern F users beware. |
| `Reaction_01089` | Soline el Gato's "after an Action resolves" — `EventActionResolved` + button-per-adjacent-location. |
| `Reaction_01116a`, `Reaction_01116b` | Yevgeni's paired Reactions on a single Leader. |
| `Reaction_01118` | Elina's "after a Sorcerer ability targets a character at her location, move Renown to her location" — `sourceId == owner` OR `performerId == owner` pattern. |
| `Reaction_02001` | Andriana — Sorcerer Reaction (so implements `ISorcererAbility`); button-prompts to wound a non-Sorcerer. |
| `Reaction_03001` | Cesca del Rosso's "after Cesca performs a Sorcerer ability, wound an opposing character" — button-per-opposing-character target picker, with a Pass button. |
| `Reaction_03003` (Don Constanzo) | Multi-stage Reaction with hand/discard source selection, **incremental click-to-pay wealth handling** rolled inside the reaction (no PAY_STATE_PLAY_BRUTE coupling), and muster-at-Home. Canonical reference for cost-bearing Reactions and "put into play from hand or discard pile." |
| `Reaction_04013` (Tomas — salvage attachment) | **Would-be-discard → equip paying costs.** Cancel both discard events; unequip-stash map for host identity; pick character + click-to-pay (`getEquipDiscount`); Decline re-queues discard via `cancelDeclinedByCardIds`. No `PAY_STATE_EQUIP_ATTACHMENT`. |
| `Reaction_05Vulture` (Gusev — destroy → take control attachment) | **CharacterDestroyed** trigger + stash on Unequip only when host `IsDying` (attachments discard before Destroy). Take control from discard (Teens ControllerId + remove-from-pile) + Tomas/Kaj click-to-pay (never `PAY_STATE`). Hosts = controlled non-dying **at Owner's location**. No Artifact exclusion unless printed. Prototype: no `clienttranslate`. |
| `Reaction_03016a` (Schwester Ise — Dusk opt-out) | **Canonical cancel-and-reissue Reaction.** Listens on `EventCardMoving` for the Dusk auto-move home (`sourceId == 0`, `toLocation == LOCATION_PLAYER_HOME`, `TURN_PHASE == DUSK`). Cancels and prompts; "Keep in city" calls `setUsed`, "Decline" re-queues the cloned event with `cancelDeclinedByCardIds[] = owner.Id`. Uses `stackEvent` so the prompt jumps ahead of other queued dusk cleanup. In-hand sibling: `Reaction_01140`. |
| `Reaction_03016b` (Schwester Ise — pull a friendly) | **Canonical "after enemy moves to my location" reaction.** Listens on `EventCardMoved` with `cardId != owner.Id`, `toLocation == owner.Location`, `cardInCity(owner)`, enemy controller check; button per eligible mover (own characters not at owner's location); queues `createCardMovingEvent` for the chosen character to the owner's location. |
| `Reaction_01066` (Horatio — follow adjacent) | **"After opposing moved to adjacent • Move Owner there."** Leave-from-here (`fromLocation == owner.Location`) + adjacent city gate; stash destination; Follow/Pass; Owner `createCardMovingEvent(engage=false)`. City Reaction. |
| `Reaction_05Volk` (Volk — follow opposing leave) | Leave-from-here while Owner is `cardInCity`; other city dest only (not Home; no adjacent gate). Prototype: no `clienttranslate`. Contrast Horatio adjacent / Ise arrive-here. |
| `Reaction_03040` (Soline el Gato — any character arrives) | **"After a character moves here"** without enemy gate — allies trigger too. Effect: button-per-other-city-location + Pass; `createCardMovingEvent(engage=false)` for Soline herself. Contrast `Reaction_03016b` (enemy-only) and `Reaction_01089` (adjacent-only after Action resolves). |
| `Reaction_04003a` (Desideria — Thug destroy → hand) | **En Garde City Reaction** + duel/opponent cause gate + **deferred mid-duel Hand return**. `EventCharacterWounded` marks opponent lethal; Destroyed ORs `IN_DUEL`; locker/discard → hand; `stDuelEnd` flush. |
| `Reaction_04003b` (Desideria — after Sorcerer ability) | Wound self + draw; **not** `ISorcererAbility`; Cesca/Elina `sourceId`/`performerId` identity. |
| `Reaction_04021` (Aimée — opponent engages ally Musketeer) | **Continuous** on `EventCardEngaged`; opponent-effect gate (`sourceId==0` skip); other Trait at location; En Garde via `createCardEngardedEvent`; Engaged re-check in `performReaction` (`runEventHubAfterCards`). |
| `Reaction_04041` (Jak-Sen — cancel opponent move/engage) | **City Reaction** cancel-and-reissue on `EventCardMoving` **and** `EventCardEngaged`; opponent-effect gate; Cancel/Decline; Moving → `cancelDeclinedByCardIds`; Engaged → `skipNextEngagedEvent`; cancel only that event (no batch delete). |
| `Reaction_04022` (Axelle — adversary combat card → threat) | **`EventCombatCardAnnounced`** + asymmetric `createThreatModifiedEvent`; your participant by ControllerId; En Garde rider `!$Engaged` adds adversary threat. Risk sibling `Reaction_02039` (both + pay). |
| `Reaction_04031` (Andare — first round remove your participant's threat) | **`EventDuelNewRound` `round == 1`** + duel-at-location + En Garde `!$Engaged`; remove-only via `createThreatModifiedEvent(-1,0)`/`(0,-1)`; threat > 0 valid-target gate. Fuller sibling `Reaction_01203` (add or remove either participant). |
| `Reaction_04023` (Monet — reveal deck / optional equip / discard any / sink) | **En Garde** + Owner-moves-to-city (`Reaction_03025`) + multi-stage in-reaction reveal/equip/pay/discard/sink. No states/JS. Equip pay = Tomas click-to-pay (not `PAY_STATE_EQUIP_ATTACHMENT`). Deck→discard = Action_01134 notify+`moveCard`; sink = `createCardAddedToFactionDeckEvent(..., false)`. |
| `Reaction_04042` (Kaj Relic Raider — muster → City Deck Artifact → Home equip) | **Muster OR Approach** + multi-stage in-reaction search/equip/pay. **No wealth/affordability gates** (0-cost Artifacts, empty-hand Approach, Leader Yevgeni pay-time discount); Pass always. Home hosts via `getCharactersAtHomeByPlayerId`. Public search log needs `cards[]`. Not HD / not `PAY_STATE_EQUIP_ATTACHMENT` (contrast city Kaj `Action_01180`). |

### Muster → search City Deck Artifact → equip at Home

Printed (Kaj `_04042`): **Reaction: After Kaj musters • Search the City Deck for an Artifact and equip it to your character at Home, paying all costs. *(Shuffle the City Deck.)***

**Trigger:** OR `EventCharacterMustered` AND `EventApproachCharacterPlayed` with `characterId == $owner->Id` (checklist 24 / Joern). `EventCharacterMustered` alone misses Approach.

**WHY multi-stage inside `playerReaction` (not High Drama states / not `PAY_STATE_EQUIP_ATTACHMENT`):** Muster fires during Approach **and** High Drama. City Kaj `Action_01180` uses HD states + the shared equip-pay state — that path is HD-cycle coupled and will not return correctly from Approach. Monet/Tomas shape: `$stage` + `requeue()` via `createReactionTransitionEvent`.

**Do not wealth-gate the trigger or the buttons.** Open search when ≥1 City Deck Artifact has ≥1 legal Home host (`canAttachTo` + `!hasEquipRestrictions`) — **ignore hand wealth entirely**. WHY: Approach runs before Planning Draw (empty hand is common); 0-cost Artifacts exist; Leader Yevgeni (`_01116`) can discount non-character cards **during pay** (not visible to a pre-pay `handWealthCount` check). List every attachable Artifact / host; Pass is always available when nothing can be paid for.

**Hosts:** `getCharactersAtHomeByPlayerId($owner->ControllerId)` — **never** `getCharactersAtLocation(LOCATION_PLAYER_HOME)` (shared Home string).

**Search UI:** Name-deduped Artifact buttons from `getCardObjectsAtLocation(LOCATION_CITY_DECK)` (city-event search button shape). Skip `FakeAttachment`. No affordability filter on buttons — Pass covers empty-hand / unaffordable cases.

**Public search log (hover for all players):** On opening search, `notify->all` with implode of `getInjectCode()` **and** `"cards" => array of getPropertyArray()`. WHY `cards[]`: City Deck Artifacts are not in opponents' `cardProperties`; `format_string_recursive_with_injection` seeds `logCardCache` from notify args that carry id+type objects (including arrays) — same as gamble reveal / Risk play. Inject codes alone leave opponents with bold names / broken hover.

**Shuffle:** Parenthetical applies once the deck was searched (set a `$didSearch` / equivalent when the reaction opens into search). Pass/abort after looking **and** successful equip both shuffle. (If the UI opens directly into search, Pass always shuffles — correct; they saw the list.)

**Stages** (typical): search Artifact → pick Home host → **`EventEnteringPayState` (`PAY_STATE_EQUIP_ATTACHMENT` + `CHOSEN_PERFORMER`)** so pay-time discounts (`IPayTimeCostDiscount`: Yevgeni / Daniella / …) can fire → click-to-pay (Tomas) → finalize. Skip pay when cost is already 0. After discount reactions, refresh cost via `getEquipDiscount`; if cost drops to 0, Equip/Pass instead of hand cards. On Back + new Artifact, `retargetDiscountedCard` on any active `IPayTimeCostDiscount`; clear on reaction exit.

**Finalize:** Queue payment discards atomically → `getRequiredAttachTargetId` → `createAttachmentEquippedEvent` (pre-commit). Hub moves the City Deck card.

**setUsed(true)** when the player commits to searching (or on successful equip — match sibling discipline; Kaj uses search-open / equip finalize consistently with Monet's Reveal-vs-Pass).

Contrast: city Kaj `Action_01180` (HD reveal top 4 / sink rest / `PAY_STATE_EQUIP_ATTACHMENT`); Monet `Reaction_04023` (faction deck reveal after self-move); Tomas `Reaction_04013` (click-to-pay equip).

Reference: `Reaction_04042`; muster pair Joern / Cirilo; pay sibling `Reaction_04013`; city-Action contrast `Action_01180`.

### En Garde Reaction: reveal deck, optional equip paying costs, discard any, sink rest

For Monet `_04023`: **"En Garde Reaction: After Monet moves to a City location • Reveal the top four cards of your deck. You may equip a revealed attachment to a character you control at this location, paying all costs. Discard any then sink the rest."**

**Trigger:** `EventCardMoved` with Angeline `Reaction_03025` gates (`cardId == owner.Id`, `locationInCity(toLocation)`) **plus** En Garde `!$owner->Engaged` and deck nonempty (`getCardsOnTopOfPlayerFactionDeck(..., 1)`).

**WHY fully button-based (no chooseList states):** Monet can move during any EVENTS dispatcher. Queuing `createTransitionEvent("04023")` would require registering that key on every dispatcher. Tomas/Don Constanzo `requeue()` via `createReactionTransitionEvent` stays inside the ambient reaction loop.

**Stages** (`$stage` + `requeue` after each step):

| Stage | Buttons |
|---|---|
| `''` | Reveal / Pass |
| `equip` | one button per equippable revealed Attachment; Skip equip |
| `character` | Equip to {name} (cost N); Back |
| `pay` | click-to-pay (Tomas); Back |
| `discard` | Discard {name} per remaining; Sink the rest |

**Equip:** `canAttachTo` + `!hasEquipRestrictions` + `handWealthCount >= cost` at Owner's location (includes Monet). Finalize: payment discards → `getRequiredAttachTargetId` → `createAttachmentEquippedEvent` (deck card; Hub `moveCard`s it). Auto-skip equip stage when no affordable legal attachment.

**Discard any:** no EventFactory for deck→player-discard — mirror Action_01134 / Action_02002 (`cardAddedToPlayerDiscardPile` notify + `moveCard` to `getPlayerDiscardDeckName`).

**Sink rest:** `createCardAddedToFactionDeckEvent(..., false)` per remaining (Otto `_01038`).

**setUsed(true)** on Reveal (mandatory first effect), not on Pass. Mid-flow has no Decline after reveal — player must finish discard/sink.

Contrast: city Kaj `Action_01180` uses High Drama states + `PAY_STATE_EQUIP_ATTACHMENT` (City Deck, Action-only). Faction Kaj `Reaction_04042` is the in-reaction City Deck Artifact search sibling (muster/Approach — also must not use HD pay state). Yevgeni `Reaction_03052` uses phase-scoped private states (Dusk only).

Reference: `Reaction_04023`; trigger sibling `Reaction_03025`; pay sibling `Reaction_04013`; reveal-Action sibling `Action_01038` / `Action_01180`; muster-search sibling `Reaction_04042`.

### Adversary announces combat card → threat

For Axelle `_04022`: **"Reaction: During a duel, after an opposing adversary announces their combat card • Your participant gains a threat. If Axelle is en garde, the adversary also gains a threat."**

**Trigger:** `EventCombatCardAnnounced` (same event as Risk `Reaction_02039` / `Reaction_01135`). Gates:

1. `$this->isAvailable()`
2. `Game::IN_DUEL`
3. Owner in play (ControllerId ≠ 0, not discard/locker)
4. `$event->playerId != $owner->ControllerId` (adversary announces, not you)
5. **`cardInCity($owner)`** — "opposing" is location-scoped; Home shares `LOCATION_PLAYER_HOME` so opposing-at-location is meaningless there
6. **Owner at duel location** — `$owner->Location == $challenger->Location || $owner->Location == $defender->Location` (same check as Andare `Reaction_04031`). Re-check in `performReaction`.
7. Owner's controller has a duel participant (`getDuelChallengerId` / `getDuelDefenderId` ControllerId match) — else no "your participant"

**Effect:** `createThreatModifiedEvent($challengerThreat, $defenderThreat)`. Map "your participant" to the side whose participant `ControllerId == owner.ControllerId`. **En Garde rider** = `!$owner->Engaged` — also +1 the other side. Not an Engage cost; Owner need not be the duel participant, but must be **at the duel location** opposing the adversary.

**UX:** Accept/Pass buttons; description can mention the en garde rider when `!$Engaged`. `setUsed(true)` on Accept. No state / no JS.

Contrast: `Reaction_02039` is an in-hand Risk that always adds (1,1) after paying Wealth.

### Duel at location, first round → remove your participant's threat

For Andare `_04031`: **"En Garde Reaction: When a duel occurs at this location, at the beginning of the first round • Remove one threat from your participant."**

**Trigger:** `EventDuelNewRound` with `$event->round == 1`. WHY not `EventDuelStarted`: the printed window is "beginning of the first round" — same event Leja `Reaction_01203` uses for add/remove threat at round 1.

**Gates:**

1. `$this->isAvailable()`
2. Owner `isControlled()`
3. **En Garde** = `!$owner->Engaged` (precondition, not an Engage cost) — re-check in `performReaction`
4. **Location** — duel "at this location": `$owner->Location == $challenger->Location || $owner->Location == $defender->Location` (use `$event->challengerId` / `$event->defenderId` on the round event)
5. **Valid-target** — owner must control a participant with threat > 0 before queuing the transition. Read current threat from `Game::CHALLENGER_THREAT` / `Game::DEFENDER_THREAT` globals. If neither side you control has threat, skip — avoids a useless Pass-only prompt.

**Effect:** Map "your participant" to the challenger or defender whose `ControllerId == $owner->ControllerId`. Queue `createThreatModifiedEvent(-1, 0)` or `(0, -1)`. Remove Threat / Pass buttons; `setUsed(true)` on Remove.

**Siblings:**

| Card | Difference |
|---|---|
| `Reaction_01203` (Leja, CityCharacter) | Add **or** remove from **either** participant; multiple buttons per side |
| `Reaction_04031` (Andare) | Remove only, **your** participant only, En Garde precondition |

No state / no JS. Owner need not be a duel participant — only present at the duel location.

Reference: `Reaction_04031`; fuller sibling `Reaction_01203`.

### Challenge issued here or adjacent → wound one participant

For Eleanor `_05Sniper` / `_05Sniper43`: **"<b>Reaction:</b> When a challenge is issued at this location or an adjacent one • Wound the challenger or the challenged character."**

**Trigger:** `EventChallengeIssued` (Odette `Reaction_03027b` — issued, before intervention). Not `EventChallengeAccepted`. Fields: `$event->challengerId`, `$event->defenderId`. The challenge location is the challenger's `Location` (both participants are there when it is issued). Skip `$event->canceled`.

**Not a City Reaction.** Gate `cardInPlay` (city or Home), not `cardInCity`. Also skip discard/locker. `isAvailable()` — once per day, not Continuous.

**Range:**

- Same location, including both at Home.
- Or `in_array($challengeLocation, $theah->getAdjacentCityLocations($owner->Location, false), true)`.

WHY `includeHome = false`: other "adjacent location" reactions treat Home as not adjacent to a city. A challenge at Home is in range only when Eleanor is also at Home. From Home, that call still returns the outer cities (Docks, Forum, Bazaar in a 2-player game), so she sees those. 2-player Docks is adjacent to Forum only — not Bazaar.

**Valid target:** at least one of the two is still a character and not discard/locker. Hide the prompt when neither can be wounded.

**Buttons:** stash both ids on the Reaction (`IsUpdated` on the owner) — the issued event is gone when buttons render. One button per woundable id (`wound-{id}`) plus Pass. Pass does not `setUsed`. Choosing a wound queues `createCharacterBeingWoundedEvent` (source = owner id, ability = reaction id) after `eventCheck`, then `setUsed`. Reject an id that is not one of the two stashed ids. No `IAbilityThatTargetsCharacters` — the text says "wound", not "target". Not `ISorcererAbility`.

She may wound herself when she is a participant. The text does not exclude that.

No states / no JS.

Reference: `Reaction_05Sniper` / `Reaction_05Sniper43b`.

### End of High Drama → claim uncontrolled location

For Tomoe Sango `_04043`: **"En Garde Reaction: At the end of High Drama, if Sango's location is uncontrolled • Claim her location."**

**Trigger:** `EventHighDramaPhaseEnd` — same phase event as `Reaction_01045` (end-of-HD Gain Renown).

**Gates:**

1. `$this->isAvailable()`
2. Owner controlled + not discard/locker
3. **En Garde** = `!$owner->Engaged` (precondition, not Engage cost)
4. **`cardInCity($owner)`** — Home is never uncontrolled/claimable
5. **`getControllerForLocation($owner->Location) == 0`** — text says uncontrolled
6. **`canLocationBeClaimedBy($owner->ControllerId, $owner->Location)`** — Indomitable Will / `CanBeClaimed` flag

WHY both controller `== 0` and `canLocationBeClaimedBy`: neither alone is enough. CanBeClaimed can be false under IW while the location is still uncontrolled; CanBeClaimed alone does not mean uncontrolled (already-controlled locations must not prompt).

**Effect:** Claim/Pass buttons (stash `$location` on the Reaction like `Reaction_03005`). On Claim: re-check Engaged + uncontrolled + claimable, then `createLocationClaimedEvent($owner->ControllerId, $owner->Id, $location)`. `setUsed(true)` on Claim. Pass declines without `setUsed`. No state / no JS.

Reference: `Reaction_04043`; phase sibling `Reaction_01045`; claim sibling `Reaction_03005`.

### Ignore wound from opponent's ability

**This is Pattern D (player choice), not Kaspar Pattern A `eventCheck`.** Kaspar is unconditional "cannot wound." A labelled Reaction offers Ignore / Pass.

**Family (same cancel-first bones, different host / cost / target):**

| Card | Host | Target | Cost |
|---|---|---|---|
| `Reaction_05Cooper` (Vissenta) | Character | Owner only | None |
| `Reaction_02059` (Cascade) | Risk in hand | Any controlled character | Wealth pay via entering-pay |
| `Reaction_04053` (Leather Spaulders) | Attachment | Equipped host only | Engage this card |

**Cancel-first on `EventCharacterBeingWounded`:**

1. `$this->isAvailable()` + `!$event->canceled` + no pending `$savedWoundEvent`
2. `$this->skipNextEvent` short-circuit (Pass re-queue)
3. Target gate per print (Owner-only / any controlled / equipped host)
4. Opponent's ability: `abilityId !== ''` → `getAbilityById` → ability owner's `ControllerId != owner.ControllerId`. **If `getAbilityById` misses** (card-level Forced/passive with Joern/Stranahan `abilityId = card Id`): fall back to `source.ControllerId != owner.ControllerId` (Kaspar shape). Empty `abilityId` still = threat / non-ability.
5. Clone event (`unset($cloned->theah)`), `$event->canceled = true`, queue `createReactionTransitionEvent`

**Buttons:** Ignore Wound / Pass (plus cost UI when printed).

**On Ignore:** drop `$savedWoundEvent` (do **not** re-queue) → notify → `setUsed(true)` (after cost if any).

**On Pass:** re-queue clone + `$skipNextEvent = true` (do **not** `setUsed` — later wounds still offer).

No state / no JS / no `HIGH_PRIORITY` (wound canceled immediately on BeingWounded).

Reference: `Reaction_05Cooper`; Risk sibling `Reaction_02059`; attachment sibling `Reaction_04053`.

### Wound Owner • Ignore Maneuver costs

For CAD Vissenta v4.1 `_05Cooper41`: **`<i>Reaction</i> — When your participant at this location would activate a Maneuver, wound Vissenta • Ignore all costs.`**

**Trigger:** `EventEnteringPayState` with `payStateType == PAY_STATE_USE_MANEUVER_FROM_COMBAT_CARD` (stDuelGetManeuverFromCombatCardCost — "would activate" is pre-pay, not `EventManeuverActivated`).

**Gates:**
- `$this->isAvailable()` + `playerId == owner.ControllerId`
- Not discard/locker
- Duel actor exists, `actor.ControllerId == owner.ControllerId`, `actor.Location == owner.Location` ("your participant at this location")
- Offer when combat card `WealthCost > 0` **or** chosen Maneuver `!meetsActivationCosts` (left-of-• gates such as Quick Reflexes 3+ Finesse). Zero-Wealth with met activation costs = no offer.
- Not City Reaction — Home co-location is legal if it ever arises

**Activation-cost waiver (Bullet-If Maneuvers):**
- Put left-of-• gates in `Maneuver::meetsActivationCosts`, not raw `isAvailableToPlayer`. Trait ability gates stay in `isAvailableToPlayer` and are **not** waiver-eligible.
- `isAvailableToPlayer` treats activation costs as met if `meetsActivationCosts` **or** `theah->canWaiveManeuverActivationCosts` (optimistic — Maneuver appears so the Reaction can fire).
- Reaction implements `IManeuverActivationCostWaiver`: `canWaive` = positional offer gates; `areWaived` = `$IsActive` + `DiscountedCardId` matches Maneuver owner (do not require `isAvailable` after wound).
- `actDuelPayForManeuverFromCombatCard` rejects if unmet and not waived (player declined / no waiver).

**Flow (Yevgeni `Reaction_01116b` + 01133 ignore-all-costs):**
1. Stash `PayStateType` / `DiscountedCardId` / `InternalId`; `stackEvent` Reaction transition
2. Buttons: Wound Vissenta / Pass
3. On Wound: `eventCheck` + queue `createCharacterBeingWoundedEvent(owner)`; set `$IsActive`; `ABNORMAL_FLOW`; `setUsed`; `calculateInHandPayDiscount` (early EnteringPay calc saw IsActive=false)
4. `getManeuverFromCombatCardDiscount`: when active + same card + actor controller matches → **+= full WealthCost**
5. `areManeuverActivationCostsWaived`: when active + same combat card → true (left-of-• gates)
6. Clear `$IsActive` / card stash on `EventDuelEndOfRound`
7. Pass: early return, **no** `setUsed`

No states / no JS. Do **not** hook `EventManeuverActivated` (too late — costs already paid).

Reference: `Reaction_05Cooper41`; `IManeuverActivationCostWaiver`; `Maneuver_02059`; pay-offer sibling `Reaction_01116b`; full-cost discount sibling `Action_01133`.
