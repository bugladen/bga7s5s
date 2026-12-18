<?php

/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * SeventhSeaCityOfFiveSails implementation : © Edward Mittelstedt bugbucket@comcast.net
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 */

 namespace Bga\Games\SeventhSeaCityOfFiveSails;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01042;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01089;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Attachment;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\bas\reactions\Reaction_04003a;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\bas\_04043;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01078;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01186;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\maneuvers\Maneuver_01135;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\maneuvers\Maneuver_01129;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\CardAction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\actions\Action_01011;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions\Action_05DabneyUS01;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\tac\actions\Action_02001;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\CityCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\ICityDeckCard;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Leader;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Scheme;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Events;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventNewDay;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventSchemeCardRevealed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventChallengeIssued;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelCalculateCombatCardStats;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelCalculateManeuverValues;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelEnd;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelNewRound;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelStarted;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventGenerateChallengeThreat;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventPlayerTakeReknownForControlledLocation;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventRenownRemovedFromLocation;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveManeuver;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveScheme;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveTechnique;

trait StatesTrait
{
    public function stMultiPlayerInit() {
        $this->gamestate->setAllPlayersMultiactive();
    }

    public function stMultiPlayerInitSansInitiatingPlayer() {
        $this->gamestate->setAllPlayersMultiactive();

        $playerId = $this->globals->get(Game::MULTI_STATE_INITIATING_PLAYER);
        $this->gamestate->setPlayerNonMultiactive($playerId, 'multipleOk');
    }

    // WHY: Card-reveal acknowledge states only. Players with pref 110=Yes never become
    // (or stay) multiactive, so BGA never sends them a "your turn / go to table" nudge.
    // Do NOT use for other multiplayer states (e.g. Patricia discard 01095).
    public function clearCardRevealAcknowledgeForPlayersWithPreference(): void
    {
        foreach ($this->gamestate->getActivePlayerList() as $playerId) {
            $playerId = (int) $playerId;
            $pref = $this->bga->userPreferences->get($playerId, Game::USER_PREFERENCES_AUTO_ACKNOWLEDGE_CARD_REVEALS) ?? 2;
            if ($pref === 1) {
                $this->gamestate->setPlayerNonMultiactive($playerId, 'multipleOk');
            }
        }
    }

    public function stMultiPlayerInitCardRevealAcknowledge(): void
    {
        $this->gamestate->setAllPlayersMultiactive();
        $this->clearCardRevealAcknowledgeForPlayersWithPreference();
    }

    public function stMultiPlayerInitCardRevealAcknowledgeSansInitiatingPlayer(): void
    {
        $this->gamestate->setAllPlayersMultiactive();

        $playerId = $this->globals->get(Game::MULTI_STATE_INITIATING_PLAYER);
        $this->gamestate->setPlayerNonMultiactive($playerId, 'multipleOk');
        $this->clearCardRevealAcknowledgeForPlayersWithPreference();
    }

    public function stPickDecksInit() 
    {
        $this->gamestate->setAllPlayersMultiactive();

        // In a tournament (when locking is on), players who already have a stored
        // deck were restored in DeckAssignment and don't need to pick again.
        if (Game::TOURNAMENT_LOCK_DECKS && $this->bga->tournament->isTournament())
        {
            $players = $this->loadPlayersBasicInfos();
            foreach ($players as $playerId => $player)
            {
                $deck = $this->bga->tournament->retrievePlayerGameData($playerId, 'deck_source');
                if ($deck)
                {
                    $this->gamestate->setPlayerNonMultiactive($playerId, 'deckPicked');
                }
            }
        }
    }

    public function stSetCurrentPlayer() 
    {
        $currentPlayerId = $this->globals->get(Game::CURRENT_PLAYER);
        $this->gamestate->changeActivePlayer($currentPlayerId);

        $this->gamestate->nextState("");
    }

    public function stRunEvents() {
        $this->theah->buildCity();
        $this->theah->runEvents();
    }

    public function stHighDramaInPlayActionDispatch()
    {
        $this->theah->buildCity();

        // WHY: getActivePlayerId() can be stale here — if a reaction fired
        // during the preceding confirm-events run, active player is still the
        // reactor (runEvents' fallback only resets when current state.type ==
        // ACTIVE_PLAYER, and the confirm-events state is type=game). Reset to
        // CURRENT_PLAYER so EventActionTriggered carries the right player.
        $playerId = (int)$this->globals->get(Game::CURRENT_PLAYER);
        $this->gamestate->changeActivePlayer($playerId);

        $actionId = $this->globals->get(Game::CHOSEN_ACTION, '');
        $action = $this->theah->getInPlayActionById($actionId);

        $sourceId = Game::THEAH_ID;
        if ($action instanceof CardAction)
            $sourceId = $action->OwnerId;

        $event = EventFactory::createActionTriggeredEvent($playerId, $sourceId, $sourceId, $actionId);
        $this->theah->queueEvent($event);

        if ($action !== null && $action->RequiresPerformerSelected)
        {
            // WHY: The trigger stays queued until the performer is confirmed. Mark that
            // so a later Back + new performer can tell "trigger still waiting" from
            // "trigger already consumed, reopen the action UI".
            $this->globals->set(Game::IN_PLAY_ACTION_TRIGGER_PENDING, 1);
            $this->gamestate->nextState("requiresPerformerSelected");
            return;
        }

        $this->gamestate->nextState("inPlayActionChosen");
    }

    public function stBuildDecks() {
        $this->buildDecks();
        $this->gamestate->nextState("");
    }

    public function stSetupTable() 
    {
        $event = EventFactory::createTableSetupEvent();
        $this->theah->queueEvent($event);

        $this->gamestate->nextState("");
    }

    public function stDawnNewDay() {
        // Increment the day
        $day = $this->getGameStateValue(Game::DAY) + 1;
        $this->setGameStateValue(Game::DAY, $day);

        //Notify players that it is Dawn, New Day
        $this->notifyAllPlayers("newDay", clienttranslate('It is the start of <strong>DAY #${day}</strong> in the city of Theah.'), [
            "day" => $day,
        ]);

        //New day Theah event
        $event = $this->theah->createEvent(Events::NewDay);
        if ($event instanceof EventNewDay) {
            $event->dayNumber = $day;
        }
        $this->theah->queueEvent($event);
        $this->gamestate->nextState("");
    }

    public function stDawnBeginning() {
        //Set the phase to morning
        $this->setGameStateValue(Game::TURN_PHASE, Game::DAWN);

        //Notify players that it is dawn beginning
        $this->notifyAllPlayers("dawnBeginning", clienttranslate('<strong>DAWN BEGINNING PHASE</strong>'), []);

        //Create the event
        $event = $this->theah->createEvent(Events::PhaseDawnBeginning);
        $this->theah->queueEvent($event);
        $this->gamestate->nextState("");
    }

    public function stDawnCityCards() {
        //Create the core city locations
        $city_locations = [Game::LOCATION_CITY_DOCKS, Game::LOCATION_CITY_FORUM, Game::LOCATION_CITY_BAZAAR];

        // Add Ole's Inn if there are more than 2 players
        if ($this->getPlayersNumber() > 2)
        {
            array_unshift($city_locations, Game::LOCATION_CITY_OLES_INN);
        }

        // Add the Governor's Garden if there are more than 3 players
        if ($this->getPlayersNumber() > 3) {
            $city_locations[] = Game::LOCATION_CITY_GOVERNORS_GARDEN;
        }

        //Add a city card to each location
        foreach ($city_locations as $location) {

            //First see if there is a debug value to include a specific city card
            if ($this->globals->has(Game::DEBUG_INCLUDE_CITY_CARD)) {
                // WHY: Create at dawn from the stored class name. Creating during
                // pickDecks fails — buildDecks runs after and any early id is gone.
                // Also works when the class isn't in the chosen city deck.
                $debugCityCardClass = $this->globals->get(Game::DEBUG_INCLUDE_CITY_CARD);
                $card = $this->createCardInLocation($debugCityCardClass, $location, 0, 0);
                $cityCard = ['id' => $card->Id];

                //Remove the debug value                
                $this->globals->delete(Game::DEBUG_INCLUDE_CITY_CARD);
            } else {
                $cityCard = $this->getCardsOnTopOfCityDeck(1)[0];
                // WHY: moveCardInDeck — Location set by queued EventCityCardAddedToLocation.
                $this->moveCardInDeck($cityCard['id'], $location);
            }

            //Create the event
            $event = EventFactory::createCityCardAddedToLocationEvent($cityCard['id'], $location);
            $this->theah->queueEvent($event);
        }

        $this->gamestate->nextState("");
    }

    public function stDawnEnding() {
        //Notify players that it is dawn beginning
        $this->notifyAllPlayers("dawnBeginning", clienttranslate('<strong>DAWN ENDING PHASE</strong>'), []);

        //Create the event
        $event = $this->theah->createEvent(Events::PhaseDawnEnding);
        $this->theah->queueEvent($event);
        $this->gamestate->nextState("");
    }

    public function stPlanningPhaseBeginning()
    {
        //Set the phase to planning
        $this->setGameStateValue(Game::TURN_PHASE, Game::PLANNING);

        //Notify players that it is planning phase
        $this->notifyAllPlayers("planningPhase", clienttranslate('<strong>PLANNING PHASE</strong>'), []);

        //Create the Planning phase event
        $event = $this->theah->createEvent(Events::PhasePlanningBeginning);
        $this->theah->queueEvent($event);
        $this->gamestate->nextState("");
    }

    public function stPlanningPhase() {
        $this->gamestate->setAllPlayersMultiactive();
    }

    public function stPlanningPhaseApproachCardsPlayed()
    {
        $sql = "SELECT player_id, player_name, player_color, selected_scheme_id as schemeId, selected_character_id as characterId FROM player ORDER BY turn_order";
        $players = $this->getCollectionFromDb($sql);

        //Reveal the schemes
        foreach ( $players as $playerId => $player ) 
        {
            //Update the scheme's location in the DB
            if ($player['schemeId']) 
            {
                $scheme = $this->moveCard($player['schemeId'], Game::LOCATION_PLAYER_HOME, $playerId);

                // Run events that the scheme has been played to a location
                $event = $this->theah->createEvent(Events::SchemeCardRevealed);
                if ($event instanceof EventSchemeCardRevealed) {
                    $event->playerId = $playerId;
                    $event->schemeId = $scheme->Id;
                    $event->location = Game::LOCATION_PLAYER_HOME;
                    $event->playerName = $player['player_name'];
                }
                $this->theah->queueEvent($event);
            }
        }

        //Reveal the characters
        foreach ( $players as $playerId => $player ) 
        {
            // Run events that the character has been played to a location
            if ($player['characterId']) {
                $character = $this->getCardObjectFromDb($player['characterId']);
                $event = EventFactory::createApproachCharacterPlayedEvent($playerId, $character->Id);
                $this->theah->queueEvent($event);
            }
        }

        $this->gamestate->nextState("");
    }

    public function stPlanningPhaseDetermineFirstPlayer()
    {
        $sql = "SELECT player_id, player_name, selected_scheme_id as schemeId FROM player";
        $players = $this->getCollectionFromDb($sql);

        $highInitiative = 0;
        $tiedPlayerIds = [];

        // Find every player whose scheme is tied for highest initiative.
        foreach ($players as $playerId => $player)
        {
            if ($player['schemeId'])
            {
                $scheme = $this->theah->getCardById($player['schemeId']);
                if ($scheme instanceof Scheme)
                {
                    if ($scheme->Initiative > $highInitiative) {
                        $highInitiative = $scheme->Initiative;
                        $tiedPlayerIds = [$playerId];
                    }
                    else if ($scheme->Initiative == $highInitiative) {
                        $tiedPlayerIds[] = $playerId;
                    }
                }
            }
        }

        if (empty($tiedPlayerIds)) {
            throw new \Exception("stPlanningPhaseDetermineFirstPlayer: no player has a valid scheme");
        }

        // Clear winner with no ties.
        if (count($tiedPlayerIds) === 1) {
            $this->setFirstPlayerAndAnnounce(
                $tiedPlayerIds[0],
                $players,
                $highInitiative,
                clienttranslate('${player_name} has the highest initiative of ${initiative} and will be set as <span style="font-weight:bold; color:red">First Player</span>.')
            );
            return;
        }

        // Tie for highest initiative — if a previous first player exists, rotate to the next player in turn order,
        // regardless of whether that player is among the tied set. (Per game rules.)
        if ($this->globals->has(Game::FIRST_PLAYER)) {
            $nextPlayerId = $this->getPlayerAfter($this->globals->get(Game::FIRST_PLAYER));

            $this->setFirstPlayerAndAnnounce(
                $nextPlayerId,
                $players,
                $highInitiative,
                clienttranslate('With a tied initiative of ${initiative}, ${player_name} is the next player in order, and will be set as <span style="font-weight:bold; color:red">First Player</span>.')
            );
            return;
        }

        // Tied and no previous first player — choose randomly from the tied players.
        $randomTiedPlayerId = $tiedPlayerIds[bga_rand(0, count($tiedPlayerIds) - 1)];
        $this->setFirstPlayerAndAnnounce(
            $randomTiedPlayerId,
            $players,
            $highInitiative,
            clienttranslate('With a tied initiative of ${initiative}, and no previous First Player, ${player_name} has been chosen randomly as the <span style="font-weight:bold; color:red">First Player</span>.')
        );
    }

    private function setFirstPlayerAndAnnounce(int $playerId, array $players, int $initiative, string $message) : void
    {
        $this->globals->set(Game::FIRST_PLAYER, $playerId);
        $this->globals->set(Game::CURRENT_PLAYER, $playerId);
        $turnOrders = $this->setNewPlayerOrder($playerId);

        $this->notifyAllPlayers("firstPlayer", $message, [
            'player_name' => $players[$playerId]['player_name'],
            'initiative' => $initiative,
            'playerId' => $playerId,
            'turnOrders' => $turnOrders,
        ]);

        $event = $this->theah->createEvent(Events::FirstPlayerDetermined);
        $this->theah->queueEvent($event);
        $this->gamestate->nextState("");
    }

    public function stPlanningPhaseResolveWhenRevealedCards()
    {
        $sql = "SELECT player_id, player_name, player_color, selected_scheme_id as schemeId, selected_character_id as characterId FROM player ORDER BY turn_order";
        $players = $this->getCollectionFromDb($sql);

        $whenRevealedCards = [];
        foreach ( $players as $playerId => $player )
        {
            if ($player['characterId'])
            {
                $character = $this->theah->getCardById($player['characterId']);
                if ($character->hasWhenRevealedEffect()) {
                    $whenRevealedCards[] = ['playerId' => (int)$playerId, 'cardId' => $character->Id];
                }
            }

            if ($player['schemeId'])
            {
                $scheme = $this->theah->getCardById($player['schemeId']);
                if ($scheme->hasWhenRevealedEffect()) {
                    $whenRevealedCards[] = ['playerId' => (int)$playerId, 'cardId' => $scheme->Id];
                }
            }
        }

        $this->notifyAllPlayers("message", clienttranslate("Resolving any WHEN REVEALED effects on cards."), []);

        if (count($whenRevealedCards) == 0) {
            $this->gamestate->nextState("resolve");
        }
        else if (count($whenRevealedCards) == 1) {
            $entry = $whenRevealedCards[0];
            $event = EventFactory::createCardWhenRevealedEffectEvent($entry['playerId'], $entry['cardId']);
            $this->theah->queueEvent($event);
            $this->globals->set(Game::WHEN_REVEALED_REMAINING_CARDS, json_encode([]));
            $this->gamestate->nextState("resolve");
        }
        else {
            $this->globals->set(Game::WHEN_REVEALED_REMAINING_CARDS, json_encode($whenRevealedCards));
            $firstPlayerId = $this->globals->get(Game::FIRST_PLAYER);
            $this->gamestate->changeActivePlayer($firstPlayerId);
            $this->gamestate->nextState("chooseOrder");
        }
    }

