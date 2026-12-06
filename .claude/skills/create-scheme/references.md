> Part of **create-scheme**. Open from [SKILL.md](SKILL.md) only when the shape table routes here - keep WHYs intact; do not summarize away regression traps.

## Reference Implementations

| File | What it demonstrates |
|---|---|
| `modules/php/cards/Scheme.php` | Base class. `$Initiative` + `$PanacheModifier`, `hasWhenRevealedEffect()` default. |
| `modules/php/cards/_7s5s/_01044.php` (Armed and Marshaled) | **Resolve = Renown adds + pick attachment from discard.** Old inline-state pattern with `actFromCardWithId` / `actFromCardPass`. Plus a City Action. |
| `modules/php/cards/_7s5s/_01045.php` (The Song of Eisen) | Pick a Mercenary from the **city** discard pile. Same inline-state pattern as `_01044`. |
| `modules/php/cards/_7s5s/_01071.php` (Épée Sanglante) | Add Renown to a player-chosen city location. `actCityLocationsForRenownSelected`. |
| `modules/php/cards/_7s5s/_01072.php` (Réputation Méritée) | Pick a location that has no Renown. Pass guard if no such location exists. |
| `modules/php/cards/_7s5s/_01151.php` (Shifting Tides) | **When-Revealed effect** + **multi-player sequential loop.** First state is the owner's pick, second state is each opponent's pick queued per-player in turn order. |
| `modules/php/cards/_7s5s/_01098.php` (The Cat's Embargo) | **Forced at Planning End** (opponent pick → random reveal) + two-location resolve. Canonical `EventPhasePlanningEnd` + `LOCATION_PLAYER_HOME` gate; transitions under `PLANNING_PHASE_END_EVENTS`. |
| `modules/php/States/_7s5s/State_planningPhaseEnd_01098.php` | Planning-End Forced state class (opponent buttons). |
| `modules/php/cards/faf/_03041.php` (Proper Study) | **Trivial Renown resolve + Forced draw-then-discard at Planning End + claim→move-Renown City Reaction.** Pattern F + `$cardsToDiscard` persistence. |
| `modules/php/cards/faf/reactions/Reaction_03041.php` | City Reaction on `EventLocationClaimed`; destination buttons; batch Renown move; Pass without `setUsed`. |
| `modules/php/States/faf/State_planningPhaseEnd_03041.php` | Planning-End Forced discard state (`actFromCardWithIds`). |
| `modules/php/cards/tac/_02004.php` (Crash the Party) | **Scheme with a City Reaction.** Simple Renown adds resolve. `EventPressureOccuring` reaction with captured-location state. |
| `modules/php/cards/tac/_02014.php` (Kaspar's Occupation) | Two-option resolve (add OR move Renown via `actFromCardWithId`/`actFromCardWithIds`). Plus a Leader City Action. |
| `modules/php/cards/tac/_02046.php` (Winter's Wind) | **New GameState-class pattern** for the resolve sub-state. Location picker. |
| `modules/php/cards/tac/_02052.php` (Gutter Full of Roses) | **New GameState-class pattern** with a move-renown source pick. Plus a Forced ability on `EventCharacterDestroyed`. |
| `modules/php/cards/faf/_03005.php` (No Mercy) | **Renown adds + trait-filtered discard pick + Reaction.** New GameState-class pattern. Reaction on `EventChallengeRejected` with captured location and `createLocationClaimedEvent`. |
| `modules/php/cards/faf/_03006.php` (Premonition) | **Two-different-locations resolve via `actCityLocationsForRenownSelected` + multi-stage Strega Reaction.** Single state with `numberOfCityLocationsSelectable = 2`. Reaction is a trait-prefixed gate (Strega), NOT a Sorcerer ability. Multi-stage `$stage` flow: `'offer'` → `'pick1'` → `'pick2'` with cross-player `createReactionTransitionEvent` swapping active player from owner to triggering opponent. Listens to the full `IAbilityThatTargetsCharacters` event set. |
| `modules/php/cards/faf/_03017.php` (Noble Sacrifice) | **Two-different-locations resolve + after-your-character-destroyed Reaction.** Reaction listens on `EventCharacterDestroyed` gated by `locationInCity($destroyed->Location)` and friendly controller, captures `$location` + `$destroyedWasZealot` + `$destroyedName` because the destroyed character has been moved to the locker by the time the player clicks. Single button bundles all sub-effects (wound opposing chars at location + heal own chars at location + conditional draw) — no internal "may", so resolution is atomic. |
| `modules/php/cards/faf/reactions/Reaction_03017.php` | Bundled-effect scheme Reaction. Snapshots destroy-time location and trait at trigger time, queries `getCharactersAtLocation` at resolve time (so movement between trigger and click is reflected). Pass does not consume `setUsed`. |
| `modules/php/cards/faf/reactions/Reaction_03005.php` | Scheme reaction with `$location` capture, button-based Claim/Pass, `setUsed`/`isAvailable` discipline. |
| `modules/php/cards/faf/reactions/Reaction_03006.php` | Multi-stage button-driven Reaction with `$stage` field, cross-player reaction transitions (opponent becomes active for hand-picking), `IAbilityThatTargetsCharacters` multi-event listening with `sourceId=0` BasicChallengeAction fallback. |
| `modules/php/cards/tac/reactions/Reaction_02004.php` | Scheme reaction with adjacent-character target picker; captures the pressured location. |
| `modules/php/States/faf/State_planningPhaseResolveSchemes03005.php` | Reference for the new GameState-class shape, `#[PossibleAction]` methods, and inline `zombie()`. |
| `modules/php/cards/faf/_03029.php` (Hour of Blood) | **Trivial dual Renown resolve + branched Sorcerer City Action.** No planning sub-state; three HD action sub-states for choose-one Porté moves. |
| `modules/php/cards/faf/actions/Action_03029.php` | `SchemeCityAction` + `ISorcererAbility`. `$MoveMode` branch persistence, `isValidTargetForAbility`, Sorcerer performer filter, Porté move pools. |
| `modules/php/States/faf/State_highDramaPhase03029.php` | HD action state 1: branch buttons via `actFromCardWithId`. |
| `modules/php/States/faf/State_highDramaPhase03029_2.php` | HD action state 2: character pick with `actBack`. |
| `modules/php/States/faf/State_highDramaPhase03029_3.php` | HD action state 3: location pick (`actFromCardWithLocations`) with `actBack`. |
| `modules/php/cards/faf/_03030.php` (Sworn Swords) | **Two-different-locations resolve + Diplomat/Duelist split-performer Combat challenge.** Planning + HD both use transition key `"03030"` in their respective maps. |
| `modules/php/cards/faf/actions/Action_03030.php` | Pattern E: engage Diplomat, Duelist challenges. `getPerformersForAction` checks Duelist + opponent at location. `SWORN_SWORDS_CHALLENGE_TYPE`, `EventGenerateChallengeThreat` +1 actor. |
| `modules/php/States/faf/State_planningPhaseResolveSchemes03030.php` | Two-location planning resolve (same shape as `03006`). |
| `modules/php/States/faf/State_highDramaPhase03030.php` | HD state 1: Duelist pick after Diplomat engaged. |
| `modules/php/States/faf/State_highDramaPhase03030_2.php` | HD state 2: opposing target pick → challenge technique flow. |
| `modules/php/cards/faf/_03042.php` (When Least Expected) | **Trivial dual Renown + engage→Finesse challenge City Action with Pattern G discard-to-refuse.** |
| `modules/php/cards/faf/actions/Action_03042.php` | Cornered-shaped engage + `WHEN_LEAST_EXPECTED_CHALLENGE_TYPE`; `actFromActionWithId` discard-then-reject. |
| `modules/php/States/faf/State_highDramaPhase03042.php` | Discard-to-refuse hand picker; `"cardDiscarded"` + `"back"` (named success — no `""`). |
| `modules/php/cards/faf/_03053.php` (Curry Favor) | **Two-different-locations resolve + Pattern H City Action** (spend score Renown → direct claim → each opponent draws). No HD sub-state. |
| `modules/php/cards/faf/actions/Action_03053.php` | Immediate-resolve `SchemeCityAction`: `createPlayerLosesReknownEvent`, claimability-filtered performers, opponent draws via `loadPlayersBasicInfos`. |
| `modules/php/States/faf/State_planningPhaseResolveSchemes03053.php` | Two-location planning resolve (same shape as `03006` / `03030`). |
| `modules/php/cards/faf/_03054.php` (No Steel, No Surrender) | **Trivial dual Renown (Docks + Forum) + Pattern I** wound-unequipped → Resolve pressure → wound+Home. |
| `modules/php/cards/faf/actions/Action_03054.php` | Pattern I: unequipped gate, `CHOSEN_LOCATION` / clear `CHOSEN_PERFORMER`, `EventLocationPressureResult` success pick, lethal skip Home move, ActionResolved on fail. |
| `modules/php/States/faf/State_highDramaPhase03054.php` | Post-pressure opposing-character pick (`actFromCardWithId`). |
| `modules/php/cards/faf/_03061.php` (Burn like Mice) | **Trivial dual Renown (Forum + Bazaar) + Hero City Action + Forced wound-order at High Drama End.** `EventHighDramaPhaseEnd` + `LOCATION_PLAYER_HOME`; remaining queue on `$remainingWoundIds`; transition under `HIGH_DRAMA_END_EVENTS` (not Planning End / HD turn). |
| `modules/php/cards/faf/actions/Action_03061.php` | Hero trait gate (not Sorcerer); target en garde non-Leader at any Home; move to performer (`engage=false`). |
| `modules/php/States/faf/State_highDramaEnd_03061.php` | HD-end Forced sequential wound pick; zombie wounds first remaining. |
| `modules/php/States/faf/State_highDramaPhase03061.php` | City Action Home-target pick. |
| `modules/php/cards/faf/_03062.php` (Deal with the Devil) | **Trivial dual Renown (Forum + Docks) + Villain City Action** muster from locker. Traits Villainous+Pact (not Virtue). End-of-Dusk return via Character condition (scheme already in locker). |
| `modules/php/cards/faf/actions/Action_03062.php` | Villain trait gate; wound + locker muster; Monster/Undead after `EventCharacterMustered`; `$pendingMusterId` + `updateCardObjectInDb`. |
| `modules/php/States/faf/State_highDramaPhase03062.php` | HD locker chooseList pick. |
| `modules/php/cards/faf/_03063.php` (Smuggling Run) | **Trivial dual Renown (Bazaar + Docks) + passive equip tax + Scoundrel City Action** move Renown or available attachment. |
| `modules/php/cards/faf/actions/Action_03063.php` | Pattern J: Scoundrel gate; Renown id=`0` vs attachment pick; destination city; batch Renown move; `createCardMovingEvent(engage=false)` for attachment. |
| `modules/php/States/faf/State_highDramaPhase03063.php` | HD state 1: choose Renown or attachment (`thingChosen`). |
| `modules/php/States/faf/State_highDramaPhase03063_2.php` | HD state 2: destination location (`locationChosen` + `back`). |
| `modules/php/cards/_7s5s/_01092.php` (Makepeace) | Character parallel for `getEquipDiscount` -= 1 when opposing character equips. |
| `modules/php/cards/_7s5s/actions/Action_01105.php` | Resolve-pressure success → engage pick (no wound cost). Useful parallel; **do not** copy its missing ActionResolved-on-failure. |
| `modules/php/cards/bas/_04004.php` (Blood Money) | **Fixed dual Renown (Docks + Bazaar) + Then move your Duelist (two planning states) + Duelist City Action + Duelist Reaction.** Initiative/Traits verified against art (`Assassination` added to TraitNames). |
| `modules/php/cards/bas/actions/Action_04004.php` | Duelist gate; move to other City location with wounded enemy; `engage=false`; named `"locationChosen"`. |
| `modules/php/cards/bas/reactions/Reaction_04004.php` | Opposing destroyed → draw. Opposing = enemy **at same location as your Duelist** (not any enemy). |
| `modules/php/States/bas/State_planningPhaseResolveSchemes04004.php` | Planning state 1: Duelist pick (`duelistChosen`). |
| `modules/php/States/bas/State_planningPhaseResolveSchemes04004_2.php` | Planning state 2: City dest (`locationChosen` + `back` — no `""`). |
| `modules/php/States/bas/State_highDramaPhase04004.php` | HD location pick for City Action. |
| `modules/php/cards/bas/_04005.php` (Denounced, Disgraced) | **Trivial Docks Renown + Pattern L Red Hand City Action** (destroy controlled → claim → each player discards). Traits Villainous+Purge (`Purge` added to TraitNames). |
| `modules/php/cards/bas/actions/Action_04005.php` | Red Hand gate; destroy **target** (not performer); unequip before destroy; claimability filter; ActionResolved before multi-discard Transition. |
| `modules/php/States/bas/State_highDramaPhase04005.php` | HD destroy pick; `"back" => DISPATCH` (not bare CHOOSE_PERFORMER); named `"characterChosen"`. |
| `modules/php/States/bas/State_highDramaPhase04005_2.php` | Concurrent multi-discard for **each player** (incl. acting); hand-filter via `getGameDeckObject`; not sans-initiating. |
| `modules/php/cards/_7s5s/actions/Action_01095b.php` | Opponents-only multi-discard contrast (`MULTI_STATE_INITIATING_PLAYER` + sans-initiating). ActionResolved-before-Transition priority ordering. |
| `modules/php/cards/_7s5s/actions/Action_01015.php` | Scheme destroy parallel — destroys the **performer** as cost (opposite of `_04005` target destroy). |
| `modules/php/cards/bas/_04014.php` (Forged for Battle) | **Fixed Docks Renown + pick-another-location resolve + Continuous challenge/intervene Reaction.** Initiative 45 / Panache 0 / Zeal+Prepared verified against art. |
| `modules/php/cards/bas/reactions/Reaction_04014.php` | Continuous: `EventChallengeIssued` + `EventCharacterIntervened` → engage Weapon/Armor → +1 Finesse + `FORGED_FOR_BATTLE_CONDITION`. Clear on `EventActionResolved` `!IN_DUEL`. No `setUsed(true)` (comment literal). Skip `FakeAttachment`. |
| `modules/php/States/bas/State_planningPhaseResolveSchemes04014.php` | Planning resolve: city location pick excluding Docks (`actFromCardWithLocations`). |
| `modules/php/cards/_7s5s/_01089.php` (Soline) | Finesse condition Started/Ended tooltip pattern mirrored by Forged for Battle. |
| `modules/php/cards/_7s5s/reactions/Reaction_01040.php` (Rena) | Character Continuous engage-Weapon-instead on intervene — sibling of `_04014` Continuous discipline. |
| `modules/php/cards/bas/_04015.php` (Through Thick and Thin) | **Two-different-locations Renown resolve + Pattern M Scheme Action** (no performer): uncontrolled city → name-matched Kaspar/Daniella move+heal → optional available City Card discard. Initiative 4 / Panache +1 / Camaraderie+Duty verified against art. |
| `modules/php/cards/bas/actions/Action_04015.php` | `SchemeAction`; Name match not CardNumber; `Controller == 0`; optional discard Pass; ActionResolved after discard/pass. |
| `modules/php/States/bas/State_planningPhaseResolveSchemes04015.php` | Two-location planning resolve (`actCityLocationsForRenownSelected` — needs `PlayerActions.js` actionMap). |
| `modules/php/States/bas/State_highDramaPhase04015.php` | HD uncontrolled location pick (`locationChosen` + `zombie`). |
| `modules/php/States/bas/State_highDramaPhase04015_2.php` | Optional discard + Pass (`cardDiscarded` / `pass` / `zombie`). |
| `modules/php/cards/_7s5s/actions/Action_01112b.php` | Available City Card discard filter sibling (`ICityDeckCard` + uncontrolled + `canBeDiscardedFromCity`). |
| `modules/php/cards/bas/_04024.php` (Diplomatic Envoy) | **Fixed Forum Renown + Then move your Diplomat there (one pick) + En Garde Combat sanctuary at Forum.** Scaffold was `_40024` / `Welsome` — art is `_04024` / Welcome. Initiative 16 / Panache -1 verified. |
| `modules/php/States/bas/State_planningPhaseResolveSchemes04024.php` | Planning Diplomat pick (`diplomatChosen` + `zombie`). |
| `modules/php/cards/_7s5s/_01095.php` (Patricia) | Character sibling: en garde + location → cannot be issued challenges (`eventCheck`). |
| `modules/php/cards/faf/_03028.php` (Térence) | Character sibling: cannot issue Combat challenges (`CHALLENGE_STAT == STAT_COMBAT`). |
| `modules/php/cards/bas/_04025.php` (No Rest for the Wicked) | **City Card to Bazaar + Renown to different location + Merchant Reaction at Planning End** (private look N / draw two / sink rest). Initiative 96 / Panache -2 / Trade+Fortune verified against art. |
| `modules/php/cards/bas/reactions/Reaction_04025.php` | Planning-End Reaction (not Forced): Merchant gate; Look/Pass; `CHOSEN_CARD` snapshot; clamp ≤2 auto-draw; `createTransitionEvent(..., "04025", $this->Id)` for pick; Otto draw + faction-deck sink. |
| `modules/php/States/bas/State_planningPhaseResolveSchemes04025.php` | Resolve Renown pick excluding Bazaar (`actFromCardWithLocations`). |
| `modules/php/States/bas/State_planningPhaseEnd_04025.php` | Private look multi-select (`argsForStatePrivate`); zombie auto-draws first `cardsToDraw`. |
| `modules/php/cards/_7s5s/_01149.php` (Midnight Shipment) | City Card add to fixed location sibling (no Renown pick after). |
| `modules/php/cards/faf/reactions/Reaction_03052.php` | Private City Deck look → sink/reorder sibling (Dusk Continuous). |
| `modules/php/cards/tac/_02005.php` (Decipher the Strands) | Look top N (+Strega) of opponent deck → sink/reorder (resolve-time, not Planning End). |
| `modules/php/cards/_7s5s/actions/Action_01038.php` (Otto) | Reveal-to-all + draw attachment + sink rest — draw/sink event pair sibling (**Reveal**, not Look). |
| `modules/php/cards/bas/_04034.php` (Explosive Ultimatum) | **Add Renown, or unique-fewest move-adjacent instead + Pattern N City Action** (opponent lose control / decline → wound opposing). Initiative 28 / Panache 0 / Cunning+Sabotage. Fewest = no ties (Eddie). |
| `modules/php/cards/bas/actions/Action_04034.php` | Pattern N: opponent-controlled performer filter; Transition to location Controller; Lose Control / Decline; `createLocationBecomesUncontrolledEvent`. |
| `modules/php/States/bas/State_planningPhaseResolveSchemes04034.php` | Planning add-or-pass-to-move (`renownPlaced` / `pass` / `zombie`). |
| `modules/php/States/bas/State_planningPhaseResolveSchemes04034_2.php` | Renown source pick (`locationChosen` + `back`). |
| `modules/php/States/bas/State_planningPhaseResolveSchemes04034_3.php` | Adjacent dest (`locationChosen` + `back`). |
| `modules/php/States/bas/State_highDramaPhase04034.php` | Opponent choice; flatten `location` for description; zombie prefers lose control. |
| `modules/php/cards/bas/_04035.php` (Meeting of the Minds) | **Fixed dual Renown (Bazaar + Forum) + contingent Academic discard/Locker Risk pick + pressure Reaction.** Skip pick when no Academic or no eligible Risk. Initiative 83 / Panache -1 / Discovery. |
| `modules/php/cards/bas/reactions/Reaction_04035.php` | Pressure at Academic location (any pressurer) → +1 per Academic. `MEETING_OF_THE_MINDS_PRESSURE_TYPE`; count Academics fresh at calc time (not Claude-filtered list). |
| `modules/php/States/bas/State_planningPhaseResolveSchemes04035.php` | Combined discard+Locker chooseList (`ids` args). |
| `modules/php/cards/_7s5s/_01152.php` | Always-offer add-or-move-adjacent sibling (no fewest gate); Pass → move path. |
| `modules/php/cards/_7s5s/_01144.php` | Fewest-then-second-Add sibling (unique fewest / no ties). |
| `modules/php/cards/_7s5s/maneuvers/Maneuver_01110.php` | Wound vs location-uncontrolled button choice sibling. |
| `modules/php/cards/bas/_04044.php` (Adrift in the Wind) | **Two-different-locations Renown + Leader-at-uncontrolled +1 Finesse passive + Leader Reaction (challenge → uncontrolled).** Scaffold name was "Shallow Harbor" — art is Adrift. Initiative 65 / Panache 0 / Brawl+Relentless. |
| `modules/php/cards/bas/reactions/Reaction_04044.php` | Leader trait gate on `EventChallengeIssued`; `Controller != 0` + `canLocationBecomeUncontrolledBy`; Pass without `setUsed`. |
| `modules/php/States/bas/State_planningPhaseResolveSchemes04044.php` | Two-location planning resolve (`actCityLocationsForRenownSelected` — needs `PlayerActions.js` actionMap). |
| `modules/php/cards/bas/_04045.php` (Stand Your Ground) | **Docks-or-Bazaar Renown pick + En Garde Duelist unrefusable Combat challenge.** Init 81 / Panache -1 / Challenge+Relentless. Performer stays En Garde. |
| `modules/php/cards/bas/actions/Action_04045.php` | `STAND_YOUR_GROUND_CHALLENGE_TYPE`; no engage; reject throw + JS disable; issuer = owner controls challenger (mirror match); `EventGenerateChallengeThreat` actorThreat; destroy-during-duel score Renown (issuer's defender only). |
| `modules/php/States/bas/State_planningPhaseResolveSchemes04045.php` | Planning Docks/Bazaar pick (`actFromCardWithLocations`). |
| `modules/php/cards/tac/actions/Action_02061.php` | Unrefusable Combat challenge sibling (Risk; **does** engage in `stSetupChallenge`). |
| `modules/php/cards/_7s5s/actions/Action_01071.php` | Epee unrefusable + during-duel `IN_DUEL`/`CHALLENGE_TYPE` correlator sibling. |
| `modules/php/cards/_7s5s/_01143.php` (Contempt and Hatred) | Scheme-at-Home aura sibling (`isSchemeInPlay` + clear on `EventCardSentToLocker` + condition tooltip). |
| `modules/php/cards/_7s5s/_01120.php` (Pavel) | Character sibling: location-control → ±1 Influence (Claim / Uncontrolled / CardMoved listeners). |
| `modules/php/cards/tac/_02025.php` (Tea and Cakes) | **You Renown → pick opponent → opponent Renown** (any city; not required different). `Game::CHOSEN_OPPONENT` for next resolve state only. Plus Diplomat City Action. |
| `modules/php/States/tac/State_planningPhaseResolveSchemes02025.php` | Resolve state 1: your city Renown pick. |
| `modules/php/States/tac/State_planningPhaseResolveSchemes02025_2.php` | Resolve state 2: opponent buttons (`actFromCardWithId`). |
| `modules/php/States/tac/State_planningPhaseResolveSchemes02025_3.php` | Resolve state 3: opponent city Renown pick. |
| `modules/php/cards/bas/_04051.php` (A Shared Interest) | **Choose opponent → they Renown → you different Renown** + **Pattern F dual claim** (you then chosen player, different City locs). `$chosenOpponentId` / `$firstRenownLocation` / `$claimedLocation` on scheme + `updateCardObjectInDb`. Null-performer claims. Init 31 / Panache -1 / Bargain+Savvy / Neutral. |
| `modules/php/States/bas/State_planningPhaseResolveSchemes04051.php` | Resolve state 1: opponent buttons. |
| `modules/php/States/bas/State_planningPhaseResolveSchemes04051_2.php` | Resolve state 2: opponent Renown pick. |
| `modules/php/States/bas/State_planningPhaseResolveSchemes04051_3.php` | Resolve state 3: controller different-location Renown. |
| `modules/php/States/bas/State_planningPhaseEnd_04051.php` | Forced claim pick for controller (`locationIds` claimable). |
| `modules/php/States/bas/State_planningPhaseEnd_04051_2.php` | Forced claim pick for chosen opponent (exclude `$claimedLocation`). |
| `modules/php/cards/faf/reactions/Reaction_03005.php` | Null-performer `createLocationClaimedEvent` sibling (Reaction, not Forced). |
| `modules/php/cards/bas/_04052.php` (Motion to Delay) | **≤1 Renown location pick → Renown elsewhere** + **chosen location cannot be controlled** (`$ChosenLocation` + `setLocationCanBeClaimed` + `eventCheck` LocationClaimed; restore on locker — Leshiye idiom, scheme stays at Home) + **Forced HD End draw** when any opponent controls more city locs. Init 90 / Panache -1 / Bureaucracy+Authority / Neutral. Pass when no ≤1-Renown locs (`_01072`). |
| `modules/php/States/bas/State_planningPhaseResolveSchemes04052.php` | Resolve state 1: low-Renown location pick + Pass. |
| `modules/php/States/bas/State_planningPhaseResolveSchemes04052_2.php` | Resolve state 2: different-location Renown. |
| `modules/php/cards/_7s5s/_01126.php` (Leshiye) | Claim-lock sibling (`setLocationCanBeClaimed` + `eventCheck`); Leshiye moves onto the city — Motion to Delay does not. |
| `modules/php/cards/_7s5s/_01072.php` (Réputation Méritée) | Pass-when-no-eligible-location sibling (0 Renown filter). |
| `modules/php/cards/cad/_05William.php` (Syrneth Secrets) | **Fixed dual Renown (Docks + Bazaar) + Then move Academic + optional equip available Artifact paying costs + Pattern O City Action.** CAD prototype (plain strings). Equip offer armed on location confirm; `"05William_3"` queued from `EventCardMoved` at **MEDIUM** (not LOW — beats pending `EventResolveScheme`). `CHOSEN_LOCATION` stash. Crystal Eye Forced needs resolve-map `"01200"`. |
| `modules/php/cards/cad/actions/Action_05William.php` | Pattern O: Artifact buttons; engage attachment; move opposing non-Leader Home. |
| `modules/php/States/cad/State_planningPhaseResolveSchemes05William.php` | Planning Academic pick (`academicChosen`). |
| `modules/php/States/cad/State_planningPhaseResolveSchemes05William_2.php` | City dest (`locationChosen` + `back`). |
| `modules/php/States/cad/State_planningPhaseResolveSchemes05William_3.php` | Optional Artifact pick + Pass. |
| `modules/php/States/cad/State_planningPhaseResolveSchemes05William_4.php` | Pay to equip (equip-from-play UI). |
| `modules/php/States/cad/State_highDramaPhase05William.php` | HD Artifact button pick (`artifactChosen` + Back→DISPATCH). |
| `modules/php/States/cad/State_highDramaPhase05William_2.php` | HD opposing non-Leader pick (`targetChosen` + `back`). |
| `modules/php/cards/_7s5s/_01200.php` (Crystal Eye) | Forced on equip queues `"01200"` — phase-scoped copies include Approach, HD, duel, **and** `PLANNING_PHASE_RESOLVE_SCHEMES_01200` (William equip path). |
| `modules/php/cards/cad/_05SnowWhite.php` (Wildcall) | **Fixed dual Renown (Docks + Forum) + Sorcerer Planning-End muster Orel/Volk from out of play + Animals exempt from Crew Cap while scheme at Home.** CAD prototype (plain strings). No resolve/Planning-End GameState (button-only Reaction). `Command` in TraitNames. |
| `modules/php/cards/cad/reactions/Reaction_05SnowWhite.php` | Planning-End Sorcerer Reaction: buttons Muster Orel/Volk/Pass; `ISorcererAbility`; createCardInLocation or locker/discard remuster at Home; `getAllCards()` not private `$cards`. |
| `modules/php/theah/reactions/Reaction_CrewCapLimit.php` | Crew Cap sink buttons + remaining use `characterCountsAgainstCrewCap` (Wildcall Animal exempt). |
| `modules/php/cards/tac/_02031.php` (Lucas Doomed) | `createCardInLocation` from out of play sibling (Damned into locker). |
| `modules/php/cards/cad/_05Nevermore.php` (The Raven's Designs) | **Fixed Docks Renown + Villain Planning-End Reaction (opponent musters Klim) + Leader City Action (draw = Artifacts).** CAD prototype (plain strings). No GameStates. Initiative 13 / Panache -1 / Villainous+Hunt. |
| `modules/php/cards/cad/reactions/Reaction_05Nevermore.php` | Planning-End Villain Reaction: opponent buttons + Pass; muster Klim for opponent with OwnerId=scheme controller; create or remuster; Heart/in-play Name Gate. |
| `modules/php/cards/cad/actions/Action_05Nevermore.php` | Pattern H Leader City Action: draw = controlled Artifact count; clamp to drawable. |
| `modules/php/cards/cad/_05Hacked.php` (Stolen Schematics) | **When-Revealed Academic→copy opponent scheme (Home or Locker) OR non-Academic Renown.** CAD prototype. Gary same-Id swap; `card_type` stays `05Hacked`; `STOLEN_SCHEMATICS_COPY` + EventHub dusk revert. Initiative/Panache 0 / Discovery+Stealth. |
| `modules/php/States/cad/State_planningPhaseResolveWhenRevealed05Hacked.php` | First When-Revealed player-pick GameState (`2405024`); chooseList from `args.cards`. |
| `modules/php/States/cad/State_planningPhaseResolveSchemes05Hacked.php` | Non-Academic Renown city pick (`2605024` / `"05Hacked_2"`). |
| `modules/php/cards/cad/_05Scallywag.php` (Friends at Sea) | **Fixed dual Renown (Forum + Docks) + Reaction (opponent Leader wound from your challenge/duel → Muster Pirate from Approach engaged).** CAD prototype. Init 21 / Panache +1 / Daring+Camaraderie. No resolve GameState (Text was **or**, Eddie updated to **and**). |
| `modules/php/cards/cad/reactions/Reaction_05Scallywag.php` | `EventCharacterWounded`; duel = you control a participant + wounded Leader is a participant (either seat); Approach Pirate buttons; capture Leader location; muster then engage. |
| `modules/php/cards/cad/_05Hung.php` (The Measure of a Man) | **Fixed Forum Renown + pick another + Attire discard into hand + Merchant Reaction (pressure: count only Attire-equipped).** CAD prototype. Init 51 / Panache -1 / Fashion+Commerce. Resolve ids `2605101*` (William owns `2605010*` for stub CardNumber 10). `MEASURE_OF_A_MAN_PRESSURE_TYPE` filters `$charactersAtLocation` (Claude/Meritee slot). |
| `modules/php/cards/cad/_05Bloodbond.php` (Il Taglio che Lega) | **Forum Renown + pick another + up-to-3 Thugs shuffle + End-of-Dusk Reaction (lose Brute + Leader +1 Crew Cap).** CAD prototype. Init 29 / Panache +1 / Oath+Conscription. Resolve `2605006*`. Sync deck insert then shuffle. Leader `BLOODBOND_ACTIVE` arm + Theah locker PhaseEnd delivery + fail-closed exception. Cap before LostBrute; clear on EndOfDay. |
| `modules/php/cards/cad/reactions/Reaction_05Bloodbond.php` | Dusk PhaseEnd Reaction: hand ≤3 cost; Brute buttons or Cap-only Resolve; Pass clears arming without setUsed. |
| `modules/php/cards/cad/_05Bloodpact.php` (Signed in Blood) | **Two-different-locations Renown + Pattern P Action** (wound → reveal top 6 → may lose control to recruit revealed Mercenary at -1 + Parley; sink rest). CAD prototype. Init 54 / Panache 0 / Bargain+Duress. Resolve `2605007`; HD `405007*`. `"this location"` = lost-control loc. Custom `BLOODPACT_RECRUIT_TYPE`; engage on Parley in commit; Parley offer `!Engaged && !Mercenary`; PAY via `"05Bloodpact_pay"` after HD_EVENTS drain. |
| `modules/php/cards/cad/actions/Action_05Bloodpact.php` | Pattern P: SchemeAction + in-play performers; REVEALED_CARDS peek; lose-control pool; commit unclaim+place+sink+engage; DISCOUNT = parley + 1. |
| `modules/php/States/cad/State_planningPhaseResolveSchemes05Bloodpact.php` | Two-location Renown (`actCityLocationsForRenownSelected` — needs `PlayerActions.js` actionMap). |
| `modules/php/States/cad/State_highDramaPhase05Bloodpact.php` | Merc chooseList + Pass (`mercenaryChosen` / `pass`). |
| `modules/php/States/cad/State_highDramaPhase05Bloodpact_2.php` | Lose-control location (`locationChosen` / `recruitNoParley` → HD_EVENTS / `back`). |
| `modules/php/States/cad/State_highDramaPhase05Bloodpact_3.php` | Parley Yes/No (`parleyChosen` → HD_EVENTS / `back`). |
| `modules/php/cards/_7s5s/reactions/Reaction_01006.php` | Constanzo lose-Brute at PhaseEnd sibling (character host — still in play). |
| `modules/php/cards/cad/reactions/Reaction_05Hung.php` | Merchant gate at pressured location; Use/Pass; Attire filter flag. |
| `modules/php/States/cad/State_planningPhaseResolveSchemes05Hung.php` | Planning other-than-Forum location pick. |
| `modules/php/States/cad/State_planningPhaseResolveSchemes05Hung_2.php` | Planning Attire discard chooseList + Pass. |
| `modules/php/cards/cad/_05Rum.php` (X Marks the Spot) | **Place scheme on city + Renown elsewhere + Pirate Finesse pressure → Unique Attachment deck search / pay equip.** CAD prototype. Init 6 / Panache +1 / Daring+Camaraderie. CardNumber 24 stub — resolve `2605241` / HD `405241` (Hacked/Scallywag/Quack own natural 24 ids). |
| `modules/php/cards/cad/actions/Action_05Rum.php` | Full `isAvailableToPlayer` override (city-placed scheme); Pirate+Finesse at `$ChosenLocation`; private chooseList; deck→hand→`PAY_STATE_EQUIP_ATTACHMENT`; Pass when none equippable; shuffle after search. |
| `modules/php/States/cad/State_planningPhaseResolveSchemes05Rum.php` | Planning city pick for place (`locationChosen` → state 2). |
| `modules/php/States/cad/State_planningPhaseResolveSchemes05Rum_2.php` | Renown elsewhere + `EventSchemeMovedToCity` (`locationChosen` / `back` / `zombie`). |
| `modules/php/States/cad/State_highDramaPhase05Rum.php` | Private Unique Attachment chooseList (`attachmentChosen` / `pass`). |
| `modules/php/States/cad/State_highDramaPhase05Rum_2.php` | Pay-to-equip hand wealth (Corncob_3 idiom). |
| `modules/php/cards/tac/_02045.php` (Path to Poluchatel) | Place-on-city sibling (outermost + two Renown; Sorcerer Influence → trait-to-hand, no equip). |
| `modules/php/cards/cad/_05Aurora.php` (Aurora) | **Fixed dual Renown (Bazaar + Forum) + unequipped-enemies-at-Docks −1 Influence aura + two identical equip-discount Reactions.** CAD prototype. Init 18 / Panache 0 / Bargain+Market. CardNumber stub 13 collides with Wildcall — no GameState ids needed. Aura: `AURORA_INFLUENCE_REDUCTION_CONDITION` + CardMoved from/to + Equipped/Unequipped + locker clear. |
| `modules/php/cards/cad/reactions/Reaction_05Auroraa.php` | `IPayTimeCostDiscount` on `EventEnteringPayState` / `PAY_STATE_EQUIP_ATTACHMENT`; Docks control + printed WealthCost>0 gates; Activate/Pass; sibling `deleteTransitionEvents($other->Id)` when cost floors to 0. |
| `modules/php/cards/cad/reactions/Reaction_05Aurorab.php` | Empty subclass of Auroraa — distinct ClassId for dual printed Reactions. |
| `modules/php/cards/_7s5s/reactions/Reaction_01116b.php` (Yevgeni) | Canonical EnteringPayState Activate discount (any non-Character pay); retarget/`IPayTimeCostDiscount` for Kaj Back. |
| `modules/php/cards/faf/reactions/Reaction_03013.php` (Daniella) | Faith/Sorcery-scoped EnteringPayState Activate sibling of Yevgeni. |

