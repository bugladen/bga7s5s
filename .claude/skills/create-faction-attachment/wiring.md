> Part of **create-faction-attachment**. Open from [SKILL.md](SKILL.md) only when the shape table routes here - keep WHYs intact; do not summarize away regression traps.

## Pre-Commit Hook (relevant subset)

`.githooks/pre-commit` enforces, for files you touch in the attachment patterns above:

| Pattern | Required |
|---|---|
| `extends AttachmentAction/CardAction/...` | `createActionResolvedEvent()` somewhere in the class |
| `extends CardReaction/AttachmentReaction` | `$this->setUsed(` AND `$this->isAvailable(` |
| `extends AttachmentReaction` | additionally `$this->ownerIsAttached(` |
| `extends Maneuver` | handle `EventManeuverCanceled` (or add the literal comment `EventManeuverCanceled handler not needed`) |
| `extends Technique` | handle `EventTechniqueCanceled` (or add the literal comment `EventTechniqueCanceled handler not needed`) |
| `implements ISorcererAbility` | both `createSorcererAbilityStartEvent()` and `createSorcererAbilityPlayedEvent()` |
| Calls `createAttachmentEquippedEvent()` | Must also call `getRequiredAttachTargetId()` *in the same file* (concerns the Action that performs the equip, not the attachment being equipped) |
| **Forbidden in `AttachmentAction` subclasses** | `setUsed` / `resetPlayerPassCount` / `announceAction` — these run centrally |
| **Forbidden anywhere** | implementing both `IAbilityThatTargetsCharacters` and `IAbilityThatTargetsCards` on the same class |

The attachment card class itself (the file under `cards/<expansion>/_NNNNN.php`) usually has none of these checks active — the hook focuses on Action/Reaction/Technique/Maneuver files.

## Style / Memory Notes

