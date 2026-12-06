> Part of **create-scheme**. Open from [SKILL.md](SKILL.md) only when the shape table routes here - keep WHYs intact; do not summarize away regression traps.

## Walkthrough: implementing `_03005` (No Mercy)

A concrete worked example combining most patterns above. Card text:

> Add a Renown to [The Grand Bazaar] and [The City Forum]
> Put a **Gang**, **Crime**, or **Villainous** card from your discard into your hand.
> **Reaction:** After your **Red Hand**'s challenge is refused • Claim that location.

1. **Constructor.** `initializeFaction('Vodacce')`, set `Initiative = 91`, `PanacheModifier = -1`, Traits = Villainous + Duress. Both traits already in `TraitNames::$TraitsJson`.
2. **Resolve.** `EventResolveScheme` handler queues `createRenownAddedToLocationEvent` for Bazaar and Forum, then a `createTransitionEvent($playerId, $this->Id, "03005")` with `MEDIUM_PRIORITY` to move into the discard-pick state.
3. **Discard-pick state.** New GameState class `State_planningPhaseResolveSchemes03005` in `States/faf/`. `#[PossibleAction]` for `actFromCardWithId(int)` and `actFromCardPass()`. `zombie()` calls `nextState()`. **No `ZombieTrait.php` edit.**
4. **State constant.** `States::PLANNING_PHASE_RESOLVE_SCHEMES_03005 = 2603005`.
5. **Transition map.** `"03005" => States::PLANNING_PHASE_RESOLVE_SCHEMES_03005` in `states.inc.php`'s `PLANNING_PHASE_RESOLVE_SCHEMES_EVENTS.transitions`.
6. **Scheme class methods.** `actFromCardWithId` validates the card is in discard AND has Gang/Crime/Villainous trait, queues remove-from-discard + add-to-hand, `nextState("")`. `actFromCardPass` throws if any eligible card remains in discard.
7. **JS.** Add to `OnEnteringState.faf.js` (populate `chooseList` from `player.discard` filtered by `card.traits.includes(...)`), `OnUpdateActionButtons.faf.js` (Confirm + Pass), `OnLeavingState.faf.js` (hide and `chooseList.removeAll()`).
8. **Reaction.** `Reaction_03005 extends CardReaction`. Listens for `EventChallengeRejected` where the challenger is controlled by the scheme owner AND has the "Red Hand" trait. Captures `$challenger->Location` onto `$this->location`. Queues `createReactionTransitionEvent`. `performReaction` queues `createLocationClaimedEvent($owner->ControllerId, null, $this->location)` and `setUsed($theah, true)` if the player clicks "Claim …"; clears `$this->location` and `nextState("done")` either way.
9. **Pre-commit compliance.** `Reaction_03005` calls `$this->setUsed(` and `$this->isAvailable(` — hook satisfied.

Full implementation lives at `modules/php/cards/faf/_03005.php`, `modules/php/cards/faf/reactions/Reaction_03005.php`, `modules/php/States/faf/State_planningPhaseResolveSchemes03005.php`.

## Walkthrough: implementing `_03029` (Hour of Blood)

Card text:

> Add a Renown to [The City Forum] and [The City Docks]
> **Sorcerer City Action:** Wound your performer • Choose one: *Either* move your character at any location to your performer's location, *or* move your character at your performer's location to any location.

1. **Constructor.** `initializeFaction('Montaigne')`, `Initiative = 71`, `PanacheModifier = 0`, Traits = Sorcery + Porté. Register `IHasActions` + `ActionTrait` + `new Action_03029()`.
2. **Resolve.** `EventResolveScheme` queues two `createRenownAddedToLocationEvent` (Forum + Docks). No sub-state — both destinations are fixed.
3. **Action class.** `Action_03029 extends SchemeCityAction implements ISorcererAbility`. `RequiresPerformerSelected = true`. `getPerformersForAction` filters Sorcerer trait. `isAvailableToPlayer` checks each Sorcerer performer for option A and/or B legality.
4. **Branch persistence.** `public int $MoveMode` on the action (values 1 = to performer, 2 = from performer). Set in state 1, read in state 2 args filtering, clear after resolve. `$owner->IsUpdated = true` when mutating.
5. **Three HD sub-states.**
   - `03029`: buttons for each available branch (`optionToPerformerAvailable` / `optionFromPerformerAvailable` in args). `actFromCardWithId(1|2)` → `nextState("optionChosen")`.
   - `03029_2`: character picker filtered by `$MoveMode`. Option A resolves here (wound + move + sorcerer events + `createActionResolvedEvent`). Option B stores `Game::CHOSEN_CARD` → `nextState("characterChosen")`.
   - `03029_3`: location picker (city + Home via `makeHomeEndcapMarkerSelectable` in JS). `actFromActionWithIds` → resolve.
6. **State constants.** `HIGH_DRAMA_PLAYER_TURN_03029 = 403029`, `_03029_2 = 4030292`, `_03029_3 = 4030293`.
7. **Transitions.** `"03029"`, `"03029_2"`, `"03029_3"` in `HIGH_DRAMA_PLAYER_TURN_EVENTS.transitions`. State 2/3 include `"back"` transitions.
8. **JS (faf).** State 1: conditional action buttons (not card selection). State 2: `highlightCardsAsSelectable` + Confirm + Back. State 3: city locations + Home + Confirm + Back. Highlight performer (and chosen character on step 3).
9. **Pre-commit.** `createActionResolvedEvent()` in resolve path; both sorcerer start/played events in `resolveMove()`.

Full implementation: `modules/php/cards/faf/_03029.php`, `modules/php/cards/faf/actions/Action_03029.php`, `modules/php/States/faf/State_highDramaPhase03029{,_2,_3}.php`.

