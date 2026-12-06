> Part of **create-scheme**. Open from [SKILL.md](SKILL.md) only when the shape table routes here - keep WHYs intact; do not summarize away regression traps.

## Reactions on Schemes

Schemes can carry Reactions (use `IHasReactions` + `ReactionTrait` + `reactions/Reaction_NNNNN.php`). The reaction shape is identical to character-borne `CardReaction`s — see `create-character`'s Pattern D for the full recipe.

### Lifecycle: scheme reactions DO fire during High Drama

This was a worry during `_03005` implementation. Verified: `Theah::buildCity()` populates `$this->cards` from every persistent location including each player's Home. Chosen schemes sit at **`LOCATION_PLAYER_HOME` for the whole day** (not discard — see lifecycle above), so `handleEvent` still reaches the scheme and its reactions during High Drama claims/challenges/pressures. Don't add liveness guards based on "the scheme is no longer in play."

`CardReaction::handleEvent` resets `Used` to `false` on `EventDuskEndOfDay`, so a scheme reaction is once-per-day, same as a character reaction.

### Exception: "At the end of Dusk" on a scheme

Cleanup sends schemes to The Locker **before** `EventDuskPhaseEnd` (rulebook order). Locker cards are omitted from `buildCity`, and reaction transitions from Locker are fail-closed (Great Game orphan fix). A bare CardReaction on the scheme will not see PhaseEnd.

Pattern (`_05Bloodbond`): arm the Leader on resolve (`BLOODBOND_ACTIVE`); Theah delivers PhaseEnd to those locker schemes; fail-closed allows the offer only while the Leader is still armed. Cap/buff clear on EndOfDay. Sibling host-off-scheme: Deal with the Devil condition on the mustered Character. Character-hosted dusk Reaction that needs no special casing: Constanzo `Reaction_01006`.

### Identity gates inside the reaction's `handleEvent`

`$this->getOwningCard($event->theah)` returns the *scheme* (which is the owner of this reaction). The scheme's `ControllerId` is set to the player who chose it for this turn. Standard idiom:

```php
public function handleEvent(Event $event)
{
    parent::handleEvent($event);

    if ($event instanceof EventChallengeRejected && $this->isAvailable())
    {
        $owner = $this->getOwningCard($event->theah);
        if ($owner == null) return;

        $challenger = $event->theah->getCharacterById($event->challengerId);
        if ($challenger == null) return;
        if ($challenger->ControllerId != $owner->ControllerId) return;
        if (! $challenger->hasTrait("Red Hand")) return;

        // Capture event-time context onto the reaction object so performReaction can use it.
        $this->location = $challenger->Location;
        $owner->IsUpdated = true;

        $transition = EventFactory::createReactionTransitionEvent($owner->ControllerId, $owner->Id, $this->Id);
        $event->theah->queueEvent($transition);
    }
}
```

Reference: `Reaction_03005` (claim a location after Red Hand's challenge refused), `Reaction_02004` (move adjacent performer when opponent initiates pressure at scheme controller's location).

### Leader Reaction — challenge issued → location becomes uncontrolled

Scheme text like Adrift in the Wind (`_04044`):

> **Leader Reaction:** When your performer issues a challenge • Their location becomes uncontrolled.

1. **Trigger:** `EventChallengeIssued` + `isAvailable()` + `!$event->canceled`.
2. **Identity:** challenger controlled by scheme owner **and** `hasTrait("Leader")` — Leader is a trait gate (same family as Duelist/Merchant), not a Sorcerer ability. The challenger *is* the performer of the challenge.
3. **Payoff gates before offering:** location is a city location that is **currently controlled** (`Controller != 0`) **and** `$theah->canLocationBecomeUncontrolledBy(...)` (Indomitable Will). Do not offer when already uncontrolled — "becomes" would be a no-op.
4. Capture `$this->location = $challenger->Location` + `$owner->IsUpdated = true`. Surface the location name in `getReactionDescription`.
5. Buttons: Make Uncontrolled + Pass. Pass clears capture without `setUsed`.
6. On confirm: recheck both gates; queue `createLocationBecomesUncontrolledEvent($owner->ControllerId, $location)`; `setUsed(true)` only on success. Notify if blocked mid-window.
7. **Synergy with a co-printed Leader-at-uncontrolled Finesse passive is intentional** — resolving this Reaction can immediately unlock the passive if the Leader stays at that location (scheme `handleEvent` on `EventLocationBecomesUncontrolled` recomputes).

Reference: `Reaction_04044`; uncontrol action siblings `Action_01112a` / `Action_04034`.

