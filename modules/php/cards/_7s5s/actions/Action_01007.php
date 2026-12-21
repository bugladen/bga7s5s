<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\_7s5s\actions;

use Bga\GameFramework\UserException;
use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\CharacterAction;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\States;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Action_01007 extends CharacterAction
{
    public function __construct()
    {
        parent::__construct();

        $this->Name = clienttranslate("Move Renown from Location you control to his Location");
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah, bool $overrideInHandCheck = false): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $theah, $overrideInHandCheck))
        {
            return false;
        }

        $owner = $this->getOwningCharacter($theah);
        // WHY: City Action — Aldo cannot move Renown to Player Home (not a city location).
        if (! $theah->cardInCity($owner))
        {
            return false;
        }

        $locations = $theah->getCityLocations();
        foreach ($locations as $location)
        {
            if ($location->Name == $owner->Location)
            {
                continue;
            }

            if ($location->Controller == $owner->ControllerId && $location->Renown > 0)
            {
                return true;
            }
        }

        return false;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventActionTriggered && $event->actionId == $this->Id)
        {
            $owner = $this->getOwningCharacter($event->theah);
            if (! $event->theah->cardInCity($owner))
            {
                $actionResolvedEvent = EventFactory::createActionResolvedEvent($owner->ControllerId);
                $event->theah->queueEvent($actionResolvedEvent);
                return;
            }
            $transitionEvent = EventFactory::createTransitionEvent($owner->ControllerId, $owner->Id, "01007", $this->Id);
            $event->theah->queueEvent($transitionEvent);
        }
    }

    public function getArgsFromAction(Game $game, int $state, string $stateName): array 
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_01007)
        {
            $owner = $this->getOwningCharacter($game->theah);
            $args["performerId"] = $owner->Id;

            $locations = $game->theah->getCityLocations();
            $locations = array_filter($locations, fn($location) => $location->Controller == $owner->ControllerId && $location->Renown > 0 && $location->Name != $owner->Location);
            $args["locationIds"] = array_map(fn($location) => $location->Name, array_values($locations));
        }

        return $args;
    }

    public function actFromActionWithIds(Game $game, int $state, string $stateName, array $ids): void
    {
        parent::actFromActionWithIds($game, $state, $stateName, $ids);

        if ($state == States::HIGH_DRAMA_PLAYER_TURN_01007)
        {
            $owner = $this->getOwningCharacter($game->theah);
            // WHY: Resolve cleanly instead of throwing UserException — highDramaPhase01007 has
            // no back/pass button, so a live table already in this state (or if Aldo left the
            // City mid-action) would otherwise softlock.
            if (! $game->theah->cardInCity($owner))
            {
                $game->notify->all("message", clienttranslate('${owner_inject_code} is not in the City; no Renown is moved.'), [
                    "owner_inject_code" => $owner->getInjectCode(),
                ]);

                $actionResolvedEvent = EventFactory::createActionResolvedEvent($owner->ControllerId);
                $game->theah->queueEvent($actionResolvedEvent);

                $game->gamestate->nextState("locationChosen");
                return;
            }

            $location = $game->theah->getCityLocation($ids[0]);

            if ($location->Controller != $owner->ControllerId)
            {
                throw new UserException(sprintf($game->translate("You do not control %s."), $game->translate($location->Name)));
            }

            if ($location->Renown == 0)
            {
                throw new UserException(sprintf($game->translate("%s does not have any Renown to move."), $location->Name));
            }

            $batchId = $game->getNextEventBatchId();
            $movingEvent = EventFactory::createRenownMovingBetweenLocationsEvent($owner->ControllerId, $location->Name, $owner->Location, 1, $owner->getInjectCode());
            $movingEvent->batchId = $batchId;
            $game->theah->eventCheck($movingEvent);
            $game->theah->queueEvent($movingEvent);

            $reknownRemovedEvent = EventFactory::createRenownRemovedFromLocationEvent($owner->ControllerId, $location->Name, 1, $owner->getInjectCode());
            $reknownRemovedEvent->batchId = $batchId;
            $game->theah->eventCheck($reknownRemovedEvent);
            $game->theah->queueEvent($reknownRemovedEvent);

            $reknownAddedEvent = EventFactory::createRenownAddedToLocationEvent($owner->ControllerId, $owner->Location, 1, $owner->getInjectCode(), $isMove = true);
            $reknownAddedEvent->batchId = $batchId;
            $game->theah->eventCheck($reknownAddedEvent);
            $game->theah->queueEvent($reknownAddedEvent);

            $actionResolvedEvent = EventFactory::createActionResolvedEvent($owner->ControllerId);
            $game->theah->queueEvent($actionResolvedEvent);

            $game->gamestate->nextState("locationChosen");
        }
    }
}