## Walkthrough: implementing `_03030` (Sworn Swords)

Card text:

> Add a Renown to two different locations.
> **Diplomat City Action:** Engage your performer • Your **Duelist** at this location issues a [Combat] challenge to target opposing character. Only **Duelists** may intervene. If the challenge is accepted, add a threat to your participant.

1. **Constructor.** `initializeFaction('Montaigne')`, `Initiative = 36`, `PanacheModifier = 0`, Traits = Oathsworn + Challenge. Register `IHasActions` + `ActionTrait` + `new Action_03030()`.
2. **Resolve.** Same as `_03006`: `EventResolveScheme` notifies, then `createTransitionEvent($playerId, $this->Id, "03030")` with `MEDIUM_PRIORITY`. Planning state uses `actCityLocationsForRenownSelected` + `numberOfCityLocationsSelectable = 2` in JS. Transition key `"03030"` lives under `PLANNING_PHASE_RESOLVE_SCHEMES_EVENTS` — distinct from the HD action's `"03030"` under `HIGH_DRAMA_PLAYER_TURN_EVENTS` (same card number, different maps).
3. **Action class.** `Action_03030 extends SchemeCityAction implements IAbilityThatTargetsCharacters`. `RequiresPerformerSelected = true`.
4. **`getPerformersForAction`.** Filter Diplomats who are `!Engaged`, have ≥1 eligible Duelist at their location (`hasTrait("Duelist") && canChallenge`), AND have ≥1 opposing character at that location. `isAvailableToPlayer` = `count(getPerformersForAction) > 0`.
5. **`EventActionTriggered`.** Engage Diplomat → `CHOSEN_CARD = $diplomatId` → transition `"03030"`.
6. **Two HD sub-states.**
   - `03030`: pick Duelist → `CHOSEN_PERFORMER = $duelistId` → `duelistChosen` → state 2.
   - `03030_2`: pick target → set `SWORN_SWORDS_CHALLENGE_TYPE` + `STAT_COMBAT` → transition `"03030_2"` → `HIGH_DRAMA_CHALLENGE_ACTION_TECHNIQUE_AVAILABLE`.
7. **`SWORN_SWORDS_CHALLENGE_TYPE = 21`.** Gate Duelist-only intervene in `Theah::interventionCheck`, `ArgumentsTrait`, `Reaction_02058`. `EventGenerateChallengeThreat`: `actorThreat += 1`.
8. **JS (faf).** Planning: copy `_03006` location picker. HD: copy `_03003` character picker (highlight Diplomat on step 1, Duelist on step 2).

Full implementation: `modules/php/cards/faf/_03030.php`, `modules/php/cards/faf/actions/Action_03030.php`, `modules/php/States/faf/State_planningPhaseResolveSchemes03030.php`, `State_highDramaPhase03030{,_2}.php`.

## Walkthrough: implementing `_03041` (Proper Study)

Card text:

> Add a Renown to City Docks and The Grand Bazaar.
> **Forced:** At the end of Planning • Draw two cards, or three cards instead if you control an Academic. Then, discard an equal number of cards.
> **City Reaction:** After you claim a location • Move a Renown from that location to a different location.

1. **Constructor.** `initializeFaction('Castille')`, `Initiative = 68`, `PanacheModifier = 1`, Traits = Alquimia + Scholarship (already in `TraitNames`). Register `IHasReactions` + `ReactionTrait` + `new Reaction_03041()`.
2. **Resolve.** Trivial dual Renown (Docks + Bazaar). No planning sub-state.
3. **Forced (Pattern F).** On `EventPhasePlanningEnd` + `Location == LOCATION_PLAYER_HOME`: compute draw count (2 or 3 via Academic), clamp to drawable, queue draws, persist `$cardsToDiscard`, transition `"03041"` under **`PLANNING_PHASE_END_EVENTS`**.
4. **Discard state.** `State_planningPhaseEnd_03041` with `actFromCardWithIds`. Constant `PLANNING_PHASE_END_03041 = 2803041`. JS: multi hand select + exact-count `EventHandlers` enable + `onCardsDiscarded`.
5. **City Reaction.** `EventLocationClaimed` → capture location → destination buttons + Pass → batch move Renown. Gate on Renown > 0 at claimed location.

Full implementation: `modules/php/cards/faf/_03041.php`, `modules/php/cards/faf/reactions/Reaction_03041.php`, `modules/php/States/faf/State_planningPhaseEnd_03041.php`.

## Walkthrough: implementing `_03042` (When Least Expected)

Card text:

> Add a Renown to City Docks and City Forums.
> **City Action:** Engage your performer • They issue a [Finesse] challenge to target opposing character. If your performer is a Duelist, it can only be refused by discarding a card.

1. **Constructor.** `initializeFaction('Castille')`, `Initiative = 66`, `PanacheModifier = 0`, Traits = Ambush + Cunning. Register `IHasActions` + `ActionTrait` + `new Action_03042()`.
2. **Resolve.** Trivial dual Renown (Docks + Forum). No planning sub-state.
3. **Action (engage-and-challenge).** `SchemeCityAction` + `IAbilityThatTargetsCharacters`. `RequiresPerformerSelected = true`. Filter `canChallenge && !Engaged` with opposing targets. Engage in `EventActionTriggered`; set `WHEN_LEAST_EXPECTED_CHALLENGE_TYPE` + `STAT_FINESSE`; transition `"03042"` → `HIGH_DRAMA_CHALLENGE_ACTION_CHOOSE_TARGET`.
4. **Challenge type `23`.** Out of auto-engage list. No intervene gate. Matching int in `seventhseacityoffivesails.js`.
5. **Pattern G refuse.** `actHighDramaChallengeActionReject` + accept-challenge args (`mustDiscardToRefuse`, `defenderHandCount`). ACCEPT_CHALLENGE transition key **`"03042"`** (not a reusable name).
6. **Discard state.** `State_highDramaPhase03042` with transitions `"cardDiscarded" => GENERATE_THREAT` and `"back" => ACCEPT_CHALLENGE`. Action discards then queues `ChallengeRejected`. JS: Refuse label/disable + faf triple + EventHandlers.