    public function stPlanningPhaseResolveWhenRevealedCardsCheckRemaining()
    {
        $remainingJson = $this->globals->get(Game::WHEN_REVEALED_REMAINING_CARDS);
        $remaining = $remainingJson ? json_decode($remainingJson, true) : [];

        if (count($remaining) == 0) {
            $this->gamestate->nextState("done");
        }
        else if (count($remaining) == 1) {
            $entry = $remaining[0];
            $event = EventFactory::createCardWhenRevealedEffectEvent($entry['playerId'], $entry['cardId']);
            $this->theah->queueEvent($event);
            $this->globals->set(Game::WHEN_REVEALED_REMAINING_CARDS, json_encode([]));
            $this->gamestate->nextState("resolve");
        }
        else {
            $firstPlayerId = $this->globals->get(Game::FIRST_PLAYER);
            $this->gamestate->changeActivePlayer($firstPlayerId);
            $this->gamestate->nextState("chooseOrder");
        }
    }

    public function stPlanningPhaseMuster() {
        // Muster the characters
        $this->notifyAllPlayers("message", clienttranslate('All Players MUSTER their chosen Characters in player order starting with the FIRST PLAYER.'), []);

        $sql = "SELECT player_id, player_name, leader_card_id as leaderId FROM player ORDER BY turn_order";
        $players = $this->getCollectionFromDb($sql);
        foreach ( $players as $playerId => $player ) {
            // WHY: Reset per player. Without this a player with no Leader card inherited the
            // previous player's cap (or hit an undefined variable on the first row).
            $crewCap = null;
            $leader = $this->theah->getCardById($player['leaderId']);
            if ($leader instanceof Leader)
                $crewCap = $leader->CrewCap;

            // WHY: No Leader means no cap to compare against; reporting "limit of 0" would be misleading.
            if ($crewCap === null)
                continue;

            $characterCount = $this->theah->getCharacterCountByPlayerId($playerId);
            if ($characterCount > $crewCap) {
                $this->notifyAllPlayers("message", clienttranslate('${player_name} is over their Crew Cap limit of ${crewcap}'), [
                    'player_name' => $player['player_name'],
                    'crewcap' => $crewCap
                ]);
            } else {
                $this->notifyAllPlayers("message", clienttranslate('${player_name} is under their Crew Cap limit of ${crewcap}'), [
                    'player_name' => $player['player_name'],
                    'crewcap' => $crewCap
                ]);
            }
        }

        $event = $this->theah->createEvent(Events::PhaseMuster);
        $this->theah->queueEvent($event);
        $this->gamestate->nextState("");
    }

    public function stPlanningPhaseResolveSchemes() {

        // Resolve schemes
        $this->notifyAllPlayers("message", clienttranslate('All Players RESOLVE their chosen Schemes in player order starting with the FIRST PLAYER.'), []);

        // Resolve the schemes in player order
        $sql = "SELECT player_id, selected_scheme_id as schemeId FROM player ORDER by turn_order";
        $list = $this->getCollectionFromDB($sql);
        foreach ( $list as $playerId => $player ) {
            $schemeId = $player['schemeId'];
            if ($schemeId)
            {
                $scheme = $this->theah->getCardById($schemeId);

                // Run events that the scheme has been played to a location
                $event = $this->theah->createEvent(Events::ResolveScheme);
                if ($event instanceof EventResolveScheme) {
                    $event->playerId = $playerId;
                    $event->playerName = $this->getPlayerNameById($playerId);
                    $event->scheme = $scheme;
                }
                $this->theah->queueEvent($event);
            }
        }

        $this->gamestate->nextState("");
    }

    public function stPlanningPhaseDraw() {
        // Draw cards
        $this->notifyAllPlayers("message", clienttranslate('All Players DRAW cards.'), []);

        $players = $this->loadPlayersBasicInfos();
        foreach ( $players as $playerId => $player ) 
        {
            //Get the player's leader
            $leader = $this->theah->getLeaderByPlayerId($playerId);
            $panache = $leader->ModifiedPanache;

            $cards = [];
            // WHY: One factionDeckCount after the full panache draw (nested-safe with
            // reshuffle batches inside playerDrawCard).
            $this->beginFactionDeckCountBatch();
            for ($i = 0; $i < $panache; $i++) {
                $card = $this->playerDrawCard($playerId);
                $cards[] = $card->getPropertyArray($this);
                unset($card);
            }
            $this->endFactionDeckCountBatch();

            $cardList = implode(", ", array_map(function($card) { return clienttranslate($card['name']); }, $cards));
            $this->notifyPlayer($playerId, "factionResolveCardDraw", 
                clienttranslate('Private: Your panache value is: ${panache}.  As your draw you received: ${card_list}'), [
                    "panache" => $panache,
                    "card_list" => $cardList,
                    "cards" => $cards
            ]);

            $this->notifyAllPlayers("factionResolveCardDrawPublic", clienttranslate('${player_name} drew ${count} card(s).'), [
                'player_name' => $player['player_name'],
                'playerId' => $playerId,
                'count' => $panache
            ]);

        }

        $this->gamestate->nextState("");
    }

    public function stPlanningPhaseEnd() 
    {
        //Notify players that it is planning phase end
        $this->notifyAllPlayers("message", clienttranslate('<strong>PLANNING PHASE END</strong>.'), []);

        //Create the Planning phase event
        $event = $this->theah->createEvent(Events::PhasePlanningEnd);
        $this->theah->queueEvent($event);

        $this->gamestate->nextState("");
    }

    public function stHighDramaBeginning() 
    {
        //Set the phase to high drama
        $this->setGameStateValue(Game::TURN_PHASE, Game::HIGH_DRAMA);

        $this->globals->set(Game::PASS_COUNT, 0);

        //Notify players that it is high drama phase
        $this->notifyAllPlayers("message", clienttranslate('<strong>HIGH DRAMA PHASE</strong>.'), []);

        $event = $this->theah->createEvent(Events::PhaseHighDrama);
        $this->theah->queueEvent($event);
        
        $this->gamestate->nextState("");
    }


    public function stHighDramaPhase() {
        $this->gamestate->changeActivePlayer($this->globals->get(Game::FIRST_PLAYER));
        $this->globals->set(Game::PRESSURE_TYPE, Game::NORMAL_PRESSURE_TYPE);
        $this->globals->delete(Game::PRESSURE_STAT);
        $this->globals->set(Game::RECRUIT_TYPE, Game::NORMAL_RECRUIT_TYPE);
        $this->globals->set(Game::EQUIP_TYPE, Game::NORMAL_EQUIP_TYPE);
        $this->globals->set(Game::CHALLENGE_TYPE, Game::NORMAL_CHALLENGE_TYPE);
        $this->globals->set(Game::CHALLENGE_STAT, Game::STAT_COMBAT);
        // WHY: Same sticky-flag hygiene as stNextPlayer / checkCancelled cancel — a
        // leftover true skips the first challenge of the phase at technique available.
        $this->globals->delete(Game::CHALLENGE_CANCELLED);
        $this->gamestate->nextState("");
    }

    public function stHighDramaPlayerTurn()
    {
        $this->globals->set(Game::PRESSURE_TYPE, Game::NORMAL_PRESSURE_TYPE);
        $this->globals->delete(Game::PRESSURE_STAT);
        $this->globals->set(Game::RECRUIT_TYPE, Game::NORMAL_RECRUIT_TYPE);
        $this->globals->set(Game::EQUIP_TYPE, Game::NORMAL_EQUIP_TYPE);
        $this->globals->set(Game::CHALLENGE_TYPE, Game::NORMAL_CHALLENGE_TYPE);
        $this->globals->set(Game::CHALLENGE_STAT, Game::STAT_COMBAT);
        // WHY: Belt-and-suspenders with checkCancelled / stNextPlayer. Extra-action
        // re-entry hits this without a full phase reset; sticky true still kills
        // the next challenge at stTechniqueAvailable.
        $this->globals->delete(Game::CHALLENGE_CANCELLED);

        $this->globals->delete(Game::IS_BASIC_CLAIM_ACTION);
        $this->globals->delete(Game::ABNORMAL_FLOW);
    }


    public function stHighDramaPressureLocation() 
    {
        $claimingPlayerId = $this->globals->get(GAME::PRESSURING_PLAYER);
        $this->gamestate->changeActivePlayer($claimingPlayerId);        
        $this->theah->buildCity();

        $performerId = $this->globals->get(GAME::CHOSEN_PERFORMER);
        $capturedLocation = (string)$this->globals->get(GAME::CHOSEN_LOCATION, '');
        if ($performerId != 0)        
        {
            $performer = $this->getCardObjectFromDb($performerId);
            $location = $this->theah->resolvePressureLocation(
                $performer,
                (bool)$this->globals->get(Game::IS_BASIC_CLAIM_ACTION, false),
                $capturedLocation
            );
        }
        else
        {
            $performer = null;
            $location = $capturedLocation;
        }
        
        if ($this->globals->get(Game::IS_BASIC_CLAIM_ACTION, false))
        {
            $this->globals->set(GAME::PASS_COUNT, 0);
        }
        
        $pressureStat = $this->globals->get(Game::PRESSURE_STAT, Game::STAT_INFLUENCE);
        list($success, $totals, $difference, $pressureStats) = $this->pressureLocation($claimingPlayerId, $performer, $location, $pressureStat);

        $pressuredEvent = EventFactory::createLocationPressuredEvent($claimingPlayerId, $performer?->Id, $location, implode(", ", $pressureStats), $success, $totals, $difference);
        $pressuredEvent->abilityId = $this->globals->get(Game::TRANSITION_INTERNAL_ID, "");
        $pressuredEvent->highDramaBasicAction = $this->globals->get(Game::IS_BASIC_CLAIM_ACTION, false);
        
        $this->theah->eventCheck($pressuredEvent);
        $this->theah->queueEvent($pressuredEvent);

        $this->gamestate->nextState();
    }

    public function stHighDramaRecruitActionParleyable()
    {
        $this->theah->buildCity();
        $id = $this->globals->get(GAME::CHOSEN_PERFORMER);
        $performer = $this->theah->getCharacterById($id);

        // WHY: Parley is chosen before the mercenary. Skip the prompt when
        // nobody at the location has Negotiable — you cannot parley with
        // those cards during the basic Recruit Action.
        $mercenariesAtLocation = array_filter(
            $this->theah->getCharactersAtLocation($performer->Location, $includeUncontrolled = true),
            fn($character) => ! $character->isControlled() && $character->hasTrait("Mercenary")
        );
        $hasNegotiableMercenary = false;
        foreach ($mercenariesAtLocation as $mercenary)
        {
            if ($mercenary instanceof CityCharacter && $mercenary->Negotiable)
            {
                $hasNegotiableMercenary = true;
                break;
            }
        }

        if ($performer->Engaged || $performer->hasTrait("Mercenary") || ! $hasNegotiableMercenary)
        {
            [$discount, $explanations] = $this->theah->getParleyDiscount($performer, false);
            $this->globals->set(Game::DISCOUNT_EXPLAINATIONS, $explanations);
            $this->globals->set(Game::DISCOUNT, $discount);
            $this->globals->set(GAME::PERFORMER_PARLEYED, false);
            $this->gamestate->nextState("notParleyable");
        }
        else
            $this->gamestate->nextState("parleyable");
    }

    public function stRecruitComputeDiscount()
    {
        $this->theah->buildCity();
        $performerId = $this->globals->get(GAME::CHOSEN_PERFORMER);
        $performer = $this->theah->getCharacterById($performerId);
        $performerParleyed = $this->globals->get(GAME::PERFORMER_PARLEYED, false);

        // WHY: Discount is recomputed after the mercenary is known. A Yes
        // from the earlier prompt must not apply to Negotiable=false cards.
        $recruitId = $this->globals->get(GAME::CHOSEN_CARD);
        $recruit = $this->theah->getCharacterById($recruitId);
        $parleyApplies = $performerParleyed
            && $recruit instanceof CityCharacter
            && $recruit->Negotiable;

        [$discount, $explanations] = $this->theah->getParleyDiscount($performer, $parleyApplies);

        if ($discount != 0)
            $this->notify->player($performer->ControllerId, "message",
                clienttranslate('Private: Explanations for discount:<br>${explanations}'),
                ["explanations" => $explanations]);

        $this->globals->set(Game::DISCOUNT, $discount);
        $this->globals->set(Game::DISCOUNT_EXPLAINATIONS, $explanations);

        $this->gamestate->nextState("");
    }

    public function stRecruitUndoEngage()
    {
        $this->theah->buildCity();
        $performerParleyed = $this->globals->get(GAME::PERFORMER_PARLEYED, false);
        $performerId = $this->globals->get(GAME::CHOSEN_PERFORMER);

        if ($performerParleyed && $performerId)
        {
            $performer = $this->theah->getCharacterById($performerId);
            if ($performer && $performer->Engaged)
            {
                $playerId = $performer->ControllerId;
                // WHY: asCostUndo — refund only. Fate's Burden / Legion's Caress must
                // not treat this as a printed En Garde (Burden was falling off on Back).
                $engardeEvent = EventFactory::createCardEngardedEvent($playerId, $performer->Id);
                $engardeEvent->asCostUndo = true;
                $this->theah->queueEvent($engardeEvent);
                $this->theah->runEvents($skipTransitions = true);
            }
        }

        $this->globals->set(GAME::PERFORMER_PARLEYED, false);
        $this->gamestate->nextState("");
    }

    public function stRecruitUndoEngageToMerc()
    {
        $this->theah->buildCity();
        $performerParleyed = $this->globals->get(GAME::PERFORMER_PARLEYED, false);
        $performerId = $this->globals->get(GAME::CHOSEN_PERFORMER);

        if ($performerParleyed && $performerId)
        {
            $performer = $this->theah->getCharacterById($performerId);
            if ($performer && $performer->Engaged)
            {
                $playerId = $performer->ControllerId;
                // WHY: same as stRecruitUndoEngage — provisional Parley cost refund.
                $engardeEvent = EventFactory::createCardEngardedEvent($playerId, $performer->Id);
                $engardeEvent->asCostUndo = true;
                $this->theah->queueEvent($engardeEvent);
                $this->theah->runEvents($skipTransitions = true);
                $this->theah->buildCity();
            }
        }

        $performer = $this->theah->getCharacterById($performerId);
        [$discount, $explanations] = $this->theah->getParleyDiscount($performer, $performerParleyed);
        $this->globals->set(Game::DISCOUNT, $discount);
        $this->globals->set(Game::DISCOUNT_EXPLAINATIONS, $explanations);

        $this->gamestate->nextState("");
    }

