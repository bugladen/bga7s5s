<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\actions;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\RiskAction;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventLocationPressureResult;

class Action_01028 extends RiskAction
{
    public function __construct()
    {
        parent::__construct();

        $this->Name = clienttranslate('Move Thugs and Pressure City Location');
    }


    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventActionTriggered && $event->actionId == $this->Id)
        {
            $owner = $this->getOwningCard($event->theah);
            $transition = EventFactory::createTransitionEvent($owner->ControllerId, $owner->Id, "01028", $this->Id);
            $event->theah->queueEvent($transition);
        }

        if ($event instanceof EventLocationPressureResult && $event->abilityId == $this->Id)
        {
            if ($event->success)
            {
                if ($event->theah->canLocationBeClaimedBy($event->playerId, $event->location))
                {
                    $claimEvent = EventFactory::createLocationClaimedEvent($event->playerId, $event->performerId, $event->location);
                    $event->theah->queueEvent($claimEvent);
                }
                else
                {
                    $event->theah->game->notify->all("message", clienttranslate('${location} cannot be claimed.'), [
                        'i18n' => ['location'],
                        'location' => $event->location,
                    ]);
                }
            }

            $actionResolvedEvent = EventFactory::createActionResolvedEvent($event->playerId);
            $event->theah->queueEvent($actionResolvedEvent);
        }
    }

    public function getArgsFromAction(Game $game, int $state, string $stateName): array 
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_01028_2)
        {
            $owner = $this->getOwningCard($game->theah);
            $location = $game->globals->get(Game::CHOSEN_LOCATION);
            $locations = $game->theah->getAdjacentCityLocations($location);
            $thugs = [];
            foreach ($locations as $location)
            {
                $characters = $game->theah->getCharactersAtLocation($location);
                // WHY queryCard: Patricia/Uwe trait fiction only fires when the ability identifies itself.
                $characters = array_values(array_filter($characters, fn($c) => $c->ControllerId == $owner->ControllerId && $c->hasTrait('Thug', $owner) && ! $c->cannotMove()));
                $thugs = array_merge($thugs, $characters);
            }
            $args["ids"] = array_map(fn($thug) => $thug->Id, $thugs);
        }

        return $args;
    }

    public function actFromActionWithIds(Game $game, int $state, string $stateName, array $ids): void
    {
        parent::actFromActionWithIds($game, $state, $stateName, $ids);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_01028)
        {
            $location = $ids[0];
            $owner = $this->getOwningCard($game->theah);

            $game->globals->set(Game::CHOSEN_LOCATION, $location);

            $game->gamestate->nextState();
        }

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_01028_2)
        {
            $location = $game->globals->get(Game::CHOSEN_LOCATION);
            $owner = $this->getOwningCard($game->theah);
            $pressureBonus = 0;
            $adjacentLocations = $game->theah->getAdjacentCityLocations($location);
            
            foreach ($ids as $id)
            {
                $thug = $game->theah->getCharacterById($id);
                if ($thug == null)
                {
                    throw new \BgaUserException($game->translate("Character not found"));
                }

                if ($thug->ControllerId != $owner->ControllerId)
                {
                    throw new \BgaUserException($game->translate("You do not control that thug"));
                }

                if (! in_array($thug->Location, $adjacentLocations))
                {
                    throw new \BgaUserException($game->translate("Thug is not adjacent to the chosen location"));
                }

                if ($thug->cannotMove())
                {
                    throw new \BgaUserException(sprintf($game->translate("%s cannot move."), $thug->Name));
                }
                
                $moveEvent = EventFactory::createCardMovingEvent($owner->ControllerId, $thug->Id, $thug->Location, $location, $engage = false, $owner->Id, $this->Id);
                $game->theah->queueEvent($moveEvent);
                $pressureBonus++;
            }

            $game->notify->all("message", clienttranslate('${card_inject_code} ${count} Thugs were moved to the pressure location which will add +${bonus} to ${player_name}\'s Influence value'), [
                'card_inject_code' => $owner->getInjectCode(),
                'count' => count($ids),
                'bonus' => $pressureBonus,
                'player_name' => $game->getPlayerNameById($owner->ControllerId),
            ]);

            $game->globals->set(Game::CHOSEN_PERFORMER, 0);
            $game->globals->set(Game::PRESSURING_PLAYER, $owner->ControllerId);
            $game->globals->set(Game::PRESSURE_TYPE, Game::NORMAL_PRESSURE_TYPE);
            $game->setGlobalFlag(Game::PRESSURE_TYPE, Game::PACK_TACTICS_PRESSURE_TYPE);
            $game->globals->set(Game::PRESSURE_BONUS, $pressureBonus);

            $pressureStats = $game->theah->getPressureStats(null, $location, Game::STAT_INFLUENCE);
            $pressureOccuringEvent = EventFactory::createPressureOccuringEvent($owner->ControllerId, 0, $location, $pressureStats);
            // WHY: CardMoving only appends CardMoved (MEDIUM) when processed. A MEDIUM
            // PressureOccuring queued here FIFO-runs before those CardMoveds, so
            // Constanzo (_01006) checks the location before thugs arrive and never
            // sets CONSTANZO_PRESSURE_TYPE. LOWEST runs after all MEDIUM CardMoveds;
            // Transition (prio 8) still follows so pressureLocation() matches.
            $pressureOccuringEvent->priority = Event::LOW_PRIORITY;
            $game->theah->queueEvent($pressureOccuringEvent);

            $transitionEvent = EventFactory::createTransitionEvent($owner->ControllerId, $owner->Id, "pressureLocation", $this->Id);
            $game->theah->queueEvent($transitionEvent);

            $game->gamestate->nextState("thugsChosen");
        }
    }
}
