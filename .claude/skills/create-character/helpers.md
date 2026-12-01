> Part of **create-character**. Open from [SKILL.md](SKILL.md) only when the shape table routes here — keep WHYs intact; do not summarize away regression traps.

## Cross-Cutting Helpers

- `$theah->cardInCity($card): bool` — true when the card is at a city location.
- `$theah->locationInCity(string $location): bool` — true for any active city location. Use inside an `EventCardMoved` handler against `$event->toLocation` — `$owner->Location` is still the OLD location at that point because `EventCardMoved.runEventHubAfterCards = true` defers the state write until after every card's `handleEvent` runs.
- `$theah->getCityLocations(): array` — keyed by location id. `array_keys($theah->getCityLocations())` enumerates the ACTIVE city locations (3 in 2p / 4 in 3p / 5 in 4p — Ole's Inn and Governor's Garden are excluded in smaller games). Always use this over hardcoded `LOCATION_*` arrays for "pick any city location" pickers. The actual city-location constants are `LOCATION_CITY_DOCKS`, `LOCATION_CITY_FORUM`, `LOCATION_CITY_BAZAAR`, `LOCATION_CITY_OLES_INN`, `LOCATION_CITY_GOVERNORS_GARDEN` — there is no `LOCATION_BORDELLO` / `LOCATION_CATHEDRAL` / `LOCATION_DOCKS` / `LOCATION_MARKET` (those are hallucinated names; check before using).
- `$theah->getCharactersAtLocation(string $location, bool $includeUncontrolled = false): array` — all characters at a location (default excludes uncontrolled, which is usually what you want).
- `$theah->getCharactersAtLocationByPlayerId(string $location, int $playerId, bool $includeUncontrolled = false): array` — friendly characters at a location.
- `$theah->getCharactersAtHomeByPlayerId(int $playerId): array` — **your** characters at Home. Use this for Home hosts / Home-scoped counts. **Never** `getCharactersAtLocation(LOCATION_PLAYER_HOME)` — Home is a shared location string across players.
- `$theah->getOpposingCharactersAtLocation(string $location, int $playerId): array` — opposing = different controller AND same location. **Do not** use at `LOCATION_PLAYER_HOME` for target pickers (shared string across players). Follow Reactions: both Volk (`Reaction_05Volk`) and Horatio (`Reaction_01066`) use leave-from-here + `cardInCity`; Horatio also requires adjacent city dest.
- `$theah->getCharactersInPlayByPlayerId(int $playerId): array` — all characters in play controlled by a player.
- `$theah->getCharactersInCityByPlayerId(int $playerId): array` — characters in city (not Home, not approach).
- `$theah->getAdjacentCityLocations(string $location, bool $includeHome = true): array` — adjacency for move actions.
- `$game->getControllerForLocation(string $location): int` — claim controller for a City location (`0` = uncontrolled). Use for "City location you do not control" filters (`!= $playerId` includes uncontrolled and opponent). For **"location is uncontrolled • Claim"** gates, require **both** `== 0` **and** `$theah->canLocationBeClaimedBy($playerId, $location)` — CanBeClaimed alone is not "uncontrolled" (IW / already-controlled).
- `$theah->canLocationBeClaimedBy(int $playerId, string $location): bool` — reads `CityLocation->CanBeClaimed` (city only). Pair with `getControllerForLocation == 0` when text says uncontrolled.
- `$game->characterIsInDiscardOrLocker(Character $character): bool` — "is this character out of play (discard or locker)?" The Leader-equivalent of `isInPlay`. Gate phase-event handlers on `! characterIsInDiscardOrLocker($this)`.
- `$this->getInjectCode()` — inline-styled card name for notifications (`${card_inject_code}` placeholder). For **public logs of City Deck / otherwise-unhydrated cards**, also pass `"cards" => […getPropertyArray…]` so opponents' `logCardCache` can hover — inject codes alone are not enough when cards aren't in their `cardProperties` (gamble reveal / Risk play / Kaj Artifact search).
- `$this->hasTrait(string $trait): bool` — check a trait against `$this->ModifiedTraits`. English trait strings compare directly against `clienttranslate()`-wrapped values.

Duel-specific (used in Pattern E and the in-duel branch of any ability):
- `$theah->getDuelRoundActor(): ?Character` / `getDuelRoundOpponent(): ?Character` — current round participants.
- `$theah->getDuelChallengerId(): ?int` / `getDuelDefenderId(): int` / `getDuelOpponentId(int $actorId): int` — id-only accessors.
- `$theah->getCombatCardsForCurrentRound(): array` — combat cards played in the current round.
- `$theah->currentRoundCombatCardsHaveDashedRiposte(): bool` — true when every combat card this round has `DashedRiposte` (EventHub Technique Riposte strip). No cards → `false`. Use to hide / reject Technique Riposte options.
- `$theah->getCurrentDuelThreat(int $characterId): int` — running threat against a participant.
- `EventFactory::createGainLethalEvent(int $actorId, Theah $theah)` — produces a `ThreatModified` event marking the adversary's threat lethal.
- `Game::IN_DUEL` / `Game::DUEL_GAMBLED` globals — round-scoped, see Pattern E.

Pressure / Influence-label (Pattern A Covert and standing chips):
- Mint a dedicated `Game::*_PRESSURE_TYPE` power-of-two + apply in `UtilitiesTrait::pressureLocation` outside the per-stat loop (Loyal / Solomonia shape). Do **not** reuse `PRESSURE_BONUS` for "any pressure type" auras.
- `$game->getLocationInfluenceTotalsData()` / `notifyLocationInfluenceTotals()` — standing Influence chips. Covert-style **bonuses** that gate on uncontrolled must also recompute here.
- `$game->eventAffectsLocationInfluenceTotals($event)` — must include `EventLocationClaimed` and `EventLocationBecomesUncontrolled` when uncontrolled-gated bonuses exist, or chips go stale after claim.
- Covert **"[Influence] cannot succeed"** (Overcoat): different bit from Valeri +N; set flag only when `STAT_INFLUENCE ∈ EventPressureOccuring::$pressureTypes`; force `[false, …]` in `pressureLocation` after totals. **No** chip recompute — fail is mid-pressure only.
- Non-Covert **+N + initiator win-ties** (Orel): **two** bits — aura always at Owner's location (no uncontrolled gate); win-ties bit only when `$event->playerId == Owner.ControllerId`. Standing chips recompute +N without uncontrolled skip.

Character host-ban predicates (Pattern A; override on the card — framework already wires consumers):
- `$character->canEnterApproachDeck(): bool` — default `!hasTrait("Brute")`. Deck construction + PutIntoApproachDeck. Attendant / out-of-play muster cards override `false` **and** need explicit `DeckValidator` Approach+Faction id bans (`_05Steward` / `_05Orel` / `_05Volk`).
- `Game::LOCATION_PURGATORY` — holding zone for Attendant destroy→out-of-play (`_05Steward`) and first-create muster tokens (Snow White). Remuster finders treat `!cardInPlay` world cards as out-of-play fodder.
- `$character->canReceiveAttachments(): bool` — default `true`. Equip paths + `Attachment::canAttachTo`.
- `$character->canPerformRiskAndSchemeAbilities(): bool` — default `true`. Risk/Scheme performer filters.