    public function stTechniqueAvailable()
    {
        // WHY: Blood Like Winter pays inside target-chosen events, then endOfEvents
        // lands here. A successful cancel sets CHALLENGE_CANCELLED; issuing anyway
        // would play the effect that pressure just stopped. A missing performer
        // (that same reaction used to write 0) fatals in getCardObjectFromDb.
        $performerId = (int) $this->globals->get(GAME::CHOSEN_PERFORMER);
        if ($this->globals->get(Game::CHALLENGE_CANCELLED, false) || $performerId === 0)
        {
            $this->skipChallengeBeforeTechnique($performerId);
            return;
        }

        $performer = $this->getCardObjectFromDb($performerId);

        // WHY: Move-then-challenge Actions queue TECHNIQUE_AVAILABLE at TRANSITION_PRIORITY
        // (9). CardMoved reactions (Soline 03040, Stubborn, etc.) drain at REACTION_PRIORITY
        // (6) first and can leave the target elsewhere. Servo / Andriana / CAD Valeri
        // re-check co-location + ChallengeIssued legality before Technique / stIssueChallenge.
        $challengeType = $this->globals->get(Game::CHALLENGE_TYPE);
        if ($challengeType == Game::ANDRIANA_DONDOLOS_CHALLENGE_TYPE
            || $challengeType == Game::VALERI_CHALLENGE_TYPE
            || $challengeType == Game::SERVO_SCARPA_CHALLENGE_TYPE)
        {
            $abilityId = $this->globals->get(Game::TRANSITION_INTERNAL_ID, '');
            $action = $this->theah->getInPlayActionById($abilityId);
            $shouldIssue = true;
            if ($action instanceof Action_02001
                || $action instanceof Action_05DabneyUS01
                || $action instanceof Action_01011)
            {
                $shouldIssue = $action->shouldIssueChallenge($this);
            }
            if (! $shouldIssue)
            {
                $targetId = $this->globals->get(GAME::CHOSEN_TARGET);
                $target = $this->theah->getCharacterById((int) $targetId);
                if ($target !== null && $target->Location === $performer->Location)
                {
                    // WHY: Co-located but ChallengeIssued banned (Diplomatic Envoy, Patricia, …).
                    // Distinct from the Soline flee message so the log matches the rule that fired.
                    $this->notifyAllPlayers(
                        "message",
                        clienttranslate('${performer_inject_code} cannot issue a challenge to ${target_inject_code}.'),
                        [
                            "performer_inject_code" => $performer->getInjectCode(),
                            "target_inject_code" => $target->getInjectCode(),
                        ]
                    );
                }
                else if ($target !== null)
                {
                    $this->notifyAllPlayers(
                        "message",
                        clienttranslate('${performer_inject_code} cannot issue a challenge to ${target_inject_code} — they are no longer at the same location.'),
                        [
                            "performer_inject_code" => $performer->getInjectCode(),
                            "target_inject_code" => $target->getInjectCode(),
                        ]
                    );
                }
                else
                {
                    $this->notifyAllPlayers(
                        "message",
                        clienttranslate('${performer_inject_code} cannot issue a challenge — the target is no longer at the same location.'),
                        [
                            "performer_inject_code" => $performer->getInjectCode(),
                        ]
                    );
                }

                $actionResolvedEvent = EventFactory::createActionResolvedEvent($performer->ControllerId);
                $this->theah->queueEvent($actionResolvedEvent);
                $this->theah->runEvents(true);
                $this->gamestate->nextState('challengeSkipped');
                return;
            }
        }

        $techniques = $this->theah->getAvailableCharacterTechniques($performer);

        if (count($techniques) > 0)
        {
            // WHY: Target-chosen events are a game state. A reaction there (Unyielding
            // Loyalty on Justice Served Cold) changeActivePlayer's to the reactor, and
            // runEvents only restores CURRENT_PLAYER when the current state is
            // activeplayer. Technique pick then opened for the defender, and Back
            // landed them on choose-target with no legal character. Techniques belong
            // to the challenger (Defending Honor included — "their choice").
            if ($performer->ControllerId)
            {
                $this->gamestate->changeActivePlayer((int) $performer->ControllerId);
            }
            $this->gamestate->nextState("hasTechique");
            return;
        }

        $this->stIssueChallenge();

        //Set the turn to the target player since now they are going to accept or reject the challenge
        $targetId = $this->globals->get(GAME::CHOSEN_TARGET);
        $target = $this->getCardObjectFromDb($targetId);
        $this->gamestate->changeActivePlayer($target->ControllerId);

        $this->gamestate->nextState("noTechnique");
    }

    // WHY protected (not private): FrameworkActionsTrait calls this from Pass/technique
    // abort. Test harness puts FrameworkActionsTrait on a child of StatesTraitGame —
    // private would be invisible across that parent/child split (production Game is fine
    // either way; both traits live on one class there).
    protected function skipChallengeBeforeTechnique(int $performerId): void
    {
        $performer = $performerId !== 0 ? $this->theah->getCharacterById($performerId) : null;
        $targetId = (int) $this->globals->get(GAME::CHOSEN_TARGET);
        $target = $targetId !== 0 ? $this->theah->getCharacterById($targetId) : null;
        $resolvedPlayerId = $performer !== null
            ? (int) $performer->ControllerId
            : (int) $this->globals->get(GAME::CURRENT_PLAYER);

        $this->globals->delete(Game::CHALLENGE_CANCELLED);

        // WHY: Engage is the Challenge cost for types on challengeTypeEngagesChallengerOnIssue.
        // stIssueChallenge pays it; Unyielding Loyalty (and other cancels) abort earlier via
        // CHALLENGE_CANCELLED at stTechniqueAvailable, so the cost never fired and the
        // challenger stayed en garde after "Challenge was cancelled." Cancel does not
        // refund costs — pay engage here when skipping, before ActionResolved.
        $challengeType = (int) $this->globals->get(Game::CHALLENGE_TYPE, Game::NORMAL_CHALLENGE_TYPE);
        if ($performer !== null
            && ! $performer->Engaged
            && $this->challengeTypeEngagesChallengerOnIssue($challengeType))
        {
            $engageEvent = EventFactory::createCardEngagedEvent(
                (int) $performer->ControllerId,
                $performer->Id
            );
            $this->theah->queueEvent($engageEvent);
        }

        if ($resolvedPlayerId)
        {
            $actionResolvedEvent = EventFactory::createActionResolvedEvent($resolvedPlayerId);
            $this->theah->queueEvent($actionResolvedEvent);
            $this->theah->runEvents(true);
        }

        $this->notifyAllPlayers("challengeCancelled", clienttranslate('Challenge was cancelled.'), [
            "challengerId" => $performerId,
            "defenderId" => $targetId,
            "challengingPlayerId" => $performer?->ControllerId ?? 0,
            "defendingPlayerId" => $target?->ControllerId ?? 0,
        ]);

        $this->gamestate->nextState('challengeSkipped');
    }

    // Shared by stIssueChallenge and skipChallengeBeforeTechnique so a pre-issue cancel
    // still pays the same Engage cost the issue path would have.
    // WHY NO_MORE_WORDS off this list: print engages the Melee Weapon/Eisenfaust
    // attachment only (Action_04019). "They issue a challenge" is not an Engage
    // cost on the performer. Type still exists so choose-target Back stays hidden
    // after the attachment cost (NORMAL-only Back in OnUpdateActionButtons).
    // WHY TORVO_ESPADA off this list: Action_02034 has no Engage cost; the targeted
    // opponent may issue a Combat challenge to Torvo, but issuing does not Engage
    // them. Aug 2026 removed Torvo; an Aug merge put him back — keep him off.
    protected function challengeTypeEngagesChallengerOnIssue(int $challengeType): bool
    {
        return $challengeType == Game::NORMAL_CHALLENGE_TYPE
            || $challengeType == Game::SERVO_SCARPA_CHALLENGE_TYPE
            || $challengeType == Game::AJA_CHALLENGE_TYPE
            || $challengeType == Game::DANILO_CHALLENGE_TYPE
            || $challengeType == Game::RAVEN_CHALLENGE_TYPE;
    }

    /**
     * Move-then-challenge (Servo / CAD Valeri / Andriana) already moved before Technique pick.
     * If ChallengeIssued would fail now, Pass/technique must not call stIssueChallenge
     * (UserException soft-locks — Back is blocked for these types).
     *
     * WHY also here (not only stTechniqueAvailable): tables already stuck on
     * ActivateTechnique need Pass to escape after deploy; legality can also change
     * between TECHNIQUE_AVAILABLE and the player's click.
     */
    // WHY protected: see skipChallengeBeforeTechnique — FrameworkActionsTrait callers.
    protected function shouldAbortMoveThenChallengeFromTechniquePicker(): bool
    {
        $challengeType = $this->globals->get(Game::CHALLENGE_TYPE);
        if ($challengeType != Game::VALERI_CHALLENGE_TYPE
            && $challengeType != Game::ANDRIANA_DONDOLOS_CHALLENGE_TYPE
            && $challengeType != Game::SERVO_SCARPA_CHALLENGE_TYPE)
        {
            return false;
        }

        $performerId = (int) $this->globals->get(Game::CHOSEN_PERFORMER);
        $targetId = (int) $this->globals->get(Game::CHOSEN_TARGET);
        $performer = $this->theah->getCharacterById($performerId);
        $target = $this->theah->getCharacterById($targetId);

        if ($performer === null || $target === null)
        {
            return true;
        }

        if ($target->Location !== $performer->Location)
        {
            return true;
        }

        return ! $this->theah->challengeCanBeIssued($performerId, $targetId);
    }

    public function stIssueChallenge()
    {
        // WHY: Action_05DabneyUS01 queues hub-exit "05DabneyUS01_2" from player-turn
        // events to reach TECHNIQUE_AVAILABLE. A duplicate can remain in the events
        // table while the player is on ACTIVATE_TECHNIQUE; activate/pass then enters
        // ACTIVATE_TECHNIQUE_EVENTS / SETUP_CHALLENGE_EVENTS and GS1s. Every challenge
        // path calls this before those hubs — strip the orphan here.
        $this->theah->deleteQueuedTransitionsNamed("05DabneyUS01_2");

        $playerId = $this->globals->get(GAME::CURRENT_PLAYER);
        $performer = $this->getCardObjectFromDb($this->globals->get(GAME::CHOSEN_PERFORMER));
        $target = $this->getCardObjectFromDb($this->globals->get(GAME::CHOSEN_TARGET));
        $techniqueId = $this->globals->get(GAME::CHOSEN_TECHNIQUE, "");

        $this->notifyAllPlayers("message", clienttranslate('${performer_inject_code} is issuing a challenge to ${target_inject_code}.'), [
            "performer_inject_code" => $performer->getInjectCode(),
            "target_inject_code" => $target->getInjectCode()
        ]);

        $challengeType = $this->globals->get(Game::CHALLENGE_TYPE);
        $sourceId = $this->globals->get(Game::TRANSITION_SOURCE_ID, 0);
        $abilityId = $this->globals->get(Game::TRANSITION_INTERNAL_ID, "");

        $this->globals->set(Game::CHALLENGE_CANCELLED, false);
        // WHY: Reset accepted too — leftover true from a prior fizzled accept (or SETUP
        // intervene) made CHECK_CANCELLED prefer "accepted" over You're Embarrassing
        // Yourself / Move Along / Unyielding challenge-cancel.
        $this->globals->set(Game::CHALLENGE_ACCEPTED, false);

        // WHY: ChallengeIssued is processed in ACTIVATE_TECHNIQUE_EVENTS when a technique
        // is activated — before stSetupChallenge. Ambush (Reaction_01023) Brute discount
        // and other issue-time consumers need the site now, not only at SETUP.
        $this->globals->set(Game::CHOSEN_LOCATION, $performer->Location);

        $challengeEvent = $this->theah->createEvent(Events::ChallengeIssued);
        if ($challengeEvent instanceof EventChallengeIssued)
        {
            $challengeEvent->playerId = $playerId;
            $challengeEvent->challengerId = $performer->Id;
            $challengeEvent->defenderId = $target->Id;
            $challengeEvent->activatedTechniqueId = $techniqueId;
            $challengeEvent->sourceId = $sourceId;
            $challengeEvent->abilityId = $abilityId;
        }
        $this->theah->eventCheck($challengeEvent);
        $this->theah->queueEvent($challengeEvent);

        // WHY NO_MORE_WORDS / TORVO_ESPADA off the shared list: see
        // challengeTypeEngagesChallengerOnIssue / its callers' comments.
        if ($this->challengeTypeEngagesChallengerOnIssue((int) $challengeType))
        {
            $engageEvent = EventFactory::createCardEngagedEvent($playerId, $performer->Id);
            $this->theah->queueEvent($engageEvent);
        }
    }

    public function stSetupChallenge()
    {
        $this->theah->buildCity();
        $performer = $this->getCardObjectFromDb($this->globals->get(GAME::CHOSEN_PERFORMER));
        $target = $this->getCardObjectFromDb($this->globals->get(GAME::CHOSEN_TARGET));

        $challengeType = $this->globals->get(Game::CHALLENGE_TYPE);

        if ($challengeType == Game::CAVALIER_HAT_CHALLENGE_TYPE || $challengeType == Game::TRISKELION_CHALLENGE_TYPE)
        {
            $actionId = $this->globals->get(GAME::CHOSEN_ACTION);
            $action = $this->theah->getInPlayActionById($actionId);
            $owner = $action->getOwningCard($this->theah);
            $equipped = $action->getOwningCharacter($this->theah);

            $engageEvent = EventFactory::createCardEngagedEvent($equipped->ControllerId, $equipped->Id, $owner->Id);
            $this->theah->queueEvent($engageEvent);
        }

        if ($challengeType == Game::UNSANCTIONED_DUEL_CHALLENGE_TYPE)
        {
            $sourceId = $this->globals->get(Game::TRANSITION_SOURCE_ID);
            $engageEvent = EventFactory::createCardEngagedEvent($performer->ControllerId, $performer->Id, $sourceId);
            $this->theah->queueEvent($engageEvent);
        }

        //Set the location of the challenge
        $this->globals->set(GAME::CHOSEN_LOCATION, $performer->Location);

        $changeEvent = EventFactory::createChangeActivePlayerEvent($target->ControllerId);
        $this->theah->queueEvent($changeEvent);
        $this->gamestate->nextState();
    }

