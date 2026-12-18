> Part of **create-risk**. Open from [SKILL.md](SKILL.md) only when the shape table routes here — keep WHYs intact; do not summarize away regression traps.

## State Wiring (`states.inc.php`)

For Pattern A City Actions, add a transition entry under `HIGH_DRAMA_PLAYER_TURN_EVENTS.transitions`. Most Risk City Actions that issue challenges use the shared chooser:

```php
"NNNNN" => States::HIGH_DRAMA_CHALLENGE_ACTION_CHOOSE_TARGET,
```

If your Action transitions to a custom sub-state for a non-challenge effect, add a `States::HIGH_DRAMA_PLAYER_TURN_NNNNN` constant in `States.php` plus a state definition in `states.7s5s.php` (or a GameState class in `States/<expansion>/`). State ID convention: `4` + `CardNumber` zero-padded (e.g., `_03008` → `403008`). Don't engineer around hypothetical CD-card collisions. (Memory feedback.)

For Pattern C Maneuvers that transition to a sub-state (e.g., `Maneuver_01115`), add an entry under the duel's resolve-maneuver transition map and define the state. Mirror `Maneuver_01115`'s wiring.

**Miyato/Ota mirror (`DUEL_CHOOSE_TECHNIQUE_EVENTS`):** when a Maneuver queues or stacks a card-specific transition (`createTransitionEvent(..., "NNNNN", …)`) from `EventManeuverActivated` (including alternate/waived-cost entry transitions like `"03035_2"`) or `EventResolveManeuver`, also add `"NNNNN" => States::DUEL_RESOLVE_MANEUVER_NNNNN` under `DUEL_CHOOSE_TECHNIQUE_EVENTS.transitions`. WHY: `Technique_02043a` (Miyato and Ota) clones the Maneuver and re-fires Activate→Resolve→Calc while still draining choose-technique EVENTS — without the key, any transition triggered during Activate or Resolve throws an impossible transition. Also ensure `$owner` isn't assumed to be a `Risk`/`Attachment` (on the clone it is Miyato and Ota), re-check empty-pool preconditions inside handlers (the first execution may have drained the pool), and persist multi-round/rest-of-duel effects via a `Game` global + `EventHub`/`Theah` hook since the combat card goes to The Locker at EndOfRound and the clone is removed at NewRound (`Maneuver_01135`, `Maneuver_01129`).

**Katain DeWinter (`Reaction_02011`) for `Ranged` Risks:** if the Risk has the **`Ranged`** trait, every Action, Maneuver, or Reaction on it must implement `IRangedAbility`, emit `EventRangedAbilityPlayed` with the chosen performer's `Character->Id` (prompt `choosePerformer` if >1 qualify; never hardcode `$performers[0]`), be added to `Reaction_02011`'s allow-list (and `canCopyAbility()` if it targets), skip costs under `$this->IsEffectsOnlyCopy` without assuming `$owner` is a `Risk`, and use stackable map globals for pressure modifiers (see `.cursor/rules/ranged-katain-compatibility.mdc`).

**Harpoon (`_03064`) / Shackles (`_03066`) for swap or move Risks:** any Maneuver, duel-reachable Reaction, or Forced combat-card effect that swaps a duel participant or moves a character must follow `.cursor/rules/harpoon-swap-move-compatibility.mdc` (check `Game::HARPOON_CONDITION` / `Game::SHACKLES_CONDITION`; pure swaps/moves throw `UserException` at `EventManeuverActivated`; "move both participants" checks both + `eventCheck()`s both moves before queueing either; pure-move Reactions filter movers and `eventCheck()` before pay/`setUsed`; multi-effect / Forced cards keep non-move effects without false move logs). For **any** High Drama Risk Action or Reaction that moves a character, also follow `.cursor/rules/shackles-move-compatibility.mdc`: filter `! $character->cannotMove()` for pure-move/move-dependent targets & performers, never call `$theah->eventCheck($moveEvent)` directly inside `handleEvent()`, and let independent non-move effects still resolve ("do as much as possible").

For Pattern C.5 "you choose their combat card" hijacks, wire under **`DUEL_GAMBLE_REVEALED_EVENTS.transitions`** (after reveal), not resolve-maneuver. State id convention near the choose family: `5270NNNNN` (see `States::DUEL_CHOOSE_GAMBLE_CARD_03047`).

**Shared challenge target chooser Back button:** `highDramaChallengeActionChooseTarget` in `OnUpdateActionButtons.js` shows Back **only** when `args.challengeType == NORMAL_CHALLENGE_TYPE` (plus special back transitions for Triskelion/Epee/Cavalier Hat). If your Action pays an irreversible cost in a card-specific sub-state **before** wiring `"NNNNN_2"` → `HIGH_DRAMA_CHALLENGE_ACTION_CHOOSE_TARGET`, do **not** use `NORMAL` — mint a card-specific type and guard `FrameworkActionsTrait::actBack` (Pattern B.6 / `_04019`).