**Studio bugs hit (do not regress):**
- Leaving discard with a typo'd transition name → "transition impossible at this state".
- Leaving discard with `nextState("")` while `"back"` also exists → "More than one possible transition". Fix: named `"cardDiscarded"`.

Full implementation: `modules/php/cards/faf/_03042.php`, `modules/php/cards/faf/actions/Action_03042.php`, `modules/php/States/faf/State_highDramaPhase03042.php`.

## Walkthrough: implementing `_03053` (Curry Favor)

Card text:

> Add a Renown to two different locations.
> **City Action:** Spend a Renown • Claim your performer's location. Each opponent draws a card.

1. **Constructor.** `initializeFaction('Ussura')`, `Initiative = 49`, `PanacheModifier = 0`, Traits = Trade + Bureaucracy (verify spelling against art / `TraitNames` — scaffold had `Beauracracy`). Register `IHasActions` + `ActionTrait` + `new Action_03053()`.
2. **Resolve.** Same as `_03006` / `_03030`: notify + `createTransitionEvent(..., "03053")` with `MEDIUM_PRIORITY`. State uses `actCityLocationsForRenownSelected` + `numberOfCityLocationsSelectable = 2`. Wire JS triple **and** `PlayerActions.js` `actionMap`.
3. **State constant.** `PLANNING_PHASE_RESOLVE_SCHEMES_03053 = 2603053`. Transition `"03053"` under `PLANNING_PHASE_RESOLVE_SCHEMES_EVENTS` only — no HD map entry.
4. **Action (Pattern H).** `SchemeCityAction`. No HD GameState. Gate score Renown + claimable city performers. On `EventActionTriggered`: `createPlayerLosesReknownEvent` → claim (or notify) → each opponent `createCardDrawnEvent` → `createActionResolvedEvent`.
5. **Pre-commit.** `createActionResolvedEvent()` present. No `ISorcererAbility` / reaction hooks.

Full implementation: `modules/php/cards/faf/_03053.php`, `modules/php/cards/faf/actions/Action_03053.php`, `modules/php/States/faf/State_planningPhaseResolveSchemes03053.php`.

## Walkthrough: implementing `_03054` (No Steel, No Surrender)

Card text:

> Add a Renown to [The City Docks] and [The City Forum].
> **City Action:** Wound your unequipped performer • Pressure their location with Resolve. If successful, wound target opposing character and move them **Home**.

1. **Constructor.** `initializeFaction('Ussura')`, `Initiative = 5`, `PanacheModifier = 0`, Traits = Kulachniy Boi + Brawl (both already in `TraitNames`). Register `IHasActions` + `ActionTrait` + `new Action_03054()`. **Verify printed locations against art** — scaffold / early text may say Grand Bazaar when the card is Forum (or vice versa).
2. **Resolve.** Trivial dual Renown (Docks + Forum). No planning sub-state — same shape as `_03029` / `_03042`.
3. **Action (Pattern I).** `SchemeCityAction` + `IAbilityThatTargetsCharacters`. Performers: unequipped + `canPressure(STAT_RESOLVE)` + ≥1 opposing at location. On trigger: stash location / performer (`CHOSEN_LOCATION`, `CHOSEN_CARD`), clear `CHOSEN_PERFORMER`, wound performer, pressure with Resolve via `"pressureLocation"`.
4. **Success pick.** `HIGH_DRAMA_PLAYER_TURN_03054 = 403054`, transition `"03054"` under `HIGH_DRAMA_PLAYER_TURN_EVENTS`. State class `State_highDramaPhase03054` with `actFromCardWithId(string $id)`. On pick: wound target; Home move only if non-lethal; `createActionResolvedEvent`.
5. **JS (faf).** Enter: highlight performer (if still set) + opposing `ids`. Buttons: Confirm only (no Pass — mandatory target when state opens). Leave: unhighlight.
6. **Pre-commit.** `createActionResolvedEvent()` on failure, success-without-target, and after successful pick.

Full implementation: `modules/php/cards/faf/_03054.php`, `modules/php/cards/faf/actions/Action_03054.php`, `modules/php/States/faf/State_highDramaPhase03054.php`.

## Walkthrough: implementing `_03062` (Deal with the Devil)

Card text:

> Add a Renown to [City Forum] and [The City Docks].
> **Villain City Action:** Wound your performer • Muster one of your non-**Undead**, non-**Mercenary** characters from **The Locker** at this location. They gain **Monster** and **Undead**. At the end of Dusk, send them to **The Locker**.

1. **Constructor.** Neutral faction. Verify Traits against art (scaffold had Virtue — art is Villainous–Pact). Register `IHasActions` + `Action_03062`.
2. **Resolve.** Trivial dual Renown (Forum + Docks). No planning sub-state.
3. **Action (Pattern K).** `SchemeCityAction`. Villain trait gate (not Sorcerer). HD locker `chooseList` of eligible characters. Wound performer → muster at performer location → `createActionResolvedEvent`.
4. **Trait grants.** `$pendingMusterId` + `updateCardObjectInDb`; on `EventCharacterMustered`, add Monster/Undead, clear pending, flush again.
5. **Dusk return on Character.** Stamp a condition on the mustered character. Character `EventDuskPhaseEnd`: strip granted traits, unequip, queue locker. WHY not on Action/Scheme: scheme is already in locker; `buildCity()` skips locker.
6. **JS.** Locker chooseList; coerce ids with `Number()` both sides.