    public function stChallengeActionCheckCancelled()
    {
        $performerId = $this->globals->get(GAME::CHOSEN_PERFORMER);
        $performer = $this->theah->getCharacterById($performerId);
        $targetId = $this->globals->get(GAME::CHOSEN_TARGET);
        $target = $this->theah->getCharacterById($targetId);

        //Special edge case handling for Maryam Benu Pleroma and Defending Honor
        if ($performer instanceof _01186 && ! $performer->abilitiesAreBlanked() && ! $performer->hasCondition(Game::MARYAM_BENU_PLEROMA_ABILITY_USED))
        {
            $sourceId = $this->globals->get(Game::TRANSITION_SOURCE_ID);
            if ($sourceId != 0)
            {
                $source = $this->theah->getCardById($sourceId);
                if ($source instanceof _01078)
                {
                    $performer->addMaryamCondition($this);
                    $this->globals->set(Game::CHALLENGE_CANCELLED, true);
                }
            }
        }

        $accepted = $this->globals->get(GAME::CHALLENGE_ACCEPTED, false);
        // WHY: Move Along "If they do, cancel" — location after the move batch is truth
        // (same class as Andriana 02001). Choosing Home must not cancel if Stubborn etc.
        // blocked the move; consume the attempt flag so CHECK_CANCELLED does not re-offer.
        $moveAlongHomeChosen = (bool) $this->globals->get(Game::MOVE_ALONG_HOME_CHOSEN, false);
        if ($moveAlongHomeChosen)
        {
            $this->globals->delete(Game::MOVE_ALONG_HOME_CHOSEN);
            if ($target !== null && $target->Location == Game::LOCATION_PLAYER_HOME)
            {
                $this->globals->set(Game::CHALLENGE_CANCELLED, true);
            }
        }
        // WHY: ControllerId==0 covers unclaimed/city-deck edge; null target (destroyed
        // before this gate) is not auto-cancel — Stiletto ruling keeps Accept UI.
        $cancelled = ($target !== null && $target->ControllerId == 0)
            || $this->globals->get(Game::CHALLENGE_CANCELLED, false);
        $challengeType = $this->globals->get(Game::CHALLENGE_TYPE);
        // WHY: A target destroyed before this gate (Stiletto) is not in the city any more, so
        // $target is null. The branches below still need the defending player to hand control to;
        // dereferencing $target->ControllerId warned and called changeActivePlayer(null).
        // Resolve the controller from the target or its ChallengeIssued snapshot.
        // If no controller can be found at all, cancel rather than strand the game.
        $targetControllerId = null;
        if (! $cancelled && ! $accepted)
        {
            $targetControllerId = $this->getChallengeTargetControllerId($targetId, $target);
            if ($targetControllerId === null)
            {
                $cancelled = true;
            }
        }

        // WHY: Cancel before Accept — otherwise leftover CHALLENGE_ACCEPTED or a SETUP
        // intervene (Mourad / Heroic Intervention) ignores 01088 cancel after pay.
        if ($cancelled)
        {
            $challengerId = $this->globals->get(GAME::CHOSEN_PERFORMER);
            $challenger = $this->theah->getCardById($challengerId);
            $defenderId = $this->globals->get(GAME::CHOSEN_TARGET);
            $defender = $this->theah->getCardById($defenderId);

            // WHY: Shared marker clear (conditions + chips). challengeCancelled keeps the
            // log line; clearChallengeParticipantMarkers would duplicate chip notifs.
            if ($challenger !== null)
            {
                $challenger->removeCondition(GAME::DUEL_CHALLENGER);
                $this->updateCardObjectInDb($challenger);
            }
            if ($defender !== null)
            {
                $defender->removeCondition(GAME::DUEL_DEFENDER);
                $this->updateCardObjectInDb($defender);
            }

            // WHY: Challenge Technique may already be Used (ActivateTechnique ran before
            // ChallengeIssued). Cancel skips EventDuelEnd / ChallengeRejected.
            $this->clearResetOnDuelEndTechniquesForCharacter((int) $challengerId);
            $this->clearResetOnDuelEndTechniquesForCharacter((int) $defenderId);

            $this->globals->set(Game::PASS_COUNT, 0);
            $this->globals->delete(Game::CHALLENGE_ACCEPTED);
            // WHY: Consume the flag here. Leaving it true after "cancelled" → NEXT_PLAYER
            // poisons the next challenge at stTechniqueAvailable (reads the flag before
            // stIssueChallenge resets it) — Épée / Sanjay "chosen to Challenge" then
            // immediate ActionResolved + "Challenge was cancelled" with no issue line.
            // skipChallengeBeforeTechnique already deletes; this path did not.
            $this->globals->delete(Game::CHALLENGE_CANCELLED);
            $this->globals->delete(Game::MOVE_ALONG_HOME_CHOSEN);

            $resolvedPlayerId = $challenger !== null
                ? $challenger->ControllerId
                : (int) $this->globals->get(GAME::CURRENT_PLAYER);
            $actionResolvedEvent = EventFactory::createActionResolvedEvent($resolvedPlayerId);
            $this->theah->queueEvent($actionResolvedEvent);

            $this->notifyAllPlayers("challengeCancelled", clienttranslate('Challenge was cancelled.'), [
                "challengerId" => $challengerId,
                "defenderId" => $defenderId,
                "challengingPlayerId" => $challenger?->ControllerId ?? 0,
                "defendingPlayerId" => $defender?->ControllerId ?? 0
            ]);

            $this->clearChallengeLastKnownParticipants();

            $this->gamestate->nextState("cancelled");
        }
        else if ($accepted)
        {
            $this->gamestate->nextState("accepted");
        }
        else if ($challengeType == Game::MOVE_ALONG_CHALLENGE_TYPE)
        {
            // WHY: After a Move Home attempt that did not land (Stubborn, Lodestone, …),
            // or when the defender cannot move (Shackled), the challenge is still live —
            // go to Accept, do not offer a dead Move Home choice.
            if ($moveAlongHomeChosen || ($target !== null && $target->cannotMove()))
            {
                $this->gamestate->changeActivePlayer($targetControllerId);
                $this->gamestate->nextState("notCancelled");
            }
            else
            {
                // WHY: Move Along — challenge is already issued (technique path ran). Offer
                // move-Home-engaged before Accept. Continue branch goes to ACCEPT directly
                // (01056_5) so this gate does not loop.
                //
                // WHY restore TRANSITION_*: 01056_2 buttons use actFromCardWithId, which reads
                // TRANSITION_SOURCE_ID / TRANSITION_INTERNAL_ID. Technique activate overwrites
                // INTERNAL_ID with the technique Id; ChallengeIssued reaction windows can too.
                // Without restore, getActionById misses Action_01056 and the click no-ops —
                // stuck on highDramaPhase01056_2. CHOSEN_ACTION still holds Move Along from pay.
                $actionId = $this->globals->get(Game::CHOSEN_ACTION, '');
                $action = $this->theah->getInPlayActionById($actionId);
                if ($action !== null)
                {
                    $owner = $action->getOwningCard($this->theah);
                    $this->globals->set(Game::TRANSITION_SOURCE_ID, $owner->Id);
                    $this->globals->set(Game::TRANSITION_INTERNAL_ID, $action->Id);
                }

                $this->gamestate->changeActivePlayer($targetControllerId);
                $this->gamestate->nextState("moveAlongChoice");
            }
        }
        else
        {
            $this->gamestate->changeActivePlayer($targetControllerId);
            $this->gamestate->nextState("notCancelled");
        }
    }

    /**
     * Controller of the challenged character, even if it has since left the city.
     * Order: live target (Theah::getCardById already falls back to the DB row, so a destroyed
     * target normally resolves here), then the ChallengeIssued last-known snapshot. Null only when
     * the target id matches no card at all.
     */
    private function getChallengeTargetControllerId($targetId, ?\Bga\Games\SeventhSeaCityOfFiveSails\cards\Character $target): ?int
    {
        if ($target !== null)
        {
            return (int) $target->ControllerId;
        }
        if (! $targetId)
        {
            return null;
        }
        $lastKnown = $this->getChallengeLastKnownCharacter((int) $targetId);
        return $lastKnown !== null ? (int) $lastKnown->ControllerId : null;
    }

    public function stHighDramaChallengeActionResolveTechnique(): void
    {
        $techniqueId = $this->globals->get(GAME::CHOSEN_TECHNIQUE);
        if ($techniqueId != null)
        {
            $this->theah->buildCity();

            $performerId = $this->globals->get(GAME::CHOSEN_PERFORMER);
            $performer = $this->theah->getCharacterById($performerId);
    
            $targetId = $this->globals->get(GAME::CHOSEN_TARGET);
            $target = $this->theah->getCharacterById($targetId);

            $event = $this->theah->createEvent(Events::ResolveTechnique);
            if ($event instanceof EventResolveTechnique)
            {
                $event->playerId = $performer->ControllerId;
                $event->actorId = $performer->Id;
                $event->adversaryId = $target->Id;
                $event->techniqueId = $techniqueId;
                $event->inDuel = false;
            }
            $this->theah->queueEvent($event);
        }

        $this->gamestate->nextState();
    }

    public function stHighDramaChallengeActionGenerateThreat()
    {
        $challengerId = $this->globals->get(GAME::CHOSEN_PERFORMER);
        $challenger = $this->getCardObjectFromDb($challengerId);

        $defenderId = $this->globals->get(GAME::CHOSEN_TARGET);
        $defender = $this->getCardObjectFromDb($defenderId);

        $event = $this->theah->createEvent(Events::GenerateChallengeThreat);
        if ($event instanceof EventGenerateChallengeThreat)
        {
            $event->actorId = $challenger->Id;
            $event->adversaryId = $defender->Id;
            $event->techniqueId = $this->globals->get(GAME::CHOSEN_TECHNIQUE, "");
            $event->statUsed = $this->globals->get(GAME::CHALLENGE_STAT);
        }
        $this->theah->queueEvent($event);

        $this->gamestate->nextState();
    }

    public function stHighDramaChallengeActionResolution()
    {
        $this->globals->set(GAME::PASS_COUNT, 0);
        $this->theah->buildCity();

        $performerId = $this->globals->get(GAME::CHOSEN_PERFORMER);
        $performer = $this->theah->getCharacterById($performerId);
        $targetId = $this->globals->get(GAME::CHOSEN_TARGET);
        $target = $this->theah->getCharacterById($targetId);

        if ($this->globals->get(GAME::CHALLENGE_ACCEPTED))
        {
            // WHY: Challenged destroyed by ChallengeIssued reaction (e.g. Stiletto) before
            // Accept — no duel participant; threat fizzles (absent adversary). Do not start
            // a duel with a dead round-1 actor.
            if ($target === null || $this->characterIsInDiscardOrLocker($target))
            {
                $this->notifyAllPlayers("message", clienttranslate('The Challenge ends: the challenged character is no longer present. Threat fizzles.'), []);

                // WHY: Fizzle skips stDuelEnd / challengeCancelled — living challenger would
                // keep Challenger + challenge-stat chips (symmetric to Stiletto-killed
                // challenger leaving Mourad's Defender markers).
                $this->clearChallengeParticipantMarkers($performerId, $targetId);

                // WHY: Fizzle skips EventDuelEnd — challenge Technique Used would stick.
                $this->clearResetOnDuelEndTechniquesForCharacter((int) $performerId);
                $this->clearResetOnDuelEndTechniquesForCharacter((int) $targetId);

                // WHY: Soline _01089 now applies -1 Fin on Accept/Intervene (before
                // GenerateThreat). Fizzle skips EventDuelEnd / stDuelEnd, so flush here;
                // NEXT_PLAYER_EVENTS drains the restore after this transition.
                _01089::clearLeftoverDebuffs($this);

                $resolvedPlayerId = $performer !== null
                    ? $performer->ControllerId
                    : (int) $this->globals->get(GAME::CURRENT_PLAYER);
                $actionResolvedEvent = EventFactory::createActionResolvedEvent($resolvedPlayerId);
                $this->theah->queueEvent($actionResolvedEvent);
                $this->clearChallengeLastKnownParticipants();
                // WHY: Fizzle skips stDuelEnd — without this, leftover ACCEPTED makes the
                // next challenge's CHECK_CANCELLED ignore You're Embarrassing Yourself.
                $this->globals->delete(Game::CHALLENGE_ACCEPTED);
                $this->gamestate->nextState("fizzled");
                return;
            }

            $this->gamestate->nextState("accepted");
        }
        else
        {
            //Challenge was rejected, wound the target by the threat value.
            $challengerThreat = $this->globals->get(GAME::CHALLENGER_THREAT);
            $defenderThreat = $this->globals->get(GAME::DEFENDER_THREAT);
            $defenderThreatIsLethal = $this->globals->get(GAME::DEFENDER_THREAT_IS_LETHAL);
            $combatStatUsed = $this->globals->get(GAME::CHALLENGE_STAT);

            $performerGone = $performer === null || $this->characterIsInDiscardOrLocker($performer);
            $targetGone = $target === null || $this->characterIsInDiscardOrLocker($target);

            // WHY: Challenged already destroyed — refuse threat has no recipient; fizzle.
            if ($targetGone)
            {
                $this->notifyAllPlayers("message", clienttranslate('Challenge refused, but the challenged character is no longer present. Threat fizzles.'), []);
            }
            else
            {
                if ($challengerThreat > 0 && ! $performerGone)
                {
                    $stat = $target->ModifiedCombat;
                    $reason = "<p>";
                    switch ($combatStatUsed)
                    {
                        case GAME::STAT_COMBAT:
                            $stat = $target->ModifiedCombat;
                            $reason .= $this->translate("Stat Used for Challenge was Combat.");
                            break;
                        case GAME::STAT_FINESSE:
                            $stat = $target->ModifiedFinesse;
                            $reason .= $this->translate("Stat Used for Challenge was Finesse.");
                            break;
                        case GAME::STAT_INFLUENCE:
                            $stat = $target->ModifiedInfluence;
                            $reason .= $this->translate("Stat Used for Challenge was Influence.");
                            break;
                    }

                    $wounds = $challengerThreat;
                    $reason .= "<p>" . $this->translate("Challenge was Rejected. Generated Threat was ") . $challengerThreat . ".";
                    if ($challengerThreat > $stat)
                    {
                        $wounds = $stat;
                        $reduction = $challengerThreat - $stat;
                        $reason .= "<p>" . $this->translate("Threat was reduced by ") . $reduction . " due to Restricted Hostilities (Stat value of " . $stat . "). ";
                    }

                    if ($wounds > 0)
                    {
                        $event = EventFactory::createCharacterBeingWoundedEvent($performer->Id, $target->Id, $wounds, $reason);
                        $this->theah->queueEvent($event);
                    }
                }

                if ($defenderThreat > 0)
                {
                    // WHY: Challenger may be dead (Stiletto) — RH cap uses last-known duel stat.
                    $rhSource = $performer;
                    if ($performerGone)
                    {
                        $lastKnown = $this->getChallengeLastKnownCharacter($performerId);
                        if ($lastKnown !== null)
                        {
                            $rhSource = $lastKnown;
                        }
                    }

                    $stat = $rhSource->ModifiedCombat;
                    $reason = "<p>";
                    switch ($combatStatUsed)
                    {
                        case GAME::STAT_COMBAT:
                            $stat = $rhSource->ModifiedCombat;
                            $reason .= $this->translate("Stat Used for Challenge was Combat.");
                            break;
                        case GAME::STAT_FINESSE:
                            $stat = $rhSource->ModifiedFinesse;
                            $reason .= $this->translate("Stat Used for Challenge was Finesse.");
                            break;
                        case GAME::STAT_INFLUENCE:
                            $stat = $rhSource->ModifiedInfluence;
                            $reason .= $this->translate("Stat Used for Challenge was Influence.");
                            break;
                    }

                    $wounds = $defenderThreat;
                    $reason .= "<p>" . $this->translate("Challenge was Rejected. Generated Threat was ") . $defenderThreat . ".";
                    if ($defenderThreat > $stat && ! $defenderThreatIsLethal)
                    {
                        $wounds = $stat;
                        $reduction = $defenderThreat - $stat;
                        $reason .= "<p>" . $this->translate("Threat was reduced by ") . $reduction . " due to Restricted Hostilities (Stat value of " . $stat . "). ";
                    }

                    if ($wounds > 0)
                    {
                        $sourceId = $performer !== null ? $performer->Id : $performerId;
                        $event = EventFactory::createCharacterBeingWoundedEvent($target->Id, $sourceId, $wounds, $reason);
                        $this->theah->queueEvent($event);
                    }
                }
            }

            // WHY: EventChallengeRejected clears ResetOnDuelEnd Techniques via handleEvent;
            // belt-and-suspenders for attachments that miss the card walk (same shape as
            // stDuelEnd safety-net). Challenge Technique was Used at ActivateTechnique.
            $this->clearResetOnDuelEndTechniquesForCharacter((int) $performerId);
            $this->clearResetOnDuelEndTechniquesForCharacter((int) $targetId);

            $resolvedPlayerId = $performer !== null
                ? $performer->ControllerId
                : (int) $this->globals->get(GAME::CURRENT_PLAYER);
            $actionResolvedEvent = EventFactory::createActionResolvedEvent($resolvedPlayerId);
            $this->theah->queueEvent($actionResolvedEvent);
            $this->clearChallengeLastKnownParticipants();

            $this->gamestate->nextState("rejected");
        }
    }

    public function stDuelStarted()
    {
        $sql = "SELECT MAX(duel_id) FROM duel";
        $result = $this->getUniqueValueFromDB($sql);
        $duelId = $result + 1;
        $this->globals->set(GAME::DUEL_ID, $duelId);
        
        $this->globals->set(GAME::IN_DUEL, true);
        $this->globals->set(GAME::DUEL_TYPE, GAME::NORMAL_DUEL_TYPE);
        
        $challengerId = $this->globals->get(GAME::CHOSEN_PERFORMER);
        $challenger = $this->getCardObjectFromDb($challengerId);
        $defenderId = $this->globals->get(GAME::CHOSEN_TARGET);
        $defender = $this->getCardObjectFromDb($defenderId);
        $challengerThreat = $this->globals->get(GAME::CHALLENGER_THREAT);
        $defenderThreat = $this->globals->get(GAME::DEFENDER_THREAT);
        
        $sql = "INSERT INTO duel (duel_id, challenging_player_id, challenger_id, defending_player_id, defender_id, challenger_threat, defender_threat) 
        VALUES ($duelId, {$challenger->ControllerId}, $challengerId, {$defender->ControllerId}, $defenderId, $challengerThreat, $defenderThreat)";
        $this->DbQuery($sql);
        
        $this->notifyAllPlayers("duelStarted", clienttranslate('A DUEL HAS STARTED.'), [
            "duelId" => $duelId,
            "challengerId" => $challengerId,
            "challengerName" => $challenger->Name,
            "challengingPlayerId" => $challenger->ControllerId,
            "defenderId" => $defenderId,
            "defenderName" => $defender->Name,
            "defendingPlayerId" => $defender->ControllerId,
            "challengerThreat" => $challengerThreat,
            "defenderThreat" => $defenderThreat,
            "challengeStat" => $this->globals->get(Game::CHALLENGE_STAT),
        ]);

        $event = $this->theah->createEvent(Events::DuelStarted);
        if ($event instanceof EventDuelStarted)
        {
            $event->challengerId = $challengerId;
            $event->defenderId = $defenderId;
        }
        $this->theah->queueEvent($event);
        
        $this->gamestate->nextState();
    }

