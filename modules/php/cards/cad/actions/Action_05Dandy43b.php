<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\actions;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\actions\CharacterAction;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventActionTriggered;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

// City Action: Draw a card for each City location you control.
class Action_05Dandy43b extends CharacterAction
{
    public function __construct()
    {
        parent::__construct();

        // WHY: Prototype CAD — plain strings, no clienttranslate (hide from translators).
        $this->Name = "Draw a card for each City location you control";
    }

    private function countControlledCityLocations(Theah $theah, int $playerId): int
    {
        $count = 0;
        foreach ($theah->getCityLocations() as $cityLocation)
        {
            // WHY: Control_ global (getControllerForLocation), not CityLocation->Controller.
            if ($theah->game->getControllerForLocation($cityLocation->Name) == $playerId)
            {
                $count++;
            }
        }

        return $count;
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah, bool $overrideInHandCheck = false): bool
    {
        if (! parent::isAvailableToPlayer($playerId, $theah, $overrideInHandCheck))
        {
            return false;
        }

        $owner = $this->getOwningCharacter($theah);
        if (! $theah->cardInCity($owner))
        {
            return false;
        }

        // WHY: Drawing zero cards is a no-op — hide when you control no City sites.
        return $this->countControlledCityLocations($theah, $playerId) > 0;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        if ($event instanceof EventActionTriggered && $event->actionId == $this->Id)
        {
            $owner = $this->getOwningCharacter($event->theah);
            $count = $this->countControlledCityLocations($event->theah, $owner->ControllerId);

            for ($i = 0; $i < $count; $i++)
            {
                $draw = EventFactory::createCardDrawnEvent($owner->ControllerId, $owner->getInjectCode());
                $event->theah->queueEvent($draw);
            }

            $event->theah->queueEvent(EventFactory::createActionResolvedEvent($owner->ControllerId));
        }
    }
}