For Pattern D.5 deck-reveal Reactions that must show chooseList **before** Use/Pass, also wire under **`DUEL_GAMBLE_REVEALED_EVENTS.transitions`** with a distinct key (`"04010"`). State id: `52730NNNNN` (see `States::DUEL_GAMBLE_REVEALED_04010 = 527304010`). Use `createTransitionEvent` (priority 8), **not** `createReactionTransitionEvent` (priority 6 → early `playerReaction` before chooseList). Both Use and Pass must return to `DUEL_GAMBLE_REVEALED_EVENTS` so leftover transitions (C.5 `"03047"`) and `endOfEvents` → choose still run. Public `cards` via `getArgsFromReaction` + `argsForState`. JS: display-only chooseList + Use/Pass (mirror `duelChooseGambleCard_03047` enter/leave). On the Risk class, `addCardToWorld($this)` before `actFromCard*` so deck-card `setUsed` persists.

### GameState class vs legacy array state

Two formats coexist for sub-state definitions:

- **Legacy array** in `states.7s5s.php` (e.g., `States::HIGH_DRAMA_PLAYER_TURN_01059`). Supports `""` as the default unnamed transition; the Action calls `$game->gamestate->nextState()` (no arg).
- **GameState class** in `modules/php/States/<expansion>/State_highDramaPhase<NNNNN>.php` (e.g., `State_highDramaPhase03009`, `State_highDramaPhase03cd01_2`). Uses **named transitions** in the `transitions:` array (e.g., `"locationChosen" => HIGH_DRAMA_PLAYER_TURN_EVENTS`); the Action must call `$game->gamestate->nextState("locationChosen")` to match the named key. Don't use `""` as a transition key on GameState classes.

For new card work, prefer the GameState class format. Model after `State_highDramaPhase03009` for a single-step location-chooser, or `State_highDramaPhase03cd01_2` for one with an `actBack` to a previous sub-state.

```php
class State_highDramaPhase<NNNNN> extends GameState
{
    function __construct(protected Game $game)
    {
        parent::__construct($game,
            id: States::HIGH_DRAMA_PLAYER_TURN_<NNNNN>,
            type: StateType::ACTIVE_PLAYER,
            name: "highDramaPhase<NNNNN>",
            description: clienttranslate('${actplayer} is choosing options to perform an Action.'),
            descriptionMyTurn: clienttranslate('<Card Name>') . clienttranslate(': ${you} must choose ...:'),
            transitions: [
                "zombie" => States::HIGH_DRAMA_PLAYER_TURN_EVENTS,
                "locationChosen" => States::HIGH_DRAMA_PLAYER_TURN_EVENTS,
            ],
            updateGameProgression: false,
            initialPrivate: null,
        );
    }

    public function getArgs(): array { return $this->game->argsForState(); }

    #[PossibleAction]
    public function actFromCardWithLocations(string $locations): void { $this->game->actFromCardWithLocations($locations); }

    public function zombie(int $playerId): void { $this->game->gamestate->nextState("zombie"); }
}
```

`actFromCardWithLocations` (string-encoded JSON array of location names) dispatches into the framework, which calls your Action's `actFromActionWithIds(Game $game, int $state, string $stateName, array $ids)` with `$ids[0]` being the chosen location string.

## JS State Hooks

When you add a card-specific sub-state, you usually need three matching JS handlers. For the **`modules/js/On*.faf.js`** files (mirrored for `_7s5s` and `tac`):

- **`OnEnteringState.faf.js`** — under the `methods` map, add `'highDramaPhase<NNNNN>': () => { ... }`. Highlight the performer, make valid targets selectable, stash chosen ids into `this.clientStateArgs` for cleanup.
- **`OnUpdateActionButtons.faf.js`** — add a confirm button. For location chooser: `this.addActionButton('actCityLocationsSelected', _('Confirm Location'), () => this.onCityLocationsSelected());` + `dojo.addClass('actCityLocationsSelected', 'disabled');`. For card chooser: `actChooseCardSelected` + `onChooseInPlayCardConfirmed`.
- **`OnLeavingState.faf.js`** — undo highlights / `resetCityLocations()` / clear `this.clientStateArgs`.

Pattern reference for the trio: `highDramaPhase03cd01_2` (Penya — location chooser with both performer and target highlight) and `highDramaPhase03009` (single-performer + location-chooser).

