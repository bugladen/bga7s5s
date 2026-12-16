> Part of **create-character**. Open from [SKILL.md](SKILL.md) only when the shape table routes here — keep WHYs intact; do not summarize away regression traps.

## Pattern E — Techniques and Maneuvers

The Character lineage already brings `TechniqueTrait`. Add `IHasManeuvers` + `ManeuverTrait` for maneuvers. Implement under `cards/<expansion>/techniques/` or `cards/<expansion>/maneuvers/`. The base `create-city-character` skill has the general shape; the notes below are duel-specific patterns that come up often.

### Maneuver left-of-• costs + Vissenta (REQUIRED)

Any new **Maneuver** with a printed cost left of `•` must put that gate in `meetsActivationCosts` and end availability with `activationCostsMetOrWaivable` — same as Risk Maneuvers. Heading trait / Gambling gates stay in `isAvailableToPlayer` and are **not** waived. WHY: Vissenta (`Reaction_05Cooper41`) ignores activation costs; hard-coding Bullet-If only in `isAvailableToPlayer` greys the Maneuver so the Reaction never offers.

Canonical: `Maneuver_02059`. Full discipline (split heading vs cost, wound-other skip when waived): **create-risk Pattern C** "Vissenta / left-of-• activation costs" and create-risk checklist **21c**.

### Explicit `setUsed(true)` in the effect handler

The base `Technique` class auto-fires `$this->setUsed($theah, true)` on `EventTechniqueActivated`, so a properly-activated technique gets marked used without explicit code. But the convention in non-trivial techniques (`Technique_01093`, `Technique_03025a`, `Technique_03025b`) is to also call it explicitly in the technique's own effect handler — either on `EventDuelCalculateTechniqueValues` (stat modifiers) or on `EventResolveTechnique` (state-transition effects):

```php
if ($event instanceof EventDuelCalculateTechniqueValues && $event->techniqueId == $this->Id) {
    // ... apply the modifier
    $this->setUsed($event->theah, true);   // explicit; idempotent vs the auto path
}
```

It's idempotent vs the base class's auto-call, but cheap insurance against edge paths where the activation event might not have fired (copied techniques, cancellation/re-issue flows). Base `Technique::handleEvent` already resets `Used` on `EventDuelEnd` (because `ResetOnDuelEnd = true` by default), so the explicit `setUsed(true)` doesn't leak across duels.

### In-duel availability gate

Most Character techniques are duel-only — they're activated during a duel round by the actor. Gate `isAvailableToPlayer`:

```php
public function isAvailableToPlayer(int $playerId, Theah $theah): bool
{
    if (! parent::isAvailableToPlayer($playerId, $theah)) return false;
    if (! $theah->game->globals->get(Game::IN_DUEL, false)) return false;

    $owner = $this->getOwningCharacter($theah);
    $actor = $theah->getDuelRoundActor();
    if ($actor === null || $actor->Id !== $owner->Id) return false;

    // ... card-specific preconditions (adversary state, equipped weapons, etc.)
    return true;
}
```

**"Adversary" in printed Technique text — when `IN_DUEL` is required:**

Printed Technique lines use **cost • effect** (the bullet / "dot"). "Adversary" does **not** always force an explicit `IN_DUEL` availability gate:

| Where "adversary" appears | Gate `IN_DUEL`? | Why |
|---|---|---|
| **Cost / condition before the •** (or equivalent "If …," preface) — e.g. "If the adversary is wounded • …", "If the adversary is a Thug or Mercenary • …", "… has more [Stat] than the adversary • …" | **Yes** | Availability must read duel-opponent state; outside a duel there is no adversary. |
| **Effect only after the •** (or the whole line is an effect) — e.g. "Wound the adversary", "−1 Thrust to Adversary", "the Adversary discards a card" | **No** (not for that word alone) | The duel action menu already offers Techniques in-round; do not add `IN_DUEL` solely because the payoff names the adversary. |

**Always** gate `IN_DUEL` for **Gambling Technique** / **Gambling Maneuver** (with `DUEL_GAMBLED`) — see "Gambling Technique gate" below. Independent of whether the printed line mentions adversary.

WHY the adversary split: agents previously over-applied "any Technique that says adversary ⇒ `IN_DUEL`". Cost-side checks need the duel global; effect-side wording does not invent a new availability predicate. Challenge-context Techniques (`Technique_03013` shape) remain their own dual-dispatcher case — do not treat "adversary in the effect" as a reason to hide them outside duels.

References (cost-side adversary → must gate): `Technique_03002`, `Technique_02023`, `Technique_03018`, `Technique_02021`, `Technique_01039`, `Technique_01066`. Contrast effect-only: `Technique_01193`, `Technique_01204`, `Technique_01093`.

Helpers worth knowing:
- `$theah->getDuelRoundActor(): ?Character` — the participant whose turn it is this round.
- `$theah->getDuelRoundOpponent(): ?Character` — the other participant. Returns the *last-known* state when the opponent is in discard/locker (e.g., already destroyed).
- `$theah->getDuelChallengerId() / getDuelDefenderId() / getDuelOpponentId($actorId)` — id-only accessors.
- `Game::IN_DUEL` global — true between duel start and end.
- `Game::DUEL_GAMBLED` global — true after the actor locks in a combat card via gamble; cleared at end of round.

### Gambling Technique gate

"**Gambling Technique:** …" — **always** gate `Game::IN_DUEL` **and** `Game::DUEL_GAMBLED` (plus actor-is-owner). Gambling is a duel-round cost; `DUEL_GAMBLED` alone is not enough — always require an in-duel check first:

```php
if (! $theah->game->globals->get(Game::IN_DUEL, false)) return false;
if (! $theah->game->globals->get(Game::DUEL_GAMBLED, false)) return false;
```

WHY both: gambling only exists inside a duel round. WHY the `DUEL_GAMBLED` global (and not query `duel_round.gambled` directly): set in `FrameworkActionsTrait::actChooseGambleCard` when the gambled combat card is locked in, cleared in `stDoneRound`. Cheapest authoritative "has the actor gambled this round" for the hot `isAvailableToPlayer` path.

Reference: `Technique_03002` (Aja), `Technique_03052`, `Technique_03064`.

### Privately look at adversary's hand

For Yevgeni `_03052`: **"Gambling Technique: Look at your adversary's hand."**

Use the standard Gambling Technique availability gates: parent, `IN_DUEL`, `DUEL_GAMBLED`, and `getDuelRoundActor()->Id == owner.Id`. Also require a non-null adversary and a nonempty adversary hand so the menu does not offer a no-op.

On `EventResolveTechnique`, queue `createTransitionEvent($owner->ControllerId, $owner->Id, "NNNNN", $this->Id)` — the **owner remains active**, unlike an adversary-discard effect where the adversary becomes active. The state:

- uses `argsForStatePrivate()`; `getArgsFromTechnique` returns the adversary hand's card property arrays and opponent name only to the active owner;
- renders cards in `chooseList` with selection mode `0` (read-only);
- provides a Done button through `actFromCardPass` → `actFromTechniquePass` → `nextState()`;
- clears/hides `chooseList` in `OnLeavingState`.

**Look vs reveal is load-bearing.** Do not mirror `Technique_03043`: that card says Reveal, publicly logs card identities, and uses a multiple-active-player acknowledgement. "Look at" exposes identities only to the looking player; the public log may say that a look occurred, but must not name the cards.

Reference: `Technique_03052`; public-reveal contrast `Technique_03043`.

### Look / sink / reorder own Faction Deck (Technique)

For Benci `_04001`: **"Technique: Look at the top two cards of your deck. You may sink one or both and return the others in any order."**

Sibling shapes:
- **Action_04cd15** (Syrneth Puzzle Box) — High Drama City Action, same Faction Deck sink+reorder, public args.
- **Reaction_03052** — City Deck look/sink/reorder, private args.
- **Technique_01010** — look adversary deck, sink any, **no** reorder ("same order" / leave remainder in place).

**Availability:** `IN_DUEL` + actor-is-owner + `count(getCardsOnTopOfPlayerFactionDeck(controller, N)) > 0`. Empty deck → hide.