### Pressure total bonus (+1 per Trait at location)

Scheme text like Meeting of the Minds (`_04035`):

> When a pressure occurs at your performer's location • Add +1 to your total for each of your Academics there.

1. **Trigger:** `EventPressureOccuring` + `isAvailable()` + ≥1 controlled traited character at `$event->location` ("your performer's location" = you have a performer there — **not** "you must be the pressuring player"; +1 to your total also defends vs opponent pressure e.g. Pack Tactics).
2. Capture `$location` for description; Use / Pass buttons.
3. On Use: `setGlobalFlag(PRESSURE_TYPE, MEETING_OF_THE_MINDS_PRESSURE_TYPE)` + store player id global; `setUsed(true)`. Pass clears capture without `setUsed`.
4. **Apply in `pressureLocation()`:** count traited chars via a **fresh** `getCharactersAtLocation($location)` — do not reuse the Claude / Reputation Meritée filtered `$charactersAtLocation` list (printed bonus is for Academics *there*).
5. Clear the player-id global in HD turn cleanup alongside `LOYAL_PLAYER_ID` / `VANTAGE_POINT_PLAYER_ID`.
6. Sibling Risk reaction Loyal (`Reaction_03035`) adds fixed +1 via the same flag timing (after reactions, before `pressureLocation()`).

Reference: `Reaction_04035`.

### Capturing context onto the reaction

The triggering event has only a snapshot of args (`$event->challengerId`, etc.). If the reaction needs context that isn't on the event (the location of the challenge, the destroyed character's name, etc.), capture it into a `private` property on the reaction at trigger time, **then clear it** in `performReaction` (or `resetStage` for multi-stage reactions). `$owner->IsUpdated = true` persists the property to DB. See `Reaction_02004::$location` and `Reaction_03005::$location` for the pattern.

**Surface captured context in the prompt.** The reaction-button screen is the player's first chance to see *why* they're being prompted — bake the relevant context into `getReactionDescription` so they can make an informed pass/play call. Resolve the captured id to a name and `sprintf` it in:

```php
public function getReactionDescription(Theah $theah): string
{
    $base = parent::getReactionDescription($theah);
    $target = $this->targetCharacterId > 0
        ? $theah->getCharacterById($this->targetCharacterId)
        : null;
    $name = $target ? $target->Name : $theah->game->translate('your character');
    return $base . sprintf($theah->game->translate(
        '${you} may force the opponent to sink two cards after they targeted %s: '
    ), $name);
}
```

Always defensively null-check (`$target ? ... : translate('your character')`) — the captured id might point at a character that's since been destroyed/recruited away by the time the prompt renders. Reference: `Reaction_03006::$targetCharacterId` in the `'offer'` description.

### Bundled-effect reactions ("Reaction: … • A. B. C.")

When the bullet text has multiple sentences but no internal "may", the decision point is whether to use the reaction at all — once confirmed, all sub-effects fire atomically. Render a single **Resolve** + **Pass** button pair; don't gate sub-effects behind separate clicks. Resolve-branch queries (e.g. `getCharactersAtLocation($this->location)`) happen at *resolve time*, not at trigger time, so the deictic "that location" reflects the current set of characters there rather than a snapshot from when the trigger fired. Conditional clauses (e.g. "If the destroyed character was a Zealot, draw a card") gate on the *captured* trait snapshot, since the character is gone from play by then. Reference: `Reaction_03017`.

### Pre-commit hook compliance

`CardReaction` subclasses must include the literal strings `$this->setUsed(` and `$this->isAvailable(` somewhere in the file. The `handleEvent` `isAvailable` check + the `setUsed(true)` in `performReaction`'s success branch satisfy both. Decline/Pass branches deliberately skip `setUsed` — the reaction stays available for the next trigger that day. Mirror `Reaction_03005` / `Reaction_02004` / `Reaction_03017` for this discipline.

### Equip-discount Reaction (`IPayTimeCostDiscount` / EnteringPayState)

Scheme (or character) text like Aurora:

> **Reaction:** When equipping an attachment, if you control [The City Docks] • It has -1 cost.

