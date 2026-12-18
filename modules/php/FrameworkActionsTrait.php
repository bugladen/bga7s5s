<?php

/**
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * SeventhSeaCityOfFiveSails implementation : Ã‚Â© Edward Mittelstedt bugbucket@comcast.net
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See https://en.doc.boardgamearena.com/Studio for more information.
 */

namespace Bga\Games\SeventhSeaCityOfFiveSails;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01024;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01040;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01062;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\_01178;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\bas\_04cd09;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\faf\_03050;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\faf\actions\Action_03013;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\CardAction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\CharacterAction;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Attachment;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\CityCharacter;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Risk;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\Scheme;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\IAbilityThatTargetsCharacters;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\reactions\ICancelReaction;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\actions\LocationAction;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Events;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventCharacterRecruited;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelActionsDone;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelPlayerGambled;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventHighDramaPhasePlayerPassed;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventRenownAddedToLocation;

trait FrameworkActionsTrait
{
    public function actPass(string $transition = ""): void
    {
        // Retrieve the active player ID.
        $playerId = $this->getActivePlayerId();

        // Notify all players about the choice to pass.
        $this->notifyAllPlayers("message", clienttranslate('${player_name} passes.'), [
            "player_name" => $this->getActivePlayerName(),
        ]);

        // at the end of the action, move to the next state
        $this->gamestate->nextState($transition);
    }

    public function actPassWithPass(): void
    {
        $this->actPass("pass");
    }

    public function actHighDramaPass(): void
    {
        // WHY: EXTRA_ACTION_PERFORMER locks *who* may act, not *whether* they must act.
        // Bloody Entrance (and Pattern A.2) grants an optional follow-up Ã¢â‚¬â€ Pass is allowed.
        // Lock clears in stNextPlayer's else branch when EXTRA_ACTIONS is already 0.

        $playerId = $this->getActivePlayerId();

        $event = $this->theah->createEvent(Events::HighDramaPhasePlayerPassed);
        if ($event instanceof EventHighDramaPhasePlayerPassed) {
            $event->playerId = $playerId;
        }
        $this->theah->queueEvent($event);

        $passCount = $this->globals->get(GAME::PASS_COUNT, 0);
        $passCount++;        
        $this->globals->set(GAME::PASS_COUNT, $passCount);

        $actionResolvedEvent = EventFactory::createActionResolvedEvent($playerId);
        $this->theah->queueEvent($actionResolvedEvent);

        if ($passCount >= $this->globals->get(GAME::PLAYER_COUNT)) 
            $this->gamestate->nextState("end");
        else
            $this->gamestate->nextState("pass");
    }

    public function actBack(): void
    {
        $stateName = $this->gamestate->getCurrentMainState()->name;
        if ($stateName === "highDramaChallengeActionChooseTarget"
            && $this->globals->get(Game::CHALLENGE_TYPE) == Game::NO_MORE_WORDS_CHALLENGE_TYPE)
        {
            throw new UserException(clienttranslate("You cannot go back after engaging an attachment."));
        }

        // WHY: CAD Valeri (Action_05DabneyUS01) already moved before technique pick.
        // Back Ã¢â€ â€™ CHOOSE_TARGET is the generic adjacent-target UI and can stick the game.
        if ($stateName === "highDramaChallengeActionActivateTechnique"
            && $this->globals->get(Game::CHALLENGE_TYPE) == Game::VALERI_CHALLENGE_TYPE)
        {
            throw new UserException(clienttranslate("You cannot go back after moving to issue this Challenge."));
        }

        // WHY: Move Along entered TECHNIQUE_AVAILABLE from its own target picker, not
        // HIGH_DRAMA_CHALLENGE_ACTION_CHOOSE_TARGET Ã¢â‚¬â€ Back would land on the wrong UI.
        if ($stateName === "highDramaChallengeActionActivateTechnique"
            && $this->globals->get(Game::CHALLENGE_TYPE) == Game::MOVE_ALONG_CHALLENGE_TYPE)
        {
            throw new UserException(clienttranslate("You cannot go back after choosing the challenge target."));
        }

        $this->gamestate->nextState("back");
    }

    public function actBackWithTransition(string $transition): void
    {
        $this->gamestate->nextState($transition);
    }

    public function actMultipleOk(): void{
        $playerId = $this->getCurrentPlayerId();
        $this->gamestate->setPlayerNonMultiactive($playerId, 'multipleOk');
    }
    
    public function actPickDeck(string $deck_type, string $deck_id, string $deck_json): void
    {
        $playerId = $this->getCurrentPlayerId();
        $valid = false;

        if ($deck_type === 'starter') 
        {
            $starter_decks = json_decode(StarterDecks::$decksJson);
            $deck = current(array_filter($starter_decks->decks, fn($deck) => $deck->id === $deck_id));
            if (! $deck)
            {
                throw new UserException(sprintf(clienttranslate("%s is not a starter valid deck."), $deck_id));
            }

            $this->notifyPlayer($playerId, 'message', clienttranslate('Private: You have chosen ${deck_name} as your Starter Deck.'), [
                'deck_name' => $deck->name,
            ]);

            $deck_json = addslashes(json_encode($deck));
            $valid = true;
        }
        else if ($deck_type === 'custom')
        {
            //Validate the deck JSON
            if (! json_validate($deck_json))
            {
                throw new UserException(clienttranslate("Invalid deck JSON."));
            }

            $deck = json_decode($deck_json);
            $errors = [];
            if (DeckValidator::validate($this, $deck, $errors))
            {
                $deck_json = addslashes(json_encode($deck));
                $valid = true;

                $this->notify->player($playerId, 'message', clienttranslate('Private: Your custom deck `${deck_name}` has been validated and accepted.'), [
                    'deck_name' => $deck->name,
                ]);
            }
            else
            {
                $this->notify->player($playerId, 'message', clienttranslate('Private: The following errors were encountered with your custom deck:'), []);
                foreach ($errors as $error)
                {
                    $this->notify->player($playerId, 'message', $error, ['error' => $error]);
                }
            }
        }
        else
        {
            throw new UserException(sprintf(clienttranslate("%s is not a valid deck type."), $deck_type));
        }

        if ($valid)
        {
            $sql = "UPDATE player SET deck_source = '$deck_json' WHERE player_id='$playerId'";
            $this->DbQuery($sql);

            if (Game::TOURNAMENT_LOCK_DECKS && $this->bga->tournament->isTournament())
            {
                // WHY: pass the decoded $deck object, not $deck_json. The framework
                // JSON-encodes on store and JSON-decodes on retrieve, so passing an
                // already-encoded (and addslashes'd) string would round-trip back as
                // a string instead of the deck structure.
                $this->bga->tournament->storePlayerGameData($playerId, 'deck_source', $deck);
                $this->notify->player($playerId, 'message', clienttranslate('Private: Your deck has been stored for the tournament.  You will use this deck for the duration of the tournament.'), []);
            }
    
            $this->gamestate->setPlayerNonMultiactive($playerId, 'deckPicked'); // deactivate player; if none left, transition to 'deckPicked' state
        }
    }

    public function actDayPlanned(int $scheme, int $character): void
    {
        $playerId = $this->getCurrentPlayerId();
        $sql = "UPDATE player SET selected_scheme_id = '$scheme', selected_character_id = '$character'  WHERE player_id='$playerId'";
        $this->DbQuery($sql);

        //Move the cards to a purgatory state while waiting for the other players to finish their day planning.
        //This is necessary to prevent the card from being shown back in the player's approach deck if they F5.
        if ($scheme)
            $this->parkCard($scheme);
        if ($character)
            $this->parkCard($character);

        $this->gamestate->setPlayerNonMultiactive($playerId, 'dayPlanned'); // deactivate player; if none left, transition to 'dayPlanned' state
    }

    public function actCityLocationsForRenownSelected(string $locations)
    {
        $locations = json_decode($locations, true);

        if (count($locations) > 1 && count($locations) !== count(array_unique($locations))) {
            throw new UserException($this->translate("You must choose different locations."));
        }

        $this->theah->buildCity();
        foreach ($locations as $location) {
            // WHY array_key_exists, not a null check on getCityLocation(): that method never returns
            // null, it throws a bare \Exception, which BGA reports as an unexpected error instead of
            // a clean "does not exist" message for a bad client-supplied location.
            if ( ! array_key_exists($location, $this->theah->getCityLocations()))
            {
                throw new UserException(sprintf($this->translate("Location %s does not exist."), $location));
            }
            $event = $this->theah->createEvent(Events::RenownAddedToLocation);
            if ($event instanceof EventRenownAddedToLocation) {
                $event->playerId = $this->getActivePlayerId();
                $event->location = $location;
                $event->amount = 1;
            }
            $this->theah->eventCheck($event);
        }

        foreach ($locations as $location) {
            $event = $this->theah->createEvent(Events::RenownAddedToLocation);
            if ($event instanceof EventRenownAddedToLocation) {
                $event->playerId = $this->getActivePlayerId();
                $event->location = $location;
                $event->amount = 1;
            }
            $this->theah->queueEvent($event);
        }

        // Go back and finish running the Scheme events
        $this->gamestate->nextState("");
    }

    public function actRecruitMercenary(int $recruitId, string $payWithCards)
    {
        $character = $this->getCardObjectFromDb($recruitId);
        if ($character == null)
        {
            throw new \BgaUserException(clienttranslate("Character not found."));
        }
        if ( ! $character instanceof CityCharacter)
        {
            throw new UserException(clienttranslate("Character is not a City Character."));
        }

        $discount = $this->globals->get(Game::DISCOUNT, 0); 
        $explanations = $this->globals->get(Game::DISCOUNT_EXPLAINATIONS, '');

        $cost = $character->WealthCost - $discount;
        if ($cost < 0) $cost = 0;

        $recruitType = $this->globals->get(Game::RECRUIT_TYPE);
        if ($recruitType == Game::CIRILO_RECRUIT_TYPE)
        {
            $cost = 1;
        }

        $cardIds = json_decode($payWithCards, true);
        
        //Total up the wealth of the cards to see if player paid correctly
        $totalWealth = 0;
        $hasWealthCard = false;
        foreach ($cardIds as $cardId) {
            $card = $this->getCardObjectFromDb($cardId);

            if ($card == null)
                throw new UserException(sprintf(clienttranslate("Card #%d not found."), $cardId));

            //If $card has wealth in its traits, add it to the total wealth
            $isWealth = $card->hasTrait("Wealth");
            if ($isWealth) $hasWealthCard = true;
            $totalWealth += $isWealth ? 2 : 1;
        }
        if (!$this->isValidWealthPayment($totalWealth, $cost, $hasWealthCard)) {
            throw new UserException(sprintf(clienttranslate("Cost of Mercenary is %d. You selected %d Wealth of cards."), $cost, $totalWealth));
        }

        $playerId = $this->getActivePlayerId();

        //Recruit the character
        $recruitCharacterEvent = $this->theah->createEvent(Events::CharacterRecruited);
        if ($recruitCharacterEvent instanceof EventCharacterRecruited) {
            $recruitCharacterEvent->characterId = $character->Id;
            $recruitCharacterEvent->playerId = $playerId;
            $recruitCharacterEvent->discount = $discount;
            $recruitCharacterEvent->cost = $cost;
            $recruitCharacterEvent->explanations = $explanations;
        }
        $this->theah->eventCheck($recruitCharacterEvent);
        $this->theah->queueEvent($recruitCharacterEvent);

        //Move the cards used to pay to the player's discard pile
        foreach ($cardIds as $cardId) {
            $card = $this->getCardObjectFromDb($cardId);
            $event = EventFactory::createCardDiscardedFromHandEvent($card->OwnerId, $card->Id, $sourceId = 0, $asPayment = true);
            //No check needed
            $this->theah->queueEvent($event);
        }
    }

    public function actHighDramaMoveActionStart()
    {
        $player_id = (int)$this->getActivePlayerId();
        $this->theah->buildCity();

        if ($this->theah->playerCanMove($player_id) == false) {
            throw new UserException(clienttranslate("Moving is not allowed right now."));
        }

        $this->gamestate->nextState("moveActionStart");
    }

    public function actHighDramaMoveActionPerformerChosen(int $id)
    {
        $this->assertIsExtraActionPerformer($id);

        $character = $this->getCardObjectFromDb($id);

        $this->globals->set(GAME::CHOSEN_CARD, $character->Id);

        $this->gamestate->nextState("performerChosen");
    }

    public function actHighDramaMoveActionDestinationChosen(string $locations)
    {
        $location = json_decode($locations, true)[0];
        if ($location == null)
        {
            throw new UserException($this->translate("Location is not valid."));
        }

        $this->theah->buildCity();
        // WHY: Player Home is a valid Move destination (adjacent from any city location) but
        // is not in cityLocations Ã¢â‚¬â€ getCityLocation() would throw a fatal Exception.
        if ($location !== Game::LOCATION_PLAYER_HOME && ! $this->theah->locationInCity($location))
        {
            throw new UserException(sprintf($this->translate("Location %s does not exist."), $location));
        }

        $performerId = $this->globals->get(GAME::CHOSEN_CARD);
        $performer = $this->theah->getCharacterById($performerId);

        $adjacentLocations = $this->theah->getAdjacentCityLocations($performer->Location);
        if (!in_array($location, $adjacentLocations))
        {
            throw new UserException(sprintf($this->translate("Location %s is not an adjacent location to Performer."), $location));
        }

        $playerName = $this->getActivePlayerName();

        $cardId = $this->globals->get(GAME::CHOSEN_CARD);
        $card = $this->getCardObjectFromDb($cardId);       

        $movedEvent = EventFactory::createCardMovingEvent($card->ControllerId, $card->Id, $card->Location, $location, $card->Location != Game::LOCATION_PLAYER_HOME);
        $this->theah->eventCheck($movedEvent);

        $this->notifyAllPlayers("message", clienttranslate('${player_name} performed a Move Action.'), [
        "player_name" => $playerName,
        ]);

        $this->theah->queueEvent($movedEvent);

        $actionResolvedEvent = EventFactory::createActionResolvedEvent($card->ControllerId);
        $this->theah->queueEvent($actionResolvedEvent);

        $this->globals->set(GAME::PASS_COUNT, 0);
        $this->gamestate->nextState("destinationChosen");
    }