Full implementation: `modules/php/cards/faf/_03062.php`, `modules/php/cards/faf/actions/Action_03062.php`, `modules/php/States/faf/State_highDramaPhase03062.php` (+ Character condition path).

## Walkthrough: implementing `_03063` (Smuggling Run)

Card text:

> Add a Renown to [The Grand Bazaar] and [The City Docks].
> When an opponent equips a card to a character opposing your **Scoundrel**, it gains +1 cost.
> **Scoundrel City Action:** Move a Renown or an available attachment from your performer's location to a different **City** location.

1. **Constructor.** Neutral, Cunning–Crime, Init 52 / Panache 0. Register `IHasActions` + `Action_03063`.
2. **Resolve.** Trivial dual Renown (Bazaar + Docks — match sack/anchor icons on art).
3. **Passive equip tax.** On the scheme: `getEquipDiscount` → `$discount -= 1` when opponent equips onto a city character at a location where you have a Scoundrel. Gates: scheme at Home, opponent performer, **`cardInCity($performer)`**, owned Scoundrel at that location. Character parallel: Makepeace `_01092`.
4. **Action (Pattern J).** Scoundrel trait gate + location has Renown or available attachment. Two HD states: choose Renown (id `0`) or attachment → choose other City location. Persist `$MoveMode` with `updateCardObjectInDb`. Renown = batch move events; attachment = `createCardMovingEvent(engage=false)`.
5. **State constants.** `HIGH_DRAMA_PLAYER_TURN_03063 = 403063`, `_2 = 4030632`. Named transitions `thingChosen` / `locationChosen` / `back` / `zombie`.
6. **JS (faf).** State 1: conditional Move Renown button + attachment highlight/Confirm. State 2: city locations + Back + Confirm.
7. **Pre-commit.** `createActionResolvedEvent()`; no `ISorcererAbility`. After Write tool, verify single CRLF (`doubleCR=0`).

Full implementation: `modules/php/cards/faf/_03063.php`, `modules/php/cards/faf/actions/Action_03063.php`, `modules/php/States/faf/State_highDramaPhase03063{,_2}.php`.

## Walkthrough: implementing `_04004` (Blood Money)

Card text:

> Add a Renown to [The City Docks] and [The Grand Bazaar].
> Then, move your **Duelist** to a **City** location.
> **Duelist City Action:** Move your performer to a location with a wounded enemy.
> **Duelist Reaction:** When an opposing character is destroyed • Draw a card.

1. **Constructor.** `initializeFaction('Vodacce')`. **Verify Initiative against art** (scaffold had 64 — sun icon is 8). Panache 0. Traits Assassination + Fortune — add `Assassination` to `TraitNames` if missing. Register `IHasActions` + `IHasReactions` + `Action_04004` + `Reaction_04004`.
2. **Resolve.** Queue Renown to Docks + Bazaar. Collect eligible Duelists (in play, has ≥1 other City dest). If none: notify and stop. Else `createTransitionEvent(..., "04004")` at `MEDIUM_PRIORITY`.
3. **Planning states.** `PLANNING_PHASE_RESOLVE_SCHEMES_04004 = 2604004` (pick Duelist → `CHOSEN_CARD` → `"duelistChosen"`); `_2 = 26040042` (pick City → move `engage=false` → `"locationChosen"`). State 2 must **not** use `""` alongside `"back"`/`"zombie"`.
4. **City Action.** Duelist performers with ≥1 destination City that has an opposing wounded character. One HD state (`404004`); same transition key `"04004"` under `HIGH_DRAMA_PLAYER_TURN_EVENTS` (distinct from planning map). Named `"locationChosen"`.
5. **Reaction.** `EventCharacterDestroyed`: enemy + controlled Duelist at `$destroyed->Location` (opposing = same location). Draw + Pass; `setUsed` only on draw.
6. **JS (bas).** Planning: character highlight / city locations + Back. HD: city locations from `locationIds` + performer highlight.
7. **Studio bug hit:** `nextState("")` on state 2 → "More than one possible transition". Fix: `"locationChosen"`.

Full implementation: `modules/php/cards/bas/_04004.php`, `actions/Action_04004.php`, `reactions/Reaction_04004.php`, `States/bas/State_planningPhaseResolveSchemes04004{,_2}.php`, `State_highDramaPhase04004.php`.

## Walkthrough: implementing `_05William` (Syrneth Secrets)

Card text (CAD prototype — plain strings, no `clienttranslate`):

> Add a Renown to [The City Docks] and [The Grand Bazaar].
> Then, move your Academic to a City location. If an available Artifact is there, you may equip it to your performer, paying all costs.
> **City Action:** Engage an **Artifact** equipped to your performer and target an opposing non-**Leader** • Move them **Home**.

1. **Constructor.** Ussura, Init 27 / Panache 0 (match art). Traits Discovery + Scholarship. `IHasActions` + `Action_05William`. Class `_05William` / keys `"05William"` / state ids `2605010*` + `405010*`. JS in `*.cad.js`.
2. **Resolve Renown + Academic move.** Mirror `_04004` with Academic trait. Contingent Then — skip pick when no eligible Academic. Planning states 1–2: `academicChosen` / `locationChosen` + `back`.
3. **Optional equip.** On location confirm: queue move (`engage=false`), set `CHOSEN_LOCATION` + `CHOSEN_PERFORMER`, arm offer flag only if affordable Artifacts at **destination**. Do **not** queue `"05William_3"` beside the move — listen for `EventCardMoved` (`sourceId` = scheme, performer match) and queue it at **`MEDIUM_PRIORITY`** (MEDIUM-at-confirm races ahead of CardMoved; LOW loses to pending `EventResolveScheme`). State 3: Artifact highlight + Pass. State 4: equip-from-play pay UI (no chooseList).
4. **Crystal Eye side-effect.** Equipping fires Forced `"01200"` on resolve EVENTS — add `PLANNING_PHASE_RESOLVE_SCHEMES_01200{,_2}` + map entry + `_01200` args/acts + JS (same as Kaj Approach fix).
5. **City Action (Pattern O).** Performers with unengaged Artifact + opposing non-Leader. HD state 1: Artifact **buttons**. HD state 2: target pick. Engage attachment → Home move → `ActionResolved`. Back → DISPATCH on state 1.
6. **Bugs hit in playtest:** (a) MEDIUM post-move Transition → empty Artifact ids; (b) chooseList on city Artifact pay UX; (c) missing resolve-map `"01200"`; (d) board-selectable attached Artifacts hard to click → buttons.