1. **Shape:** `CardReaction` + **`implements IPayTimeCostDiscount`** (Yevgeni `Reaction_01116b` / Daniella `Reaction_03013`). Not a GameState — Activate/Pass buttons on the reaction UI.
2. **Trigger:** `EventEnteringPayState` + `$this->isAvailable()` + `$event->playerId == owner->ControllerId`.
3. **Pay-type gate:** scheme Aurora is **equip-only** → `$event->payStateType == Game::PAY_STATE_EQUIP_ATTACHMENT`. Yevgeni is broader (any non-Character `IWealthCost`); Daniella is Faith/Sorcery; Cooper41 is Maneuver-from-combat-card. Match the printed trigger.
4. **Cost left of `•`:** location control / trait gates belong in the offer filter (`getCityLocation(DOCKS)->Controller == owner`). Re-check at Activate if the board can change mid-window.
5. **Zero printed WealthCost:** skip when `$card->getWealthCost() <= 0`. Gate on **printed** cost, not post-discount effective — same as Yevgeni/Cooper (an already-free attachment has nothing to discount).
6. **Offer:** stash `$PayStateType` / `$DiscountedCardId` / `$InternalId` + `$owner->IsUpdated = true`; **`stackEvent`** the reaction transition (interrupt before pay UI settles — queue would be too late).
7. **Activate:** `$IsActive = true`; `setUsed(true)`; `Game::ABNORMAL_FLOW`; `addCardToWorld($owner)`; `calculateInHandPayDiscount(...)` so the pay chip refreshes. Pass does **not** `setUsed` (may Activate on a later equip).
8. **Discount:** override `getEquipDiscount` — +1 only while `$IsActive` and `$attachment->Id == $DiscountedCardId` and performer controlled by owner. Implement `isDiscountActive` / `retargetDiscountedCard` / `clearActiveDiscount` for Kaj-style Back→other-attachment (Yevgeni WHY).
9. **Clear active:** `EventPlayerTurnEnd` / `EventActionResolved` / `EventDuelEndOfRound` when `$IsActive` (Yevgeni trio).
10. **Tests:** set `Game::CHOSEN_PERFORMER` before Activate — `calculateInHandPayDiscount` for `PAY_STATE_EQUIP_ATTACHMENT` reads it (`Card_05Aurora_Test`).

Reference: `Reaction_05Auroraa`; character exemplars `Reaction_01116b` / `Reaction_03013`.

### Two identical printed Reactions (dual ClassId)

When Text literally prints the same Reaction twice (Aurora), you need **two reaction instances with distinct Ids**. `CardAbilityTrait::setOwnerId` builds `$id_{$ClassId}` from the unqualified class name — two instances of the same class collide.

1. **`Reaction_…a`** holds the full implementation; **`Reaction_…b extends …a`** with an empty body (ClassId differs; constructor/`initializeAbility` still see `$this` as b).
2. Register both on the scheme: `$this->Reactions = [new Reaction_…a(), new Reaction_…b()];`.
3. Both stack on the same `EventEnteringPayState` when still available — player can Activate both for −2 when WealthCost ≥ 2, or one each across two equips.
4. **Sibling clear when Activate floors cost to 0:** after `calculateInHandPayDiscount` / `getEquipDiscount`, if `WealthCost - discount <= 0`, call `deleteTransitionEvents($sibling->Id)` for the other Aurora reaction. Objection / Embarrassing sibling-clear idiom. **Do not** `deleteTransitionEventsBySourceId` — both share the scheme as `sourceId` and would wipe the just-activated transition path / both offers. Sibling stays **unused** so it can fire on a later equip that day. When cost stays ≥1 after the first −1, keep the sibling prompt.

Reference: `Reaction_05Auroraa::clearSiblingAuroraReactionIfCostZero` / `Reaction_05Aurorab`; dual-reaction ClassId siblings Wardog `Reaction_05Wardoga`/`b`, Sniper43 a/b (different text, same Id discipline).

### Continuous Reaction — never set to Used

Default scheme reactions are once-per-day (`setUsed(true)` on success; `EventDuskEndOfDay` resets). Some printed abilities are **Continuous**:

- Unlabelled **"When …, you may …"** (no `<b>Reaction:</b>` keyword)
- Parenthetical **"Can be used any number of times per day"** / **"once per challenge or intervention"**

Treat these as Continuous `CardReaction`s: do **not** call `$this->setUsed(true)` on success. Once-per-trigger is natural — queue one `createReactionTransitionEvent` per firing event (`EventChallengeIssued`, `EventCharacterIntervened`, …). Pass also skips `setUsed`.

**Pre-commit gotcha.** The hook greps for the literal `$this->setUsed(` and fails if absent. Continuous reactions have no runtime call, so put the literal in a comment (same dodge as character `Reaction_03025` / `Reaction_01040`):

```php
// Continuous Reaction: intentionally do NOT call $this->setUsed(true).
// Can fire any number of times per day; once per challenge/intervention is
// enforced by a single transition per EventChallengeIssued / EventCharacterIntervened.
```

