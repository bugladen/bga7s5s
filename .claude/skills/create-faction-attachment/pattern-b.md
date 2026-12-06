> Part of **create-faction-attachment**. Open from [SKILL.md](SKILL.md) only when the shape table routes here - keep WHYs intact; do not summarize away regression traps.

## Pattern B — Passive Trait Grant via Equip/Unequip Pair

For "the equipped character gains Trait," you need *both* halves of the pair. Forgetting `EventAttachmentUnequipped` leaks the trait when the attachment moves off (gets unequipped, attachment destroyed, character destroyed taking the attachment with them).

```php
public function handleEvent(Event $event)
{
    parent::handleEvent($event);

    if ($event instanceof EventAttachmentEquipped && $event->attachmentId == $this->Id)
    {
        $character = $event->theah->getCharacterById($event->characterId);
        $character->addTrait($event->theah->game, "Musketeer");
    }

    if ($event instanceof EventAttachmentUnequipped && $event->attachmentId == $this->Id)
    {
        $character = $event->theah->getCharacterById($event->characterId);
        $character->removeTrait($event->theah->game, "Musketeer");
    }
}
```

References: `_01075` (Tabard → Musketeer), `_01198` (Guild Triskelion → Duelist), `tac/_02047` (Temnota → Sorcerer; technically a CityAttachment but same pattern).

## Pattern B'' — While-equipped condition restriction

When printed text is a **lasting restriction while equipped** (not a trait grant, not duel-scoped) — stamp a **`Game::*_CONDITION`** on the equipped character. Do **not** rely on Attachment-only `eventCheck` alone: if the attachment leaves `$theah->cards` mid-resolve (including during its own "Sink this card" City Action or Forced destroy), the gate disappears.

**WHY condition (same rationale as Harpoon / Soline):** tooltip shows the string for free; `Character::eventCheck` is the source of truth; clear on unequip restores cleanly.

### Pick the right while-equipped scope

| Printed text | Canonical | Gate |
|---|---|---|
| Opponent's abilities cannot move the equipped character **Home** | `_03065` Lodestone / `LODESTONE_CONDITION` | `EventCardMoving` → Home **and** source card `ControllerId !=` character controller |
| **Equipped character cannot move** (any destination) | `_03066` Shackles / `SHACKLES_CONDITION` | `EventCardMoving` on this card, respect `unstoppable` (Harpoon-shaped move gate) — **no** swap gate unless text says so |
| Remainder-of-duel cannot move / swap | Pattern E / `_03064` Harpoon | Clear on **DuelEnd**, not unequip — do not use B'' |

**Apply / clear** (on the attachment card class — same Equipped/Unequipped pair as Pattern B):

```php
if ($event instanceof EventAttachmentEquipped && $event->attachmentId == $this->Id)
{
    $character = $event->theah->getCharacterById($event->characterId);
    $character->addCondition(Game::SHACKLES_CONDITION); // or LODESTONE_CONDITION
    $event->theah->game->updateCardObjectInDb($character);
    $event->theah->game->notify->all("shacklesConditionStarted", /* … */, [
        "character_inject_code" => $character->getInjectCode(),
        "cardId" => $character->Id,
    ]);
}

if ($event instanceof EventAttachmentUnequipped && $event->attachmentId == $this->Id)
{
    $character = $event->theah->getCharacterById($event->characterId);
    if ($character !== null && $character->hasCondition(Game::SHACKLES_CONDITION))
    {
        $character->removeCondition(Game::SHACKLES_CONDITION);
        $event->theah->game->updateCardObjectInDb($character);
        $event->theah->game->notify->all("shacklesConditionEnded", /* … */, [
            "character_inject_code" => $character->getInjectCode(),
            "cardId" => $character->Id,
        ]);
    }
}
```

**Enforce** in `Character::eventCheck` on the relevant event.

### Opponent-ability detection (Lodestone / ability-scoped gates)

Do **not** use `EventCardMoving::$initiatingPlayerId` to decide "opponent." It is unreliable — `Maneuver_01033` (Move Adversary Home) sets `initiatingPlayerId` to the **victim** (adversary controller), not the ability's controller.