    public function actHighDramaRecruitActionStart()
    {
        $player_id = (int)$this->getActivePlayerId();
        $this->theah->buildCity();

        if ($this->theah->playerCanRecruit($player_id) == false) {
            throw new UserException(clienttranslate("Recruiting is not allowed right now."));
        }

        $this->globals->set(Game::RECRUIT_TYPE, Game::NORMAL_RECRUIT_TYPE);

        $this->gamestate->nextState("recruitActionStart");
    }

    public function actHighDramaRecruitActionPerformerChosen(int $id)
    {
        $this->assertIsExtraActionPerformer($id);

        $this->theah->buildCity();
        $playerId = $this->getActivePlayerId();
        $performer = $this->theah->getCharacterById($id);

        if (!$this->theah->cardInCity($performer)) {
            throw new \BgaUserException(clienttranslate("Character is not in the City."));
        }

        $characters = $this->theah->getCharactersInCityByPlayerId($playerId);
        $charactersThatCanReruit = [];
        foreach ($characters as $character) {
            $charactersAtLocation = $this->theah->getCharactersAtLocation($character->Location, $includeUncontrolled = true);
            $mercenariesAtLocation = array_filter($charactersAtLocation, function($character) { return $character->hasTrait("Mercenary"); });
            if (count($mercenariesAtLocation) > 0) {
                $charactersThatCanReruit[] = $character;
            }
        }
        //Select only the Ids of the characters
        $characterIds = array_map(function($character) { return $character->Id; }, $charactersThatCanReruit);
        if (!in_array($id, $characterIds)) {
            throw new \BgaUserException(clienttranslate("Character not in a state to recruit mercenaries."));
        }

        $this->globals->set(GAME::CHOSEN_PERFORMER, $performer->Id);
        $this->gamestate->nextState("performerChosen");
    }

    public function actHighDramaRecruitActionParleyYes()
    {
        $this->theah->buildCity();
        $id = $this->globals->get(GAME::CHOSEN_PERFORMER);
        $character = $this->theah->getCharacterById($id);

        //Set the discount for recruiting a mercenary.
        [$discount, $explanations] = $this->theah->getParleyDiscount($character, true);
        if ($discount != 0)
        $this->notify->player($character->ControllerId, "message", clienttranslate('Private: Explanations for discount:<br>${explanations}'), [
            "explanations" => $explanations,
        ]);

        $this->globals->set(Game::DISCOUNT, $discount);
        $this->globals->set(Game::DISCOUNT_EXPLAINATIONS, $explanations);
        $this->globals->set(GAME::PERFORMER_PARLEYED, true);

        $this->gamestate->nextState("parleyChosen");
    }

    public function actHighDramaRecruitActionParleyNo()
    {
        $this->theah->buildCity();
        $id = $this->globals->get(GAME::CHOSEN_PERFORMER);
        $character = $this->theah->getCharacterById($id);

        [$discount, $explanations] = $this->theah->getParleyDiscount($character, false);
        if ($discount != 0)
        $this->notify->player($character->ControllerId, "message", clienttranslate('Private: Explanations for discount:<br>${explanations}'), [
            "explanations" => $explanations,
        ]);

        $this->globals->set(Game::DISCOUNT_EXPLAINATIONS, $explanations);
        $this->globals->set(Game::DISCOUNT, $discount);
        $this->globals->set(GAME::PERFORMER_PARLEYED, false);
        $this->gamestate->nextState("parleyChosen");
    }

    public function actHighDramaRecruitActionMercenaryChosen(int $id)
    {
        $this->theah->buildCity();
        $playerId = (int)$this->getActivePlayerId();
        $recruitId = $id;
        $performerId = $this->globals->get(GAME::CHOSEN_PERFORMER);
        $performer = $this->theah->getCharacterById($performerId);

        $charactersAtLocation = $this->theah->getCharactersAtLocation($performer->Location, $includeUncontrolled = true);
        $mercenariesAtLocation = array_filter($charactersAtLocation, function($character) { return $character->hasTrait("Mercenary"); });        
        $mercenaryIds = array_map(function($character) { return $character->Id; }, $mercenariesAtLocation);
        if (!in_array($recruitId, $mercenaryIds)) {
            throw new \BgaUserException(clienttranslate("Chosen character is not a Mercenary at the Performer's Location."));
        }

        $recruit = $this->theah->getCharacterById($recruitId);
        $performerParleyed = $this->globals->get(GAME::PERFORMER_PARLEYED, false);
        $recruitType = $this->globals->get(Game::RECRUIT_TYPE);
        // WHY: Parley is chosen before the target. A Yes must not stick to a
        // Negotiable=false mercenary (no discount, and the performer would still engage).
        // SILVER_TONGUE shares the same Negotiable gate (may Parley without engaging).
        if (($recruitType == Game::NORMAL_RECRUIT_TYPE || $recruitType == Game::SILVER_TONGUE_RECRUIT_TYPE)
            && $performerParleyed
            && ( ! $recruit instanceof CityCharacter || ! $recruit->Negotiable))
        {
            throw new \BgaUserException(clienttranslate("You cannot Parley when recruiting this character."));
        }

        $this->globals->set(GAME::CHOSEN_CARD, $recruitId);

        $event = EventFactory::createEnteringPayStateEvent($playerId, $recruitId, Game::PAY_STATE_RECRUIT_MERCENARY);
        $this->theah->queueEvent($event);

        // WHY: NORMAL Parley engages; SILVER_TONGUE explicitly "parley without engaging".
        // Kaspar never sets PERFORMER_PARLEYED (own parley state). Cirilo skips Parley.
        if ($performerParleyed && ! $performer->Engaged && $recruitType == Game::NORMAL_RECRUIT_TYPE)
        {
            $engageEvent = EventFactory::createCardEngagedEvent($playerId, $performerId);
            $this->theah->eventCheck($engageEvent);
            $this->theah->queueEvent($engageEvent);
        }

        $this->gamestate->nextState("mercenaryChosen");
    }

    public function actHighDramaRecruitActionPayForMercenary(string $payWithCards)
    {
        $this->theah->buildCity();
        $playerId = $this->getActivePlayerId();
        $playerName = $this->getActivePlayerName();
        $discount = $this->globals->get(Game::DISCOUNT);
        $performerId = $this->globals->get(GAME::CHOSEN_PERFORMER);
        $recruitId = $this->globals->get(GAME::CHOSEN_CARD);
        $performer = $this->theah->getCharacterById($performerId);

        $this->notifyAllPlayers("message", clienttranslate('${player_name} chose ${card_inject_code} to perform a Recruit Action.'), [
            "player_name" => $playerName,
            "card_inject_code" => $performer->getInjectCode(),
        ]);

        $performerParleyed = $this->globals->get(GAME::PERFORMER_PARLEYED, false);
        if ($performerParleyed)
        {
            $this->notifyAllPlayers("message", clienttranslate('${player_name} chose to Parley with ${card_inject_code}.'), [
                "player_name" => $playerName,
                "card_inject_code" => $performer->getInjectCode(),
            ]);
        }

        // WHY recruit first: actRecruitMercenary validates the payment and throws on a bad one.
        // Queue ActionResolved only after it succeeds so a rejected payment never leaves a
        // resolution event behind (the DB rollback is not the only line of defence).
        $this->actRecruitMercenary($recruitId, $payWithCards);

        $actionResolvedEvent = EventFactory::createActionResolvedEvent($playerId);
        $this->theah->queueEvent($actionResolvedEvent);

        $this->globals->set(GAME::PASS_COUNT, 0);
        $this->gamestate->nextState("mercenaryPaidFor");
    }

    public function actHighDramaEquipActionStart()
    {
        $playerId = (int)$this->getActivePlayerId();
        $this->theah->buildCity();

        if (!$this->handHasAttachments($playerId) && !$this->theah->playerCanEquip($playerId)) {
            throw new UserException(clienttranslate("Equipping is not allowed right now."));
        }

        $this->globals->set(Game::EQUIP_TYPE, Game::NORMAL_EQUIP_TYPE);
        $this->gamestate->nextState("equipActionStart");
    }

    public function actHighDramaEquipActionPerformerChosen(int $id)
    {
        $this->assertIsExtraActionPerformer($id);

        $this->theah->buildCity();
        $playerId = $this->getActivePlayerId();
        $performer = $this->theah->getCharacterById($id);
        $handHasAttachments = $this->handHasAttachments($playerId);

        $canEquipToOpponents = $this->theah->playerCanEquipToOpponents($playerId);
        if ($canEquipToOpponents)
        {
            $characters = $this->theah->getCharactersInPlay();
            $characters = array_filter($characters, fn($character) => $this->theah->cardInCity($character));
        }
        else
        {
            $characters = $this->theah->getCharactersInCityByPlayerId($playerId);
        }

        $charactersThatCanEquip = [];
        foreach ($characters as $character) {
            // WHY: Orel canReceiveAttachments Ã¢â‚¬â€ mirror argsHighDramaEquipActionChoosePerformer.
            if (! $character->canReceiveAttachments()) {
                continue;
            }
            $attachmentsAtLocation = $this->theah->getAvailableAttachmentsAtLocation($character->Location);
            if (count($attachmentsAtLocation) > 0 || $handHasAttachments) {
                $charactersThatCanEquip[] = $character;
            }
        }

        // WHY: Mirror argsHighDramaEquipActionChoosePerformer — CanEquipToOpponents is
        // City-only; do not offer opposing Home hosts (shared LOCATION_PLAYER_HOME).
        $charactersAtHome = $this->theah->getCharactersAtHomeByPlayerId($playerId);

        foreach ($charactersAtHome as $character) {
            if (! $character->canReceiveAttachments()) {
                continue;
            }
            if ($handHasAttachments) {
                $charactersThatCanEquip[] = $character;
            }
        }

        //Select only the Ids of the characters
        $characterIds = array_map(function($character) { return $character->Id; }, $charactersThatCanEquip);
        if (!in_array($id, $characterIds)) {
            throw new \BgaUserException(clienttranslate("Character cannot equip attachments."));
        }

        $this->globals->set(GAME::CHOSEN_PERFORMER, $performer->Id);

        $this->gamestate->nextState("performerChosen");
    }

    public function actSimpleTransition(string $transition)
    {
        $this->gamestate->nextState($transition);
    }

    public function actHighDramaEquipActionAttachmentFromHandSelected(int $id)
    {
        $this->theah->buildCity();
        $playerId = $this->getActivePlayerId();

        $attachment = $this->getCardObjectFromDb($id);
        if ($attachment == null || $attachment->Location != Game::LOCATION_HAND || $attachment->ControllerId != $playerId) 
        {
            throw new \BgaUserException(clienttranslate("Attachment is not in Player's Hand."));
        }

        // WHY: CHOSEN_CARD is reused by duel/actions/reactions during the EnteringPayState
        // reaction window. CHOSEN_ATTACHMENT is the durable equip id (Rum/Corncob/Teens).
        $this->globals->set(GAME::CHOSEN_CARD, $id);
        $this->globals->set(Game::CHOSEN_ATTACHMENT, $id);

        $performerId = $this->globals->get(GAME::CHOSEN_PERFORMER);
        $performer = $this->theah->getCharacterById($performerId);

        if ($performer->ControllerId != $playerId && ! $attachment->CanEquipToOpponents)
        {
            throw new \BgaUserException(clienttranslate("Attachment cannot be equipped to an opponent."));
        }

        $event = EventFactory::createEnteringPayStateEvent($playerId, $attachment->Id, Game::PAY_STATE_EQUIP_ATTACHMENT);
        $this->theah->queueEvent($event);

        $this->gamestate->nextState("attachmentSelected");
    }

    public function actHighDramaEquipActionAttachmentFromPlaySelected(int $id)
    {
        $playerId = $this->getActivePlayerId();
        $this->theah->buildCity();
        $attachmentId = $id;

        $attachment = $this->theah->getCardById($attachmentId);
        if ($attachment == null) {
            throw new \BgaUserException(clienttranslate("Attachment not found."));
        }

        $performerId = $this->globals->get(GAME::CHOSEN_PERFORMER);
        $performer = $this->theah->getCharacterById($performerId);
        $equipType = $this->globals->get(Game::EQUIP_TYPE);

        if ($equipType == Game::SMUGGLED_ITEM_EQUIP_TYPE)
        {
            $attachmentsInCity = $this->theah->getAvailableAttachmentsInCity();
            $attachmentIds = array_map(fn($cityAttachment) => $cityAttachment->Id, $attachmentsInCity);
            if (! in_array($attachmentId, $attachmentIds))
            {
                throw new \BgaUserException(clienttranslate("Attachment is not available in the City."));
            }
        }
        else if ($attachment->Location != $performer->Location)
        {
            throw new \BgaUserException(clienttranslate("Attachment is not at Performer's Location."));
        }

        if ($performer->ControllerId != $playerId && ! $attachment->CanEquipToOpponents)
        {
            throw new \BgaUserException(clienttranslate("Attachment cannot be equipped to an opponent."));
        }

        // WHY: Same as from-hand — pin CHOSEN_ATTACHMENT so pay args survive CHOSEN_CARD reuse.
        $this->globals->set(GAME::CHOSEN_CARD, $attachmentId);
        $this->globals->set(Game::CHOSEN_ATTACHMENT, $attachmentId);

        $event = EventFactory::createEnteringPayStateEvent($performer->ControllerId, $attachment->Id, Game::PAY_STATE_EQUIP_ATTACHMENT);
        $this->theah->queueEvent($event);

        $this->gamestate->nextState("attachmentSelected");
    }