Still call `$this->isAvailable()` in `handleEvent` for consistency (and the second pre-commit literal). Name the reaction with a `(Continuous)` prefix when helpful.

Reference: `Reaction_04014` (Forged for Battle), character siblings `Reaction_03025` (Angeline), `Reaction_01040` (Rena engage-weapon-instead).

### Challenge / intervene → engage Weapon or Armor → temporary +1 Finesse

Scheme text like Forged for Battle (`_04014`):

> When your character issues a challenge or intervenes, you may engage a **Weapon** or **Armor** equipped to them. If you do, they gain +1[Finesse] for the duration of the action.

1. **Triggers:** `EventChallengeIssued` — challenger controlled by scheme owner, `!$event->canceled`. `EventCharacterIntervened` — `$event->playerId == owner->ControllerId` and `newTargetId` is your intervener (Henri/Passionate intervene idiom).
2. **Eligibility gate before offering:** ≥1 attachment on that character with `hasTrait("Weapon")` or `"Armor"`, `!$Engaged`, `!$FakeAttachment`. Skip the reaction entirely when none.
3. **Buttons:** one `engage-{attachmentId}` per eligible attachment + Pass. Capture `$characterId` / `$characterName` at trigger for description + resolve.
4. **On engage:** `createCardEngagedEvent($controllerId, $attachmentId, $owner->Id, $this->Id)` then `createCharacterFinesseModifedEvent` (+1).
5. **Condition for tooltip source (required when Eddie wants attribution):** stamp a `Game::…_CONDITION` on the character (`addCondition` + `updateCardObjectInDb` + `…ConditionStarted` notif). Clear with `removeCondition` + `…ConditionEnded`. Mirror Soline `_01089` / Harpoon `Technique_03064`. Wire matching string constant in `seventhseacityoffivesails.js` + `Notifications.js` Started/Ended handlers that push/filter `card.conditions` and `refreshTooltipForCard`. WHY not Finesse chip alone: the chip shows ±1 but not *why*.
6. **Duration clear:** listen on `EventActionResolved` with `$buffedCharacterId != 0` **and** `!$globals->get(Game::IN_DUEL, false)`. WHY the `!IN_DUEL` gate: mid-duel `ActionResolved` (if any) must not wipe Finesse needed for gambling — same WHY as `Action_04009`. At true challenge/duel end `IN_DUEL` is already false. Safety clear on `EventDuskEndOfDay`; on `EventCharacterDestroyed` of the buffed id just drop the tracker (recreate drops the condition).
7. **Continuous** — see above; do not `setUsed(true)`.

Reference: `Reaction_04014`, `Game::FORGED_FOR_BATTLE_CONDITION`.

### `EventCharacterDestroyed` — destroy-time location is readable

`EventCharacterDestroyed` is declared with `runEventHubAfterCards = true`. Card `handleEvent` calls run **before** the hub moves the character to the locker, so `$destroyed->Location` still reports the destroy-time city slot inside your reaction's handler. Capture it into a `private string $location` field (with `$owner->IsUpdated = true`) for use in `performReaction`, because by the time the player clicks the button, the character has been moved out and `$destroyed->Location` no longer matches the city. Also capture any trait/name snapshots the resolve branch needs (`$destroyedWasZealot`, `$destroyedName`) — same reason.

### Schemes that target city locations / can't always claim

`createLocationClaimedEvent($playerId, ?int $performerId, string $location)` — `performerId` is `null` when the claim isn't tied to a specific performer (e.g., scheme-driven claims). Compare `Action_03cd13.php` which passes the performer for an Action-driven claim. Don't invent a "fake performer" — `null` is correct.

### "After you claim a location • Move a Renown …"

City Reaction on `EventLocationClaimed`:

1. Gate: `$this->isAvailable()`, `$event->playerId == $owner->ControllerId`, claimed `getCityLocation(...)->Renown > 0`, and at least one other city location exists as a destination.
2. Capture `$this->location = $event->location` + `$owner->IsUpdated = true`.
3. Queue `createReactionTransitionEvent`.
4. Buttons: one per other city location (`moveTo-{Name}`) + Pass. No GameState / no JS.
5. On confirm: batch `createRenownMovingBetweenLocationsEvent` + `createRenownRemovedFromLocationEvent` + `createRenownAddedToLocationEvent(..., $isMove = true)` with a shared `batchId`. Re-validate source still has Renown and destination ≠ source. `setUsed` only on success.
6. Pass clears `$this->location` without `setUsed`.
7. Bake the claimed location name into `getReactionDescription` (defensive fallback if empty).