Full implementation: `modules/php/cards/cad/_05William.php`, `actions/Action_05William.php`, `States/cad/State_planningPhaseResolveSchemes05William{,_2,_3,_4}.php`, `State_highDramaPhase05William{,_2}.php`.

## Walkthrough: implementing `_05SnowWhite` (Wildcall)

Card text (CAD prototype — plain strings, no `clienttranslate`):

> Add a Renown to [The City Forum] and [The Grand Bazaar].
> **Sorcerer Reaction:** At the end of Planning • Muster Orel or Volk at your **Home** from out of play.
> Your **Animals** do not count towards [Crew Cap]. (Until the end of the day.)

1. **Constructor.** Ussura, Init 56 / Panache 0 (match art). Name **Wildcall** (art title band — scaffold had WildCall). Traits Dar Matushki + Command (add `Command` to TraitNames). `CardNumber=13` (CAD sequence after William/Orel/Volk); footer CAD-US8 is not the CardNumber. `IHasReactions` + `Reaction_05SnowWhite`.
2. **Resolve.** Trivial Docks + Forum Renown. No planning sub-state.
3. **Sorcerer Planning-End Reaction.** `EventPhasePlanningEnd` + scheme at Home + ≥1 controlled Sorcerer + ≥1 of Orel/Volk not in play. Buttons: Muster Orel / Muster Volk / Pass — **no** `PLANNING_PHASE_END_*` state / no JS. `implements ISorcererAbility`; first Sorcerer as `performerId` on start/played. Pass without `setUsed`.
4. **Muster from out of play.** Not in game → `createCardInLocation('05Orel'|'05Volk', PURGATORY)` + `addCardToWorld` + `createCharacterMusteredEvent` at Home (Damned). Locker/discard → remove event then muster. Skip name already in play. Iterate out-of-play world cards via **`getAllCards()`** — never `$theah->cards` (private; Studio fatal). Locker via `getCardObjectsAtLocation`.
5. **Animals Crew Cap passive.** While scheme at Home: `Theah::characterCountsAgainstCrewCap` / `playerAnimalsExemptFromCrewCap`. Wire `getCharacterCountByPlayerId` and `Reaction_CrewCapLimit` (sink buttons + remaining). EOD = scheme→locker — no dusk clear.

Full implementation: `modules/php/cards/cad/_05SnowWhite.php`, `reactions/Reaction_05SnowWhite.php`; Theah crew-cap helpers; `Reaction_CrewCapLimit.php`.

## Walkthrough: implementing `_05Scallywag` (Friends at Sea)

Card text (CAD prototype — plain strings, no `clienttranslate`):

> Add a Renown to [The City Forum] or [The City Docks]
> **Reaction:** When an opponent's **Leader** is wounded as a result of your performer's challenge or during their duel • Muster a **Pirate** engaged at their location.

1. **Constructor.** Castille, Init 21 / Panache +1 (match art). Traits Daring + Camaraderie — add `Daring` to TraitNames if missing. `CardNumber=24` stub (footer BAS-C is not the CardNumber). `IHasReactions` + `Reaction_05Scallywag`.
2. **Resolve.** Forum **and** Docks — fixed dual Renown like Wildcall (`_05SnowWhite`). No pick GameState / no JS. (Earlier Text said **or**; Eddie updated to **and** — do not restore the `_04045`-style pick.)
3. **Reaction.** `EventCharacterWounded` + scheme at Home + opponent Leader. Challenger-only: `CHOSEN_PERFORMER` / duel challenger controlled by owner; non-duel wounded == `CHOSEN_TARGET`; duel wounded is a participant. Capture Leader location. Approach Pirates via `getCardObjectsAtLocation(LOCATION_APPROACH)` — "Muster" with no source = Approach. Buttons per Pirate + Pass; Pass without `setUsed`.
4. **Muster engaged.** `createCharacterMusteredEvent` at captured location, then `createCardEngagedEvent` (muster is En Garde by default).

Full implementation: `modules/php/cards/cad/_05Scallywag.php`, `reactions/Reaction_05Scallywag.php`.

## Walkthrough: implementing `_05Rum` (X Marks the Spot)

Card text (prototype CAD — plain strings):

> Choose a location. Place this card at that location and add a renown to a different location.
> **Pirate City Action:** If your performer is at the chosen location • Pressure it with [Finesse]. If successful, search your deck for a Unique Attachment and equip it to your performer paying all costs.