Use the **source card**:

```php
if ($this->hasCondition(Game::LODESTONE_CONDITION)
    && $event instanceof EventCardMoving
    && $event->cardId == $this->Id
    && $event->toLocation == Game::LOCATION_PLAYER_HOME
    && $event->sourceId > 0)
{
    $source = $event->theah->getCardById($event->sourceId);
    if ($source !== null && $source->ControllerId != $this->ControllerId)
    {
        throw new UserException(/* … */);
    }
}
```

Own abilities (including Lodestone's City Action, which passes the attachment as `sourceId`) keep `source->ControllerId == character->ControllerId` and are allowed.

### All-moves while-equipped (Shackles)

```php
if ($this->hasCondition(Game::SHACKLES_CONDITION)
    && $event instanceof EventCardMoving
    && $event->cardId == $this->Id
    && ! $event->unstoppable)
{
    throw new UserException(/* Shackled and cannot move */);
}
```

Same shape as Harpoon's move gate, but the condition clears on **unequip** (including Forced end-of-HD destroy → unequip → discard), not on `EventDuelEnd`.

**Activate-time siblings:** when a deferred ability always does the blocked thing, add `EventManeuverActivated` / `EventTechniqueActivated` `eventCheck` on the conditioned character — same WHY as Harpoon (`Theah::queueEvent` swallows `UserException` into a log message and drops the event).

Move-only text → movers only (`Technique_01036`, `Maneuver_01059`, `Maneuver_01164` actor; `Maneuver_01033` adversary). **Do not** add swap activate-time checks (`Technique_01063Swap`, `Technique_03013`) unless printed text also bans swaps.

**Do not conflate with Pattern E remainder-of-duel:** while-equipped conditions clear on **unequip**, not on `EventDuelEnd`.

**JS:** same Soline/Harpoon shape — constant string must match `Game::*_CONDITION` exactly; register `*ConditionStarted` / `*ConditionEnded` handlers that push/filter `card.conditions` + `refreshTooltipForCard`.

## Pattern B — Permanence ("cannot be moved / destroyed / sent to The Locker")

Printed permanence is **not** a `Game::*_CONDITION` on the host. It is attachment-local:

1. **`canBeMoved(): bool` → `false`** — steal/take-control chooser gate (A Fine Addition, Robbery, Ratón, `_04029`). Take-control flows filter this and never emit `EventAttachmentMoved`, so an unequip-only veto never sees those steals.
2. **`eventCheck(EventAttachmentUnequipped)`** — veto unless the host is dying:

```php
if ($event instanceof EventAttachmentUnequipped && $event->attachmentId == $this->Id)
{
    $owner = $this->attachedTo($event->theah);
    $canDiscard = $owner instanceof Character && $owner->IsDying;

    if (! $canDiscard)
    {
        throw new UserException("… cannot be destroyed or moved from the equipped character.");
    }
}
```

3. **`eventCheck(EventCardSentToLocker)`** — only when text names The Locker (Porcelain Heart). Object of Wonder / other abilities can `createCardSentToLockerEvent` on attachments; veto that path. Syrneth Hand `_01204` does **not** name Locker and only implements (1)+(2).

**WHY dying-host exception is mandatory:** character destroy runs `unEquipAllAttachments` while `IsDying = true`. A hard unequip veto softlocks the destroy chain (especially on a Leader host). Steal permanence stays on `canBeMoved()`; dying unequip is the only escape hatch.

**eventCheck vs handleEvent:** unequip veto runs in `eventCheck` *before* EventHub clears `AttachedToId`, so `$this->attachedTo($event->theah)` still works. Do not move this gate into `handleEvent`.

**Panzerhand vs Hand:** Kaspar's Panzerhand `_01047` is move-only (`canBeMoved` + `EventAttachmentMoved` throw) — no destroy/unequip veto. Use Hand/Heart when text says destroyed (or Locker).

References: CityAttachment `_01204` (Syrneth Hand — canonical destroy/move permanence), FactionAttachment `_05TimebombFlipped` (adds Locker veto). Steal-filter callers: `Technique_01096`, `Action_04029`, `Maneuver_01113`.

### Forced adversary combat-card −N Parry

When text is **`<b>Forced:</b> When the equipped character's adversary announces a combat card • it has -N[Parry]`** (always-on, no engage, not deferred):

```php
if ($event instanceof EventDuelCalculateCombatCardStats && $this->isAttached())
{
    if ($event->adversaryId == $this->AttachedToId)
    {
        $event->explanations[] = sprintf("%s: … -%d Parry.", $this->getInjectCode(), $n);
        $event->removeParry($n);

        if (! $event->dashedParry)
        {
            $note = sprintf("%s: -%d Parry to combat card", $this->Name, $n);
            $event->theah->recordDuelRoundColumnNote('maneuver', 'note_' . $this->Id, $note);
        }
    }
}
```

- Gate: `isAttached()` + `$event->adversaryId == $this->AttachedToId` (announcer is the host's duel adversary).
- Use **`removeParry`**, not a floor-at-zero subtract. WHY: negatives must stick so a later Technique/Maneuver +Parry nets correctly (`EventDuelCalculateCombatCardStats` comment / Syrneth Hand overflow bug).
- Duel note → **maneuver** column (Combat Card column only stores card ids). Skip when `dashedParry`.
- **Not** `EventCombatCardAnnounced` — that event is for Reaction offers (BoyBand `_05BoyBand`). Stats mutate on Calculate.
- **Not** deferred next-round arm (`Technique_01204` / `ReduceAdversaryParry`) unless text says "during the adversary's next round".

Reference: `_05TimebombFlipped`. Apply siblings: So It Begins `_01183`, Technique_01204 apply half, CAD GaryFlipped note shape.

### Forced leave-play → return to hand

When text is **"When the equipped character would leave play, return this card to your hand"** (often unkeyworded Forced — `_05Clap`):

`Character::unEquipAllAttachments` always queues `EventAttachmentUnequipped` then `createAttachmentDiscardedFromPlayEvent` for every attachment. The card must **redirect** that discard to hand when the *host character* is leaving play — not when this attachment alone is discarded.

**Do not:**
- **`eventCheck`-veto `EventCardDiscardedFromPlay` / unequip** — orphans the card (not in play, not discard, not hand). Unequip must still clear the host's `Attachments[]`.
- **Redirect on every unequip+discard** — type-limit, steal staging, and destroy-attachment also unequip+discard while the character stays in play.
- **Gate on `IsDying` alone** — NameGate / ability destroy / crew-cap Locker / Deal-with-the-Devil call `unEquipAllAttachments` **without** setting `IsDying` first, then queue `EventCharacterDestroyed` or `EventCardSentToLocker`.

**Two-path stash** (on the attachment class):

1. **`EventAttachmentUnequipped` for self** — stash `$leavePlayHostId = $event->characterId` (EventHub already zeroed `AttachedToId`). If `$character->IsDying`, also arm `$returnOnNextDiscard = true`.
2. **Death path** — on `EventCardDiscardedFromPlay` for self while `$returnOnNextDiscard`: queue remove-from-discard + add-to-hand; clear flags.
3. **Non-dying leave-play** — on `EventCharacterDestroyed` (`characterId`) or `EventCardSentToLocker` (`cardId`) matching `$leavePlayHostId`: same remove + add-to-hand; clear flags. Discard already ran (queued before Destroy/Locker).
4. **Attachment-only discard** — stash remains, no Destroy/Locker → **no** return. Clear stash on `EventDuskEndOfDay`.

**Redirect staging** (mirror steal-to-hand `Action_04029` / `Maneuver_01113`):

```php
$event->theah->queueEvent(EventFactory::createCardRemovedFromPlayerDiscardPileEvent($this->OwnerId, $this->Id));
$event->theah->queueEvent(EventFactory::createCardAddedToHandEvent($this->OwnerId, $this->Id));
```

**WHY `OwnerId`:** `createAttachmentDiscardedFromPlayEvent` routes faction attachments to the owner's discard — hand must match. **WHY queue on DiscardedFromPlay works:** that event has `runEventHubAfterCards = true`, so card `handleEvent` queues remove/add **before** the hub `moveCardInDeck`; the drain order is discard → remove → hand.

**Edge not covered by Destroy/Locker:** Retainer/Steward `placeOutOfPlay` → Purgatory after unequip with neither event. Document if Rules need it; prototype Clap accepts the gap.

**Contrast permanence (B):** Porcelain Heart / Syrneth Hand *block* unequip unless dying. Leave-play → hand *wants* unequip and redirects the discard. Do not mix the veto into this shape.

Reference: `_05Clap`. Steal staging siblings: `Action_04029`, `Maneuver_01113`. Dying-host stash sibling (different outcome): `Reaction_05Vulture`.

### Forced destroy at end of High Drama

When text is **`<b>Forced:</b> At the end of High Drama • Destroy this attachment`** (often paired with B'' on the same card — `_03066`):

```php
if ($event instanceof EventHighDramaPhaseEnd && $this->isAttached())
{
    $owner = $this->attachedTo($event->theah);
    if ($owner instanceof Character)
    {
        // notify why, then:
        $event->theah->queueEvent(EventFactory::createAttachmentUnequippedEvent($this->ControllerId, $owner->Id, $this->Id));
        $event->theah->queueEvent(EventFactory::createAttachmentDiscardedFromPlayEvent($this, $this->Id, $asEffect = true));
    }
}
```

- Trigger: `EventHighDramaPhaseEnd` (not `EventDuskEndOfDay` / phase-start). Mirror `_01025_Burden`.
- Destroy chain: unequip then `createAttachmentDiscardedFromPlayEvent` (`_01153` / `_01050`). Unequip clears the while-equipped condition.
- Use `$this->ControllerId` (equipper) for both events — correct even when attached to an opponent.

## Pattern B''' — Duel-scoped conditional stat / gamble reveal

When printed text is **passive** (no Forced / Action / Reaction / Technique keyword) and scoped to a duel condition — e.g. Assassin's Garb `_04006`:

> During a duel, while their adversary is wounded, the equipped character gains +1[Finesse] and reveals an additional card when they gamble.

Implement on the **attachment card class** only. Do **not** invent an Action/Reaction/Technique file.

### Do not use constructor `*Modifier`

`FinesseModifier` / `CombatModifier` / etc. are **always-on while equipped**. Conditional "during a duel / while X" bonuses must be applied and cleared dynamically.

### Stat half — Benci-style applied flag

Mirror character `_04001` (Benci) / Elena `_03004`: keep a `public bool $…BonusApplied` (or int delta like Elena's `$FinesseBonus`) on the attachment. Apply/clear via `createCharacterFinesseModifedEvent` / `createCharacterCombatModifiedEvent` (note factory typo `Modifed`).

**Recompute when the condition can change:**

| Event | Why |
|---|---|
| `EventDuelStarted` | Challenge wounds may already be on the adversary before the duel; IN_DUEL is set in `stDuelStarted` before this event queues |
| `EventCharacterWounded` / `EventCharacterHealed` | Adversary wound state flips mid-duel |
| `EventChallengerSwapped` / `EventDefenderSwapped` | Equipped character left the duel, or adversary identity changed |
| `EventAttachmentEquipped` | Mid-duel equip edge case |
| `EventDuelEnd` | Clear if still applied |
| `EventAttachmentUnequipped` | Clear if still applied |

**Gate for "should have bonus":** `isAttached()` + `Game::IN_DUEL` + equipped character is challenger or defender (`getDuelChallengerId` / `getDuelDefenderId`) + condition (e.g. adversary `Wounds > 0` via `getDuelOpponentId`).

**Stale wounds (WHY):** `EventCharacterWounded` / `EventCharacterHealed` run card `handleEvent` without guaranteed order. If the wounded character has not handled yet, `$character->Wounds` is stale — apply the event delta when `! $event->characterHandled` (same helper shape as Benci).

**Unequip AttachedToId footgun (WHY):** `EventAttachmentUnequipped` does **not** set `runEventHubAfterCards`, so EventHub runs **first** and zeroes `$this->AttachedToId` before the attachment's `handleEvent`. Undo the bonus using `$event->characterId`, not `$this->AttachedToId`. Skip restore/undo when `characterIsInDiscardOrLocker`.

**No Game condition / JS by default:** Benci does not stamp a `Game::*_CONDITION` for the combat bonus — the `*Modified` event updates the stat UI. Add a Soline/Harpoon condition only if Eddie wants a tooltip string.

**Not challenge-phase:** "During a duel" starts at `EventDuelStarted`. Do not hook only `EventGenerateChallengeThreat` — that misses mid-duel Finesse uses (gamble cap via `ModifiedFinesse - gamblesCount`, comparisons, UI).

### Gamble +1 half — `getNumberOfGambleCardsToReveal`

Base reveal count is **2** + sum of every card's `getNumberOfGambleCardsToReveal` (`Theah::getNumberOfGambleCardsToReveal`). Override on the attachment:

```php
public function getNumberOfGambleCardsToReveal(Theah $theah, Character $actor, array &$explanations): int
{
    $count = parent::getNumberOfGambleCardsToReveal($theah, $actor, $explanations);

    if ($this->isAttached()
        && $actor->Id == $this->AttachedToId
        && /* same duel condition, e.g. adversary wounded */)
    {
        $count += 1;
        $explanations[] = sprintf($theah->game->translate("%s: +1 …"), $this->getInjectCode());
    }

    return $count;
}
```

No applied-flag needed — evaluated at gamble time. Unconditional "when equipped character gambles" exemplars: Gallegos Blade `_01101`, Jägerarmbrust `_04017`, Devil Jonah `_03cd05`, Ivy `_02042`, Sarafina `_01010`.

**Passive gamble + separate Technique:** `_04017` has always-on gamble +1 **and** a normal Technique. Implement the reveal override on the attachment class; do **not** add `DUEL_GAMBLED` to the Technique unless the keyword says Gambling.

**Both halves can stack on one card** (`_04006`): +1 Finesse (more gambles allowed) **and** +1 card revealed per gamble — they are separate systems; implementing only one is wrong when both are printed.

### Covert passive ("Covert - … reveals an additional card when they gamble")

Printed *italic* `Covert -` (not `<b>Covert Action:</b>`) plus the Reminder "(Covert Abilities may only be used at uncontrolled locations.)" means the always-on gamble +1 only applies while the equipped character is at an **uncontrolled City location**. Same override as the unconditional gamble +1, with the Covert gate added **inside** it:

```php
public function getNumberOfGambleCardsToReveal(Theah $theah, Character $actor, array &$explanations): int
{
    $count = parent::getNumberOfGambleCardsToReveal($theah, $actor, $explanations);

    if (! $this->isAttached() || $actor->Id != $this->AttachedToId)
    {
        return $count;
    }
    if (! $theah->cardInCity($actor))
    {
        return $count;
    }
    // WHY cardInCity first: getCityLocation() THROWS for Home / non-City names.
    if ($theah->getCityLocation($actor->Location)->isControlled())
    {
        return $count;
    }

    $explanations[] = sprintf("%s (Covert): +1 …", $this->getInjectCode());
    return $count + 1;
}
```

- **WHY no duel-state gate:** "when they gamble" is already scoped by who the actor is; unlike `_04006` there is no "while the adversary is wounded". Do not add `IN_DUEL`.
- **WHY evaluate at gamble time (no flag / event listener):** control of the location can flip mid-duel; recomputing on each reveal-count call is always correct and needs no clear-up.
- **WHY `cardInCity` before `getCityLocation`:** `Theah::getCityLocation` throws for Home. Home has no control track, so Covert never applies there (consistent with `Action_05Forsythe`, Overcoat, Valeri).
- The Covert gate belongs on passive Covert text even if the Reminder is trimmed from the Text string — the keyword *Covert* is what matters.

Reference: `cad/_05Robin.php`.

References: `bas/_04006.php` (canonical attachment B'''), `bas/_04017.php` (always-on gamble + Technique combo), `_04001` (flag + wound delta — character host), `_01101` (always-on gamble +1), `_03004` (duel Finesse recomputed from dueling line).