Reference: `Reaction_03041`. Button-from-location move-Renown idiom: `Reaction_01118` (Elina — sources with Renown; Proper Study flips it: fixed source, destinations).

### Merchant / trait Reaction at Planning End (look → draw two → sink rest)

Printed **`<b>Merchant Reaction:</b> At the end of Planning • Look at the top three … additional for each Merchant … Draw two … sink the rest.`** — this is a **Reaction**, not Pattern F Forced.

1. **Trigger:** `EventPhasePlanningEnd` + `$this->isAvailable()` + scheme `Location == LOCATION_PLAYER_HOME` + ≥1 controlled Merchant (`getCharactersInPlayByPlayerId` + `hasTrait("Merchant")`) + `getCardsOnTopOfPlayerFactionDeck(..., 1)` non-empty. Skip offer when no Merchant or empty deck.
2. **Offer:** `createReactionTransitionEvent` → Look / Pass buttons. Pass does **not** `setUsed` (event will not re-fire today). Look calls `setUsed(true)`.
3. **Look count:** `3 + merchantCount`. Snapshot property arrays into `Game::CHOSEN_CARD` via `getCardsOnTopOfPlayerFactionDeck` (reshuffles discard when short).
4. **Clamp:** if looked ≤2, auto-draw all looked cards and **skip** the pick state (cannot "draw two" of one). If >2, queue follow-on state.
5. **Follow-on state:** `PLANNING_PHASE_END_<NNNNN>` under **`PLANNING_PHASE_END_EVENTS`** (same map as Forced picks — phase-scoped). Queue `createTransitionEvent($controllerId, $owner->Id, "NNNNN", $this->Id)` — **4th arg = reaction Id** so `actFromCardWithIds` → `actFromReactionWithIds` (Yevgeni `Reaction_03052` shape). Same `"NNNNN"` key may also exist on the resolve-schemes map.
6. **Private UI:** state's `getArgs()` returns `argsForStatePrivate()`. JS reads `args.args._private.args.cards` / `cardsToDraw`. `"Look at"` ≠ Reveal — do not announce card names to all players (contrast Otto `_01038`).
7. **Draw / sink:** for each looked id — if chosen, `createCardRemovedFromPlayerFactionDeckEvent` + `createCardAddedToHandEvent` (Otto — physical move is in hand-add handler); else `createCardAddedToFactionDeckEvent($playerId, $id, false)` (bottom of faction deck, not discard / not city discard).
8. **JS:** `chooseList` `setSelectionMode(2)`; Confirm → `onMultipleChooseListCardsConfirmed`; `EventHandlers.js` enable when `getSelectedItems().length === clientStateArgs.cardsToDraw`. Zombie: auto-pick first `cardsToDraw` ids from `CHOSEN_CARD`.

Reference: `Reaction_04025` + `State_planningPhaseEnd_04025`. Look/reorder City Deck sibling: `Reaction_03052`. Sink-from-look opponent deck: `_02005`.

### Villain Reaction at Planning End — opponent musters named character from out of play