    public function actHighDramaEquipAttachment(string $payWithCards)
    {
        $this->theah->buildCity();
        $playerId = $this->getActivePlayerId();

        $performerId = $this->globals->get(GAME::CHOSEN_PERFORMER);
        $performer = $this->theah->getCharacterById($performerId);

        // WHY: Prefer CHOSEN_ATTACHMENT — CHOSEN_CARD can be null after nested EnteringPayState
        // reactions (same softlock as argsHighDramaEquipActionPayForAttachmentFromHand).
        $attachmentId = (int)$this->globals->get(Game::CHOSEN_ATTACHMENT, $this->globals->get(GAME::CHOSEN_CARD));
        $attachment = $this->getCardObjectFromDb($attachmentId);
        $equipType = $this->globals->get(Game::EQUIP_TYPE);

        //Sanity checks
        if ($attachment->Location == Game::LOCATION_HAND) 
        {
            $handCards = $this->cards->getCardsInLocation(Game::LOCATION_HAND, $playerId);
            $handCardIds = array_map(function($handCard) { return $handCard['id']; }, $handCards);
            if (!in_array($attachmentId, $handCardIds)) {
                throw new UserException(clienttranslate("Attachment is not in Player's Hand."));
            }
        }

        // Let's Haggle can equip attachments only from the Bazaar
        // The performer does NOT need to be at the Bazaar (only -1 discount requires it)
        if ($equipType == Game::LETS_HAGGLE_EQUIP_TYPE)
        {
            if ($attachment->Location != Game::LOCATION_CITY_BAZAAR)
            {
                throw new UserException(clienttranslate("Let's Haggle: Attachment is not at Bazaar."));
            }
        }
        else if ($attachment->Location != Game::LOCATION_HAND)
        {
            if ($equipType == Game::SMUGGLED_ITEM_EQUIP_TYPE)
            {
                $attachmentsInCity = $this->theah->getAvailableAttachmentsInCity();
                $attachmentIds = array_map(fn($cityAttachment) => $cityAttachment->Id, $attachmentsInCity);
                if (! in_array($attachmentId, $attachmentIds))
                {
                    throw new UserException(clienttranslate("Attachment is not available in the City."));
                }
            }
            else
            {
                $attachmentsAtLocation = $this->theah->getAvailableAttachmentsAtLocation($performer->Location);
                $attachmentIds = array_map(function($attachment) { return $attachment->Id; }, $attachmentsAtLocation);

                if (!in_array($attachmentId, $attachmentIds)) {
                    throw new UserException(clienttranslate("Attachment is not at Performer's Location."));
                }
            }
        }

        [$hasRestrictions, $restrictionExplanation] = $this->hasEquipRestrictions($performer, $attachment);
        if ($hasRestrictions) {
            throw new \BgaUserException($restrictionExplanation);
        }

        $discount = $this->globals->get(Game::DISCOUNT);
        $explanations = $this->globals->get(Game::DISCOUNT_EXPLAINATIONS, '');
        $cost = $attachment->WealthCost - $discount;
        if ($cost < 0) $cost = 0;

        $cardIds = json_decode($payWithCards, true);
        
        //Total up the wealth of the cards to see if player paid correctly
        $totalWealth = 0;
        $hasWealthCard = false;
        foreach ($cardIds as $cardId) {
            $card = $this->getCardObjectFromDb($cardId);
            if ($card == null)
                throw new UserException(sprintf(clienttranslate("Card #%d not found."), $cardId));

                //If $card has wealth in its traits, add it to the total wealth
            $isWealth = $card->hasTrait("Wealth");
            if ($isWealth) $hasWealthCard = true;
            $totalWealth += $isWealth ? 2 : 1;
        }
        if (!$this->isValidWealthPayment($totalWealth, $cost, $hasWealthCard)) {
            throw new UserException(sprintf(clienttranslate("Cost of Attachment is %d. You selected %d Wealth of cards."), $cost, $totalWealth));
        }

        $playerId = $this->getActivePlayerId();

        // If the Equip event was caused by Smuggled Item, we need to unequip it and discard it
        if ($equipType == Game::SMUGGLED_ITEM_EQUIP_TYPE)
        {
            $smuggledItemId = $this->globals->get(Game::SMUGGLED_ITEM_ATTACHMENT_ID);
            $smuggledItem = $this->theah->getCardById($smuggledItemId);

            $smuggledUnattachedEvent = EventFactory::createAttachmentUnequippedEvent($playerId, $performer->Id, $smuggledItem->Id);
            $this->theah->eventCheck($smuggledUnattachedEvent);
            $this->theah->queueEvent($smuggledUnattachedEvent);

            if ($smuggledItem instanceof Attachment)
            {
                $smuggledDiscardEvent = EventFactory::createAttachmentDiscardedFromPlayEvent(
                    $smuggledItem,
                    $smuggledItem->Id,
                    $asEffect = false,
                    $fromLocation = null,
                    $playerId
                );
                $this->theah->queueEvent($smuggledDiscardEvent);
            }
        }

        //If the Equip event was caused by Let's Haggle, we need to announce it here
        if ($equipType == Game::LETS_HAGGLE_EQUIP_TYPE)
        {
            $actionId = $this->globals->get(GAME::CHOSEN_ACTION);
            $action = $this->theah->getInPlayActionById($actionId);
            $scheme = $action->getOwningCard($this->theah);
            $action->SetUsed($this->theah, true);
            $this->updateCardObjectInDb($scheme);

            $this->notifyAllPlayers("message", clienttranslate('${player_name} performed the Action from ${scheme_inject_code}.'), [
                "player_name" => $this->getPlayerNameById($playerId),
                "scheme_inject_code" => $scheme->getInjectCode(),
            ]);
        }

        //Some attachments actually attach to different targets
        $actualTargetId = $attachment->getRequiredAttachTargetId($this->theah, $performer->Id);

        //Equip the attachment
        $equipAttachmentEvent = EventFactory::createAttachmentEquippedEvent($playerId, $actualTargetId, $attachmentId, $discount, $cost, $asAction = true, $explanations);
        $this->theah->eventCheck($equipAttachmentEvent);

        //Move the cards used to pay to the player's discard pile
        foreach ($cardIds as $cardId) {
            $card = $this->getCardObjectFromDb($cardId);
            $event = EventFactory::createCardDiscardedFromHandEvent($card->OwnerId, $card->Id, $sourceId = 0, $asPayment = true);
            $this->theah->queueEvent($event);
        }

        $this->theah->queueEvent($equipAttachmentEvent);

        $actionResolvedEvent = EventFactory::createActionResolvedEvent($playerId);
        $this->theah->queueEvent($actionResolvedEvent);

        $this->globals->set(GAME::PASS_COUNT, 0);
        $this->gamestate->nextState("attachmentEquipped");
    }

    public function actHighDramaClaimActionStart()
    {
        $player_id = (int)$this->getActivePlayerId();
        $this->theah->buildCity();

        if ($this->theah->playerCanBasicClaim($player_id) == false) {
            throw new UserException(clienttranslate("Claim Action is not allowed right now."));
        }

        $this->gamestate->nextState("claimActionStart");
    }

    public function actHighDramaClaimActionPerformerChosen(int $id)
    {
        $this->assertIsExtraActionPerformer($id);

        $activePlayerId = $this->getActivePlayerId();
        $this->theah->buildCity();

        $performer = $this->theah->getCharacterById($id);
        if ($performer->Engaged) {
            throw new UserException(clienttranslate("Performer cannot Claim because it is engaged."));
        }

        if ($performer->DashedInfluence) {
            throw new UserException(clienttranslate("Performer cannot Claim because it has a Dashed Influence."));
        }

        $charactersInCity = $this->theah->getCharactersInCityByPlayerId($activePlayerId);
        $characterIds = array_map(fn($character) => $character->Id, $charactersInCity);

        if (!in_array($id, $characterIds)) {
            throw new UserException(clienttranslate("Performer is not in the City."));
        }

        $this->globals->set(Game::PRESSURING_PLAYER, $activePlayerId);
        $this->globals->set(GAME::CHOSEN_PERFORMER, $performer->Id);
        // WHY: Engage runs (and Blood in the Water can destroy the performer into
        // Discard) before stHighDramaPressureLocation. That state must pressure the
        // city site they stood on when chosen, not wherever the wound sent them.
        $this->globals->set(Game::CHOSEN_LOCATION, $performer->Location);

        $this->globals->set(Game::PRESSURE_TYPE, Game::NORMAL_PRESSURE_TYPE);
        $this->globals->set(Game::IS_BASIC_CLAIM_ACTION, true);

        $engageEvent = EventFactory::createCardEngagedEvent($activePlayerId, $performer->Id);
        $this->theah->eventCheck($engageEvent);
        $this->theah->queueEvent($engageEvent);

        $pressureStats = $this->theah->getPressureStats($performer, $performer->Location, Game::STAT_INFLUENCE);
        $claimEvent = EventFactory::createPressureOccuringEvent($activePlayerId, $performer->Id, $performer->Location, $pressureStats);
        $this->theah->eventCheck($claimEvent);
        $this->theah->queueEvent($claimEvent);

        $this->gamestate->nextState("performerChosen");
    }

    public function actHighDramaChooseInPlayActionStart()
    {
        $player_id = (int)$this->getActivePlayerId();
        $this->theah->buildCity();
        if ($this->theah->playerHasInPlayActions($player_id) == false) {
            throw new UserException(clienttranslate("In-Play Action is not allowed right now."));
        }

        $this->gamestate->nextState("inPlayActionStart");
    }

    public function actHighDramaInPlayActionChosen(string $actionId)
    {
        $player_id = (int)$this->getActivePlayerId();
        $this->theah->buildCity();

        $action = $this->theah->getInPlayActionById($actionId);

        if ($action == null) {
            throw new UserException(clienttranslate("Action not found."));
        }

        if ( ! $action->isAvailabletoPlayer($player_id, $this->theah)) {
            throw new UserException(clienttranslate("Action is not available to player."));
        }

        $this->globals->set(GAME::CHOSEN_ACTION, $action->Id);
        $this->globals->set(GAME::TRANSITION_INTERNAL_ID, $action->Id);

        // If a character action, the default performer is the owner of the action.
        // This can of course be overrident by the specific card
        if ($action instanceof CharacterAction)
            $this->globals->set(GAME::CHOSEN_PERFORMER, $action->OwnerId);

        if ($action instanceof CharacterAction)
        {
            $this->assertIsExtraActionPerformer($action->OwnerId);
        }

        $this->gamestate->nextState("actionChosen");
    }

    public function actHighDramaInPlayActionConfirm()
    {
        $playerId = (int)$this->getActivePlayerId();
        $this->theah->buildCity();

        $actionId = $this->globals->get(Game::CHOSEN_ACTION, '');
        $action = $this->theah->getInPlayActionById($actionId);

        if ($action == null) {
            throw new UserException(clienttranslate("Action not found."));
        }

        if ( ! $action->isAvailabletoPlayer($playerId, $this->theah)) {
            throw new UserException(clienttranslate("Action is not available to player."));
        }

        if ($action instanceof CardAction)
        {
            $action->announceAction($this);
            $action->setUsed($this->theah, true);
        }
        else if ($action instanceof LocationAction)
        {
            $action->announceAction($this);
            $action->setPlayerUsed($playerId);
        }

        $action->resetPlayerPassCount($this);

        $this->gamestate->nextState("confirmed");
    }

    public function actHighDramaInPlayActionPerformerChosen(int $id)
    {
        $this->assertIsExtraActionPerformer($id);

        $this->theah->buildCity();
        $performer = $this->getCardObjectFromDb($id);
        if ($performer == null) 
        {
            throw new UserException(clienttranslate("Performer not found."));
        }

        $this->globals->set(GAME::CHOSEN_PERFORMER, $performer->Id);

        // WHY: First Confirm still has the dispatch's EventActionTriggered queued, and
        // that trigger opens the action UI. Back from that UI (Midnight Shipment and
        // the other performer actions) returns here after the trigger was consumed.
        // An empty event queue then endOfEvents → next player, and the action does
        // nothing. Re-queue the entry transition so the UI opens again for the new
        // performer. Do not re-fire EventActionTriggered: some actions wound or set
        // challenge state in that handler, and that work already happened.
        if ($this->globals->get(Game::IN_PLAY_ACTION_TRIGGER_PENDING, 0))
        {
            $this->globals->delete(Game::IN_PLAY_ACTION_TRIGGER_PENDING);
        }
        else
        {
            $this->requeueInPlayActionEntryTransition();
        }

        $this->gamestate->nextState("inPlayActionPerformerChosen");
    }