- `getActivePlayerName()` is deprecated — use `$game->getPlayerNameById($id)`.
- `BgaUserException` is deprecated — throw `\Bga\GameFramework\UserException`.
- PHP: PSR-12, 4-space indent, braces on their own line.
- **Typed PHP parameters required.** Every function/method signature must declare a type for every parameter — no bare `$foo`. Use concrete types (`Card $owner`, `Character $performer`, `Game $game`, `Theah $theah`, `Event $event`, `int $cardId`, `string $reactionId`). Add the `use` import.
- **Traits in `TraitNames::$TraitsJson`** — add missing ones in alphabetical order.
- **"Opposing"** means BOTH different controller AND same location.
- **`CanEquipToOpponents`:** HD Equip stores the equip **target** in `CHOSEN_PERFORMER` (including City opponents — not opposing Home; `LOCATION_PLAYER_HOME` is shared). After equip, `EventHub` sets `$attachment->ControllerId` to the **equipping player** — not the victim. "Less Stat than your performer" → same-location **City** ally with greater `Modified*` + `cardInCity` (`_03066`); do not invent a two-step Equip UI by default. See Pattern A.
- **Equip-discount "opponent equips" footgun:** key off `$attachment->ControllerId`, not `$performer->ControllerId` — performer is the target under CanEquipToOpponents (`_03063` Smuggling Run fix). Makepeace `_01092` has different printed wording — don't copy blindly.
- **"Strega" / "Mercenary" / "Diplomat" / etc.** are **mechanical performer-trait gates**, not flavor. Enforce via `hasTrait("Strega")` on the chosen performer. They are NOT Sorcerer abilities. Only the literal "Sorcerer" keyword triggers `ISorcererAbility`. They can stack.
- **"Action" vs "City Action" performer scope:** "City Action:" restricts performers to characters in the city (`cardInCity`); plain "Action:" includes characters at Home. There is **no** `AttachmentCityAction` — gate manually on `AttachmentAction`. (Memory feedback.)
- **"Covert Action":** still `AttachmentAction`. Add uncontrolled City gate (`!$getCityLocation(...)->isControlled()`) on availability and resolve — Reminder may be omitted. Not the same as City Action. See Pattern C / `_05Forsythe`. Character Covert pressure/claim lives in create-character (`Action_05Overcoat`) — do not paste onto attach-only "engage + move adjacent Renown" text.
- **"Engage this card" vs "Engage the equipped performer":** engage `$attachment->Id` vs `$owner->Id`; gate availability on the matching card's `Engaged`. Move effects that accompany an attachment engage cost use `createCardMovingEvent(..., engage=false)`.
- **"a location" vs "City location" destinations:** literal "City" → city slots only. Unqualified "a location" → include `LOCATION_PLAYER_HOME` when the filter can match. JS must use `makeHomeEndcapMarkerSelectable` for Home — do not copy city-only enter handlers from `03032`/`03045`. **Exception:** Home has no Renown track. "More Renown than current" can never match Home — omit it and keep JS city-only (`04cd01`), even if the text says "a location" (`Action_04036b`).
- **Two printed Actions:** `Action_NNNNNa` / `Action_NNNNNb` + separate HD GameStates when dest filters or resolve differ (`_04036`). Shared picker hides which effect is resolving. Both "Engage this card" → `$attachment->Engaged` is the only shared gate.
- **Renown relocate out ("from this location"):** dest picker only; source is `$owner->Location`. Do **not** copy Aldo `Action_01007` (that picks the from-location). Batch `Moving` + `Removed` + `Added(..., isMove=true)` with one `getNextEventBatchId()`. Gate current `Renown > 0`.
- **Renown relocate in ("adjacent Renown to this location"):** from-picker = adjacent with Renown > 0; dest fixed to host. Inverted from Ciphered Tome a. See `_05Forsythe`.
- **CAD / alphanumeric ids (`_05Forsythe`):** `getCardClassName` routes `'05' => 'cad'` and prefixes `_`, so the file **must** be `_05Forsythe.php` (not `05Forsythe.php`). ExpansionNumber `5`; HD states in `States/cad/`; JS in `*.cad.js`; transition/const use the full id string; state ids `405NNN`. Prototype CAD test cards: plain strings — no `clienttranslate` / `_()` until translators are invited. **This includes `$theah->game->translate(...)` in event `explanations[]` and `notify` templates** — copied Technique/gamble snippets (`_04017`, `Technique_PlusOneThrust`, `_04006`) wrap explanations in `translate()`; strip it and use bare `sprintf("%s: …", …)` (`_05Robin`). Only do this when the user says it's a test/prototype card; otherwise keep translation. `CardNumber` may collide across named CAD cards — keep state constants unique anyway.
- **New GameState-class HD states** (`State_highDramaPhaseNNNNN` under `States/<expansion>/`): register the constant in `States.php` and `"NNNNN"` on `HIGH_DRAMA_PLAYER_TURN_EVENTS` in `states.inc.php`. Do **not** add a parallel block in `states.7s5s.php` (old 7s5s array). a/b ids: `4040361` / `4040362` (mirror `4030381` / `4030382`).
- **Self-trait destination hazard:** if this attachment *is* the trait the destination looks for (Artifact, etc.), exclude the performer's current location or every destination list includes a no-op stay.
- **"Available or equipped" attachments:** `getAvailableAttachmentsAtLocation` (unattached) **and** walk `character->Attachments` at the location. Skip `FakeAttachment`.
- **"Gambling Technique/Maneuver"** is a duel-round gate (`DUEL_GAMBLED` + actor identity), not a trait. See Pattern E.
- **Passive gamble reveal ≠ Gambling Technique.** "When the equipped character gambles, reveal an additional card" is B''' on the attachment. A co-printed `<b>Technique:</b>` stays normal unless the keyword says Gambling (`_04017`).
- **"If your participant is a Trait…"** inside Technique text = Resolve-time effect gate only — not `isAvailableToPlayer`, not Pattern A (`Technique_04017`).
- **Adversary discards a card:** Maya hand picker (`01093` / `03039` / `04017`) — `createTechniqueTransitionEvent` + attachment `sourceId` + empty-hand notify. Not reveal-then-discard (`_03043`), not cancel-unless-discard (`_03044`).
- **Deferred EndOfRound Technique effects** ("at the end of your round"): public `$IsActive` + `EventDuelEndOfRound.actorId == owningCharacter->Id`; `createThreatModifiedEvent(1, 1)` for both participants. Clear only on fire / cancel / DuelEnd — not every EndOfRound. Not a `Game::*_CONDITION`. See Pattern E / `_04016`.
- **"After a \<Trait\> equips this card"** = Reaction offer gate on host traits (`Reaction_04016`). **"May only equip to \<Trait\>"** = Pattern A. Do not conflate.
- **Remainder-of-duel conditions** (Harpoon `_03064`): stamp `Game::*_CONDITION` on the character; JS constant string must match PHP exactly; Started/Ended notifs update `card.conditions` + `refreshTooltipForCard`. Swap blocks belong in `swapParticipantsInDuel` (pre-mutate), not on `*Swapped` events. Deferred move/swap abilities need activate-time `eventCheck` so the UI explains failure instead of hanging mid-picker. For **any** new attachment ability that swaps or moves a character during a duel (Techniques, Maneuvers, duel-reachable Reactions), follow `.cursor/rules/harpoon-swap-move-compatibility.mdc`. See Pattern E.
- **While-equipped conditions** (Lodestone `_03065`, Shackles `_03066`): same JS/condition plumbing, but stamp on `EventAttachmentEquipped` / clear on `EventAttachmentUnequipped` (not DuelEnd). Enforce in `Character::eventCheck`. Scope matters: Lodestone = opponent Home moves via `sourceId` ControllerId (**never** `initiatingPlayerId`); Shackles = all moves + `unstoppable`, no swap gate. Move-only → activate-time on movers only (skip `01063Swap` / `03013`). See Pattern B''. For **any** new attachment Action or Reaction that moves a character, follow `.cursor/rules/shackles-move-compatibility.mdc` (`! $character->cannotMove()`, no direct `eventCheck($moveEvent)` in `handleEvent()`, and "do as much as possible" for multi-effect cards like `Action_01046a`).
- **Duel-scoped conditional** (Assassin's Garb `_04006`, Pattern B'''): not a keyword ability — keep on the attachment class. Do **not** use constructor `*Modifier`. Stat = applied flag + `createCharacter*ModifiedEvent` (Benci); gamble +1 = `getNumberOfGambleCardsToReveal` (Gallegos). Unequip undo uses `$event->characterId` because EventHub zeroes `AttachedToId` first. Wound/heal needs `characterHandled` delta. Distinct from B'' (clears on unequip restriction) and Pattern E remainder-of-duel (technique-activated condition).
- **Forced destroy at end of High Drama:** `EventHighDramaPhaseEnd` + unequip + discard (`_03066`). Not dusk. Unequip clears B'' conditions.
- **Permanence** ("cannot be moved / destroyed / locker"): `canBeMoved` false + unequip veto unless host `IsDying` (`_01204` / `_05TimebombFlipped`). Locker veto only when printed. Dying exception is non-negotiable (softlock on host destroy).
- **Force-equip to Leader:** `getRequiredAttachTargetId` + Equipping `eventCheck` (`_01202` / `_05TimebombFlipped`). Not trait `canAttachTo` dual-gate.
- **Forced adversary combat-card −N Parry:** Calculate + `adversaryId == AttachedToId` + `removeParry` (`_05TimebombFlipped`). Not Announced. Not Technique_01204 deferred arm unless text says next round.
- **Leave-play → hand:** stash host on Unequipped; IsDying → redirect on DiscardedFromPlay; else Destroy/Locker. Steal-to-hand staging (`OwnerId`). Not discard veto. Not every unequip. See Pattern B / `_05Clap`.
- **Covert Technique wound self • wound adversary:** Covert + `IN_DUEL`; Resolve order cost→effect; attachment `sourceId`; no GameState. See `Technique_05Clap`.
- **"Sink this card"** on an equipped faction attachment: unequip → removeFromPlay → `createCardAddedToFactionDeckEvent(OwnerId, id, false)`. Not locker. Not hand-deck `insertCardOnExtremePosition`. Mirror `Technique_02055` / `Action_03065`. Immediate-resolve City Actions need no GameState when there is no picker.
- **Cancel Maneuver/Technique:** Activated (not Resolve); `HIGH_PRIORITY` transitions; cancel-first when multi-stage "unless discard"; correct character/player id gates — do not copy `Reaction_01047`'s compare. See Pattern D / `_03044`.
- **Pressure fails instead (≤1 difference):** `EventLocationPressured` → `deletePressureResultEvents` + failed Result. Attachment = engage in `performReaction`; Risk Objection = wealth pay via `ICancelReaction` — do not mix. `"at this location"` = host location match. Own-pressure gate mirrors Objection. `HIGH_PRIORITY` offer. See Pattern D / `_04026`.
- **Katain DeWinter (`Reaction_02011`) for `Ranged` attachments:** if the attachment has the **`Ranged`** trait, every Action, Maneuver, Technique, or Reaction on it must implement `IRangedAbility`, emit `EventRangedAbilityPlayed` on every non-preview resolve path, be added to `Reaction_02011`'s allow-list (and `canCopyAbility()` if it enters a target picker or targets a specific character), skip left-of-`•` costs under `$this->IsEffectsOnlyCopy` without assuming `$owner` is an `Attachment` (`getOwningCard`, not `getOwningAttachment`), and stack cleanly for pressure modifiers (`WARDOG_BONUSES`) or shared conditions (`Technique_03064`). See `.cursor/rules/ranged-katain-compatibility.mdc`.
- **Ignore wound (opponent's ability):** cancel-first `EventCharacterBeingWounded` + engage. Adapt Cascade `02059` gates; do not copy Risk pay. Equipped host only. No `HIGH_PRIORITY`. See Pattern D / `_04053`.
- **"Equipped performer issues a challenge" wound Reaction:** `challengerId == host` — **not** Stiletto "at this location". Opposing wound target = any at location via `getOpposingCharactersAtLocation`, **not** defender-only and **not** Combat-gated (PTv0.4.3). Sniper buttons; stash PerformerId. See Pattern D / `_05Excalibur`.
- **Covert Reaction:** uncontrolled City gate on host; still `AttachmentReaction`. See `_05Wardog` / Seadog.
- **"Enemy moves to adjacent City • Wound":** no Kaiser `fromLocation` gate — "enemy" ≠ "opposing". See `Reaction_05Wardoga`.
- **Adjacent pressure +1 Reaction:** Loyal-flag bit (`WARDOG_PRESSURE_TYPE`), not aura. Wire Game/FakeGame/`pressureLocation`/`stNextPlayer`. See `Reaction_05Wardogb`.
- **Stat-threshold equip** ("N[Finesse]/[Combat]/[Influence] or more"): `Modified* >= N` dual-gate — not printed base, not Shackles ally-compare. See Pattern A / `_04053` (Finesse) / `_04055` (Combat).
- **Engage + +N Parry / Riposte** = same shape as engage + Thrust (`04017`); Calculate `parry += N` (`04026` / `04055a`) or `riposte += N` (`04054b`). No GameState when no picker.
- **Gambling free +N Parry / Thrust / Riposte:** own class with `DUEL_GAMBLED` — **never** `Technique_PlusOne*` + `setId` (those only gate `IN_DUEL`). Co-printed engage half stays ungambled. See Pattern E / `_04055`.
- **`setId` on PlusOne*:** only for plain non-Gambling free Techniques (`_04054` Thrust, Pavel `_01120` Parry). Do not `setId` another card's engage Technique (`04026`) onto a new card — ClassId stays wrong; copy into `Technique_NNNNNa`. Prototype CAD free +1 Riposte/Parry/Thrust: own plain-string class instead (`Technique_05Excalibur`) — PlusOne* wraps translate.
- Namespaces:
  - Attachment class: `Bga\Games\SeventhSeaCityOfFiveSails\cards\<expansion>`
  - Action:           `...\cards\<expansion>\actions`
  - Reaction:         `...\cards\<expansion>\reactions`
  - Technique:        `...\cards\<expansion>\techniques`
  - Maneuver:         `...\cards\<expansion>\maneuvers`