Printed **`<b>Villain Reaction:</b> At the end of Planning • Target opponent musters Klim Grabiezca from out of play and takes control of him.`** — Reaction, not Forced. Canonical: `Reaction_05Nevermore` (The Raven's Designs).

1. **Trigger:** `EventPhasePlanningEnd` + `$this->isAvailable()` + scheme `Location == LOCATION_PLAYER_HOME` + ≥1 controlled Villain + named character musterable + ≥1 opponent.
2. **UX:** buttons per opponent (`opponent-{id}`) + Pass — no GameState / no JS. Pass does **not** `setUsed`.
3. **"Takes control":** `createCharacterMusteredEvent($opponentId, …)` — EventHub sets `ControllerId` from muster `playerId`. Keep **`OwnerId` = scheme controller** (createCardInLocation owner arg / preserve on remuster) so Klim's flip→Porcelain Heart still returns to the Nevermore player (`_05Timebomb::flipToPorcelainHeart`).
4. **Musterability:** create when absent; remuster A-side from any locker/discard; skip when A-side `cardInPlay` or B-side Heart exists (same card identity).

Reference: `Reaction_05Nevermore`; muster/create sibling `Reaction_05SnowWhite`; OwnerId-on-flip `_05Timebomb`.

### Opponent Leader wounded from your challenge / duel → Muster trait engaged

Printed **`<b>Reaction:</b> When an opponent's Leader is wounded as a result of your performer's challenge or during their duel • Muster a Pirate engaged at their location.`** Canonical: `Reaction_05Scallywag` (Friends at Sea).

1. **Trigger:** `EventCharacterWounded` + `isAvailable()` + scheme `Location == LOCATION_PLAYER_HOME`.
2. **Wounded gate:** `hasTrait("Leader")` + `ControllerId != owner` (opponent's Leader).
3. **Cause gate** ("your performer's challenge or during their duel"):
   - **Not in duel** (refuse-threat / pre-duel): `CHOSEN_PERFORMER` controlled by owner **and** wounded id == `CHOSEN_TARGET`.
   - **In duel:** "their duel" = the Leader's — owner controls a participant; wounded Leader is a participant (challenger **or** defender). Challenger-only false-negatived Odette EoR leftover threat after she challenged.
4. **Capture** `$leaderLocation = $wounded->Location` at wound time + `$owner->IsUpdated = true`. WHY: lethal wounds can move the Leader before the player clicks; `EventCharacterWounded` still has city Location during card `handleEvent` (`runEventHubAfterCards`). Leftover-threat `BeingWounded` is `HIGH_PRIORITY` so `CharacterWounded` drains before MEDIUM `EventDuelEndOfRound` movers.
5. **"Muster" with no source named** = from **Approach Deck** — `getCardObjectsAtLocation(LOCATION_APPROACH, $playerId)` filtered to `Character` + printed trait. Contrast "from out of play" (SnowWhite/Nevermore create/remuster) and "from hand/discard" (named sources). Skip offer when none.
6. **UX:** buttons `muster-{id}` per eligible Approach card + Pass — no GameState / no JS when the pool is small enough for buttons. Pass without `setUsed`.
7. **Resolve:** `createCharacterMusteredEvent($owner->ControllerId, $pirateId, $leaderLocation)` then **`createCardEngagedEvent`** — printed "engaged"; muster enters En Garde by default. `setUsed(true)` only on success. Surface the captured location in `getReactionDescription`.

Reference: `Reaction_05Scallywag` / `_05Scallywag`. Muster-from-Approach sibling: Chance Meeting `Action_03cd03` / `_01072`. Engage-after-muster: printed "engaged" (not an Engage cost on an Action).

### Sorcerer Reaction at Planning End — muster named characters from out of play

Printed **`<b>Sorcerer Reaction:</b> At the end of Planning • Muster Orel or Volk at your Home from out of play.`** — Reaction, not Pattern F. Canonical: `Reaction_05SnowWhite` (Wildcall).

1. **Trigger:** `EventPhasePlanningEnd` + `$this->isAvailable()` + scheme `Location == LOCATION_PLAYER_HOME` + ≥1 controlled Sorcerer (`getCharactersInPlayByPlayerId` + `hasTrait("Sorcerer")`) + ≥1 named target **not already in play** for this player. Skip when no Sorcerer or both already in play.
2. **`ISorcererAbility`:** emit `createSorcererAbilityStartEvent` / `createSorcererAbilityPlayedEvent` on success. No pickable performer in the text — use the first controlled Sorcerer's id as `performerId` (Merchant `_04025` "trait in play" gate, not a City Action performer pick).
3. **UX:** when the choice set is tiny (two named animals), use **buttons on the reaction** (`muster-05Orel` / `muster-05Volk` / Pass) — no `PLANNING_PHASE_END_*` GameState and no JS. Pass does **not** `setUsed`.
4. **"From out of play" muster:**
   - **Already in play** for this player → that name is not musterable (offering would only trip Name Gate).
   - **In Locker / Discard** → `getCardObjectsAtLocation` (locker is **not** in world `$cards`) → `createCardRemovedFromLockerEvent` / `createCardRemovedFromPlayerDiscardPileEvent` → `createCharacterMusteredEvent(..., LOCATION_PLAYER_HOME)`.
   - **Not in the game yet** (Orel/Volk cannot enter Approach or faction decks) → `createCardInLocation('05Orel'|'05Volk', LOCATION_PURGATORY, …)` + `addCardToWorld` then muster (Lucas Damned create shape).
   - Catch-all other out-of-play world slots: `$theah->getAllCards()` — **never** `$theah->cards` (private outside Theah; fatal on Studio).
5. **CAD prototype:** plain button labels / notifies — no `clienttranslate` / `$game->translate` until invited.

Reference: `Reaction_05SnowWhite`, `_05SnowWhite`, Damned create sibling `_02031`, locker muster sibling `Action_03062`.

### Multi-stage reactions (button-driven, no sub-state)

Use this when the Reaction needs several player clicks in sequence (e.g. offer → pick target → confirm), or when the *player who clicks* changes between steps. Pattern source: `Reaction_03cd10` (Julius Caligari), `Reaction_03006` (Premonition).

Anatomy:

- A `private string $stage` field (e.g. `''` idle, `'offer'`, `'pick1'`, `'pick2'`, etc.) plus any per-stage context (`$opponentId`, `$performerId`, …). Persist with `$owner->IsUpdated = true`.
- `getReactionDescription` switches on `$stage` to return the right prompt text.
- `getReactionButtonProperties` switches on `$stage` to render different button sets (e.g. **Force Sink** / **Pass** for `'offer'`; one `card-{id}` button per hand card for `'pick1'`/`'pick2'`).
- `performReaction` parses the click via `str_starts_with($reactionId, 'card-')` etc., applies the effect, advances `$stage`, then **queues another `createReactionTransitionEvent` for the player whose turn comes next** and calls `nextState("done")`. The framework re-enters `playerReaction` with the updated active player + button set.
- `setUsed($theah, true)` only fires when the multi-stage flow is fully resolved (in `finalize` / the last stage).

Example skeleton:

```php
public function performReaction(Game $game, int $state, string $internalId, string $reactionId): void
{
    parent::performReaction($game, $state, $internalId, $reactionId);
    $owner = $this->getOwningCard($game->theah);

    if ($this->stage === 'offer') {
        if ($reactionId === 'sink') {
            // advance to pick1, queue reaction transition (often for a different player)
            $this->stage = 'pick1';
            $owner->IsUpdated = true;
            $transition = EventFactory::createReactionTransitionEvent($this->opponentId, $owner->Id, $this->Id);
            $game->theah->queueEvent($transition);
            $game->gamestate->nextState("done");
            return;
        }
        $this->resetStage(); $owner->IsUpdated = true;
        $game->gamestate->nextState("done");
        return;
    }

    if ($this->stage === 'pick1' || $this->stage === 'pick2') {
        if (str_starts_with($reactionId, 'card-')) {
            $cardId = (int)substr($reactionId, strlen('card-'));
            $this->doOneSink($game, $owner, $cardId);
            $this->cardsSunk++;
            if ($this->cardsSunk < 2 && $this->hasMoreToPick($game)) {
                $this->stage = 'pick2';
                $owner->IsUpdated = true;
                $transition = EventFactory::createReactionTransitionEvent($this->opponentId, $owner->Id, $this->Id);
                $game->theah->queueEvent($transition);
                $game->gamestate->nextState("done");
                return;
            }
            $this->finalize($game, $owner);  // sets Used, resets stage
        }
    }
    $game->gamestate->nextState("done");
}
```

### Cross-player Reactions (opponent performs part of the resolution)

When a Reaction's effect requires the **opposing** player to make a choice (e.g. "they must sink two cards from their hand"), **do not** route through a dedicated GameState sub-state. Reactions can fire from any phase (Planning, High Drama, Dawn, Duels), and a sub-state mapped under one phase's `*_EVENTS` transitions table only works in that one phase.

Instead, queue a `createReactionTransitionEvent($opponentId, $owner->Id, $this->Id)` with the opponent's playerId. The framework makes them the active player in the `playerReaction` state, where the reaction's `getReactionButtonProperties` (driven by `$stage`) renders the appropriate hand-picker buttons for them. `playerReaction` exists alongside every events state, so this works phase-independently.

Why not `createTransitionEvent($opponentId, ...)` (the `_02025` "Tea and Cakes" pattern)? That works only when the reaction fires from a single, predictable events state (`_02025` only resolves during `PLANNING_PHASE_RESOLVE_SCHEMES_EVENTS`). For reactions with broad firing surfaces, the reaction-button pattern is the portable choice.

Reference: `_03006` (Premonition — scheme owner clicks Force Sink, then opponent gets buttons for each hand card to sink in `pick1`/`pick2`).

### Listening for "ability that targets a character"

If the trigger is "when your character is targeted by an opposing ability …", you need to react to any ability that `instanceof IAbilityThatTargetsCharacters`. There is no single event for this; abilities propagate via several effect events. Listen to the **full set**:

- `EventSorcererAbilityPlayed`, `EventRangedAbilityPlayed` (both expose `$targetId`/`$targetLocation` directly)
- `EventCardEngaged`, `EventCardEngarded` (target via `$cardId`)
- `EventCardMoving` (target via `$cardId`)
- `EventCharacterBeingWounded`, `EventCharacterBeingHealed` (target via `$characterId`)
- `EventChallengeIssued` (target via `$defenderId`)

Inside each branch, look up the source ability:

```php
private function sourceAbilityTargetsCharacters(Theah $theah, int $sourceId, string $abilityId): bool
{
    if ($abilityId === '') return false;

    $source = $theah->getCardById($sourceId);
    if ($source !== null) {
        $ability = $source->getAbilityById($abilityId);
        if ($ability instanceof IAbilityThatTargetsCharacters) return true;
    }

    // Fallback for BasicChallengeAction which fires with sourceId = 0.
    $action = $theah->getInPlayActionById($abilityId);
    return $action instanceof IAbilityThatTargetsCharacters;
}
```

Both the `getCardById->getAbilityById` AND `getInPlayActionById` lookups are needed — the basic challenge action fires with `sourceId = 0`, so the card lookup returns null and you need the action-by-id fallback. See `Reaction_01014` (Vittoria), `Reaction_01032` (Unyielding Loyalty), `Reaction_03006` for the full pattern.

Wrap the whole `handleEvent` body with an `if (! $this->isAvailable()) return;` near the top. The once-per-day reset handles "one ability fires multiple effect events" — the reaction only triggers on the first event; after the player resolves, `setUsed` blocks further events from the same ability.

### "When an opposing character is destroyed • …"

**"Opposing" is not "any enemy."** Helpers.md: different controller **and same location**. A gate of only `$destroyed->ControllerId != $owner->ControllerId` is wrong — it fires for destroys across the board.

For a **trait-prefixed** scheme Reaction with no named performer in the trigger (e.g. **"Duelist Reaction: When an opposing character is destroyed • Draw a card"**):

1. On `EventCharacterDestroyed` + `isAvailable()`.
2. Reject if `$destroyed->ControllerId == $owner->ControllerId`.
3. Require a controlled traited character **at `$destroyed->Location`** (`getCharactersAtLocation` + `hasTrait("Duelist")`). That is both the trait gate and the opposing-location rule.
4. Destroy-time Location is still readable during `handleEvent` (`runEventHubAfterCards = true`) — no need to capture location unless the resolve branch needs it later.
5. Buttons: Resolve/Draw + Pass. `setUsed` only on success. Surface destroyed name in `getReactionDescription` if useful.

**Regression:** First Blood Money draft gated "any Duelist in play anywhere" + any enemy destroy. Eddie corrected: opposing = same location as your Duelist.

Reference: `Reaction_04004`. Contrast friendly-destroy-at-city: `Reaction_03017`. Contrast "any opposing sent to Locker" with no same-location requirement when the printed text does not say opposing-at-location (re-read the card — `_03007` uses Locker, not "opposing" in the same sense).

### "Your performer's location" on a scheme

Schemes don't have a fixed performer like character actions do. When the printed text says "your performer's location" (e.g. Premonition's "your character at your performer's location"), interpret it as: **the scheme controller picks/identifies a character to act as the performer**, and that character's location is "your performer's location".

For a trait-prefixed reaction ("Strega Reaction" etc.), the performer must have the gating trait. Pattern:

```php
private function findStregaPerformerAtLocation(Theah $theah, int $controllerId, string $location): ?Character
{
    foreach ($theah->getCharactersAtLocation($location) as $character) {
        if ($character->ControllerId == $controllerId && $character->hasTrait("Strega")) {
            return $character;
        }
    }
    return null;
}
```

Capture the performer's id onto the reaction at trigger time (e.g. `$this->performerId = $performer->Id`) so `performReaction` can attribute events to that character. Reference: Cross-of-Martyrs audit (`2026-03-17-04`) — Eddie's correction: "the 'performer' is the character the player CHOOSES to perform the reaction."

### "If able" loop termination

When the effect demands N items from a finite pool ("sink two cards", "discard three", etc.), structure the loop so it terminates gracefully when the pool is exhausted — the rules implicitly read "if able". Pattern:

```php
private function advanceToNextPick(Game $game, Card $owner): bool
{
    $hand = $game->theah->getCardObjectsAtLocation(Game::LOCATION_HAND, $this->opponentId);
    if (count($hand) == 0) return false;          // pool exhausted — finalize
    $this->stage = ($this->cardsSunk == 0) ? 'pick1' : 'pick2';
    $owner->IsUpdated = true;
    $game->theah->queueEvent(EventFactory::createReactionTransitionEvent(
        $this->opponentId, $owner->Id, $this->Id));
    return true;
}
```

Caller treats `false` as "finalize early" and skips remaining picks. Reference: `Reaction_03006::advanceToNextPick`.