    /**
     * Escape when choose-performer has no legal performers (e.g. only engaged characters
     * after Confirm for an Engage-cost City Action). Not a voluntary cancel when options remain.
     */
    public function actHighDramaInPlayActionCancelNoPerformer(): void
    {
        $playerId = (int)$this->getActivePlayerId();
        $this->theah->buildCity();

        $actionId = $this->globals->get(Game::CHOSEN_ACTION, '');
        $action = $this->theah->getInPlayActionById($actionId);
        if ($action == null)
        {
            throw new UserException(clienttranslate("Action not found."));
        }

        $performerIds = array_map(
            fn($performer) => $performer->Id,
            array_values($action->getPerformersForAction($playerId, $this->theah))
        );
        $performerIds = $this->filterPerformerIdsForExtraAction($performerIds);
        if (count($performerIds) > 0)
        {
            throw new UserException(clienttranslate("You must choose a performer for the Action."));
        }

        // WHY: Confirm already announced + set Used / playerUsed. Undo so the Action
        // is not permanently spent for a no-op soft-lock. Delete the dispatch's
        // EventActionTriggered — otherwise PLAYER_TURN_EVENTS would still open the
        // action UI with no performer.
        if ($action instanceof CardAction)
        {
            $action->setUsed($this->theah, false);
        }
        else if ($action instanceof LocationAction)
        {
            $action->unsetPlayerUsed($playerId);
        }

        $this->theah->deleteActionTriggeredEvents((string)$actionId);
        $this->globals->delete(Game::IN_PLAY_ACTION_TRIGGER_PENDING);

        $this->notify->all("message", clienttranslate('${player_name} has no legal performer and cancels the Action.'), [
            'player_name' => $this->getPlayerNameById($playerId),
        ]);

        $actionResolvedEvent = EventFactory::createActionResolvedEvent($playerId);
        $this->theah->queueEvent($actionResolvedEvent);

        $this->gamestate->nextState("cancelled");
    }

    public function actHighDramaInHandActionCancelNoPerformer(): void
    {
        $playerId = (int)$this->getActivePlayerId();
        $this->theah->buildCity();

        $actionId = $this->globals->get(Game::CHOSEN_ACTION, '');
        $action = $this->theah->getInHandActionById($actionId);
        if ($action == null)
        {
            throw new UserException(clienttranslate("Action not found."));
        }

        $owner = $action->getOwningCard($this->theah);
        $performers = array_values($action->getPerformersForAction($playerId, $this->theah));
        // WHY: Mirror argsHighDramaInHandActionChoosePerformer Orel Risk/Scheme filter.
        if ($owner instanceof Risk || $owner instanceof Scheme)
        {
            $performers = array_values(array_filter(
                $performers,
                fn($performer) => $performer->canPerformRiskAndSchemeAbilities()
            ));
        }
        $performerIds = array_map(fn($performer) => $performer->Id, $performers);
        $performerIds = $this->filterPerformerIdsForExtraAction($performerIds);
        if (count($performerIds) > 0)
        {
            throw new UserException(clienttranslate("You must choose a performer for the Action."));
        }

        // WHY: Penya / Improvising / similar clone shells already paid the outer cost
        // (sink / play Improvising) before this chooser. abnormalFlow hides Back.
        // Discard-as-played so PendingCleanup + ActionResolved sinks the stolen Risk
        // (and lockers Improvising). Non-clone Risks were never paid — leave in hand.
        if ($owner instanceof Risk
            && method_exists($owner, 'isTemporaryRiskCloneShell')
            && $owner->isTemporaryRiskCloneShell())
        {
            $discard = EventFactory::createCardDiscardedFromHandEvent(
                $owner->OwnerId,
                $owner->Id,
                $sourceId = 0,
                $asPayment = false,
                $asPlayed = true
            );
            $this->theah->queueEvent($discard);
        }

        $this->notify->all("message", clienttranslate('${player_name} has no legal performer and cancels the Action.'), [
            'player_name' => $this->getPlayerNameById($playerId),
        ]);

        $actionResolvedEvent = EventFactory::createActionResolvedEvent($playerId);
        $this->theah->queueEvent($actionResolvedEvent);

        $this->gamestate->nextState("cancelled");
    }

    private function requeueInPlayActionEntryTransition(): void
    {
        $transition = (string) $this->globals->get(Game::IN_PLAY_ACTION_ENTRY_TRANSITION, '');
        if ($transition === '')
        {
            return;
        }

        $playerId = (int) $this->globals->get(Game::IN_PLAY_ACTION_ENTRY_PLAYER_ID, 0);
        $sourceId = (int) $this->globals->get(Game::TRANSITION_SOURCE_ID, 0);
        $internalId = (string) $this->globals->get(Game::TRANSITION_INTERNAL_ID, '');
        $event = EventFactory::createTransitionEvent($playerId, $sourceId, $transition, $internalId);
        $this->theah->queueEvent($event);
    }

    public function actHighDramaChooseInHandActionStart()
    {
        $player_id = (int)$this->getActivePlayerId();
        $this->theah->buildCity();
        if ($this->theah->playerHasInHandActions($player_id) == false) {
            throw new UserException(clienttranslate("In-Hand Action is not allowed right now."));
        }

        $this->gamestate->nextState("inHandActionStart");
    }

    public function actHighDramaInHandActionChosen(string $actionId)
    {
        $player_id = (int)$this->getActivePlayerId();
        $this->theah->buildCity();

        $action = $this->theah->getInHandActionById($actionId);
        if ($action == null) {
            throw new UserException(clienttranslate("Action not found."));
        }

        if ( ! $action->isAvailabletoPlayer($player_id, $this->theah)) {
            throw new UserException(clienttranslate("Action is not available to player."));
        }

        $lockedPerformerId = $this->getExtraActionPerformerId();
        if ($lockedPerformerId !== null)
        {
            if (! $this->theah->actionAvailableToPerformer($action, $player_id, $lockedPerformerId))
            {
                throw new UserException(clienttranslate("Action is not available to the designated character."));
            }

            if (! $action->RequiresPerformerSelected)
            {
                $this->globals->set(GAME::CHOSEN_PERFORMER, $lockedPerformerId);
            }
        }

        $this->globals->set(GAME::CHOSEN_ACTION, $action->Id);
        $this->globals->set(GAME::TRANSITION_INTERNAL_ID, $action->Id);

        if ($action->RequiresPerformerSelected)
        {
            $this->gamestate->nextState("requiresPerformerSelected");
        }
        else
        {
            $card = $action->getOwningCard($this->theah);
            $event = EventFactory::createEnteringPayStateEvent($player_id, $card->Id, Game::PAY_STATE_IN_HAND_ACTION, $action->Id);
            $this->theah->queueEvent($event);
    
            $this->gamestate->nextState("inHandActionChosen");
        }
    }

    public function actHighDramaInHandActionPerformerChosen(int $id)
    {
        $this->assertIsExtraActionPerformer($id);

        $playerId = (int)$this->getActivePlayerId();
        $this->theah->buildCity();

        $performer = $this->getCardObjectFromDb($id);

        $actionId = $this->globals->get(GAME::CHOSEN_ACTION, '');
        $action = $this->theah->getInHandActionById($actionId);

        $this->globals->set(GAME::CHOSEN_PERFORMER, $performer->Id);

        $card = $action->getOwningCard($this->theah);
        $event = EventFactory::createEnteringPayStateEvent($playerId, $card->Id, Game::PAY_STATE_IN_HAND_ACTION, $action->Id);
        $this->theah->queueEvent($event);

        $this->gamestate->nextState("inHandActionPerformerChosen");
    }

    public function actPayForInHandAction(string $payWithCards)
    {
        $this->theah->buildCity();
        $playerId = $this->getActivePlayerId();

        $actionId = $this->globals->get(GAME::CHOSEN_ACTION, '');
        $action = $this->theah->getInHandActionById($actionId);

        if ($action == null) {
            throw new \BgaUserException(clienttranslate("In-Hand Action not found."));
        }
        $risk = $this->theah->getCardById($action->OwnerId);

        //Sanity checks
        if ($risk->Location != Game::LOCATION_HAND || $risk->ControllerId != $playerId) {
            throw new \BgaUserException(clienttranslate("Risk is not in Player's Hand."));
        }

        $performerId = 0;
        if ($action->RequiresPerformerSelected)
        {
            $performerId = $this->globals->get(GAME::CHOSEN_PERFORMER);
        }

        $discount = $this->globals->get(Game::DISCOUNT, 0);
        $explanations = $this->globals->get(Game::DISCOUNT_EXPLAINATIONS, '');
        $cost = $risk->WealthCost - $discount;
        if ($cost < 0) $cost = 0;

        $cardIds = json_decode($payWithCards, true);
        
        //Total up the wealth of the cards to see if player paid correctly
        $totalWealth = 0;
        $hasWealthCard = false;
        foreach ($cardIds as $cardId) {
            $card = $this->getCardObjectFromDb($cardId);
            if ($card == null)
                throw new UserException(sprintf(clienttranslate("Card #%d not found."), $cardId));

            //Edge case: Bravos cannot be paid for with a Thug card
            if ($risk instanceof _01024 && $card->hasTrait('Thug'))
            {
                throw new UserException(clienttranslate("A Thug cannot be used to pay for Bravos."));
            }

            //If $card has wealth in its traits, add it to the total wealth
            $isWealth = $card->hasTrait("Wealth");
            if ($isWealth) $hasWealthCard = true;
            $totalWealth += $isWealth ? 2 : 1;
        }
        if (!$this->isValidWealthPayment($totalWealth, $cost, $hasWealthCard)) {
            throw new UserException(sprintf(clienttranslate("Cost of Card is %d. You selected %d Wealth of cards."), $cost, $totalWealth));
        }

        //Move the cards used to pay to the player's discard pile
        foreach ($cardIds as $cardId) {
            $card = $this->getCardObjectFromDb($cardId);
            $event = EventFactory::createCardDiscardedFromHandEvent($card->OwnerId, $card->Id, $sourceId = 0, $asPayment = true);
            $this->theah->queueEvent($event);
        }

        $this->moveCard($risk->Id, Game::LOCATION_PURGATORY, 0, $risk);

        $action->announceAction($this);
        $action->resetPlayerPassCount($this);
        $action->setUsed($this->theah, true);

        $this->notify->all("message", clienttranslate('${player_name} played ${card_inject_code}.'), [
            "i18n" => ["card_inject_code"],
            "player_name" => $this->getPlayerNameById($playerId),
            "card_inject_code" => $risk->getInjectCode(),
            "card" => $risk->getPropertyArray($this),
        ]);

        if ($discount != 0)
        {
            $message = clienttranslate('This was played at a cost of ${cost} Wealth (discount of ${discount}).');
            if ($explanations != '')
            {
                $message .= clienttranslate('<br>${explanations}');
            }
            $this->notify->all("message", $message, [
                "i18n" => ["action_name"],
                "player_name" => $this->getActivePlayerName(),
                "action_name" => $action->Name,
                "card_inject_code" => $risk->getInjectCode(),
                "cost" => $cost,
                "discount" => $discount,
                "explanations" => $explanations,
            ]);
        }

        $event = EventFactory::createRiskPlayedEvent($playerId, $risk->Id);
        $this->theah->queueEvent($event);

        $event = EventFactory::createActionTriggeredEvent($playerId, $performerId, $risk->Id, $actionId);
        $this->theah->eventCheck($event);
        $this->theah->queueEvent($event);

        $event = EventFactory::createCardDiscardedFromHandEvent($risk->OwnerId, $risk->Id, $sourceId = 0, $asPayment = false, $asPlayed = true);
        $this->theah->queueEvent($event);

        //Reset the player pass count 
        $this->globals->set(GAME::PASS_COUNT, 0);
        
        $this->gamestate->nextState("actionPaidFor");
    }

    public function actHighDramaChooseBruteStart()
    {
        $player_id = (int)$this->getActivePlayerId();
        $this->theah->buildCity();
        if ($this->theah->playerHasBrutes($player_id) == false) {
            throw new \BgaUserException(clienttranslate("Brute is not allowed right now."));
        }

        $this->gamestate->nextState("bruteStart");
    }

    public function actHighDramaBruteActionBruteChosen(int $id)
    {
        $playerId = (int)$this->getActivePlayerId();
        $this->theah->buildCity();

        $brute = $this->getCardObjectFromDb($id);
        if ($brute == null || $brute->Location != Game::LOCATION_HAND || $brute->ControllerId != $playerId) 
        {
            throw new UserException(clienttranslate("Brute is not in Player's Hand."));
        }

        $discount = $this->theah->getPlayBruteDiscount($brute);
        $this->globals->set(Game::DISCOUNT, $discount);

        $this->globals->set(GAME::CHOSEN_CARD, $id);

        $event = EventFactory::createEnteringPayStateEvent($playerId, $brute->Id, Game::PAY_STATE_PLAY_BRUTE);
        $this->theah->queueEvent($event);

        $this->gamestate->nextState("bruteChosen");
    }