**On `EventResolveTechnique`:**
1. Snapshot top N property arrays into `Game::CHOSEN_CARD`.
2. Public notify that a look occurred (do **not** name the cards — Look ≠ Reveal).
3. `createTechniqueTransitionEvent($owner->ControllerId, $owner->Id, "NNNNN", $this->Id)` — HIGHEST_PRIORITY before other resolve noise.
4. `$this->setUsed($theah, true)`. Skip the transition if the snapshot is empty (deck emptied between availability and resolve).

**Sink step (`DUEL_CHOOSE_TECHNIQUE_NNNNN`):**
- State `getArgs()` → `argsForStatePrivate()`.
- `#[PossibleAction]` `actFromCardWithIds` + `actFromCardPass` (Pass = sink none → finishReplaceOrReorder). Do **not** use bare `actPass` — that skips reorder.
- Validate ids ⊆ snapshot; **immediately** `$deck->insertCardOnExtremePosition($id, $deckName, false)` per sink. WHY immediate: queued `createCardAddedToFactionDeckEvent` races `finishReplaceOrReorder`'s top inserts before EVENTS drains (04cd15 comment).
- Update `CHOSEN_CARD` to remaining; call finish helper.

**finishReplaceOrReorder:**
- 0 remaining → `nextState("done")` back to `DUEL_CHOOSE_TECHNIQUE_EVENTS`.
- 1 remaining → top-insert that card; `nextState("done")` (order forced).
- 2+ remaining → `nextState("reorder")` → `DUEL_CHOOSE_TECHNIQUE_NNNNN_2`.

**Reorder step:** validate complete permutation of remaining ids; top-insert in JS sort order (`onCardsSorted` — last selected ends on top); `nextState("cardsSorted")`.

**states.inc.php:** only `"NNNNN"` under `DUEL_CHOOSE_TECHNIQUE_EVENTS` — step 2 is reached via the sink state's own `"reorder"` transition, not `createTransitionEvent("NNNNN_2")`.

**JS (`OnEntering` / `OnUpdate` / `OnLeaving`.<expansion>):**
- Sink: chooseList `setSelectionMode(2)`, Sink Selected → `onMultipleChooseListCardsConfirmed`, Pass → `actFromCardPass`. Private path: `args.args._private.args.cards`.
- Reorder: same chooseList, Confirm → `onCardsSorted()`.

**CRITICAL — `EventHandlers.js` `onChooseCardClicked`:** without an entry, the default branch only enables Confirm when **exactly one** card is selected, and **never** calls `addSortTagToCard` — so multi-sink Confirm stays broken and reorder number chips never appear. Wire:

```js
'duelChooseTechnique_NNNNN': () => {
    // multi-select sink — enable when length > 0
},
'duelChooseTechnique_NNNNN_2': () => {
    this.addSortTagToCard(item_id);
    // enable Confirm when all items selected (ordered)
},
```

Mirror `highDramaPhase04cd15` / `highDramaPhase04cd15_2` / `duskPhaseBegin03052_2`.

**"same order" vs "any order":** if the text says return others in the **same** order, omit the reorder state and only sink (01010). If **any** order, include the reorder step (04001 / 04cd15).

Reference: `Technique_04001`, `Action_04cd15`, `Reaction_03052`, sink-only `Technique_01010`.

### −N Thrust / Riposte cost ("combat card must have at least N")

Parenthetical "(Your combat card must have at least N [Thrust].)" is the printed clarification of a −N technique cost. Gate `isAvailableToPlayer` with `$theah->getCurrentRoundThrust() < N` (or `getCurrentRoundRiposte()` for Riposte costs). Apply the reduction on `EventDuelCalculateTechniqueValues`: `$event->thrust -= N` plus an explanation string.

WHY `getCurrentRoundThrust()` (sum of combat + maneuver + technique columns for the round) rather than reading `$combatCard->Thrust` alone: mirrors `Technique_01050` / `Technique_01093` and accounts for already-committed round modifiers. At technique-pick time `combat_thrust` is already written.

References: `Technique_01050` (−1 Thrust), `Technique_03039` (−2 Thrust), `Technique_01093` (−1 Riposte).

### Adversary discards a card (Technique)

On `EventResolveTechnique`, if the adversary's hand is nonempty, queue `createTransitionEvent($adversary->ControllerId, $owner->Id, "NNNNN", $this->Id)` — **active player becomes the adversary**. State class `State_duelChooseTechnique_NNNNN` (`521` + cardId) under `States/<expansion>/`; constant in `States.php`; `"NNNNN"` entry in `DUEL_CHOOSE_TECHNIQUE_EVENTS.transitions` (not the High Drama map).

`actFromTechniqueWithId`: validate card exists, active player controls it, `Location == LOCATION_HAND`; queue `createCardDiscardedFromHandEvent(..., $asEffect = true)`; `nextState()`. Empty hand → skip the picker entirely (no Pass needed — nothing to discard).

JS (adversary is active, so their `factionHand` is the picker):
- `OnEnteringState.<expansion>.js` — `factionHand.setSelectionMode('single')`
- `OnUpdateActionButtons.<expansion>.js` — Confirm → `onCardDiscarded()` (disabled until selection)
- `OnLeavingState.<expansion>.js` — `setSelectionMode('none')`
- **`EventHandlers.js`** — add the state name to the factionHand click map so Confirm enables on selection (easy to miss; without it the button stays disabled)

Reference: `Technique_01093` Maya (canonical), `Technique_03039` Íñigo (same picker + follow-on effects).

### Discard a card • +N Parry; adversary discards at random

Printed: **`<b>Technique:</b> Discard a card • +1 [Parry]. The adversary discards a card at random.`** (`Technique_05Serenissima`).

Compose three pieces — there is no single older exemplar:

1. **+N Parry** — subclass `Technique_PlusOneParry` (Calculate shared; duel-only parent).
2. **Actor discard cost (left of `•`)** — gate `IN_DUEL` + actor-is-owner + nonempty hand. On `EventResolveTechnique`: `createTechniqueTransitionEvent` (HIGHEST_PRIORITY) so the picker finishes before Calculate. `actFromTechniqueWithId`: validate hand ownership; `createCardDiscardedFromHandEvent(..., $asEffect = true)`.
3. **Adversary discards at random (effect)** — **no** adversary picker / no active-player swap. After own discard: `$hand = getCardObjectsAtLocation(HAND, adversary->ControllerId)`; if nonempty, `$picked = $hand[array_rand($hand)]` then discard as effect. **Guard empty** (`array_rand` on empty warns/fatals — `_01098`). Empty → skip (01093 skip shape).

**Not Covert** unless the keyword is printed (contrast `Technique_05Corncob`).

JS for **actor** hand discard: same `factionHand` + `onCardDiscarded` + EventHandlers map as 01093 (active player is the Technique owner, not the adversary).

Pre-commit: `extends Technique_PlusOneParry` matches `extends Technique` — keep `// EventTechniqueCanceled handler not needed`.

Reference: `Technique_05Serenissima`; adversary-chooses sibling `Technique_01093`; Covert +1 Parry `Technique_05Corncob`; random pick `_01098`.

### Post-discard hand-size En Garde + EndOfRound move Home

Composite follow-ons after adversary discard (`Technique_03039`):

1. **En Garde if adversary hand > yours** — printed "Then, if…" means **after** discard. In `actFromTechniqueWithId` the discard event is queued, not flushed — compare `(count(adversaryHand) - 1) > count(ownerHand)`. Empty-hand path (no picker) compares `0 > ownerHand` (never engardes). Queue `createCardEngardedEvent` when the inequality holds.
2. **Move Home at end of round** — set a private `$MoveHome = true` on `EventResolveTechnique` **unconditionally** (do not gate on the hand-size clause unless the text does). On `EventDuelEndOfRound`: clear flag; skip if discard/locker or already `LOCATION_PLAYER_HOME`; queue `createCardMovingEvent(..., LOCATION_PLAYER_HOME, $engage=false, ...)` when Engage is not printed (contrast `_01053`, which engages). Clear on `EventTechniqueCanceled` / leftover `EventDuelEnd`.

