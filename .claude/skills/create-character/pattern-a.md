> Part of **create-character**. Open from [SKILL.md](SKILL.md) only when the shape table routes here — keep WHYs intact; do not summarize away regression traps.

## Pattern A — Passive ability via `handleEvent`

For text that has no player choice ("At the end of Dawn, draw five cards", "Your adversaries at Soline's location have -1 Finesse", "When Yevgeni plays a combat card, it gains +1 Thrust") — override `handleEvent` and gate the body on event type + identity + scope. Always call `parent::handleEvent($event)` first.

### Identity and scope gates

1. **Event type** — `instanceof EventXxx`.
2. **Identity** — usually `$event->cardId == $this->Id`, `$event->characterId == $this->Id`, `$event->playerId == $this->ControllerId`, or `$event->actorId == $this->Id`. The exact field depends on the event class; **read the event source file** to confirm.
3. **Liveness / scope** — at minimum a "this card is in play" check. For a Leader, the right check is usually `! $event->theah->game->characterIsInDiscardOrLocker($this)` (and `$this->ControllerId > 0` as a cheap pre-check). For an "in city" effect, also gate on `$event->theah->cardInCity($this)`.

### End-of-Dawn draw (canonical example — Cesca)

```php
public function handleEvent(Event $event)
{
    parent::handleEvent($event);

    if ($event instanceof EventPhaseDawnEnding && $this->ControllerId > 0)
    {
        $game = $event->theah->game;
        if ($game->characterIsInDiscardOrLocker($this))
        {
            return;   // dead Leader / destroyed Character — skip the effect
        }

        $game->notify->all("message", clienttranslate('${leader_inject_code}: ${player_name} draws five cards at the end of Dawn.'), [
            "leader_inject_code" => $this->getInjectCode(),
            "player_name"        => $game->getPlayerNameById($this->ControllerId),
        ]);

        for ($i = 0; $i < 5; $i++)
        {
            $drawEvent = EventFactory::createCardDrawnEvent($this->ControllerId, $this->getInjectCode());
            $event->theah->queueEvent($drawEvent);
        }
    }
}
```

WHY `characterIsInDiscardOrLocker` and not just `isControlled()`:

- A destroyed Leader still has a non-zero `ControllerId` — `isControlled()` returns true.
- The actual signal that the Leader is out of play is the `Location` (discard/locker).
- See `UtilitiesTrait::characterIsInDiscardOrLocker` for the canonical check.

Apply the same check on any Character ability that triggers off phase events.

### Fate's Silence blanking — ALL passive shapes MUST support blanking

Fate's Silence (`_04008`) stamps `FATES_SILENCE_CONDITION` on the equipped character (`$character->abilitiesAreBlanked()`). While blanked, Theah skips polymorphic `handleEvent` / `eventCheck` and runs only `handleCoreCharacterEvent` / `eventCheckCore`. That stops *new* event-driven passive triggers — it does **not** automatically blank:

1. **Direct method overrides** on the `Character` / `Leader` subclass (`getInfluencePressureValue`, `getEquipDiscount`, `getParleyDiscount`, `getNumberOfGambleCardsToReveal`, `hasTrait`, `countsAsEquippedWithRangedWeapon`, `canChallenge`, `canIntervene`, `canBeWoundedByOpponentAbilities`, `canReceiveAttachments`, `canPerformRiskAndSchemeAbilities`, `addAttachment`/`removeAttachment` stat caps):
   - Always guard with `$this->abilitiesAreBlanked()` (return `parent::...` / base `$value` / lift ban / drop exception).
   - Exception: `canEnterApproachDeck()` stays always-`false` for structural deck bans (`_02032`, `_05Orel`, `_05Volk`, `_05Steward`, `_05Retainer`, `_05Timebomb`).