    public function actPayForBrute(string $payWithCards)
    {
        $this->theah->buildCity();
        $playerId = $this->getActivePlayerId();

        $bruteId = $this->globals->get(GAME::CHOSEN_CARD);
        $brute = $this->getCardObjectFromDb($bruteId);

        //Sanity checks
        if ($brute == null || $brute->Location != Game::LOCATION_HAND || $brute->ControllerId != $playerId) 
        {
            throw new \BgaUserException(clienttranslate("Brute is not in Player's Hand."));
        }

        $discount = $this->globals->get(Game::DISCOUNT);
        $cost = $brute->WealthCost - $discount;
        if ($cost < 0) $cost = 0;

        $cardIds = json_decode($payWithCards, true);
        
        //Total up the wealth of the cards to see if player paid correctly
        $totalWealth = 0;
        $hasWealthCard = false;
        foreach ($cardIds as $cardId) {
            $card = $this->getCardObjectFromDb($cardId);
            if ($card == null)
                throw new UserException(sprintf(clienttranslate("Card #%d not found."), $cardId));

            //If $card has wealth in its traits, add it to the total wealth
            $isWealth = $card->hasTrait("Wealth");
            if ($isWealth) $hasWealthCard = true;
            $totalWealth += $isWealth ? 2 : 1;
        }
        if (!$this->isValidWealthPayment($totalWealth, $cost, $hasWealthCard)) {
            throw new UserException(sprintf(clienttranslate("Cost of Brute is %d. You selected %d Wealth of cards."), $cost, $totalWealth));
        }

        $playerId = $this->getActivePlayerId();

        //Move the cards used to pay to the player's discard pile
        foreach ($cardIds as $cardId) 
        {
            $card = $this->getCardObjectFromDb($cardId);
            $event = EventFactory::createCardDiscardedFromHandEvent($card->OwnerId, $card->Id, $sourceId = 0, $asPayment = true);
            $this->theah->queueEvent($event);
        }

        $musterEvent = EventFactory::createCharacterMusteredEvent($playerId, $brute->Id, Game::LOCATION_PLAYER_HOME);
        $this->theah->queueEvent($musterEvent);

        $actionResolvedEvent = EventFactory::createActionResolvedEvent($playerId);
        $this->theah->queueEvent($actionResolvedEvent);

        $this->globals->set(GAME::PASS_COUNT, 0);
        $this->gamestate->nextState("brutePaidFor");
    }

    public function actHighDramaChallengeActionStart()
    {
        $player_id = (int)$this->getActivePlayerId();
        $this->theah->buildCity();

        if ($this->theah->playerCanBasicChallenge($player_id) == false) {
            throw new \BgaUserException(clienttranslate("Challenge Action is not allowed right now."));
        }

        //Set the challenge to the default stat
        $this->globals->set(Game::CHALLENGE_STAT, Game::STAT_COMBAT);
        $this->globals->set(Game::CHALLENGE_TYPE, Game::NORMAL_CHALLENGE_TYPE);

        $action = $this->theah->getInPlayActionById('BasicChallenge');
        $this->globals->set(GAME::CHOSEN_ACTION, $action->Id);
        $this->globals->set(GAME::TRANSITION_INTERNAL_ID, $action->Id);

        $this->gamestate->nextState("challengeActionStart");
    }

    public function actHighDramaChallengeActionPerformerChosen(int $id)
    {
        $this->assertIsExtraActionPerformer($id);

        $activePlayerId = (int)$this->getActivePlayerId();
        $this->theah->buildCity();

        $performer = $this->theah->getCharacterById($id);

        //Special case for Carmella Vanessa Slavaggi
        if ($performer instanceof _01178 && ! $performer->abilitiesAreBlanked())
        {
            if (! $performer->canChallenge($this->theah))
            {
                throw new UserException(clienttranslate("Performer cannot Challenge."));
            }
        }
        else
        {
            if (! $performer->canChallenge($this->theah) || $performer->Engaged)
            {
                throw new UserException(clienttranslate("Performer cannot Challenge."));
            }
        }

        // WHY: Basic Challenge always uses Combat Ã¢â‚¬â€ mirror Claim's DashedInfluence reject.
        if ($performer->DashedCombat)
        {
            throw new UserException(clienttranslate("Performer cannot Challenge because it has a Dashed Combat."));
        }

        $characters = $this->theah->getCharactersInCityByPlayerId($activePlayerId);

        //Select the Ids of the characters
        $characterIds = array_map(function($character) { return $character->Id; }, $characters);

        if (!in_array($id, $characterIds)) {
            throw new \BgaUserException(clienttranslate("Performer is not in the City."));
        }

        $charactersAtLocation = $this->theah->getCharactersAtLocation($performer->Location);
        $charactersAtLocation = array_filter($charactersAtLocation, fn($character) => $character->ControllerId && $character->ControllerId != $activePlayerId );
        if (count($charactersAtLocation) == 0)
        {
            throw new \BgaUserException(clienttranslate("No Challengable Characters at Performer's location."));
        }

        $this->globals->set(GAME::CHOSEN_PERFORMER, $performer->Id);

        $this->gamestate->nextState("performerChosen");
    }

    public function actHighDramaChallengeActionTargetChosen(int $id)
    {
        $this->theah->buildCity();

        $actionId = $this->globals->get(GAME::CHOSEN_ACTION);
        $action = $this->theah->getInPlayActionById($actionId);

        $character = $this->theah->getCharacterById($id);
        if ($character == null)
        {
            throw new UserException(clienttranslate("Character not found."));
        }

        $challengeType = $this->globals->get(Game::CHALLENGE_TYPE);
        // For Defending Honor the ability's target is the enemy performer chosen in the first step,
        // not the friendly being challenged here. Skip the ability-target check in that case.
        if ($challengeType != Game::DEFENDING_HONOR_CHALLENGE_TYPE && $action instanceof IAbilityThatTargetsCharacters)
        {
            [$isValid, $errorMessage] = $action->isValidTargetForAbility($this, $character);
            if (!$isValid)
            {
                throw new UserException($errorMessage);
            }
        }

        $this->globals->set(GAME::CHOSEN_TARGET, $character->Id);

        // WHY: Framework challenge picker never fired EventCharacterTargeted Ã¢â‚¬â€ only
        // ChallengeIssued later (after technique). Vittoria/UL/Premonition "when
        // targeted" missed Stand Your Ground / Unsanctioned / scheme challenges when
        // the only redirect piece was a hand Thug (ChallengeIssued still works for
        // in-play Thugs, but CharacterTargeted is the printed targeting moment).
        // Defending Honor's challenged ally is not the ability's character target.
        if ($challengeType != Game::DEFENDING_HONOR_CHALLENGE_TYPE && $action instanceof IAbilityThatTargetsCharacters)
        {
            $sourceId = (int) $this->globals->get(Game::TRANSITION_SOURCE_ID, 0);
            if ($sourceId === 0)
            {
                $sourceId = (int) $this->globals->get(Game::CHOSEN_PERFORMER, 0);
            }
            $playerId = (int) $this->globals->get(Game::CURRENT_PLAYER);
            $batchId = $this->getNextEventBatchId();
            $targeted = EventFactory::createCharacterTargetedEvent(
                $playerId,
                $character->Id,
                $sourceId,
                $action->Id
            );
            $targeted->batchId = $batchId;
            $this->theah->queueEvent($targeted);
        }

        // WHY: Unyielding Loyalty (and other target-chosen reactions) run on
        // EventCharacterTargeted, before stIssueChallenge. The "has chosen … to
        // Challenge" line lived on EventChallengeIssued, so the log still showed
        // only the previous action when the cancel was offered. Duel markers stay
        // on the issued notification; this is the log line only. Technique is not
        // chosen yet, so that sentence still waits for the real issue.
        $this->announcePendingChallenge($character->Id);

        $this->gamestate->nextState("targetChosen");
    }

    private function announcePendingChallenge(int $defenderId): void
    {
        $performerId = (int) $this->globals->get(Game::CHOSEN_PERFORMER, 0);
        $performer = $performerId !== 0 ? $this->theah->getCharacterById($performerId) : null;
        $defender = $this->theah->getCharacterById($defenderId);
        if ($performer === null || $defender === null)
        {
            return;
        }

        $playerId = (int) $this->globals->get(Game::CURRENT_PLAYER, 0);
        if ($playerId === 0)
        {
            $playerId = (int) $this->getActivePlayerId();
        }

        $message = clienttranslate('${player_name} has chosen ${challenger_inject_code} to Challenge ${defender_inject_code}. ');
        $statUsed = $this->globals->get(Game::CHALLENGE_STAT, '');
        switch ($statUsed)
        {
            case Game::STAT_COMBAT:
                $message .= clienttranslate('<br>The Duel will use the Combat stat. ');
                break;
            case Game::STAT_FINESSE:
                $message .= clienttranslate('<br>The Duel will use the Finesse stat. ');
                break;
            case Game::STAT_INFLUENCE:
                $message .= clienttranslate('<br>The Duel will use the Influence stat. ');
                break;
        }

        $this->notifyAllPlayers("message", $message, [
            "player_name" => $this->getPlayerNameById($playerId),
            "challenger_inject_code" => $performer->getInjectCode(),
            "defender_inject_code" => $defender->getInjectCode(),
        ]);
    }

    public function actHighDramaChallengeActionTechniqueActivated(string $techniqueId)
    {
        $this->theah->buildCity();

        // WHY: Before technique Id overwrites TRANSITION_INTERNAL_ID / before stIssueChallenge.
        if ($this->shouldAbortMoveThenChallengeFromTechniquePicker())
        {
            $this->skipChallengeBeforeTechnique((int) $this->globals->get(Game::CHOSEN_PERFORMER));
            return;
        }

        $playerId = $this->getActivePlayerId();
        $performer = $this->getCardObjectFromDb($this->globals->get(GAME::CHOSEN_PERFORMER));
        $target = $this->getCardObjectFromDb($this->globals->get(GAME::CHOSEN_TARGET));

        $technique = $this->theah->getTechniqueById($techniqueId);
        if ($technique == null) {
            throw new \BgaUserException(clienttranslate("Technique not found."));
        }

        $this->globals->set(GAME::CHOSEN_TECHNIQUE, $technique->Id);
        $this->globals->set(GAME::TRANSITION_INTERNAL_ID, $technique->Id);

        $owner = $technique->getOwningCard($this->theah);
        $event = EventFactory::createTechniqueActivatedEvent($playerId, $owner->Id, $technique->Id);
        $this->theah->eventCheck($event);
        $this->theah->queueEvent($event);

        $this->stIssueChallenge();

        $this->gamestate->nextState("techniqueActivated");
    }

    public function actHighDramaChallengeActionActivateTechnique_Pass()
    {
        $this->theah->buildCity();

        // WHY: Stuck ActivateTechnique after illegal Servo/Valeri/Andriana move-then-challenge
        // (Diplomatic Envoy). Pass must escape — Back is blocked and stIssueChallenge throws.
        if ($this->shouldAbortMoveThenChallengeFromTechniquePicker())
        {
            $this->skipChallengeBeforeTechnique((int) $this->globals->get(Game::CHOSEN_PERFORMER));
            return;
        }

        $this->stIssueChallenge();

        $this->gamestate->nextState("pass");
    }

    public function actHighDramaChallengeActionAccept()
    {
        $performer = $this->getCardObjectFromDb($this->globals->get(GAME::CHOSEN_PERFORMER));
        $target = $this->getCardObjectFromDb($this->globals->get(GAME::CHOSEN_TARGET));

        $event = EventFactory::createChallengeAcceptedEvent($performer->Id, $target->Id);
        $this->theah->eventCheck($event);
        $this->theah->queueEvent($event);

        $this->notifyAllPlayers("message", clienttranslate('${player_name} ACCEPTS The Challenge.'), [
            "player_name" => $this->getActivePlayerName(),
        ]);

        $this->globals->set(GAME::CHALLENGE_ACCEPTED, true);

        $this->gamestate->nextState("proceed");
    }

    public function actHighDramaChallengeActionReject()
    {
        $challengeType = $this->globals->get(Game::CHALLENGE_TYPE);
        if ($challengeType == Game::EPEE_SANGLANTE_CHALLENGE_TYPE)
        {
            throw new UserException(clienttranslate("Ãƒâ€°pÃƒÂ©e Sanglante: Refusing a Challenge is not allowed."));
        }

        if ($challengeType == Game::UNSANCTIONED_DUEL_CHALLENGE_TYPE)
        {
            throw new UserException(clienttranslate("Unsanctioned Duel: Refusing a Challenge is not allowed."));
        }

        if ($challengeType == Game::STAND_YOUR_GROUND_CHALLENGE_TYPE)
        {
            throw new UserException(clienttranslate("Stand Your Ground: Refusing a Challenge is not allowed."));
        }

        if ($challengeType == Game::RAGE_CHALLENGE_TYPE)
        {
            throw new UserException(clienttranslate("Rage: Refusing a Challenge is not allowed."));
        }

        $this->theah->buildCity();
        $performerId = $this->globals->get(GAME::CHOSEN_PERFORMER);
        $targetId = $this->globals->get(GAME::CHOSEN_TARGET);
        $performer = $this->theah->getCharacterById($performerId);
        $target = $this->theah->getCharacterById($targetId);

        $refuseCheckChallenger = $performer;
        $refuseCheckDefender = $target;
        if ($performer !== null && $this->characterIsInDiscardOrLocker($performer))
        {
            $lastKnown = $this->getChallengeLastKnownCharacter($performerId);
            if ($lastKnown !== null)
            {
                $refuseCheckChallenger = $lastKnown;
            }
        }
        if ($target !== null && $this->characterIsInDiscardOrLocker($target))
        {
            $lastKnown = $this->getChallengeLastKnownCharacter($targetId);
            if ($lastKnown !== null)
            {
                $refuseCheckDefender = $lastKnown;
            }
        }

        if ($challengeType == Game::AJA_CHALLENGE_TYPE && $refuseCheckDefender->ModifiedFinesse < 3)
        {
            throw new UserException(clienttranslate("Aja: Only characters with 3 Finesse or more may refuse this challenge."));
        }

        // WHY: MÃ…Âri Daichi Ã¢â‚¬â€ refuse locked by relative Combat for ANY challenge type
        // involving him (not a dedicated CHALLENGE_TYPE; applies when he is challenged too).
        if (_03050::challengeRefusalBlocked($refuseCheckChallenger, $refuseCheckDefender))
        {
            throw new UserException(clienttranslate("MÃ…Âri Daichi: This challenge cannot be refused (greater Combat)."));
        }

        // WHY: Knives Out Ã¢â‚¬â€ characters at its location cannot refuse (any challenge type).
        // Use live $target (not last-known): destroyed defenders are out of city Ã¢â€ â€™ gate off.
        if ($target !== null && _04cd09::challengeRefusalBlocked($this->theah, $target))
        {
            throw new UserException(clienttranslate("Knives Out: Characters at this location cannot refuse challenges."));
        }

        // WHY: When Least Expected Ã¢â‚¬â€ Duelist performer can only refuse by discarding a card.
        // Route to hand-picker when hand nonempty; block refuse when empty.
        if ($challengeType == Game::WHEN_LEAST_EXPECTED_CHALLENGE_TYPE && $performer->hasTrait("Duelist"))
        {
            $hand = $this->theah->getCardObjectsAtLocation(Game::LOCATION_HAND, $target->ControllerId);
            if (count($hand) == 0)
            {
                throw new UserException(clienttranslate("When Least Expected: This challenge can only be refused by discarding a card, and you have no cards in hand."));
            }

            $this->gamestate->nextState("03042");
            return;
        }

        $event = EventFactory::createChallengeRejectedEvent($performer->Id, $target->Id);
        $this->theah->eventCheck($event);
        $this->theah->queueEvent($event);

        $this->globals->set(GAME::CHALLENGE_ACCEPTED, false);

        $this->gamestate->nextState("proceed");
    }

