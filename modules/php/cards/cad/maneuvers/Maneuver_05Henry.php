<?php

namespace Bga\Games\SeventhSeaCityOfFiveSails\cards\cad\maneuvers;

use Bga\Games\SeventhSeaCityOfFiveSails\cards\maneuvers\Maneuver;
use Bga\Games\SeventhSeaCityOfFiveSails\EventFactory;
use Bga\Games\SeventhSeaCityOfFiveSails\Game;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\Event;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventDuelCalculateManeuverValues;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\events\EventResolveManeuver;
use Bga\Games\SeventhSeaCityOfFiveSails\theah\Theah;

class Maneuver_05Henry extends Maneuver
{
    public function __construct()
    {
        parent::__construct();

        $this->Name = "+1 Parry. Put Carlo into play at this location";
    }

    public function isAvailableToPlayer(int $playerId, Theah $theah): bool
    {
        if (! parent::isAvailableToPlayer($playerId, $theah))
        {
            return false;
        }

        if (! $theah->game->globals->get(Game::IN_DUEL, false))
        {
            return false;
        }

        $actor = $theah->getDuelRoundActor();
        // WHY queryCard: Patricia/Uwe trait fiction only fires when the ability identifies itself.
        $owner = $this->getOwningCard($theah);
        if ($actor === null || ! $actor->hasTrait("Duelist", $owner))
        {
            return false;
        }

        // WHY: Combat-card Maneuver — Carlo must still be on the dueling line as this
        // round's combat card. After resolve he leaves the line into play.
        $owner = $this->getOwningCard($theah);
        if ($owner === null || $owner->Location != Game::LOCATION_DUELING_LINE)
        {
            return false;
        }

        return true;
    }

    public function handleEvent(Event $event)
    {
        parent::handleEvent($event);

        // EventManeuverCanceled handler not needed

        // WHY: +1 Parry is a calculate-values effect (PlusOneParry / Maneuver_04046 / 05Thomas shape).
        // Muster is a resolve effect (Coleman). Separate duel pipeline events — both fire
        // for an activated Maneuver; no flag needed to link them.
        if ($event instanceof EventDuelCalculateManeuverValues && $event->maneuverId == $this->Id)
        {
            $owner = $this->getOwningCard($event->theah);
            $event->parry += 1;
            $event->explanations[] = sprintf(
                "%s adds 1 Parry.",
                $owner->getInjectCode()
            );
        }

        if ($event instanceof EventResolveManeuver && $event->maneuverId == $this->Id)
        {
            $owner = $this->getOwningCard($event->theah);
            $actor = $event->theah->getDuelRoundActor();

            // WHY: "this location" during a duel = the actor's (duel) location.
            // Muster from dueling line → city/Home location; createCharacterMusteredEvent
            // handles ControllerId, world add, and client cardMustered notify.
            $musterEvent = EventFactory::createCharacterMusteredEvent(
                $owner->ControllerId,
                $owner->Id,
                $actor->Location
            );
            $event->theah->queueEvent($musterEvent);
        }
    }
}