2. **Stamped passives that leave lasting state** (`Modified*` stats, traits via `addTrait`, `Game::*_CONDITION` on another card, `$BuffedIds` / `$AffectedCharacterId` / `$CopiedTraits` / `$DuelTraitsApplied`, Technique grants, duel-line bonuses, dusk Resolve penalties, Weapon-equip buffers, Combat caps):
   - Override `onAbilitiesBlanked(Theah $theah)` — clear every stamp this card currently holds (same helpers as leave-play / scope-exit).
   - Override `onAbilitiesUnblanked(Theah $theah)` — recompute and re-apply if the printed condition still holds (skip if `$this->IsDying` or in discard/locker).
   - Defensive guard: early-return the passive body when `$this->abilitiesAreBlanked()` (Theah already skips `handleEvent`; Card's early-return still lets subclasses run after `parent::handleEvent`).
3. **Framework `instanceof` checks** (`StatesTrait`, `ArgumentsTrait`, `FrameworkActionsTrait`, `UtilitiesTrait`, `Theah` — e.g. standing Influence chips, engaged-intervene/challenge exceptions, duel-end rules):
   - Always require `! $character->abilitiesAreBlanked()`.

`_04008_Silence` calls `onAbilitiesBlanked` / `onAbilitiesUnblanked` immediately after add/remove of `FATES_SILENCE_CONDITION`. Default `Character` hooks are empty — **silence does not know about Giacinto/Danilo/etc.** Leaders are out of Silence's equip range (non-Leader only) but still guard overrides and implement the hooks for consistency / future blanking sources. Always add a `FATES_SILENCE_CONDITION` regression test for new passives.

WHY not "skip handleEvent is enough": Giacinto's −1 Influence was already stamped before Silence equipped; Astrid's `getInfluencePressureValue` and Makepeace's `getEquipDiscount` bypass `handleEvent` entirely; Terrell's `StatesTrait` `instanceof` hook ran without consulting `abilitiesAreBlanked()`.

References: `_04032` Giacinto (stamp-on-others); `_04cd04` Astrid / `_01094` Aníbal / `_01092` Makepeace / `_01010` Sarafina / `_03014` Kaspar / `_01190` Sigurd (direct overrides); `_01009` Cirilo / `_04cd02` Jack / `_04033` Iago (trait stamps); Technique grant auras `_01067` Jean / `_01063` Bastien / `_03051` Yepikhodov / `_02022` Stranahan / `_05Cooper` Vissenta; Risk Pattern E.3 (`create-risk/pattern-e.md`); hooks on `Character::onAbilitiesBlanked` / `onAbilitiesUnblanked`.

### Gambled combat-card stat bonus

For text like **"Sanjay's gambled combat cards have +1[Riposte]"** (not every combat card — only when the actor gambled this round):

```php
if ($event instanceof EventDuelCalculateCombatCardStats
    && $event->actorId == $this->Id
    && $event->gambled)
{
    $event->explanations[] = sprintf(
        $event->theah->game->translate("%s's gambled combat card gains +1 Riposte"),
        $this->getInjectCode()
    );
    $event->addRiposte(1);
}
```

WHY `$event->gambled` (not `Game::DUEL_GAMBLED` alone): `StatesTrait::stApplyCombatCardStats` sets `$event->gambled` for *this* combat-card stats pass. Roll-the-Bones additive stats force `gambled=false` — the chosen card is not a combat card (values attach to 01114); Sanjay must not get a second +1 on that pass. The `DUEL_GAMBLED` global is the right gate for **Gambling Technique** availability (`isAvailableToPlayer`); the calculate-stats event's own field is the right gate for **passive combat-card modifiers**.

Contrast: Yevgeni `_01116` adds +1 Thrust on every combat card (`actorId` only, no gambled gate). Sanjay `_03037` is the gambled-only variant.

Reference: `_03037` Sanjay, `_01116` Yevgeni.

### Combat-card trait → Lethal

For text like **"When Jak-Sen's combat card is a Sorcery, gain Lethal"** / **"When Rosa's combat card is a Revelry, gain Lethal"** — passive on the **card class**, not a Technique:

```php
if ($event instanceof EventDuelCalculateCombatCardStats && $event->actorId == $this->Id)
{
    $combatCard = $event->theah->game->getCardObjectFromDb($event->combatCardId);
    if ($combatCard && $combatCard->hasTrait("Sorcery"))  // or "Revelry", etc.
    {
        $lethalEvent = EventFactory::createGainLethalEvent($this->Id, $event->theah);
        $event->theah->queueEvent($lethalEvent);
        $event->explanations[] = sprintf(
            $event->theah->game->translate('%s: Combat card is Sorcery — Threat is Lethal.'),
            $this->getInjectCode()
        );
    }
}
```

WHY `EventDuelCalculateCombatCardStats` (not Technique Calculate): the printed ability is an unconditional duel passive tied to the combat card trait, not a chosen Technique. Rosa `_02033` is the Revelry sibling; Jak-Sen `_04041` is Sorcery.

WHY `getCardObjectFromDb($event->combatCardId)`: the calc event carries the combat card id directly — same load path as Rosa. Contrast Elena/Daichi Techniques that filter `getCombatCardsForCurrentRound()` by `ControllerId` for Technique availability.

Reference: `_04041` Jak-Sen, `_02033` Rosa.

### Drawing cards

- One card: `EventFactory::createCardDrawnEvent($playerId, $reason)` then `queueEvent`.
- N cards: loop and queue N events. The framework draws one card per event. (Yes, `_03001` literally queues five draw events in a loop.)
- The `$reason` string shows in the log alongside the draw. Use `$this->getInjectCode()` so the log links back to your card.

### Passive stat modifiers

For "Your <stat> increases / decreases by N":

```php
private function lowerFinesse(Character $character, Theah $theah)
{
    $event = EventFactory::createCharacterFinesseModifedEvent(
        $this->ControllerId,
        $character->Id,
        $character->ModifiedFinesse,                    // from
        $character->ModifiedFinesse - 1,                 // to
        $this->getInjectCode()                           // reason for log
    );
    $theah->queueEvent($event);
}
```

The factories are:
- `createCharacterCombatModifiedEvent`
- `createCharacterFinesseModifedEvent` (note the typo in the framework — `Modifed`, not `Modified`)
- `createCharacterInfluenceModifiedEvent`
- `createCharacterResolveModifiedEvent`
- `createCharacterPanacheModifiedEvent` (Leader only)

When the predicate that drives the modifier changes (a character moves into/out of the affected location, a duel ends), queue the inverse event to undo it. See `_01089` Soline el Gato — `lowerFinesse` on `EventDuelStarted`, `raiseFinesse` on `EventDuelEnd` / opposite swap. Track which character was affected on `$this->AffectedCharacterId` and set `$this->IsUpdated = true` so the change persists.

**Finesse floor / Absorbed flag (required for −N Finesse auras):** `EventHub` clamps with `max(0, NewFinesse)`. Applying −1 to a 0-FIN character stamps the condition but stores no reduction — later +1 buffs (Elena Sorcery line, Assassin's Garb, etc.) then show unpenalized FIN. Fix on Soline `_01089` / Sango `_04043`:
- `$FinessePenaltyAbsorbed` — true only when the −1 actually reduced stored ModifiedFinesse
- On apply: if `ModifiedFinesse > 0` queue −1 and Absorbed=true; else Absorbed=false (still stamp condition for tooltip)
- On clear: queue +1 if **Absorbed OR ModifiedFinesse > 0** (Absorbed alone can desync from a live stored −1 — e.g. new bool property defaults false after mid-duel deploy — while FIN>0 with the condition still on means restore; pure floor leftovers stay at FIN=0 and skip +1)
- On `EventCharacterFinesseModifed` for the affected character while condition active and !Absorbed and FIN > 0: queue −1 and Absorbed=true (re-absorb). Own re-apply sets Absorbed before that event drains → no loop.
- Swaps that share one Absorbed flag: **raise old then lower new** (never reverse).
- Soline also has `clearLeftoverDebuffs` from `stDuelEnd` (scan leftover condition) — Sango-shaped safety net.

### During a duel, Owner's adversary has −N[Stat]

For Tomoe Sango `_04043` ("During a duel, Sango's adversary has −1[Finesse]"):

**Lifecycle** — same duel-boundary events as Soline `_01089`:
- `EventDuelStarted` — if Owner is challenger → debuff defender; if Owner is defender → debuff challenger
- `EventDuelEnd` — restore
- `EventDefenderSwapped` / `EventChallengerSwapped` — clear if Owner leaves; apply if Owner enters; transfer if Owner's adversary is swapped while she remains

**Identity gate ≠ Soline.** Soline's printed text is a location aura ("adversaries at Soline's location") implemented as duel-time when *your* participant is at her location. Sango's printed text is **"Sango's adversary"** — gate on `$event->challengerId == $this->Id` / `$event->defenderId == $this->Id` (Owner herself participating). Do not copy Soline's controller+location gate onto "Owner's adversary" wording.

**Condition + client notifs** — stamp a named `Game::*_CONDITION` on the adversary and fire `*ConditionStarted` / `*ConditionEnded` notifs (Giacinto / Soline tooltip pattern). Wire the string constant in `Game.php`, `seventhseacityoffivesails.js`, and `Notifications.js`. Idempotent `hasCondition` before ±1 so double-apply cannot stack.

**Finesse floor** — same `$FinessePenaltyAbsorbed` + `EventCharacterFinesseModifed` re-absorb as Soline (see above). Do not ship a −1 Finesse duel aura without it.

**Clear immediately when Owner leaves play mid-duel** (user-confirmed for Sango):

| Event | Why |
|---|---|
| `EventCharacterDestroyed` + `characterId == Owner.Id` | Destroy has `runEventHubAfterCards = true`, then EventHub **recreates** the card (`instantiateCard`) — wipes `$AffectedCharacterId`. Clear in card `handleEvent` **before** that recreate. |
| `EventCardSentToLocker` + `cardId == Owner.Id` | Destroy does **not** emit CardSentToLocker (EventHub comment). This covers spend-to-locker paths. |

WHY not rely on `EventDuelEnd` alone after destroy: locker cards are not loaded by `Theah::buildCity`, so `EventDuelEnd` never runs on the recreated Owner. Leaving the sticky condition on the adversary forever is the regression.

**Optional safety-net** (Sango): mirror the debuffed id into a game global on apply; clear the global on restore; call a static `clearPendingDebuff($game)` from `StatesTrait::stDuelEnd` (Desideria `flushPendingRecovers` shape). Primary path is still immediate Destroy/Locker clear — the flush is a no-op when the global was already zeroed.

Reference: `_04043` Tomoe Sango; Soline lifecycle sibling `_01089`; leave-play clear sibling `_04032` Giacinto (Destroy + CardSentToLocker pair).

### While equipped with a Weapon (count-transition, not a bool flag)

For "While <Owner> is equipped with a **Weapon**, he gains +N[Stat]" — mirror Rena `_01040` / Íñigo `_03039`. Hook `EventAttachmentEquipped` and `EventAttachmentUnequipped` with `characterId == $this->Id`. After the event, count Weapons in `$this->Attachments` (Attachments already reflects the new set). Queue `+N` only when `weaponsCount == 1` (transition into "has a Weapon"); queue `−N` only when `weaponsCount == 0` (last Weapon left).

WHY count-transition instead of a `$WeaponBonusApplied` bool: Offhand / multi-Weapon equip paths can equip a second Weapon without the first leaving — a naïve "equip Weapon → +1" would stack. Counting after the event applies the bonus exactly once while any Weapon is present.

Use `createCharacterCombatModifiedEvent` or `createCharacterFinesseModifedEvent` (framework typo `Modifed`). Do not invent a Weapon-specific helper.

Contrast **"you may consider <Owner> equipped with a Ranged Weapon"** below — that is not a stat and not a count of real Weapons.

### Consider equipped with a Ranged Weapon

For **"While using your abilities, you may consider <Owner> to be equipped with a Ranged Weapon"** (`_05Sniper` Eleanor; `_05Sniper43` dropped this for an equip→draw Reaction):

This is a boolean fiction for "if equipped with a Ranged Weapon" gates. It is **not** a FakeAttachment (those show up for unequip, engage, destroy, and opponent checks) and **not** Rena's Weapon count-transition (that changes a stat while a real Weapon is attached).

`Character::countsAsEquippedWithRangedWeapon(Theah $theah, int $actingPlayerId = 0)` walks Attachments for Weapon **and** Ranged and returns true for any checker. Override on the card:

1. Call `parent::` first — a real gun still counts for opponents and while blanked.
2. Then the fiction, only when all of these hold:
   - `!$this->abilitiesAreBlanked()` (Fate's Silence drops the sentence; the real gun above remains)
   - `$this->isControlled()` and `$actingPlayerId === $this->ControllerId` — "while using **your** abilities." Opponent checks pass their own id and must not see the fiction.
   - not `characterIsInDiscardOrLocker`
   - `$theah->cardInPlay($this)` — city or Home. Hand does not count.

"May" is the permission to satisfy those gates. Do **not** add a choice prompt. Every current gate is a benefit. A prompt belongs only if some future ability is worse when she counts as equipped.

**Call sites that must use the method** (pass the player who is using the ability):

- `Action_01055` Long Shot performers
- `Maneuver_01055` duel participant
- `Reaction_04020` Vantage Point performers (`$ownerPlayerId`)

Broader positive gates use helpers that chain through this fiction (do **not** invert for "unequipped" requirements — "may" is permission for if-equipped benefits only):

- `Character::countsAsEquipped` — any attachment **or** Ranged fiction (`Action_01061` Well-Equipped Action)
- `Character::countsAsEquippedWithWeapon` — real Weapon **or** Ranged fiction (`Maneuver_01061` Well-Equipped Maneuver)

A new "if your performer/participant is equipped with a Ranged Weapon" check goes through this method. Do **not** copy the old attachment loop.

**Do not route engage / destroy / pick-this-attachment through it.** Katain `Technique_02011` lists Katain's real unengaged Weapon+Ranged attachments and then `createCardEngagedEvent` on the chosen id. Eleanor has no card to engage, and that technique does not call `countsAsEquippedWithRangedWeapon`. Wiring the fiction into Katain would offer a technique that cannot pay its cost.

Reference: `_05Sniper`.

### Dynamic stat bonuses tied to the dueling line

For text like "Elena has +1[Finesse] for each **Sorcery** in her dueling line" — the bonus changes round-to-round as cards enter the dueling line. There is no event fired when a card enters `LOCATION_DUELING_LINE` (`FrameworkActionsTrait::actDuelActionChooseCombatCard` and the maneuver paths call `$this->cards->moveCard(...)` directly, bypassing the `EventCardMoved` path). So we recompute at duel-round boundaries instead.

Pattern (mirror `_03004` Elena):

```php
public int $FinesseBonus = 0;   // running state — survives across reaction-loop iterations via IsUpdated

public function handleEvent(Event $event)
{
    parent::handleEvent($event);
    if ($this->ControllerId == 0) return;

    if ($event instanceof EventDuelEndOfRound)
    {
        $this->recomputeFinesseBonus($event->theah);
    }

    if ($event instanceof EventDuelEnd)
    {
        // Subtract the running bonus directly; do NOT recount.
        // EventDuelEnd fires BEFORE the dueling-line cards are discarded
        // in stDuelEnd, so a recount would still see Sorcery cards.
        $this->applyFinesseDelta(0, $event->theah);
    }
}

private function recomputeFinesseBonus(Theah $theah): void
{
    // "Her dueling line" — LOCATION_DUELING_LINE is keyed per-player_id,
    // not per character. If a different one of this player's characters is
    // the duelist, the cards in the line belong to *them*, not the owner.
    $challengerId = $theah->getDuelChallengerId();
    $defenderId   = $theah->getDuelDefenderId();
    if ($this->Id != $challengerId && $this->Id != $defenderId)
    {
        $this->applyFinesseDelta(0, $theah);
        return;
    }

    $cards = $theah->getCardObjectsAtLocation(Game::LOCATION_DUELING_LINE, $this->ControllerId);
    $count = 0;
    foreach ($cards as $card)
    {
        if ($card->hasTrait("Sorcery"))  // or whatever trait the card text names
        {
            $count++;
        }
    }
    $this->applyFinesseDelta($count, $theah);
}

private function applyFinesseDelta(int $newBonus, Theah $theah): void
{
    $delta = $newBonus - $this->FinesseBonus;
    if ($delta == 0) return;

    $finesseEvent = EventFactory::createCharacterFinesseModifedEvent(
        $this->ControllerId, $this->Id,
        $this->ModifiedFinesse, $this->ModifiedFinesse + $delta,
        $this->getInjectCode()
    );
    $theah->queueEvent($finesseEvent);

    $this->FinesseBonus = $newBonus;
    $this->IsUpdated = true;
}
```

WHY recompute at `EventDuelEndOfRound` (not on every event):

- It is the cleanest boundary: both players' combat cards have resolved into the dueling line, and the *next* round's gambling hasn't fired yet. Gamble capacity is `ModifiedFinesse - gamblesCount` (see `FrameworkActionsTrait::actChooseGambleCard`) — recomputing here means the bonus is correct *before the next round's gambling*, which is when Finesse matters in a duel.
- Recomputing on a calc event (e.g. `EventDuelCalculateCombatCardStats`) is wrong because that event doesn't expose Finesse — it exposes parry/riposte/thrust on the combat card. The card text modifies *Finesse* itself; both consumers (gamble capacity and any other card reading `ModifiedFinesse`) must see the updated stat.

WHY reset at `EventDuelEnd` via `applyFinesseDelta(0, ...)` and NOT a recount:

- `StatesTrait::stDuelEnd` queues `EventDuelEnd` BEFORE queueing the `CardDiscardedFromHand` events that empty the dueling line. So at `EventDuelEnd` handling time, the dueling line still contains the round's Sorcery cards — a naive recount would re-apply the bonus instead of clearing it. Directly applying `delta = 0 - currentBonus` (the inverse-event approach) is correct.

WHY gate on the owner being a duel participant:

- `LOCATION_DUELING_LINE` is keyed per player_id in the deck table, not per character. If Elena's player has a *different* character dueling (e.g. Aja), Aja's combat cards land in the *same per-player dueling line* — a naive recount would credit Elena with cards she didn't play. Card text says "her dueling line", so gate on `$this->Id == challengerId || $this->Id == defenderId`.

Edge cases (Elena journal `2026-05-16-01-elena-agnelli-03004-implementation.md` flags these explicitly — re-read it before you implement a similar effect):

- **Card pulled from the dueling line mid-round.** The recount catches it at end-of-round; if anything pulls it earlier (rare), the bonus stays inflated for the rest of the current round. Acceptable — no event lets us hook arbitrary departures from the line.
- **Owner swapped into / out of an in-progress duel.** Not handled by the basic pattern. The next `EventDuelEndOfRound` recomputes from the player's line, which may already contain cards played by a prior duelist. Flag for QA if the text is sensitive to this; usually unimportant.
- **Owner destroyed mid-duel.** `EventDuelEnd` still fires and resets the bonus. `ModifiedFinesse` on a discarded card doesn't affect anything else, so no special handling needed.

### Adversary cannot Maneuver while trait in dueling line

For text like **"While Raven has a Ranged card in her dueling line, the adversary cannot perform Maneuvers"** — a **live condition** ban (not a Technique that arms a sticky flag). Override `eventCheck` on the **card class**:

```php
public function eventCheck(Event $event)
{
    parent::eventCheck($event);

    // WHY EventResolveManeuver + adversaryId (Maryam Technique_01186): blocks only the
    // adversary's Maneuvers. Owner's own Maneuvers stay legal.
    if ($event instanceof EventResolveManeuver && $event->adversaryId == $this->Id)
    {
        if ($this->hasTraitCardInDuelingLine($event->theah, "Ranged"))
        {
            throw new UserException(/* … */);
        }
    }
}

private function hasTraitCardInDuelingLine(Theah $theah, string $trait): bool
{
    // WHY participant gate (Elena): LOCATION_DUELING_LINE is per-player.
    $challengerId = $theah->getDuelChallengerId();
    $defenderId = $theah->getDuelDefenderId();
    if ($this->Id != $challengerId && $this->Id != $defenderId)
    {
        return false;
    }

    foreach ($theah->getCardObjectsAtLocation(Game::LOCATION_DUELING_LINE, $this->ControllerId) as $card)
    {
        if ($card->hasTrait($trait))
        {
            return true;
        }
    }
    return false;
}
```

| Shape | When | Event | Scope |
|---|---|---|---|
| **Live dueling-line condition** (Raven `_04012`) | While trait card is in Owner's line | `EventResolveManeuver` + `adversaryId == Owner.Id` | Re-check line each resolve — no sticky flag |
| **Armed Technique flag** (Maryam `Technique_01186`) | After Technique resolves, until Owner's next round / duel end | Same Resolve + `adversaryId` gate + `$CancelOpponentManeuvers` | Sticky bool on the Technique |
| **Global ban while Maneuver active** (Maneuver_01129) | After that Maneuver resolves for the rest of the duel | `EventManeuverActivated` (and Techniques) when `$IsActive` | Blocks **everyone**, including the Owner |

WHY not `EventManeuverActivated` for Raven/Maryam: Activated has no `adversaryId` — you'd invent controller comparisons and still need the participant/line gates. Resolve's `adversaryId` is the established adversary-scoped backstop.

Acceptable UX gap (Maryam too): the adversary may still *select* a Maneuver and fail at resolve. An Activated-time block would be an enhancement, not the mirror.

Reference: `_04012` Raven; `Technique_01186` Maryam; contrast `Maneuver_01129`.

### Location-counting passives — `EventCardMoved` fires BEFORE the DB updates

For "while you control another X at <Owner>'s location, she has +N [Stat]" (Angeline Dèmone `_03026`) or any other passive that **counts who is at a location** in response to `EventCardMoved` — the DB location field hasn't been updated yet when card->handleEvent runs. `EventCardMoved` sets `runEventHubAfterCards = true`, so the EventHub's location update runs AFTER every card's `handleEvent`. A naive `getCharactersAtLocation($this->Location)` returns the *pre-move* state: the moving card is still at `fromLocation`, not at `toLocation`.

01037 Edeline works around this by passing an explicit `$adjustment` int (`+1` for IN, `-1` for OUT) added to the count — fine for "+1 per character at this location" because every character contributes equally. **Binary "any qualifying member" bonuses can't use the adjustment shape** — you need to know the moving card's identity/trait/controller to decide whether to count it.

Pattern (mirror `_03026` Angeline):

```php
private function updateInfluence(Theah $theah, string $location, ?EventCardMoved $moveEvent = null): void
{
    $characters = $location == Game::LOCATION_PLAYER_HOME
        ? $theah->getCharactersAtHomeByPlayerId($this->ControllerId)
        : $theah->getCharactersAtLocation($location);

    $bonus = 0;
    foreach ($characters as $character)
    {
        // WHY: EventCardMoved fires before DB updates — a card moving OUT of
        // $location is still listed there. Exclude it from the count.
        if ($moveEvent !== null
            && $character->Id == $moveEvent->cardId
            && $moveEvent->fromLocation == $location
            && $moveEvent->toLocation != $location)
        {
            continue;
        }
        if ($character->Id != $this->Id
            && $character->ControllerId == $this->ControllerId
            && $character->hasTrait("Sorcerer"))
        {
            $bonus = 1;
            break;
        }
    }

    // WHY: Same stale-DB reason — a card moving IN isn't listed at $location yet.
    if ($bonus == 0
        && $moveEvent !== null
        && $moveEvent->cardId != $this->Id
        && $moveEvent->toLocation == $location
        && $moveEvent->fromLocation != $location)
    {
        $movingCard = $theah->getCardById($moveEvent->cardId);
        if ($movingCard !== null
            && $movingCard->ControllerId == $this->ControllerId
            && $movingCard->hasTrait("Sorcerer"))
        {
            $bonus = 1;
        }
    }

    $newInfluence = $this->Influence + $bonus;
    if ($newInfluence == $this->ModifiedInfluence) return;   // no-op gate

    $theah->queueEvent(EventFactory::createCharacterInfluenceModifiedEvent(
        $this->ControllerId, $this->Id,
        $this->ModifiedInfluence, $newInfluence,
        $this->getInjectCode()
    ));
}
```

In `handleEvent`, pass the event so the helper can compensate:

```php
if ($event instanceof EventCardMoved && $event->cardId == $this->Id)
    $this->updateInfluence($event->theah, $event->toLocation, $event);

if ($event instanceof EventCardMoved && $event->cardId != $this->Id && $event->toLocation == $this->Location)
    $this->updateInfluence($event->theah, $this->Location, $event);

if ($event instanceof EventCardMoved && $event->cardId != $this->Id && $event->fromLocation == $this->Location)
    $this->updateInfluence($event->theah, $this->Location, $event);
```

WHY a no-op gate (`$newInfluence == $this->ModifiedInfluence` early-return): even when the bonus value doesn't change, naive code queues a same-value `*ModifiedEvent` for every triggering event (a non-Sorcerer moving in, an opponent's character entering, etc.). The framework still processes those no-op events. The gate trims log noise and event-loop work.

**Apply the same gate to `_01037`-style adjustment-int patterns** — Edeline's `updateInfluence` also benefits from skipping a same-value event. Add `if ($newInfluence == $this->ModifiedInfluence) return;` before queueing.

WHY not just hook the post-tense `EventCardMoved` differently — there's no later "after DB updates" event for moves. `runEventHubAfterCards = true` puts the EventHub's write AFTER card handleEvent, period. The choice is: read stale DB and compensate, or hook `EventCharacterMustered`/`EventApproachCharacterPlayed` (which don't have the timing problem) and forgo the move trigger entirely. Card text that says "while X is at this location" needs the move trigger.

Reference: `_03026` Angeline (binary bonus), `_01037` Edeline (per-character count via `$adjustment` int).

### ±N Influence per Renown at this location

For **"<Owner> has −1 [Influence] for each Renown at his location"** (`_05Dandy` Claude). This is a standing stat on the card chip. Pressures then read `ModifiedInfluence`. It is **not** a pressure reaction.

Do **not**:

- Override `getInfluencePressureValue`, or set a flag on `EventPressureOccuring`. That is Aníbal `_01094` ("during pressures, +2 while Renown ≤ 1") and base Claude `_01184` ("during pressures, +1"). The chip stays at the printed number and the bonus exists only when a pressure is totaled.
- Copy Aldo `_01007`'s `Influence + count`. Absolute assignment wipes attachment modifiers, and EventHub clamps `ModifiedInfluence` at 0 (`max(0, NewInfluence)`). If printed Influence is 4 and Renown is 10, the chip is 0. Restoring from the chip cannot get back to 4.

Track two public ints, set `UnclampedInfluence = ModifiedInfluence` after `resetCard()`:

- `AppliedRenownPenalty` — how much this passive is currently subtracting.
- `UnclampedInfluence` — last intended Influence, which may be negative.

```php
$desired = /* Renown at $location, or 0 at Home / non-city / while blanked */;
if ($desired === $this->AppliedRenownPenalty) return;

$newUnclamped = $this->UnclampedInfluence + $this->AppliedRenownPenalty - $desired;
$oldChip = $this->ModifiedInfluence;
$reported = max(0, $newUnclamped);
$this->UnclampedInfluence = $newUnclamped;
$this->AppliedRenownPenalty = $desired;
$this->ModifiedInfluence = $reported;   // write now; see WHY below
$this->IsUpdated = true;

if ($reported === $oldChip) return;     // still queue nothing

// NewInfluence is the clamped chip, never a negative.
$theah->queueEvent(EventFactory::createCharacterInfluenceModifiedEvent(
    $this->ControllerId, $this->Id, $oldChip, $reported, $this->getInjectCode()
));
```

WHY write the chip inside the sync, not only via the queued event: `EventCardMoved` can be processed before that modifier. If the chip still shows the old number, a Home restore sees "already printed" and skips, then the stale penalty event paints the city penalty back on. Writing immediately makes the next sync queue a real delta. The event is still queued so the client notif fires.

WHY `getCityLocation` is gated: it throws when the name is not a city location. Home and non-city contribute 0. Check `LOCATION_PLAYER_HOME` / `locationInCity` first.

Hooks:

| Event | What to pass | Timing |
|---|---|---|
| `EventCardMoved` and `cardId == Id` | `$event->toLocation` | Hub has **not** written `Location` yet (`runEventHubAfterCards = true`). |
| `EventCharacterMustered` and `characterId == Id` | `$event->location` | Destination is the authority. He may still report the faction deck on this object. Hub usually moves him first. |
| `EventRenownAddedToLocation` / `EventRenownRemovedFromLocation` and `location == Location` | `$this->Location` | Hub already updated `CityLocation->Renown` (hub-before-cards). |
| `onAbilitiesBlanked` / `onAbilitiesUnblanked` | `$this->Location` | Fate's Silence skips `handleEvent`. Wire these even on a Leader Silence cannot equip. |

On `EventCharacterInfluenceModified` for this card: if `Reason !== getInjectCode()`, add `(NewInfluence − OldInfluence)` onto `UnclampedInfluence` and return. Own events already wrote Unclamped before they were queued; adding their delta applies the penalty twice. EventHub has already set the chip to `NewInfluence` before `handleEvent`.

Attachment equip does **not** emit that event. `addAttachment` adds `InfluenceModifier` onto `ModifiedInfluence` only. Fold the equipped sum into `UnclampedInfluence` before the Renown sync, and remember how much is already folded (`TrackedAttachmentInfluence` on `_05Dandy`). Otherwise the next sync rebuilds the chip without the attachment. Crystal Eye's +1 then cancels a Renown coming off: the chip stays put and no log line is queued. An Influence lock owns the chip — do not fold over it. A table that already lost the +1 heals on the next `buildCity` (`repairAttachmentInfluence`).

**Location Influence labels.** `eventAffectsLocationInfluenceTotals` already includes `EventCharacterInfluenceModified`, `EventCardMoved`, `EventCharacterMustered`, and `EventCharacterDestroyed`. The refresh runs after hub and cards, so a muster, a move, and a destroy recount with the chip just written and with him already at the new place or already in the locker. Renown add/remove is **not** on that list. The follow-up Influence event refreshes the labels, and only when the reported chip changed. If he is elsewhere, or the chip stays 0 while more Renown arrives, the labels correctly stay put. Do not add a second pressure-time adjustment in `getLocationInfluenceTotalsData`.

Reference: `_05Dandy`. Contrast `_01007` Aldo (absolute +1 per Renown), `_01094` Aníbal and `_01184` (pressure-only).

### Setup draw after the existing shuffle

For **"During setup, draw N cards. *(After shuffling)*"** on a Leader (`_05Dandy`):

- `handleEvent` on `EventTableSetup` when `ControllerId != 0`. Call `parent::handleEvent` first (scheme Panache / destroy).
- Do **not** shuffle. `buildDecks` already shuffled the faction deck before `SETUP_TABLE`. The parenthetical is that order.
- Cap: `$available = count($deck->getCardsInLocation($game->getPlayerFactionDeckName($this->ControllerId)))`. Draw `min(N, $available)` via `createCardDrawnEvent($this->ControllerId, $this->getInjectCode())`.
- WHY `getCardsInLocation` not `countCardsInLocation`: the test deck stub only implements the former. An empty deck must not fall through into `playerDrawCard`, which reshuffles the discard.

Reference: `_05Dandy`. Setup *choices* (reveal / search) stay the `_01006` state-machine shape.

### Multi-stat location aura — flag ±1, not absolute

For text like Axelle `_04022` ("While you control a Duelist at this location, Axelle gains +1 Finesse and +1 Influence"):

- Same **Angeline lifecycle** (move / muster / approach / destroy / recruit) and **stale-DB** exclude-out / include-in.
- Prefer **Ise/Benci public bool flag** + `createCharacterFinesseModifedEvent` / `createCharacterInfluenceModifiedEvent` (±1) **only on flag transition**.
- WHY not Angeline absolute `$this->Stat + $bonus`: Axelle buffs stats that attachments also mutate — absolute would wipe those mods on every recount. Single-stat Influence-only Angeline still uses absolute; multi-stat (or Combat/Finesse that attachments commonly touch) use the flag.

Reference: `_04022` Axelle; `_03026` Angeline (single-stat absolute); `_04001` Benci / `_03016` Ise (flag).

### Opposed by N+ wounded characters — location count + wound state

For text like "While Benci is opposed by two or more wounded characters, he gains +1[Combat]" (`_04001` Benci). Combine:

1. **Ise flag ±1** for the Combat bonus (attachments also mutate `ModifiedCombat` — do **not** set absolute `Combat + bonus`).
2. **Angeline/Edeline location recount** on `EventCardMoved` / muster / approach / destroy / recruit, counting **opposing** characters (`isNotControlledByPlayer`) with wounds.
3. **Wound/heal recount** on `EventCharacterWounded` / `EventCharacterHealed` when the event character is at Owner's location (or is Owner — usually irrelevant for opposing counts).

**Home short-circuit (load-bearing):** `Game::LOCATION_PLAYER_HOME` is one location string for every player. `getOpposingCharactersAtLocation(HOME, …)` returns enemies sitting at *their* Homes. You cannot be "opposed" at Home — if `$location == LOCATION_PLAYER_HOME`, return count `0`.

**Wound-event order:** cards handle `EventCharacterWounded` in foreach order; the wounded character may not have run yet when Owner recounts. If `$event->characterId == $character->Id && ! $event->characterHandled`, add `$event->wounds` (or subtract for heal) when testing `Wounds > 0`.

**Move stale-DB:** same Angeline exclude-out / include-in when the moving card is an opposing wounded character.

Reference: `_04001` Benci; Ise `_03016` (flag); Angeline `_03026` (location timing).

### Opposing trait −N Influence at Owner's location

For text like Giacinto `_04032` ("Opposing **Sorcerers** have −1[Influence]"):

This is a **debuff aura on opposing characters**, not a self-buff. Mirror Contempt and Hatred `_01143` for the apply/remove/condition/notif machinery, but scope like Benci/Axelle (location + opposing), not global.

1. **Track debuffed character ids** on the aura source (survive via `IsUpdated`).
2. **Apply** −N via `createCharacterInfluenceModifiedEvent` + a named `Game::*_CONDITION` string + `conditionsApplied` notif on each newly qualifying Sorcerer.
3. **Remove** +N + `conditionsRemoved` when they leave scope (move away, lose Sorcerer, Owner leaves, etc.).
4. **Eligible set** = opposing (`getOpposingCharactersAtLocation` / controller mismatch) + `hasTrait("Sorcerer")` at **Owner's current location**.
5. **Home → empty list** — same shared-`LOCATION_PLAYER_HOME` trap as Benci. Clear every debuff when Owner moves Home; skip muster/recruit hooks while Owner is at Home.
6. **Stale-DB on `EventCardMoved`** — Angeline exclude-out / include-in when recounting who shares Owner's location.
7. **Lifecycle hooks** — move / muster / approach / destroy / recruit / Owner sent to locker (clear all).
8. **Fate's Silence** — override `onAbilitiesBlanked` / `onAbilitiesUnblanked` (clear all debuffs / re-apply at location). See Pattern A "Fate's Silence blanking".

WHY not global `_01143`: printed "Opposing" in this codebase always means same location + different controller. A city-wide Influence tax would over-hit.

Reference: `_04032` Giacinto; condition/notif sibling `_01143`; location opposing siblings `_04001` Benci / `_04022` Axelle.

### Opposing −N Influence while opponent controls equal or more characters

For text like Mikael `_05Seadog` ("While an opponent controls equal or more characters than you, their characters opposing Mikael have −1[Influence]"):

Same Giacinto location opposing Influence machinery (condition + Influence ModifiedEvent + client notifs + Home empty + Silence blank/unblank + stale-DB on move), with two changes:

1. **No trait filter** — every opposing character at Owner's location is a candidate.
2. **Per-opponent count gate** (Ren `_01121` shape): stamp only when `count(opponent's in-play characters) >= count(Owner controller's in-play characters)`. **"their characters"** means only that outnumbering/tying opponent's opposing characters — a second opponent who is outnumbered stays clean even at the same location.

**Count flips without a local move.** A muster/destroy elsewhere can turn the aura on or off for characters already standing at Owner's location. Giacinto's arrival-only apply is not enough — **resync** on any `EventCharacterMustered` / `EventApproachCharacterPlayed` / `EventCharacterRecruited` / `EventCharacterDestroyed` (any character). On Destroy, **exclude `$event->characterId` from both counts** — `runEventHubAfterCards` still lists the victim in `getCharactersInPlay*` during card `handleEvent`.

Reference: `_05Seadog`; Giacinto `_04032`; Ren count `_01121`.

### Opposing characters' Influence cannot exceed their base Influence

For text like Monsignor `_05Monsignor` ("Opposing characters' [Influence] cannot exceed their base [Influence]"):

Same Giacinto location opposing Influence **lifecycle** (Home empty, stale-DB on move, Destroy+Locker clear, Silence blank/unblank, condition + client notifs), but the stamp is a **variable cap**, not flat −1.

1. **`$CappedAmounts[characterId => excess]`** on Owner — how much Influence this aura currently suppresses. Survive via `IsUpdated`.
2. **Sync:** `trueInfluence = ModifiedInfluence + applied`; `desired = max(0, trueInfluence - printed Influence)`; queue InfluenceModified by `applied - desired` (delta) and set condition when `desired > 0`.
3. **Optimistically write `ModifiedInfluence`** when queuing the delta — otherwise a second sync (or test `takeQueuedEvents`) treats the still-high chip as fresh excess on top of the pending stamp. EventHub will set the same `NewInfluence` on flush.
4. **Re-sync on `EventCharacterInfluenceModified`** when Reason is **not** Owner's inject code — mid-aura +N must be re-absorbed.
5. **Also `EventAttachmentEquipped` / `Unequipped`** — `addAttachment` / `removeAttachment` mutate Influence **without** emitting InfluenceModified (Dandy Crystal Eye trap).
6. **Do not** copy Giacinto's `hasCondition` early-return alone — variable excess must recalculate.

Reference: `_05Monsignor`; flat −1 siblings `_04032` Giacinto / `_05Seadog`.

### Location Technique grant aura — "Your other characters / your \<Trait\>s at this location gain: Technique: …"

For text like Jean Urbain `_01067` ("Your other Musketeers … gain Technique"), Stranahan `_02022` ("Your Musketeers … gain Lethal"), Yepikhodov `_03051` ("Your other characters … gain Technique: Engage … Copy …"), Bastien `_01063` ("Your characters … gain Technique: Swap…"), or CAD Vissenta `_05Cooper` ("Your Thugs … gain Technique: +1 Thrust"). This is a **card-class `handleEvent` passive**, not a Reaction and not a Technique mounted on the aura source himself (unless the printed text also gives him the Technique).

**Lifecycle (canonical Jean shape + leave-play fix):**

| Event | What to do |
|---|---|
| `EventCharacterRecruited` | If the recruit is another controlled character at the aura source's non-Home location → grant |
| `EventCharacterMustered` | Aura source mustered to city → grant all controlled allies there; other controlled ally mustered to aura source's city location → grant them. WHY: muster does **not** emit `EventCardMoved` (Bastien / Jean gap). |
| `EventCardMoved` (`cardId == aura source`) | Strip at `fromLocation`; grant at `toLocation` (both skip Home) |
| `EventCardMoved` (other card `toLocation == aura source.Location`) | Grant to the arriving controlled ally |
| `EventCardMoved` (other card `fromLocation == aura source.Location`) | Strip from the departing ally |
| `EventCharacterDestroyed` (`characterId == aura source`) | **`clearGranted*`** — strip ClassId across controlled **in-play** (see leave-play below). Run **before** the blank early-return so leave-play still clears while Silence is on. |
| `EventCardSentToLocker` (`cardId == aura source`) | **Same `clearGranted*`** — spend-to-locker / crew-cap sink |
| **`onAbilitiesBlanked` / `onAbilitiesUnblanked`** | **Required** — Fate's Silence skips polymorphic `handleEvent`, so granted Techniques on allies would stick. Blank → same `clearGranted*` as leave-play; unblank → re-grant at current non-Home location (dedup via `getTechniqueByClassId`). See Pattern A "Fate's Silence blanking". Wire even on Leaders (Silence-immune today) for consistency. |

**Leave-play clear (CRITICAL — Destroy alone is not enough):**

- **Destroy does not emit `EventCardSentToLocker`** (EventHub). Spend-to-locker / crew-cap does not emit `EventCardMoved` either — hub `moveCard`s to Locker directly.
- **`EventCardSentToLocker` is hub-first** — when card handlers run, `$this->Location` is already the locker. A location scan of `$this->Location` therefore finds **no** allies and silently leaks the granted Technique.
- **Canonical clear:** iterate `getCharactersInPlayByPlayerId($this->ControllerId)`, skip self, `removeTechnique` by ClassId. Works for both Destroyed (`runEventHubAfterCards` — still in play during handlers) and CardSentToLocker (already in locker; allies still in play).
- **Skip self on clear** when the aura source also mounts a native Technique with the **same ClassId** as the grant (Jean: own `Technique_01067` + granted PlusOneRiposte ClassId `Technique_01067`; Bastien: native + granted `Technique_01063Swap`). Vissenta/Yepikhodov grants don't collide with a native ClassId on self, but skipping self is still harmless.

**Grant / remove recipe:**

```php
$technique = new Technique_PlusOneThrust(); // or Technique_NNNNN / PlusOneRiposte / …
$technique->setId("Technique_NNNNN");   // sets ClassId too — required for later lookup
$technique->setOwnerId($character->Id); // Id becomes "{charId}_Technique_NNNNN"
$character->addTechnique($technique, $game);

// remove:
$technique = $character->getTechniqueByClassId("Technique_NNNNN");
if ($technique) $character->removeTechnique($technique, $game);
```

WHY `setId` before `setOwnerId`: `setId` overwrites both `Id` and `ClassId`; `setOwnerId` then prefixes `Id` with the owner. Removing by ClassId only works if you set ClassId to the stable `"Technique_NNNNN"` token.

**Filters:**

- Trait gate only when the text names one (`hasTrait("Musketeer")` / `"Thug"`). "Your other characters" / "Your characters" = every other controlled `IHasTechniques` character — **exclude the aura source**.
- Skip `LOCATION_PLAYER_HOME` for both grant and remove (Jean/Stranahan convention).
- Dedup: skip grant if `getTechniqueByClassId` already finds one (Yepikhodov / Cooper helpers) — Jean historically re-adds; prefer the dedup.

**Known hole (accept when mirroring Jean):** `EventCharacterRecruited` does **not** also emit `EventCardMoved`. If the *aura source* is recruited into a location that already has allies, those allies are not granted until a later move **unless** you also hook Muster (Bastien/Jean now do). Approach without Muster/Recruited/CardMoved remains a soft hole — do not invent `EventApproachCharacterPlayed` for this aura unless Eddie asks.

Reference: `_05Cooper` Vissenta (Thugs + PlusOneThrust + leave-play clear), `_01067` Jean (`Technique_PlusOneRiposte` ClassId `Technique_01067`), `_01063` Bastien (`Technique_01063Swap`), `_03051` Yepikhodov (no trait filter; granted Technique is interactive), `_02022` Stranahan (`Technique_GainLethal`). Leave-play pair siblings for non-Technique auras: Giacinto `_04032`, Sango `_04043`.

### Location trait-stat aura — "Your <Trait>s at Home and <Owner>'s location gain +N[Stat] / +M Resolve"

For text like Danilo `_04002` ("Your **Thugs** at **Home** and Danilo's location gain +1[Finesse] and +1 Resolve"). This is **not** a Technique grant (Jean) — it buffs **stats** on other controlled characters that match a trait and location predicate.

**Shape:**

1. Track `$BuffedIds` (list of character ids currently holding the aura) on the aura source — survive via `IsUpdated`.
2. On relevant events, recompute the eligible set and apply/remove only on set transitions (same idea as Weapon count-transition / Ise flag — avoid stacking).
3. Finesse/Combat/Influence → `createCharacter<Stat>ModifiedEvent` (Finesse factory typo `Modifed`).
4. Resolve → **direct** `$thug->ModifiedResolve ±1` (no factory) **and** emit `characterResolveModified` client notif — see "Resolve client sync" under Phase-conditional Resolve below. Without the notif the chip stays flat while Finesse updates (Danilo playtest).

**Eligibility:**

- Controlled by aura source's controller, `hasTrait(<printed trait>)`, not the aura source (unless the source also has the trait and the text includes him — Danilo is not a Thug).
- Location is **Home OR aura source's current location**. When printed "at Home and X's location", Home is **always** in scope even when the aura source is in the city. When the aura source is at Home the two locations collapse (set membership — no double-apply).
- Home lookup: `getCharactersAtHomeByPlayerId($controllerId)` / effective-location `== LOCATION_PLAYER_HOME`. **Never** `getCharactersAtLocation(HOME)` — shared string across players (Benci / opposing-count lesson).

**Lifecycle hooks (same family as Jean / Angeline):**

| Event | What to do |
|---|---|
| `EventCardMoved` | Recompute with move-event compensation (effective `toLocation` for mover; include-in / exclude-out) |
| `EventCharacterMustered` / `EventApproachCharacterPlayed` / `EventCharacterRecruited` | Recompute; force-include newly entered Thug when ControllerId may still be unset |
| `EventCharacterDestroyed` (aura source) | `clearAll` — strip every buffed id |
| `EventCharacterDestroyed` (other) | Exclude the destroyed id (`runEventHubAfterCards` — still looks in-play during card `handleEvent`) |

On Resolve **remove**, run the Joern destruction check if `Wounds >= ModifiedResolve`.

Contrast Technique aura (Jean): Home usually **excluded**; grant/remove Techniques by ClassId rather than ±1 stats.

Reference: `_04002` Danilo.

### Forced muster/approach triggers — hook BOTH `EventCharacterMustered` AND `EventApproachCharacterPlayed`

For any "after X musters" / "when X musters" / "Forced after X musters" trigger, the conditional MUST hook both events:

```php
if (($event instanceof EventCharacterMustered
        || $event instanceof EventApproachCharacterPlayed)
    && $event->characterId == $this->Id)
{
    // ... effect ...
}
```

WHY both: the printed text says "musters" colloquially to cover every way a character enters play, but the engine emits a distinct `EventApproachCharacterPlayed` when an Approach card puts a character into play vs. the standard muster path (`createCharacterMusteredEvent` in the recruit / brute / muster-from-action flows). Hooking only `EventCharacterMustered` silently skips the Forced trigger when the character enters via Approach. The user has flagged this as a definitional miss — it's not a polish item.

Reference: `modules/php/cards/_7s5s/_01009.php` (Cirilo) line ~57 — the canonical OR pattern for "I added Brute to my Mercenaries when I muster or come in via Approach." `_03015` Joern uses the same pair for his self-wound Forced trigger.

If the trigger is "after **another** character musters" (not self), still hook both events; only the `characterId` filter changes.

**Approach also triggers Home-scoped passives — even when the Owner isn't the approached character.** For "while you control another X at <Owner>'s location" passives where Owner is at Home, an opponent's *teammate* X being approach-played to the player's Home should also recompute. Hook a second `EventApproachCharacterPlayed` branch:

```php
if ($event instanceof EventApproachCharacterPlayed
    && $event->characterId != $this->Id
    && $this->Location == Game::LOCATION_PLAYER_HOME
    && $event->playerId == $this->ControllerId)
{
    $this->updateInfluence($event->theah, Game::LOCATION_PLAYER_HOME);
}
```

Gate on `$event->playerId == $this->ControllerId` so the recompute only fires for Owner's controller (Home is per-player; opponent's approach doesn't change who's at *your* Home).

**For the Owner's own approach, use `$event->playerId` as the controller — not `$this->ControllerId`.** When Angeline herself is the approach character, her in-memory `ControllerId` may not be propagated yet at the moment `EventApproachCharacterPlayed` fires (EventHub handler doesn't set it; recruit/muster events do). Pass `$event->playerId` as an override so `getCharactersAtHomeByPlayerId` looks up the right home:

```php
private function updateInfluence(Theah $theah, string $location, ?EventCardMoved $moveEvent = null, ?int $controllerIdOverride = null): void
{
    $controllerId = $controllerIdOverride ?? $this->ControllerId;
    // ... use $controllerId in lookups instead of $this->ControllerId ...
}

// caller for own-approach:
if ($event instanceof EventApproachCharacterPlayed && $event->characterId == $this->Id)
    $this->updateInfluence($event->theah, Game::LOCATION_PLAYER_HOME, null, $event->playerId);
```

Reference: `_03026` Angeline.

### Phase-conditional Resolve modifier — direct `ModifiedResolve` mutation, no event factory

For text like "During Dusk, <Owner> has -N Resolve" or "At the beginning of Dawn, <Owner> has +N Resolve" — the engine does NOT have an `EventCharacterResolveModifiedEvent` factory. Resolve is not event-driven the way Combat/Finesse/Influence are. The pattern:

```php
private bool $DuskResolvePenaltyApplied = false;   // running flag — survives via IsUpdated

public function handleEvent(Event $event)
{
    parent::handleEvent($event);

    if ($event instanceof EventDuskPhaseBegin
        && ! $this->DuskResolvePenaltyApplied
        && $this->isControlled())
    {
        $this->ModifiedResolve -= 3;
        $this->DuskResolvePenaltyApplied = true;
        $this->IsUpdated = true;

        $event->theah->game->notify->all("message",
            clienttranslate('${character_inject_code}: During Dusk, -3 Resolve (now ${resolve}).'),
            [
                "character_inject_code" => $this->getInjectCode(),
                "resolve"               => $this->ModifiedResolve,
            ]
        );

        // WHY: Character::handleEvent (~line 256) only triggers destruction inside
        // an EventCharacterWounded handler. If the Resolve drop crosses the
        // wounds-equal-resolve threshold with no concurrent wound event, the
        // engine won't notice. Mirror EventHub.php:251 (the unequip path):
        if ($this->Wounds >= $this->ModifiedResolve && ! $this->IsDying)
        {
            $this->IsDying = true;
            $this->unEquipAllAttachments($event->theah);
            $destroyEvent = EventFactory::createCharacterDestroyedEvent(
                $this->ControllerId, $this->Id, $this->getInjectCode()
            );
            $event->theah->queueEvent($destroyEvent);
        }
    }

    if ($event instanceof EventDuskEndOfDay && $this->DuskResolvePenaltyApplied)
    {
        $this->ModifiedResolve += 3;
        $this->DuskResolvePenaltyApplied = false;
        $this->IsUpdated = true;
    }
}
```

WHY a private bool flag (and NOT a recompute or a queued event):

- **No `createCharacterResolveModifiedEvent` factory exists.** Combat/Finesse/Influence each have `createCharacter<Stat>ModifiedEvent` factories; Resolve does not. The codebase mutates `ModifiedResolve` directly — see `Character::addAttachment` line 166 (`$this->ModifiedResolve += $attachment->ResolveModifier`).
- **Attachments mutate `ModifiedResolve` independently.** A naive `-= 3` / `+= 3` is fine if Dusk events are perfectly paired, but skipped/duplicated phase begins are not. A flag makes the apply idempotent: only one `-= 3` per Dusk, regardless of how the events fire.
- **Pattern A's "Dynamic stat bonuses" recompute approach (Elena) doesn't fit here.** Resolve has no naturally recurring "this card's snapshot of the world changes" event the way a dueling-line count does. The trigger is a phase boundary, not a stream of state changes.

WHY the manual destruction check:

- `Character::handleEvent`'s destruction check (line ~256) runs ONLY inside `EventCharacterWounded`. Lowering `ModifiedResolve` past `Wounds` outside a wound event silently leaves the character alive at `Wounds >= Resolve`.
- The card text's parenthetical reminder "(Characters are destroyed when their wounds equal their Resolve)" makes the rule explicit — the threshold check applies whenever it's crossed, not only on a wound event.
- Mirror the EventHub unequip pattern (`EventHub.php` ~251): `if ($character->Wounds >= $character->ModifiedResolve && ! $character->IsDying)` → flip `IsDying`, unequip attachments, queue `createCharacterDestroyedEvent`.

WHY restore unconditional on the flag (not `isControlled()` or `cardInCity`):

- If the character is destroyed mid-Dusk, the flag is still true and the EndOfDay restore still runs. The destroyed-character object is in the Locker; restoring its in-memory `ModifiedResolve` is harmless. Re-instantiation on re-recruit goes through the constructor + `resetCard()` which sets `ModifiedResolve = Resolve` anyway, but the unconditional restore is a defense against any hypothetical "return from Locker" path that bypasses construction.

WHY `EventDuskEndOfDay` for the restore (not `EventDuskPhaseEnd`):

- Dusk lifecycle is: `stDuskPhaseBegin` → `EventDuskPhaseBegin` → (reactions, cleanup, hand-discard, purgatory-discard) → `stDuskPhaseEnd` → `EventDuskPhaseEnd` → `stDuskEndOfDay` → `EventDuskEndOfDay`.
- "During Dusk" should cover every step in between. `EventDuskEndOfDay` is the last event of the day — restoring there guarantees nothing inside Dusk sees the restored value early.
- `EventDuskPhaseEnd` would work too (Brute discard at end-of-day doesn't read Resolve), but EndOfDay is the strict latest safe point.

Reference: `_03015` Joern Kietelsson. Note that the same pattern applies in reverse for "+N Resolve" phase-conditional buffs.

### Resolve client sync — `characterResolveModified` notif (required for live chip)

Finesse / Combat / Influence factories run through EventHub handlers that call `notify->all("characterFinesseModifed"|…)` and `Notifications.js` updates the chip. **Resolve has no such pipeline.** Mutating `ModifiedResolve` + `IsUpdated` persists to DB but the Resolve number on the card stays flat until something else redraws it (Danilo `_04002` playtest: Finesse moved, Resolve did not).

Whenever a passive/aura changes Resolve and the player must see it immediately:

```php
$oldResolve = $character->ModifiedResolve;
$character->ModifiedResolve += 1; // or -= 1
$character->IsUpdated = true;

$theah->game->notify->all(
    "characterResolveModified",
    clienttranslate('The resolve of ${character_name} went from ${oldResolve} to ${newResolve} due to: ${reason}.'),
    [
        'i18n' => ['character_name'],
        "character_name" => $character->Name,
        "characterId" => $character->Id,
        "oldResolve" => $oldResolve,
        "newResolve" => $character->ModifiedResolve,
        "reason" => $this->getInjectCode(),
    ]
);
```

Client: subscribe `['characterResolveModified', 1]` in `Notifications.js` `setupNotifications` and implement `notif_characterResolveModified` mirroring `notif_characterFinesseModifed` (set `modifiedResolve`, update `${divId}_resolve_value`, keep `_7sfs-modified-stat-value` when `modifiedResolve != resolve || wounds > 0`).

WHY not invent a factory yet: Joern-style direct mutation remains the server truth; the notif is the missing half. A future `createCharacterResolveModifiedEvent` could centralize both — until then, emit the notif at every Resolve mutation that should be visible. Joern's phase penalty historically used `message`-only (chip may lag); prefer `characterResolveModified` for new work.

Reference: `_04002` Danilo (aura); `_03015` Joern (phase Resolve — add the notif if live chip matters).

### Wound-prevention passive — `eventCheck` on `EventCharacterBeingWounded`

For text like "<Owner> ignores wounds from <X>" or "<Y>'s abilities cannot wound <Owner>" (`_03014` Kaspar, `_01069` Maxime, `_01153` Breastplate). Override `eventCheck` on the card class — NOT `handleEvent` — and zero `$event->wounds` on `EventCharacterBeingWounded`.

```php
public function eventCheck(Event $event)
{
    parent::eventCheck($event);   // propagates to your Techniques/Reactions/etc.

    if (! ($event instanceof EventCharacterBeingWounded)) return;
    if ($event->characterId != $this->Id || $event->wounds <= 0) return;

    // "(Threat is still converted to wounds.)" Threat conversion (StatesTrait
    // ~line 1500) emits with empty $abilityId; only block ability-emitted wounds.
    if ($event->abilityId == '') return;

    $source = $event->theah->getCardById($event->sourceId);
    if ($source == null || $source->ControllerId == 0
        || $source->ControllerId == $this->ControllerId) return;

    $oldWounds = $event->wounds;
    $event->wounds = 0;

    $event->theah->game->notify->all("message", clienttranslate(
        '${character_inject_code}: Opponents\' abilities cannot wound. '
        . '${oldWounds} wound(s) ignored from ${source_inject_code}.'
    ), [
        "character_inject_code" => $this->getInjectCode(),
        "source_inject_code"    => $source->getInjectCode(),
        "oldWounds"             => $oldWounds,
    ]);
}
```

WHY `eventCheck` on the *Being*-tense event (not `handleEvent` on `EventCharacterWounded`):

- `EventHub` only emits the past-tense `EventCharacterWounded` when `$event->wounds > 0` (see `EventHub.php` ~1988). Setting `wounds = 0` in `eventCheck` on `EventCharacterBeingWounded` means the past-tense event is *never created* — no other reaction/passive that listens to "when X is wounded" thinks Kaspar took a wound. Cleaner than Maxime's `handleEvent` pattern of skipping `parent::handleEvent` (which still propagates the event to other `Character::handleEvent` listeners).
- `Card::eventCheck` (Card.php ~371) is the framework's per-card check hook and runs BEFORE `handleEvent`. Override it on the *card class*, not on a Technique/Reaction — the passive is the card itself, not an ability.
- Always call `parent::eventCheck($event)` first — it dispatches to any Techniques/Reactions/Maneuvers/Actions on the card.

WHY `abilityId == ''` is the threat-conversion signal:

- The round-end threat-to-wounds conversion (`StatesTrait::stDuelEndOfRound` ~line 1500) emits `createCharacterBeingWoundedEvent($actor->Id, $adversary->Id, $wounds, $reason)` — note the missing 5th positional argument, so `abilityId` defaults to `''`.
- Every ability that emits a wound passes the ability id as the 5th argument (`Action_02010`, `Technique_03004`, all the Sorcerer Actions/Reactions). So `abilityId != ''` is a clean "this wound is from an ability" filter without needing to grep call sites.

WHY `source.ControllerId != $this->ControllerId` is "opponent's ability":

- The source card's `ControllerId` is the controlling player at the moment the wound is queued. For an opponent's Action/Reaction/Technique/Maneuver/Sorcery card causing the wound, that's a different player from Kaspar's controller.
- `source.ControllerId == 0` means uncontrolled (rare — usually a card in transit between zones). Treat that as "not an opponent" and let it through; nothing in the codebase emits an ability-typed wound from an uncontrolled source as of this writing, but the guard is cheap.
- For wound *movement* abilities (the heal+wound recipe, `Action_02010` / Cesca `Action_03001`): the wound half is queued from the action's owner with the action's id as `abilityId`. Same filter blocks the wound half. **But heal is queued first** — if the player is still allowed to pick Kaspar, the Strega loses the wound and it vanishes. So eventCheck alone is not enough for move-wound UX/correctness.
- **Also override `canBeWoundedByOpponentAbilities(): bool` to return `false`** on the card class (default on `Character` is `true`). Opponent wound / move-wound abilities that let the player pick a destination must filter on this in their target list and `isValidTargetForAbility` (Cesca `Action_03001` / `Reaction_03001`). Mirror `canIntervene` / `canChallenge`.

Scope-matters: Maxime's text is about "abilities he performs" (own scope via `CHOSEN_PERFORMER` or Sorcery-trait source), so Maxime checks the source's identity / trait. Kaspar's text is about "opponents' abilities" (controller scope), so Kaspar checks the source's controller. Read the text literally — don't reuse the wrong helper.

For partial reduction (Breastplate `_01153` reduces by 1, not to 0), the same `eventCheck` pattern applies — just `$event->wounds--` with a floor at 0. Breastplate additionally tracks `$hasBlockedWound` to enforce "first time this duel."

### Opponent collects one fewer Renown from this location

For text like "When an opponent collects Renown from this location, they collect one fewer. *(Remaining Renown stays.)*" (`_03049` Ekaterina). This is a **passive** on the card class (no Reaction file) — Collect is automatic, not a player choice for the denier.

**Hard constraints:**

1. `EventPlayerGainsReknown` has **no location field** — you cannot reduce every opponent Gains.
2. Renown **Moves** also emit `EventRenownRemovedFromLocation` + `EventRenownAddedToLocation`. Blindly reducing every opponent Removed from her location would steal renown from Moves.
3. There are **two Collect pipelines** with different event order:

| Pipeline | Order | Location signal |
|---|---|---|
| **Plunder** (`StatesTrait::stPlunderGainRenown`) | `EventPlayerTakeReknownForControlledLocation` → Gains → Removed | Take has `location` + `playerId`; plunder's Removed often has `playerId = 0` |
| **Ability Collect** (Sanjay / pressure Collect) | Removed → Gains | Removed has `playerId` of the collector; Gains has no location |

**Plunder path** — mutate amounts at `eventCheck` (called at `queueEvent` time):

```php
// EventPlayerTakeReknownForControlledLocation:
//   location == $this->Location && playerId != ControllerId && reknown > 0
//   → reknown--; arm pendingFewerGainPlayerId + pendingFewerRemoveLocation; notify
// EventPlayerGainsReknown: if playerId matches pending → amount--; clear gain pending
// EventRenownRemovedFromLocation: if location matches pending → amount--; clear remove pending
```

**Ability Collect path** — arm on Removed, confirm on immediately next Gains, put Renown back after Removed has already been queued at full amount:

```php
// eventCheck EventRenownRemovedFromLocation:
//   location == $this->Location && playerId != 0 && playerId != ControllerId && amount > 0
//   → arm pendingCollectArmPlayerId / Location (do NOT reduce Removed yet — might be a Move)
//
// eventCheck start of every subsequent event:
//   if arm set && event is NOT the confirming Gains for that playerId → clear arm
//   (Move's next event is RenownAdded → arm dies; Collect's next is Gains → confirm)
//
// eventCheck EventPlayerGainsReknown (confirming):
//   amount--; set pendingPutBackLocation; clear arm; notify
//
// handleEvent EventPlayerGainsReknown (same event, later):
//   queue createRenownAddedToLocationEvent(…, 1, …) for pendingPutBackLocation
```

WHY put-back in `handleEvent` (not `eventCheck`): ability Collect queues Removed (full amount) *before* Gains. By Gains `eventCheck` time the Removed is already serialized in the DB queue — you can't rewrite it. Putting 1 Renown back after Removed applies leaves "remaining stays" correctly (start 5, Collect 5 → remove 5, gain 4, add 1 back → end 1).

WHY stale-arm clear: a lone discard-Remove (no following Gains) or a Move (Removed then Added) must not leave an arm that later falsely denies an unrelated Gains for that player.

Liveness: `ControllerId > 0`, `! characterIsInDiscardOrLocker`, `cardInCity($this)`.

Reference: `_03049` Ekaterina. Contrast effect-side Collect (`Reaction_03037` Sanjay) which *emits* the remove+gain pair — Ekaterina *intercepts* someone else's Collect.

### Stat bonus while a self-condition holds — flag-based recompute on wound/heal

For text like "<Owner> has +1 [Combat] while wounded" (`_03016` Ise). The condition is *on the Owner herself* (wounded / engaged / has-attachment / etc.), and the bonus should flip on/off as the condition changes.

Pattern (mirror `_03016` Ise):

```php
public bool $WoundedCombatBonusApplied = false;   // running flag — survives via IsUpdated

public function handleEvent(Event $event)
{
    parent::handleEvent($event);   // parent updates $this->Wounds BEFORE this runs

    if (($event instanceof EventCharacterWounded || $event instanceof EventCharacterHealed)
        && $event->characterId == $this->Id)
    {
        $this->recomputeWoundedCombatBonus($event->theah);
    }
}

private function recomputeWoundedCombatBonus(Theah $theah): void
{
    if ($this->ControllerId == 0) return;
    if ($theah->game->characterIsInDiscardOrLocker($this)) return;
    if ($this->IsDying) return;

    $shouldHaveBonus = $this->Wounds > 0;

    if ($shouldHaveBonus && ! $this->WoundedCombatBonusApplied)
    {
        $combatEvent = EventFactory::createCharacterCombatModifiedEvent(
            $this->ControllerId, $this->Id,
            $this->ModifiedCombat, $this->ModifiedCombat + 1,
            $this->getInjectCode()
        );
        $theah->queueEvent($combatEvent);
        $this->WoundedCombatBonusApplied = true;
        $this->IsUpdated = true;
    }
    else if (! $shouldHaveBonus && $this->WoundedCombatBonusApplied)
    {
        $combatEvent = EventFactory::createCharacterCombatModifiedEvent(
            $this->ControllerId, $this->Id,
            $this->ModifiedCombat, $this->ModifiedCombat - 1,
            $this->getInjectCode()
        );
        $theah->queueEvent($combatEvent);
        $this->WoundedCombatBonusApplied = false;
        $this->IsUpdated = true;
    }
}
```

WHY a flag + delta-event instead of recompute-from-base:

- Attachments and other cards also mutate `ModifiedCombat`. A naive "set `ModifiedCombat = Combat + (wounded ? 1 : 0)`" would clobber a Weapon attachment's +1 Combat that flowed in via its own `CombatModified` event. The delta-on-transition pattern plays nicely with the rest of the stat-modifier ecosystem: each modifier only adjusts what *it* contributed.
- Mirrors `_01089` Soline el Gato's `lowerFinesse`/`raiseFinesse` shape, which uses the same per-source-bookkeeping discipline.

WHY `parent::handleEvent` BEFORE checking `$this->Wounds`:

- `Character::handleEvent` (Character.php ~242) does `$this->Wounds += $event->wounds` (or `-=` for heal) inside its own `EventCharacterWounded`/`EventCharacterHealed` branches. Our recompute MUST run *after* that update — `parent::handleEvent($event)` first is non-negotiable.

WHY skip on `IsDying` / `characterIsInDiscardOrLocker`:

- If the wound event drove her to Wounds >= ModifiedResolve, `Character::handleEvent` sets `IsDying = true` and queues `EventCharacterDestroyed`. Queueing a combat bonus at that point is wasted work — her `ModifiedCombat` is irrelevant. When she re-instantiates (next game/recruit), `resetCard` re-derives `ModifiedCombat = Combat`, and the bonus flag is default-false on the fresh instance.

Adapting for other stats / conditions:
- `+N [Finesse]` → `createCharacterFinesseModifedEvent` (note framework typo: `Modifed`).
- `+N [Influence]` → `createCharacterInfluenceModifiedEvent`.
- `+N [Resolve]` → no factory exists. Use Joern's `$this->ModifiedResolve` direct-mutation pattern instead (Pattern A's "Phase-conditional Resolve modifier").
- `+N [Panache]` (Leader only) → `createCharacterPanacheModifiedEvent`.

For non-wound conditions (e.g., "while engaged"), swap the trigger event (`EventCardEngaged` / `EventCardEngaged`) and the `$shouldHaveBonus` predicate. Same flag discipline.

### Stat bonus while Leader has more wounds than Owner

Printed (Geistliche Leichenberg `_05FunkyCheese`): **"While your Leader has more wounds than Leichenberg, he has +1 [Influence]."**

Same **Ise flag ±1** discipline as "while wounded" — attachments also mutate Influence — but the condition is a **comparison against the player's Leader**, not `Owner.Wounds > 0`.

**Parse trap — who is "he"?** The bonus lands on **Owner** (Leichenberg), not the Leader. The Leader is only the wound counter being compared.

**Do not copy Ise's self-only hooks.** Required differences:

| Piece | Ise (self wounded) | FunkyCheese (Leader > Owner) |
|---|---|---|
| Predicate | `$this->Wounds > 0` | `leader.Wounds > $this->Wounds` (strict `>`) |
| Wound/heal identity | `characterId == $this->Id` only | Owner **or** Leader (`getLeaderByPlayerId`) |
| Stale wounds | Parent updates self before recompute | When the event is on the **other** card, apply Benci `characterHandled` delta (`wounds ± event.wounds` if `!$event->characterHandled`) |
| Enter play | Not needed (starts at 0 wounds) | **`EventCharacterMustered` OR `EventApproachCharacterPlayed`** when `characterId == $this->Id` — Leader may already be wounded |
| Missing Leader | N/A | No Leader / Leader in discard/locker → `$shouldHaveBonus = false` |

Still: `parent::handleEvent` first; skip `ControllerId == 0` / `IsDying` / discard/locker; queue `createCharacterInfluenceModifiedEvent(±1)` (or Combat/Finesse factory) only on flag transition; **`onAbilitiesBlanked` / `onAbilitiesUnblanked`**.

WHY muster/approach: Ise only flips when *she* is wounded. Leichenberg can muster onto a table where the Leader already has more wounds — without enter-play hooks the chip stays flat until the next wound/heal.

WHY Benci delta on Leader events: card `handleEvent` order is not guaranteed. If Leichenberg runs before the Leader's own wound handler, `leader->Wounds` is still pre-wound.

Reference: `_05FunkyCheese`; Ise flag `_03016`; stale wound-delta `_04001` Benci; Silence hooks Pattern A "Fate's Silence blanking".

### Set one stat equal to another while a scoped condition holds — replacement flag + snapshot restore

For text like "While Térence is participating in a duel at [The Grand Bazaar], set his [Combat] as equal to his [Influence]" (`_03028` Térence). This is **not** the ±1 delta pattern from "has +N while wounded" — the printed text replaces the target stat with the current value of the source stat, and the link is **dynamic** (if Influence changes during the duel, Combat must follow).

Pattern (mirror `_03028` Térence):

```php
public bool $DuelCombatEqualsInfluenceApplied = false;
public ?int $CombatBeforeDuelOverride = null;

// Apply on condition start:
private function applyCombatEqualsInfluence(Theah $theah): void
{
    if ($this->ControllerId == 0) return;
    if ($theah->game->characterIsInDiscardOrLocker($this)) return;
    if ($this->Location != Game::LOCATION_CITY_BAZAAR) return;   // scope gate from card text

    if (! $this->DuelCombatEqualsInfluenceApplied)
    {
        $this->CombatBeforeDuelOverride = $this->ModifiedCombat;   // snapshot ONCE
        $this->DuelCombatEqualsInfluenceApplied = true;
        $this->IsUpdated = true;
    }
    $this->syncCombatToInfluence($theah);
}

private function syncCombatToInfluence(Theah $theah): void
{
    if (! $this->DuelCombatEqualsInfluenceApplied) return;
    $targetCombat = $this->ModifiedInfluence;
    if ($this->ModifiedCombat == $targetCombat) return;
    $theah->queueEvent(EventFactory::createCharacterCombatModifiedEvent(
        $this->ControllerId, $this->Id,
        $this->ModifiedCombat, $targetCombat,
        $this->getInjectCode()
    ));
}

// Clear on condition end:
private function clearCombatEqualsInfluence(Theah $theah): void
{
    if (! $this->DuelCombatEqualsInfluenceApplied) return;
    $restoreCombat = $this->CombatBeforeDuelOverride ?? $this->Combat;
    if ($this->ModifiedCombat != $restoreCombat)
    {
        $theah->queueEvent(EventFactory::createCharacterCombatModifiedEvent(
            $this->ControllerId, $this->Id,
            $this->ModifiedCombat, $restoreCombat,
            $this->getInjectCode()
        ));
    }
    $this->DuelCombatEqualsInfluenceApplied = false;
    $this->CombatBeforeDuelOverride = null;
    $this->IsUpdated = true;
}
```

Lifecycle hooks:
- **`EventDuelStarted`** — apply when `$this->Id` is `challengerId` or `defenderId` AND `$this->Location` matches the named city location (`Game::LOCATION_CITY_BAZAAR` for `[The Grand Bazaar]`).
- **`EventDuelEnd`** — clear unconditionally when the flag is set.
- **`EventDefenderSwapped` / `EventChallengerSwapped`** — apply when `$this->Id` becomes the new participant (with location gate); clear when `$this->Id` was the old participant. Same swap discipline as `_01089` Soline.
- **`EventCharacterInfluenceModified`** with `$event->CharacterId == $this->Id` — re-sync while flag is set (Influence is the source stat).
- **`EventCharacterCombatModified`** with `$event->CharacterId == $this->Id` — if override active and `$event->NewCombat != $this->ModifiedInfluence`, re-sync (external Combat buffs don't stick during the override).

WHY snapshot restore instead of recompute-from-base:

- Attachments may equip mid-duel and change the "natural" Combat independently of this override. The snapshot taken at apply-time is the correct undo target on `EventDuelEnd`. Recomputing `Combat + sum(attachment modifiers)` at clear-time risks drift if the override itself was the last thing that touched `ModifiedCombat`.

WHY NOT the Ise ±1 flag pattern:

- "Set equal to" is a **replacement**, not a fixed delta. If Influence is 2 and Combat is 0, the event sets Combat **to 2**, not **+2**. If Influence later becomes 3, Combat must become 3 — a running `$BonusApplied` ±1 counter can't express that.

WHY `EventCharacterCombatModified` re-sync uses `$event->NewCombat`:

- `EventCharacterCombatModified` has `runEventHubAfterCards = false` — EventHub applies `ModifiedCombat = NewCombat` **before** card `handleEvent` runs (`Theah::runEvents` order). By the time the card handler fires, `$this->ModifiedCombat` already reflects the external change; comparing `$event->NewCombat != $this->ModifiedInfluence` detects drift from the link.

Named city location constants (real ones in `Game.php`):
- `[The Grand Bazaar]` → `Game::LOCATION_CITY_BAZAAR`
- `[The City Docks]` → `Game::LOCATION_CITY_DOCKS`
- `[The City Forum]` / `[The Forums]` → `Game::LOCATION_CITY_FORUM`
- `[Ole's Inn]` → `Game::LOCATION_CITY_OLES_INN`
- `[The Governor's Garden]` → `Game::LOCATION_CITY_GOVERNORS_GARDEN`

Reference: `_03028` Térence, `_01089` Soline (duel boundary + swap discipline — but Soline modifies *adversaries*, Térence modifies *self*).

### Gains traits while participating in a duel

For text like Iago `_04033` ("While Iago is participating in a duel, he gains **Pirate** and **Scoundrel**"):

Grant on **self** via `addTrait` / `removeTrait` (not a `hasTrait` override). Track a `$DuelTraitsApplied` bool so apply is idempotent and clear only removes what this card granted.

**Lifecycle** (same participation gates as Térence `_03028` / Soline `_01089`):

| Event | Action |
|---|---|
| `EventDuelStarted` when `$event->challengerId` or `defenderId` == `$this->Id` | `applyDuelTraits` |
| `EventDuelEnd` | `clearDuelTraits` |
| `EventChallengerSwapped` / `EventDefenderSwapped` | apply when `$this->Id` becomes the new participant; clear when leaving |

```php
private function applyDuelTraits(Event $event): void
{
    if ($this->DuelTraitsApplied) return;
    if ($this->ControllerId == 0 || $event->theah->game->characterIsInDiscardOrLocker($this)) return;

    $this->addTrait($event->theah->game, "Pirate");
    $this->addTrait($event->theah->game, "Scoundrel");
    $this->DuelTraitsApplied = true;
    $this->IsUpdated = true;
}
```

`addTrait` / `removeTrait` already emit `traitAdded` / `traitRemoved` client notifs — no extra notify needed.

**Contrasts:**

| Shape | Who gets the trait | Scope |
|---|---|---|
| Iago `_04033` | **Self** while duel participant | Duel start/end + swaps |
| Daniella `Action_03013` | **Opposing** characters | While using abilities (turn-scoped Continuous Action) |
| El Gato Mask `_03043` | Equipped character | Equip / unequip |

Do **not** invent a sticky Technique flag for a printed passive that lasts the whole duel — that belongs on the card class.

Novel printed trait strings (e.g. **Razor** on Iago's scaffold) must also be added to `TraitNames::$TraitsJson` alphabetically (checklist 65).

Reference: `_04033` Iago; participation sibling `_03028` Térence; equip-grant sibling `_03043`; opposing-tag sibling `Action_03013`.

### Copy co-located controlled traits onto Owner

Printed (Steward `_05Steward`): **"While you control a Diplomat or Merchant at Steward's location, they gain that trait."**

**Grammar first:**

| Phrase | Meaning |
|---|---|
| **"they"** | **Owner** (Steward) — if "they" were the Diplomat/Merchant, "gain that trait" is tautological |
| **"that trait"** | Diplomat and/or Merchant — whichever controlled source(s) are present |
| **"you control … at Steward's location"** | Other characters with `ControllerId == Owner.ControllerId` at Owner's location |

**Implementation:**

1. Per-trait bool flags (`$GrantedDiplomat`, `$GrantedMerchant`) — only `removeTrait` what this passive granted (Iago shape).
2. Sync helper recounts presence of each named trait among **controlled** characters at `$location`, then apply/clear on flag transition via `addTrait` / `removeTrait`.
3. **Exclude `$this->Id` from the source scan.** A granted Diplomat on Steward would otherwise keep the condition true forever after the real Diplomat leaves.
4. Lifecycle = Axelle `_04022` / Angeline `_03026` location-counting: `EventCardMoved` (self + others in/out) + `EventCharacterMustered` + `EventApproachCharacterPlayed` (self + others at Home) + `EventCharacterDestroyed` (others) + `EventCharacterRecruited`. Thread `EventCardMoved` for stale-DB (`runEventHubAfterCards = true`).
5. Home: `getCharactersAtHomeByPlayerId` — never `getCharactersAtLocation(HOME)` (shared string).
6. **`onAbilitiesBlanked` / `onAbilitiesUnblanked`** — clear grants on blank; re-sync on unblank (Fate's Silence skips `handleEvent`).

Do **not** override `hasTrait` for this — the traits are real stamps on Owner (pressure / ability gates must see them without a `$queryCard`). Contrast Serenissima/Uwe fiction and Daniella opposing tags.

Novel traits on the card itself (**Valet**, **Clerk**) → `TraitNames::$TraitsJson`.

Reference: `_05Steward`; location lifecycle `_04022` Axelle; self-grant flags `_04033` Iago.

### "You may consider <Owner> to have any trait" — hasTrait override on Owner (Uwe receiver shape)

Printed: **"You may consider Patricia to have any trait when you use abilities or pay costs."** (`_05Serenissima`).

This is the **receiver** fiction — callers ask `$patricia->hasTrait("Diplomat", $queryCard)`. Override `hasTrait` on **Owner** (Uwe `_01043`), **not** Daniella opposing `addTrait` (that tags *other* characters).

```php
public function hasTrait(string $trait, ?Card $queryCard = null): bool
{
    // WHY: Null query = printed only (opponent "is she a Diplomat?" must not see fiction).
    // Same-controller queryCard = "when YOU use abilities or pay costs".
    // Blanked = Fate's Silence lifts the fiction.
    if ($queryCard !== null
        && ! $this->abilitiesAreBlanked()
        && $this->ControllerId > 0
        && $queryCard->ControllerId == $this->ControllerId)
    {
        return true; // any trait
    }
    return parent::hasTrait($trait, $queryCard);
}
```

**Uwe contrast:** Uwe returns true only for `"Mercenary"` and only when `$queryCard` is one of a whitelist of ability owners. Patricia returns true for **any** `$trait` when the same-controller gate holds.

**Caller contract (load-bearing):** Fiction only lights when the ability passes itself as `$queryCard`. Every new ability/cost check on YOUR character **must** use:

```php
$owner = $this->getOwningCard($theah); // or $this on card class / Character owner in scope
$char->hasTrait("Trait", $owner);
```

Omit `$queryCard` only for opponent/adversary checks, uncontrolled Mercenary filters, non-character card traits, and **negative** gates where inventing the trait would hurt (`!hasTrait("Mercenary")`, etc.). Do **not** invent a global `hasTrait` monkey-patch — same-controller + blanked gates live on the receiver.

Reference: `_05Serenissima`; single-trait sibling `_01043` Uwe; consumers e.g. `Action_05Shakedown` / `Action_04030` / `Maneuver_05Montoya`; **wrong** direction Daniella `Action_03013`.

### "Opposing characters are considered <Trait>" — tag opposing characters, don't override hasTrait

For text like "While using your abilities, characters opposing <Owner> may be considered <Trait>" (Daniella Dietrich `_03013`): the trait must light up on *opposing* characters, not on the owner. The Uwe Zimmerman `_01043` / Patricia `_05Serenissima` `hasTrait` override pattern is the WRONG fit — that pattern lights up the *receiver* of `hasTrait`, so it only works when the card being considered is the card whose `hasTrait` was overridden. For the opposing-direction case, mirror the Wilhelm Dünst `Action_02013` pattern instead: **mutate the opposing characters' `ModifiedTraits` directly via `addTrait` / `removeTrait`**, keep a tracked set of the ids you tagged, and untag at the scope boundary.

Pattern (typically lives on a continuous Action; see the next subsection):

```php
private array $TaggedOpposingIds = [];  // ids we added the trait to

private function tagOpposingAs(string $trait, Theah $theah): void
{
    $owner = $this->getOwningCharacter($theah);
    if ($owner === null) return;
    $game = $theah->game;

    $opposing = array_filter(
        $theah->getCharactersAtLocation($owner->Location),
        fn($c) => $c->ControllerId !== $owner->ControllerId
            && ! in_array($c->Id, $this->TaggedOpposingIds, true)  // dedup — see WHY below
            && ! $c->hasTrait($trait)
    );
    foreach ($opposing as $c)
    {
        $c->addTrait($game, $trait);
        $this->TaggedOpposingIds[] = $c->Id;
    }
}

private function untagOpposing(string $trait, Theah $theah): void
{
    if (empty($this->TaggedOpposingIds)) return;
    $game = $theah->game;
    foreach ($this->TaggedOpposingIds as $cid)
    {
        $c = $theah->getCharacterById($cid);
        if ($c !== null) $c->removeTrait($game, $trait);
    }
    $this->TaggedOpposingIds = [];
}
```

WHY tracked-set + skip-already-tagged:

- `Card::addTrait` (in `modules/php/cards/Card.php`) appends to `$this->ModifiedTraits` **without** deduping. Two `addTrait("Sorcerer")` calls leave two `"Sorcerer"` entries in the array, and `removeTrait` removes only one (`array_search` returns the first match). Re-tagging on every ability-use event without a guard would pile up duplicates that never fully clear.
- `! $c->hasTrait($trait)` is the cheap "they already have it printed/granted" check; `! in_array($c->Id, ...)` is the cheap "we already granted it" check. Use both — a character could legitimately have the trait printed before our grant fires.

WHY "opposing" = controller-mismatch + location-match: this matches `Theah::getOpposingCharactersAtLocation` and the codebase-wide definition (see the memory note). Don't roll your own filter; just pull from the location and exclude same-controller.

Scope boundary for untagging: the scope is whatever the card text says. Daniella's "while using your abilities" reads as "for the duration of your turn" once you map ability-use to turn-scope — `EventPlayerTurnEnd` is the natural clear. Add `EventCardMoved` / `EventCharacterDestroyed` cleanups for the owner so an outstanding tag set doesn't get orphaned on a character that no longer opposes her.

### Cost +1 taxes (equip vs recruit)

Printed cost increases ("gains +1 cost") are implemented as **negative discounts**. The hook depends on *what* is being paid for — there is no generic `getCostDiscount`.

| Printed trigger | Override | Call sites |
|---|---|---|
| **Equips** an attachment | `getEquipDiscount` | `Theah::getEquipDiscount` (equip / Let's Haggle / etc.) |
| **Recruits** a Mercenary | **`getParleyDiscount`** | `FrameworkActionsTrait` recruit parley yes/no + `stRecruitComputeDiscount` / undo paths |

**There is no `getRecruitDiscount`.** Do not invent one. Recruit cost is always `$WealthCost - getParleyDiscount(...)` (Cirilo's flat-cost type overrides *after* the discount global is set).

```php
// Recruit +1 cost — Hans Offenheim _04011
public function getParleyDiscount(Theah $theah, Character $performer, bool $parleying, array &$explanations): int
{
    $discount = parent::getParleyDiscount($theah, $performer, $parleying, $explanations);

    // WHY: Italic En Garde = Engaged=false (Astrid _04cd04 pressure sibling).
    // Opposing + cardInCity: Home shares one location string across players.
    if (
        ! $this->Engaged
        && $this->isControlled()
        && $performer->isNotControlledByPlayer($this->ControllerId)
        && $performer->Location == $this->Location
        && $theah->cardInCity($performer)
    )
    {
        $discount -= 1;
        $explanations[] = sprintf(
            $theah->game->translate("%s: +1 because performer is opposing Hans Offenheim."),
            $this->getInjectCode()
        );
    }

    return $discount;
}
```

```php
// Equip +1 cost — Makepeace _01092 (no En Garde on that print)
public function getEquipDiscount(Theah $theah, Character $performer, Attachment $attachment, array &$explanations): int
{
    $discount = parent::getEquipDiscount($theah, $performer, $attachment, $explanations);

    if (
        $performer->isNotControlledByPlayer($this->ControllerId)
        && $performer->Location == $this->Location
        && $theah->cardInCity($performer)
    )
    {
        $discount -= 1;
        $explanations[] = sprintf(
            $theah->game->translate("%s: +1 because performer is opposing Makepeace Botwighte."),
            $this->getInjectCode()
        );
    }

    return $discount;
}
```

WHY gate on `$parleying` is usually unnecessary for a recruit tax: `getParleyDiscount` is **only** called from recruit flows in this codebase (Kaspar/Song-of-Eisen *self* discounts also live here and *do* gate on `$parleying` / performer-is-self). A tax on "when an opposing character recruits" applies whether or not they Parley.

Italic *En Garde* on a Character (not CityCharacter) is still `!$this->Engaged` — same precondition as Pattern G on city characters and En Garde Actions/Reactions. It is not flavor and not an Engage cost.

Contrast: Leader *self* Parley discounts (Kaspar `_01035`, Character base Influence-while-parleying) use `$discount += N` when `$performer->Id == $this->Id && $parleying`. Cost *taxes* use `-= 1` on opposing performers.

Reference: `_04011` Hans (recruit), `_01092` Makepeace (equip), scheme sibling `_03063` (equip onto character opposing your Scoundrel).

### Continuous Action — passive ability that lives on an `Action` class but never appears in the UI

For passive abilities that the framework should treat as an ability but the player never directly activates (e.g., Daniella Dietrich `_03013`'s trait-tagging passive), mount the logic on a `CharacterAction` subclass attached via `IHasActions` / `ActionTrait`. Make `isAvailableToPlayer` return false so it never shows in the action menu — the Action is purely a `handleEvent` listener.

```php
class Action_NNNNN extends CharacterAction
{
    /** @var int[] running state for the passive (e.g. tagged character ids) */
    private array $TaggedOpposingIds = [];

    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate("(Continuous) <plain-English description of what it does>");
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah, bool $overrideInHandCheck = false): bool
    {
        // Passive — never offered from the action menu. Returning false hides
        // it but does not suppress handleEvent.
        return false;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);
        // ... trait-tagging / passive work ...

        if ($event instanceof EventPlayerTurnEnd)
        {
            $this->untagOpposing("Sorcerer", $event->theah);

            // "Continuous" — clear Used at the same boundary so the parent
            // CardAction::handleEvent's EventDuskEndOfDay reset isn't the only
            // thing keeping the action alive across turns.
            $this->setUsed($event->theah, false);
        }
    }
}
```

Wiring on the card:

```php
class _NNNNN extends Leader implements IHasActions, IHasReactions, IHasTechniques
{
    use ActionTrait;
    use ReactionTrait;
    use TechniqueTrait;

    // ... constructor ...
    $this->Actions = [ new Action_NNNNN() ];
}
```

Where to place the passive's `handleEvent` — the Action or the card class? Either works mechanically, but **prefer the Action** when the passive is conceptually an ability that the card text *names* as an "Action / Forced / Maneuver / Passive / Technique / Reaction." That keeps the responsibility scoped to one file and lets the card class's `handleEvent` stay minimal (just `parent::handleEvent($event)` for the Leader-inherited renown/Panache logic). The card class's `handleEvent` is still where you put cross-ability bookkeeping that doesn't belong to any single ability.

WHY pre-commit doesn't complain about the missing `createActionResolvedEvent()`: the hook's regex matches `extends CardAction/RiskAction/RiskCityAction` literally — `CharacterAction` isn't on that list (see the Pre-Commit Hook section). A continuous Action that never goes through normal action resolution legitimately doesn't fire `createActionResolvedEvent`.

WHY `setUsed(false)` on a continuous Action: the parent `CardAction::handleEvent` already resets `Used` on `EventDuskEndOfDay`, which is fine for once-per-day actions. For a "continuous" Action that must survive multiple ability uses within the same turn, explicitly flip `Used` back to `false` at the same scope boundary you untag at (typically `EventPlayerTurnEnd`). The Reaction analogue is "do not call `setUsed(true)` at all" — see `Reaction_01196` "Continuous". Both forms work; the Action variant needs the explicit reset because `parent::handleEvent`'s once-per-day reset isn't frequent enough.

Reference: `Action_03013` (Daniella Dietrich) — Continuous Action that tags opposing characters with "Sorcerer" on ability-start events and untags at `EventPlayerTurnEnd`. `Action_01090` (Yuri Pyetrovich) — Continuous Action that pre-activates a paired Reaction; opposite shape (user-triggered, but immediately flips `Used` back to false).

### Approach / equip / Risk-Scheme host bans

Printed variants (often stacked on Familiars / Brutes / Damned):

| Printed | Character predicate | Framework consumers |
|---|---|---|
| **"cannot be included in / cannot be in an Approach deck"** | `canEnterApproachDeck()` → `false` | `DeckValidator` (non-Brute message vs Brute trait message); `EventCharacterPutIntoApproachDeck` in `eventCheckCore`; Object of Wonder filters |
| **"cannot equip attachments"** / **"cannot be equipped"** | `canReceiveAttachments()` | `Attachment::canAttachTo`; `hasEquipRestrictions`; HD Equip performer lists (`ArgumentsTrait` / `FrameworkActionsTrait`); `characterCanEquip`; `EventAttachmentEquipped` in `eventCheckCore` |
| **"cannot perform abilities on risks and schemes"** | `canPerformRiskAndSchemeAbilities()` | `RiskAction::getPerformersForAction`; `SchemeAction::getPerformersForAction` (parent); `Theah::actionAvailableToPerformer` when owner is `Risk`/`Scheme`; in-hand/in-play performer args |

**Silence vs deck rules:** Approach bans are structural — keep `canEnterApproachDeck()` always `false`. Equip and Risk/Scheme bans are printed text-box restrictions — prefer `return $this->abilitiesAreBlanked()` so Fate's Silence lifts them (blanked → true → legal). Defaults on `Character` are all permissive (`true` / Brute-aware Approach).

**Do not** sprinkle `instanceof _05Orel` through equip/performer paths — override the predicates on the card and let the framework hooks do the filtering.

Reference: `_05Orel` (all three); Approach-only sibling `_02032` Damned; Brute Approach via default `!hasTrait("Brute")`; Attendant / any-deck `_05Steward`.

### DeckValidator out-of-play / Attendant bans

Printed **"cannot be included in any decks"** (Attendant) or cards that only enter play via out-of-play muster (Snow White Orel/Volk, Nevermore Klim) need **explicit card-id hardcodes** in `DeckValidator` — not only the predicate / non-Brute Character rule.

| Pile | Pattern | Message style |
|---|---|---|
| Approach | Early `continue` after id match (Overcoat shape) | Plain string: `'05Steward - Steward cannot be included in a deck.'` — no `clienttranslate` for prototype CAD |
| Faction | Early `continue` after id match (Timebomb shape) | Same message string for Steward / Orel / Volk |

WHY hardcode when `canEnterApproachDeck` / non-Brute already reject: clearer player-facing copy ("any deck" / Attendant), and Faction's generic "must have the Brute trait" message is wrong for Familiars/Attendants that were never meant as Brute combat cards. Klim still needs the Faction hardcode because B-side Porcelain Heart is a legal-looking Attachment without it.

Also keep `canEnterApproachDeck() → false` so in-game PutIntoApproachDeck / Object of Wonder still filter.

Reference: `DeckValidator` bans for `05Steward` / `05Orel` / `05Volk`; siblings `05Overcoat` (Approach), `05Timebomb`/`05TimebombB` (Faction).

### Attendant: destroy → out of play (Purgatory)

Printed: **`<b>Attendant</b> (This character cannot be included in any decks, and is placed out of play when destroyed)`**.

Two halves — deck bans above, plus destroy destination:

1. In `handleEvent` on `EventCharacterDestroyed` when `characterId == $this->Id`: `$event->canceled = true`, then park out of play. **Return before `parent::handleEvent`**. Same cancel timing as Timebomb (`runEventHubAfterCards = true` — hub locker recreate is skipped).
2. Unequip when `!$this->IsDying` (wound-threshold already unequipped; direct destroy may not).
3. `moveCard` → `Game::LOCATION_PURGATORY`; `instantiateCard` same Id; `ControllerId = 0`; keep `OwnerId` (remuster ownership); `addCardToWorld`.
4. Client: notify `cardRemovedFromPlay` — **not** `characterDestroyed` (locker fly).
5. Challenge-participant cleanup mirrors EventHub / Timebomb (`clearChallengeParticipantMarkers` when `!IN_DUEL`).
6. **Silence:** Theah skips `handleEvent` while blanked → normal locker destroy (Attendant text is blanked).

WHY Purgatory not locker: remuster Actions/Reactions (Dandy Valet, Snow White) look for out-of-play copies via locker/discard **or** `!cardInPlay` world cards — Purgatory is already on that path (`Reaction_05SnowWhite::findOutOfPlayAnimal`). Fresh recreate wipes wounds/traits the way locker recreate would.

**Contrast Timebomb:** cancel + flip to Attachment still in play. **Contrast Brute:** destroy → discard. Attendant → Purgatory out of play.

Reference: `_05Steward`; cancel sibling `_05Timebomb`; remuster find `_05SnowWhite`.

### Destroy → flip Character to Attachment

Printed: **`Forced: When <Name> would be destroyed • Flip him.`** with a double-sided B-face that is a `FactionAttachment` (not another Character).

1. In `handleEvent` on `EventCharacterDestroyed` when `characterId == $this->Id`: set `$event->canceled = true`, then flip. **Return before `parent::handleEvent`** for that event. WHY cancel works: `runEventHubAfterCards = true` — card handlers run before the hub locker recreate; canceled events skip the hub.
2. Same numeric Id `instantiateCard('05…Flipped')` + `UPDATE card SET card_type = …` (Gary `_05Gary::flipToBSide`). B-side class extends `FactionAttachment`.
3. **Owner takes control:** `$b->ControllerId = $this->OwnerId` (not current ControllerId — opponent-held Klim still returns the Artifact to its owner).
4. Equip: `getRequiredAttachTargetId` (force Leader — Object of Wonder `_01202`) + `createAttachmentEquippedEvent` (cost 0). No Leader in play → leave Heart at owner's Home (do not throw mid-Forced).
5. Client: notify `cardRemovedFromPlay` to clear the character token — **do not** use `characterDestroyed` (flies into locker UI). Equip notif then paints the Heart on the Leader.
6. Unequip first when `!$this->IsDying` (wound-threshold path already unequipped; direct destroy may not).
7. Challenge-participant cleanup mirrors EventHub destroy (`clearChallengeParticipantMarkers` when `!IN_DUEL`).
8. **Silence:** Theah skips `handleEvent` while blanked and runs `handleCoreCharacterEvent` instead — wound→destroy still queues, hub destroys normally, no flip. Do not add a redundant `abilitiesAreBlanked` gate inside the destroy handler unless testing via `fireOn` bypasses Theah.

Contrast Gary `_05Gary` (Leader→Leader, stays in play as character, flips on wound threshold not destroy). B-side permanence / Forced Parry live on `_05TimebombFlipped`.

Reference: `_05Timebomb` / `_05TimebombFlipped`. Contrast Attendant Purgatory `_05Steward`.

### Covert pressure aura (+N at Owner's uncontrolled location)

Printed: **`<i>Covert</i> - During pressures at <Owner>'s location, add +N to your total.`** plus parenthetical **`(Covert Abilities may only be used at uncontrolled locations.)`**.

1. On `EventPressureOccuring` when Owner is controlled, at `$event->location`, City location **uncontrolled** (`getControllerForLocation == 0`): notify + `setGlobalFlag(PRESSURE_TYPE, *_PRESSURE_TYPE)` + stash Owner id in a dedicated global (e.g. `VALERI_ID`).
2. In `UtilitiesTrait::pressureLocation`: when the flag is set, add +N to Owner's controller **outside** the per-stat loop (same placement as Loyal / Solomonia Forum adjacency — not inside `STAT_INFLUENCE` only).
3. **Do not** reuse `Game::PRESSURE_BONUS` — that path is Pack Tactics / Influence-only mid-pressure picks.
4. **Standing Influence chips** (`getLocationInfluenceTotalsData`): recompute +N when Owner is at that location and it is still uncontrolled — chips must match claim math even outside an active pressure.
5. **Refresh chips on claim/uncontrol:** add `EventLocationClaimed` and `EventLocationBecomesUncontrolled` to `eventAffectsLocationInfluenceTotals` so `notifyLocationInfluenceTotals` fires. Math already drops +N when `$location->isControlled()`; without these events the chips stay stale after a successful claim.

WHY a dedicated pressure-type bit: Covert applies to **any** pressure type at the location, not Influence-only. WHY uncontrolled gate on both set-flag and standing labels: Covert parenthetical is load-bearing — claimed locations must lose the +N immediately in UI and math.

Reference: `_05DabneyUS01` Valeri (CAD); Loyal / Solomonia apply shape in `pressureLocation`; Influence totals sibling logic for Solomonia/Constanzo in `getLocationInfluenceTotalsData`. Non-Covert + initiator-win-ties sibling: `_05Orel` (next subsection).

### Non-Covert pressure aura (+N at Owner's location) + initiator win-ties

Printed: **"During pressures at <Owner>'s location, add +N to your total. If you initiated the pressure, you succeed even if tied."** — **no** Covert keyword / no uncontrolled Reminder.

Same Valeri `EventPressureOccuring` → flag machinery, with these differences:

1. **No uncontrolled gate** on set-flag or standing Influence chips — aura applies at claimed City locations too (still `cardInCity` + Owner at `$event->location`).
2. Mint **two** dedicated bits (do **not** reuse Valeri / Overcoat / Tabard):
   - `*_PRESSURE_TYPE` — +N to Owner's controller outside the per-stat loop (always when Owner is at the pressure location).
   - `*_WIN_TIES_PRESSURE_TYPE` — OR into `pressureLocation`'s win-ties list; set **only** when `$event->playerId == Owner.ControllerId` (initiator is "you").
3. Stash Owner id in a dedicated global for the +N apply path (Valeri `*_ID` shape).
4. Standing chips recompute +N whenever Owner is controlled at that location — **no** `$location->isControlled()` skip.

WHY two bits: a single bit that both adds +N and wins ties would let an **opponent** who initiates at Owner's location win ties. The printed "If you initiated" scopes win-ties to Owner's controller only; +N still applies for Owner's controller even when the opponent initiated.

Reference: `_05Orel`; Covert +N sibling `_05DabneyUS01`; Action-minted win-ties (engage then pressure) are Pattern C Tabard/Soline — different emitter, same win-ties OR list.

### Covert — [Influence] pressures at this location cannot succeed

Printed: **`<i>Covert</i> - [Influence] pressures at this location cannot succeed.`** (Reminder text about uncontrolled locations may be omitted — still gate on uncontrolled; Covert keyword.)

**Different from Valeri's +N aura.** Same `EventPressureOccuring` → dedicated `*_PRESSURE_TYPE` flag shape, but `pressureLocation` **forces failure** instead of adding to a total.

1. On `EventPressureOccuring` when Owner is controlled, not discard/locker, `cardInCity`, `$event->location == Owner.Location`, City location **uncontrolled** (`!$cityLocation->isControlled()`), **and** `in_array(Game::STAT_INFLUENCE, $event->pressureTypes, true)`: notify + `setGlobalFlag(PRESSURE_TYPE, *_PRESSURE_TYPE)` (e.g. `OVERCOAT_PRESSURE_TYPE`).
2. In `UtilitiesTrait::pressureLocation`: **after** computing `$totals` / `$difference` / ties, if the flag is set return `[false, $totals, $difference, $pressureStats]`. WHY after compute: the log still shows what the totals would have been.
3. **Do not** reuse Valeri's `VALERI_PRESSURE_TYPE` (aura +2) or any win-ties bit — fail-Influence is a distinct mid-pressure outcome.
4. **Do not** touch `getLocationInfluenceTotalsData` / claim-uncontrol chip refresh — "cannot succeed" is not a standing Influence total; it only bites when an Influence pressure runs.
5. **No `onAbilitiesBlanked` stamps** — flag is set only during `handleEvent` on the pressure; Fate's Silence skipping `handleEvent` is enough (no lasting Modified*/conditions).

WHY gate on `$event->pressureTypes` containing `STAT_INFLUENCE`: Owner may also have a **Covert Action** that pressures with Resolve/Combat/Finesse. Those must succeed; only Influence pressures are blocked. Multi-stat pressures that include Influence fail when the flag is set (printed "[Influence] pressures").

Reference: `_05Overcoat` Varvara (CAD); Valeri sibling `_05DabneyUS01` (aura, not fail); Covert Action follow-up `Action_05Overcoat` (Pattern C).

### Forced: discard top N of each deck (end of Planning)

Printed: **`<b>Forced:</b> At the end of planning • Discard the top 3 cards of each deck.`** (`_05Corncob`).

**"each deck" = faction decks AND City Deck.** Do **not** omit the City Deck because other cards name "City Deck" explicitly — that wording means "only the City Deck," not "City Deck is separate from 'deck'." Corncob's Forced mills:

1. Every player's faction deck (top N via `getCardsOnTopOfPlayerFactionDeck`) into that player's discard.
2. The City Deck (top N via `getCardsOnTopOfCityDeck`) into City Discard.

**Gates:** `ControllerId > 0` + `!characterIsInDiscardOrLocker($this)`. No player-choice state — pure Forced on `EventPhasePlanningEnd`.

**No EventFactory for deck→discard.** Mirror `Reaction_04023` / `Action_01134`:

| Deck | Notify | Move |
|---|---|---|
| Faction | `cardAddedToPlayerDiscardPile` | `moveCard($id, getPlayerDiscardDeckName($playerId), …)` |
| City | `cardAddedToCityDiscardPile` | `moveCard($id, LOCATION_CITY_DISCARD, …)` |

**Announce once per deck manipulated** (faction player name / "the City Deck") **before** the per-card discard notifs — silent mills hide which decks were hit when some are empty. Skip announce when that deck contributed 0 cards.

**Still-in-this-deck Location gate** after `getCardObjectFromDb`: only mill cards whose `.Location` still equals that deck's location name. WHY: `FakeGame` shares one `topFactionCards` list across players; without the gate, player 1's milled cards get re-milled into player 2's discard. Real per-player decks make this a no-op.

Optional top-level Forced announce ("discard the top N of each deck") is fine; the per-deck announces are the load-bearing ones.

Reference: `_05Corncob`; deck→discard notify shape `Reaction_04023` / `Action_01134`.

### Phase / lifecycle events worth knowing

| Event | When it fires | Typical use |
|---|---|---|
| `EventNewDay` | Start of each Day | Reset per-day flags |
| `EventPhaseDawnBeginning` | Dawn begins | "At the beginning of Dawn …" |
| `EventPhaseDawnEnding` | Dawn ends (fired by `StatesTrait::stDawnEnding`) | "At the end of Dawn …" |
| `EventPhasePlanningEnd` | Planning phase ends | "At the end of Planning …" Forced mills / deck effects (`_05Corncob`). |
| `EventDuskPhaseBegin` | Dusk phase begins (fired by `StatesTrait::stDuskPhaseBegin`, BEFORE characters route home) | "At the beginning of Dusk …" / start of a phase-conditional Resolve penalty (Joern `_03015`). |
| `EventDuskPhaseEnd` | After cleanup/discard, before `EventDuskEndOfDay` | Less commonly used; `EventDuskEndOfDay` is usually the right "Dusk is over" hook |
| `EventDuskEndOfDay` | End of Day (Brute discards happen here) | Reset per-day Used flags (base classes handle this for Actions/Reactions automatically); restore phase-conditional Resolve penalties |
| `EventCharacterMustered` | A character was just mustered (recruit / brute / `Action_01024` / etc.) | "Forced after X musters …" — **always pair with `EventApproachCharacterPlayed`** (see Pattern A's "Forced muster/approach triggers" subsection) |
| `EventApproachCharacterPlayed` | A character entered play via an Approach card | Same triggers as `EventCharacterMustered`; hook the pair |
| `EventChallengeRejected` | A challenge was refused (`$event->challengerId` issued, `$event->targetId` refused) | "When <Owner>'s challenge is refused …" / "When a challenge to <Owner> is refused …". Reference: `_03015` Joern (self-heal), `_01119` Nazem (engage the refuser). |
| `EventChallengeIssued` | A challenge was just issued (`$event->challengerId`, `$event->defenderId`); queued by `StatesTrait::stIssueChallenge` BEFORE the intervention dispatcher state advances | "After a challenge is issued at this location, **before choosing to intervene** …" — `_03027` Odette (pull adjacent Duelist before intervention). Use this (NOT `EventChallengeAccepted`) when the text says "before intervene" — accept fires AFTER the intervention window resolves. |
| `EventChallengeAccepted` | A challenge was accepted (post-intervention) | "After a challenge is accepted at this location …" — existing Odette `_01062` move-adjacent-renown reaction. |
| `EventCharacterIntervened` | An intervention character was selected during a challenge | "After X intervenes …" — `Reaction_01062`. |
| `EventPressureOccuring` | A pressure is happening at a location (`$event->playerId` = initiator, `$event->pressureTypes` = stat list from `getPressureStats`) | "When pressuring …", `_01006` Don Constanzo; **Covert** +N aura `_05DabneyUS01`; **non-Covert** +N + initiator win-ties `_05Orel` (gate win-ties on `playerId == ControllerId`); **Covert** Influence-cannot-succeed `_05Overcoat` |
| `EventDuelStarted` / `EventDuelEnd` | Duel boundaries | Passive duel stat modifiers, `_01089`. **`EventDuelEnd` fires BEFORE the dueling line is cleared** in `stDuelEnd` (the discard events are queued AFTER it), so a recount-based dueling-line effect must reset via direct inverse-event, not via re-reading the line. |
| `EventCharacterCombatModified` / `EventCharacterInfluenceModified` | A character's modified stat changed (`$event->CharacterId`, `$event->OldCombat`/`NewCombat` or `OldInfluence`/`NewInfluence`) | Re-sync a "set [StatA] equal to [StatB]" link when the source stat changes, or re-apply the link when an external effect mutates the target stat during the override. EventHub applies the new stat **before** card `handleEvent` runs (`runEventHubAfterCards = false`). Reference: `_03028` Térence. |
| `EventAttachmentEquipped` | An attachment was equipped (`$event->characterId`, `$event->attachmentId`; `$event->asAction` distinguishes action-equip vs passive) | "After a character equips an attachment at [location] …" City Reactions. Look up equipping character via `getCharacterById($event->characterId)` and compare `.Location` to the named city constant. Skip `$attachment->FakeAttachment`. Reference: `Reaction_03028` (any character at Grand Bazaar), `Reaction_01039` (owner self-equip only). |
| `EventDuelEndOfRound` | A duel round just ended; both combat cards are in the dueling line; the next round hasn't begun | Recompute "for each X in my dueling line" running bonuses *before* the next round's gambling. `_03004` Elena. |
| `EventDuelNewRound` | A new duel round is starting (`$event->actorId` is whose turn it is; `$event->round`) | "At the beginning of the first round" (gate `round == 1` — Andare `Reaction_04031`); "**adversary's next round**" deferred Technique effects (gate `actorId != owner.Id` — Iago `Technique_04033`, Lorenzo `Technique_01090`). |
| `EventResolveManeuver` | A Maneuver is resolving (`$event->playerId` actor, `$event->adversaryId` opponent, `$event->maneuverId`) | "Adversary cannot perform Maneuvers" backstop — gate `adversaryId == Owner.Id`. `_04012` Raven (live line condition); `Technique_01186` Maryam (armed flag). |
| `EventDuelCalculateCombatCardStats` | Combat card stats are being computed for a duel (`$event->gambled` is set from `duel_round.gambled`) | "+X to combat card stats" — `_01116` Yevgeni (every card); gambled-only — `_03037` Sanjay (`$event->gambled` gate); combat-card trait → Lethal — `_04041` Jak-Sen / `_02033` Rosa |
| `EventChallengerSwapped` / `EventDefenderSwapped` | A challenge had its participant changed | Re-evaluate any duel-time modifier you applied, `_01089` |
| `EventTableSetup` | Game setup | Initial decisions like "during setup, reveal X from your deck", `_01006`. **Draw N cards "(After shuffling)"** does not shuffle again and does not open a state — queue capped `createCardDrawnEvent`s. `_05Dandy`. |
| `EventSchemeCardRevealed` | A scheme is revealed | Leaders react via the base `Leader::handleEvent`; only override if you have card-specific logic |
| `EventCharacterDestroyed` | A character is destroyed (`runEventHubAfterCards = true`, so the destroyed character's `.Location` is STILL set during `handleEvent` — the locker move runs AFTER all card handlers). Look up via `getCharacterById($event->characterId)` and compare `.Location == $owner->Location` for "another character at this location" triggers. **After card handlers, EventHub recreates the card** (`instantiateCard`) — instance fields like `$AffectedCharacterId` are wiped. | Leaders have built-in renown-loss logic in `Leader::handleEvent` — don't reinvent. "After another character at this location is destroyed …" — `_03027` Odette, `Reaction_01013`. Duel-scoped debuffs that track instance state: clear **before** recreate (`_04043` Sango) — see "During a duel, Owner's adversary has −N[Stat]". |
| `EventCardSentToLocker` | Card moved to locker without going through Destroy (`$event->cardId`, `$event->playerId`). **Destroy does not emit this** (EventHub). | Spend-to-locker / non-destroy locker paths. Pair with `EventCharacterDestroyed` when clearing leave-play auras/debuffs (`_04032` Giacinto, `_04043` Sango). |
| `EventHighDramaPhaseEnd` | High Drama phase ending | "At the end of High Drama …" Reactions / Forced. Reference: `Reaction_01045`, `Reaction_04043` (claim uncontrolled). |
| `EventSorcererAbilityPlayed` | A sorcerer ability resolved | "After <X> performs a Sorcerer ability …" reactions, Pattern D below |
| `EventActionResolved` | An action just resolved | "After an Action resolves …" reactions, `Reaction_01089` |
| `EventCardMoving` / `EventCardMoved` | Pre / past tense of a card-to-location move | `Moving` is cancelable (`$event->canceled = true`) — use for opt-out Reactions (Pattern D "Cancel-and-reissue"). `Moved` is the past-tense receiver — use for "after X moves to/from this location" triggers. The Dusk auto-move emits `Moving` with `$sourceId == 0`; ability-driven moves pass a non-zero sourceId. Reference: `Reaction_03016a` (cancel), `Reaction_03016b` (react to). |
| `EventLocationClaimed` | A location was just claimed (`$event->playerId` claimer, `$event->location`, optional `$event->performerId`) | "After <Owner>'s location is claimed …" — Continuous / daily Reactions. Gate `event.location == owner.Location`. Any-claimer vs opponent-only is text-dependent (`Reaction_03049` any; `Reaction_01117` opponent). |
| `EventPlayerTakeReknownForControlledLocation` | Plunder notify ahead of Gains+Removed (`$event->playerId`, `$event->location`, `$event->reknown`) | Plunder Collect location signal for "opponent collects one fewer" passives. Reference: `_03049` Ekaterina. |
| `EventPlayerGainsReknown` / `EventRenownRemovedFromLocation` | Player score + / location Renown − | Collect / Plunder / Moves. Gains has **no location**. See Pattern A "Opponent collects one fewer Renown". |