    public function actHighDramaChallengeActionIntervene(int $id)
    {
        $playerId = $this->getActivePlayerId();
        $playerName = $this->getActivePlayerName();

        $this->theah->buildCity();
        $character = $this->theah->getCardById($id);

        $this->theah->interventionCheck($character);

        //Reset the conditions for defender
        $target = $this->theah->getCardById($this->globals->get(GAME::CHOSEN_TARGET));
        $target->removeCondition(Game::DUEL_DEFENDER);
        $character->addCondition(Game::DUEL_DEFENDER);
        $this->globals->set(Game::CHOSEN_TARGET, $character->Id);

        $interveneEvent = EventFactory::createCharacterIntervenedEvent($playerId, $target->Id, $character->Id);
        $this->theah->eventCheck($interveneEvent);

        $engageRequired = true;
        //If Odette was the target, and intervening character is a Musketeer, they are not required to engage
        // WHY queryCard: Patricia/Uwe trait fiction only fires when the ability identifies itself.
        if ($target instanceof _01062 && ! $target->abilitiesAreBlanked() && $character->hasTrait("Musketeer", $target))
        {
            $this->notifyAllPlayers("message", clienttranslate('${character_name} does not need to engage because they are a Musketeer intervening for Odette.'), [
                "i18n" => ["character_name"],
                "character_name" => $character->Name,
            ]);

            $engageRequired = false;
        }
        //Rena Klingenhalter: engagement is deferred to her reaction (engage weapon or engage self)
        else if ($character instanceof _01040 && ! $character->abilitiesAreBlanked() && $character->hasEngardeWeaponEquipped($this->theah))
        {
            $engageRequired = false;
        }

        $this->theah->queueEvent($interveneEvent);

        if ($engageRequired)
        {
            $engageEvent = EventFactory::createCardEngagedEvent($playerId, $character->Id);
            $this->theah->eventCheck($engageEvent);
            $this->theah->queueEvent($engageEvent);
        }

        $this->globals->set(GAME::CHALLENGE_ACCEPTED, true);

        $this->gamestate->nextState("proceed");
    }    

    public function actDuelActionChooseTechnique()
    {
        $this->theah->buildCity();

        $actor = $this->theah->getDuelRoundActor();

        $techniques = $this->theah->getAvailableCharacterTechniques($actor);
        if (count($techniques) == 0) {
            throw new \BgaUserException(sprintf(clienttranslate("No Techniques available for %s."), $actor->Name));
        }

        $this->gamestate->nextState("chooseTechnique");
    }

    /**
     * Daniella (_03013): consider the duel adversary a Sorcerer until the turn ends
     * or they leave her location. ChallengeIssued already happened, so this grant
     * is not cleared by the challenge that is underway.
     * Stays on the duel hub so Technique/Maneuver can be chosen afterward.
     * Daniella need not be the actor Ã¢â‚¬â€ only at the actor's location (same controller).
     */
    public function actDuelActionConsiderAdversarySorcerer()
    {
        $this->theah->buildCity();

        $action = Action_03013::findAvailableDuelAction($this->theah);
        if ($action === null)
        {
            throw new UserException($this->translate("That Duel Action is not available."));
        }

        $action->actDuelConsiderAdversarySorcerer($this);

        // Self-loop: refresh args so Technique list can include Sorcerer-gated options.
        $this->gamestate->nextState("considerAdversarySorcerer");
    }

    public function actDuelTechniqueChosen(string $techniqueId)
    {
        $playerId = $this->getActivePlayerId();
        $this->theah->buildCity();

        $actor = $this->theah->getDuelRoundActor();

        $technique = $this->theah->getTechniqueById($techniqueId);
        if ($technique == null) {
            throw new \BgaUserException(clienttranslate("Technique not found."));
        }
        
        if ( ! $this->theah->isTechniqueOwnedByCharacter($technique, $actor)) {
            throw new \BgaUserException(clienttranslate("Technique does not belong to the Actor."));
        }

        $this->globals->set(GAME::CHOSEN_TECHNIQUE, $technique->Id);
        $this->globals->set(GAME::CHOSEN_TECHNIQUE_IS_MAIN, true);
        $this->globals->set(GAME::TRANSITION_INTERNAL_ID, $technique->Id);

        $adversaryId = $this->theah->getDuelOpponentId($actor->Id);

        $activateEvent = EventFactory::createTechniqueActivatedEvent($playerId, $actor->Id, $technique->Id);
        $this->theah->eventCheck($activateEvent);
        $this->theah->queueEvent($activateEvent);

        $resolveEvent = EventFactory::createResolveTechniqueEvent($playerId, $actor->Id, $adversaryId, $technique->Id);
        $this->theah->eventCheck($resolveEvent);
        $this->theah->queueEvent($resolveEvent);

        $threatEvent = EventFactory::createDuelCalculateTechniqueValuesEvent($actor->Id, $adversaryId, $technique->Id);
        $this->theah->eventCheck($threatEvent);
        $this->theah->queueEvent($threatEvent);

        $this->gamestate->nextState("techniqueChosen");
    }

    public function actDuelActionGamble()
    {
        $this->theah->buildCity();
        $actor = $this->theah->getDuelRoundActor();
        $gambleCheck = EventFactory::createDuelAttemptGambleEvent($actor->Id);
        $this->theah->eventCheck($gambleCheck);
        [$cardCount, $explanations] = $this->theah->getNumberOfGambleCardsToReveal($actor);
        if ($explanations != '')
            $this->notify->player($actor->ControllerId, "message", clienttranslate('Private: Explanations for modification of number of gamble cards to reveal:<br>${explanations}'), [
                "explanations" => $explanations,
            ]);

        $this->globals->set(Game::GAMBLE_TYPE, Game::GAMBLE_TYPE_NORMAL);
        $this->globals->set(Game::GAMBLE_REVEAL_COUNT, $cardCount);
        $this->globals->set(Game::GAMBLE_REVEAL_EXPLANATIONS, $explanations);

        $this->gamestate->nextState("chooseGambleCard");
    }

    public function actDuelActionChooseCombatCard(string $cardId)
    {
        $this->theah->buildCity();
        $card = $this->theah->getCardById($cardId);
        if ($card == null) {
            throw new \BgaUserException(clienttranslate("Card not found."));
        }

        $playerId = $this->getActivePlayerId();
        if ($card->OwnerId != $playerId) {
            throw new \BgaUserException(clienttranslate("Card does not belong to the player."));
        }

        if ($card->Location != Game::LOCATION_HAND) {
            throw new \BgaUserException(clienttranslate("Card is not in your hand."));
        }

        $this->globals->set(Game::CHOSEN_CARD, $card->Id);
        // WHY: Commit at play time so Technique and Maneuver are both offered from the hub.
        $this->globals->set(Game::DUEL_PENDING_MANEUVER_CARD, $card->Id);

        // WHY: moveCard never writes ControllerId. Hand cards are usually correct from
        // playerDrawCard, but EventCardAddedToHand / Improvising / reshuffle can leave a
        // stale controller. Combat-card stats log + Mireli free-gamble both read
        // card->ControllerId as "who played this".
        $card->ControllerId = $playerId;
        // WHY: Quiet clear (no ManeuverUsed events). Stuck Used from a prior duel where
        // the Risk was in the deck/locker (EventDuelEnd never saw it) must not hide the
        // combat-card Maneuver if any path still gates on isAvailable().
        $card->clearAbilityUsedFlags();
        $this->updateCardObjectInDb($card);

        $event = EventFactory::createCombatCardAnnouncedEvent($playerId, $card->Id);
        $this->theah->queueEvent($event);

        $this->moveCard($card->Id, Game::LOCATION_DUELING_LINE, $playerId, $card);

        $transitionEvent = EventFactory::createTransitionEvent($playerId, $card->Id, "applyCombatCardStats");
        $this->theah->queueEvent($transitionEvent);

        $this->gamestate->nextState("combatCardChosen");
    }

    public function actDuelActionChooseManeuver()
    {
        $this->theah->buildCity();

        $cardId = $this->globals->get(Game::DUEL_PENDING_MANEUVER_CARD, 0);
        if ($cardId == 0) {
            throw new \BgaUserException(clienttranslate("No combat card Maneuver is available."));
        }

        $card = $this->theah->getCardById($cardId);
        if ($card == null) {
            throw new \BgaUserException(clienttranslate("Combat card not found."));
        }

        $playerId = $this->getActivePlayerId();
        if (! $card->hasManeuversAvailableToPlayer($playerId, $this->theah)) {
            throw new \BgaUserException(sprintf(clienttranslate("No Maneuvers available for %s."), $card->Name));
        }

        $this->gamestate->nextState("chooseManeuver");
    }

    public function actDuelUseManeuverFromCombatCard(string $maneuverId)
    {
        $this->theah->buildCity();

        $maneuver = $this->theah->getManeuverById($maneuverId);
        if ($maneuver == null) {
            throw new \BgaUserException(clienttranslate("Maneuver not found."));
        }
        
        $cardId = $this->globals->get(Game::DUEL_PENDING_MANEUVER_CARD);
        $card = $this->theah->getCardById($cardId);

        if ($maneuver->OwnerId != $card->Id) {
            throw new \BgaUserException(clienttranslate("Maneuver does not belong to chosen combat card."));
        }

        $this->globals->set(Game::CHOSEN_MANEUVER, $maneuverId);

        $this->gamestate->nextState("maneuverChosen");
    }

    public function actDuelPayForManeuverFromCombatCard(string $payWithCards)
    {
        $this->theah->buildCity();
        $playerId = $this->getActivePlayerId();

        $maneuverId = $this->globals->get(Game::CHOSEN_MANEUVER);
        $maneuver = $this->theah->getManeuverById($maneuverId);
        
        $cardId = $this->globals->get(Game::DUEL_PENDING_MANEUVER_CARD);
        $card = $this->theah->getCardById($cardId);

        // WHY: Optimistic availability lets Maneuvers with unmet left-of-• costs appear when
        // a waiver (Vissenta) could fire. If the player declines / no waiver is active, reject
        // here rather than resolving an illegal Maneuver.
        if ($maneuver !== null
            && ! $maneuver->meetsActivationCosts($this, $playerId)
            && ! $this->theah->areManeuverActivationCostsWaived($maneuver, $playerId))
        {
            throw new UserException(clienttranslate("You do not meet the activation costs for this Maneuver."));
        }

        $discount = $this->globals->get(Game::DISCOUNT);        

        $cost = $card->WealthCost - $discount;
        if ($cost < 0) $cost = 0;

        $cardIds = json_decode($payWithCards, true);
        
        //Total up the wealth of the cards to see if player paid correctly
        $totalWealth = 0;
        $hasWealthCard = false;
        foreach ($cardIds as $payCardId) {
            $payCard = $this->getCardObjectFromDb($payCardId);

            if ($payCard == null)
                throw new UserException(sprintf(clienttranslate("Card #%d not found."), $payCardId));

            //If $card has wealth in its traits, add it to the total wealth
            $isWealth = $payCard->hasTrait("Wealth");
            if ($isWealth) $hasWealthCard = true;
            $totalWealth += $isWealth ? 2 : 1;
        }
        if (!$this->isValidWealthPayment($totalWealth, $cost, $hasWealthCard)) {
            throw new UserException(sprintf(clienttranslate("Cost of Card is %d. You selected %d Wealth of cards."), $cost, $totalWealth));
        }

        //Move the cards used to pay to the player's discard pile
        foreach ($cardIds as $payCardId) {
            $payCard = $this->getCardObjectFromDb($payCardId);
            $event = EventFactory::createCardDiscardedFromHandEvent($payCard->OwnerId, $payCard->Id, $sourceId = 0, $asPayment = true);
            $this->theah->queueEvent($event);
        }

        $this->globals->set(Game::DUEL_MANUEVER_ID, $maneuver->Id);

        $this->gamestate->nextState("maneuverPaidFor");
    }