Split the −N Thrust onto `EventDuelCalculateTechniqueValues` and the interactive / deferred effects onto `EventResolveTechnique` — both fire when the technique is chosen (`FrameworkActionsTrait` queues Resolve then Calculate).

### Gain Lethal — in-duel vs city-challenge

There are two completely different "Gain Lethal" pipelines depending on context. Don't conflate them.

| Event | When it fires | Use case |
|---|---|---|
| `EventGenerateChallengeThreat` | City-action challenge resolution (no duel; single threat roll) | Techniques granting Lethal during a non-duel challenge. Set `$event->adversaryThreatIsLethal = true` directly on the event. |
| `EventDuelCalculateTechniqueValues` | Per-technique calculation phase during a duel round | Techniques granting Lethal during a duel. Queue `EventFactory::createGainLethalEvent($event->actorId, $event->theah)` — this internally creates a `ThreatModified` event that marks the adversary's threat lethal regardless of which side the actor is. |

```php
public function handleEvent(Event $event)
{
    parent::handleEvent($event);

    if ($event instanceof EventDuelCalculateTechniqueValues && $event->techniqueId == $this->Id)
    {
        $lethalEvent = EventFactory::createGainLethalEvent($event->actorId, $event->theah);
        $event->theah->queueEvent($lethalEvent);
    }
}
```

A technique can handle BOTH events if it's usable in both contexts (see `Technique_01049` and the generic `Technique_GainLethal` helper). A Gambling Technique is duel-only, so only `EventDuelCalculateTechniqueValues` matters — gambling is exclusively a duel-round mechanic.

`createGainLethalEvent($actorId, $theah)` reads as: "the actor's strike against the adversary is now lethal." The naming inside the produced event (`challengerThreatIsLethal` / `defenderThreatIsLethal`) describes whose threat is lethal — i.e., the threat dealt TO that role. The factory figures out the sign for you; just pass the actor's id.

References: `Technique_GainLethal` (generic two-pipeline helper), `Technique_01049` (in-duel + city-context), `Technique_03002` (Aja, in-duel only via Gambling Technique gate).

**Printed text is only "Technique: Gain Lethal."** Subclass `Technique_GainLethal` and do not copy the two handlers. Override `isAvailableToPlayer`: when `Game::IN_DUEL`, the duel actor must be the owner; when not in a duel, return the parent result so challenge threat still works. The generic's `isAvailableToPlayer` does not check the actor — without the override, asking Eleanor for techniques during someone else's round still lists Gain Lethal.

Pre-commit greps `extends Technique` with no word boundary, so `extends Technique_GainLethal` matches. Keep `// EventTechniqueCanceled handler not needed` even when you do not override `handleEvent`.

Prototype cards that must not add `clienttranslate`: the generic constructor sets `clienttranslate("Gain Lethal")`. Overwrite `$this->Name` with a plain string after `parent::__construct()`.

Stranahan `_02022` does `new Technique_GainLethal()` plus `setId("Technique_02022")` because that technique is also granted onto other Musketeers. Use that shape for a grant. Use the subclass when the technique is only hers and needs the actor gate.

No states / no JS. Reference: `Technique_05Sniper`.

### `EventDuelCalculateTechniqueValues` field shape

Unlike `EventDuelCalculateCombatCardStats` (which exposes `addRiposte`/`addParry`/`addThrust`/`removeRiposte`/etc. methods and respects `dashedX` flags), `EventDuelCalculateTechniqueValues` has plain int fields `$riposte`/`$parry`/`$thrust` you mutate directly:

```php
if ($event instanceof EventDuelCalculateTechniqueValues && $event->techniqueId == $this->Id)
{
    $event->parry  += 1;
    $event->thrust -= 1;
    $event->explanations[] = sprintf($event->theah->game->translate("%s: Technique [%s] adds +1 Parry."), $owner->getInjectCode(), $this->Name);
}
```

Reference: `Technique_01050` (–1 Thrust + wound), `Technique_03004` Elena (+1 Parry + wound). You can queue follow-on events (e.g., `createCharacterBeingWoundedEvent`, `createGainLethalEvent`) from inside the same calc handler — the queued events fire after the calc resolves.

### "If <owner>'s combat card is a <trait>" gate

For techniques gated on the actor's combat card having a particular trait (`_03004` Elena's "if combat card is a Sorcery"):

```php
$combatCards = $theah->getCombatCardsForCurrentRound();
foreach ($combatCards as $card)
{
    if ($card->ControllerId == $owner->ControllerId && $card->hasTrait("Sorcery"))
    {
        return true;
    }
}
return false;
```

`getCombatCardsForCurrentRound()` returns BOTH players' combat cards. Filter by `$card->ControllerId == $owner->ControllerId` to isolate the actor's own combat card. (Since the technique already gates on `actor->Id == owner->Id`, this is the actor's own combat card.) Cesca Scarpa's `Technique_02003` is similar but cares about *any* Sorcery played in the round, so it skips the ControllerId filter — match the card text literally.

**OR of traits** ("Flourish or Sorcery" — `_03050` Daichi): same loop; accept when either `hasTrait` matches:

```php
if ($card->ControllerId == $owner->ControllerId
    && ($card->hasTrait("Flourish") || $card->hasTrait("Sorcery")))
{
    return true;
}
```

Plain +N Riposte/Parry/Thrust after the gate still uses `EventDuelCalculateTechniqueValues` (`$event->riposte += N` etc.) — no state class/JS when there is no player choice. Reference: `Technique_03050` (+1 Riposte), `Technique_03004` (+1 Parry + wound).

### "If <Owner> is equipped with X **or** there is an X card in his dueling line" gate

For techniques gated on a trait being present on either the owner's attachments OR the owner's side of the dueling line (`_03014` Kaspar — "equipped with an Eisenfaust attachment or there is an Eisenfaust card in his dueling line"). Check BOTH sources, OR them, and gate `isAvailableToPlayer` on the OR:

```php
private function hasEisenfaust(Theah $theah, Character $owner): bool
{
    // Attachments: $owner->Attachments is an array of *ids*. Look each up.
    foreach ($owner->Attachments as $attachmentId)
    {
        $attachment = $theah->getCardById($attachmentId);
        if ($attachment !== null && $attachment->hasTrait("Eisenfaust"))
        {
            return true;
        }
    }

    // Dueling line: per-player, keyed on the owner's ControllerId.
    $cards = $theah->getCardObjectsAtLocation(Game::LOCATION_DUELING_LINE, $owner->ControllerId);
    foreach ($cards as $card)
    {
        if ($card->hasTrait("Eisenfaust"))
        {
            return true;
        }
    }
    return false;
}
```

WHY `getCardObjectsAtLocation(LOCATION_DUELING_LINE, $owner->ControllerId)` is safe inside an `IN_DUEL` gate: the dueling line is per-player and accumulates combat cards over the duel's rounds; outside a duel it's empty (the line is cleared at duel end). With the standard `isAvailableToPlayer` gate on `IN_DUEL` + `actor == owner`, the cards returned are the owner's combat cards from this duel's prior rounds (plus the current round once a combat card has been picked). If the card text said "his dueling line *this round*" you'd switch to `getCombatCardsForCurrentRound()` filtered by controller; "his dueling line" without qualifier means the cumulative line.

WHY iterate `$owner->Attachments` by id rather than calling `hasWeaponEquipped` / similar helper: there's no `hasAttachmentWithTrait($trait)` helper on `Character`. The id-list-then-`getCardById` pattern is the one in use across the codebase (e.g. `Maneuver_01054`'s `if ($attachment && $attachment->hasTrait("Eisenfaust"))`). Don't roll a new helper — match the existing shape.

### Wound-as-cost: queue the wound event at `EventResolveTechnique` BEFORE the transition

For techniques whose printed cost is "Wound <Owner> • <effect>" (Daniella Dietrich `_03013`), the wound is part of the cost — paid before the effect resolves. The natural place is the `EventResolveTechnique` handler, where you queue BOTH the wound event and the technique-transition event, in that order:

```php
if ($event instanceof EventResolveTechnique && $event->techniqueId == $this->Id)
{
    $owner = $this->getOwningCharacter($event->theah);

    // Pay the cost: wound the owner. Cost-before-effect per the "Wound X •" split.
    $woundedEvent = EventFactory::createCharacterBeingWoundedEvent(
        $owner->Id, $owner->Id, 1, $owner->getInjectCode(), $this->Id
    );
    $event->theah->queueEvent($woundedEvent);

    // Effect: transition into the target-picker state.
    $transition = EventFactory::createTechniqueTransitionEvent(
        $owner->ControllerId, $owner->Id, "NNNNN", $this->Id
    );
    $event->theah->queueEvent($transition);
}
```

WHY at resolve-time and not inside `actFromTechniqueWithId`: by the time the player picks a swap target in `actFromTechniqueWithId`, the cost has already been paid — the wound fired earlier when `EventResolveTechnique` flushed. Putting the wound in the act handler would invert the cost/effect order printed on the card and let a player back out of the cost by declining the picker. Queue at resolve and the wound is committed regardless of whether the player completes the effect.

The wound-event factory signature mirrors `Technique_01063`'s use: `($characterId, $sourceCharacterId, $wounds, $sourceDescription, $techniqueId)`.

### Wound chosen ally • +N duel stat — "Wound your \<Trait\> / other character at this location • +N[Riposte]"

For CAD Vissenta `_05Cooper`: **"Technique: Wound your Red Hand at this location • +2[Riposte]."** Sibling: Red Scepter `Technique_02006` ("Wound your other character … • +1 Parry" + engage attachment).

**This is NOT Daniella wound-before-transition.** Daniella wounds a **fixed** character (Owner) before the effect picker. When the wound **target is chosen**, wound must happen in `actFromTechniqueWithId` after the pick — otherwise there is no valid target at Resolve time.

**Availability:** `IN_DUEL` + `getDuelRoundActor()->Id == owner.Id` + ≥1 eligible controlled character at Owner's location. Eligibility = printed filter (`hasTrait("Red Hand")`, or `Id != actor` when text says "other"). No "other" / no "target" → Owner is legal if she matches the trait.

**Resolve:** `createTechniqueTransitionEvent(..., "NNNNN", …)` only — HIGHEST_PRIORITY so the picker finishes before `EventDuelCalculateTechniqueValues`.

**Picker state:** `DUEL_CHOOSE_TECHNIQUE_NNNNN` — highlight `ids` + Confirm (`onChooseInPlayCardConfirmed`). Wire cad/tac/`_7s5s` JS enter / buttons / leave like `02006`.

**`actFromTechniqueWithId`:** validate controller + location + trait → `createCharacterBeingWoundedEvent($chosen->Id, $owner->Id, 1, $owner->getInjectCode(), $this->Id)` → `nextState()`. Apply engage only if Engage is printed (02006).

**Calculate:** `$event->riposte += N` (or parry/thrust) + explanation + optional explicit `setUsed`.

Reference: `Technique_05Cooper` (+2 Riposte / Red Hand); engage+other sibling `Technique_02006`; fixed-self wound-before-picker contrast `Technique_03013`. **Move-wound variant** (heal Owner then wound destination): `Technique_05Cooper41` — next section.

### Move a wound from Owner to Trait • +N duel stat

For CAD Vissenta v4.1 `_05Cooper41`: **"Technique: Move a wound from Vissenta to your Red Hand at this location • +1[Riposte]."**

Same picker / `createTechniqueTransitionEvent` / Calculate shape as wound-chosen-ally, but:

**Availability:** also require `$owner->Wounds > 0`. Destination list excludes Owner (source is fixed as Owner — self-to-self is nonsense). Trait filter with `hasTrait(..., $owner)` for Patricia fiction.

**`actFromTechniqueWithId`:** validate → notify → `createCharacterBeingHealedEvent($owner->Id, …)` then `createCharacterBeingWoundedEvent($chosen->Id, …)` (Action_02010 / Cesca 03001 move recipe). Re-check `$owner->Wounds > 0` at act time. Friendly destination — no `CharacterTargeted` / `canBeWoundedByOpponentAbilities` (those are opposing-target gates).

**Calculate:** `$event->riposte += 1` (or printed N).

Reference: `Technique_05Cooper41`; move-wound Action siblings `Action_02010` / `Action_03001`; wound-only picker sibling `Technique_02006` / `Technique_05Cooper`.

### Swap mechanics inline in `actFromTechniqueWithId` — challenge vs duel context

For "swap <Owner> with another character" techniques (Daniella Dietrich `_03013` — Wound + swap with Hunter/Zealot at this location), don't defer the swap to event handlers. Do it inline in `actFromTechniqueWithId` so the player's commit unambiguously commits the swap. Branch on the state to handle the challenge-time and duel-time contexts differently:

```php
public function actFromTechniqueWithId(Game $game, int $state, string $stateName, int $id): void
{
    parent::actFromTechniqueWithId($game, $state, $stateName, $id);

    if ($state == States::HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_NNNNN
        || $state == States::DUEL_CHOOSE_TECHNIQUE_NNNNN)
    {
        // ... target validation, notification ...

        $this->swapId = $target->Id;

        if ($state == States::HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_NNNNN)
        {
            // Challenge context: duel not yet built. Redirect CHOSEN_PERFORMER
            // and move DUEL_CHALLENGER condition so the new challenger is the
            // one who actually enters the duel.
            $game->globals->set(Game::CHOSEN_PERFORMER, $target->Id);
            $owner->removeCondition(Game::DUEL_CHALLENGER);
            $target->addCondition(Game::DUEL_CHALLENGER);
            $owner->IsUpdated = true;
            $target->IsUpdated = true;
            $game->updateCardObjectInDb($owner);
            $game->updateCardObjectInDb($target);

            $challengerSwappedEvent = EventFactory::createChallengerSwappedEvent(
                $owner->ControllerId, $owner->Id, $target->Id
            );
            $game->theah->queueEvent($challengerSwappedEvent);
        }
        else  // DUEL_CHOOSE_TECHNIQUE_NNNNN — already inside a duel
        {
            // Duel context: rewrite the duel's stored participant list so the
            // target takes Daniella's seat for the rest of the duel.
            $duelId = $game->globals->get(Game::DUEL_ID);
            $round  = $game->globals->get(Game::DUEL_ROUND);
            $game->theah->swapParticipantsInDuel($duelId, $round, $owner->Id, $target->Id);
            $game->updateCardObjectInDb($owner);
            $game->updateCardObjectInDb($target);
        }

        $game->gamestate->nextState();
    }
}
```

Keep ONE thing in `handleEvent` — the `EventGenerateChallengeThreat` `actorId` redirect. That mutation can only happen at event-fire time:

```php
if ($event instanceof EventGenerateChallengeThreat
    && $event->techniqueId == $this->Id
    && $this->swapId != 0)
{
    // WHY: the event is in flight when threat is being calculated. Character
    // ::handleEvent (which adds the actor's stat to adversaryThreat when
    // actorId matches) and the EventHub threat notification both key on
    // $event->actorId. Without the redirect they still reference the original
    // challenger, even though DUEL_CHALLENGER condition has already moved.
    $event->actorId = $this->swapId;
}
```