1. **Constructor.** Castille, Init 6 / Panache +1 (match art). Traits Daring + Camaraderie (scaffold Fortune/Discovery was wrong). `CardNumber=24` stub — resolve `2605241` / HD `405241` (Hacked `2605024`, Scallywag `2605240`, Quack `405024`).
2. **Resolve.** Two planning states: (1) any city → `$ChosenLocation` + `updateCardObjectInDb`; (2) different city → Renown + `EventSchemeMovedToCity`. Named `locationChosen` / `back` / `zombie`. Sibling `_02045` is outermost + two Renown.
3. **Action.** `SchemeCityAction` + Pirate trait. **Full `isAvailableToPlayer` override** — scheme is in the city; `SchemeAction` Home gate would hide it forever (`Action_02045` same trap). Performers = Pirate at ChosenLocation who can pressure Finesse.
4. **Pressure success.** Private chooseList of equippable Unique Attachments from faction deck. Pick → deck→hand → `PAY_STATE_EQUIP_ATTACHMENT` (Corncob/01113). Pass only when zero equippable; shuffle after search. Failure still `createActionResolvedEvent`. Use `actFromCardPass` (not bare `actPass`).

Full implementation: `modules/php/cards/cad/_05Rum.php`, `actions/Action_05Rum.php`, `States/cad/State_planningPhaseResolveSchemes05Rum{,_2}.php`, `States/cad/State_highDramaPhase05Rum{,_2}.php`.

## Walkthrough: implementing `_05Bloodpact` (Signed in Blood)

Card text (prototype CAD — plain strings):

> Add a Renown to two different locations.
> **Action:** Wound your performer • Reveal the top six cards of the City Deck. You may lose control of a location to recruit a revealed Mercenary to this location at -1 cost. Sink the rest. *(Your performer may Parley.)*