    public function stDuelNewRound()
    {
        $duelId = $this->globals->get(GAME::DUEL_ID);
        $round = 1;
        
        if ( ! $this->globals->has(GAME::DUEL_ROUND))
            $this->globals->set(GAME::DUEL_ROUND, $round);
        else
        {
            $round = $this->globals->get(GAME::DUEL_ROUND) + 1;
            $this->globals->set(GAME::DUEL_ROUND, $round);
        }

        // WHY: Per-round duel action allowances; must not carry across rounds.
        $this->globals->delete(Game::DUEL_PENDING_MANEUVER_CARD);
        $this->globals->delete(Game::DUEL_MANUEVER_ID);
        $this->globals->delete(Game::NEXT_COMBAT_CARD);

        $sql = "SELECT 
            challenging_player_id, 
            challenger_id, 
            challenger_threat, 
            defending_player_id, 
            defender_id, 
            defender_threat 
            FROM duel WHERE duel_id = {$duelId}";
        $result = $this->getObjectListFromDb($sql)[0];
        $challengingPlayerId = $result['challenging_player_id'];
        $challengerId = $result['challenger_id'];
        $challengerThreat = $result['challenger_threat'];
        $challengerThreatIsLethal = 0;
        $defenderThreatIsLethal = $this->globals->get(GAME::DEFENDER_THREAT_IS_LETHAL, false) ? 1 : 0;
        
        $defendingPlayerId = $result['defending_player_id'];
        $defenderId = $result['defender_id'];
        $defenderThreat = $result['defender_threat'];
        
        $challenger = $this->getCardObjectFromDb($challengerId);
        $defender = $this->getCardObjectFromDb($defenderId);
        $wounds = $defenderThreat;

        //If the first round, then the defender is the active player
        $actorId = 0;
        $actor = null;
        $playerId = 0;
        if ($round == 1)
        {
            $actorId = $defenderId;
            $actor = $defender;
            $playerId = $defendingPlayerId;

            $this->globals->set(Game::DUEL_CURRENT_PLAYER, $playerId);
            $changeEvent = EventFactory::createChangeActivePlayerEvent($playerId);
            $this->theah->queueEvent($changeEvent);
        }
        else
        {
            //Get the actor from the previous round
            $sql = "SELECT actor_id, ending_challenger_threat, ending_defender_threat, challenger_threat_is_lethal, defender_threat_is_lethal FROM duel_round WHERE duel_id = {$duelId} AND round = " . ($round - 1);
            $result = $this->getObjectListFromDB($sql)[0];
            $lastActorId = $result['actor_id'];
            $challengerThreat = $result['ending_challenger_threat'];
            $challengerThreatIsLethal = $result['challenger_threat_is_lethal'];
            $defenderThreat = $result['ending_defender_threat'];
            $defenderThreatIsLethal = $result['defender_threat_is_lethal'];

            if ($lastActorId == $challengerId)
            {
                $actorId = $defenderId;
                $actor = $defender;
                $playerId = $defendingPlayerId;
                $wounds = $defenderThreat;
            }
            else
            {
                $actorId = $challengerId;
                $actor = $challenger;
                $playerId = $challengingPlayerId;
                $wounds = $challengerThreat;
            }
        }

        $pendingChallengerThreat = $this->globals->get(Game::PENDING_CHALLENGER_THREAT, 0);
        $pendingDefenderThreat = $this->globals->get(Game::PENDING_DEFENDER_THREAT, 0);
        if ($pendingChallengerThreat > 0 || $pendingDefenderThreat > 0)
        {
            $challengerThreat += $pendingChallengerThreat;
            $defenderThreat += $pendingDefenderThreat;

            if ($actorId == $challengerId)
                $wounds += $pendingChallengerThreat;
            else
                $wounds += $pendingDefenderThreat;

            $this->globals->delete(Game::PENDING_CHALLENGER_THREAT);
            $this->globals->delete(Game::PENDING_DEFENDER_THREAT);
        }

        $serialized = addslashes(serialize($actor));
        $sql = "INSERT INTO duel_round (
            duel_id, 
            round, 
            player_id, 
            actor_id, 
            actor_serialized, 
            challenger_id, 
            defender_id, 
            starting_challenger_threat, 
            starting_defender_threat, 
            ending_challenger_threat, 
            ending_defender_threat, 
            challenger_threat_is_lethal,
            defender_threat_is_lethal,
            combat_riposte,
            combat_parry,
            combat_thrust,
            technique_riposte,
            technique_parry,
            technique_thrust,
            maneuver_riposte,
            maneuver_parry,
            maneuver_thrust,
            wounds_taken
        ) 
        VALUES (
            $duelId, 
            $round, 
            $playerId, 
            $actorId, 
            '$serialized', 
            $challengerId, 
            $defenderId, 
            $challengerThreat, 
            $defenderThreat, 
            $challengerThreat, 
            $defenderThreat, 
            $challengerThreatIsLethal,
            $defenderThreatIsLethal,
            0, 
            0, 
            0, 
            0, 
            0, 
            0, 
            0,
            0,
            0,
            $wounds
        )";
        $this->DbQuery($sql);

        $event = $this->theah->createEvent(Events::DuelNewRound);
        if ($event instanceof EventDuelNewRound)
        {
            $event->duelId = $duelId;
            $event->round = $round;
            $event->playerId = $playerId;
            $event->actorId = $actorId;
            $event->challengerId = $challengerId;
            $event->defenderId = $defenderId;
            $event->challengerThreat = $challengerThreat;
            $event->defenderThreat = $defenderThreat;
            $event->challengerThreatIsLethal = $challengerThreatIsLethal;
            $event->defenderThreatIsLethal = $defenderThreatIsLethal;

            $event->wounds = $wounds;
        }
        $this->theah->queueEvent($event);