    public function actGambleCardChosen(int $id)
    {
        $this->theah->buildCity();
        $actor = $this->theah->getDuelRoundActor();
        $gambleCheck = EventFactory::createDuelAttemptGambleEvent($actor->Id);
        $this->theah->eventCheck($gambleCheck);
        // WHY: Always the duel-round actor's deck/events Ã¢â‚¬â€ not getActivePlayerId().
        // Proper Drama (03047a) can make the Maneuver owner the active chooser while
        // the gambled card still comes from the actor's faction deck.
        $playerId = $actor->ControllerId;
        $deckName = $this->getPlayerFactionDeckName($playerId);

        $deckCard = $this->cards->getCard($id);
        if ($deckCard == null) {
            throw new UserException(clienttranslate("Card not found."));
        }

        // WHY: card_location is authoritative (same as argsDuelChooseGambleCard / discard
        // repair). Serialized Location can lag after HandÃ¢â€ â€™Faction sinks that only called
        // insertCardOnExtremePosition (Premonition / Matushka's Shears historically).
        if ($deckCard['location'] != $deckName) {
            throw new UserException(clienttranslate("Card is not in your faction deck."));
        }

        $card = $this->getCardObjectFromDb($id);
        if ($card->Location != $deckName) {
            $card->Location = $deckName;
            $this->updateCardObjectInDb($card);
        }

        $count = $this->globals->get(Game::GAMBLE_REVEAL_COUNT, 2);
        $fromBottom = $this->globals->get(Game::GAMBLE_REVEAL_FROM_BOTTOM, false);
        $cards = $fromBottom
            ? $this->getCardsOnBottomOfPlayerFactionDeck($playerId, $count)
            : $this->getCardsOnTopOfPlayerFactionDeck($playerId, $count);
        if (!in_array($id, array_column($cards, 'id'))) {
            $where = $fromBottom ? "bottom" : "top";
            throw new UserException(clienttranslate("Chosen card is not in the $where $count cards of your faction deck."));
        }

        // Sink the cards that are not chosen.
        // WHY: When revealing from the bottom (Devil Jonah's Bones), unchosen cards
        // sink to the top of the deck instead of the bottom.
        $cards = array_filter($cards, fn($card) => $card['id'] != $id);
        foreach ($cards as $notChosenCard)
        {
            $this->cards->insertCardOnExtremePosition($notChosenCard['id'], $deckName, $fromBottom);
        }

        if (count($cards) > 0)
        {
            $message = $fromBottom
                ? clienttranslate('${player_name} sinks ${count} unchosen card(s) to the top of their faction deck.')
                : clienttranslate('${player_name} sinks ${count} unchosen card(s) to the bottom of their faction deck.');
            $this->notify->all("message", $message, [
                "player_name" => $this->getPlayerNameById($playerId),
                "count" => count($cards),
            ]);
        }

        $this->globals->set(Game::CHOSEN_CARD, $id);

        $duelId = $this->globals->get(Game::DUEL_ID);
        $round = $this->globals->get(Game::DUEL_ROUND);

        $this->globals->set(Game::DUEL_GAMBLED, true);
        $gambleType = $this->globals->get(Game::GAMBLE_TYPE, Game::GAMBLE_TYPE_NORMAL);
        // WHY: Only NORMAL gambles write duel_round.gambled=1. ROLL_THE_DICE (01114)
        // and FREE (01135 forced) still set DUEL_GAMBLED so gambling effects apply,
        // but leave the column alone: handÃ¢â€ â€™FREE stays NULL (no Finesse spend);
        // voluntary-gambleÃ¢â€ â€™Mireli-cancelÃ¢â€ â€™FREE keeps the existing 1 (replacement
        // inherits the spent gamble).
        if ($gambleType == Game::GAMBLE_TYPE_NORMAL)
        {
            //Set that the player has gambled
            $sql = "UPDATE duel_round set gambled = 1 WHERE duel_id = $duelId AND round = $round";
            $this->DbQuery($sql);
        }

        $sql = "SELECT actor_id FROM duel_round where duel_id = $duelId AND round = $round";
        $result = $this->getObjectListFromDB($sql)[0];

        $actorId = $result['actor_id'];
        $adversaryId = $this->theah->getDuelOpponentId($actorId);

        $explanations = $this->globals->get(Game::GAMBLE_REVEAL_EXPLANATIONS, '');

        if ($gambleType == Game::GAMBLE_TYPE_ROLL_THE_DICE)
        {
            // WHY: For Roll the Bones (01114) the chosen card is NOT played as a
            // combat card Ã¢â‚¬â€ its combat values are added to 01114 (in stApplyCombatCardStats)
            // and the card itself is sunk along with the other revealed cards. So we
            // skip CombatCardAnnouncedEvent, do not move it to the dueling line, and
            // never offer its maneuvers.
            $this->cards->insertCardOnExtremePosition($card->Id, $deckName, false);
            $card->Location = $deckName;
            $this->updateCardObjectInDb($card);

            $rollTheBonesCardId = $this->globals->get(Game::ROLL_THE_BONES_CARD_ID, 0);
            $rollTheBonesCard = $rollTheBonesCardId > 0 ? $this->theah->getCardById($rollTheBonesCardId) : null;
            $this->notifyAllPlayers("message", clienttranslate('${player_name} adds the combat values of ${card_inject_code} to ${roll_inject_code} and sinks it.'), [
                "i18n" => ["player_name"],
                "player_name" => $this->getPlayerNameById($playerId),
                "card_inject_code" => $card->getInjectCode(),
                "roll_inject_code" => $rollTheBonesCard !== null ? $rollTheBonesCard->getInjectCode() : "Roll the Bones",
            ]);

            $event = $this->theah->createEvent(Events::DuelPlayerGambled);
            if ($event instanceof EventDuelPlayerGambled)
            {
                $event->playerId = $playerId;
                $event->actorId = $actorId;
                $event->adversaryId = $adversaryId;
                $event->chosenCardId = $id;
                $event->revealCount = $count;
                $event->explanations = $explanations;
            }
            $this->theah->eventCheck($event);
            $this->theah->queueEvent($event);

            // Restore actor as active before leaving so subsequent duel UI is theirs.
            $this->gamestate->changeActivePlayer($playerId);
            $this->gamestate->nextState("noManeuver");
            return;
        }

        // WHY: Faction-deck Risks can carry a stale ControllerId (EventCardAddedToHand
        // never sets it; Improvising leaves the thief's id after discard→reshuffle).
        // EventHub "played as Combat Card" and Mireli's free-gamble transition both
        // attribute the play via card->ControllerId — without this the log can name
        // the opponent and Maneuver/reaction follow-up targets the wrong player.
        $card->ControllerId = $playerId;
        $card->clearAbilityUsedFlags();
        $this->updateCardObjectInDb($card);

        $event = EventFactory::createCombatCardAnnouncedEvent($playerId, $card->Id);
        $this->theah->queueEvent($event);

        $event = $this->theah->createEvent(Events::DuelPlayerGambled);
        if ($event instanceof EventDuelPlayerGambled)
        {
            $event->playerId = $playerId;
            $event->actorId = $actorId;
            $event->adversaryId = $adversaryId;
            $event->chosenCardId = $id;
            $event->revealCount = $count;
            $event->explanations = $explanations;
        }
        $this->theah->eventCheck($event);
        $this->theah->queueEvent($event);

        $this->moveCard($card->Id, Game::LOCATION_DUELING_LINE, $playerId, $card);

        // WHY: Commit at play time; Maneuver is offered later from the hub.
        $this->globals->set(Game::DUEL_PENDING_MANEUVER_CARD, $card->Id);

        // Restore actor as active before leaving Ã¢â‚¬â€ chooser may have been the
        // Proper Drama Maneuver owner, not the gambling player.
        $this->gamestate->changeActivePlayer($playerId);

        $this->gamestate->nextState("noManeuver");
    }
    

    public function actDuelDoneRound()
    {
        $duelId = $this->globals->get(Game::DUEL_ID);
        $round = $this->globals->get(Game::DUEL_ROUND);    
        $type = $this->globals->get(Game::DUEL_TYPE);

        // WHY: Reveal-count modifiers and ModifiedFinesse live on the built city;
        // without buildCity, getNumberOfGambleCardsToReveal sees an empty card list
        // and gamblesLeft can disagree with argsChooseDuelAction.
        $this->theah->buildCity();
        $actor = $this->theah->getDuelRoundActor();

        if ($round == 1 && $type != Game::VLADISLAV_DUEL_TYPE)
        {
            //How many times has the player gambled this duel?
            $sql = "SELECT count(gambled) FROM duel_round where duel_id = $duelId and player_id = {$actor->ControllerId}";
            $gamblesCount = $this->getUniqueValueFromDB($sql);

            $gamblesLeft = $actor->ModifiedFinesse - $gamblesCount;
            $handCards = $this->cards->getCardsInLocation(Game::LOCATION_HAND, $actor->ControllerId);
            $handCardsCount = count($handCards);

            $sql = "SELECT count(*) FROM duel_round_combat_card where duel_id = $duelId AND round = $round";
            $combatCardsCount = $this->getUniqueValueFromDB($sql);

            $gambleAllowedByCardEffects = true;
            try {
                $this->theah->eventCheck(EventFactory::createDuelAttemptGambleEvent($actor->Id));
            } catch (UserException|\BgaUserException $e) {
                // WHY both: cards signal "no gambling" with either exception class; catching only
                // one let the other escape and wrongly blocked End Round.
                $gambleAllowedByCardEffects = false;
            }

            [$revealCount] = $this->theah->getNumberOfGambleCardsToReveal($actor);

            // WHY: Round 1 requires a combat card only when the actor can still produce
            // one. Empty hand + no useful gamble (0 Finesse left, blocked, or reveal
            // count reduced to 0) must be allowed to End Round and take threat wounds.
            $canPlayFromHand = $handCardsCount > 0;
            $canGamble = $gamblesLeft > 0 && $gambleAllowedByCardEffects && $revealCount > 0;
            if ($combatCardsCount == 0 && ($canPlayFromHand || $canGamble))
            {
                throw new UserException(clienttranslate("For the first round, you must either gamble or a combat card must be played."));
            }
        }

        $this->notify->all("message", clienttranslate('${player_name} ends the round.'), [
            "player_name" => $this->getPlayerNameById($this->getActivePlayerId()),
        ]);
        
        $event = $this->theah->createEvent(Events::DuelActionsDone);
        if ($event instanceof EventDuelActionsDone)
        {
            $event->playerId = $this->getActivePlayerId();
            $event->actorId = $actor->Id;
            $event->adversaryId = $this->theah->getDuelOpponentId($actor->Id);
        }
        $this->theah->queueEvent($event);
        
        $this->gamestate->nextState("doneWithRound");
    }

    public function actDuelEndDuel()
    {
        $duelType = $this->globals->get(Game::DUEL_TYPE);
        if ($duelType != Game::VLADISLAV_DUEL_TYPE)
        {
            throw new \BgaUserException(clienttranslate("Duel is not type Vladislav duel."));
        }

        $this->gamestate->nextState("doneWithRound");
    }

    public function actDuskPhaseCardsDiscarded(string $ids)
    {
        $playerId = $this->getCurrentPlayerId();
        $leader = $this->theah->getLeaderByPlayerId($playerId);

        //Get the cards in hand
        $cards = $this->cards->getCardsInLocation(Game::LOCATION_HAND, $playerId);
        $handSize = count($cards);

        $expectedDiscard = $handSize - $leader->Panache;

        $cardIds = json_decode($ids, true);
        if ($expectedDiscard != count($cardIds))
            throw new \BgaUserException(sprintf(clienttranslate("You must discard exactly %d card(s)."), $expectedDiscard));
        
        foreach ($cardIds as $cardId) 
        {
            $this->parkCard($cardId);
        }
        
        $this->gamestate->setPlayerNonMultiactive($playerId, 'cardsDiscarded'); // deactivate player; if none left, transition to 'dayPlanned' state
    }

    public function actFromCardPass()
    {
        $this->theah->buildCity();
        $sourceId = $this->globals->get(Game::TRANSITION_SOURCE_ID);
        $actionId = $this->globals->get(Game::TRANSITION_INTERNAL_ID, '');

        //Pull the source id of the internal id
        if ($sourceId != Game::THEAH_ID)
        {
            $internalSourceId = substr($actionId, 0, strpos($actionId, "_"));
            
            // If the internal source id is not empty, make sure it matches the source id
            if ($internalSourceId !== "" && is_numeric($internalSourceId) && $internalSourceId != $sourceId)
            {
                $sourceId = $internalSourceId;
            }
    
        }

        if ($sourceId === null) {
            throw new \BgaUserException(clienttranslate("Unable to process action. Please try again or refresh the page."));
        }

        $card = $this->theah->getCardById($sourceId);
        if ($card === null) {
            throw new \BgaUserException(clienttranslate("Card not found. Please try again or refresh the page."));
        }

        $card->actFromCardPass($this, $this->gamestate->getCurrentMainStateId(), $this->gamestate->getCurrentMainState()->name, $actionId);
    }

    public function actFromCardRevealHand(): void
    {
        $this->theah->buildCity();
        $sourceId = $this->globals->get(Game::TRANSITION_SOURCE_ID);
        $actionId = $this->globals->get(Game::TRANSITION_INTERNAL_ID, '');

        if ($sourceId != Game::THEAH_ID)
        {
            $internalSourceId = substr($actionId, 0, strpos($actionId, "_"));

            if ($internalSourceId !== "" && is_numeric($internalSourceId) && $internalSourceId != $sourceId)
            {
                $sourceId = $internalSourceId;
            }
        }

        if ($sourceId === null) {
            throw new \BgaUserException(clienttranslate("Unable to process action. Please try again or refresh the page."));
        }

        $card = $this->theah->getCardById($sourceId);
        if ($card === null) {
            throw new \BgaUserException(clienttranslate("Card not found. Please try again or refresh the page."));
        }

        $card->actFromCardRevealHand($this, $this->gamestate->getCurrentMainStateId(), $this->gamestate->getCurrentMainState()->name, $actionId);
    }

