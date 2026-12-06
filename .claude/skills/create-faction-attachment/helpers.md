> Part of **create-faction-attachment**. Open from [SKILL.md](SKILL.md) only when the shape table routes here - keep WHYs intact; do not summarize away regression traps.

## Cross-Cutting Helpers

- `$theah->getCharacterById(int $id): ?Character` — hydrate a character by id.
- `$theah->getCharactersAtLocation(string $location, bool $includeUncontrolled = false): Character[]` — every Character at a location. Filter by `ControllerId` for friend/foe.
- `$theah->getAvailableAttachmentsAtLocation(string $location): Attachment[]` — unattached attachments sitting at a location ("available"). Pair with equipped scans when text says "available or equipped."
- `$theah->getAttachmentById(int $id): ?Attachment` — hydrate an equipped (or available) attachment.
- `$theah->getLeaderByPlayerId(int $playerId): ?Leader` — get a player's Leader (returns null if destroyed).
- `$theah->getCardObjectsAtLocation(string $location, int $playerId = 0): Card[]` — all cards in a generic location (`Game::LOCATION_HAND`, `Game::LOCATION_PLAYER_HOME`, etc.). For hand, pass the player id.
- `$theah->locationInCity(string $location): bool` / `$theah->cardInCity(Card $card): bool` — canonical City checks. **Required** for attachment City Actions (no `AttachmentCityAction` base). Also required for Covert Actions (uncontrolled is a City-slot property).
- `$theah->getCityLocations(): CityLocation[]` — all five city slots; map `->Name` when building destination lists. Each has `->Renown` (int) and `isControlled()`. **Home has no Renown track** — `getCityLocation(LOCATION_PLAYER_HOME)` throws; treat Home as 0. A "more Renown than current" filter can never match Home (`Action_04036b`).
- `$theah->getAdjacentCityLocations(string $location, bool $includeHome = true): string[]` — adjacency for "move an adjacent Renown here" / Covert renown pickers. Pass `$includeHome = false` when Renown or Covert is involved (`Action_05Forsythe`, Guillén `01064`).
- `$cityLocation->isControlled(): bool` — **Covert** availability/resolve gate: Covert Actions require `!$cityLocation->isControlled()` even when Reminder text is omitted (`Action_05Forsythe`, create-character Overcoat / Dabney). Passive Covert (`_05Robin` gamble +1) uses the same gate inside the passive hook — always `cardInCity` first because `getCityLocation` throws for Home.
- `$theah->getCombatCardsForCurrentRound(): Card[]` — combat cards played in the current duel round (both sides). Filter `ControllerId == $owner->ControllerId` for "your combat card", then `hasTrait(...)` (OR for "Flourish or Stealth"). Only valid inside a duel (gate `IN_DUEL` first). `Technique_05Robin` / `Technique_03050`.
- `$game->getNextEventBatchId()` — share one `batchId` across `createRenownMovingBetweenLocationsEvent` + `createRenownRemovedFromLocationEvent` + `createRenownAddedToLocationEvent(..., isMove=true)` so the UI plays a relocate as one animation (`_04034`, `Action_01007`, `Action_04036a`, `Action_05Forsythe`).
- `$game->getCardObjectFromDb(int $id): ?Card` — hydrate any card from db (works even if it's not in `Theah::$cards`).
- `$game->getGameDeckObject(int $playerId = 0): Deck` — get a player's deck wrapper. `getCardsInLocation(getPlayerDiscardDeckName($playerId))` queries discard; `getPlayerHand($playerId)` queries hand.
- `$game->getPlayerFactionDeckName(int $playerId): string` — the deck-table location string for a player's faction deck.
- `$game->getPlayerNameById(int $playerId): string` — use this instead of deprecated `getActivePlayerName()`.
- `$attachment->canBeMoved(): bool` — default `true`. Override `false` for printed "cannot be moved" (Panzerhand / Syrneth Hand / Porcelain Heart). Steal/take-control choosers filter this; dying-host unequip is a separate `eventCheck` (Hand/Heart).
- `$event->removeParry(int $n)` / `addParry` / `removeThrust` / … on `EventDuelCalculateCombatCardStats` — prefer these over raw `$event->parry -= n`. `removeParry` allows negatives so later +Parry techniques net correctly (do not floor at 0 on the event).
- `$theah->recordDuelRoundColumnNote('maneuver'|'technique', $sourceId, $displayName)` — reload-safe duel UI label. Combat Card column only stores card ids — put Forced/passive combat-card modifiers in **maneuver** (or technique when the source is a Technique). No-ops outside `IN_DUEL` / missing duel id+round. Skip when the affected stat is dashed.
- `$card->getEquipDiscount($theah, $performer, $attachment, &$explanations): int` — Theah sums every card in `$theah->cards` (includes hand). Attachment self-discount ("This card has -1 cost while you control an Academic"): `$discount += 1` when `$attachment->Id == $this->Id` **and** `!$this->isAttached()` (`_05Terraria`). **WHY !isAttached:** `Character::getEquipDiscount` shadows `$attachment` with each equipped attachment.
- `$card->hasTrait(string $trait): bool` — check a trait.
- `$character->addTrait(Game $game, string $trait)` / `$character->removeTrait(Game $game, string $trait)` — for passive trait grants.
- `$card->addCondition($condition)` / `hasCondition($condition)` / `removeCondition($condition)` — lasting stamped state (Harpoon remainder-of-duel, Lodestone/Shackles while-equipped, Soline, Indomitable Will). Define the string on `Game` as `final const`. JS constant must match exactly.
- `$game->updateCardObjectInDb($card)` — flush condition / property stamps when the next event rebuild must see them (do not rely on `IsUpdated` alone for mid-resolve stamps).
- `$game->characterIsInDiscardOrLocker(Character $character): bool` — skip restoring duel-end conditions on already-removed characters.
- `$theah->getDuelRoundActor()` / `getDuelRoundOpponent()` — current duel **round** actor/opponent for Gambling Techniques / remainder-of-duel effects.
- `$event->actorId` on `EventDuelEndOfRound` — gate "at the end of **your** round" to `$event->actorId == $owningCharacter->Id` (`Technique_04016`).
- `$theah->getDuelChallengerId()` / `getDuelDefenderId()` / `getDuelOpponentId($participantId)` — duel **roster** ids for Pattern B''' "is this character in the duel / who is their adversary" gates (`_04006`). Prefer these over round-actor helpers when the bonus is participant-scoped, not round-actor-scoped.
- `$theah->getNumberOfGambleCardsToReveal(Character $actor): array` — returns `[$count, $explanationsHtml]`; base count is **2** plus every card's `getNumberOfGambleCardsToReveal` override. Attachments that add reveals implement the per-card override (Gallegos `_01101`, Assassin's Garb `_04006`, Jägerarmbrust `_04017`).
- `$theah->swapParticipantsInDuel($duelId, $round, $oldId, $newId)` — mid-duel participant replace. Harpoon-style "cannot be swapped" must throw here *before* DB mutate.
- `$this->getInjectCode()` — inline-styled card name for notifications (`${attachment_inject_code}` placeholder).
- **Attachment `ControllerId` after equip:** `EventHub` sets it to the **equipping player**. For `CanEquipToOpponents`, that is *not* the equipped character's controller — use `$attachedTo->ControllerId` for the victim.
- **"After a \<Trait\> equips this card"** ≠ **"May only equip to \<Trait\>"**. Former = Reaction offer gate on the host's traits (`Reaction_04016`). Latter = Pattern A `canAttachTo` + `eventCheck(Equipping)`.
- **"If your participant is a \<Trait\>…"** inside Technique/Action text ≠ availability / Pattern A. Resolve-time effect gate only (`Technique_04017`). Unconditional halves still fire for other hosts.
- **Passive "when … gambles, reveal an additional card"** ≠ **Gambling Technique** keyword. Former = B''' override; latter = `DUEL_GAMBLED` availability (`_04017` has both shapes on one card — do not conflate).
- **"Pressure fails instead" (difference ≤1)** ≠ Risk Objection pay path. Attachment versions engage in `performReaction` and rebuild a failed Result — do not `ICancelReaction` / `EventRiskReactionTriggered` (`Reaction_04026` vs `Reaction_01027`).
- **"Ignore that wound" from an opponent's ability** ≠ Cascade pay path. Attachment versions cancel-first `EventCharacterBeingWounded`, engage in `performReaction`, and drop the saved clone — do not copy `Reaction_02059`'s entering-pay / `EventRiskReactionTriggered` (`Reaction_04053` vs Cascade). Target is the **equipped** character only (Cascade allows any controlled character).
- **Stat-threshold equip** ("N[Finesse] or more") ≠ trait equip and ≠ Shackles ally-compare. Dual-gate `Modified* >= N` (`_04053`).
- **"Move an adjacent Renown to this location"** ≠ **"Move a Renown from this location to another City location"**. Former = from-adjacent picker, dest fixed (`Action_05Forsythe`). Latter = dest picker, source fixed (`Action_04036a`). Same `_04034` batch either way.
- **Covert Action** ≠ City Action. Covert adds uncontrolled gate; still `AttachmentAction`. Attachment Covert without pressure (`_05Forsythe`) ≠ Character Covert pressure → claim-or-move (`Action_05Overcoat`) — only share the uncontrolled gate + optional adjacent-Renown recipe.

**`EventAttachmentUnequipped` + `AttachedToId`:** EventHub clears `$attachment->AttachedToId = 0` **before** card `handleEvent` (event does not set `runEventHubAfterCards`). Any unequip cleanup that needs the former host must use `$event->characterId` (Pattern B trait remove, B'' condition clear, B''' bonus undo — `_04006`).

**`EventCardMoving` opponent detection:** use `$event->sourceId` → source card `ControllerId`, **not** `$event->initiatingPlayerId`. WHY: `Maneuver_01033` sets initiatingPlayerId to the victim. Own abilities pass the owner's card as `sourceId` and must still be allowed (Lodestone City Action).

**`CanEquipToOpponents` + "your performer":** `CHOSEN_PERFORMER` is the equip target. Resolve "less Stat than your performer" as a same-location ally you control with greater `Modified*` (`_03066`). See Pattern A.

Event factories you'll likely need:
- `createAttachmentUnequippedEvent($playerId, $characterId, $attachmentId)`
- `createCardRemovedFromPlayEvent($playerId, $cardId, $toLocation, $hidden = false)` — first step of "Sink this card" UI cleanup after unequip
- `createCardAddedToFactionDeckEvent($playerId, $cardId, $onTop)` — `$onTop = false` sinks to bottom; use `$attachment->OwnerId` for the playerId
- `createAttachmentDiscardedFromPlayEvent($attachment, $sourceId = 0, $asEffect = false, ?$fromLocation = null, $cityDiscardPlayerId = 0)` — city vs faction discard; use this for destroy/discard of attachments
- `createCardDiscardedFromPlayEvent($ownerId, $cardId, $location, $sourceId, $asEffect)` — faction cards / characters only; prefer `createAttachmentDiscardedFromPlayEvent` for attachments
- `createCardRemovedFromPlayerDiscardPileEvent($playerId, $cardId, …)` + `createCardAddedToHandEvent($playerId, $cardId)` — **steal-to-hand / leave-play→hand staging** (`Action_04029`, `Maneuver_01113`, `_05Clap`). Use `$attachment->OwnerId` for faction attachments (matches discard routing). Do **not** veto discard instead — orphans the card. See Pattern B "leave-play → hand".
- `createCardDiscardedFromHandEvent($ownerId, $cardId, $sourceId, $asPayment, $asPlayed, $asEffect)` — adversary hand discard from Technique (`Technique_04017` / `01093`); usually `$asEffect = true`
- `createCardEngagedEvent($playerId, $cardId, $sourceId, $abilityId)` — "Engage this card" on an attachment Technique: `$cardId` = attachment id
- `createCardMovingEvent($playerId, $cardId, $from, $to, $engage = true, $sourceId = 0, $abilityId = '')` — default `$engage = true`; pass `false` when move is an effect and engage/sink was a separate cost. `$unstoppable = true` bypasses Harpoon-style move blocks (Lodestone Home-from-opponent gate does not check unstoppable — printed text is ability-scoped).
- `createCharacterFinesseModifedEvent($playerId, $characterId, $old, $new, $reason)` — note the historical typo `Modifed` in the factory name. Siblings: `createCharacterCombatModifiedEvent`, `createCharacterInfluenceModifiedEvent`.
- `createCharacterBeingHealedEvent($characterId, $sourceId, $wounds, $reason, $abilityId = '')` — heal Reaction / Action (`Reaction_04016`, `Reaction_03027a`)
- `createThreatModifiedEvent($challengerThreat, $defenderThreat, …)` — "each participant gains a threat" = `(1, 1)` (`Technique_04016`, `Reaction_02039`)
- `createLocationPressureResultEvent($playerId, $performerId, $location, $pressureType, $success, $totalsExplanation, $highDramaBasicAction, $abilityId)` — rebuild pressure outcome after `deletePressureResultEvents()` (`Reaction_04026` / `Reaction_01027`); pass `success: false` to fail
- `createTransitionEvent($playerId, $sourceId, $transition, $abilityId)` — for attachment Actions, `$sourceId` is usually the **attachment** id
- `createTechniqueTransitionEvent($playerId, $sourceId, $transition, $abilityId)` — HIGHEST_PRIORITY choice interrupt (adversary discard picker, attachment destroy pick). Attachment-hosted: `$sourceId` = attachment id (`Technique_04017` / `04013`)
- `createCharacterBeingWoundedEvent($characterId, $sourceId, $wounds, $reason, $abilityId = '')` — Technique/Reaction wounds (only wound factory). Attachment-hosted Technique: `$sourceId` = attachment id (`Technique_05Clap` / `01050`). Self-wound cost before effect when cost is left of `•` (Daniella `03013`, Clap).
- `createReactionTransitionEvent($playerId, $sourceId, $reactionId)`
- `createRenownMovingBetweenLocationsEvent($playerId, $from, $to, $amount, $description)` — animation/intent half of a relocate; pair with Removed + Added and a shared `batchId`
- `createRenownRemovedFromLocationEvent($playerId, $location, $amount, $source)` — mutate the from-slot
- `createRenownAddedToLocationEvent($playerId, $location, $amount, $description, $isMove = false)` — pass `$isMove = true` when this is the to-half of a relocate (not a fresh place)
- `createActionResolvedEvent($playerId)`
- `createSorcererAbilityStartEvent($playerId, $sourceId, $abilityId, $performerId, $targetId = 0, $targetLocation = '')`
- `createSorcererAbilityPlayedEvent($playerId, $sourceId, $abilityId, $performerId, $targetId = 0, $targetLocation = '')`

Also: `$theah->deletePressureResultEvents()` — wipe queued `EventLocationPressureResult` before re-queueing a failed Result (`Reaction_04026`).