**Home in a locationIds list (Pattern B.14 / `_05Refuge`, also `_03032` / `_03055` / scheme endcaps):** when `args.locationIds` may include `LOCATION_PLAYER_HOME`, branch in OnEnteringState — `makeHomeEndcapMarkerSelectable()` for Home, `makeCityLocationSelectable` for Cities. City-only selectable leaves Home unclickable. `resetCityLocations()` already clears the Home endcap class. CAD buttons stay plain strings (no `_()`).

**Multi-player hand discard** (Pattern B.5 / Denounced `_04005_2` / Patricia `_01095`): GameState is `MULTIPLE_ACTIVE_PLAYER`. Entering: `setPlayersMultiactive($playerIds, "multipleOk")` — **all** discarders are active concurrently (BGA does **not** pass a single turn around). Leaving each player: `setPlayerNonMultiactive($playerId, 'multipleOk')`. JS: `factionHand.setSelectionMode('single')` + `actChooseDiscardCard` / `onCardDiscarded` + `EventHandlers.js` enable when selection length &gt; 0. Mirror `highDramaPhase04005_2` / `highDramaPhase04018_2`.

**Engage / Decline buttons when decline has a concrete stake (Pattern B.7 / Yield `_02020_3` / Pattern A.15):** prefer labeled `Engage` + `Decline and Claim` / `Decline and Wound` / **`Decline and Move`** over a generic Pass when the alternate effect is claim/wound/forced move — opponent must see the stake. Wrath `_01034` Pass is fine when the alternate is soft (en garde your performer). bas/faf/tac `OnUpdateActionButtons`: `actFromCardWithId` `{id: 1}` / `{id: 2}`. Highlight both performer and target on enter (Yield `02020_3` shape). **A.15** adds a third location-chooser state after Decline (`_2`→`_3` **direct** when same active player; already-Engaged path uses EVENTS `"NNNNN_3"`).

**Character chooser → Engage/Decline → location chooser (Pattern A.15 / `_04049`):** step 1 → EVENTS (player swap to target controller). Step 2 Engage → EVENTS; Decline → `_3` direct. Step 3: `actFromCardWithLocations` + location-chooser JS (highlight performer + target). Wire **all three** keys under `HIGH_DRAMA_PLAYER_TURN_EVENTS` (already-Engaged needs `"NNNNN_3"` without visiting `_2`). No Back on `_3` once they declined / were forced to move.

**Character chooser → location chooser with Back (Pattern B.8 / `_04028`, also `_02025`):** step 1 GameState transitions `characterChosen` **directly** to `_2` (not through EVENTS). Only `"NNNNN"` needs an entry under `HIGH_DRAMA_PLAYER_TURN_EVENTS.transitions`. Step 2: `actBack` + `actFromCardWithLocations`; highlight performer + target as chosen on enter; mirror `highDramaPhase02025_2` JS.

**Attachment chooser → equip-host chooser → wealth pay (Pattern B.9 / `_04029`, steal side mirrors `Maneuver_01113`; host re-point mirrors `05Teens`; pay side mirrors `01113_3`):** step 1 GameState: attachment **name buttons** from `args.attachments[]` (`OnUpdateActionButtons` `forEach` → `actFromCardWithId` — same as `highDramaPhase04019`, not in-play card highlight). `nextState("attachmentChosen")` → `"NNNNN_2"`. Step 2: in-play character highlight (`args.ids` at Merchant location) + Confirm; on confirm re-point `CHOSEN_PERFORMER` then enter pay → `"NNNNN_3"`. Step 3: `actPayForCards` + `onPaymentConfirmedFromCard` + `EventHandlers.js` `payForCard` on `highDramaPhaseNNNNN_3`. 0-cost equip confirms with empty selection. Wire `"NNNNN"` / `"NNNNN_2"` / `"NNNNN_3"` under `HIGH_DRAMA_PLAYER_TURN_EVENTS`.

**Skip the JS trio** when the chooser lives entirely in `playerReaction` button properties (Pattern D.1 / D.1.1 — e.g. Confusion `_03068` character then city-location buttons). Those need no GameState and no On*.js handlers; inventing Action-style board-highlight scaffolding is a regression trap.

## Pre-Commit Hook Compliance

The `.githooks/pre-commit` hook checks staged PHP files. Risk-related rules:

| Class shape | Required literal strings |
|---|---|
| `extends RiskCityAction` | `createActionResolvedEvent` somewhere in the file (the comment `// createActionResolvedEvent() is called when the challenge is resolved` satisfies the hook for challenge-issuing actions where resolution fires it elsewhere). |
| `extends RiskAction` | Same as RiskCityAction. |
| `extends Maneuver` | An `EventManeuverCanceled` handler OR the comment `// EventManeuverCanceled handler not needed`. |
| `extends RiskReaction` | `Location == Game::LOCATION_HAND` check, plus `$this->setUsed(` and `$this->isAvailable(` literal calls. |
| `extends CardReaction` / `AttachmentReaction` | `$this->setUsed(` and `$this->isAvailable(` — **no** hand guard (Pattern D.5 deck-reveal uses this). |
| `implements ISorcererAbility` | `createSorcererAbilityStartEvent()` AND `createSorcererAbilityPlayedEvent()` literal calls. |
| Mixing `IAbilityThatTargetsCharacters` and `IAbilityThatTargetsCards` on the **same** class | **Forbidden** — split into separate ability classes if the card text demands both. |

A Risk card that both extends `Risk` AND has Actions/Maneuvers/Reactions in separate files means the hook runs per-file: the Risk class itself has no Action/Reaction lint, but each ability file is checked independently.

## Style / Memory Notes

- `getActivePlayerName()` is deprecated — use `$game->getPlayerNameById($id)`.
- `BgaUserException` is deprecated — throw `\Bga\GameFramework\UserException`.
- PHP: PSR-12, 4-space indent, braces on their own line.
- Namespaces:
  - Risk class:   `Bga\Games\SeventhSeaCityOfFiveSails\cards\<expansion>`
  - Action:       `...\cards\<expansion>\actions`
  - Reaction:     `...\cards\<expansion>\reactions`
  - Maneuver:     `...\cards\<expansion>\maneuvers`
- **State ID convention:** `4<NNNNN>` for High-Drama player-turn states owned by a card. (Memory feedback.)
- **"Opposing"** means BOTH different controller AND same location.
- **Modified stats** (`ModifiedInfluence`, `ModifiedFinesse`, …) — use these for live comparisons, not the printed base values.
- **Traits in `TraitNames::$TraitsJson`** — add missing ones in alphabetical order. Stub hygiene: `Bureaucracy` not `Beauracracy`; Montaigne faction stubs sometimes typo `Montagne` — fix to `Montaigne`.
- **Typed PHP parameters required.** Every function/method signature must declare a type for every parameter — no bare `$foo`. Use concrete types (`Card $owner`, `Character $performer`, `Game $game`, `Theah $theah`, `Event $event`, `int $cardId`, `string $reactionId`). Add the `use` import.
- **"Strega" / "Mercenary" / "Diplomat" / "Duelist" / etc.** are **mechanical performer-trait gates**, not flavor. Enforce via `hasTrait("Strega")` on the performer / `getDuelRoundActor()`. They are NOT Sorcerer abilities — do NOT `implement ISorcererAbility` for them. Only the literal "Sorcerer" keyword triggers `ISorcererAbility`. They can stack.
- **`IRiskThatTargetsCharacters` / `IAbilityThatTargetsCharacters`** — mark when printed text says **"Target"/"target"** and the chooser is a **character** (Rules Team + Cesca `Reaction_01008`). **Attachment** choosers → `IAbilityThatTargetsCards` on the ability only (B.9 `_04029`, Robbery `Action_01113`) — do **not** mark the Risk for Cesca. The interface is not merely "has a character chooser UI" — `_03060` heals "another character" without "target", `_03069` swaps with "your other character" without "target", and both must **not** implement either (and must not be on Cesca's copy whitelist). Compare `_01083`, `_01115`, `_03008`, `_03011`, `_03034`. Skip for location-only / hand-discard / fixed-trigger choosers.
- **CAD / alphanumeric ids (`_05Glass` / `_05Glass51`):** `getCardClassName` routes `'05' => 'cad'` and prefixes `_`, so the file **must** be `_05Glass.php` / `_05Glass51.php`. ExpansionNumber `5`; Actions/Maneuvers under `cards/cad/actions/` / `maneuvers/`; HD states (when needed) in `States/cad/` with ids `405NNN` and transitions like `"05Glass"` / `"05Glass51"`; JS in `*.cad.js`. Prototype CAD test cards: **plain strings** — no `clienttranslate` / `_()` on card, ability Names, notifies, or GameState descriptions until translators are invited (same as Forsythe / Overcoat / Volk). Pattern A.17 Glass needs **no** states/JS (shared `pressureLocation`). Image may be `05Glass.v5.jpg` / `05Glass.v5.1.jpg`. `CardNumber` may collide across named CAD cards — keep any state constants unique anyway. **`card.card_type` is `varchar(16)`** — RiskAttachment / flip / clone classNames must fit (`05Shakedown_Att`, `05TimebombB`, `05Glass51`; not `05Shakedown_Blackmail` / `05TimebombFlipped`).
- **Pattern A.17 pressure → claim/unclaim:** no card-specific GameState. Unclaim success path must check `getControllerForLocation != 0` before `canLocationBecomeUncontrolledBy` (helpers do not encode control — same C.10).