        $this->gamestate->nextState();
    }

    public function stResetDuelAction(): void
    {
        $this->globals->delete(Game::ABNORMAL_FLOW);
    }

    public function stDuelGetManeuverFromCombatCardCost(): void
    {
        $cardId = $this->globals->get(Game::DUEL_PENDING_MANEUVER_CARD);
        $card = $this->getCardObjectFromDb($cardId);
        $this->globals->set(Game::CHOSEN_CARD_COST, $card->WealthCost);

        $event = EventFactory::createEnteringPayStateEvent($this->getActivePlayerId(), $card->Id, Game::PAY_STATE_USE_MANEUVER_FROM_COMBAT_CARD);
        $this->theah->queueEvent($event);

        $this->gamestate->nextState();
    }

    public function stApplyCombatCardStats(): void
    {
        $duelId = $this->globals->get(Game::DUEL_ID);
        $round = $this->globals->get(Game::DUEL_ROUND);

        $sql = "SELECT actor_id FROM duel_round where duel_id = $duelId AND round = $round";
        $actorId = $this->getUniqueValueFromDB($sql);
        $adversaryId = $this->theah->getDuelOpponentId($actorId);

        $cardId = $this->globals->get(GAME::CHOSEN_CARD);
        $card = $this->getCardObjectFromDb($cardId);

        // WHY: When Roll the Bones (01114) is the active combat card, the gambled
        // chosen card's combat values are added to 01114 instead of being played.
        // We attribute the stats to 01114's combat card row (so reactions targeting
        // a combat card find 01114), skip inserting a second duel_round_combat_card
        // entry, and do not arm a pending maneuver for the sunk gamble card.
        $rollTheBonesCardId = $this->globals->get(Game::ROLL_THE_BONES_CARD_ID, 0);
        $isRollTheBonesGambleStats = $rollTheBonesCardId > 0
            && $cardId != $rollTheBonesCardId
            && $this->globals->get(Game::GAMBLE_TYPE, Game::GAMBLE_TYPE_NORMAL) == Game::GAMBLE_TYPE_ROLL_THE_DICE;

        if (!$isRollTheBonesGambleStats)
        {
            $sql = "INSERT INTO duel_round_combat_card (duel_id, round, combat_card_id) VALUES ($duelId, $round, $cardId)";
            $this->DbQuery($sql);
        }

        $sql = "SELECT gambled from duel_round where duel_id = $duelId AND round = $round";
        $gambled = $this->getUniqueValueFromDB($sql);

        $combatCardId = $isRollTheBonesGambleStats ? $rollTheBonesCardId : $cardId;

        $event = $this->theah->createEvent(Events::DuelCalculateCombatCardStats);
        if ($event instanceof EventDuelCalculateCombatCardStats)
        {
            $event->actorId = $actorId;
            $event->adversaryId = $adversaryId;
            $event->combatCardId = $combatCardId;
            $event->addRiposte($card->Riposte);
            $event->dashedRiposte = $card->DashedRiposte;
            $event->addParry($card->Parry);
            $event->dashedParry = $card->DashedParry;
            $event->addThrust($card->Thrust);
            $event->dashedThrust = $card->DashedThrust;
            // WHY: FREE gambles (01135) leave duel_round.gambled unchanged (NULL if the
            // cancelled play was from hand; 1 if it was already a voluntary gamble).
            // The replacement was still obtained by gambling — Sanjay and similar need
            // event->gambled true even when the DB flag stayed NULL.
            // WHY RtB additive always gambled=false (even if duel_round.gambled=1):
            // the chosen card is not a combat card — its values are added to 01114.
            // Sanjay already applied on 01114's own stats pass if 01114 was gambled;
            // granting again here would double the +1 Riposte.
            $event->gambled = ! $isRollTheBonesGambleStats && (
                $gambled == 1
                || $this->globals->get(Game::DUEL_GAMBLED, false)
            );
            $event->statsAddedToExistingCombatCard = $isRollTheBonesGambleStats;
        }
        $this->theah->queueEvent($event);

        if ($isRollTheBonesGambleStats)
        {
            $this->globals->delete(Game::ROLL_THE_BONES_CARD_ID);
            $this->globals->set(Game::GAMBLE_TYPE, Game::GAMBLE_TYPE_NORMAL);
        }

        $this->gamestate->nextState();
    }

    public function stResolveManeuverFromCombatCard(): void
    {
        $playerId = $this->getActivePlayerId();
        $actor = $this->theah->getDuelRoundActor();
        $maneuverId = $this->globals->get(Game::DUEL_MANUEVER_ID, null);
        if ($maneuverId != null)
        {
            $cardId = $this->globals->get(Game::DUEL_PENDING_MANEUVER_CARD, 0);
            if ($cardId == 0)
            {
                $cardId = $this->globals->get(GAME::CHOSEN_CARD);
            }

            $activateEvent = EventFactory::createManeuverActivatedEvent($playerId, $cardId, $maneuverId);
            $this->theah->eventCheck($activateEvent);
            $this->theah->queueEvent($activateEvent);
    
            $adversaryId = $this->theah->getDuelOpponentId($actor->Id);
    
            $resolveEvent = $this->theah->createEvent(Events::ResolveManeuver);
            if ($resolveEvent instanceof EventResolveManeuver)
            {
                $resolveEvent->playerId = $playerId;
                $resolveEvent->adversaryId = $adversaryId;
                $resolveEvent->maneuverId = $maneuverId;
            }
            $this->theah->eventCheck($resolveEvent);
            $this->theah->queueEvent($resolveEvent);
    
            $threatEvent = $this->theah->createEvent(Events::DuelCalculateManeuverValues);
            if ($threatEvent instanceof EventDuelCalculateManeuverValues)
            {
                $threatEvent->actorId = $actor->Id;
                $threatEvent->adversaryId = $adversaryId;
                $threatEvent->maneuverId = $maneuverId;
            }

            $this->theah->eventCheck($threatEvent);
            $this->theah->queueEvent($threatEvent);

            $this->globals->delete(Game::DUEL_MANUEVER_ID);
            // WHY: Maneuver consumed; clear so the hub does not re-offer it.
            $this->globals->delete(Game::DUEL_PENDING_MANEUVER_CARD);
        }

        // WHY: This is a "game" state with a single "" transition. nextState() used to sit
        // inside the if, so reaching here with no maneuver id left the machine stalled.
        $this->gamestate->nextState();
    }

    //Handles whether special conditions (like Broken Time) exist for another combat card
    public function stSetNextCombatCard(): void
    {
        $nextCombatCard = $this->globals->get(Game::NEXT_COMBAT_CARD, 0);
        $rollTheBonesActivated = $this->globals->get(Game::ROLL_THE_BONES_ACTIVATED, false);
        if ($nextCombatCard > 0)
        {
            $this->globals->delete(Game::NEXT_COMBAT_CARD);
            $card = $this->theah->getCardById($nextCombatCard);

            // WHY: Broken-Time parks its chosen card outside any location buildCity
            // loads, so if the world was rebuilt since then getCardById handed back a
            // detached DB copy. Register it, or later handlers in this request each get
            // their own instance and IsUpdated mutations are never written back.
            $this->theah->addCardToWorld($card);

            $this->globals->set(Game::CHOSEN_CARD, $card->Id);

            // WHY: Same stale-ControllerId hazard as actGambleCardChosen — faction-deck
            // Risks may not match the duel-round actor. Attribute play to the actor.
            $actor = $this->theah->getDuelRoundActor();
            $playerId = $actor !== null && $actor->ControllerId
                ? $actor->ControllerId
                : $card->ControllerId;
            $card->ControllerId = $playerId;
            $card->clearAbilityUsedFlags();
            $this->updateCardObjectInDb($card);

            // WHY: Broken-Time's additional combat card is a real play — announce it
            // the same way actDuelActionChooseCombatCard does so reactions on
            // CombatCardAnnounced (02039, 01135, etc.) can fire before stats.
            $announceEvent = EventFactory::createCombatCardAnnouncedEvent($playerId, $card->Id);
            $this->theah->queueEvent($announceEvent);

            // WHY: Playing the additional combat card is atomic with resolving
            // Broken-Time's Maneuver — the player must not be able to slip a
            // Technique in between. So it is played here rather than being offered
            // back on the duel action hub. The card comes straight from the Faction
            // Deck, never through the hand, so there is no hand stock to correct.
            $this->moveCard($card->Id, Game::LOCATION_DUELING_LINE, $playerId, $card);

            // WHY: The new combat card carries its own Maneuver option, offered from
            // the hub once its stats are applied.
            $this->globals->set(Game::DUEL_PENDING_MANEUVER_CARD, $card->Id);

            $transitionEvent = EventFactory::createTransitionEvent($playerId, $card->Id, "applyCombatCardStats");
            $this->theah->queueEvent($transitionEvent);

            $this->gamestate->nextState("announceCombatCard");
        }
        elseif ($rollTheBonesActivated)
        {
            $this->globals->delete(Game::ROLL_THE_BONES_ACTIVATED);
            $this->theah->buildCity();
            $actor = $this->theah->getDuelRoundActor();
            $gambleCheck = EventFactory::createDuelAttemptGambleEvent($actor->Id);
            $this->theah->eventCheck($gambleCheck);
            $this->gamestate->nextState("rollTheBones");
        }
        else
        {
            $this->gamestate->nextState("noMoreCombatCards");
        }
    }

    public function stDuelGambleSetup(): void
    {
        $this->theah->buildCity();
        $actor = $this->theah->getDuelRoundActor();

        $event = EventFactory::createGambleSetupEvent($actor->Id, $actor->ControllerId);
        $this->theah->eventCheck($event);
        $this->theah->queueEvent($event);

        $this->gamestate->nextState("processEvents");
    }

    public function stDuelGambleRevealed(): void
    {
        $this->theah->buildCity();
        $actor = $this->theah->getDuelRoundActor();
        $playerId = $actor->ControllerId;
        $count = $this->globals->get(Game::GAMBLE_REVEAL_COUNT, 2);
        $fromBottom = $this->globals->get(Game::GAMBLE_REVEAL_FROM_BOTTOM, false);
        $deckCards = $fromBottom
            ? $this->getCardsOnBottomOfPlayerFactionDeck($playerId, $count)
            : $this->getCardsOnTopOfPlayerFactionDeck($playerId, $count);
        $revealedCardIds = array_map(fn($c) => (int)$c['id'], $deckCards);

        $event = EventFactory::createDuelGambleCardsRevealedEvent($actor->Id, $playerId, $revealedCardIds);
        $this->theah->eventCheck($event);
        $this->theah->queueEvent($event);

        $this->gamestate->nextState("processEvents");
    }

    /**
     * Book Resolve Threat: commit mid-round visual R/P/T with live Absent Adversary,
     * then convert the actor's leftover pool to wounds. End of Round movers run next.
     *
     * WHY: Hub updates ending_* as combat/maneuver/technique resolve for the duel table
     * (visual projection). Destroy can race after Calculate, and last-known Location made
     * EoR miss locker — combat-card Riposte/Thrust then carried. One commit here matches
     * Combat Values then Resolve Threat without changing mid-round UX.
     */
    public function stDuelResolveThreat(): void
    {
        $this->theah->buildCity();

        $duelId = $this->globals->get(Game::DUEL_ID);
        $round = $this->globals->get(Game::DUEL_ROUND);

        $sql = "SELECT challenger_id, defender_id FROM duel where duel_id = $duelId";
        $result = $this->getObjectListFromDB($sql)[0];
        $challengerId = (int) $result['challenger_id'];
        $defenderId = (int) $result['defender_id'];

        $sql = "SELECT * FROM duel_round where duel_id = $duelId AND round = $round";
        $values = $this->getObjectListFromDB($sql)[0];

        $actorId = (int) $values['actor_id'];
        $actor = $this->theah->getCharacterById($actorId);
        $adversaryId = ($actorId == $challengerId) ? $defenderId : $challengerId;
        // Last-known for RH / messaging when the live card is in the Locker.
        $adversary = $this->theah->getDuelRoundOpponent();

        $projectedChallenger = (int) $values['ending_challenger_threat'];
        $projectedDefender = (int) $values['ending_defender_threat'];

        // Commit Combat Values from starting_* + stored combat/maneuver/technique R/P/T.
        // Live adversaryAbsent discards Riposte bounce / Thrust (rulebook p.27).
        $this->theah->rebuildDuelRoundEndingThreats();

        $sql = "SELECT * FROM duel_round where duel_id = $duelId AND round = $round";
        $values = $this->getObjectListFromDB($sql)[0];
        $committedChallenger = (int) $values['ending_challenger_threat'];
        $committedDefender = (int) $values['ending_defender_threat'];

        // WHY both-dead only: Absent Adversary already dropped *new* sends on commit.
        // Wiping a living split or locker adversary would also clear starting_* carry
        // (Final Strike / cannot escape threat already in pool). Both dead leaves no one
        // to resolve the destroyed side's pool — clear it so empty-pool end can fire.
        $liveAdversary = $this->theah->getCharacterById($adversaryId);
        $actorIsDead = $actor !== null && (
            strpos($actor->Location, "Locker-") !== false
            || ($actor->hasTrait("Brute") && strpos($actor->Location, "Discard-") !== false)
        );
        $adversaryIsDead = $liveAdversary === null
            || $this->characterIsInDiscardOrLocker($liveAdversary)
            || strpos($liveAdversary->Location, "Locker-") !== false
            || ($liveAdversary->hasTrait("Brute") && strpos($liveAdversary->Location, "Discard-") !== false);

        if ($actorIsDead && $adversaryIsDead)
        {
            $adversaryThreatField = ($actorId == $challengerId)
                ? "ending_defender_threat"
                : "ending_challenger_threat";
            $sql = "UPDATE duel_round SET $adversaryThreatField = 0 WHERE duel_id = $duelId AND round = $round";
            $this->DbQuery($sql);
            $committedChallenger = ($adversaryThreatField === "ending_challenger_threat") ? 0 : $committedChallenger;
            $committedDefender = ($adversaryThreatField === "ending_defender_threat") ? 0 : $committedDefender;
        }

        if ($projectedChallenger != $committedChallenger || $projectedDefender != $committedDefender)
        {
            $challenger = $this->theah->getCharacterById($challengerId) ?? $adversary;
            $defender = $this->theah->getCharacterById($defenderId) ?? $adversary;
            if ($actorId == $challengerId)
            {
                $challenger = $actor ?? $challenger;
                $defender = $liveAdversary ?? $adversary ?? $defender;
            }
            else
            {
                $defender = $actor ?? $defender;
                $challenger = $liveAdversary ?? $adversary ?? $challenger;
            }

            $effects = "";
            if ($projectedChallenger != $committedChallenger && $challenger !== null)
            {
                $effects .= sprintf(
                    $this->translate("<p>%s Threat committed from %d to %d (Absent Adversary / Combat Values)."),
                    $challenger->getInjectCode(),
                    $projectedChallenger,
                    $committedChallenger
                );
            }
            if ($projectedDefender != $committedDefender && $defender !== null)
            {
                $effects .= sprintf(
                    $this->translate("<p>%s Threat committed from %d to %d (Absent Adversary / Combat Values)."),
                    $defender->getInjectCode(),
                    $projectedDefender,
                    $committedDefender
                );
            }

            $woundsTaken = ($actorId == $challengerId) ? $committedChallenger : $committedDefender;
            $deck = $this->getGameDeckObject();
            $handCount = $actor !== null ? count($deck->getPlayerHand($actor->ControllerId)) : 0;

            // WHY mode combat + statsAddedToExistingCombatCard: client updates ending chips
            // without placing a card or mutating R/P/T cells when deltas are 0. New notif
            // names would break older clients mid-table.
            $this->notify->all("updateRoundWithCombatStats", clienttranslate('Duel Update: Combat Values resolved. ${effects}'), [
                'i18n' => ['effects'],
                "round" => $round,
                "mode" => "combat",
                "statsAddedToExistingCombatCard" => true,
                "combatCard" => [
                    "id" => 0,
                    "image" => "",
                    "controllerId" => $actor->ControllerId ?? 0,
                    "dashedRiposte" => false,
                    "dashedParry" => false,
                    "dashedThrust" => false,
                ],
                "effects" => $effects,
                "riposte" => 0,
                "parry" => 0,
                "thrust" => 0,
                "endingChallengerThreatBefore" => $projectedChallenger,
                "endingDefenderThreatBefore" => $projectedDefender,
                "endingChallengerThreatAfter" => $committedChallenger,
                "endingDefenderThreatAfter" => $committedDefender,
                "challengerThreatIsLethal" => (int) ($values['challenger_threat_is_lethal'] ?? 0),
                "defenderThreatIsLethal" => (int) ($values['defender_threat_is_lethal'] ?? 0),
                "wounds" => $woundsTaken,
                "handCount" => $handCount,
            ]);
        }

        $sql = "SELECT * FROM duel_round where duel_id = $duelId AND round = $round";
        $values = $this->getObjectListFromDB($sql)[0];

        // Any threat remaining for the actor is applied as wounds
        $threat = 0;
        $field = "";
        $lethalField = "";
        $lethal = 0;
        if ($actorId == $challengerId)
        {
            $threat = $values['ending_challenger_threat'];
            $lethal = $values['challenger_threat_is_lethal'];
            $field = "ending_challenger_threat";
            $lethalField = "challenger_threat_is_lethal";
        }
        else
        {
            $threat = $values['ending_defender_threat'];
            $lethal = $values['defender_threat_is_lethal'];
            $field = "ending_defender_threat";
            $lethalField = "defender_threat_is_lethal";
        }
        $sql = "UPDATE duel_round SET $field = 0, $lethalField = 0 WHERE duel_id = $duelId AND round = $round";
        $this->DbQuery($sql);

        if ($threat > 0 && $actor !== null)
        {
            $combatStatUsed = $this->globals->get(GAME::CHALLENGE_STAT);

            // WHY: Restricted Hostilities caps at the adversary's duel-stat Last Known
            // Information when they are destroyed (rulebook). Destroy recreates printed
            // Modified*; getDuelRoundOpponent / getLastKnownDuelCharacter restore the
            // in-play snapshot (attachments included). Same shape as refuse RH.
            $rhSource = $adversary;
            if ($liveAdversary === null || $this->characterIsInDiscardOrLocker($liveAdversary))
            {
                $lastKnown = $this->getLastKnownDuelCharacter($adversaryId);
                if ($lastKnown !== null)
                {
                    $rhSource = $lastKnown;
                }
            }

            $stat = match ($combatStatUsed) {
                GAME::STAT_FINESSE => $rhSource->ModifiedFinesse,
                GAME::STAT_INFLUENCE => $rhSource->ModifiedInfluence,
                default => $rhSource->ModifiedCombat,
            };
            $reason = "<p>$threat " . $this->translate("Threat was left over in their Pool.");

            if ($lethal == 1)
            {
                $reason .= "<p>" . $this->translate("Threat was LETHAL.");
            }

            $wounds = $threat;
            if ($threat > $stat && $lethal == 0)
            {
                switch ($combatStatUsed)
                {
                    case GAME::STAT_COMBAT:
                        $reason .= "<p>" . $this->translate("Stat Used for Duel is Combat.");
                        break;
                    case GAME::STAT_FINESSE:
                        $reason .= "<p>" . $this->translate("Stat Used for Duel is Finesse.");
                        break;
                    case GAME::STAT_INFLUENCE:
                        $reason .= "<p>" . $this->translate("Stat Used for Duel is Influence.");
                        break;
                }
                $wounds = $stat;
                $reduction = $threat - $stat;
                $reason .= "<p>" . $this->translate("Wounds were reduced by ") . $reduction . " due to Restricted Hostilities (Stat value of " . $stat . "). ";
            }

            // WHY HIGH: BeingWounded only *queues* CharacterWounded (hub). Default MEDIUM
            // put CharacterWounded after EventDuelEndOfRound (same priority, later event_id),
            // so movers ran before wound reactions (Friends at Sea / Scallywag on Odette EoR).
            $sourceId = $adversary !== null ? $adversary->Id : $adversaryId;
            $event = EventFactory::createCharacterBeingWoundedEvent($actor->Id, $sourceId, $wounds, $reason);
            $event->priority = Event::HIGH_PRIORITY;
            $this->theah->queueEvent($event);
        }

        $this->gamestate->nextState();
    }

    public function stDuelEndOfRound(): void
    {
        $this->theah->buildCity();

        $duelId = $this->globals->get(Game::DUEL_ID);
        $round = $this->globals->get(Game::DUEL_ROUND);

        $sql = "SELECT actor_id FROM duel_round where duel_id = $duelId AND round = $round";
        $actorId = (int) $this->getUniqueValueFromDB($sql);
        $actor = $this->theah->getCharacterById($actorId);
        if ($actor === null)
        {
            $actor = $this->theah->getDuelRoundActor();
        }

        // EndOfRound movers (Technique_01036, Maneuver_01164, Escape, etc.) run after
        // Resolve Threat committed pools and queued leftover wounds.
        $controllerId = $actor !== null ? $actor->ControllerId : (int) $this->globals->get(Game::DUEL_CURRENT_PLAYER);
        $event = EventFactory::createDuelEndOfRoundEvent($controllerId, $actorId);
        $this->theah->queueEvent($event);

        $this->globals->delete(GAME::CHOSEN_TECHNIQUE_IS_MAIN);
        $this->globals->delete(GAME::CHOSEN_TECHNIQUE);
        $this->globals->delete(GAME::CHOSEN_MANEUVER);
        $this->globals->delete(GAME::CHOSEN_CARD);
        $this->globals->delete(GAME::CHOSEN_CARD_COST);
        $this->globals->delete(GAME::NEXT_COMBAT_CARD);
        // WHY: Unravel the Thread Sorceries +1 Parry is "this round" only.
        $this->globals->delete(Game::UNRAVEL_THE_THREAD_CONTROLLER_ID);
        $this->globals->delete(Game::UNRAVEL_THE_THREAD_BONUSES);
        // WHY: Mireli's Revision -2 Thrust is "during their next round". Expire when that
        // adversary finishes — must not live on the Risk (Miyato lockers it; clone gone).
        Maneuver_01135::expirePendingForActor($this, $actorId);
        $this->globals->delete(GAME::DISCOUNT);
        $this->globals->delete(GAME::REVEALED_CARDS);
        $this->globals->delete(Game::DUEL_GAMBLED);
        $this->globals->delete(Game::DUEL_MANUEVER_ID);
        $this->globals->delete(Game::GAMBLE_TYPE);
        $this->globals->delete(Game::ROLL_THE_BONES_ACTIVATED);
        $this->globals->delete(Game::ROLL_THE_BONES_CARD_ID);
        $this->globals->delete(Game::GAMBLE_REVEAL_COUNT);
        $this->globals->delete(Game::GAMBLE_REVEAL_EXPLANATIONS);
        $this->globals->delete(Game::GAMBLE_REVEAL_FROM_BOTTOM);

        $this->gamestate->nextState();
    }

    public function stDuelNextPlayer(): void
    {
        $currentPlayerId = $this->globals->get(Game::DUEL_CURRENT_PLAYER);
        $this->giveExtraTime($currentPlayerId);

        $duelId = $this->globals->get(Game::DUEL_ID);
        $round = $this->globals->get(Game::DUEL_ROUND);
        $challengerId = $this->theah->getDuelChallengerId();

        // WHY: Combat Values commit + leftover zero already ran in
        // stDuelResolveThreat BEFORE EndOfRound movers. Pool values below are
        // post-commit; do not zero them again here (would wipe threat after Daniella flees).
        $sql = "SELECT * FROM duel_round where duel_id = $duelId AND round = $round";
        $values = $this->getObjectListFromDB($sql)[0];
        $endingChallengerThreat = $values['ending_challenger_threat'];
        $endingDefenderThreat = $values['ending_defender_threat'];

        $hasPendingThreat = $this->globals->get(Game::PENDING_CHALLENGER_THREAT, 0) > 0
            || $this->globals->get(Game::PENDING_DEFENDER_THREAT, 0) > 0;

        if ($endingChallengerThreat == 0 && $endingDefenderThreat == 0 && !$hasPendingThreat)
        {
            $this->notifyAllPlayers("message", clienttranslate('No Threat remains in either player pool.'), []);
            
            $this->gamestate->nextState("endOfDuel");
            return;
        }

        // WHY continue despite flee / Home / destroyed adversary: Comprehensive Rulebook
        // (p.24–27) — a duel ends ONLY when neither pool has threat. Moving During a
        // Duel (Hexenjagd Forced Home, Daniella 01036, etc.) takes the pool with the
        // character; Absent Adversary only discards *new* threat being sent. Final
        // Strike continues after an adversary is destroyed while pool threat remains.
        // Location/presence must NOT abort here (Sept 2026 flee-ends was wrong vs book).
        // New threat to a non-co-located / locker adversary is discarded in
        // DB::updateRoundWithCombatStats.
        //
        // WHY actor_id from $values, not getDuelRoundActor(): leftover Resolve Threat
        // wounds / EndOfRound movers can destroy the actor before NextPlayer. Locker is
        // omitted from buildCity; getDuelRoundActor() can then return null and $actor->Id
        // fatals (prod 261215-0354). This state only needs the id to hand the turn over.
        $actorId = (int) $values['actor_id'];

        $sql = "SELECT challenging_player_id, defending_player_id FROM duel where duel_id = $duelId";
        $result = $this->getObjectListFromDB($sql)[0];
        $challengingPlayerId = $result['challenging_player_id'];
        $defendingPlayerId = $result['defending_player_id'];        

        // Change to the next player in the duel
        if ($actorId == $challengerId)
        {
            $this->globals->set(Game::DUEL_CURRENT_PLAYER, $defendingPlayerId);
            $this->gamestate->changeActivePlayer($defendingPlayerId);
        }
        else
        {
            $this->globals->set(Game::DUEL_CURRENT_PLAYER, $challengingPlayerId);
            $this->gamestate->changeActivePlayer($challengingPlayerId);
        }

        $this->gamestate->nextState("newRound");
    }

    public function stDuelEnd(): void
    {
        $duelId = $this->globals->get(Game::DUEL_ID);
        $this->globals->set(GAME::IN_DUEL, false);

        // WHY: Desideria _04003a defers Thug→hand until duel end so stDuelNextPlayer
        // still sees Locker/Discard (death). If Desideria died from her wound cost,
        // her reaction instance was reinstantiated and EventDuelEnd may miss her —
        // flush any leftover per-player globals here.
        Reaction_04003a::flushPendingRecovers($this);

        // WHY: Tomoe Sango _04043 — primary clear is immediate on Destroy/Locker. This is a
        // safety-net flush if that path missed after destroy recreate (AffectedCharacterId
        // wiped; locker cards not in buildCity so EventDuelEnd never hits her).
        _04043::clearPendingDebuff($this);

        // WHY: Soline _01089 — primary clear is EventDuelEnd → raiseFinesse. Flush any
        // leftover aura condition + stored -1 if AffectedCharacterId was lost.
        _01089::clearLeftoverDebuffs($this);

        $this->globals->delete(Game::CHALLENGE_CANCELLED);
        $this->clearChallengeLastKnownParticipants();
        $this->globals->delete(Game::DUEL_CURRENT_PLAYER);
        $this->globals->delete(Game::CHALLENGE_STAT);
        $this->globals->delete(Game::CHALLENGER_THREAT);
        $this->globals->delete(Game::DEFENDER_THREAT);
        $this->globals->delete(Game::DEFENDER_THREAT_IS_LETHAL);
        $this->globals->delete(Game::CHALLENGE_ACCEPTED);
        $this->globals->delete(Game::DUEL_ID);
        $this->globals->delete(Game::DUEL_ROUND);
        $this->globals->delete(Game::DUEL_CHALLENGER);
        $this->globals->delete(Game::DUEL_DEFENDER);
        $this->globals->delete(Game::DUEL_GAMBLED);
        $this->globals->delete(Game::GAMBLE_TYPE);
        $this->globals->delete(Game::ROLL_THE_BONES_ACTIVATED);
        $this->globals->delete(Game::ROLL_THE_BONES_CARD_ID);
        $this->globals->delete(Game::GAMBLE_REVEAL_COUNT);
        $this->globals->delete(Game::GAMBLE_REVEAL_EXPLANATIONS);
        $this->globals->delete(Game::GAMBLE_REVEAL_FROM_BOTTOM);
        $this->globals->delete(Game::ABNORMAL_FLOW);
        $this->globals->delete(Game::PENDING_CHALLENGER_THREAT);
        $this->globals->delete(Game::PENDING_DEFENDER_THREAT);
        // WHY: Safety-net — Maneuver_01135 EventDuelEnd may miss if Risk is in locker
        // (not in buildCity) and the Miyato clone was already removed at NewRound.
        Maneuver_01135::clearAllPending($this);
        Maneuver_01129::clearLock($this);
        $this->globals->delete(Game::DUEL_PENDING_MANEUVER_CARD);
        $this->globals->delete(Game::DUEL_MANUEVER_ID);
        $this->globals->delete(Game::NEXT_COMBAT_CARD);

        $sql = "SELECT challenging_player_id, defending_player_id, challenger_id, defender_id FROM duel where duel_id = $duelId";
        $result = $this->getObjectListFromDB($sql)[0];

        $challengerId = $result['challenger_id'];
        $defenderId = $result['defender_id'];

        //See if Terrell Brandt is in the duel and was not destroyed
        $challenger = $this->theah->getCharacterById($challengerId);
        $defender = $this->theah->getCharacterById($defenderId);
        $terrell = $challenger instanceof _01042 ? $challenger : ($defender instanceof _01042 ? $defender : null);
        $terrellInDuel = $terrell !== null && !$this->characterIsInDiscardOrLocker($terrell) && !$terrell->abilitiesAreBlanked();

        if ($terrellInDuel)
        {
            $this->notifyAllPlayers("message", clienttranslate('${terrell_inject_code} is in the duel. Attachments in his dueling line will be returned to his hand.'), [
                "terrell_inject_code" => $terrell->getInjectCode(),
            ]);
        }

        $event = $this->theah->createEvent(Events::DuelEnd);
        if ($event instanceof EventDuelEnd)
        {
            $event->challengingPlayerId = $result['challenging_player_id'];
            $event->defendingPlayerId = $result['defending_player_id'];
            $event->challengerId = $challengerId;
            $event->defenderId = $defenderId;
        }
        $this->theah->queueEvent($event);

        // WHY: Safety-net — EventDuelEnd clears ResetOnDuelEnd Techniques via card
        // handleEvent, but an attachment that was Used via getTechniqueById's DB
        // fallback can miss that walk. Explicit participant+attachment clear so
        // Sabre +1 Thrust is available again on the next challenge the same Day.
        $this->clearResetOnDuelEndTechniquesForCharacter((int) $challengerId);
        $this->clearResetOnDuelEndTechniquesForCharacter((int) $defenderId);

        //Get all the cards in the dueling line and move them to the discard pile
        $cards = $this->cards->getCardsInLocation(Game::LOCATION_DUELING_LINE);
        foreach ($cards as $duelingLineCard)
        {
            $card = $this->getCardObjectFromDb($duelingLineCard['id']);
            $playerId = $card->ControllerId;

            //Terrell Brandt's attachments in his dueling line will be returned to his hand
            if ($terrellInDuel && $playerId == $terrell->ControllerId && $card instanceof Attachment)
            {
                $event = EventFactory::createCardAddedToHandEvent($playerId, $card->Id);
                $this->theah->queueEvent($event);
            }
            else
            {
                $event = EventFactory::createCardDiscardedFromHandEvent($card->OwnerId, $card->Id, $sourceId = 0);
                $this->theah->queueEvent($event);
            }
        }

        $actionResolvedEvent = EventFactory::createActionResolvedEvent($challenger->ControllerId);
        $this->theah->queueEvent($actionResolvedEvent);

        $this->gamestate->nextState();
    }

    public function stNextPlayer(): void 
    {
        // Retrieve the active player ID.
        $currentPlayerId = $this->globals->get(Game::CURRENT_PLAYER);
        $this->giveExtraTime($currentPlayerId);

        // Clear the player action globals
        $this->globals->delete(GAME::CHOSEN_OPPONENT);
        $this->globals->delete(GAME::CHOSEN_CARD);
        $this->globals->delete(GAME::CHOSEN_CARD_COST);
        $this->globals->delete(GAME::NEXT_COMBAT_CARD);
        $this->globals->delete(GAME::CHOSEN_LOCATION);
        $this->globals->delete(GAME::CHOSEN_PERFORMER);
        $this->globals->delete(GAME::PERFORMER_PARLEYED);
        $this->globals->delete(GAME::CHOSEN_ATTACHMENT);
        $this->globals->delete(GAME::CHOSEN_ACTION);
        $this->globals->delete(GAME::CHOSEN_TARGET);
        $this->globals->delete(GAME::CHOSEN_TECHNIQUE_IS_MAIN);
        $this->globals->delete(GAME::CHOSEN_TECHNIQUE);
        $this->globals->delete(GAME::CHOSEN_MANEUVER);
        $this->globals->delete(Game::TRANSITION_SOURCE_ID);
        $this->globals->delete(Game::TRANSITION_INTERNAL_ID);
        $this->globals->delete(Game::IN_PLAY_ACTION_TRIGGER_PENDING);
        $this->globals->delete(Game::IN_PLAY_ACTION_ENTRY_TRANSITION);
        $this->globals->delete(Game::IN_PLAY_ACTION_ENTRY_PLAYER_ID);
        $this->globals->delete(Game::REACTION_ID);
        $this->globals->delete(Game::REVEALED_CARDS);
        $this->globals->delete(Game::ABNORMAL_FLOW);
        $this->globals->delete(GAME::DISCOUNT);
        $this->globals->delete(Game::PRESSURE_BONUS);
        $this->globals->delete(Game::LOYAL_PLAYER_ID);
        $this->globals->delete(Game::VANTAGE_POINT_PLAYER_ID);
        $this->globals->delete(Game::VANTAGE_POINT_PENALTIES);
        $this->globals->delete(Game::MEETING_OF_THE_MINDS_PLAYER_ID);
        $this->globals->delete(Game::WARDOG_PLAYER_ID);
        $this->globals->delete(Game::WARDOG_BONUSES);
        $this->globals->delete(Game::STEWARD_PLAYER_ID);
        $this->globals->set(Game::PRESSURE_TYPE, Game::NORMAL_PRESSURE_TYPE);
        $this->globals->delete(Game::PRESSURE_STAT);
        $this->globals->set(Game::RECRUIT_TYPE, Game::NORMAL_RECRUIT_TYPE);
        $this->globals->set(Game::EQUIP_TYPE, Game::NORMAL_EQUIP_TYPE);
        $this->globals->set(Game::CHALLENGE_TYPE, Game::NORMAL_CHALLENGE_TYPE);
        $this->globals->set(Game::CHALLENGE_STAT, Game::STAT_COMBAT);
        // WHY: Cancel-at-checkCancelled used to leave CHALLENGE_CANCELLED true through
        // this state. Extra actions (and the next player's first challenge) then died
        // at stTechniqueAvailable. Clear with the other per-action challenge globals.
        $this->globals->delete(Game::CHALLENGE_CANCELLED);

        $this->globals->delete(Game::SMUGGLED_ITEM_ATTACHMENT_ID);

        $extraActions = $this->globals->get(Game::EXTRA_ACTIONS, 0);
        if ($extraActions > 0)
        {
            $this->globals->set(Game::EXTRA_ACTIONS, $extraActions - 1);
            $this->notifyAllPlayers("message", clienttranslate('${player_name} NOW HAS ${extra_actions} EXTRA ACTION(S) LEFT'), [
                "player_name" => $this->getPlayerNameById($currentPlayerId),
                "extra_actions" => $extraActions
            ]);
        }
        else
        {
            $this->globals->delete(Game::EXTRA_ACTION_PERFORMER);

            $nextPlayerId = $this->getPlayerAfter($currentPlayerId);
            $this->globals->set(Game::CURRENT_PLAYER, $nextPlayerId);

            $event = EventFactory::createPlayerTurnEndEvent($currentPlayerId);
            $this->theah->queueEvent($event);
        }
        
        $this->gamestate->nextState("nextPlayer");
    }

    public function stHighDramaEnd(): void
    {
        $event = $this->theah->createEvent(Events::HighDramaPhaseEnd);
        $this->theah->queueEvent($event);

        $this->gamestate->nextState();
    }

    public function stPlunderPhaseBegin(): void
    {
         //Set the phase
         $this->setGameStateValue(Game::TURN_PHASE, Game::PLUNDER);

         $event = $this->theah->createEvent(Events::PlunderPhaseBegin);
        $this->theah->queueEvent($event);

        $this->gamestate->nextState();
    }

    public function stPlunderCheckDominanceVictory(): void
    {
        //Check for dominance victory
        $controllerForDocks = $this->getControllerForLocation(Game::LOCATION_CITY_DOCKS);
        $controllerForForum = $this->getControllerForLocation(Game::LOCATION_CITY_FORUM);
        $controllerForBazaar = $this->getControllerForLocation(Game::LOCATION_CITY_BAZAAR);

        //If all the same player controls all three locations, then they win
        if ($controllerForDocks != 0 && $controllerForDocks == $controllerForForum && $controllerForForum == $controllerForBazaar)
        {
            $this->notifyAllPlayers("message", clienttranslate('${player_name} has achieved a DOMINANCE VICTORY by controlling all three core locations.'), [
                "player_name" => $this->getPlayerNameById($controllerForDocks)
            ]);

            $players = $this->loadPlayersBasicInfos();
            foreach ($players as $playerId => $player)
            {
                if ($playerId != $controllerForDocks)
                    $this->setPlayerReknown($playerId, -1);               
            }
            
            $this->goToEndOfGame(Game::VICTORY_DOMINANCE);
            return;
        }

        $this->notifyAllPlayers("message", clienttranslate('No player has achieved a DOMINANCE VICTORY by controlling all three core locations.'), []);
        $this->gamestate->nextState("next");
    }

    public function stPlunderGainRenown(): void
    {
        $this->theah->buildCity();

        //Get locations that have a controller
        $locations = array_filter($this->theah->getCityLocations(), fn($location) => $location->Controller != 0);

        foreach ($locations as $location)
        {
            $event = $this->theah->createEvent(Events::PlayerTakeReknownForControlledLocation);
            if ($event instanceof EventPlayerTakeReknownForControlledLocation)
            {
                $event->playerId = $location->Controller;
                $event->location = $location->Name;
                $event->reknown = $location->Renown;
            }
            $this->theah->queueEvent($event);

            $event = EventFactory::createPlayerGainsReknownEvent($location->Controller, $location->Renown);
            $this->theah->queueEvent($event);

            $event = $this->theah->createEvent(Events::RenownRemovedFromLocation);
            if ($event instanceof EventRenownRemovedFromLocation) {
                $event->location = $location->Name;
                $event->amount = $location->Renown;
                $event->source = "Location Claimed";
            }
            $this->theah->queueEvent($event);
    }

        $event = $this->theah->createEvent(Events::PlunderPhaseAdditionalReknownEvent);
        $this->theah->queueEvent($event);

        $this->gamestate->nextState();
    }

    public function stPlunderCheckEconomicVictory(): void
    {
        $players = $this->loadPlayersBasicInfos();
        $winners = [];
        foreach ($players as $playerId => $player)
        {
            $reknown = $this->getPlayerReknown($playerId);
            if ($reknown >= 7)
            {
                $winners[] = $playerId;
            }
        }

        if (count($winners) == 0)
        {
            $this->notifyAllPlayers("message", clienttranslate('No player has achieved an ECONOMIC VICTORY by gaining 7 or more Renown.'), []);
        }
        else if (count($winners) == 1)
        {
            $this->notifyAllPlayers("message", clienttranslate('${player_name} has achieved an ECONOMIC VICTORY by gaining 7 or more Renown.'), [
                "player_name" => $this->getPlayerNameById($winners[0])
            ]);

            $this->goToEndOfGame(Game::VICTORY_ECONOMIC);
            return;
        }
        else
        {
            // WHY: Comprehensive rules — when two+ players hit 7+ Renown at once,
            // most Renown wins immediately. Only an exact Renown tie extends the day
            // (max 5). Prior code skipped the Renown tiebreak and always extended.
            $highestReknown = -1;
            $topWinners = [];
            foreach ($winners as $playerId)
            {
                $reknown = $this->getPlayerReknown($playerId);
                if ($reknown > $highestReknown)
                {
                    $highestReknown = $reknown;
                    $topWinners = [$playerId];
                }
                else if ($reknown == $highestReknown)
                {
                    $topWinners[] = $playerId;
                }
            }

            if (count($topWinners) == 1)
            {
                $this->notifyAllPlayers("message", clienttranslate('Multiple players have achieved an ECONOMIC VICTORY. ${player_name} wins by having the most Renown (${reknown}).'), [
                    "player_name" => $this->getPlayerNameById($topWinners[0]),
                    "reknown" => $highestReknown,
                ]);

                $this->goToEndOfGame(Game::VICTORY_ECONOMIC);
                return;
            }

            $day = $this->getGameStateValue(Game::DAY);
            if ($day < 5)
            {
                $this->notifyAllPlayers("message", clienttranslate('Multiple players have achieved an ECONOMIC VICTORY with the same Renown (${reknown}). Another day will be played.'), [
                    "reknown" => $highestReknown,
                ]);
            }
        }

        $this->gamestate->nextState("next");
    }

    public function stPlunderCheckFifthDayVictory(): void
    {
        $this->theah->buildCity();
        $day = $this->getGameStateValue(Game::DAY);
        if ($day == 5)
        {
            $this->notifyAllPlayers("message", clienttranslate('IT IS THE END OF THE FIFTH DAY.'), []);

            $players = $this->loadPlayersBasicInfos();
            $highestReknown = -1;
            $highestReknownPlayer = 0;
            foreach ($players as $playerId => $player)
            {
                $reknown = $this->getPlayerReknown($playerId);
                if ($reknown > $highestReknown)
                {
                    $highestReknown = $reknown;
                    $highestReknownPlayer = $playerId;
                }
            }

            //How check to see if there are any ties
            $reknownWinners = [];        
            foreach ($players as $playerId => $player)
            {
                $reknown = $this->getPlayerReknown($playerId);
                if ($reknown == $highestReknown)
                {
                    $reknownWinners[] = $playerId;
                }
            }

            if (count($reknownWinners) == 1)
            {
                $this->notifyAllPlayers("message", clienttranslate('${player_name} has achieved a VICTORY by having the most Renown.'), [
                    "player_name" => $this->getPlayerNameById($highestReknownPlayer)
                ]);

                $this->goToEndOfGame(Game::VICTORY_FIFTH_DAY);
                return;
            }

            $playerList = "";
            foreach ($reknownWinners as $playerId)
                $playerList .= "<p>" . $this->getPlayerNameById($playerId);
            $this->notifyAllPlayers("message", clienttranslate('There is a tie amongst the players with the most Renown of ${reknown}. Tied players: ${tied_players}
            <p>Number of controlled locations will now be counted to break the tie.'), [
                "reknown" => $highestReknown,
                "tied_players" => $playerList
            ]);

            //We are in a tie situation.  Check to see who controls the most locations
            $locations = array_filter($this->theah->getCityLocations(), fn($location) => $location->Controller != 0);
            $locationCounts = [];
            foreach ($locations as $location)
            {
                if (array_key_exists($location->Controller, $locationCounts))
                    $locationCounts[$location->Controller]++;
                else
                    $locationCounts[$location->Controller] = 1;
            }

            $highestCount = 0;
            $highestCountPlayer = 0;
            //Go through the winners array, which contains the playerIds of the players with the highest reknown, 
            //and see who controls the most locations
            foreach ($reknownWinners as $playerId)
            {
                if (array_key_exists($playerId, $locationCounts))
                {
                    $count = $locationCounts[$playerId];

                    $this->notifyAllPlayers("message", clienttranslate('${player_name} controls ${count} locations.'), [
                        "player_name" => $this->getPlayerNameById($playerId),
                        "count" => $count
                    ]);

                    //Formula for auxiliary score (to break ties) is 1000 * number of locations controlled
                    $auxScore = $this->dbGetAuxScore($playerId);
                    $auxScore += $count * 1000;
                    $this->dbSetAuxScore($playerId, $auxScore);
                }
                else
                {
                    $count = 0;
                    $this->notifyAllPlayers("message", clienttranslate('${player_name} controls NO locations.'), [
                        "player_name" => $this->getPlayerNameById($playerId),
                    ]);
                }

                if ($count > $highestCount)
                {
                    $highestCount = $count;
                    $highestCountPlayer = $playerId;
                }
            }

            //See if there are any ties in the location count
            $locationWinners = [];
            foreach ($reknownWinners as $playerId)
            {
                if (array_key_exists($playerId, $locationCounts) && $locationCounts[$playerId] == $highestCount)
                {
                    $locationWinners[] = $playerId;
                }
            }

            if (count($locationWinners) == 1)
            {
                $this->notifyAllPlayers("message", clienttranslate('${player_name} has achieved a VICTORY by controlling the most locations.'), [
                    "player_name" => $this->getPlayerNameById($highestCountPlayer)
                ]);

                $this->goToEndOfGame(Game::VICTORY_FIFTH_DAY);
                return;
            }

            //Just in case there were no locations controlled by any of the players we will re-use the renown winners
            if (count($locationWinners) == 0)
                $locationWinners = $reknownWinners;
            
            $playerList = "";
            foreach ($locationWinners as $playerId)
                $playerList .= "<p>" . $this->getPlayerNameById($playerId);
            $this->notifyAllPlayers("message", clienttranslate('There is a tie amongst the players controlling the most locations (${locations}). Tied players: ${tied_players}
            <p>The player with the most Influence will be used to break the tie.'), [
                "locations" => $highestCount,
                "tied_players" => $playerList
            ]);

            //We still have a tie.  Now find the player with the most influence
            $highestInfluence = -1;
            $highestInfluencePlayer = 0;
            foreach ($locationWinners as $playerId)
            {
                $influence = $this->theah->getTotalPlayerInfluence($playerId);

                $this->notifyAllPlayers("message", clienttranslate('${player_name} controls ${influence} Influence.'), [
                    "player_name" => $this->getPlayerNameById($playerId),
                    "influence" => $influence
                ]);

                //Formula for auxiliary score (to break ties) is 100 * total influence
                $auxScore = $this->dbGetAuxScore($playerId);
                $auxScore += $influence * 100;
                $this->dbSetAuxScore($playerId, $auxScore);

                if ($influence > $highestInfluence)
                {
                    $highestInfluence = $influence;
                    $highestInfluencePlayer = $playerId;
                }
            }

            $influenceWinners = [];
            foreach ($locationWinners as $playerId)
            {
                $influence = $this->theah->getTotalPlayerInfluence($playerId);
                if ($influence == $highestInfluence)
                {
                    $influenceWinners[] = $playerId;
                }
            }

            if (count($influenceWinners) == 1)
            {
                $this->notifyAllPlayers("message", clienttranslate('${player_name} has achieved a VICTORY by controlling the most Influence.'), [
                    "player_name" => $this->getPlayerNameById($highestInfluencePlayer)
                ]);

                $this->goToEndOfGame(Game::VICTORY_FIFTH_DAY);
                return;
            }

            $playerList = "";
            foreach ($influenceWinners as $playerId)
                $playerList .= "<p>" . $this->getPlayerNameById($playerId);
            $this->notifyAllPlayers("message", clienttranslate('There is a tie amongst the players with highest total Influence (${influence}). Tied players: ${tied_players}
            <p>The Leader with the least wounds will be used to break the tie.'), [
                "influence" => $highestInfluence,
                "tied_players" => $playerList
            ]);

            //We still have a tie. The leader with the least wounds breaks the tie.
            //A destroyed leader (in discard/locker) is treated as the worst possible wounds
            //so the aux score and live tiebreak agree.
            $lowestWounds = 1000;
            $lowestWoundsPlayer = 0;
            $effectiveWounds = [];

            foreach ($influenceWinners as $playerId)
            {
                $leader = $this->theah->getLeaderByPlayerId($playerId);
                $wounds = $this->characterIsInDiscardOrLocker($leader) ? 100 : $leader->Wounds;
                $effectiveWounds[$playerId] = $wounds;

                $this->notifyAllPlayers("message", clienttranslate('${player_name}: ${leader_inject_code} has ${wounds} Wounds.'), [
                    "player_name" => $this->getPlayerNameById($playerId),
                    "leader_inject_code" => $leader->getInjectCode(),
                    "wounds" => $wounds
                ]);

                //Formula for auxiliary score (to break ties) is 20 - wounds
                $auxScore = $this->dbGetAuxScore($playerId);
                $auxScore += 20 - $wounds;
                $this->dbSetAuxScore($playerId, $auxScore);

                //If leader has been destroyed, set wounds to 100
                if ($this->characterIsInDiscardOrLocker($leader))
                {
                    $leader->Wounds = 100;
                }

                if ($wounds < $lowestWounds)
                {
                    $lowestWounds = $wounds;
                    $lowestWoundsPlayer = $playerId;
                }
            }

            $woundsWinners = [];
            foreach ($influenceWinners as $playerId)
            {
                if ($effectiveWounds[$playerId] == $lowestWounds)
                {
                    $woundsWinners[] = $playerId;
                }
            }

            if (count($woundsWinners) == 1)
            {
                $this->notifyAllPlayers("message", clienttranslate('${player_name} has achieved a VICTORY by having their Leader have the least Wounds.'), [
                    "player_name" => $this->getPlayerNameById($lowestWoundsPlayer)
                ]);
            }
            else
            {
                $playerList = "";
                foreach ($woundsWinners as $playerId)
                    $playerList .= "<p>" . $this->getPlayerNameById($playerId);
                $this->notifyAllPlayers("message", clienttranslate('Leaders are also tied on Wounds (${wounds}). Tied players: ${tied_players}
                <p>The game ends in a shared victory; final standings will use the auxiliary score.'), [
                    "wounds" => $lowestWounds,
                    "tied_players" => $playerList
                ]);
            }

            $this->goToEndOfGame(Game::VICTORY_FIFTH_DAY);
            return;
        }

        $this->gamestate->nextState("next");
    }

    public function stPlunderPhaseEnd(): void
    {
        $event = $this->theah->createEvent(Events::PlunderPhaseEnd);
        $this->theah->queueEvent($event);

        $this->gamestate->nextState();
    }

    public function stDuskPhaseBegin(): void
    {
        //Set the phase
        $this->setGameStateValue(Game::TURN_PHASE, Game::DUSK);

        $event = $this->theah->createEvent(Events::DuskPhaseBegin);
        $this->theah->queueEvent($event);

        $this->gamestate->nextState();
    }

    public function stDuskPhaseCleanup(): void
    {
        $this->theah->buildCity();

        //All locations reset
        $locations = $this->theah->getCityLocations();        
        foreach ($locations as $location)
        {
            $this->setControllerForLocation($location->Name, 0);
            $location->Controller = 0;
        }

        //Get characters in play
        $characters = $this->theah->getCharactersInPlay();

        //Only use characters that are controlled (i.e. not mercenaries)
        $characters = array_filter($characters, fn($character) => $character->isControlled());

        foreach ($characters as $character)
        {
            if ($character->Location != Game::LOCATION_PLAYER_HOME)
            {
                $movedHome = EventFactory::createCardMovingEvent($character->ControllerId, $character->Id, $character->Location, Game::LOCATION_PLAYER_HOME, $engage=false, $sourceId=0);
                $this->theah->queueEvent($movedHome);
            }

            if ($character->Engaged)
            {
                $engardeEvent = EventFactory::createCardEngardedEvent($character->ControllerId, $character->Id);
                $this->theah->queueEvent($engardeEvent);                    
            }

            foreach ($character->Attachments as $attachmentId)
            {
                $attachment = $this->theah->getAttachmentById($attachmentId);
                if ($attachment !== null && $attachment->Engaged)
                {
                    $engardeEvent = EventFactory::createCardEngardedEvent($attachment->ControllerId, $attachment->Id);
                    $this->theah->queueEvent($engardeEvent);
                }
            }
        }

        //Discard all city cards in the city that are not controlled
        foreach ($locations as $location)
        {
            $cards = $this->theah->getCardObjectsAtLocation($location->Name);
            foreach ($cards as $card)
            {
                if ($card instanceof ICityDeckCard && $card->ControllerId == 0)
                {
                    $discard = EventFactory::createCardAddedToCityDiscardPileEvent($card->ControllerId, $card->Id, $location->Name);
                    $this->theah->queueEvent($discard);
                }
            }
        }

        //Send all schemes to the locker
        $sql = "SELECT player_id, selected_scheme_id as schemeId FROM player ORDER by turn_order";
        $list = $this->getCollectionFromDB($sql);
        foreach ( $list as $playerId => $player ) 
        {
            $schemeId = $player['schemeId'];
            if ($schemeId)
            {
                $sql = "UPDATE player SET selected_scheme_id = NULL, selected_character_id = NULL WHERE player_id = $playerId";
                $this->DbQuery($sql);
    
                $event = EventFactory::createCardSentToLockerEvent($playerId, $schemeId);
                $this->theah->queueEvent($event);
            }

            //Reset the leader's panache
            $leader = $this->theah->getLeaderByPlayerId($playerId);
            $leader->ModifiedPanache = $leader->Panache;
            $this->updateCardObjectInDb($leader);

            $this->notifyAllPlayers("panacheModified", "", [
                "playerId" => $playerId,
                "panache" => $leader->ModifiedPanache,
            ]);

        }

        $this->gamestate->nextState();
    }

    public function stDuskPhaseDiscard(): void
    {
        $playersToDiscard = [];
        $sql = "SELECT player_id, leader_card_id as leaderId FROM player";
        $players = $this->getCollectionFromDB($sql);
        foreach ($players as $playerId => $player)
        {
            $leader = $this->getCardObjectFromDb($player['leaderId']);
            $hand = $this->cards->getCardsInLocation(Game::LOCATION_HAND, $playerId);
            if (count($hand) > $leader->Panache)
            {
                $playersToDiscard[] = $playerId;
            }
        }

        if (count($playersToDiscard) == 0)
            $this->notifyAllPlayers("message", clienttranslate('No players need to discard down to their Leader\'s Panache value.'), []);
        else
            $this->notifyAllPlayers("message", clienttranslate('The following players need to discard down to their Leader\'s Panache value: ${players}.'), [
                "players" => implode(", ", array_map(fn($playerId) => $this->getPlayerNameById($playerId), $playersToDiscard))
            ]);

        $this->gamestate->setPlayersMultiactive($playersToDiscard, "cardsDiscarded");
    }

    public function stDuskPhaseDiscardEvents(): void
    {
        //Get all the cards in purgatory and move them to the discard pile
        $cards = $this->cards->getCardsInLocation(Game::LOCATION_PURGATORY);
        foreach ($cards as $purgatoryCard)
        {
            $card = $this->getCardObjectFromDb($purgatoryCard['id']);
            $event = EventFactory::createCardDiscardedFromHandEvent($card->OwnerId, $card->Id, $sourceId = 0);
            $this->theah->queueEvent($event);
        }

        $this->theah->buildCity();
        $this->theah->runEvents();
    }

    public function stDuskPhaseEnd(): void
    {
        $event = $this->theah->createEvent(Events::DuskPhaseEnd);
        $this->theah->queueEvent($event);

        $this->gamestate->nextState();
    }

    public function stDuskEndOfDay(): void
    {
        // WHY: Capture crew size at day end before Brute discard events alter the board.
        $this->recordCharactersAtEndOfDayStat();

        $event = $this->theah->createEvent(Events::DuskEndOfDay);
        $this->theah->queueEvent($event);

        //Get characters in play
        $characters = $this->theah->getCharactersInPlay();

        //Only use characters that are controlled (i.e. not mercenaries)
        $characters = array_filter($characters, fn($character) => $character->isControlled());

        foreach ($characters as $character)
        {
            //Brutes get discarded
            if ($character->hasTrait("Brute"))
            {
                // Agent006: "If you happen to discard a Mercenary that has gained Brute from Cirilo's passive due to the Brute keyword rule (Brutes are discarded from play at the end of the Day), 
                // the Mercenary being discarded this way goes to the City Deck discard."
                if ($character instanceof CityCharacter)
                {
                    $discardedEvent = EventFactory::createCardAddedToCityDiscardPileEvent($character->ControllerId, $character->Id, $character->Location);
                    $this->theah->queueEvent($discardedEvent);
                }
                else
                {
                    $discardedEvent = EventFactory::createCardDiscardedFromPlayEvent($character->OwnerId, $character->Id, $character->Location);
                    $this->theah->queueEvent($discardedEvent);
                }
            }
        }        

        $this->gamestate->nextState();
    }

    public function stFromCard(): void
    {
        $this->theah->buildCity();

        $sourceId = $this->globals->get(Game::TRANSITION_SOURCE_ID);
        $transitionId = $this->globals->get(Game::TRANSITION_INTERNAL_ID, '');
        $card = $this->theah->getCardById($sourceId);
        $card->stateFromCard($this, $this->gamestate->getCurrentMainStateId(), $this->gamestate->getCurrentMainState()->name, $transitionId);
    }
}