1. **Constructor.** Vodacce, Init 54 / Panache 0 (match art). Traits Bargain + Duress. Register `IHasActions` + `Action_05Bloodpact`. CAD prototype: plain strings — no `clienttranslate`.
2. **Resolve.** Two-different-locations Renown — Pattern A `actCityLocationsForRenownSelected` + JS `numberOfCityLocationsSelectable = 2` + **`PlayerActions.js` actionMap**. Planning state `2605007` / `"05Bloodpact"`.
3. **Action base (Pattern P).** Printed **Action:** not City Action → `SchemeAction` + `RequiresPerformerSelected = true`. Override `getPerformersForAction` = in-play + `canPerformRiskAndSchemeAbilities`. Recruit destination is the lost-control location, so Home performers are legal — do **not** use `SchemeCityAction`.
4. **Availability.** `count(performers) > 0` only. Do **not** require a controlled location or a Mercenary already in the top N (the "may" can fail; reveal still happens).
5. **`EventActionTriggered`.** Wound → peek top 6 → public notify (`cards[]`) → stash in `Game::REVEALED_CARDS`. No merc **or** no loseable location → sink all + `ActionResolved`. Else Transition `"05Bloodpact"`.
6. **HD states.** (1) merc chooseList + Pass (`405007`); (2) lose-control location (`4050072`); (3) Parley Yes/No only if Negotiable **and** performer `!Engaged && !Mercenary` (`4050073`) — else commit with `$parleying = false`.
7. **Commit before PAY.** Unclaim + place merc at surrendered loc + sink rest + engage performer when Parleying (custom `BLOODPACT_RECRUIT_TYPE` skips NORMAL's engage in `mercenaryChosen`) + `EnteringPayState` + Transition `"05Bloodpact_pay"` via **HD_EVENTS** (not direct PAY — pay UI needs merc already on the city). Hide Back on PAY. `DISCOUNT = getParleyDiscount + 1`.
8. **JS (cad).** State 1 = chooseList + Pass + EventHandlers merc filter. State 2 = locationIds + Back + Confirm. State 3 = Parley / No Parley + Back. Register `BLOODPACT_RECRUIT_TYPE = 5` in Game / FakeGame / JS.

Full implementation: `modules/php/cards/cad/_05Bloodpact.php`, `actions/Action_05Bloodpact.php`, `States/cad/State_planningPhaseResolveSchemes05Bloodpact.php`, `State_highDramaPhase05Bloodpact{,_2,_3}.php`. See Pattern P in actions.md.

## Walkthrough: implementing `_05Aurora` (Aurora)

Card text (prototype CAD — plain strings):

> Add a Renown to [The Grand Bazaar] and [The City Forum].
> Unequipped enemies at [The City Docks] have -1 [Influence].
> **Reaction:** When equipping an attachment, if you control [The City Docks] • It has -1 cost.
> **Reaction:** When equipping an attachment, if you control [The City Docks] • It has -1 cost.

1. **Constructor.** Vodacce, Init 18 / Panache 0. Traits Bargain + Market. CAD prototype: plain strings. CardNumber stub 13 collides with Wildcall — **no GameState ids** (trivial resolve + button Reactions), so keep 13 and document WHY.
2. **Resolve.** Pattern A trivial: Bazaar + Forum Renown (SnowWhite / Crash the Party). No pick / no JS. Apply the Influence aura on the same `EventResolveScheme` (scheme already at Home).
3. **Passive (on the scheme).** Unequipped enemies at Docks → −1 Influence. `isSchemeInPlay` = Home. Unequipped = `count(Attachments)==0`. Enemies = opposing controllers at Docks. Stamp `AURORA_INFLUENCE_REDUCTION_CONDITION` + InfluenceModified ±1 + Started/Ended notifs. Recompute: CardMoved from/to Docks (**use from/to**); Equipped/Unequipped (Attachments already updated); muster/recruit/destroy resync. Clear on scheme locker — strip in-play **and** locker rows (Contempt direct +1 write).
4. **Two Reactions.** `Reaction_05Auroraa` full `IPayTimeCostDiscount` impl; empty `Reaction_05Aurorab extends Auroraa` for distinct ClassId. Both on `$this->Reactions`.
5. **Offer.** `EventEnteringPayState` + `PAY_STATE_EQUIP_ATTACHMENT` + Docks controlled by owner + printed `WealthCost > 0`. `stackEvent` transition. Activate → Used + discount refresh; Pass leaves unused. Clear IsActive on TurnEnd / ActionResolved / DuelEndOfRound.
6. **Sibling clear.** After Activate, if `WealthCost - getEquipDiscount <= 0`, `deleteTransitionEvents($sibling->Id)` only — never BySourceId. Sibling stays unused for a later equip; cost ≥2 keeps the second prompt.
7. **Wire.** `Game::AURORA_INFLUENCE_REDUCTION_CONDITION` + FakeGame + JS constant + `Notifications.js` Started/Ended. No states.inc / cad.js (no interactive states).
8. **Tests.** Resolve renown; aura stamp/clear/equip/unequip/move; both reactions offer with distinct Ids; no offer without Docks / non-equip pay / WealthCost 0; Activate discount + Pass unused; sibling clear vs keep. Set `CHOSEN_PERFORMER` before Activate.

Full implementation: `modules/php/cards/cad/_05Aurora.php`, `reactions/Reaction_05Auroraa.php`, `Reaction_05Aurorab.php`. See reactions.md equip-discount + dual-ClassId sections.


## Walkthrough: implementing `_04005` (Denounced, Disgraced)

Card text:

> Add a Renown to [The City Docks].
> **Red Hand City Action:** Destroy another character you control at your performer's location • Claim this location. Each player discards a card.

1. **Constructor.** Vodacce, Init 35 / Panache 0 (match art). Traits Villainous + Purge — add `Purge` to `TraitNames` if missing. Register `IHasActions` + `Action_04005`.
2. **Resolve.** Trivial Docks Renown. No planning sub-state.
3. **Action (Pattern L).** `SchemeCityAction` + `IAbilityThatTargetsCharacters`. Red Hand trait gate (not Sorcerer). `getPerformersForAction`: Red Hand + ≥1 other controlled character at location + claimable location.
4. **HD state 1 (`404005`).** Destroy-target pick. Unequip + `createCharacterDestroyedEvent` on **target** (not performer — contrast `Action_01015`). Claim (recheck; notify if blocked). Queue `createActionResolvedEvent` then Transition `"04005_2"` only if someone has a hand card.
5. **Back on state 1.** `"back" => HIGH_DRAMA_IN_PLAY_ACTION_DISPATCH` (re-queues Triggered). Do **not** use bare `CHOOSE_PERFORMER` — second performer pick would silently end the action.
6. **HD state 2 (`4040052`, MULTIPLE_ACTIVE_PLAYER).** Each player with a hand card discards one. Custom `onEnteringState` with `getGameDeckObject` hand filter — include acting player; not sans-initiating. `getCurrentPlayerId` on discard. JS: hand single-select + EventHandlers Confirm enable (mirror `01095`).
7. **Pre-commit.** `createActionResolvedEvent()` literal; no `ISorcererAbility`. Named transitions (`characterChosen` / `back` / `zombie` / `multipleOk`).

Full implementation: `modules/php/cards/bas/_04005.php`, `actions/Action_04005.php`, `States/bas/State_highDramaPhase04005{,_2}.php`.

## Walkthrough: implementing `_04014` (Forged for Battle)

Card text:

> Add a Renown to [City Docks] and another location.
> When your character issues a challenge or intervenes, you may engage a **Weapon** or **Armor** equipped to them. If you do, they gain +1[Finesse] for the duration of the action.
> *(Can be used any number of times per day, and once per challenge or intervention.)*

1. **Constructor.** Eisen, Init 45 / Panache 0 (match art). Traits Zeal + Prepared (already in `TraitNames`). Register `IHasReactions` + `Reaction_04014`.
2. **Resolve.** Queue Renown to Docks. `createTransitionEvent(..., "04014")` at `MEDIUM_PRIORITY` into one pick state. `locationIds` = city names **except** Docks. Do **not** use `actCityLocationsForRenownSelected`.
3. **Planning state.** `PLANNING_PHASE_RESOLVE_SCHEMES_04014 = 2604014`. `actFromCardWithLocations` → scheme `actFromCardWithIds`. Single `""` transition back to EVENTS.
4. **Reaction (Continuous).** Listen on `EventChallengeIssued` (your challenger) and `EventCharacterIntervened` (your intervener). Offer only if ≥1 unengaged non-Fake Weapon/Armor. Buttons per attachment + Pass. Engage + Finesse +1 + stamp `FORGED_FOR_BATTLE_CONDITION` (Soline Started/Ended notifs + JS constant). Track `$buffedCharacterId`.
5. **Clear buff.** `EventActionResolved` when `!IN_DUEL` (WHY: mid-duel ActionResolved must not wipe gambling Finesse — `Action_04009`). Dusk safety. Destroy of buffed id drops tracker only.
6. **Continuous discipline.** No runtime `setUsed(true)`; comment has `$this->setUsed(` for pre-commit. Once-per-challenge = one transition per event.
7. **JS (bas).** Planning: `locationIds` selectable + Confirm Location; leave `resetCityLocations`. No `PlayerActions.js` map entry.

Full implementation: `modules/php/cards/bas/_04014.php`, `reactions/Reaction_04014.php`, `States/bas/State_planningPhaseResolveSchemes04014.php`.

## Walkthrough: implementing `_04015` (Through Thick and Thin)

Card text:

> Add a Renown to two different locations.
> **Action:** Target an uncontrolled **City** location • Move your Kaspar Dietrich and your Daniella Dietrich there and they each heal a wound. Then you may discard an available City Card from that location.
> *(You must complete as much of an effect as possible.)*

1. **Constructor.** Eisen, Init 4 / Panache +1 (match art). Traits Camaraderie + Duty (already in `TraitNames`). Register `IHasActions` + `Action_04015`.
2. **Resolve.** Two-different-locations pick — `actCityLocationsForRenownSelected` + JS `numberOfCityLocationsSelectable = 2` + **`PlayerActions.js` actionMap** entry. Planning state `2604015`.
3. **Action base.** Printed keyword is **Action:** not City Action → `SchemeAction`, `RequiresPerformerSelected = false`. Do **not** extend `SchemeCityAction` (city-character availability gate).
4. **Availability.** ≥1 controlled character whose `Name` is Kaspar or Daniella Dietrich **and** ≥1 city location with `Controller == 0`.
5. **Name matching.** Kaspar exists as `_01035` and `_03014`; Daniella as `_01036` and `_03013`. Match `Name === clienttranslate('…')`, not CardNumber.
6. **HD state 1 (`404015`).** Uncontrolled location pick. Stash `CHOSEN_LOCATION`. For each found Dietrich (Kaspar first, then Daniella): move if elsewhere (`engage=false`); heal 1 if `Wounds > 0`. Skip missing names (complete-as-much-as-possible).
7. **HD state 2 (`4040152`) — optional.** If ≥1 available City Card at the location (`ICityDeckCard` + uncontrolled + `canBeDiscardedFromCity`), Transition `"04015_2"` with Confirm + Pass. Else `createActionResolvedEvent` immediately. On discard/pass, then ActionResolved. Named transitions (`locationChosen` / `cardDiscarded` / `pass` / `zombie`).
8. **JS (bas).** Planning: two-location + actionMap. HD1: `locationIds` selectable. HD2: highlight `ids` + Confirm + Pass.

Full implementation: `modules/php/cards/bas/_04015.php`, `actions/Action_04015.php`, `States/bas/State_planningPhaseResolveSchemes04015.php`, `State_highDramaPhase04015{,_2}.php`.

## Walkthrough: implementing `_04044` (Adrift in the Wind)

Card text:

> Add a Renown to two different locations.
> While your **Leader** is at an uncontrolled location, they gain +1[Finesse].
> **Leader Reaction:** When your performer issues a challenge • Their location becomes uncontrolled.

1. **Constructor.** Ussura, Init 65 / Panache 0 (match art). Traits Brawl + Relentless. **Fix Name from art** — scaffold said "Shallow Harbor"; title band is Adrift in the Wind. Register `IHasReactions` + `Reaction_04044`.
2. **Resolve.** Same as `_04015`: notify + `createTransitionEvent(..., "04044")` + `actCityLocationsForRenownSelected` + JS `numberOfCityLocationsSelectable = 2` + **`PlayerActions.js` actionMap**. Constant `2604044`.
3. **Passive (on the scheme).** `isSchemeInPlay` = `LOCATION_PLAYER_HOME`. Uncontrolled = `locationInCity` + `Controller == 0` (Home never). Recompute on ResolveScheme (scheme already Home from Approach), Leader `EventCardMoved` (**`$event->toLocation`** — Location still old), Claim/Uncontrolled at Leader's location (hub-first — Controller already updated). Clear on scheme `EventCardSentToLocker`. `createCharacterFinesseModifedEvent` ±1 + `ADRIFT_IN_THE_WIND_CONDITION` + Started/Ended notifs (`hasCondition` idempotent). Wire `Game.php` / `seventhseacityoffivesails.js` / `Notifications.js`.
4. **Reaction.** `EventChallengeIssued` + challenger owned + `hasTrait("Leader")` + `Controller != 0` + `canLocationBecomeUncontrolledBy`. Capture location; Use/Pass; Pass without `setUsed`. Resolve → `createLocationBecomesUncontrolledEvent`. Synergy with the passive is intentional.

Full implementation: `modules/php/cards/bas/_04044.php`, `reactions/Reaction_04044.php`, `States/bas/State_planningPhaseResolveSchemes04044.php`.

## Walkthrough: implementing `_04045` (Stand Your Ground)

Card text:

> Add a Renown to [The City Docks] or [The Grand Bazaar].
> **En Garde Duelist Action:** Your performer issues an unrefusable [Combat] challenge to target opposing character. When accepted, your participant gains a threat. If your adversary is destroyed during the duel, gain a Renown. *(Intervening accepts the challenge)*

1. **Constructor.** Ussura, Init 81 / Panache -1 (match art). Traits Challenge + Relentless. Register `IHasActions` + `Action_04045`.
2. **Resolve.** One planning pick: `locationIds` = Docks and Bazaar from `getCityLocations()`. `actFromCardWithLocations`. Constant `2604045`. JS like `_04014` (`locationIds`, not two-different actionMap).
3. **Action.** `SchemeCityAction` + `IAbilityThatTargetsCharacters`. En Garde = `!$Engaged` (no Engage). Duelist trait. Full legality includes opposing at location.
4. **Challenge type `STAND_YOUR_GROUND_CHALLENGE_TYPE = 29`.** Off `stIssueChallenge` auto-engage **and** Unsanctioned `stSetupChallenge` engage. `"04045"` → `HIGH_DRAMA_CHALLENGE_ACTION_CHOOSE_TARGET`. Matching JS int.
5. **Unrefusable.** `actHighDramaChallengeActionReject` throw; JS disable Refuse; ZombieTrait Accept (not default Reject). Intervene stays legal.
6. **Accept-time threat.** `EventGenerateChallengeThreat` → `actorThreat += 1` only if this scheme's owner controls the challenger (`$event->actorId`). Do not persist `$IssuedThisChallenge`.
7. **Destroy during duel.** `EventCharacterDestroyed` only if **this** scheme's owner is the duel challenger and the **defender** died. Mirror match: the opponent's Stand Your Ground does not pay. `createPlayerGainsReknownEvent` (score).

Full implementation: `modules/php/cards/bas/_04045.php`, `actions/Action_04045.php`, `States/bas/State_planningPhaseResolveSchemes04045.php`.