WHY split the work this way (vs. mirroring Bastien's all-in-events approach in `Technique_01063Swap`): Bastien defers the condition swap into `EventGenerateChallengeThreat` (with a `CHALLENGE_ACCEPTED` guard) so the swap doesn't fire if the challenge is rejected. That's a stricter, more conservative shape. The in-`actFromTechniqueWithId` shape is cleaner to read and matches the user's preference (see project history), but if your card text says the swap is *conditional on the challenge being accepted*, prefer Bastien's pattern instead so a rejection doesn't leave a stuck DUEL_CHALLENGER condition on a character that never enters a duel.

### Destroy Owner's attachment for +N Thrust

Printed shape (Tomas `_04013`): **"Technique: Destroy an attachment equipped to Tomas • +2[Thrust]."**

Sibling shapes:
- **`Technique_DestroyPlusOneThrust`** (Improvised Weapon `_01155`) — destroy **self** (the attachment that owns the Technique) on Calculate; no picker.
- **`Technique_02026b`** — destroy **adversary's** engaged attachment via picker; no thrust bonus.
- **`Technique_02011`** — engage own attachment via the same button-list picker UX.

**Availability:** `IN_DUEL` + `getDuelRoundActor()->Id == owner.Id` + ≥1 non-`FakeAttachment` in `$owner->Attachments`.

**Resolve → picker → Calculate:**

1. On `EventResolveTechnique`: `createTechniqueTransitionEvent(..., "NNNNN", ...)` (HIGHEST_PRIORITY so the picker runs before Calculate).
2. State `DUEL_CHOOSE_TECHNIQUE_NNNNN` (`521` + cardId): args list `{id, name}` for destroyable attachments; JS one button per attachment (`actFromCardWithId`) — mirror `duelChooseTechnique_02011` / `02026b`. No OnEntering highlight needed.
3. In `actFromTechniqueWithId`: validate id ∈ `$owner->Attachments` and not Fake; then destroy recipe:
   - `createAttachmentUnequippedEvent` → `eventCheck` → queue
   - CityAttachment → `createCardAddedToCityDiscardPileEvent(..., $asEffect = true)`
   - else → `createCardDiscardedFromPlayEvent(..., $asEffect = true)`
4. On `EventDuelCalculateTechniqueValues`: `$event->thrust += N` + explanation. Also handle `EventGenerateChallengeThreat` (`adversaryThreat += N`) like `Technique_PlusTwoThrust` for challenge-time activation.

**Card class wiring:** `Character` already `implements IHasTechniques` + `use TechniqueTrait`. Set `$this->Techniques = [new Technique_NNNNN()]` only — do **not** re-declare the interface/trait on the Character subclass (contrast `IHasReactions` / `ReactionTrait`, which Characters do **not** inherit).

**Interaction note:** if the Owner also has a "would be discarded → salvage" City Reaction (Tomas), the Technique's discard can immediately offer that Reaction the same day if unused — intentional when both are printed; do not special-case suppress.

Reference: `Technique_04013`; picker UX `Technique_02011` / `Technique_02026b`; self-destroy `Technique_DestroyPlusOneThrust`; thrust helper `Technique_PlusTwoThrust`.

### Optional engage Artifact for upgraded Parry ("+1 Parry. You may engage an Artifact … for +2 instead.")

For text like Ekaterina's Technique (`Technique_03049`): a base stat bonus that can be upgraded by engaging an equipped Artifact. Sibling: Katain `Technique_02011` is **mandatory** engage of a Ranged Weapon for +1 Parry (availability requires the attachment; no base option).

**Availability:** `IN_DUEL` + actor-is-owner only. Do **not** require an Artifact for the Technique to appear — the printed base (+1) is always legal.

**Resolve → optional choice → Calculate:**

```php
// EventResolveTechnique:
$artifacts = /* unengaged Artifact attachments on owner (skip FakeAttachment) */;
if (count($artifacts) == 0) {
    $this->ParryBonus = 1;   // no Artifact option — lock base
} else {
    // HIGHEST_PRIORITY so the choice runs before EventDuelCalculateTechniqueValues
    $event->theah->queueEvent(EventFactory::createTechniqueTransitionEvent(
        $owner->ControllerId, $owner->Id, "NNNNN", $this->Id
    ));
}

// EventDuelCalculateTechniqueValues:
if ($this->ParryBonus > 0) {
    $event->parry += $this->ParryBonus;
    // explanations + setUsed
}
$this->ParryBonus = 0;

// EventTechniqueCanceled: clear ParryBonus
```

**Choice state** (`DUEL_CHOOSE_TECHNIQUE_NNNNN`, id `521` + cardId):

- `getArgsFromTechnique` → `attachments` list `{id, name}` (unengaged Artifacts only).
- `actFromTechniqueWithId`: `id == 0` → `$ParryBonus = 1`; else validate Artifact equipped/unengaged → `createCardEngagedEvent` → `$ParryBonus = 2`.
- JS (`OnUpdateActionButtons.<expansion>.js`): `+1 Parry` button via `actFromCardWithId({ id: 0 })` + one button per `args.args.attachments` (same nest as Katain / Damya). Attachment button label can be just the name — state `descriptionMyTurn` carries the +2 meaning.

WHY `createTechniqueTransitionEvent` (not plain `createTransitionEvent`): HIGHEST_PRIORITY so the picker interrupts before Calculate when both are queued from Resolve. WHY skip the state when no Artifact: avoids a useless single-button prompt.

Reference: `Technique_03049` (optional), `Technique_02011` (mandatory engage-only).

### Engage named character's attachment and copy a Technique (third-party / granted)

For text like Yepikhodov's granted Technique (`Technique_03051`): **"Engage Yepikhodov's attachment • Copy the effects of a Technique on that attachment."** Sibling for the *copy resolve* half: Dame of Swords `Technique_02055` (copies from the **actor's** participant/attachments). Sibling for *mandatory engage-attachment*: Katain `Technique_02011`.

**Who owns the Technique:** the **ally who was granted it** (Jean-style aura). Availability: `IN_DUEL` + `getDuelRoundActor()->Id === getOwningCharacter()->Id` + named aura source at the same location with ≥1 unengaged non-Fake attachment that has copyable techniques.

**Finding the named character from the Technique class — avoid circular require:**

```php
// BAD: use Bga\...\cards\faf\_03051;  // Technique imports card; card grants Technique → circular
// GOOD: identify by ExpansionName + CardNumber (or Image), not instanceof
if ($character->ExpansionName === 'faf' && $character->CardNumber === 51) …
```

**Listing source techniques — do NOT use `isAvailableToPlayer`:**

Dame (`02055`) filters with `$t->isAvailableToPlayer($playerId, $theah)` because the actor **is** the participant those techniques belong to. Here the duel actor is the *ally*; techniques on Yepikhodov's attachments gate on actor==Yepikhodov and would **always** fail. List every non-temporary technique on his unengaged attachments (skip `ClassId === 'Technique_NNNNN'` self and `IsTemporaryCopy`).

**Resolve → picker → Engage + copy (Dame clone recipe):**

```php
// EventResolveTechnique → createTechniqueTransitionEvent(..., "NNNNN", $this->Id)

// actFromTechniqueWithIds:
$attachment = $technique->getOwningAttachment($game->theah);
// validate: unengaged, non-fake, equipped to the named character
$game->theah->queueEvent(EventFactory::createCardEngagedEvent(
    $actor->ControllerId, $attachment->Id, $owner->Id, $this->Id
));

$copy = clone $technique;
$copy->setOwnerId($actor->Id);
$copy->Id = $actor->Id . "_copy_" . $copy->ClassId;
$copy->IsTemporaryCopy = true;
$copy->Used = false;
$actor->addTechnique($copy, $game, $notify = false);

$game->globals->set(Game::CHOSEN_TECHNIQUE, $copy->Id);
$game->globals->set(Game::CHOSEN_TECHNIQUE_IS_MAIN, false);
$game->globals->set(Game::TRANSITION_INTERNAL_ID, $copy->Id);

// activate (copied=true) → resolve → calculate — same order as Technique_02055
$game->gamestate->nextState("cardChosen");
```

**JS:** `duelChooseTechnique_NNNNN` buttons from `args.args.techniques` via `actFromCardWithIds` + `JSON.stringify([technique.id])` — same nest as Dame `02055`.

WHY Engage before clone: printed cost is Engage the attachment; the copy then resolves as the actor. Temporary copies are cleaned on `EventDuelNewRound` / `EventDuelEnd` by base `Technique::handleEvent`.

Reference: `Technique_03051`, `Technique_02055` (copy pipeline), `Technique_02011` (engage-attachment cost without copy).

### Copy a Technique on your other Trait (not attachments)

For Aimée `_04021`: **"Technique: Copy the effects of a Technique on your other Musketeer at this location. (Not one of their attachments.)"**

Same Dame **clone / activate / resolve / calc** half as `Technique_03051` / `Technique_02055`, with three differences:

| Axis | Yepikhodov `03051` | Aimée `04021a` |
|---|---|---|
| Who owns the Technique | Ally granted the Technique (aura) | Owner herself (`actor == owner`) |
| Source techniques | On named character's **attachments** | On other controlled **Trait characters** at location via `$character->getTechniques()` |
| Engage cost | Engage the attachment (printed) | **None** unless Engage is printed |

**Availability:** `IN_DUEL` + actor-is-owner + `count(getAvailableTechniques) > 0`.

**Listing — do NOT use `isAvailableToPlayer`:** source techniques gate on actor == that Musketeer; Aimée is the actor. Skip `ClassId === 'Technique_NNNNNa'` self and `IsTemporaryCopy`. ControllerId filter handles shared `LOCATION_PLAYER_HOME`.

**Parenthetical "Not one of their attachments":** never walk `$character->Attachments`. On pick, belt-and-suspenders reject `getOwningAttachment($theah) !== null`.

**Resolve → picker → clone (no Engage):**

```php
// EventResolveTechnique → createTechniqueTransitionEvent(..., "NNNNN", $this->Id)
// actFromTechniqueWithIds: validate ⊆ getAvailableTechniques, then Dame clone recipe
// WITHOUT createCardEngagedEvent unless Engage is printed
$game->gamestate->nextState("cardChosen");
```

**Wiring:** `DUEL_CHOOSE_TECHNIQUE_NNNNN` (id `521` + cardId); `"NNNNN"` under `DUEL_CHOOSE_TECHNIQUE_EVENTS`; JS `OnUpdateActionButtons.<expansion>.js` technique buttons via `actFromCardWithIds` + `JSON.stringify([technique.id])` — no OnEntering needed (button-only like `03051` / `04013`).

Reference: `Technique_04021a`; attachment-copy sibling `Technique_03051`; copy pipeline `Technique_02055`.

### En Garde Technique +N Thrust (or Riposte / Parry)

Printed: **`<b>En Garde Technique:</b> +1[Thrust]`** (Aimée `_04021`).

- Prefer **subclassing** the matching generic (`Technique_PlusOneThrust` / `Technique_PlusOneRiposte` / …) so duel Calculate **and** challenge `EventGenerateChallengeThreat` stay shared.
- **En Garde = `!$owner->Engaged` precondition** — same as En Garde City Action / Reaction. Do **not** queue `createCardEngagedEvent` unless Engage is a printed cost.
- During `IN_DUEL`, also require `getDuelRoundActor()->Id === owner.Id` (03025a shape). Outside duel, leave the generic's challenge path available when En Garde.
- Pre-commit trap: the hook regex `extends\s+Technique` also matches `extends Technique_PlusOneThrust`. Keep `// EventTechniqueCanceled handler not needed` (override `handleEvent` → `parent::handleEvent` + comment if the parent generic has none).

Contrast plain **`<b>Technique:</b> +1[Thrust]`** with no En Garde keyword → use the generic directly (`_01042` Terrell) without the Engaged gate.

Reference: `Technique_04021b`; generic `Technique_PlusOneThrust`; En Garde precondition siblings Tijani `_04cd29` / Desideria `Reaction_04003a`.

### Covert Technique +N Parry (or Thrust / Riposte)

Printed: **`<b>Covert Technique:</b> +1 [Parry].`** (`Technique_05Corncob`).

Same subclass-generic shape as En Garde Technique, but the keyword gate is **Covert**, not En Garde:

- Subclass `Technique_PlusOneParry` / `Technique_PlusOneThrust` / `Technique_PlusOneRiposte` so Calculate (and challenge Threat, when the generic has it) stay shared.
- **Covert = `cardInCity` + location uncontrolled** (`getCityLocation` + `!$cityLocation->isControlled()`). Reminder text may be omitted; "Covert Technique" is still a Covert ability.
- During `IN_DUEL`, also require `getDuelRoundActor()->Id === owner.Id`.
- **`Technique_PlusOneParry` is duel-only** — do **not** invent a challenge-threat Parry path. Keep the parent's duel-only availability; only add Covert + actor gates.
- Pre-commit: `extends Technique_PlusOneParry` matches `extends Technique` — keep `// EventTechniqueCanceled handler not needed` (override `handleEvent` → `parent::handleEvent` + comment if needed).

Contrast En Garde Technique (`Technique_04021b`): gate `!$Engaged` instead of uncontrolled. Do not copy En Garde's challenge-threat openness onto a Parry-only Covert Technique.

Reference: `Technique_05Corncob`; En Garde sibling `Technique_04021b`; generic `Technique_PlusOneParry`.

### +N stat with Lethal if Owner engaged (ready)

Printed: **`<b>Technique:</b> +1[Riposte]. If Andare is engaged, gain Lethal.`** (`_04031` Andare).

**Engaged vs En Garde — load-bearing:** printed "If \<Owner\> is **engaged**" means `$owner->Engaged === true` (character is ready / sideways). That is the **opposite** of En Garde (`!$Engaged`). Do not copy the En Garde Technique gate from `Technique_04021b`.

- Subclass the matching generic (`Technique_PlusOneRiposte`, `Technique_PlusOneThrust`, …) so the +N stat stays shared.
- Override `isAvailableToPlayer` for **actor-is-owner** when `IN_DUEL` — the `Technique_PlusOne*` generics only gate `IN_DUEL`, not actor identity.
- On `EventDuelCalculateTechniqueValues` when `$event->techniqueId == $this->Id`: if `$owner->Engaged`, queue `createGainLethalEvent($event->actorId, $theah)`. Duel-only → **no** `EventGenerateChallengeThreat` handler unless the technique is also meant to fire outside duels.
- Do **not** gate `isAvailableToPlayer` on `$owner->Engaged` — the base +N Riposte is always legal; Lethal is a resolve-time rider (like Axelle's en-garde adversary threat on `Reaction_04022`).
- Pre-commit: `extends Technique_PlusOneRiposte` matches `extends Technique` — keep `// EventTechniqueCanceled handler not needed`.

Contrast: En Garde Technique requires `!$Engaged` at pick time (`Technique_04021b`). Engaged Lethal rider requires `Engaged` at calculate time (`Technique_04031`).

Reference: `Technique_04031`; En Garde opposite `Technique_04021b`; Lethal pipeline `Technique_03002` / `Technique_GainLethal`.

### +1 Thrust or +1 Parry choice

For **"Technique: +1[Thrust] or +1[Parry]"** (Iago `_04033`, Vissenta `_01013`):

1. On `EventResolveTechnique`: stash defaults (`$UseThrust = false`) and queue **`createTechniqueTransitionEvent($owner->ControllerId, $owner->Id, "NNNNN", $this->Id)`** — HIGHEST_PRIORITY so the picker runs **before** `EventDuelCalculateTechniqueValues` (Framework queues Resolve then Calculate).
2. State `DUEL_CHOOSE_TECHNIQUE_NNNNN` (id `521` + cardId): two buttons — `id: 0` = Parry, `id: 1` = Thrust (01013 convention).
3. `actFromTechniqueWithId`: set `$UseThrust = ($id == 1)`; `$owner->IsUpdated = true`; `nextState()`.
4. On Calculate when `$event->techniqueId == $this->Id`: `$event->thrust += 1` or `$event->parry += 1` + explanation.
5. Clear `$UseThrust` on `EventTechniqueCanceled` / `EventDuelEnd`.

**WHY not copy Vissenta's `createTransitionEvent` + `HIGH_PRIORITY`:** modern techniques that need a choice before Calculate use `createTechniqueTransitionEvent` (Ekaterina `03049`). Relying on HIGH_PRIORITY alone is fragile if other HIGHEST_PRIORITY events are queued.

**JS:** `OnUpdateActionButtons.<expansion>.js` only — button-only, no OnEntering/OnLeaving (same as `duelChooseTechnique_01013`). Zombie: `nextState()` leaves `$UseThrust` false → Parry default.

Wire `"NNNNN"` under `DUEL_CHOOSE_TECHNIQUE_EVENTS.transitions`.

**Challenge path:** Iago remains legal outside a duel (Thrust → `EventGenerateChallengeThreat`). Wire `HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_NNNNN` when the Technique can fire during challenge activation.

Reference: `Technique_04033` (canonical modern); older sibling `Technique_01013`; HIGHEST_PRIORITY sibling `Technique_03049`.

### +1 Thrust or +1 Riposte (adversary wounded)

For **"Technique: If the adversary is wounded • +1[Thrust] or +1[Riposte]"** (`Technique_05Bogeyman`):

Same `$UseThrust` / `createTechniqueTransitionEvent` / Calculate shape as Iago, with these load-bearing differences:

1. **Adversary before `•`** → duel-only availability: `IN_DUEL` + `getDuelRoundActor()->Id === owner.Id` + `getDuelRoundOpponent()->Wounds > 0` (Aja `Technique_03002` gate — not Gambling unless printed).
2. **`id: 0` = Riposte** (default / zombie), **`id: 1` = Thrust**. Calculate: `$event->riposte += 1` or `$event->thrust += 1`.
3. **Hide dashed Riposte** like Valeri CAD: state `getArgs` passes `riposteAvailable = !currentRoundCombatCardsHaveDashedRiposte()`; hide button in `OnUpdateActionButtons`; server-reject in `actFromTechniqueWithId`; zombie → `nextState()` when Riposte legal, else `actFromCardWithId('1')` for Thrust. Optional `${technique_choices}` in `descriptionMyTurn`.
4. **No challenge Resolve Technique state** — adversary-wounded cost makes the Technique unavailable during challenge activation. Do **not** copy Iago's `EventGenerateChallengeThreat` / `HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_*` wiring. Only `"NNNNN"` under `DUEL_CHOOSE_TECHNIQUE_EVENTS`.

WHY skip challenge wiring: Riposte needs Calculate; outside a duel there is no adversary to satisfy the cost. Offering a challenge-only Thrust path would invent legality the print does not grant.

Reference: `Technique_05Bogeyman`; Thrust/Parry sibling `Technique_04033`; adversary-wounded gate `Technique_03002`; dashed-Riposte hide `Technique_05DabneyUS01`.

### Three-way Parry / Riposte / Lethal choice (duel-only)

For **"Technique: +1[Parry], +1[Riposte], or gain Lethal"** (`Technique_05DabneyUS01` Valeri CAD):

1. On `EventResolveTechnique`: reset choice default + `createTechniqueTransitionEvent(..., "NNNNN", ...)` (HIGHEST_PRIORITY).
2. **Duel-only** (`isAvailableToPlayer` requires `IN_DUEL` + actor-is-owner). Parry/Riposte need Calculate; with no Thrust there is no challenge-useful choice (Lethal on challenge threat is a no-op at stat cap / RH).
3. State `DUEL_CHOOSE_TECHNIQUE_NNNNN` — Parry / Riposte / Lethal (Valeri ids: `0` Riposte, `1` Parry, `2` Lethal).
4. Apply on `EventDuelCalculateTechniqueValues` only (Parry / Riposte / `createGainLethalEvent`). No `EventGenerateChallengeThreat` handler.
5. Clear choice on `EventTechniqueCanceled` / `EventDuelEnd`.

**Dashed Parry / Riposte hide those options:**
- EventHub zeroes Technique Parry/Riposte when every combat card this round has `DashedParry` / `DashedRiposte`.
- Do not offer a no-op: `Theah::currentRoundCombatCardsHaveDashedParry()` / `…DashedRiposte()` (no combat cards → `false`, option still offered).
- Pass `parryAvailable` / `riposteAvailable` from state `getArgs`; hide buttons in `OnUpdateActionButtons`; server-reject in `actFromTechniqueWithId`; zombie → Parry then Lethal when Riposte dashed (default Choice is often Riposte).
- Optional: dynamic `${technique_choices}` in `descriptionMyTurn` via args + `i18n` (fixed `clienttranslate` strings per combo).

**Empty transition + Back:**
- An empty `""` transition may only exist if it is the **sole** transition from the state. If you add `"back"`, success must be a named key (`"done"`, …) and callers must `nextState("thatName")`.

Reference: `Technique_05DabneyUS01`; choice-picker sibling `Technique_04033`; EventHub dashed-Parry/Riposte strip.

### Deferred optional effect on adversary's next round

For **"At the start of the adversary's next round, you may add a threat to <Owner>"** (Iago `_04033` — often paired with the Thrust/Parry choice above):

1. On Resolve: set public `$PendingThreatChoice = true` (persist via `$owner->IsUpdated`).
2. On `EventDuelNewRound` when `$PendingThreatChoice` **and** `$event->actorId != $owner->Id` (adversary is the actor):
   - Skip/clear if `characterIsInDiscardOrLocker($owner)`.
   - **Clear the flag before queueing** so a re-fired NewRound does not double-prompt.
   - `createTechniqueTransitionEvent($owner->ControllerId, $owner->Id, "NNNNN", $this->Id)` — **same transition key** as the Thrust/Parry picker.
3. State `DUEL_NEW_ROUND_NNNNN` (id `510` + cardId; constant under `DUEL_NEW_ROUND_*`): Add Threat / Pass buttons.
4. `actFromTechniqueWithId` for that state: Add Threat → map Owner's Id to `[challengerThreat, defenderThreat]` deltas → `createThreatModifiedEvent` (Axelle `Reaction_04022` shape — text says "to Iago", not "your participant"). Pass → notify decline.
5. Clear `$PendingThreatChoice` on `EventTechniqueCanceled` / `EventDuelEnd`.

**Dispatcher-scoped transition key (Lorenzo `01090`):**

| Dispatcher | `"NNNNN"` routes to |
|---|---|
| `DUEL_CHOOSE_TECHNIQUE_EVENTS` | `DUEL_CHOOSE_TECHNIQUE_NNNNN` (Thrust/Parry) |
| `DUEL_NEW_ROUND_EVENTS` | `DUEL_NEW_ROUND_NNNNN` (optional threat) |

Both need entries in `states.inc.php`. Do **not** invent a second transition key (`"NNNNN_2"`) unless the NewRound step is reached from Technique EVENTS.

**JS:** `OnUpdateActionButtons` only for both states. Zombie on NewRound: `nextState()` = decline (flag already cleared on enter).

Reference: `Technique_04033`; NewRound deferred sibling `Technique_01090`; threat mapping `Reaction_04022`.

### Technique usable in BOTH challenge and duel contexts — two states, two routings, two state classes

A technique that fires in either a challenge-resolve flow or a duel round needs entries in BOTH dispatcher routes:

- **Challenge-time:** state ID `455` + 5-digit cardId (e.g. `HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_03013 = 45503013`). Routed from `HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_EVENTS`. State class: `State_highDramaChallengeActionResolveTechnique_NNNNN`.
- **Duel-time:** state ID `521` + 5-digit cardId (e.g. `DUEL_CHOOSE_TECHNIQUE_03013 = 52103013`). Routed from `DUEL_CHOOSE_TECHNIQUE_EVENTS`. State class: `State_duelChooseTechnique_NNNNN`.

Both states live under `modules/php/States/<expansion>/` and extend `GameState`. The technique's `createTechniqueTransitionEvent($controllerId, $ownerId, "NNNNN", $this->Id)` uses the SAME transition-name string (`"NNNNN"`) in both contexts — the dispatcher routes correctly because the lookup is per-dispatcher-state. Both routing maps need the entry:

```php
// states.inc.php — HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_EVENTS.transitions
"NNNNN" => States::HIGH_DRAMA_CHALLENGE_ACTION_RESOLVE_TECHNIQUE_NNNNN,

// states.inc.php — DUEL_CHOOSE_TECHNIQUE_EVENTS.transitions
"NNNNN" => States::DUEL_CHOOSE_TECHNIQUE_NNNNN,
```

Both state classes use the default-`""` transition back to their dispatcher EVENTS state (**only when `""` is the sole exit** — see empty-transition rule / checklist item 13), and both expose `actFromCardWithId` as their `#[PossibleAction]`. Their `getArgsFromTechnique`/`actFromTechniqueWithId` can share a single `if ($state == HIGH_DRAMA... || $state == DUEL_CHOOSE...)` branch when args/act validation match — **challenge vs duel button sets may still diverge** (e.g. Thrust-only on challenge when Thrust is among the choices — Iago `04033`; Valeri `05DabneyUS01` is duel-only after Parry replaced Thrust).

JS handlers live in `modules/js/{OnEnteringState,OnUpdateActionButtons,OnLeavingState}.<expansion>.js`. Button-only choice states often need **only** `OnUpdateActionButtons` (Iago / Valeri). Swap/picker states that highlight characters need all three files — mirror `_01063` Bastien. The `_01063` versions live in the `*.7s5s.js` files; faf/bas/cad cards' versions live in `*.faf.js` / `*.bas.js` / `*.cad.js`.

WHY `actFromCardWithId` and not `actFromTechniqueWithId` as the `#[PossibleAction]`: the GameState framework's `actFromCardWithId` delegates into `Game::actFromCardWithId`, which the technique framework routes back to the technique's own `actFromTechniqueWithId` via the per-state dispatch in `StatesTrait`. Don't expose `actFromTechniqueWithId` directly as the `#[PossibleAction]` — mirror the existing `_01063` state classes.

### Disambiguating same-name characters in state descriptions

Some characters share a name across expansions (e.g., `_01036` "Daniella Dietrich" and `_03013` "Daniella Dietrich, Witch / Hunter"). The state's `descriptionMyTurn` is the only place this is user-visible; disambiguate by appending the `Title` in parens **only when needed**:

```php
descriptionMyTurn: clienttranslate('Daniella Dietrich (Witch, Hunter)')
                   . clienttranslate(': Wound and Swap with a Hunter or Zealot: ${you} must choose a Hunter or Zealot:'),
```

Default: use the character **Name alone** (no Title) — CAD Valeri and most unique Leaders. Append Title only when another in-game card shares the same Name.

The state classes' `name` field (used by JS) doesn't need disambiguation because state IDs already differ — `_01036`'s state is `duelChooseTechnique_01036`, `_03013`'s is `duelChooseTechnique_03013`.

### Put self into play from the dueling line (Duelist Maneuver on a Brute / Character)

For Stefano `_05Coleman`: **`<b>Duelist Maneuver:</b> Put Stefano into play at this location.`**

The Maneuver lives on the **character** itself (`IHasManeuvers` + `ManeuverTrait`), not on a Risk. Flow: play Stefano from hand as the combat card → he sits on `LOCATION_DUELING_LINE` → a Duelist actor activates the Maneuver → resolve musters him at the duel location.

```php
public function isAvailableToPlayer(int $playerId, Theah $theah): bool
{
    if (! parent::isAvailableToPlayer($playerId, $theah)) return false;
    if (! $theah->game->globals->get(Game::IN_DUEL, false)) return false;

    $actor = $theah->getDuelRoundActor();
    $owner = $this->getOwningCard($theah);
    // WHY queryCard: Patricia/Uwe fiction only when the ability identifies itself.
    if ($actor === null || ! $actor->hasTrait("Duelist", $owner)) return false;

    $owner = $this->getOwningCard($theah);
    return $owner !== null && $owner->Location == Game::LOCATION_DUELING_LINE;
}

// EventResolveManeuver:
$musterEvent = EventFactory::createCharacterMusteredEvent(
    $owner->ControllerId, $owner->Id, $actor->Location
);
```

WHY `actor->Location` for "this location": during a duel that is the shared duel site. WHY muster from dueling line not hand: combat-card play already moved him; the printed hand→play ban (`eventCheck` on the card) would block a hand muster outside duel and is unrelated to this Maneuver path. WHY EventHub Brute `cardRemovedFromHand` must gate on `fromLocation == HAND`: Play Brute needs that notify; dueling-line muster already left hand when the combat card was announced — double-firing corrupts hand-count UI.

No calc branch, no states, no JS. Keep `EventManeuverCanceled handler not needed`. Pair with the card-class hand→play ban (`canBePlayedAsBruteFromHand` + muster `eventCheck`) — see SKILL shape table.

**"+1[Parry]. Put <Name> into play at this location"** (Carlo v4.1 `_05Henry41`, Bruno `_05Thomas`): same Duelist + dueling-line gates. Handle **both** `EventDuelCalculateManeuverValues` (`$event->parry += 1` + explanation — `Maneuver_PlusOneParry` / `04046` shape) **and** `EventResolveManeuver` muster (Coleman). WHY both events in one class: Parry is a calculate-values effect; muster is a resolve effect — the duel pipeline fires them separately for an activated Maneuver, so no linking flag is needed.

**"Wound the adversary. Put <Name> into play at this location"** (Carlo `_05Henry`, Danno v4.1 `_05Thomas41`): same Duelist + dueling-line gates as Stefano. On resolve, queue `createCharacterBeingWoundedEvent` on `getDuelRoundOpponent()` **before** the muster (printed L→R). Skip the wound only when adversary is null / discard/locker — still muster. Do **not** gate availability on adversary liveness (put-into-play remains useful). Wound source = owning card (combat-card Maneuver shape — `Maneuver_01055` / `03009`). WHY Henry is Wound again: v4.1 Parry print lives on `_05Henry41`; live `_05Henry` restored to wound+muster. WHY Thomas is Parry again: v4.1 wound print lives on `_05Thomas41`; live `_05Thomas` restored to +1 Parry + muster.

**"Discard all of your participant's threat. Put <Name> into play at this location"** (Ariella `_05Fedora`): same Duelist + dueling-line gates. On Resolve, **before** muster: map "your participant" via `$owner->ControllerId` to challenger/defender (Axelle `Reaction_04022` / Andare `Reaction_04031` shape), then `createThreatModifiedEvent(−threat, 0)` or `(0, −threat)` where `threat = getCurrentDuelThreat(participantId)` (Porté Travel `_01085` full-discard amount — but **one side only**, not both). Skip the threat event when threat is already 0. Do **not** gate availability on threat > 0 (put-into-play remains useful). Printed L→R: discard then muster.

Reference: `Maneuver_05Coleman`; Parry+muster siblings `Maneuver_05Henry41` / `Maneuver_05Thomas`; wound+muster siblings `Maneuver_05Henry` / `Maneuver_05Thomas41`; threat-discard+muster sibling `Maneuver_05Fedora`; equip-from-line sibling `Maneuver_02054` (attachment, not muster).

### Duel-flow events worth knowing

| Event | When it fires |
|---|---|
| `EventDuelStarted` / `EventDuelEnd` | Duel boundaries. |
| `EventNewDuelRound` / `EventDuelEndOfRound` | Round boundaries. |
| `EventDuelAttemptGamble` | Pre-check fired when the actor clicks Gamble. Throw via `eventCheck` to block gambling (Mysta's Technique_02037 pattern). |
| `EventDuelGambleCardsRevealed` | After cards are revealed during gambling. Carries `revealedCardIds`. |
| `EventDuelPlayerGambled` | After the actor selects a card from the gambled reveal — combat card locked in, `DUEL_GAMBLED = true`. |
| `EventTechniqueActivated` | A technique was just activated (the base `Technique::handleEvent` flips `Used` on this for the matching technique). |
| `EventResolveTechnique` | Resolve-time event for a technique. Used to spawn the technique's "side effects" (queue further events, transition into a state). |
| `EventDuelCalculateTechniqueValues` | Per-technique value calculation. Use this to inject Lethal, modify riposte/parry/thrust, etc. |
| `EventDuelCalculateCombatCardStats` | Per-combat-card stat calculation (Yevgeni's pattern). |
| `EventGenerateChallengeThreat` | City-action challenge threat generation (no duel). |
| `EventChallengerSwapped` / `EventDefenderSwapped` | The challenge had its participant changed mid-stream. Re-evaluate any modifier you applied. |