    public function actFromCardWithId(int $id)
    {
        $this->theah->buildCity();

        $sourceId = $this->globals->get(Game::TRANSITION_SOURCE_ID);
        $actionId = $this->globals->get(Game::TRANSITION_INTERNAL_ID, '');

        //Pull the source id of the internal id
        if ($sourceId != Game::THEAH_ID)
        {
            $internalSourceId = substr($actionId, 0, strpos($actionId, "_"));
            
            // If the internal source id is not empty, make sure it matches the source id
            if ($internalSourceId !== "" && is_numeric($internalSourceId) && $internalSourceId != $sourceId)
            {
                $sourceId = $internalSourceId;
            }
    
        }

        if ($sourceId === null) {
            throw new \BgaUserException(clienttranslate("Unable to process action. Please try again or refresh the page."));
        }

        $card = $this->theah->getCardById($sourceId);
        if ($card === null) {
            throw new \BgaUserException(clienttranslate("Card not found. Please try again or refresh the page."));
        }

        $card->actFromCardWithId($this, $this->gamestate->getCurrentMainStateId(), $this->gamestate->getCurrentMainState()->name, $actionId, $id);
    }

    public function actFromCardWithIds(string $ids)
    {
        $this->theah->buildCity();
        $ids = json_decode($ids, true);

        $sourceId = $this->globals->get(Game::TRANSITION_SOURCE_ID);
        $actionId = $this->globals->get(Game::TRANSITION_INTERNAL_ID, '');

        //Pull the source id of the internal id
        if ($sourceId != Game::THEAH_ID)
        {
            $internalSourceId = substr($actionId, 0, strpos($actionId, "_"));
            
            // If the internal source id is not empty, make sure it matches the source id
            if ($internalSourceId !== "" && is_numeric($internalSourceId) && $internalSourceId != $sourceId)
            {
                $sourceId = $internalSourceId;
            }
    
        }

        if ($sourceId === null) {
            throw new \BgaUserException(clienttranslate("Unable to process action. Please try again or refresh the page."));
        }

        $card = $this->theah->getCardById($sourceId);
        if ($card === null) {
            throw new \BgaUserException(clienttranslate("Card not found. Please try again or refresh the page."));
        }

        $card->actFromCardWithIds($this, $this->gamestate->getCurrentMainStateId(), $this->gamestate->getCurrentMainState()->name, $actionId, $ids);
    }

    public function actFromCardWithLocations(string $locations)
    {
        $this->theah->buildCity();
        $locations = json_decode($locations, true);

        $sourceId = $this->globals->get(Game::TRANSITION_SOURCE_ID);
        $actionId = $this->globals->get(Game::TRANSITION_INTERNAL_ID, '');

        //Pull the source id of the internal id
        if ($sourceId != Game::THEAH_ID)
        {
            $internalSourceId = substr($actionId, 0, strpos($actionId, "_"));
            
            // If the internal source id is not empty, make sure it matches the source id
            if ($internalSourceId !== "" && is_numeric($internalSourceId) && $internalSourceId != $sourceId)
            {
                $sourceId = $internalSourceId;
            }
    
        }

        if ($sourceId === null) {
            throw new \BgaUserException(clienttranslate("Unable to process action. Please try again or refresh the page."));
        }

        $card = $this->theah->getCardById($sourceId);
        if ($card === null) {
            throw new \BgaUserException(clienttranslate("Card not found. Please try again or refresh the page."));
        }

        $card->actFromCardWithIds($this, $this->gamestate->getCurrentMainStateId(), $this->gamestate->getCurrentMainState()->name, $actionId, $locations);
    }

    public function actFromCardWithActionId(int $actionSourceId, string $actionId)
    {
        $this->theah->buildCity();
        $sourceId = $this->globals->get(Game::TRANSITION_SOURCE_ID);
        $internalId = $this->globals->get(Game::TRANSITION_INTERNAL_ID, '');

        //Pull the source id of the internal id
        if ($sourceId != Game::THEAH_ID)
        {
            $internalSourceId = substr($internalId, 0, strpos($internalId, "_"));
            
            // If the internal source id is not empty, make sure it matches the source id
            if ($internalSourceId !== "" && is_numeric($internalSourceId) && $internalSourceId != $sourceId)
            {
                $sourceId = $internalSourceId;
            }
    
        }

        if ($sourceId === null) {
            throw new \BgaUserException(clienttranslate("Unable to process action. Please try again or refresh the page."));
        }

        $card = $this->theah->getCardById($sourceId);
        if ($card === null) {
            throw new \BgaUserException(clienttranslate("Card not found. Please try again or refresh the page."));
        }

        $card->actFromCardWithActionId($this, $this->gamestate->getCurrentMainStateId(), $this->gamestate->getCurrentMainState()->name, $internalId, $actionSourceId, $actionId);
    }

    public function actReactionForState(string $reactionId)
    {
        $this->theah->buildCity();

        $sourceId = $this->globals->get(Game::TRANSITION_SOURCE_ID);
        // WHY '' default: an unset id made substr/strpos receive null (deprecated) and would
        // later fail the string type of reactionFromCard anyway.
        $internalId = $this->globals->get(Game::TRANSITION_INTERNAL_ID, '');

        //Pull the source id of the internal id
        if ($sourceId != Game::THEAH_ID)
        {
            $internalSourceId = substr($internalId, 0, strpos($internalId, "_"));
            
            // If the internal source id is not empty, make sure it matches the source id
            if ($internalSourceId !== "" && is_numeric($internalSourceId) && $internalSourceId != $sourceId)
            {
                $sourceId = $internalSourceId;
            }
    
        }

        $state = $this->gamestate->getCurrentMainStateId();

        if ($sourceId === null)
        {
            throw new \BgaUserException(clienttranslate("Unable to process reaction. Please try again or refresh the page."));
        }

        if ($sourceId == Game::THEAH_ID)
        {
            $reaction = $this->theah->getTheahReactionById($internalId);
            $reaction->performReaction($this, $state, $internalId, $reactionId);    
        }
        else
        {
            $card = $this->theah->getCardById($sourceId);
            if ($card === null)
            {
                throw new \BgaUserException(clienttranslate("Card not found. Please try again or refresh the page."));
            }
            $card->reactionFromCard($this, $state, $internalId, $reactionId);
        }

        $this->globals->set(Game::REACTION_ID, $reactionId);
    }

    public function actPayForReaction(string $payWithCards)
    {
        $this->theah->buildCity();
        $playerId = $this->getActivePlayerId();
        
        $sourceId = $this->globals->get(Game::TRANSITION_SOURCE_ID);
        $internalId = $this->globals->get(Game::TRANSITION_INTERNAL_ID, ''); // '' avoids null reaching substr/strpos

        //Pull the source id of the internal id
        if ($sourceId != Game::THEAH_ID)
        {
            $internalSourceId = substr($internalId, 0, strpos($internalId, "_"));
            
            // If the internal source id is not empty, make sure it matches the source id
            if ($internalSourceId !== "" && is_numeric($internalSourceId) && $internalSourceId != $sourceId)
            {
                $sourceId = $internalSourceId;
            }    
        }

        if ($sourceId === null) {
            throw new UserException(clienttranslate("Unable to process reaction. Please try again or refresh the page."));
        }

        $card = $this->theah->getCardById($sourceId);
        if ($card === null) {
            throw new UserException(clienttranslate("Card not found. Please try again or refresh the page."));
        }

        $reaction = $card->getReactionById($internalId);

        $reactionId = $this->globals->get(Game::REACTION_ID);

        [$discount, $explanations] = $this->theah->getReactionFromHandDiscount($reaction);

        $cost = $card->WealthCost - $discount;
        if ($cost < 0) $cost = 0;

        $cardIds = json_decode($payWithCards, true);
        
        $invalidPayCardIds = $this->globals->get(Game::INVALID_PAY_CARD_IDS, []);

        //Total up the wealth of the cards to see if player paid correctly
        $totalWealth = 0;
        $hasWealthCard = false;
        foreach ($cardIds as $cardId)
        {
            if (in_array($cardId, $invalidPayCardIds))
            {
                $card = $this->getCardObjectFromDb($cardId);
                throw new UserException(sprintf(clienttranslate("%s is not valid to pay for the reaction."), $card->Name));
            }

            $payCard = $this->getCardObjectFromDb($cardId);

            if ($payCard == null)
                throw new UserException(sprintf(clienttranslate("Card #%d not found."), $cardId));

            //If $card has wealth in its traits, add it to the total wealth
            $isWealth = $payCard->hasTrait("Wealth");
            if ($isWealth) $hasWealthCard = true;
            $totalWealth += $isWealth ? 2 : 1;
        }

        if (!$this->isValidWealthPayment($totalWealth, $cost, $hasWealthCard)) {
            throw new UserException(sprintf(clienttranslate("Cost of Card is %d. You selected %d Wealth of cards."), $cost, $totalWealth));
        }

        //Move the cards used to pay to the player's discard pile
        foreach ($cardIds as $cardId) {
            $payCard = $this->getCardObjectFromDb($cardId);
            $event = EventFactory::createCardDiscardedFromHandEvent($payCard->OwnerId, $payCard->Id, $sourceId = 0, $asPayment = true);
            $this->theah->queueEvent($event);
        }

        $this->globals->delete(Game::INVALID_PAY_CARD_IDS);

        $event = EventFactory::createCardDiscardedFromHandEvent($card->OwnerId, $card->Id, $sourceId = 0, $asPayment = false, $asPlayed = true);
        $this->theah->queueEvent($event);

        $this->notify->all("message", clienttranslate('${player_name} played ${card_inject_code}.'), [
            "i18n" => ["card_inject_code"],
            "player_name" => $this->getPlayerNameById($playerId),
            "card_inject_code" => $card->getInjectCode(),
            "card" => $card->getPropertyArray($this),
        ]);

        if ($reaction instanceof ICancelReaction)
        {
            $riskReactionTriggered = EventFactory::createRiskReactionTriggeredEvent($playerId,  $card->Id, $internalId, $reactionId);
            $this->theah->stackEvent($riskReactionTriggered);
            
            $riskPlayed = EventFactory::createRiskPlayedEvent($playerId, $card->Id);   
            $this->theah->stackEvent($riskPlayed);
        }
        else
        {
            $riskPlayed = EventFactory::createRiskPlayedEvent($playerId, $card->Id);    
            $this->theah->queueEvent($riskPlayed);
    
            $riskReactionTriggered = EventFactory::createRiskReactionTriggeredEvent($playerId,  $card->Id, $internalId, $reactionId);
            $this->theah->queueEvent($riskReactionTriggered);
        }
        $this->gamestate->nextState("paid");
   }

    public function actChooseWhenRevealedCard(int $cardId): void
    {
        $this->theah->buildCity();

        $remainingJson = $this->globals->get(Game::WHEN_REVEALED_REMAINING_CARDS);
        $remaining = $remainingJson ? json_decode($remainingJson, true) : [];

        $matchedEntry = null;
        $newRemaining = [];
        foreach ($remaining as $entry)
        {
            if ($entry['cardId'] == $cardId) {
                $matchedEntry = $entry;
            } else {
                $newRemaining[] = $entry;
            }
        }

        if ($matchedEntry === null) {
            throw new UserException(clienttranslate("Invalid card selection. Please try again."));
        }

        $event = EventFactory::createCardWhenRevealedEffectEvent($matchedEntry['playerId'], $matchedEntry['cardId']);
        $this->theah->queueEvent($event);

        $this->globals->set(Game::WHEN_REVEALED_REMAINING_CARDS, json_encode($newRemaining));
        $this->gamestate->nextState("");
    }

    public function actChooseNextReaction(string $eventIds): void
    {
        $this->theah->buildCity();

        $chosenIds = json_decode($eventIds, true);
        if (!is_array($chosenIds) || count($chosenIds) === 0)
        {
            throw new UserException(clienttranslate("Invalid reaction selection. Please try again."));
        }

        $chosenIds = array_map('intval', $chosenIds);
        // WHY: Only events at the current highest priority tier are choosable.
        $highestPriority = $this->theah->getHighestQueuedEventPriority();
        $queued = $highestPriority === null
            ? []
            : $this->theah->getQueuedReactionTransitionEvents($highestPriority);
        $queuedIds = [];
        foreach ($queued as $entry)
        {
            $queuedIds[(int)$entry['eventId']] = true;
        }

        foreach ($chosenIds as $eventId)
        {
            if (!isset($queuedIds[$eventId]))
            {
                throw new UserException(clienttranslate("Invalid reaction selection. Please try again."));
            }
        }

        // WHY: Promote chosen reaction(s) so stRunEvents drains them first via
        // getNextEventByRunImmediately. Multiple RiskReactions for one player share
        // one button, so all of that player's transition events are marked immediate
        // together. Demote siblings so pay (REACTION_PRIORITY) runs before chooseNext again.
        foreach ($chosenIds as $eventId)
        {
            $this->theah->setEventRunImmediately($eventId);
        }
        $this->theah->deferOtherQueuedReactionTransitions($chosenIds);
        $this->gamestate->nextState("");
    }

}
